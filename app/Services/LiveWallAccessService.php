<?php

declare(strict_types=1);

namespace Lahdha\Services;

use Lahdha\Core\Session;

/**
 * بوابة الجدار الحي — جلسة تحقق مؤقتة لكل فعالية.
 * رمز الجدار الحي مخزَّن مشفّرًا (password_hash) ولا يُحفظ في الجلسة، بل علم نجاح التحقق فقط.
 */
final class LiveWallAccessService
{
    private const SESSION_KEY = 'live_wall_access';

    /** هل تحقّق المستخدم من رمز الجدار الحي لهذه الفعالية في جلسته الحالية؟ */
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

    /** إلغاء التحقق (عند تغيير رمز الجدار الحي من لوحة المضيف). */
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
     * التحقق من رمز الجدار الحي.
     * الفعالية بلا رمز (null) مفتوحة للجميع.
     */
    public static function verifyPasscode(?string $passcodeHash, string $passcode): bool
    {
        if ($passcodeHash === null || trim($passcodeHash) === '') {
            return true;
        }

        return password_verify($passcode, $passcodeHash);
    }
}
