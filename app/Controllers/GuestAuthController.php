<?php

declare(strict_types=1);

namespace Lahdha\Controllers;

use Lahdha\Core\Session;
use Lahdha\Core\View;
use Lahdha\Models\Event;
use Lahdha\Models\GuestIdentity;
use Lahdha\Services\ActivityLogger;
use Lahdha\Services\GuestTokenService;
use Lahdha\Services\RateLimiter;

/**
 * بوابة هوية الضيف قبل الرفع: الاسم + رمز سري من 4 أرقام.
 *
 * - هوية موجودة + رمز صحيح  → يفتح ملفه (صوره السابقة).
 * - هوية موجودة + رمز خاطئ  → رفض (الاسم قد يكون لشخص آخر).
 * - اسم جديد               → تُنشأ هويته ويبدأ الرفع.
 */
final class GuestAuthController
{
    private const ATTEMPTS_PER_MINUTE = 5;

    public function login(array $params = []): void
    {
        $event = $this->event($params);
        if ($event === null) {
            $this->notFound();
            return;
        }

        $eventId = (int) $event['id'];
        $ip = ActivityLogger::ip();

        if (RateLimiter::tooManyAttempts('guest.login_failed', $ip, self::ATTEMPTS_PER_MINUTE, 60, $eventId)) {
            Session::flash('error', 'محاولات كثيرة جدًا — انتظر دقيقة ثم حاول مجددًا.');
            redirect('/e/' . $event['slug']);
        }

        $name = $this->cleanName((string) ($_POST['name'] ?? ''));
        $pin = (string) ($_POST['pin'] ?? '');

        if (mb_strlen($name) < 2) {
            Session::flash('error', 'اكتب اسمًا من حرفين على الأقل.');
            redirect('/e/' . $event['slug']);
        }

        if (preg_match('/^\d{4}$/', $pin) !== 1) {
            Session::flash('error', 'الرمز السري يجب أن يكون 4 أرقام.');
            redirect('/e/' . $event['slug']);
        }

        $existing = GuestIdentity::find($eventId, $name);

        if ($existing !== null) {
            $token = GuestIdentity::verify($eventId, $name, $pin);

            if ($token === null) {
                ActivityLogger::log('guest.login_failed', null, $eventId, ['name' => $name]);

                Session::flash(
                    'error',
                    'هذا الاسم مسجَّل برمز مختلف. إن كان الاسم لك فأدخل رمزك، وإن كان لشخص آخر فأضف تمييزًا (مثل: أحمد ٢).'
                );
                redirect('/e/' . $event['slug']);
            }

            $this->adoptToken($token);
            ActivityLogger::log('guest.login', null, $eventId, ['name' => $name]);

            redirect('/e/' . $event['slug']);
        }

        $token = GuestTokenService::issue();

        if (!GuestIdentity::claim($eventId, $name, password_hash($pin, PASSWORD_DEFAULT), $token)) {
            Session::flash('error', 'تعذّر إنشاء الهوية — حاول مجددًا أو اختر اسمًا آخر.');
            redirect('/e/' . $event['slug']);
        }

        ActivityLogger::log('guest.registered', null, $eventId, ['name' => $name]);

        Session::flash('success', 'أهلاً ' . $name . ' — صورك ستظهر في «صوري» عند العودة.');
        redirect('/e/' . $event['slug']);
    }

    /** تبديل/خروج: يمنح الجهاز رمزًا جديدًا فتعود بوابة الإدخال. */
    public function logout(array $params = []): void
    {
        $event = $this->event($params);
        if ($event === null) {
            $this->notFound();
            return;
        }

        $this->adoptToken(bin2hex(random_bytes(16)));

        Session::flash('success', 'تم تبديل الهوية على هذا الجهاز.');
        redirect('/e/' . $event['slug']);
    }

    // ─────────────────────────── أدوات ───────────────────────────

    private function adoptToken(string $token): void
    {
        GuestTokenService::setCookie($token);
        $_COOKIE[GuestTokenService::cookieName()] = $token;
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

    private function cleanName(string $name): string
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');

        return mb_substr($name, 0, 100);
    }

    private function notFound(): void
    {
        http_response_code(404);
        View::render('errors/404', ['pageTitle' => 'الفعالية غير موجودة'], null);
    }
}
