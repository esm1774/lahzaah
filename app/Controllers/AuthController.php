<?php

declare(strict_types=1);

namespace Lahdha\Controllers;

use Lahdha\Core\Auth;
use Lahdha\Core\Session;
use Lahdha\Core\View;
use Lahdha\Models\AuthToken;
use Lahdha\Models\User;
use Lahdha\Services\ActivityLogger;
use Lahdha\Services\MailService;
use Lahdha\Services\RateLimiter;
use Throwable;

final class AuthController
{
    // ─────────────────────────── التسجيل ───────────────────────────

    public function showRegister(array $params = []): void
    {
        if (Auth::check()) {
            header('Location: ' . url('/dashboard'));
            exit;
        }
        View::render('auth/register', [
            'pageTitle' => 'إنشاء حساب جديد — لحظة',
            'active'    => 'register',
            'errors'    => [],
            'old'       => [],
        ]);
    }

    public function register(array $params = []): void
    {
        $ip = ActivityLogger::ip();

        if (RateLimiter::tooManyAttempts('auth.register', $ip, 5, 600)) {
            ActivityLogger::log('auth.register_rate_limited');
            $this->renderRegister(['التسجيل متوقف مؤقتًا — حاول بعد قليل.'], $_POST);
            return;
        }

        $email = trim((string) ($_POST['email'] ?? ''));
        $name = trim((string) ($_POST['name'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirmation'] ?? '');

        $errors = $this->validateRegistration($email, $name, $password, $confirm);
        if ($errors !== []) {
            $this->renderRegister($errors, $_POST);
            return;
        }

        if (User::emailExists($email)) {
            $this->renderRegister(['هذا البريد مسجّل مسبقًا — سجّل الدخول بدلاً من ذلك.'], $_POST);
            return;
        }

        try {
            $userId = User::create($email, $name, password_hash($password, PASSWORD_DEFAULT));
        } catch (Throwable $e) {
            if (str_contains($e->getMessage(), '1062')) {
                $this->renderRegister(['هذا البريد مسجّل مسبقًا — سجّل الدخول بدلاً من ذلك.'], $_POST);
                return;
            }
            throw $e;
        }

        // ربط المستخدم بالباقة المجانية تم داخل User::create
        ActivityLogger::log('auth.register', $userId);

        // تفعيل الحساب عبر رابط تحقق بالبريد (24 ساعة)
        try {
            $token = AuthToken::create($userId, AuthToken::TYPE_EMAIL_VERIFY, 86400);
            $sent = MailService::send(
                $email,
                'تأكيد بريدك في لحظة',
                $this->emailVerificationMail($name, absolute_url('/verify-email?token=' . $token))
            );

            if (!$sent) {
                Session::flash('error', 'تم إنشاء حسابك، لكن تعذّر إرسال بريد التأكيد الآن. استخدم «إعادة إرسال رابط التأكيد» من لوحة التحكم لاحقًا.');
            }
        } catch (Throwable $e) {
            error_log('register mail: ' . $e->getMessage());
            Session::flash('error', 'تم إنشاء حسابك، لكن تعذّر إرسال بريد التأكيد الآن.');
        }

        // دخول تلقائي بعد التسجيل
        Auth::login($userId);
        Session::flash('success', 'مرحبًا بك في لحظة! تم إنشاء حسابك ودخولك تلقائيًا.');
        header('Location: ' . url('/dashboard'));
        exit;
    }

    /** @return array<int, string> */
    private function validateRegistration(string $email, string $name, string $password, string $confirm): array
    {
        $errors = [];
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'يرجى إدخال بريد إلكتروني صحيح.';
        }
        if (mb_strlen($name) > 100) {
            $errors[] = 'الاسم لا يتجاوز 100 حرف.';
        }
        if (mb_strlen($password) < 8) {
            $errors[] = 'كلمة المرور يجب ألا تقل عن 8 أحرف.';
        }
        if ($password !== $confirm) {
            $errors[] = 'كلمتا المرور غير متطابقتين.';
        }
        return $errors;
    }

    private function renderRegister(array $errors, array $old): void
    {
        View::render('auth/register', [
            'pageTitle' => 'إنشاء حساب جديد — لحظة',
            'active'    => 'register',
            'errors'    => $errors,
            'old'       => [
                'email' => (string) ($old['email'] ?? ''),
                'name'  => (string) ($old['name'] ?? ''),
            ],
        ]);
    }

    // ─────────────────────────── تسجيل الدخول ───────────────────────────

    public function showLogin(array $params = []): void
    {
        if (Auth::check()) {
            header('Location: ' . url('/dashboard'));
            exit;
        }
        View::render('auth/login', [
            'pageTitle' => 'تسجيل الدخول — لحظة',
            'active'    => 'login',
            'errors'    => [],
            'old'       => [],
        ]);
    }

    public function login(array $params = []): void
    {
        $ip = ActivityLogger::ip();
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        // الحد من المحاولات يُحتسب على أساس الفشل السابق
        if (RateLimiter::tooManyAttempts('auth.login_failed', $ip, 5, 60)) {
            ActivityLogger::log('auth.login_rate_limited');
            $this->renderLogin(['عدد محاولات الدخول تجاوز الحد المسموح — حاول مرة أخرى بعد دقيقة.'], $email);
            return;
        }

        $user = User::findByEmail($email);

        if ($user === null || !password_verify($password, $user['password_hash'])) {
            ActivityLogger::log('auth.login_failed', $user !== null ? (int) $user['id'] : null, null, [
                'email' => $email,
            ]);
            $this->renderLogin(['بيانات الدخول غير صحيحة.'], $email);
            return;
        }

        // تجديد معرّف الجلسة بعد الدخول الناجح (منع Session Fixation)
        Auth::login((int) $user['id']);
        ActivityLogger::log('auth.login', (int) $user['id']);

        Session::flash('success', 'أهلًا بك من جديد، ' . ($user['name'] ?: 'صديقنا') . '!');
        header('Location: ' . url('/dashboard'));
        exit;
    }

    private function renderLogin(array $errors, string $oldEmail = ''): void
    {
        View::render('auth/login', [
            'pageTitle' => 'تسجيل الدخول — لحظة',
            'active'    => 'login',
            'errors'    => $errors,
            'old'       => ['email' => $oldEmail],
        ]);
    }

    // ─────────────────────────── تسجيل الخروج ───────────────────────────

    public function logout(array $params = []): void
    {
        $userId = Auth::id();
        if ($userId !== null) {
            ActivityLogger::log('auth.logout', $userId);
        }
        Auth::logout();
        Session::flash('success', 'تم تسجيل خروجك بنجاح.');
        header('Location: ' . url('/'));
        exit;
    }

    // ─────────────────────────── استعادة كلمة المرور ───────────────────────────

    public function showForgot(array $params = []): void
    {
        View::render('auth/forgot_password', [
            'pageTitle' => 'استعادة كلمة المرور — لحظة',
            'active'    => 'forgot',
        ]);
    }

    public function forgot(array $params = []): void
    {
        $ip = ActivityLogger::ip();

        if (RateLimiter::tooManyAttempts('auth.password_reset', $ip, 5, 600)) {
            ActivityLogger::log('auth.password_reset_rate_limited');
            Session::flash('error', 'عدد الطلبات تجاوز الحد المسموح — حاول بعد قليل.');
            header('Location: ' . url('/forgot-password'));
            exit;
        }

        $email = trim((string) ($_POST['email'] ?? ''));
        $user = User::findByEmail($email);

        if ($user !== null) {
            try {
                $token = AuthToken::create((int) $user['id'], AuthToken::TYPE_PASSWORD_RESET, 3600);
                MailService::send(
                    $email,
                    'إعادة تعيين كلمة المرور — لحظة',
                    $this->passwordResetMail(
                        (string) ($user['name'] ?: ''),
                        absolute_url('/reset-password?token=' . $token)
                    )
                );
            } catch (Throwable $e) {
                error_log('forgot mail: ' . $e->getMessage());
            }
        }

        // رسالة موحّدة بغض النظر عن وجود البريد (منع كشف الحسابات)
        ActivityLogger::log('auth.password_reset_requested', $user !== null ? (int) $user['id'] : null, null, [
            'email' => $email,
        ]);
        Session::flash('success', 'إذا كان البريد مسجّلًا لدينا فسيصلك رابط إعادة التعيين خلال دقائق.');
        header('Location: ' . url('/forgot-password'));
        exit;
    }

    public function showReset(array $params = []): void
    {
        $token = (string) ($_GET['token'] ?? '');
        $row = AuthToken::findValid($token, AuthToken::TYPE_PASSWORD_RESET);

        if ($row === null) {
            Session::flash('error', 'رابط إعادة التعيين غير صالح أو انتهت صلاحيةه (ساعتان).');
            header('Location: ' . url('/forgot-password'));
            exit;
        }

        View::render('auth/reset_password', [
            'pageTitle' => 'تعيين كلمة مرور جديدة — لحظة',
            'active'    => 'reset',
            'token'     => $token,
            'errors'    => [],
        ]);
    }

    public function reset(array $params = []): void
    {
        $token = (string) ($_POST['token'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirmation'] ?? '');

        $row = AuthToken::findValid($token, AuthToken::TYPE_PASSWORD_RESET);

        $errors = [];
        if ($row === null) {
            $errors[] = 'رابط إعادة التعيين غير صالح أو انتهت صلاحيةه.';
        }
        if (mb_strlen($password) < 8) {
            $errors[] = 'كلمة المرور يجب ألا تقل عن 8 أحرف.';
        }
        if ($password !== $confirm) {
            $errors[] = 'كلمتا المرور غير متطابقتين.';
        }

        if ($errors !== []) {
            if ($row === null) {
                Session::flash('error', $errors[0]);
                header('Location: ' . url('/forgot-password'));
                exit;
            }
            View::render('auth/reset_password', [
                'pageTitle' => 'تعيين كلمة مرور جديدة — لحظة',
                'active'    => 'reset',
                'token'     => $token,
                'errors'    => $errors,
            ]);
            return;
        }

        $userId = (int) $row['user_id'];
        User::updatePassword($userId, password_hash($password, PASSWORD_DEFAULT));
        AuthToken::markUsed((int) $row['id']);

        ActivityLogger::log('auth.password_reset_completed', $userId);
        Session::flash('success', 'تم تغيير كلمة المرور بنجاح — سجّل الدخول بكلمة المرور الجديدة.');
        header('Location: ' . url('/login'));
        exit;
    }

    // ─────────────────────────── تأكيد البريد ───────────────────────────

    public function verifyEmail(array $params = []): void
    {
        $token = (string) ($_GET['token'] ?? '');
        $row = AuthToken::findValid($token, AuthToken::TYPE_EMAIL_VERIFY);

        if ($row === null) {
            Session::flash('error', 'رابط التأكيد غير صالح أو انتهت صلاحيةه.');
            header('Location: ' . url('/'));
            exit;
        }

        $userId = (int) $row['user_id'];
        User::setEmailVerified($userId);
        AuthToken::markUsed((int) $row['id']);
        ActivityLogger::log('auth.email_verified', $userId);

        if (Auth::id() === $userId) {
            Session::flash('success', 'تم تأكيد بريدك الإلكتروني بنجاح ✓');
            header('Location: ' . url('/dashboard'));
            exit;
        }

        Session::flash('success', 'تم تأكيد البريد — يمكنك الآن تسجيل الدخول.');
        header('Location: ' . url('/login'));
        exit;
    }

    // ─────────────────────────── إعادة إرسال تأكيد البريد ───────────────────────────

    public function resendVerification(array $params = []): void
    {
        $user = Auth::user();
        if ($user === null || $user['email_verified_at'] !== null) {
            header('Location: ' . url('/dashboard'));
            exit;
        }

        $ip = ActivityLogger::ip();
        if (RateLimiter::tooManyAttempts('auth.verification_resend', $ip, 3, 600)) {
            Session::flash('error', 'تم إرسال الرابط سابقًا — انتظر قليلًا قبل إعادة الإرسال.');
            header('Location: ' . url('/dashboard'));
            exit;
        }

        try {
            $token = AuthToken::create((int) $user['id'], AuthToken::TYPE_EMAIL_VERIFY, 86400);
            $sent = MailService::send(
                $user['email'],
                'تأكيد بريدك في لحظة',
                $this->emailVerificationMail(
                    (string) ($user['name'] ?: ''),
                    absolute_url('/verify-email?token=' . $token)
                )
            );

            if (!$sent) {
                Session::flash('error', 'تعذّر إرسال البريد الآن — تحقق من إعدادات البريد أو حاول لاحقًا.');
                header('Location: ' . url('/dashboard'));
                exit;
            }

            ActivityLogger::log('auth.verification_resent', (int) $user['id']);
            Session::flash('success', 'تم إرسال رابط التأكيد إلى بريدك.');
        } catch (Throwable $e) {
            error_log('resend verify: ' . $e->getMessage());
            Session::flash('error', 'تعذر إرسال البريد الآن — حاول لاحقًا.');
        }

        header('Location: ' . url('/dashboard'));
        exit;
    }

    // ─────────────────────────── قوالب الرسائل ───────────────────────────

    private function passwordResetMail(string $name, string $link): string
    {
        $greeting = $name !== '' ? 'مرحبًا ' . e($name) : 'مرحبًا';
        return <<<HTML
        <!DOCTYPE html><html lang="ar" dir="rtl"><body style="font-family:Tahoma,Arial,sans-serif;background:#f9fafb;padding:2rem;">
        <div style="max-width:520px;margin:auto;background:#fff;border-radius:16px;padding:2rem;border:1px solid #f3f4f6;">
        <h2 style="color:#9f264b;margin:0 0 1rem;">لحظة ⏳</h2>
        <p style="color:#374151;line-height:1.9;">{$greeting}،</p>
        <p style="color:#374151;line-height:1.9;">تلقينا طلبًا لإعادة تعيين كلمة المرور الخاصة بحسابك.</p>
        <p style="text-align:center;margin:2rem 0;">
          <a href="{$link}" style="background:#bf3560;color:#fff;padding:12px 28px;border-radius:10px;text-decoration:none;font-weight:bold;">إعادة تعيين كلمة المرور</a>
        </p>
        <p style="color:#6b7280;font-size:13px;line-height:1.9;">هذا الرابط صالح لمدة ساعة واحدة فقط. إذا لم تطلب ذلك تجاهل هذه الرسالة.</p>
        </div></body></html>
        HTML;
    }

    private function emailVerificationMail(string $name, string $link): string
    {
        $greeting = $name !== '' ? 'مرحبًا ' . e($name) : 'مرحبًا';
        return <<<HTML
        <!DOCTYPE html><html lang="ar" dir="rtl"><body style="font-family:Tahoma,Arial,sans-serif;background:#f9fafb;padding:2rem;">
        <div style="max-width:520px;margin:auto;background:#fff;border-radius:16px;padding:2rem;border:1px solid #f3f4f6;">
        <h2 style="color:#9f264b;margin:0 0 1rem;">لحظة ⏳</h2>
        <p style="color:#374151;line-height:1.9;">{$greeting}،</p>
        <p style="color:#374151;line-height:1.9;">شكرًا لانضمامك! اضغط الزر لتأكيد بريدك الإلكتروني وتفعيل حسابك.</p>
        <p style="text-align:center;margin:2rem 0;">
          <a href="{$link}" style="background:#bf3560;color:#fff;padding:12px 28px;border-radius:10px;text-decoration:none;font-weight:bold;">تأكيد البريد الإلكتروني</a>
        </p>
        <p style="color:#6b7280;font-size:13px;line-height:1.9;">هذا الرابط صالح لمدة 24 ساعة.</p>
        </div></body></html>
        HTML;
    }
}
