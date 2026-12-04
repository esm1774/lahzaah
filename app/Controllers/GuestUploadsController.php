<?php

declare(strict_types=1);

namespace Lahdha\Controllers;

use Lahdha\Core\Session;
use Lahdha\Core\View;
use Lahdha\Models\Event;
use Lahdha\Models\Media;
use Lahdha\Services\ActivityLogger;
use Lahdha\Services\DisplayImage;
use Lahdha\Services\GuestAccessService;
use Lahdha\Services\GuestTokenService;
use Lahdha\Services\GuestUploadTracker;
use Lahdha\Services\UploadService;

/**
 * قائمة «صوري» للضيف — يرى ما رفعه وحالة كل صورة.
 *
 * هوية الضيف مساران:
 *  1) رمز الجهاز الدائم (كوكي + localStorage) — ينجو من انتهاء الجلسة.
 *  2) سجل الجلسة (fallback) — حين يتعذّر التخزين المحلي.
 *
 * لا يُعرض أي ملف إلا إذا كان معرّفه ضمن أحد المسارين وينتمي للفعالية نفسها.
 */
final class GuestUploadsController
{
    /** صفحة «صوري». */
    public function index(array $params = []): void
    {
        $event = $this->event($params);
        if ($event === null) {
            $this->notFound();
            return;
        }

        $eventId = (int) $event['id'];

        // رابط شخصي يحمل الرمز (?t=…) — يتيح فتح «صوري» من جهاز آخر أو بعد
        // حذف الكوكيز. يُثبَّت في كوكي دائم ثم يُزال من شريط العنوان.
        $tokenParam = GuestTokenService::sanitize((string) ($_GET['t'] ?? ''));
        if ($tokenParam !== null) {
            GuestTokenService::setCookie($tokenParam);
            ActivityLogger::log('guest.token_claimed', null, $eventId, ['via' => 'my_uploads']);
            redirect('/e/' . $event['slug'] . '/my-uploads');
        }

        // رمز دائم للجهاز — حتى لو فُتحت هذه الصفحة مباشرة دون المرور بصفحة الرفع
        GuestTokenService::issue();

        if (!$this->canAccess($event)) {
            $this->forbidden($event);
            return;
        }

        $media = $this->ownedMedia($eventId);
        $token = GuestTokenService::current();

        View::render('events/my_uploads', [
            'pageTitle'  => 'صوري — ' . $event['title'],
            'active'     => '',
            'event'      => $event,
            'media'      => $media,
            'galleryUrl' => url('/gallery/' . $event['slug']),
            'uploadUrl'  => url('/e/' . $event['slug']),
            'personalUrl' => $token === null
                ? ''
                : absolute_url('/e/' . $event['slug'] . '/my-uploads?t=' . $token),
            'scripts'    => ['guest-token.js'],
        ]);
    }

    /** تقديم ملف صورة للضيف — لصوره فقط. */
    public function file(array $params = []): void
    {
        $event = $this->event($params);
        if ($event === null) {
            $this->missingFile();
            return;
        }

        $eventId = (int) $event['id'];
        $mediaId = (int) ($params['mediaId'] ?? 0);

        if (!$this->canAccess($event)) {
            $this->missingFile();
            return;
        }

        $media = $this->ownedMediaRow($eventId, $mediaId);
        if ($media === null || (string) $media['status'] === 'deleted') {
            $this->missingFile();
            return;
        }

        $served = UploadService::stream(
            (string) $media['storage_path'],
            (string) $media['mime_type'],
            (string) ($media['original_filename'] ?? 'photo'),
            false
        );

        if (!$served) {
            $this->missingFile();
        }
    }

    /** نسخة عرض محسّنة لصورة الضيف (تشمل غير المعتمدة). */
    public function display(array $params = []): void
    {
        $event = $this->event($params);
        if ($event === null) {
            $this->missingFile();
            return;
        }

        $eventId = (int) $event['id'];
        $mediaId = (int) ($params['mediaId'] ?? 0);
        $width = (int) preg_replace('/\D/', '', (string) ($params['width'] ?? ''));

        if (!$this->canAccess($event)) {
            $this->missingFile();
            return;
        }

        if (!in_array($width, DisplayImage::SIZES, true)) {
            $this->missingFile();
            return;
        }

        $media = $this->ownedMediaRow($eventId, $mediaId);
        if ($media === null || (string) $media['status'] === 'deleted') {
            $this->missingFile();
            return;
        }

        $relative = DisplayImage::ensure((string) $media['storage_path'], $width);

        if ($relative === null) {
            // الرجوع للأصل
            $served = UploadService::stream(
                (string) $media['storage_path'],
                (string) $media['mime_type'],
                (string) ($media['original_filename'] ?? 'photo'),
                false
            );

            if (!$served) {
                $this->missingFile();
            }
            return;
        }

        $absolute = BASE_PATH . '/storage/' . $relative;
        $mtime = (int) @filemtime($absolute);

        header('Content-Type: image/jpeg');
        header('Content-Length: ' . (int) @filesize($absolute));
        // صور الضيف خاصة: كاش خاص بالمتصفح فقط
        header('Cache-Control: private, max-age=86400');
        header('ETag: "' . md5($relative . '|' . $mtime . '|' . $eventId) . '"');
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
        header('X-Content-Type-Options: nosniff');

        readfile($absolute);
    }

    /** حذف صورة رفعها الضيف. */
    public function destroy(array $params = []): void
    {
        $event = $this->event($params);
        if ($event === null) {
            $this->notFound();
            return;
        }

        $eventId = (int) $event['id'];
        $mediaId = (int) ($params['mediaId'] ?? 0);

        if (!$this->canAccess($event)) {
            $this->forbidden($event);
            return;
        }

        $media = $this->ownedMediaRow($eventId, $mediaId);
        if ($media === null) {
            Session::flash('error', 'الصورة غير موجودة.');
            redirect('/e/' . $event['slug'] . '/my-uploads');
        }

        Media::updateStatus($mediaId, 'deleted');
        UploadService::delete((string) $media['storage_path']);
        GuestUploadTracker::forget($eventId, $mediaId);

        ActivityLogger::log('guest.media_deleted', null, $eventId, ['media_id' => $mediaId]);

        Session::flash('success', 'تم حذف الصورة.');
        redirect('/e/' . $event['slug'] . '/my-uploads');
    }

    // ─────────────────────────── أدوات داخلية ───────────────────────────

    /**
     * صور الضيف في الفعالية — من رمز الجهاز ومن سجل الجلسة معًا.
     *
     * @return array<int, array<string, mixed>>
     */
    private function ownedMedia(int $eventId): array
    {
        $rows = [];

        $token = GuestTokenService::current();
        if ($token !== null) {
            foreach (Media::findByGuestToken($eventId, $token) as $row) {
                $rows[(int) $row['id']] = $row;
            }
        }

        foreach (Media::findManyByIds($eventId, GuestUploadTracker::ids($eventId)) as $row) {
            $rows[(int) $row['id']] = $row;
        }

        krsort($rows);

        return array_values($rows);
    }

    /**
     * صفّ صورة واحدة بعد التحقق من ملكيتها للضيف الحالي.
     *
     * @return array<string, mixed>|null
     */
    private function ownedMediaRow(int $eventId, int $mediaId): ?array
    {
        if ($mediaId <= 0) {
            return null;
        }

        $token = GuestTokenService::current();
        if ($token !== null) {
            foreach (Media::findByGuestToken($eventId, $token) as $row) {
                if ((int) $row['id'] === $mediaId) {
                    return $row;
                }
            }
        }

        if (!GuestUploadTracker::owns($eventId, $mediaId)) {
            return null;
        }

        return Media::findForEvent($eventId, $mediaId);
    }

    /** @return array<string, mixed>|null */
    private function event(array $params): ?array
    {
        $slug = (string) ($params['slug'] ?? '');
        if ($slug === '') {
            return null;
        }

        $event = Event::findBySlug($slug);
        if ($event === null || $event['status'] === 'deleted') {
            return null;
        }

        return $event;
    }

    /** فعالية محمية تتطلّب إدخال كلمة المرور قبل عرض صور الضيف. */
    private function canAccess(array $event): bool
    {
        if (empty($event['password_hash'])) {
            return true;
        }

        return GuestAccessService::isVerified((int) $event['id']);
    }

    private function notFound(): void
    {
        http_response_code(404);
        View::render('errors/404', ['pageTitle' => 'الفعالية غير موجودة'], null);
    }

    private function forbidden(array $event): void
    {
        http_response_code(403);
        View::render('errors/403', [
            'pageTitle' => 'مطلوب كلمة المرور',
            'message'   => 'هذه الفعالية محمية بكلمة مرور — أدخلها من صفحة الرفع لعرض صورك.',
            'backUrl'   => url('/e/' . $event['slug']),
            'backLabel' => 'العودة إلى صفحة الرفع',
        ], null);
    }

    private function missingFile(): void
    {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'الصورة غير متاحة.';
    }
}
