<?php

declare(strict_types=1);

namespace Lahdha\Core;

/**
 * جلسة آمنة: HttpOnly + Secure + SameSite=Strict + تجديد المعرّف.
 */
final class Session
{
    /**
     * بدء الجلسة عند الحاجة فقط (Lazy).
     *
     * الصفحات العامة (الرئيسية، الباقات، المعرض) لا تلمس الجلسة، فلا تُفتح
     * ولا يُرسَل كوكي — طلب أخف وإمكانية تخزين مؤقت أفضل.
     */
    private static function ensure(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            self::start();
        }
    }

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE || headers_sent()) {
            return;
        }

        $secure = str_starts_with((string) config('app.url', ''), 'https://');

        session_name((string) config('app.session.name', 'lahdha_session'));
        session_set_cookie_params([
            'lifetime' => (int) config('app.session.lifetime', 7200),
            'path'     => '/',
            'domain'   => '',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);

        session_start();
    }

    /**
     * تحرير قفل الجلسة فورًا (مع إبقاء محتواها).
     *
     * ضروري في المسارات الطويلة (SSE) وتقديم الملفات: قفل الجلسة يمنع
     * كل طلبات المتصفح الأخرى (صور/تحديثات) حتى نهاية الطلب.
     */
    public static function close(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
    }

    /** هل يحمل الطلب كوكي جلسة (أي أن الزائر قد يكون مسجّلًا)؟ */
    public static function hasCookie(): bool
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return true;
        }

        $name = (string) config('app.session.name', 'lahdha_session');

        return isset($_COOKIE[$name]);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        self::ensure();

        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        self::ensure();
        $_SESSION[$key] = $value;
    }

    public static function remove(string $key): void
    {
        self::ensure();
        unset($_SESSION[$key]);
    }

    /** رسالة تُعرض مرة واحدة ثم تُحذف. */
    public static function flash(string $key, mixed $value): void
    {
        self::ensure();
        $_SESSION['_flash'][$key] = $value;
    }

    public static function pullFlash(string $key): mixed
    {
        self::ensure();
        $value = $_SESSION['_flash'][$key] ?? null;
        unset($_SESSION['_flash'][$key]);
        return $value;
    }

    public static function regenerate(): void
    {
        self::ensure();

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function destroy(): void
    {
        self::ensure();

        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                [
                    'expires'  => time() - 42000,
                    'path'     => $params['path'],
                    'domain'   => $params['domain'],
                    'secure'   => $params['secure'],
                    'httponly' => $params['httponly'],
                    'samesite' => $params['samesite'] ?? 'Strict',
                ]
            );
        }
        session_destroy();
    }
}
