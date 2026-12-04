<?php

declare(strict_types=1);

namespace Lahdha\Services;

use Lahdha\Core\Database;

/**
 * إشعارات واتساب — مزوّد قابل للتبديل:
 * - none: تُسجَّل فقط (بدون إرسال)
 * - callmebot: إرسال سريع لرقم الإدارة عبر CallMeBot API
 * - meta: WhatsApp Cloud API (Meta) — يحتاج توكن ومعرّف رقم
 */
final class WhatsApp
{
    public static function adminNumber(): string
    {
        return (string) Settings::get('whatsapp_admin', (string) config('app.whatsapp.admin', ''));
    }

    public static function normalize(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone) ?? '';

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }
        if (str_starts_with($digits, '0')) {
            $digits = '966' . substr($digits, 1);
        } elseif (str_starts_with($digits, '5') && strlen($digits) === 9) {
            $digits = '966' . $digits;
        }

        return $digits;
    }

    /** @return array{ok: bool, status: string, error: ?string} */
    public static function send(string $to, string $message, string $type = 'admin'): array
    {
        $phone = self::normalize($to);
        $provider = strtolower((string) config('app.whatsapp.provider', 'none'));

        if ($phone === '' || strlen($phone) < 9) {
            return ['ok' => false, 'status' => 'failed', 'error' => 'رقم واتساب غير صالح.'];
        }

        $pdo = Database::connection();
        $insert = $pdo->prepare(
            "INSERT INTO whatsapp_notifications (type, to_phone, message, provider, status, created_at)
             VALUES (:type, :phone, :message, :provider, 'queued', NOW())"
        );
        $insert->execute([
            'type' => $type, 'phone' => '+' . $phone,
            'message' => mb_substr($message, 0, 3000), 'provider' => $provider,
        ]);
        $id = (int) $pdo->lastInsertId();

        $result = match ($provider) {
            'callmebot' => self::viaCallMeBot($phone, $message),
            'meta'      => self::viaMeta($phone, $message),
            default     => ['ok' => false, 'status' => 'skipped', 'error' => 'لم يُفعّل مزوّد واتساب بعد.'],
        };

        $update = $pdo->prepare(
            'UPDATE whatsapp_notifications
             SET status = :status, error = :error, sent_at = :sent WHERE id = :id'
        );
        $update->execute([
            'status' => $result['status'],
            'error'  => $result['error'] !== null ? mb_substr($result['error'], 0, 500) : null,
            'sent'   => $result['ok'] ? date('Y-m-d H:i:s') : null,
            'id'     => $id,
        ]);

        return $result;
    }

    /** @return array{ok: bool, status: string, error: ?string} */
    private static function viaCallMeBot(string $phone, string $message): array
    {
        $key = (string) config('app.whatsapp.callmebot_key', '');

        if ($key === '') {
            return ['ok' => false, 'status' => 'skipped', 'error' => 'مفتاح CallMeBot غير مضبوط.'];
        }

        $url = 'https://api.callmebot.com/whatsapp.php?' . http_build_query([
            'phone'  => '+' . $phone,
            'text'   => $message,
            'apikey' => $key,
        ]);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $body = (string) curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code >= 200 && $code < 300 && stripos($body, 'error') === false) {
            return ['ok' => true, 'status' => 'sent', 'error' => null];
        }

        return ['ok' => false, 'status' => 'failed', 'error' => 'CallMeBot: HTTP ' . $code . ' ' . mb_substr(strip_tags($body), 0, 200)];
    }

    /** @return array{ok: bool, status: string, error: ?string} */
    private static function viaMeta(string $phone, string $message): array
    {
        $token = (string) config('app.whatsapp.meta_token', '');
        $phoneId = (string) config('app.whatsapp.meta_phone_id', '');

        if ($token === '' || $phoneId === '') {
            return ['ok' => false, 'status' => 'skipped', 'error' => 'بيانات Meta غير مضبوطة.'];
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'to'                => $phone,
            'type'              => 'text',
            'text'              => ['body' => $message],
        ];

        $ch = curl_init('https://graph.facebook.com/v20.0/' . rawurlencode($phoneId) . '/messages');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        ]);
        $body = (string) curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $data = json_decode($body, true);

        if ($code >= 200 && $code < 300 && isset($data['messages'][0]['id'])) {
            return ['ok' => true, 'status' => 'sent', 'error' => null];
        }

        return [
            'ok' => false,
            'status' => 'failed',
            'error' => 'Meta: ' . mb_substr((string) ($data['error']['message'] ?? ('HTTP ' . $code)), 0, 200),
        ];
    }
}
