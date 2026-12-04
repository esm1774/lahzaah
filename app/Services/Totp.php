<?php

declare(strict_types=1);

namespace Lahdha\Services;

/**
 * رمز التحقق بخطوتين (TOTP / RFC 6238) — تنفيذ محلي بلا مكتبات خارجية.
 * متوافق مع Google Authenticator وAuthy.
 */
final class Totp
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /** مفتاح عشوائي بصيغة Base32 (16 حرفًا = 80 بت). */
    public static function generateSecret(int $length = 16): string
    {
        $bytes = random_bytes($length);
        $secret = '';

        for ($i = 0; $i < $length; $i++) {
            $secret .= self::ALPHABET[ord($bytes[$i]) % 32];
        }

        return $secret;
    }

    /** رابط إعداد التطبيق (يُحوَّل إلى QR). */
    public static function provisioningUri(string $secret, string $account, string $issuer = 'Lahdha'): string
    {
        return 'otpauth://totp/' . rawurlencode($issuer . ':' . $account)
            . '?secret=' . $secret
            . '&issuer=' . rawurlencode($issuer)
            . '&algorithm=SHA1&digits=6&period=30';
    }

    /** التحقق من رمز من 6 أرقام (مع هامش ±30 ثانية). */
    public static function verify(string $secret, string $code, int $window = 1): bool
    {
        $code = preg_replace('/\D/', '', $code) ?? '';

        if (strlen($code) !== 6 || $secret === '') {
            return false;
        }

        $slice = (int) floor(time() / 30);

        for ($offset = -$window; $offset <= $window; $offset++) {
            if (hash_equals(self::code($secret, $slice + $offset), $code)) {
                return true;
            }
        }

        return false;
    }

    /** توليد الرمز لشريحة زمنية محددة. */
    public static function code(string $secret, int $slice): string
    {
        $key = self::base32Decode($secret);
        $binary = pack('N*', 0) . pack('N*', $slice);
        $hash = hash_hmac('sha1', $binary, $key, true);

        $offset = ord($hash[19]) & 0x0F;

        $value = ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF);

        return str_pad((string) ($value % 1000000), 6, '0', STR_PAD_LEFT);
    }

    private static function base32Decode(string $secret): string
    {
        $secret = strtoupper(preg_replace('/[^A-Z2-7]/i', '', $secret) ?? '');
        $bits = '';

        for ($i = 0, $len = strlen($secret); $i < $len; $i++) {
            $bits .= str_pad(decbin(strpos(self::ALPHABET, $secret[$i])), 5, '0', STR_PAD_LEFT);
        }

        $output = '';

        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $output .= chr(bindec($byte));
            }
        }

        return $output;
    }
}
