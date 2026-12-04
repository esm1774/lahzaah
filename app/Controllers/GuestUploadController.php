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
use Lahdha\Services\GuestUploadTracker;
use Lahdha\Services\RateLimiter;
use Lahdha\Services\UploadService;

/**
 * رفع صور الضيوف — بلا حساب وبلا تطبيق.
 * كل الفحوصات (الفعالية، كلمة المرور، الحصة، نوع الملف، الحجم) تتم في الخادم.
 */
final class GuestUploadController
{
    /** عدد المحاولات المسموح بها لتقدّم كلمة مرور الفعالية في الدقيقة. */
    private const PASSWORD_ATTEMPTS = 5;

    // ─────────────────────────── التحقق من كلمة مرور الفعالية ───────────────────────────

    public function verify(array $params = []): void
    {
        $event = $this->event($params);
        if ($event === null) {
            json_response(['ok' => false, 'message' => 'الفعالية غير موجودة.'], 404);
        }

        $eventId = (int) $event['id'];
        $ip = ActivityLogger::ip();

        if (RateLimiter::tooManyAttempts('guest.password_failed', $ip, self::PASSWORD_ATTEMPTS, 60, $eventId)) {
            json_response([
                'ok'      => false,
                'code'    => 'rate_limited',
                'message' => 'محاولات كثيرة جدًا — انتظر دقيقة ثم حاول مجددًا.',
            ], 429);
        }

        $password = (string) ($_POST['password'] ?? '');

        if (!GuestAccessService::verifyPassword(
            $event['password_hash'] === null ? null : (string) $event['password_hash'],
            $password
        )) {
            ActivityLogger::log('guest.password_failed', null, $eventId, ['result' => 'failed']);

            json_response([
                'ok'      => false,
                'code'    => 'invalid_password',
                'message' => 'كلمة المرور غير صحيحة.',
            ], 422);
        }

        GuestAccessService::grant($eventId);
        ActivityLogger::log('guest.password', null, $eventId, ['result' => 'success']);
        json_response([
            'ok'      => true,
            'message' => 'تم التحقق — يمكنك الآن رفع صورك.',
        ]);
    }

    // ─────────────────────────── رفع الصور ───────────────────────────

    public function upload(array $params = []): void
    {
        $event = $this->event($params);
        if ($event === null) {
            json_response(['ok' => false, 'message' => 'الفعالية غير موجودة.'], 404);
        }

        $eventId = (int) $event['id'];
        $ip = ActivityLogger::ip();

        // رمز الجهاز الدائم — يُصدره الخادم إن لم يوجد، فترتبط كل صورة بجهاز
        // صاحبها حتى لو تعطّل JavaScript أو مُنع التخزين المحلي.
        $guestToken = GuestTokenService::issue();

        // بصمة الجهاز (إن أرسلها المتصفح) — تُستخدم لاحقًا لاسترجاع الرمز
        // إذا فُقدت الكوكيز/التخزين المحلي.
        $guestFingerprint = GuestTokenService::sanitize(
            (string) ($_POST['guest_fingerprint'] ?? ($_SERVER['HTTP_X_GUEST_FINGERPRINT'] ?? ''))
        );

        // 1) حالة الفعالية: نشطة، غير منتهية، والرفع مفعّل
        $block = $this->uploadBlock($event);
        if ($block !== null) {
            json_response($block, (int) $block['status']);
        }

        // 2) الهوية: لا رفع قبل إدخال الاسم والرمز السري
        $identity = GuestIdentity::findByToken($eventId, $guestToken);

        if ($identity === null) {
            json_response([
                'ok'      => false,
                'code'    => 'identity_required',
                'message' => 'أدخل اسمك ورمزك السري أولًا لتبدأ الرفع.',
            ], 403);
        }

        // 3) كلمة مرور الفعالية — جلسة تحقق مؤقتة
        if (!empty($event['password_hash']) && !GuestAccessService::isVerified($eventId)) {
            json_response([
                'ok'      => false,
                'code'    => 'password_required',
                'message' => 'هذه الفعالية محمية بكلمة مرور — أدخلها للمتابعة.',
            ], 403);
        }

        // 3) سقف المحاولات الخام (منع الإغراق) وسقف الصور المرفوعة فعليًا
        $maxAttempts = (int) config('upload.guest_rate_limit_attempts', 30);
        if (RateLimiter::tooManyAttempts('guest.upload_attempt', $ip, $maxAttempts, 60, $eventId)) {
            ActivityLogger::log('guest.upload_attempt', null, $eventId, ['result' => 'rate_limited', 'ip' => $ip]);

            json_response([
                'ok'      => false,
                'code'    => 'rate_limited',
                'message' => 'تم إرسال عدد كبير من الطلبات خلال وقت قصير — انتظر دقيقة ثم أعد المحاولة.',
            ], 429);
        }

        ActivityLogger::log('guest.upload_attempt', null, $eventId, ['result' => 'started']);

        $maxPerMinute = (int) config('upload.guest_rate_limit', 10);
        if (RateLimiter::tooManyAttempts('guest.upload', $ip, $maxPerMinute, 60, $eventId)) {
            ActivityLogger::log('guest.upload_attempt', null, $eventId, ['result' => 'too_many_uploads']);

            json_response([
                'ok'      => false,
                'code'    => 'rate_limited',
                'message' => 'تم رفع عدد كبير من الصور خلال وقت قصير — انتظر دقيقة ثم أعد المحاولة.',
            ], 429);
        }

        // 4) حصة الباقة
        $limit = $this->mediaLimit($event);
        $used = Media::countForEvent($eventId);

        if ($limit !== null && $used >= $limit) {
            ActivityLogger::log('guest.upload_attempt', null, $eventId, [
                'result' => 'limit_reached',
                'used'   => $used,
                'limit'  => $limit,
            ]);

            json_response([
                'ok'      => false,
                'code'    => 'limit_reached',
                'message' => 'بلغت الحد الأقصى للصور في هذه الفعالية (' . $limit . ' صورة) — قم بترقية باقتك لرفع المزيد.',
                'limit'   => $limit,
                'used'    => $used,
            ], 403);
        }

        // 5) استلام الملف
        if (!$this->postBodyFits()) {
            ActivityLogger::log('guest.upload_attempt', null, $eventId, ['result' => 'too_large']);

            json_response([
                'ok'      => false,
                'code'    => 'too_large',
                'message' => 'حجم الملف أكبر من الحد المسموح في الخادم.',
            ], 422);
        }

        $file = $_FILES['file'] ?? null;
        if (!is_array($file) || !isset($file['error'])) {
            ActivityLogger::log('guest.upload_attempt', null, $eventId, ['result' => 'no_file']);

            json_response([
                'ok'      => false,
                'code'    => 'no_file',
                'message' => 'لم يتم استلام أي ملف — اختر صورة وحاول مجددًا.',
            ], 422);
        }

        if (is_array($file['error'] ?? null)) {
            json_response([
                'ok'      => false,
                'code'    => 'no_file',
                'message' => 'ارفع ملفًا واحدًا في كل طلب.',
            ], 422);
        }

        // 6) الألبوم — يجب أن يكون تابعًا للفعالية نفسها
        $albumId = $this->resolveAlbumId($eventId, $_POST['album_id'] ?? null);
        // الاسم يأتي من الهوية المسجّلة — لا يُقبل اسم من العميل
        $guestName = mb_substr((string) $identity['name'], 0, 100);

        // 7) منع التكرار: بصمة الملف قبل حفظه
        $tmpPath = (string) ($file['tmp_name'] ?? '');
        $fileHash = ($tmpPath !== '' && is_file($tmpPath)) ? (string) @hash_file('sha256', $tmpPath) : '';

        if ($fileHash !== '') {
            $duplicate = Media::findByFileHash($eventId, $fileHash);
            if ($duplicate !== null) {
                ActivityLogger::log('guest.upload_attempt', null, $eventId, [
                    'result'  => 'duplicate',
                    'media_id' => (int) $duplicate['id'],
                ]);

                json_response([
                    'ok'        => true,
                    'duplicate' => true,
                    'message'   => 'هذه الصورة مرفوعة مسبقًا في هذه الفعالية — لم تُضف مرة أخرى.',
                    'media'     => [
                        'id'     => (int) $duplicate['id'],
                        'status' => (string) $duplicate['status'],
                    ],
                    'used'      => $used,
                    'remaining' => $limit === null ? null : max(0, $limit - $used),
                ]);
            }
        }

        // 8) الفحص الكامل للملف (امتداد + MIME + Magic Bytes + getimagesize + الحجم)
        $maxMb = (int) config('upload.max_image_mb', 20);
        $folder = trim((string) config('upload.media', 'media'), '/') . '/' . $eventId;

        $stored = UploadService::storeImage($file, $folder, $maxMb);

        if (!$stored['ok']) {
            ActivityLogger::log('guest.upload_attempt', null, $eventId, [
                'result' => 'rejected',
                'error'  => (string) $stored['error'],
            ]);

            json_response([
                'ok'      => false,
                'code'    => 'invalid_file',
                'message' => (string) $stored['error'],
            ], 422);
        }

        // 8ب) توليد نسخة العرض الصغيرة الآن (توزيع حمل المعالجة بدل تكدّسه عند فتح المعرض)
        try {
            \Lahdha\Services\DisplayImage::ensure((string) $stored['path'], 600);
        } catch (\Throwable $e) {
            error_log('thumb generation failed: ' . $e->getMessage());
        }

        // 9) الحفظ في قاعدة البيانات — الرمز الصادر في بداية الطلب
        $guestToken = $guestToken ?? GuestTokenService::current();

        try {
            $mediaId = Media::create($eventId, [
                'album_id'          => $albumId,
                'storage_path'      => (string) $stored['path'],
                'original_filename' => mb_substr(
                    basename(str_replace('\\', '/', (string) ($file['name'] ?? ''))),
                    0,
                    255
                ),
                'mime_type'         => (string) $stored['mime'],
                'media_type'        => 'image',
                'size_bytes'        => (int) $stored['size'],
                'file_hash'         => $fileHash === '' ? null : $fileHash,
                'width'             => $stored['width'] === null ? null : (int) $stored['width'],
                'height'            => $stored['height'] === null ? null : (int) $stored['height'],
                'guest_name'        => $guestName,
                'ip_address'        => $ip,
                'guest_token'       => $guestToken,
                'guest_fingerprint' => $guestFingerprint,
                'status'            => 'pending',
            ]);
        } catch (\Throwable $e) {
            UploadService::delete((string) $stored['path']);
            error_log('guest upload failed: ' . $e->getMessage());

            json_response([
                'ok'      => false,
                'code'    => 'server_error',
                'message' => 'تعذّر حفظ الصورة على الخادم — حاول مجددًا.',
            ], 500);
        }

        ActivityLogger::log('guest.upload', null, $eventId, [
            'result'   => 'success',
            'media_id' => $mediaId,
            'guest'    => $guestName,
            'size'     => (int) $stored['size'],
        ]);

        // تسجيل الصورة في جلسة الضيف حتى يتمكن من رؤيتها لاحقًا في «صوري»
        GuestUploadTracker::remember($eventId, $mediaId);

        $used++;
        json_response([
            'ok'      => true,
            'message' => 'تم رفع الصورة بنجاح — بانتظار موافقة المضيف.',
            'media'   => [
                'id'    => $mediaId,
                'width' => $stored['width'] === null ? null : (int) $stored['width'],
                'height' => $stored['height'] === null ? null : (int) $stored['height'],
                'size'  => (int) $stored['size'],
            ],
            'used'      => $used,
            'remaining' => $limit === null ? null : max(0, $limit - $used),
            'limit'     => $limit,
        ]);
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
        if ($event === null || $event['status'] === 'deleted') {
            return null;
        }

        return $event;
    }

    /**
     * سبب منع الرفع (إن وُجد) — يرجع مصفوفة جاهزة للرد.
     *
     * @param array<string, mixed> $event
     * @return array<string, mixed>|null
     */
    private function uploadBlock(array $event): ?array
    {
        if ((string) $event['status'] !== 'active') {
            return [
                'ok' => false, 'status' => 403, 'code' => 'event_ended',
                'message' => 'انتهت هذه الفعالية ولم يعد الرفع متاحًا.',
            ];
        }

        if (!\Lahdha\Services\EventLifecycle::isUploadOpen($event)) {
            return [
                'ok' => false, 'status' => 403, 'code' => 'expired',
                'message' => 'انتهت صلاحية رفع الصور لهذه الفعالية.',
            ];
        }

        if ((int) $event['upload_enabled'] !== 1) {
            return [
                'ok' => false, 'status' => 403, 'code' => 'uploads_closed',
                'message' => 'رفع الصور موقوف حاليًا لهذه الفعالية.',
            ];
        }

        return null;
    }

    /**
     * الحد الأقصى لعدد الصور في الفعالية (أصغر قيمة بين حدود الباقة وحدود الفعالية).
     *
     * @param array<string, mixed> $event
     */
    private function mediaLimit(array $event): ?int
    {
        $limits = Event::limits($event);
        $candidates = [];

        if ($limits['max_media'] !== null && (int) $limits['max_media'] > 0) {
            $candidates[] = (int) $limits['max_media'];
        }

        if ((int) $limits['max_uploads'] > 0) {
            $candidates[] = (int) $limits['max_uploads'];
        }

        return $candidates === [] ? null : min($candidates);
    }

    /** يتحقق أن الألبوم المطلوب ينتمي للفعالية نفسها. */
    private function resolveAlbumId(int $eventId, mixed $raw): ?int
    {
        if ($raw === null || $raw === '' || !is_numeric($raw)) {
            return null;
        }

        $albumId = (int) $raw;
        if ($albumId <= 0) {
            return null;
        }

        $album = Album::find($albumId);
        if ($album === null || (int) $album['event_id'] !== $eventId) {
            return null;
        }

        return $albumId;
    }

    /** اسم الضيف — نص قصير يُحفظ كما هو ويُعرض مُرمَّزًا (htmlspecialchars). */
    private function cleanGuestName(mixed $raw): ?string
    {
        $name = trim((string) $raw);
        $name = (string) preg_replace('/[\x00-\x1F\x7F]/u', '', $name);
        $name = trim(mb_substr($name, 0, 100));

        return $name === '' ? null : $name;
    }

    /** هل تجاوزت البيانات المرسلة حد post_max_size في PHP؟ */
    private function postBodyFits(): bool
    {
        $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
        $postMax = $this->phpSizeToBytes((string) ini_get('post_max_size'));

        if ($contentLength === 0 || $postMax <= 0) {
            return true;
        }

        return $contentLength < $postMax;
    }

    /** تحويل حجم PHP (40M, 512K, 1G) إلى عدد بالoctets. */
    private function phpSizeToBytes(string $value): int
    {
        $value = trim($value);
        if ($value === '') {
            return 0;
        }

        $unit = strtolower(substr($value, -1));
        $number = (float) $value;

        return (int) match ($unit) {
            'g'     => $number * 1024 * 1024 * 1024,
            'm'     => $number * 1024 * 1024,
            'k'     => $number * 1024,
            default => $number,
        };
    }
}
