<?php

declare(strict_types=1);

namespace Lahdha\Controllers;

use Lahdha\Core\Auth;
use Lahdha\Core\Database;
use Lahdha\Core\Session;
use Lahdha\Core\View;
use Lahdha\Models\AuthToken;
use Lahdha\Models\Event;
use Lahdha\Models\User;
use Lahdha\Services\AdminAudit;
use Lahdha\Services\MailService;

/** إدارة المستخدمين + انتحال الهوية. */
final class AdminUsersController
{
    public function index(): void
    {
        $pdo = Database::connection();
        $q = trim((string) ($_GET['q'] ?? ''));
        $role = (string) ($_GET['role'] ?? '');
        $state = (string) ($_GET['state'] ?? '');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $per = 25;
        $offset = ($page - 1) * $per;

        $where = [];
        $params = [];

        if ($q !== '') {
            $where[] = '(email LIKE :q OR name LIKE :q)';
            $params['q'] = '%' . $q . '%';
        }
        if (in_array($role, ['user', 'admin'], true)) {
            $where[] = 'role = :role';
            $params['role'] = $role;
        }
        if ($state === 'suspended') {
            $where[] = 'suspended_at IS NOT NULL';
        } elseif ($state === 'verified') {
            $where[] = 'email_verified_at IS NOT NULL';
        } elseif ($state === 'unverified') {
            $where[] = 'email_verified_at IS NULL';
        }

        $sqlWhere = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);

        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM users' . $sqlWhere);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $listStmt = $pdo->prepare(
            "SELECT u.*, pl.name_ar AS plan_name,
                    (SELECT COUNT(*) FROM events e WHERE e.owner_id = u.id) AS events_count
             FROM users u LEFT JOIN plans pl ON pl.id = u.plan_id" . $sqlWhere . ' ORDER BY u.id DESC LIMIT ' . $per . ' OFFSET ' . $offset
        );
        $listStmt->execute($params);

        View::render('admin/users/index', [
            'pageTitle'   => 'المستخدمون — لوحة الإدارة',
            'adminActive' => 'users',
            'rows'        => $listStmt->fetchAll(),
            'total'       => $total,
            'page'        => $page,
            'pages'       => max(1, (int) ceil($total / $per)),
            'q'           => $q,
            'role'        => $role,
            'state'       => $state,
        ], 'layouts/admin');
    }

    public function show(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $user = User::find($id);

        if ($user === null) {
            $this->notFound();
            return;
        }

        $pdo = Database::connection();

        $events = $pdo->query(
            "SELECT e.*, (SELECT COUNT(*) FROM media m WHERE m.event_id = e.id) AS media_count
             FROM events e WHERE e.owner_id = $id ORDER BY e.id DESC LIMIT 50"
        )->fetchAll();

        $payments = $pdo->query(
            "SELECT p.*, pl.name_ar FROM payments p LEFT JOIN plans pl ON pl.id = p.plan_id
             WHERE p.user_id = $id ORDER BY p.id DESC LIMIT 20"
        )->fetchAll();

        $activity = $pdo->query(
            "SELECT action, event_id, created_at FROM activity_logs
             WHERE user_id = $id ORDER BY id DESC LIMIT 15"
        )->fetchAll();

        View::render('admin/users/show', [
            'pageTitle'   => $user['email'] . ' — لوحة الإدارة',
            'adminActive' => 'users',
            'user'        => $user,
            'events'      => $events,
            'payments'    => $payments,
            'activity'    => $activity,
            'success'     => Session::pullFlash('success'),
            'error'       => Session::pullFlash('error'),
        ], 'layouts/admin');
    }

    public function action(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $user = User::find($id);
        $adminId = (int) Session::get('admin_id');

        if ($user === null) {
            $this->notFound();
            return;
        }

        $action = (string) ($_POST['do'] ?? '');
        $done = null;

        switch ($action) {
            case 'verify':
                User::setEmailVerified($id);
                $done = 'تم توثيق البريد.';
                break;

            case 'unverify':
                User::clearEmailVerified($id);
                $done = 'تم إلغاء توثيق البريد.';
                break;

            case 'suspend':
                if ($id === $adminId) {
                    Session::flash('error', 'لا يمكنك تعليق حسابك.');
                    redirect('/admin/users/' . $id);
                }
                User::setSuspended($id, true);
                $done = 'تم تعليق الحساب.';
                break;

            case 'unsuspend':
                User::setSuspended($id, false);
                $done = 'تم إلغاء التعليق.';
                break;

            case 'make_admin':
                User::setRole($id, 'admin');
                $done = 'تم منح صلاحية الإدارة.';
                break;

            case 'make_user':
                if ($id === $adminId) {
                    Session::flash('error', 'لا يمكنك إزالة صلاحيتك.');
                    redirect('/admin/users/' . $id);
                }
                User::setRole($id, 'user');
                $done = 'تم تحويل الحساب إلى مستخدم عادي.';
                break;

            case 'reset_link':
                $token = AuthToken::create($id, AuthToken::TYPE_PASSWORD_RESET, 3600);
                $link = absolute_url('/reset-password?token=' . $token);

                $body = '<div dir="rtl" style="font-family:Tahoma,Arial,sans-serif;padding:20px">'
                    . '<h2 style="color:#9f264b">إعادة تعيين كلمة المرور</h2>'
                    . '<p>طلب مدير المنصة رابطًا لإعادة تعيين كلمة مرورك.</p>'
                    . '<p style="margin:24px 0"><a href="' . e($link) . '" style="background:#bf3560;color:#fff;padding:12px 28px;border-radius:10px;text-decoration:none;font-weight:bold">تعيين كلمة المرور</a></p>'
                    . '<p style="color:#6b7280;font-size:13px">الرابط صالح لساعة واحدة.</p></div>';

                MailService::send((string) $user['email'], 'إعادة تعيين كلمة المرور — لحظة', $body);
                $done = 'تم إرسال رابط إعادة التعيين إن كان البريد صالحًا.';
                break;

            case 'delete':
                if ($id === $adminId) {
                    Session::flash('error', 'لا يمكنك حذف حسابك.');
                    redirect('/admin/users/' . $id);
                }

                $events = (int) Database::connection()
                    ->query('SELECT COUNT(*) FROM events WHERE owner_id = ' . $id)
                    ->fetchColumn();

                if ($events > 0) {
                    Session::flash('error', 'لا يمكن حذف مستخدم يملك فعاليات — احذف فعّالياته أولًا.');
                    redirect('/admin/users/' . $id);
                }

                Database::connection()->exec('DELETE FROM users WHERE id = ' . $id);
                AdminAudit::log('admin.user_deleted', 'user', $id, ['email' => $user['email']]);

                Session::flash('success', 'تم حذف المستخدم.');
                redirect('/admin/users');
        }

        if ($done !== null) {
            AdminAudit::log('admin.user_' . $action, 'user', $id, ['email' => $user['email']]);
            Session::flash('success', $done);
        }

        redirect('/admin/users/' . $id);
    }

    public function impersonate(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $user = User::find($id);
        $adminId = (int) Session::get('admin_id');

        if ($user === null || $id === $adminId || (string) $user['role'] === 'admin') {
            Session::flash('error', 'لا يمكن انتحال هذا الحساب.');
            redirect('/admin/users/' . $id);
        }

        Session::set('impersonator_id', $adminId);
        Session::set('user_id', $id);
        Session::set('impersonated_email', (string) $user['email']);

        AdminAudit::log('admin.impersonate_start', 'user', $id, ['email' => $user['email']]);

        redirect('/dashboard');
    }

    public function stopImpersonate(): void
    {
        $adminId = Session::get('impersonator_id');

        if ($adminId === null) {
            redirect('/admin');
        }

        $targetId = Session::get('user_id');

        Session::remove('user_id');
        Session::remove('impersonator_id');
        Session::remove('impersonated_email');

        AdminAudit::log('admin.impersonate_stop', 'user', is_numeric($targetId) ? (int) $targetId : null);

        redirect('/admin');
    }

    private function notFound(): void
    {
        http_response_code(404);
        View::render('errors/404', ['pageTitle' => 'المستخدم غير موجود'], null);
    }
}
