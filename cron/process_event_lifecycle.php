<?php

declare(strict_types=1);

/**
 * دورة حياة الفعاليات: إنهاء الرفع، تذكيرات الحذف، والحذف النهائي بعد فترة السماح.
 *
 * التشغيل (Cron يوميًا أو كل ساعة):
 *   php cron/process_event_lifecycle.php
 *
 * الخيارات:
 *   --dry-run   عرض ما سيحدث دون إرسال أو حذف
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

date_default_timezone_set((string) config('app.timezone', 'Asia/Riyadh'));

use Lahdha\Core\Database;
use Lahdha\Models\Event;
use Lahdha\Models\Payment;
use Lahdha\Models\User;
use Lahdha\Services\EventLifecycle;
use Lahdha\Services\MailService;

$dryRun = in_array('--dry-run', $_SERVER['argv'] ?? [], true);

$lock = @fopen(BASE_PATH . '/storage/events/.lifecycle.lock', 'c');
if ($lock !== false && !flock($lock, LOCK_EX | LOCK_NB)) {
    echo "[skip] lifecycle worker already running\n";
    exit(0);
}

function life_log(string $message): void
{
    echo '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
}

$pdo = Database::connection();
$now = date('Y-m-d H:i:s');

// 0) إنهاء طلبات الدفع التي انتهت مهلتها (24 ساعة)
$expiredPayments = 0;
$warned = 0;
$purged = 0;

if (!$dryRun) {
    $expiredPayments = Payment::expireStale();
    if ($expiredPayments > 0) {
        life_log("expired payments: {$expiredPayments}");
    }
}

// 1) إغلاق الرفع بانتهاء مدته
$pdo->prepare(
    "UPDATE events SET status = 'ended', upload_enabled = 0, updated_at = NOW()
     WHERE status = 'active' AND upload_until IS NOT NULL AND upload_until <= :now AND purged_at IS NULL"
)->execute(['now' => $now]);

// 2) تذكيرات قبل الحذف (7 / 3 / 1)
$candidates = $pdo->query(
    "SELECT * FROM events
     WHERE purged_at IS NULL AND grace_until IS NOT NULL
       AND grace_until > NOW() AND grace_until <= (NOW() + INTERVAL 7 DAY)"
)->fetchAll();

foreach ($candidates as $event) {
    $days = (int) ceil((strtotime((string) $event['grace_until']) - time()) / 86400);
    $stage = $days <= 1 ? 1 : ($days <= 3 ? 3 : 7);

    if ((int) $event['warned_stage'] >= $stage) {
        continue;
    }

    if ($dryRun) {
        life_log("DRY-RUN warning event #{$event['id']} stage {$stage}");
        continue;
    }

    $owner = User::find((int) $event['owner_id']);
    if ($owner !== null && !empty($owner['email'])) {
        $link = absolute_url('/events/' . (int) $event['id'] . '/zips');
        $body = '<div dir="rtl" style="font-family:Tahoma,Arial,sans-serif;padding:20px">'
            . '<h2 style="color:#bf3560">تنبيه: سيتم حذف صور فعاليتك</h2>'
            . '<p>فعالية: <strong>' . e((string) $event['title']) . '</strong></p>'
            . '<p>ستُحذف الصور والرسائل نهائيًا بعد <strong>' . $days . ' يوم</strong> (بتاريخ ' . e((string) $event['grace_until']) . ').</p>'
            . '<p style="margin:24px 0"><a href="' . e($link) . '" style="background:#bf3560;color:#fff;padding:12px 28px;border-radius:10px;text-decoration:none;font-weight:bold">تحميل نسخة ZIP</a></p>'
            . '<p style="color:#6b7280;font-size:13px">إن احتجت وقتًا أطول اطلب تمديد فترة التحميل.</p></div>';

        MailService::send((string) $owner['email'], 'باقي ' . $days . ' أيام لحذف صور فعاليتك — لحظة', $body);
    }

    $pdo->prepare('UPDATE events SET warned_stage = :stage, updated_at = NOW() WHERE id = :id')
        ->execute(['stage' => $stage, 'id' => (int) $event['id']]);

    life_log("reminder event #{$event['id']} stage {$stage}");
    $warned++;
}

// 3) الحذف النهائي بعد انتهاء فترة السماح
$expired = $pdo->query(
    "SELECT * FROM events
     WHERE purged_at IS NULL AND grace_until IS NOT NULL AND grace_until <= NOW() AND status <> 'deleted'"
)->fetchAll();

foreach ($expired as $event) {
    if ($dryRun) {
        life_log("DRY-RUN purge event #{$event['id']} ({$event['title']})");
        continue;
    }

    EventLifecycle::purgeContent((int) $event['id'], $event);
    life_log("PURGED event #{$event['id']} ({$event['title']})");
    $purged++;
}

echo '[lifecycle] expired_payments=' . $expiredPayments . ' warned=' . $warned . ' purged=' . $purged . PHP_EOL;
@file_put_contents(
    BASE_PATH . '/storage/logs/cron.log',
    date('Y-m-d H:i:s') . ' lifecycle: payments=' . $expiredPayments . ' warned=' . $warned . ' purged=' . $purged . PHP_EOL,
    FILE_APPEND | LOCK_EX
);

if ($lock) {
    flock($lock, LOCK_UN);
    fclose($lock);
}
