<?php

declare(strict_types=1);

namespace Lahdha\Core;

use Lahdha\Models\User;

/**
 * حالة المصادقة الحالية (معتمدة على معرّف المستخدم في الجلسة).
 */
final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;

    public static function id(): ?int
    {
        // لا نفتح جلسة لمن لا يملك كوكي جلسة أصلًا (زائر جديد)
        // حتى تبقى الصفحات العامة بلا جلسة/كوكي وتكون أخف وقابلة للتخزين.
        if (!Session::hasCookie() && session_status() !== PHP_SESSION_ACTIVE) {
            return null;
        }

        $id = Session::get('user_id');

        return is_numeric($id) ? (int) $id : null;
    }

    public static function check(): bool
    {
        return self::id() !== null;
    }

    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$user;
        }

        self::$loaded = true;
        $id = self::id();
        if ($id === null) {
            return null;
        }

        $user = User::find($id);
        if ($user === null) {
            // الحساب حُذف — إنهاء الجلسة
            self::logout();
            return null;
        }

        self::$user = $user;
        return $user;
    }

    /** تسجيل دخول مع تجديد معرّف الجلسة (منع Session Fixation). */
    public static function login(int $userId): void
    {
        Session::regenerate();
        Session::set('user_id', $userId);
        self::$user = null;
        self::$loaded = false;
    }

    public static function logout(): void
    {
        self::$user = null;
        self::$loaded = false;
        Session::destroy();
    }
}
