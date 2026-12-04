<?php

declare(strict_types=1);

namespace Lahdha\Controllers;

use Lahdha\Core\View;
use Lahdha\Models\Event;
use Lahdha\Models\GuestMessage;
use Lahdha\Models\Media;
use Lahdha\Services\ActivityLogger;
use Lahdha\Services\LiveWallAccessService;
use Lahdha\Services\RateLimiter;

/**
 * الجدار الحي للفعالية (/wall/{slug}).
 *
 * - محمي برمز المرور (live_wall_passcode) المخزَّن مشفّرًا.
 * - التحديث اللحظي عبر Server-Sent Events مع بديل Polling.
 * - يعرض الصور المقبولة فقط — لا شيء آخر.
 */
final class LiveWallController
{
    /** نافذة تحديد المحاولات (بالثواني). */
    private const WINDOW = 60;

    /** إخفاء أسماء الضيوف في وضع العرض على الشاشة. */
    private bool $hideGuestNames = false;

    // ─────────────────────────── الصفحة الرئيسية ───────────────────────────

    public function show(array $params = []): void
    {
        $preEvent = \Lahdha\Models\Event::findBySlug((string) ($params['slug'] ?? ''));
        if ($preEvent !== null && !\Lahdha\Services\EventLifecycle::isViewable($preEvent)) {
            http_response_code(410);
            \Lahdha\Core\View::render('errors/410', ['pageTitle' => 'انتهت مدة الاحتفاظ'], null);
            return;
        }

        $event = $this->event($params);
        if ($event === null) {
            http_response_code(404);
            View::render('errors/404', ['pageTitle' => 'الجدار الحي غير موجود'], null);
            return;
        }

        $eventId = (int) $event['id'];

        if ((int) $event['live_wall_enabled'] !== 1) {
            http_response_code(404);
            View::render('errors/404', ['pageTitle' => 'الجدار الحي غير مفعّل'], null);
            return;
        }

        $ip = ActivityLogger::ip();
        $maxViews = (int) config('app.public.wall_rate_limit', 120);

        if (RateLimiter::tooManyAttempts('wall.view', $ip, $maxViews, self::WINDOW, $eventId)) {
            ActivityLogger::log('wall.view', null, $eventId, ['result' => 'rate_limited']);
            http_response_code(429);
            View::render('errors/429', ['pageTitle' => 'محاولات كثيرة — لحظة'], null);
            return;
        }

        ActivityLogger::logThrottled('wall.view', $eventId, 30, ['result' => 'ok']);

        $hasPasscode = !empty($event['live_wall_passcode']);
        $verified = !$hasPasscode || LiveWallAccessService::isVerified($eventId);

        if (!$verified) {
            View::render('wall/locked', [
                'pageTitle'  => 'الجدار الحي — ' . $event['title'],
                'event'      => $event,
                'verifyUrl'  => url('/wall/' . $event['slug'] . '/verify'),
                'scripts'    => ['wall.js'],
            ], 'layouts/wall');
            return;
        }

        $batchSize = max(1, (int) config('app.public.wall_batch_size', 20));
        $media = Media::approvedLatest($eventId, $batchSize);

        $guestbookEnabled = (int) $event['guestbook_enabled'] === 1;
        $messages = $guestbookEnabled ? GuestMessage::approvedForEvent($eventId, 12) : [];

        View::render('wall/index', [
            'pageTitle'      => 'الجدار الحي — ' . $event['title'],
            'event'          => $event,
            'media'          => $media,
            'messages'       => $messages,
            'initialMedia'   => array_map(fn (array $row) => $this->mediaPayload($row), $media),
            'initialMessages' => array_map(fn (array $row) => $this->messagePayload($row), $messages),
            'guestbookEnabled' => $guestbookEnabled,
            'hideGuestNames' => (int) ($event['hide_guest_names'] ?? 0) === 1,
            'streamUrl'      => url('/wall/' . $event['slug'] . '/stream'),
            'feedUrl'        => url('/wall/' . $event['slug'] . '/feed'),
            'galleryUrl'     => url('/gallery/' . $event['slug']),
            'lastMediaId'    => Media::latestApprovedId($eventId),
            'lastMessageId'  => $guestbookEnabled ? GuestMessage::latestApprovedId($eventId) : 0,
            'scripts'        => ['wall.js'],
        ], 'layouts/wall');
    }

    // ─────────────────────────── التحقق من الرمز ───────────────────────────

    public function verify(array $params = []): void
    {
        $event = $this->event($params);
        if ($event === null) {
            json_response(['ok' => false, 'message' => 'الفعالية غير موجودة.'], 404);
        }

        $eventId = (int) $event['id'];
        $ip = ActivityLogger::ip();

        if ((int) $event['live_wall_enabled'] !== 1) {
            json_response(['ok' => false, 'message' => 'الجدار الحي غير مفعّل لهذه الفعالية.'], 403);
        }

        $maxAttempts = (int) config('app.public.wall_passcode_attempts', 5);
        if (RateLimiter::tooManyAttempts('wall.passcode_failed', $ip, $maxAttempts, self::WINDOW, $eventId)) {
            ActivityLogger::log('wall.passcode_failed', null, $eventId, ['result' => 'rate_limited']);

            json_response([
                'ok'      => false,
                'code'    => 'rate_limited',
                'message' => 'محاولات كثيرة جدًا — انتظر دقيقة ثم حاول مجددًا.',
            ], 429);
        }

        $passcode = (string) ($_POST['passcode'] ?? '');

        if (!LiveWallAccessService::verifyPasscode(
            $event['live_wall_passcode'] === null ? null : (string) $event['live_wall_passcode'],
            $passcode
        )) {
            ActivityLogger::log('wall.passcode_failed', null, $eventId, ['result' => 'failed']);

            json_response([
                'ok'      => false,
                'code'    => 'invalid_passcode',
                'message' => 'رمز الدخول غير صحيح.',
            ], 422);
        }

        LiveWallAccessService::grant($eventId);
        ActivityLogger::log('wall.passcode', null, $eventId, ['result' => 'success']);

        json_response([
            'ok'      => true,
            'message' => 'تم التحقق — جارٍ فتح الجدار الحي…',
            'redirect' => url('/wall/' . $event['slug']),
        ]);
    }

    // ─────────────────────────── البث اللحظي (SSE) ───────────────────────────

    /**
     * بثّ الصور الجديدة عبر Server-Sent Events.
     * يُغلق الاتصال بعد مدة محددة ثم يعيد العميل الاتصال تلقائيًا.
     */
    public function stream(array $params = []): void
    {
        $preEvent = \Lahdha\Models\Event::findBySlug((string) ($params['slug'] ?? ''));
        if ($preEvent !== null && !\Lahdha\Services\EventLifecycle::isViewable($preEvent)) {
            http_response_code(410);
            header('Content-Type: text/event-stream; charset=utf-8');
            echo "event: expired\ndata: {}\n\n";
            return;
        }

        $event = $this->event($params);
        if ($event === null) {
            http_response_code(404);
            exit;
        }

        $eventId = (int) $event['id'];

        if ((int) $event['live_wall_enabled'] !== 1) {
            http_response_code(403);
            exit;
        }

        if (!empty($event['live_wall_passcode']) && !LiveWallAccessService::isVerified($eventId)) {
            http_response_code(403);
            exit;
        }

        $ip = ActivityLogger::ip();
        $maxStreams = (int) config('app.public.wall_stream_open_limit', 6);
        if (RateLimiter::tooManyAttempts('wall.stream', $ip, $maxStreams, self::WINDOW, $eventId)) {
            http_response_code(429);
            exit;
        }

        ActivityLogger::logThrottled('wall.stream', $eventId, 60, ['result' => 'open']);

        // تحرير قفل الجلسة قبل البث الطويل — وإلا تجمّدت كل طلبات المتصفح
        \Lahdha\Core\Session::close();

        $seconds = max(10, (int) config('app.public.wall_stream_seconds', 20));
        $interval = max(2, (int) config('app.public.wall_stream_interval', 4));
        $batchSize = max(1, (int) config('app.public.wall_batch_size', 20));
        $guestbookEnabled = (int) $event['guestbook_enabled'] === 1;

        $lastMediaId = max(0, (int) ($_GET['since'] ?? 0));
        $lastMessageId = max(0, (int) ($_GET['msince'] ?? 0));

        // إلغاء أي مخزن مؤقت Intermediate حتى تصل الأحداث فورًا
        while (ob_get_level() > 0) {
            ob_end_flush();
        }

        header('Content-Type: text/event-stream; charset=utf-8');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no');

        $started = time();
        $lastBeat = 0;

        while (!connection_aborted() && (time() - $started) < $seconds) {
            $media = Media::approvedAfterId($eventId, $lastMediaId, $batchSize);
            $messages = $guestbookEnabled
                ? GuestMessage::approvedAfterId($eventId, $lastMessageId, 10)
                : [];

            if ($media !== []) {
                $payload = [];
                foreach ($media as $row) {
                    $payload[] = $this->mediaPayload($row);
                    $lastMediaId = max($lastMediaId, (int) $row['id']);
                }

                $this->emit('media', ['media' => $payload]);
            }

            if ($messages !== []) {
                $payload = [];
                foreach ($messages as $row) {
                    $payload[] = $this->messagePayload($row);
                    $lastMessageId = max($lastMessageId, (int) $row['id']);
                }

                $this->emit('messages', ['messages' => $payload]);
            }

            // نبضة_keep-alive كل 15 ثانية
            if ((time() - $lastBeat) >= 15) {
                $lastBeat = time();
                $this->emit('ping', ['time' => time()]);
            }

            flush();

            // تحرير اتصال قاعدة البيانات أثناء فترة الانتظار
            \Lahdha\Core\Database::disconnect();
            sleep($interval);
        }

        $this->emit('bye', ['last_media_id' => $lastMediaId, 'last_message_id' => $lastMessageId]);
        exit;
    }

    // ─────────────────────────── بديل Polling ───────────────────────────

    /** ردّ JSON بالصور والرسائل الجديدة منذ معرّف معيّن. */
    public function feed(array $params = []): void
    {
        $event = $this->event($params);
        if ($event === null) {
            json_response(['ok' => false, 'message' => 'الفعالية غير موجودة.'], 404);
        }

        $eventId = (int) $event['id'];

        if ((int) $event['live_wall_enabled'] !== 1) {
            json_response(['ok' => false, 'message' => 'الجدار الحي غير مفعّل لهذه الفعالية.'], 403);
        }

        if (!empty($event['live_wall_passcode']) && !LiveWallAccessService::isVerified($eventId)) {
            json_response(['ok' => false, 'message' => 'رمز الدخول مطلوب.'], 403);
        }

        $ip = ActivityLogger::ip();
        $maxFeeds = (int) config('app.public.wall_rate_limit', 120);
        if (RateLimiter::tooManyAttempts('wall.feed', $ip, $maxFeeds, self::WINDOW, $eventId)) {
            json_response(['ok' => false, 'message' => 'محاولات كثيرة — انتظر دقيقة.'], 429);
        }

        $batchSize = max(1, (int) config('app.public.wall_batch_size', 20));
        $since = max(0, (int) ($_GET['since'] ?? 0));
        $msince = max(0, (int) ($_GET['msince'] ?? 0));
        $guestbookEnabled = (int) $event['guestbook_enabled'] === 1;

        $media = Media::approvedAfterId($eventId, $since, $batchSize);
        $messages = $guestbookEnabled ? GuestMessage::approvedAfterId($eventId, $msince, 10) : [];

        $lastMediaId = $since;
        foreach ($media as $row) {
            $lastMediaId = max($lastMediaId, (int) $row['id']);
        }

        $lastMessageId = $msince;
        foreach ($messages as $row) {
            $lastMessageId = max($lastMessageId, (int) $row['id']);
        }

        $payload = [
            'ok'       => true,
            'media'    => array_map(fn (array $row) => $this->mediaPayload($row), $media),
            'messages' => array_map(fn (array $row) => $this->messagePayload($row), $messages),
            'last_media_id'    => $lastMediaId,
            'last_message_id'  => $lastMessageId,
        ];

        json_response($payload);
    }

    // ─────────────────────────── أدوات داخلية ───────────────────────────

    /** @return array<string, mixed>|null */
    private function event(array $params): ?array
    {
        $slug = (string) ($params['slug'] ?? '');
        if ($slug === '') {
            return null;
        }

        $event = Event::findBySlug($slug);
        if ($event === null || (string) $event['status'] === 'deleted') {
            return null;
        }

        $this->hideGuestNames = (int) ($event['hide_guest_names'] ?? 0) === 1;

        return $event;
    }

    /**
     * تجهيز صورة للعرض — لا يُكشف مسار التخزين، فقط رابط الوسيط.
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function mediaPayload(array $row): array
    {
        $id = (int) $row['id'];

        return [
            'id'      => $id,
            'url'     => url('/media/' . $id . '/1920.jpg'),
            'width'   => $row['width'] === null ? null : (int) $row['width'],
            'height'  => $row['height'] === null ? null : (int) $row['height'],
            'guest'   => $this->hideGuestNames ? null : $this->guestName($row['guest_name'] ?? null),
            'created' => (string) ($row['created_at'] ?? ''),
        ];
    }

    /**
     * تجهيز رسالة للعرض.
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function messagePayload(array $row): array
    {
        return [
            'id'      => (int) $row['id'],
            'guest'   => $this->hideGuestNames ? null : $this->guestName($row['guest_name'] ?? null),
            'text'    => (string) ($row['message_text'] ?? ''),
            'created' => (string) ($row['created_at'] ?? ''),
        ];
    }

    /** اسم الضيف — يُقصَّر ويُنظَّف قبل الإرسال إلى المتصفح. */
    private function guestName(mixed $raw): ?string
    {
        $name = trim((string) $raw);
        $name = (string) preg_replace('/[\x00-\x1F\x7F]/u', '', $name);
        $name = trim(mb_substr($name, 0, 100));

        return $name === '' ? null : $name;
    }

    /** إرسال حدث SSE. */
    private function emit(string $event, array $data): void
    {
        $json = json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );

        echo 'event: ' . $event . "\n";
        echo 'data: ' . $json . "\n\n";
    }
}
