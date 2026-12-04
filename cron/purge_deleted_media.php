<?php

declare(strict_types=1);

/**
 * تنظيف الملفات المحذوفة نهائيًا.
 *
 * الصور والرسائل التي حذفها المضيف تبقى في قاعدة البيانات بحالة 'deleted'
 * (حتى يمكن استرجاعها)، وتُمسح ملفاتها من مجلد التخزين بعد مدة محددة.
 *
 * التشغيل (Cron يومي):
 *   php cron/purge_deleted_media.php
 *
 * أو عبر Crontab:
 *   17 4 * * * /usr/bin/php /home/USER/domains/DOMAIN/public_html/lahdha/cron/purge_deleted_media.php
 *
 * الخيارات:
 *   --days=30     مدة الاحتفاظ بالملفات المحذوفة (افتراضي 30 يومًا)
 *   --dry-run     عرض ما سيُحذف دون تنفيذه
 */

define('BASE_PATH', dirname(__DIR__));

// السكربت مخصص للتشغيل من Cron فقط — أي طلب ويب يُرفض.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'هذا السكربت يعمل من Cron فقط.';
    exit;
}

require BASE_PATH . '/vendor/autoload.php';

Dotenv\Dotenv::createImmutable(BASE_PATH)->safeLoad();

date_default_timezone_set((string) config('app.timezone', 'Asia/Riyadh'));

$days = 30;
$dryRun = false;

foreach (array_slice($_SERVER['argv'] ?? [], 1) as $arg) {
    if (str_starts_with($arg, '--days=')) {
        $days = max(1, (int) substr($arg, 7));
    } elseif ($arg === '--dry-run') {
        $dryRun = true;
    }
}

$pdo = Lahdha\Core\Database::connection();

$removedFiles = 0;
$removedRows = 0;

// تاريخ الحدّ يُحسب في PHP — بعض إصدارات MySQL لا تقبل معاملًا داخل INTERVAL
$cutoff = date('Y-m-d H:i:s', strtotime('-' . $days . ' days'));

// ── الصور ────────────────────────────────────────────────────────────────
$mediaStmt = $pdo->prepare(
    "SELECT id, storage_path FROM media
     WHERE status = 'deleted' AND created_at < :cutoff"
);
$mediaStmt->bindValue(':cutoff', $cutoff);
$mediaStmt->execute();

$mediaIds = [];

foreach ($mediaStmt->fetchAll() as $row) {
    $mediaIds[] = (int) $row['id'];

    if ($dryRun) {
        echo "سيُحذف: media #{$row['id']} — {$row['storage_path']}\n";
        continue;
    }

    Lahdha\Services\UploadService::delete((string) $row['storage_path']);
    $removedFiles++;
}

if (!$dryRun && $mediaIds !== []) {
    $in = implode(',', array_map('intval', $mediaIds));
    $removedRows += (int) $pdo->exec("DELETE FROM media WHERE id IN ({$in})");
}

// ── الرسائل الصوتية ──────────────────────────────────────────────────────
$messageStmt = $pdo->prepare(
    "SELECT id, media_path FROM guest_messages
     WHERE status = 'deleted' AND created_at < :cutoff"
);
$messageStmt->bindValue(':cutoff', $cutoff);
$messageStmt->execute();

$messageIds = [];

foreach ($messageStmt->fetchAll() as $row) {
    $messageIds[] = (int) $row['id'];

    if ($dryRun) {
        echo "سيُحذف: message #{$row['id']} — {$row['media_path']}\n";
        continue;
    }

    if (!empty($row['media_path'])) {
        Lahdha\Services\UploadService::delete((string) $row['media_path']);
        $removedFiles++;
    }
}

if (!$dryRun && $messageIds !== []) {
    $in = implode(',', array_map('intval', $messageIds));
    $removedRows += (int) $pdo->exec("DELETE FROM guest_messages WHERE id IN ({$in})");
}

$mode = $dryRun ? 'معاينة' : 'تنفيذ';
echo sprintf(
    "[%s] %s — ملفات محذوفة: %d | سجلات محذوفة: %d (الاحتفاظ %d يومًا)\n",
    date('Y-m-d H:i:s'),
    $mode,
    $removedFiles,
    $removedRows,
    $days
);
