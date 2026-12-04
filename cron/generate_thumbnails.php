<?php

declare(strict_types=1);

/**
 * توليد نسخ العرض (مصغّرات) للصور الموجودة مسبقًا.
 *
 * التشغيل:
 *   php cron/generate_thumbnails.php                → كل الصور
 *   php cron/generate_thumbnails.php --event=136    → فعالية واحدة
 *   php cron/generate_thumbnails.php --force        → إعادة التوليد
 *
 * يُنصح بتشغيله مرة واحدة بعد النشر لتسريع أول فتح للمعرض والجدار الحي،
 * ثم لا حاجة له (كل صورة جديدة تُولَّد عند أول طلب).
 */

define('BASE_PATH', dirname(__DIR__));

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'هذا السكربت يعمل من Cron فقط.';
    exit;
}

require BASE_PATH . '/vendor/autoload.php';

Dotenv\Dotenv::createImmutable(BASE_PATH)->safeLoad();

date_default_timezone_set((string) config('app.timezone', 'Asia/Riyadh'));

$eventId = null;
$force = false;

foreach (array_slice($_SERVER['argv'] ?? [], 1) as $arg) {
    if (str_starts_with($arg, '--event=')) {
        $eventId = max(1, (int) substr($arg, 8));
    } elseif ($arg === '--force') {
        $force = true;
    }
}

$pdo = Lahdha\Core\Database::connection();

$sql = "SELECT id, event_id, storage_path, mime_type FROM media
        WHERE status <> 'deleted' AND mime_type LIKE 'image/%'";
$params = [];

if ($eventId !== null) {
    $sql .= ' AND event_id = :event';
    $params['event'] = $eventId;
}

$sql .= ' ORDER BY id';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$generated = 0;
$skipped = 0;
$failed = 0;

foreach ($rows as $row) {
    foreach (Lahdha\Services\DisplayImage::SIZES as $width) {
        $relative = Lahdha\Services\DisplayImage::relativePath((string) $row['storage_path'], $width);
        $absolute = BASE_PATH . '/storage/' . $relative;

        if (!$force && is_file($absolute) && filesize($absolute) > 0) {
            $skipped++;
            continue;
        }

        if ($force) {
            @unlink($absolute);
        }

        if (Lahdha\Services\DisplayImage::ensure((string) $row['storage_path'], $width) !== null) {
            $generated++;
        } else {
            $failed++;
        }
    }
}

printf(
    "[%s] صور: %d | نسخ مولّدة: %d | موجودة مسبقًا: %d | فشل: %d\n",
    date('Y-m-d H:i:s'),
    count($rows),
    $generated,
    $skipped,
    $failed
);
