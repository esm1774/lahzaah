<?php

declare(strict_types=1);

namespace Lahdha\Controllers;

/**
 * مشغّل المهام الخلفية عبر رابط ويب محمي بمفتاح سري.
 *
 * يُستخدم كبديل/احتياطي عندما لا يتوفر Cron في لوحة الاستضافة،
 * عبر خدمة Cron خارجية تطلب:
 *   GET /cron/zip?key=<CRON_KEY>
 *
 * لا يعمل إطلاقًا إذا كان CRON_KEY فارغًا في .env.
 */
final class CronController
{
    public function zip(): void
    {
        $expected = (string) env('CRON_KEY', '');
        $provided = (string) ($_GET['key'] ?? '');

        if ($expected === '' || $provided === '' || !hash_equals($expected, $provided)) {
            http_response_code(404);
            exit;
        }

        header('X-Robots-Tag: noindex, nofollow');

        require BASE_PATH . '/cron/process_zip_requests.php';
    }

    public function backup(): void
    {
        $expected = (string) env('CRON_KEY', '');
        $provided = (string) ($_GET['key'] ?? '');

        if ($expected === '' || $provided === '' || !hash_equals($expected, $provided)) {
            http_response_code(404);
            exit;
        }

        header('X-Robots-Tag: noindex, nofollow');

        require BASE_PATH . '/cron/backup_database.php';
    }

    public function dmarc(): void
    {
        $expected = (string) env('CRON_KEY', '');
        $provided = (string) ($_GET['key'] ?? '');

        if ($expected === '' || $provided === '' || !hash_equals($expected, $provided)) {
            http_response_code(404);
            exit;
        }

        header('X-Robots-Tag: noindex, nofollow');

        require BASE_PATH . '/cron/fetch_dmarc_reports.php';
    }

    public function lifecycle(): void
    {
        $expected = (string) env('CRON_KEY', '');
        $provided = (string) ($_GET['key'] ?? '');

        if ($expected === '' || $provided === '' || !hash_equals($expected, $provided)) {
            http_response_code(404);
            exit;
        }

        header('X-Robots-Tag: noindex, nofollow');

        require BASE_PATH . '/cron/process_event_lifecycle.php';
    }
}
