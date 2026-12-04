<?php

declare(strict_types=1);

namespace Lahdha\Services;

use Lahdha\Core\Session;

/**
 * بوابة كلمة مرور الفعالية — جلسة تحقق مؤقتة لكل فعالية.
 * لا تُخزَّن كلمة المرور في الجلسة، بل علم نجاح التحقق فقط.
 */
final class GuestAccessService
{
    private const SESSION_KEY = 'guest_event_access';

    /** هل تحقّق الضيف من كلمة مرور هذه الفعالية في جلسته الحالية؟ */
    public static function isVerified(int $eventId): bool
    {
        $granted = Session::get(self::SESSION_KEY, []);
        if (!is_array($granted)) {
            return false;
        }

        return isset($granted[(string) $eventId]);
    }

    /** تسجيل نجاح التحقق لهذه الفعالية. */
    public static function grant(int $eventId): void
    {
        $granted = Session::get(self::SESSION_KEY, []);
        if (!is_array($granted)) {
            $granted = [];
        }

        $granted[(string) $eventId] = time();
        Session::set(self::SESSION_KEY, $granted);
    }

    /** إلغاء التحقق (عند تغيير كلمة مرور الفعالية من لوحة المضيف). */
    public static function revoke(int $eventId): void
    {
        $granted = Session::get(self::SESSION_KEY, []);
        if (!is_array($granted)) {
            return;
        }

        unset($granted[(string) $eventId]);
        Session::set(self::SESSION_KEY, $granted);
    }

    /**
     * التحقق من كلمة مرور الفعالية.
     * الفعالية بلا كلمة مرور (null) مفتوحة للجميع.
     */
    public static function verifyPassword(?string $passwordHash, string $password): bool
    {
        if ($passwordHash === null || trim($passwordHash) === '') {
            return true;
        }

        return password_verify($password, $passwordHash);
    }
}
