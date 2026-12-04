<?php

declare(strict_types=1);

namespace Lahdha\Services;

/**
 * رمز الضيف الدائم — يربط جهاز الضيف بصوره عبر زيارات متعددة.
 *
 * الآلية:
 *  1) المتصفح يولّد رمزًا عشوائيًا (UUID) ويخزّنه في localStorage.
 *  2) يُنشر الرمز في كوكي دائم (سنة) — فينجو من انتهاء جلسة PHP.
 *  3) كل رفع يُرفق الرمز، فيُخزَّن على صف الوسائط.
 *  4) «صوري» تبحث بالرمز — فيجد الضيف صوره مهما مرّت الجلسات.
 *
 * عند تعذّر localStorage (تصفّح خاص) تُستخدم بصمة الجهاز بديلًا:
 * تجزئة ثابتة لخصائص المتصفح — أضعف أمنيًا لأنها مشتقّة من خصائص
 * عامة، لكنها أفضل من فقدان الوصول تمامًا.
 */
final class GuestTokenService
{
    /** أطوال الرمز المسموحة (UUID بلا شرطات = 32، بصمة sha256 = 64). */
    private const MIN_LENGTH = 16;
    private const MAX_LENGTH = 64;

    /**
     * رمز الضيف الحالي — من الكوكي الدائم، ثم ترويسة الطلب، ثم حقل النموذج.
     */
    public static function current(): ?string
    {
        $cookie = $_COOKIE[self::cookieName()] ?? '';
        $token = self::sanitize((string) $cookie);
        if ($token !== null) {
            return $token;
        }

        $header = $_SERVER['HTTP_X_GUEST_TOKEN'] ?? '';
        $token = self::sanitize((string) $header);
        if ($token !== null) {
            return $token;
        }

        return self::sanitize((string) ($_POST['guest_token'] ?? ''));
    }

    /**
     * الرمز الحالي أو رمز جديد يُصدره الخادم ويُثبَّت في كوكي دائم.
     *
     * الإصدار من الخادم (لا من المتصفح فقط) يضمن أن كل ضيف يفتح رابط
     * الـ QR يملك رمزًا حتى لو تعطّل JavaScript أو مُنع التخزين المحلي.
     */
    public static function issue(): string
    {
        $current = self::current();

        if ($current !== null) {
            // رمز موجود من طلب سابق (كوكي/ترويسة/نموذج) ولم يُرسَل كوكي بعد
            if (!isset($_COOKIE[self::cookieName()]) || $_COOKIE[self::cookieName()] !== $current) {
                self::setCookie($current);
            }

            return $current;
        }

        $token = bin2hex(random_bytes(16));
        self::setCookie($token);

        // متاح في الطلب الحالي دون انتظار الطلب التالي
        $_COOKIE[self::cookieName()] = $token;

        return $token;
    }

    /** تثبيت الرمز في كوكي دائم (سنة افتراضيًا). */
    public static function setCookie(string $token): void
    {
        if (headers_sent()) {
            return;
        }

        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        setcookie(self::cookieName(), $token, [
            'expires'  => time() + self::maxAge(),
            'path'     => '/',
            'secure'   => $secure,
            'httponly' => false, // يقرأه guest-token.js للمزامنة مع localStorage
            'samesite' => 'Lax',
        ]);
    }

    /** اسم كوكي رمز الضيف. */
    public static function cookieName(): string
    {
        return (string) config('guest.token_cookie', 'lahdha_guest');
    }

    /** عمر الكوكي بالثواني. */
    public static function maxAge(): int
    {
        return max(3600, (int) config('guest.token_max_age', 31536000));
    }

    /**
     * التحقق من صلاحية الرمز — يقبل الحروف والأرقام والشرطة والشرطة السفلية فقط.
     *
     * محارف محدودة عمدًا: الرمز يصل في ترويسة HTTP وكوكي، ولا نريد
     * أي محرف قد يكسر التحليل أو يسمح بحقن ترويسات.
     */
    public static function sanitize(string $raw): ?string
    {
        $raw = trim($raw);

        if (strlen($raw) < self::MIN_LENGTH || strlen($raw) > self::MAX_LENGTH) {
            return null;
        }

        if (!preg_match('/^[A-Za-z0-9_-]+$/', $raw)) {
            return null;
        }

        return $raw;
    }
}
