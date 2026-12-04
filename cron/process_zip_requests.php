<?php

declare(strict_types=1);

/**
 * معالجة طلبات الأرشيف الجماعي (ZIP) + تنظيف الأرشيفات المنتهية.
 *
 * التشغيل (Cron كل دقيقة أو دقيقتين):
 *   php cron/process_zip_requests.php
 *
 * الخيارات:
 *   --limit=3     أقصى عدد طلبات في التشغيل الواحد (افتراضي 3)
 *   --dry-run     عرض ما سيحدث دون بناء أو حذف
 *   --purge-only  تنظيف الأرشيفات المنتهية فقط
 */

defined('BASE_PATH') || define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';

Dotenv\Dotenv::createImmutable(BASE_PATH)->safeLoad();

// تشغيل عبر Cron (CLI) أو عبر رابط ويب محمي بمفتاح سري (خدمات Cron الخارجية)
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

use Lahdha\Models\Event;
use Lahdha\Models\Media;
use Lahdha\Models\User;
use Lahdha\Models\ZipRequest;
use Lahdha\Services\ActivityLogger;
use Lahdha\Services\MailService;
use Lahdha\Services\UploadService;

$limit = 3;
$dryRun = false;
$purgeOnly = false;

foreach (array_slice($_SERVER['argv'] ?? [], 1) as $arg) {
    if (str_starts_with($arg, '--limit=')) {
        $limit = max(1, (int) substr($arg, 8));
    } elseif ($arg === '--dry-run') {
        $dryRun = true;
    } elseif ($arg === '--purge-only') {
        $purgeOnly = true;
    }
}

// منع تشغيل نسختين معًا (قد يستغرق بناء الأرشيف وقتًا)
$lockHandle = @fopen(BASE_PATH . '/storage/zips/.cron.lock', 'c');
if ($lockHandle !== false && !flock($lockHandle, LOCK_EX | LOCK_NB)) {
    echo "[skip] another ZIP worker is running\n";
    exit(0);
}

$maxBytes = max(1, (int) config('upload.zip_max_gb', 2)) * 1024 * 1024 * 1024;
$expiryHours = max(1, (int) config('upload.zip_expiry_hours', 24));
$zipRoot = BASE_PATH . '/storage/' . trim((string) config('upload.zips', 'zips'), '/');

function zip_log(string $message): void
{
    echo '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
}

/** اسم ملف آمن وفريد داخل الأرشيف. */
function make_zip_entry_name(string $original, array &$used): string
{
    $base = basename(str_replace('\\', '/', $original));
    $base = preg_replace('/[\x00-\x1F\/]+/u', '_', $base) ?? 'photo.jpg';

    if ($base === '' || $base === '.') {
        $base = 'photo.jpg';
    }

    $name = mb_substr($base, 0, 120);
    $extension = pathinfo($name, PATHINFO_EXTENSION);
    $stem = $extension === '' ? $name : mb_substr($name, 0, - (strlen($extension) + 1));

    $candidate = $name;
    $counter = 1;

    while (isset($used[mb_strtolower($candidate)])) {
        $candidate = $stem . ' (' . $counter . ')' . ($extension === '' ? '' : '.' . $extension);
        $counter++;
    }

    $used[mb_strtolower($candidate)] = true;

    return $candidate;
}

/**
 * بناء أرشيف فعالية واحدة.
 *
 * @param array<string, mixed> $request
 */
function build_archive(array $request, int $maxBytes, int $expiryHours, string $zipRoot, bool $dryRun): void
{
    $requestId = (int) $request['id'];
    $eventId = (int) $request['event_id'];

    $event = Event::find($eventId);
    if ($event === null) {
        ZipRequest::markFailed($requestId, 'الفعالية غير موجودة.');
        zip_log("FAILED #{$requestId}: event missing");
        return;
    }

    $total = Media::countForEvent($eventId, ['approved']);

    if ($total === 0) {
        ZipRequest::markFailed($requestId, 'لا توجد صور معتمدة لإنشائها.');
        zip_log("FAILED #{$requestId}: no approved media");
        return;
    }

    if ($dryRun) {
        zip_log("DRY-RUN #{$requestId}: would build {$total} photo(s) for event {$eventId}");
        return;
    }

    $directory = $zipRoot . '/' . $eventId;
    if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
        ZipRequest::markFailed($requestId, 'تعذّر تجهيز مجلد الأرشيف.');
        zip_log("FAILED #{$requestId}: cannot create dir");
        return;
    }

    $temporary = $directory . '/.tmp-' . bin2hex(random_bytes(6)) . '.zip';
    $zip = new ZipArchive();

    if ($zip->open($temporary, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        ZipRequest::markFailed($requestId, 'تعذّر إنشاء ملف الأرشيف.');
        zip_log("FAILED #{$requestId}: cannot open zip");
        return;
    }

    $added = 0;
    $totalBytes = 0;
    $missing = 0;
    $used = [];
    $offset = 0;
    $batch = 200;

    while ($offset < $total) {
        $rows = Media::approvedForEvent($eventId, $batch, $offset);
        if ($rows === []) {
            break;
        }

        foreach ($rows as $row) {
            $absolute = UploadService::absolutePath((string) $row['storage_path']);

            if (!is_file($absolute)) {
                $missing++;
                continue;
            }

            $size = (int) @filesize($absolute);
            if ($totalBytes + $size > $maxBytes) {
                $zip->close();
                @unlink($temporary);
                ZipRequest::markFailed(
                    $requestId,
                    'حجم الصور يتجاوز الحد الأقصى (' . (int) config('upload.zip_max_gb', 2) . ' غيغابايت).'
                );
                zip_log("FAILED #{$requestId}: exceeds max size");
                return;
            }

            $entry = make_zip_entry_name((string) ($row['original_filename'] ?? 'photo.jpg'), $used);
            $zip->addFile($absolute, $entry);

            $added++;
            $totalBytes += $size;
        }

        $offset += $batch;
    }

    if ($added === 0) {
        $zip->close();
        @unlink($temporary);
        ZipRequest::markFailed($requestId, 'لا توجد ملفات متاحة لإنشاء الأرشيف.');
        zip_log("FAILED #{$requestId}: no files on disk");
        return;
    }

    if (!$zip->close()) {
        @unlink($temporary);
        ZipRequest::markFailed($requestId, 'تعذّر إغلاق ملف الأرشيف.');
        zip_log("FAILED #{$requestId}: zip close failed");
        return;
    }

    $finalName = date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.zip';
    $finalRelative = trim((string) config('upload.zips', 'zips'), '/') . '/' . $eventId . '/' . $finalName;
    $finalAbsolute = BASE_PATH . '/storage/' . $finalRelative;

    if (!@rename($temporary, $finalAbsolute)) {
        @unlink($temporary);
        ZipRequest::markFailed($requestId, 'تعذّر حفظ الأرشيف النهائي.');
        zip_log("FAILED #{$requestId}: rename failed");
        return;
    }

    @chmod($finalAbsolute, 0644);

    $size = (int) @filesize($finalAbsolute);
    $token = bin2hex(random_bytes(32));
    $expiresAt = date('Y-m-d H:i:s', time() + $expiryHours * 3600);

    ZipRequest::markReady($requestId, $finalRelative, $token, $size, $expiresAt);

    ActivityLogger::log('zip.ready', null, $eventId, [
        'zip_request_id' => $requestId,
        'photos'         => $added,
        'missing'        => $missing,
        'size'           => $size,
    ]);

    zip_log("READY #{$requestId}: {$added} photo(s), " . round($size / 1048576, 1) . ' MB');

    // إشعار المالك بالبريد
    $owner = User::find((int) $event['owner_id']);
    if ($owner !== null && !empty($owner['email'])) {
        $link = absolute_url('/downloads/' . $token);

        $body = '<div dir="rtl" style="font-family:Tahoma,Arial,sans-serif;padding:20px">'
            . '<h2 style="color:#9f264b">صور فعاليتك جاهزة للتحميل</h2>'
            . '<p>فعالية: <strong>' . e((string) $event['title']) . '</strong></p>'
            . '<p>عدد الصور: ' . $added . ' — حجم الأرشيف: ' . round($size / 1048576, 1) . ' م.ب</p>'
            . '<p style="margin:24px 0"><a href="' . e($link) . '" style="background:#bf3560;color:#fff;padding:12px 28px;border-radius:10px;text-decoration:none;font-weight:bold">تحميل الأرشيف</a></p>'
            . '<p style="color:#6b7280;font-size:13px">الرابط صالح حتى ' . e($expiresAt) . ' (يتطلب تسجيل الدخول بحسابك).</p>'
            . '</div>';

        MailService::send((string) $owner['email'], 'أرشيف صور فعاليتك جاهز — لحظة', $body);
    }
}

// ── 1) تنظيف الأرشيفات المنتهية ───────────────────────────────────────────
foreach (ZipRequest::expiredWithFiles(50) as $expired) {
    $relative = (string) $expired['file_path'];

    if ($dryRun) {
        zip_log('DRY-RUN expire #' . (int) $expired['id'] . ': would delete ' . $relative);
        continue;
    }

    if ($relative !== '') {
        UploadService::delete($relative);
    }

    ZipRequest::markExpired((int) $expired['id']);
    zip_log('EXPIRED #' . (int) $expired['id']);
}

if ($purgeOnly) {
    if ($lockHandle) {
        flock($lockHandle, LOCK_UN);
        fclose($lockHandle);
    }
    exit(0);
}

// ── 2) معالجة الطلبات الجديدة ─────────────────────────────────────────────
$processed = 0;

for ($i = 0; $i < $limit; $i++) {
    $request = $dryRun ? null : ZipRequest::claimNext();

    if ($request === null) {
        break;
    }

    build_archive($request, $maxBytes, $expiryHours, $zipRoot, $dryRun);
    $processed++;
}

if ($dryRun) {
    $queued = \Lahdha\Core\Database::connection()->query("SELECT COUNT(*) FROM zip_requests WHERE status = 'queued'")->fetchColumn();
    zip_log('DRY-RUN: queued requests = ' . (int) $queued);
}

$heartbeat = date('Y-m-d H:i:s') . ' zip: processed=' . $processed . PHP_EOL;
echo '[zip] processed=' . $processed . PHP_EOL;
@file_put_contents(BASE_PATH . '/storage/logs/cron.log', $heartbeat, FILE_APPEND | LOCK_EX);

if ($lockHandle) {
    flock($lockHandle, LOCK_UN);
    fclose($lockHandle);
}
