<?php

declare(strict_types=1);

namespace Lahdha\Middleware;

use Lahdha\Core\MiddlewareInterface;
use Lahdha\Core\Session;
use Lahdha\Models\User;

/** يحمي /admin: يتطلب حساب دور admin + 2FA مُفعّلة. */
final class AdminMiddleware implements MiddlewareInterface
{
    public function handle(): void
    {
        $adminId = Session::get('admin_id');

        if (!is_numeric($adminId)) {
            redirect('/admin/login');
        }

        $admin = User::find((int) $adminId);

        if ($admin === null || (string) $admin['role'] !== 'admin' || !empty($admin['suspended_at'])) {
            Session::remove('admin_id');
            Session::remove('admin_2fa');
            redirect('/admin/login');
        }

        $path = current_path();

        // لم يُفعّل 2FA بعد → إجبار الإعداد
        if ((int) $admin['admin_totp_enabled'] !== 1) {
            if (!str_starts_with($path, '/admin/2fa') && $path !== '/admin/logout') {
                redirect('/admin/2fa');
            }
            return;
        }

        // فعّلها الآن لكن الجلسة لم تُوثّق بالرمز
        if (Session::get('admin_2fa') !== true) {
            redirect('/admin/login');
        }
    }
}
