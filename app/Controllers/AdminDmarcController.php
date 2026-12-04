<?php

declare(strict_types=1);

namespace Lahdha\Controllers;

use Lahdha\Core\Database;
use Lahdha\Core\Session;
use Lahdha\Core\View;
use Lahdha\Services\AdminAudit;
use Lahdha\Services\DmarcImap;
use Lahdha\Services\DmarcParser;

/** قارئ تقارير DMARC: عرض، جلب من البريد، ورفع تقرير. */
final class AdminDmarcController
{
    public function index(): void
    {
        $pdo = Database::connection();

        $stats = $pdo->query(
            "SELECT COUNT(*) AS reports,
                    COALESCE(SUM(messages_total),0) AS total,
                    COALESCE(SUM(messages_passed),0) AS passed,
                    COALESCE(SUM(messages_failed),0) AS failed,
                    MAX(created_at) AS last_at
             FROM dmarc_reports"
        )->fetch();

        $reports = $pdo->query(
            'SELECT * FROM dmarc_reports ORDER BY id DESC LIMIT 25'
        )->fetchAll();

        $failures = $pdo->query(
            "SELECT source_ip, SUM(count) AS c, MAX(header_from) AS hf
             FROM dmarc_records
             WHERE disposition <> 'none'
             GROUP BY source_ip
             ORDER BY c DESC LIMIT 10"
        )->fetchAll();

        $imapReady = (string) config('app.dmarc.imap_user', '') !== '' && (string) config('app.dmarc.imap_pass', '') !== '';

        View::render('admin/dmarc/index', [
            'pageTitle'   => 'تقارير DMARC — لوحة الإدارة',
            'adminActive' => 'dmarc',
            'stats'       => $stats,
            'reports'     => $reports,
            'failures'    => $failures,
            'imapReady'   => $imapReady,
            'success'     => Session::pullFlash('success'),
            'error'       => Session::pullFlash('error'),
        ], 'layouts/admin');
    }

    public function fetch(): void
    {
        $result = DmarcImap::fetch(25);

        AdminAudit::log('admin.dmarc_fetch', null, null, $result);

        if (!$result['ok']) {
            Session::flash('error', 'تعذّر الجلب: ' . implode(' | ', array_slice($result['errors'], 0, 2)));
            redirect('/admin/dmarc');
        }

        Session::flash(
            'success',
            'تم الجلب: ' . $result['stored'] . ' تقرير جديد، '
            . $result['duplicate'] . ' مكرر، '
            . $result['skipped'] . ' رسالة بلا تقرير.'
        );
        redirect('/admin/dmarc');
    }

    public function upload(): void
    {
        $file = $_FILES['report'] ?? null;

        if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            Session::flash('error', 'اختر ملف تقرير DMARC (XML أو ZIP أو GZ).');
            redirect('/admin/dmarc');
        }

        $size = (int) @filesize((string) $file['tmp_name']);
        if ($size <= 0 || $size > 5 * 1024 * 1024) {
            Session::flash('error', 'حجم الملف يجب أن يكون أقل من 5MB.');
            redirect('/admin/dmarc');
        }

        $content = (string) @file_get_contents((string) $file['tmp_name']);
        $name = strtolower((string) ($file['name'] ?? ''));

        if (str_ends_with($name, '.gz')) {
            $decoded = @gzdecode($content);
            $content = $decoded !== false ? $decoded : '';
        } elseif (str_ends_with($name, '.zip')) {
            $tmp = tempnam(sys_get_temp_dir(), 'dmarcup');
            file_put_contents($tmp, $content);
            $zip = new \ZipArchive();
            $inner = '';
            if ($zip->open($tmp) === true) {
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $entry = (string) $zip->getNameIndex($i);
                    if (preg_match('/\.xml$/i', $entry) === 1) {
                        $inner = (string) $zip->getFromIndex($i);
                        break;
                    }
                }
                $zip->close();
            }
            @unlink($tmp);
            $content = $inner;
        }

        $parsed = DmarcParser::parseAndStore($content, 'upload');

        AdminAudit::log('admin.dmarc_upload', null, null, ['status' => $parsed['status']]);

        if ($parsed['status'] === 'stored') {
            Session::flash('success', 'تم استيراد التقرير: ' . $parsed['total'] . ' رسالة، نجح ' . $parsed['passed'] . '، فشل ' . $parsed['failed'] . '.');
        } elseif ($parsed['status'] === 'duplicate') {
            Session::flash('success', 'هذا التقرير موجود مسبقًا.');
        } else {
            Session::flash('error', $parsed['error'] ?? 'تعذّر قراءة التقرير.');
        }

        redirect('/admin/dmarc');
    }

    public function show(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $pdo = Database::connection();

        $stmt = $pdo->prepare('SELECT * FROM dmarc_reports WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $report = $stmt->fetch();

        if ($report === false) {
            http_response_code(404);
            View::render('errors/404', ['pageTitle' => 'التقرير غير موجود'], null);
            return;
        }

        $records = $pdo->prepare('SELECT * FROM dmarc_records WHERE report_id = :id ORDER BY count DESC');
        $records->execute(['id' => $id]);

        View::render('admin/dmarc/show', [
            'pageTitle'   => 'تقرير DMARC — ' . $report['org_name'],
            'adminActive' => 'dmarc',
            'report'      => $report,
            'records'     => $records->fetchAll(),
        ], 'layouts/admin');
    }
}
