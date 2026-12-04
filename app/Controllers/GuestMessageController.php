<?php

declare(strict_types=1);

namespace Lahdha\Controllers;

use Lahdha\Models\Event;
use Lahdha\Models\GuestIdentity;
use Lahdha\Models\GuestMessage;
use Lahdha\Services\ActivityLogger;
use Lahdha\Services\GuestAccessService;
use Lahdha\Services\GuestTokenService;
use Lahdha\Services\RateLimiter;
use Lahdha\Services\UploadService;

/**
 * إرسال رسالة من الضيف إلى سجل الضيوف (نص و/أو صوت).
 *
 * - تتطلب هوية الجهاز (اسم + رمز) كما في الرفع.
 * - تُحفظ بحالة pending حتى يعتمدها المضيف.
 * - تحقق كامل من الصوت في الخادم + حدود معدّل.
 */
final class GuestMessageController
{
    public function store(array $params = []): void
    {
        $event = $this->event($params);
        if ($event === null) {
            json_response(['ok' => false, 'message' => 'الفعالية غير موجودة.'], 404);
        }

        $eventId = (int) $event['id'];
        $ip = ActivityLogger::ip();

        // سجل الضيوف مفعّل لهذه الفعالية/الباقة؟
        $limits = Event::limits($event);
        $enabled = (int) ($event['guestbook_enabled'] ?? 0) === 1 && (bool) $limits['allow_guestbook'];

        if (!$enabled) {
            json_response(['ok' => false, 'code' => 'guestbook_disabled', 'message' => 'سجل الضيوف غير مفعّل لهذه الفعالية.'], 403);
        }

        $isExpired = !empty($event['expires_at']) && strtotime((string) $event['expires_at']) < time();
        if ((string) $event['status'] !== 'active' || $isExpired) {
            json_response(['ok' => false, 'message' => 'انتهت مدة الفعالية — لا يمكن إرسال رسائل الآن.'], 403);
        }

        if (!empty($event['password_hash']) && !GuestAccessService::isVerified($eventId)) {
            json_response(['ok' => false, 'code' => 'password_required', 'message' => 'هذه الفعالية محمية — أدخل كلمة المرور أولًا.'], 403);
        }

        // الهوية
        $token = GuestTokenService::current();
        $identity = GuestIdentity::findByToken($eventId, $token);

        if ($identity === null) {
            json_response(['ok' => false, 'code' => 'identity_required', 'message' => 'أدخل اسمك ورمزك السري أولًا.'], 403);
        }

        // حدود المعدّل: محاولات خام ثم رسائل ناجحة
        $attempts = (int) config('upload.guest_message_attempts', 10);
        if (RateLimiter::tooManyAttempts('guest.message_attempt', $ip, $attempts, 60, $eventId)) {
            ActivityLogger::log('guest.message_attempt', null, $eventId, ['result' => 'rate_limited']);
            json_response(['ok' => false, 'code' => 'rate_limited', 'message' => 'محاولات كثيرة — انتظر دقيقة ثم حاول مجددًا.'], 429);
        }
        ActivityLogger::log('guest.message_attempt', null, $eventId, ['result' => 'started']);

        $perMinute = (int) config('upload.guest_message_rate_limit', 5);
        if (RateLimiter::tooManyAttempts('guest.message', $ip, $perMinute, 60, $eventId)) {
            json_response(['ok' => false, 'code' => 'rate_limited', 'message' => 'أرسلت عددًا كبيرًا من الرسائل — انتظر دقيقة.'], 429);
        }

        $maxChars = max(50, (int) config('upload.max_message_chars', 500));

        // النص
        $text = trim((string) ($_POST['message_text'] ?? ''));
        if ($text !== '' && mb_strlen($text) > $maxChars) {
            json_response(['ok' => false, 'code' => 'too_long', 'message' => 'الرسالة طويلة جدًا — الحد ' . $maxChars . ' حرفًا.'], 422);
        }

        // الصوت
        $audio = $_FILES['audio'] ?? null;
        $hasAudio = is_array($audio) && (int) ($audio['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

        if ($text === '' && !$hasAudio) {
            json_response(['ok' => false, 'code' => 'empty', 'message' => 'اكتب رسالة أو سجّل صوتًا أولًا.'], 422);
        }

        $mediaPath = null;

        if ($hasAudio) {
            $maxMb = (int) config('upload.max_audio_mb', 10);
            $folder = trim((string) config('upload.audio', 'audio'), '/') . '/' . $eventId;

            $stored = UploadService::storeAudio($audio, $folder, $maxMb);

            if (!$stored['ok']) {
                ActivityLogger::log('guest.message_attempt', null, $eventId, [
                    'result' => 'invalid_audio',
                    'error'  => (string) $stored['error'],
                ]);

                json_response(['ok' => false, 'code' => 'invalid_audio', 'message' => (string) $stored['error']], 422);
            }

            $mediaPath = (string) $stored['path'];
        }

        try {
            $messageId = GuestMessage::create($eventId, [
                'guest_name'   => (string) $identity['name'],
                'message_text' => $text === '' ? null : $text,
                'media_path'   => $mediaPath,
                'ip_address'   => $ip,
            ]);
        } catch (\Throwable $e) {
            if ($mediaPath !== null) {
                UploadService::delete($mediaPath);
            }
            error_log('guest message failed: ' . $e->getMessage());
            json_response(['ok' => false, 'message' => 'تعذّر حفظ الرسالة — حاول مجددًا.'], 500);
        }

        ActivityLogger::log('guest.message', null, $eventId, [
            'result'    => 'success',
            'message_id' => $messageId,
            'audio'     => $hasAudio,
            'chars'     => mb_strlen($text),
        ]);

        json_response([
            'ok'      => true,
            'message' => 'تم إرسال رسالتك — ستظهر بعد موافقة المضيف.',
            'id'      => $messageId,
        ]);
    }

    /** @return array<string, mixed>|null */
    private function event(array $params): ?array
    {
        $slug = (string) ($params['slug'] ?? '');
        if ($slug === '') {
            return null;
        }

        $event = Event::findBySlug($slug);

        return ($event === null || $event['status'] === 'deleted') ? null : $event;
    }
}
