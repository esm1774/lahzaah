<?php

declare(strict_types=1);

namespace Lahdha\Controllers;

use Lahdha\Core\View;
use Lahdha\Models\Album;
use Lahdha\Models\Event;
use Lahdha\Models\GuestIdentity;
use Lahdha\Models\Media;
use Lahdha\Services\ActivityLogger;
use Lahdha\Services\GuestAccessService;
use Lahdha\Services\GuestTokenService;
use Lahdha\Core\Session;
use Lahdha\Services\GuestUploadTracker;

/**
 * صفحة الضيف العامة على رابط الـ QR (/e/{slug}).
 * تعرض نموذج رفع الصور، أو بوابة كلمة المرور إن كانت الفعالية محمية.
 */
final class PublicEventController
{
    public function show(array $params = []): void
    {
        $slug = (string) ($params['slug'] ?? '');
        $event = $slug === '' ? null : Event::findBySlug($slug);

        if ($event === null || $event['status'] === 'deleted') {
            http_response_code(404);
            View::render('errors/404', ['pageTitle' => 'الفعالية غير موجودة'], null);
            return;
        }

        $eventId = (int) $event['id'];

        // رابط شخصي (?t=…) — يثبّت رمز الجهاز ثم يزيل الرمز من شريط العنوان
        $tokenParam = GuestTokenService::sanitize((string) ($_GET['t'] ?? ''));
        if ($tokenParam !== null) {
            GuestTokenService::setCookie($tokenParam);
            ActivityLogger::log('guest.token_claimed', null, $eventId, ['via' => 'guest_page']);
            redirect('/e/' . $event['slug']);
        }

        // كل ضيف يفتح رابط الـ QR يحصل على رمز دائم (كوكي) يربط جهازه بصوره،
        // فيجد صوره عند مسح الرمز مرة أخرى — حتى لو تعطّل JavaScript.
        GuestTokenService::issue();

        // هل الجهاز مسجّل بهوية ضيف في هذه الفعالية؟
        $identity = GuestIdentity::findByToken($eventId, GuestTokenService::current());

        // لا يمكن الوصول بعد انتهاء فترة السماح (حُذف المحتوى)
        if (\Lahdha\Services\EventLifecycle::state($event) === 'purged') {
            http_response_code(410);
            \Lahdha\Core\View::render('errors/410', [
                'pageTitle' => 'انتهت مدة الاحتفاظ — لحظة',
                'message'   => 'انتهت فترة الاحتفاظ بهذه الفعالية وتم حذف صورها. تواصل مع المضيف إن كنت تحتاج نسخة.',
            ], null);
            return;
        }

        $isExpired = !\Lahdha\Services\EventLifecycle::isUploadOpen($event);
        $uploadClosed = $isExpired;
        $lifecycle = [
            'state'        => \Lahdha\Services\EventLifecycle::state($event),
            'upload_until' => (string) ($event['upload_until'] ?? ''),
            'grace_until'  => (string) ($event['grace_until'] ?? ''),
            'days_left'    => \Lahdha\Services\EventLifecycle::daysLeft($event),
        ];

        $requiresPassword = !empty($event['password_hash'])
            && !GuestAccessService::isVerified($eventId);

        // بوابة الهوية: لا رفع ولا عرض صور قبل إدخال الاسم والرمز السري
        if (!$requiresPassword && $identity === null) {
            View::render('events/gate', [
                'pageTitle' => (string) $event['title'] . ' — لحظة',
                'active'    => '',
                'event'     => $event,
                'error'     => Session::pullFlash('error'),
                'success'   => Session::pullFlash('success'),
            ]);
            return;
        }

        $limits = Event::limits($event);
        $guestbookEnabled = !$requiresPassword
            && (int) ($event['guestbook_enabled'] ?? 0) === 1
            && (bool) $limits['allow_guestbook'];
        $limit = $this->mediaLimit($limits);
        $used = Media::countForEvent($eventId);

        // لا نكشف صور الضيف قبل اجتياز بوابة كلمة المرور
        $myUploads = $requiresPassword ? [] : $this->myUploads($eventId, 6);
        $myUploadsCount = $requiresPassword ? 0 : $this->myUploadsCount($eventId);

        // رابط شخصي يحمل الرمز — احتياطي إن فُقدت كوكيز الجهاز
        $guestToken = GuestTokenService::current();
        $personalUrl = ($myUploads === [] || $guestToken === null)
            ? ''
            : absolute_url('/e/' . $event['slug'] . '/my-uploads?t=' . $guestToken);

        View::render('events/guest', [
            'pageTitle'       => (string) $event['title'] . ' — لحظة',
            'active'          => '',
            'event'           => $event,
            'albums'          => Album::forEvent($eventId),
            'uploadClosed'    => $uploadClosed,
            'isExpired'       => $isExpired,
            'lifecycle'       => $lifecycle,
            'requiresPassword' => $requiresPassword,
            'limits'          => $limits,
            'limit'           => $limit,
            'used'            => $used,
            'remaining'       => $limit === null ? null : max(0, $limit - $used),
            'maxSizeMb'       => (int) config('upload.max_image_mb', 20),
            'uploadUrl'       => url('/e/' . $event['slug'] . '/upload'),
            'verifyUrl'       => url('/e/' . $event['slug'] . '/verify'),
            'myUploadsCount'  => $myUploadsCount,
            'myUploads'       => $myUploads,
            'personalUrl'     => $personalUrl,
            'identityName'    => $identity === null ? '' : (string) $identity['name'],
            'guestbookEnabled' => $guestbookEnabled,
            'messageUrl'      => url('/e/' . $event['slug'] . '/message'),
            'maxMessageChars' => (int) config('upload.max_message_chars', 500),
            'maxAudioSeconds' => (int) config('upload.max_audio_seconds', 60),
            'scripts'         => $guestbookEnabled
                ? ['guest-token.js', 'upload.js', 'guestbook.js']
                : ['guest-token.js', 'upload.js'],
        ]);
    }

    /**
     * أحدث صور الضيف على هذا الجهاز — لعرضها مباشرة في صفحة الرفع.
     *
     * @return array<int, array<string, mixed>>
     */
    private function myUploads(int $eventId, int $limit): array
    {
        $token = GuestTokenService::current();
        $rows = $token === null ? [] : Media::findByGuestToken($eventId, $token);

        return array_slice($rows, 0, max(0, $limit));
    }

    /**
     * عدد صور الضيف في هذه الفعالية — من رمز الجهاز ومن سجل الجلسة.
     */
    private function myUploadsCount(int $eventId): int
    {
        $count = GuestUploadTracker::count($eventId);

        $token = GuestTokenService::current();
        if ($token !== null) {
            $count = max($count, count(Media::findByGuestToken($eventId, $token)));
        }

        return $count;
    }

    /**
     * الحد الأقصى للصور — أصغر قيمة بين حدود الباقة وحدود الفعالية.
     *
     * @param array<string, mixed> $limits
     */
    private function mediaLimit(array $limits): ?int
    {
        $candidates = [];

        if ($limits['max_media'] !== null && (int) $limits['max_media'] > 0) {
            $candidates[] = (int) $limits['max_media'];
        }

        if ((int) $limits['max_uploads'] > 0) {
            $candidates[] = (int) $limits['max_uploads'];
        }

        return $candidates === [] ? null : min($candidates);
    }
}
