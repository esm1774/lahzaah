<?php

declare(strict_types=1);

namespace Lahdha\Controllers;

use Lahdha\Core\Session;
use Lahdha\Core\View;
use Lahdha\Models\User;
use Lahdha\Services\ActivityLogger;
use Lahdha\Services\AdminAudit;
use Lahdha\Services\QrCodeService;
use Lahdha\Services\RateLimiter;
use Lahdha\Services\Totp;

/** دخول لوحة الإدارة + التحقق بخطوتين + كلمة المرور. */
final class AdminAuthController
{
    public function loginForm(array $params = []): void
    {
        if (Session::get('admin_id') !== null) {
            redirect('/admin');
        }

        View::render('admin/login', [
            'pageTitle' => 'دخول الإدارة — لحظة',
            'error'     => Session::pullFlash('error'),
        ], null);
    }

    public function login(array $params = []): void
    {
        $ip = ActivityLogger::ip();

        if (RateLimiter::tooManyAttempts('admin.login_failed', $ip, 5, 60)) {
            Session::flash('error', 'محاولات كثيرة — انتظر دقيقة ثم حاول مجددًا.');
            redirect('/admin/login');
        }

        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $user = User::findByEmail($email);

        $valid = $user !== null
            && (string) $user['role'] === 'admin'
            && empty($user['suspended_at'])
            && password_verify($password, (string) $user['password_hash']);

        if (!$valid) {
            ActivityLogger::log('admin.login_failed');
            Session::flash('error', 'بيانات الدخول غير صحيحة.');
            redirect('/admin/login');
        }

        User::touchLogin((int) $user['id']);

        if ((int) $user['admin_totp_enabled'] === 1) {
            Session::set('admin_pending_id', (int) $user['id']);
            Session::set('admin_pending_at', time());
            redirect('/admin/2fa');
        }

        Session::set('admin_id', (int) $user['id']);
        Session::set('admin_2fa', true);
        Session::regenerate();

        AdminAudit::log('admin.login');

        redirect('/admin');
    }

    /** إعداد 2FA (أول مرة) أو إدخال الرمز عند الدخول. */
    public function twoFactorForm(array $params = []): void
    {
        $pendingId = Session::get('admin_pending_id');

        if ($pendingId !== null) {
            $admin = User::find((int) $pendingId);
        } else {
            $admin = User::find((int) Session::get('admin_id'));
        }

        if ($admin === null || (string) $admin['role'] !== 'admin') {
            redirect('/admin/login');
        }

        // وضع الإعداد: لا يوجد مفتاح بعد
        if ((int) $admin['admin_totp_enabled'] !== 1) {
            $secret = Session::get('admin_totp_pending');

            if (!is_string($secret) || strlen($secret) < 16) {
                $secret = Totp::generateSecret();
                Session::set('admin_totp_pending', $secret);
            }

            $uri = Totp::provisioningUri($secret, (string) $admin['email']);
            $qr = 'data:image/png;base64,' . base64_encode(QrCodeService::png($uri, 260));

            View::render('admin/two_factor_setup', [
                'pageTitle' => 'تأمين لوحة الإدارة — لحظة',
                'secret'    => $secret,
                'qr'        => $qr,
                'error'     => Session::pullFlash('error'),
            ], null);
            return;
        }

        View::render('admin/two_factor', [
            'pageTitle' => 'رمز التحقق — لحظة',
            'error'     => Session::pullFlash('error'),
        ], null);
    }

    public function twoFactorVerify(array $params = []): void
    {
        $code = (string) ($_POST['code'] ?? '');
        $ip = ActivityLogger::ip();

        if (RateLimiter::tooManyAttempts('admin.2fa_failed', $ip, 6, 60)) {
            Session::flash('error', 'محاولات كثيرة — انتظر دقيقة.');
            redirect('/admin/2fa');
        }

        $pendingId = Session::get('admin_pending_id');

        // 1) إعداد أول مرة
        if ($pendingId === null) {
            $adminId = (int) Session::get('admin_id');
            $admin = User::find($adminId);
            $secret = (string) Session::get('admin_totp_pending');

            if ($admin === null || $secret === '' || !Totp::verify($secret, $code)) {
                ActivityLogger::log('admin.2fa_failed');
                Session::flash('error', 'الرمز غير صحيح — تأكد من ساعة الهاتف وحاول مجددًا.');
                redirect('/admin/2fa');
            }

            User::setTotp($adminId, $secret, true);
            Session::remove('admin_totp_pending');
            Session::set('admin_2fa', true);
            AdminAudit::log('admin.2fa_enabled');

            redirect('/admin');
        }

        // 2) تسجيل دخول برمز
        $admin = User::find((int) $pendingId);
        $secret = (string) ($admin['admin_totp_secret'] ?? '');

        if ($admin === null || $secret === '' || !Totp::verify($secret, $code)) {
            ActivityLogger::log('admin.2fa_failed');
            Session::flash('error', 'الرمز غير صحيح أو انتهت صلاحيته.');
            redirect('/admin/2fa');
        }

        Session::remove('admin_pending_id');
        Session::remove('admin_pending_at');
        Session::set('admin_id', (int) $admin['id']);
        Session::set('admin_2fa', true);
        Session::regenerate();

        AdminAudit::log('admin.login');

        redirect('/admin');
    }

    public function logout(array $params = []): void
    {
        AdminAudit::log('admin.logout');
        Session::remove('admin_id');
        Session::remove('admin_2fa');
        Session::remove('admin_pending_id');
        Session::remove('admin_totp_pending');

        redirect('/admin/login');
    }

    public function passwordForm(array $params = []): void
    {
        View::render('admin/password', [
            'pageTitle' => 'كلمة مرور الإدارة — لحظة',
            'error'     => Session::pullFlash('error'),
            'success'   => Session::pullFlash('success'),
        ], 'layouts/admin');
    }

    public function password(array $params = []): void
    {
        $admin = User::find((int) Session::get('admin_id'));

        if ($admin === null) {
            redirect('/admin/login');
        }

        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['new_password_confirmation'] ?? '');

        if (!password_verify($current, (string) $admin['password_hash'])) {
            Session::flash('error', 'كلمة المرور الحالية غير صحيحة.');
            redirect('/admin/password');
        }

        if (strlen($new) < 8 || $new !== $confirm) {
            Session::flash('error', 'كلمة المرور الجديدة يجب أن تكون 8 أحرف على الأقل ومتطابقة.');
            redirect('/admin/password');
        }

        User::updatePassword((int) $admin['id'], password_hash($new, PASSWORD_DEFAULT));
        AdminAudit::log('admin.password_changed');

        Session::flash('success', 'تم تحديث كلمة المرور.');
        redirect('/admin/password');
    }
}
