<?php

declare(strict_types=1);

/**
 * جلب تقارير DMARC من صندوق البريد (Cron).
 *   php cron/fetch_dmarc_reports.php
 */

defined('BASE_PATH') || define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';

Dotenv\Dotenv::createImmutable(BASE_PATH)->safeLoad();

$webKey = isset($_GET['key']) ? (string) $_GET['key'] : '';
$cronKey = (string) env('CRON_KEY', '');
$webAllowed = $webKey !== '' && $cronKey !== '' && hash_equals($cronKey, $webKey);

if (PHP_SAPI !== 'cli' && !$webAllowed) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'هذا السكربت يعمل من Cron فقط.';
    exit;
}

if ($webAllowed) {
    set_time_limit(0);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
}

$lock = @fopen(BASE_PATH . '/storage/logs/dmarc.lock', 'c');
if ($lock !== false && !flock($lock, LOCK_EX | LOCK_NB)) {
    echo "already running\n";
    exit(0);
}

$result = Lahdha\Services\DmarcImap::fetch(50);

echo json_encode($result, JSON_UNESCAPED_UNICODE) . PHP_EOL;

@file_put_contents(
    BASE_PATH . '/storage/logs/cron.log',
    date('Y-m-d H:i:s') . ' dmarc: stored=' . $result['stored'] . ' duplicate=' . $result['duplicate']
        . ' skipped=' . $result['skipped'] . ' ok=' . ($result['ok'] ? '1' : '0') . PHP_EOL,
    FILE_APPEND | LOCK_EX
);

if ($lock) {
    flock($lock, LOCK_UN);
    fclose($lock);
}
