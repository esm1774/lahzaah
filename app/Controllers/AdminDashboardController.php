<?php

declare(strict_types=1);

namespace Lahdha\Controllers;

use Lahdha\Core\Database;
use Lahdha\Core\Session;
use Lahdha\Core\View;
use Lahdha\Services\AdminAudit;
use Lahdha\Services\Settings;

/** لوحة القيادة + التدقيق + الإعدادات. */
final class AdminDashboardController
{
    public function dashboard(): void
    {
        $pdo = Database::connection();

        $stats = [
            'users'       => (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
            'admins'      => (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn(),
            'events'      => (int) $pdo->query('SELECT COUNT(*) FROM events')->fetchColumn(),
            'active'      => (int) $pdo->query("SELECT COUNT(*) FROM events WHERE status = 'active'")->fetchColumn(),
            'media'       => (int) $pdo->query('SELECT COUNT(*) FROM media')->fetchColumn(),
            'pending'     => (int) $pdo->query("SELECT COUNT(*) FROM media WHERE status = 'pending'")->fetchColumn(),
            'messages'    => (int) $pdo->query('SELECT COUNT(*) FROM guest_messages')->fetchColumn(),
            'msg_pending' => (int) $pdo->query("SELECT COUNT(*) FROM guest_messages WHERE status = 'pending'")->fetchColumn(),
            'zip_queue'   => (int) $pdo->query("SELECT COUNT(*) FROM zip_requests WHERE status IN ('queued','processing')")->fetchColumn(),
            'zip_failed'  => (int) $pdo->query("SELECT COUNT(*) FROM zip_requests WHERE status = 'failed'")->fetchColumn(),
            'storage'     => (int) $pdo->query('SELECT COALESCE(SUM(size_bytes),0) FROM media')->fetchColumn(),
            'revenue'     => (float) $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'paid'")->fetchColumn(),
            'payments_pending' => (int) $pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'pending'")->fetchColumn(),
        ];

        $signups24 = (int) $pdo->query('SELECT COUNT(*) FROM users WHERE created_at >= (NOW() - INTERVAL 1 DAY)')->fetchColumn();
        $uploads24 = (int) $pdo->query('SELECT COUNT(*) FROM media WHERE created_at >= (NOW() - INTERVAL 1 DAY)')->fetchColumn();
        $failedUploads24 = (int) $pdo->query(
            "SELECT COUNT(*) FROM activity_logs WHERE action = 'guest.upload_attempt'
             AND details LIKE '%rejected%' AND created_at >= (NOW() - INTERVAL 1 DAY)"
        )->fetchColumn();

        $recent = $pdo->query(
            'SELECT action, event_id, user_id, created_at FROM activity_logs ORDER BY id DESC LIMIT 12'
        )->fetchAll();

        // الحالة التشغيلية
        $diskFree = @disk_free_space(BASE_PATH);
        $diskTotal = @disk_total_space(BASE_PATH);
        $diskPercent = ($diskFree !== false && $diskTotal) ? round((1 - $diskFree / $diskTotal) * 100, 1) : null;

        $backups = glob(BASE_PATH . '/storage/backups/db/lahdha-*.sql.gz') ?: [];
        rsort($backups);
        $lastBackup = $backups === [] ? null : [
            'file' => basename($backups[0]),
            'time' => date('Y-m-d H:i', (int) filemtime($backups[0])),
            'size' => (int) filesize($backups[0]),
        ];

        $dbOk = true;
        try {
            $pdo->query('SELECT 1');
        } catch (\Throwable) {
            $dbOk = false;
        }

        View::render('admin/dashboard', [
            'pageTitle'   => 'لوحة الإدارة — لحظة',
            'adminActive' => 'dashboard',
            'stats'       => $stats,
            'signups24'   => $signups24,
            'uploads24'   => $uploads24,
            'failed24'    => $failedUploads24,
            'recent'      => $recent,
            'health'      => [
                'db'          => $dbOk,
                'php'         => PHP_VERSION,
                'disk_free'   => $diskFree !== false ? round($diskFree / 1073741824, 1) : null,
                'disk_used'   => $diskPercent,
                'load'        => function_exists('sys_getloadavg') ? (sys_getloadavg()[0] ?? null) : null,
                'maintenance' => is_file(BASE_PATH . '/storage/maintenance.flag'),
                'backup'      => $lastBackup,
            ],
        ], 'layouts/admin');
    }

    public function audit(): void
    {
        $pdo = Database::connection();
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $per = 30;
        $offset = ($page - 1) * $per;

        $total = (int) $pdo->query('SELECT COUNT(*) FROM admin_audit')->fetchColumn();

        $rows = $pdo->query(
            "SELECT a.*, u.email
             FROM admin_audit a LEFT JOIN users u ON u.id = a.admin_id
             ORDER BY a.id DESC LIMIT $per OFFSET $offset"
        )->fetchAll();

        View::render('admin/audit', [
            'pageTitle'   => 'سجل التدقيق — لحظة',
            'adminActive' => 'audit',
            'rows'        => $rows,
            'page'        => $page,
            'pages'       => max(1, (int) ceil($total / $per)),
            'total'       => $total,
        ], 'layouts/admin');
    }

    public function settings(): void
    {
        View::render('admin/settings', [
            'pageTitle'   => 'الإعدادات — لحظة',
            'adminActive' => 'settings',
            'values'      => [
                'site_name'         => Settings::get('site_name', 'لحظة'),
                'support_email'     => Settings::get('support_email', (string) config('app.support_email', '')),
                'default_event_days' => Settings::get('default_event_days', '30'),
                'pass_days'         => Settings::get('pass_days', '7'),
                'grace_days'        => Settings::get('grace_days', '30'),
                'bank_name'         => Settings::get('bank_name', 'STC Bank'),
                'bank_iban'         => Settings::get('bank_iban', ''),
                'stc_phone'         => Settings::get('stc_phone', '0507949591'),
                'whatsapp'          => Settings::get('whatsapp', '0507949591'),
                'bank_beneficiary'  => Settings::get('bank_beneficiary', ''),
                'support_phone'     => Settings::get('support_phone', ''),
                'notify_email'      => Settings::get('notify_email', (string) config('app.notify_email', '')),
                'maintenance'       => is_file(BASE_PATH . '/storage/maintenance.flag'),
            ],
            'success'     => Session::pullFlash('success'),
            'error'       => Session::pullFlash('error'),
        ], 'layouts/admin');
    }

    public function testMail(): void
    {
        $to = trim((string) Settings::get('notify_email', Settings::get('support_email', '')));

        if ($to === '' || filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            Session::flash('error', 'أضف بريد إشعارات صالحًا أولًا.');
            redirect('/admin/settings');
        }

        $ok = \Lahdha\Services\MailService::send(
            $to,
            'اختبار البريد — لحظة',
            '<div dir="rtl" style="font-family:Tahoma,Arial,sans-serif;padding:20px">'
            . '<h2 style="color:#bf3560">اختبار إعدادات البريد</h2>'
            . '<p>إذا وصلتك هذه الرسالة فإرسال البريد من المنصة يعمل.</p>'
            . '<p style="color:#6b7280;font-size:13px">' . date('Y-m-d H:i:s') . '</p></div>'
        );

        AdminAudit::log($ok ? 'admin.mail_test_ok' : 'admin.mail_test_failed', null, null, ['to' => $to]);

        Session::flash(
            $ok ? 'success' : 'error',
            $ok
                ? 'تم إرسال رسالة الاختبار إلى ' . $to . ' — تحقق من الوارد (والمهمل).'
                : 'فشل إرسال رسالة الاختبار — راجع storage/logs/php-error.log.'
        );

        redirect('/admin/settings');
    }

    public function saveSettings(): void
    {
        Settings::set('site_name', trim((string) ($_POST['site_name'] ?? 'لحظة')));
        Settings::set('support_email', trim((string) ($_POST['support_email'] ?? '')));
        Settings::set('default_event_days', (string) max(1, (int) ($_POST['default_event_days'] ?? 30)));
        Settings::set('pass_days', (string) max(1, (int) ($_POST['pass_days'] ?? 7)));
        Settings::set('grace_days', (string) max(0, (int) ($_POST['grace_days'] ?? 30)));
        Settings::set('bank_name', trim((string) ($_POST['bank_name'] ?? 'STC Bank')));
        Settings::set('bank_beneficiary', trim((string) ($_POST['bank_beneficiary'] ?? '')));
        Settings::set('bank_iban', strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($_POST['bank_iban'] ?? '')) ?? ''));
        Settings::set('stc_phone', preg_replace('/[^0-9+]/', '', (string) ($_POST['stc_phone'] ?? '')) ?? '');
        Settings::set('whatsapp', preg_replace('/[^0-9+]/', '', (string) ($_POST['whatsapp'] ?? '')) ?? '');
        Settings::set('support_phone', trim((string) ($_POST['support_phone'] ?? '')));
        Settings::set('notify_email', trim((string) ($_POST['notify_email'] ?? '')));
        Settings::set('whatsapp_admin', preg_replace('/[^0-9+]/', '', (string) ($_POST['whatsapp_admin'] ?? '')) ?? '');

        $maintenance = isset($_POST['maintenance']);
        $flag = BASE_PATH . '/storage/maintenance.flag';

        if ($maintenance && !is_file($flag)) {
            @file_put_contents($flag, date('Y-m-d H:i:s'));
        } elseif (!$maintenance && is_file($flag)) {
            @unlink($flag);
        }

        AdminAudit::log('admin.settings_saved', null, null, ['maintenance' => $maintenance]);

        Session::flash('success', 'تم حفظ الإعدادات.');
        redirect('/admin/settings');
    }
}
