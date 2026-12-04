<?php

declare(strict_types=1);

/**
 * نسخة احتياطية يومية لقاعدة البيانات — تُحفظ مضغوطة خارج public.
 *
 * التشغيل (Cron يومي):
 *   php cron/backup_database.php
 *
 * في Crontab (DirectAdmin → Cron Jobs):
 *   30 3 * * * /usr/local/bin/php /home/USER/domains/DOMAIN/public_html/lahdha/cron/backup_database.php --keep=14
 *
 * ماذا يفعل:
 *   - يكتب ملف SQL كامل (بنية + بيانات) مضغوطًا بـ gzip في storage/backups/db/
 *   - يحتفظ بآخر N نسخة (افتراضي 14) ويحذف الأقدم
 *   - يكتب سجلًا في storage/logs/backup.log
 *   - يمنع تشغيل نسختين في الوقت نفسه (lock)
 *
 * الخيارات:
 *   --keep=14    عدد النسخ المحفوظة (0 = بلا حذف)
 *   --dir=PATH   مجلد النسخ (افتراضي storage/backups/db)
 *   --dry-run    عرض ما سيحدث دون كتابة أي ملف
 *
 * ملاحظة: ملف النسخة يستخدم DROP TABLE + CREATE TABLE عند الاستعادة،
 * أي أن الاستعادة تُعيد البيانات إلى لحظة أخذ النسخة.
 */

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/vendor/autoload.php';
Dotenv\Dotenv::createImmutable(BASE_PATH)->safeLoad();

// تشغيل من Cron (CLI) أو من رابط ويب محمي بمفتاح CRON_KEY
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

// ─────────────────────────── الخيارات ───────────────────────────

$keep = 14;
$dryRun = false;
$dir = BASE_PATH . '/storage/backups/db';

foreach (array_slice($_SERVER['argv'] ?? [], 1) as $arg) {
    if (str_starts_with($arg, '--keep=')) {
        $keep = max(0, (int) substr($arg, 7));
    } elseif (str_starts_with($arg, '--dir=')) {
        $dir = rtrim(substr($arg, 6), '/');
    } elseif ($arg === '--dry-run') {
        $dryRun = true;
    }
}

$logFile = BASE_PATH . '/storage/logs/backup.log';

/** سطر في سجل النسخ الاحتياطي. */
function backup_log(string $logFile, string $message): void
{
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
    @file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);
    echo $line;
}

// ─────────────────────────── تجهيز المجلد والقفل ───────────────────────────

if (!is_dir($dir) && !$dryRun && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
    backup_log($logFile, 'FAILED: تعذّر إنشاء مجلد النسخ: ' . $dir);
    exit(1);
}

$lockPath = $dir . '/.backup.lock';
$lock = @fopen($lockPath, 'c');

if ($lock === false) {
    backup_log($logFile, 'FAILED: تعذّر فتح ملف القفل: ' . $lockPath);
    exit(1);
}

if (!flock($lock, LOCK_EX | LOCK_NB)) {
    backup_log($logFile, 'SKIPPED: نسخة أخرى قيد التنفيذ.');
    exit(0);
}

$started = microtime(true);
$file = $dir . '/lahdha-' . date('Y-m-d_His') . '.sql.gz';

try {
    $pdo = Lahdha\Core\Database::connection();
    $dbName = (string) config('database.name', 'lahdha');
    $serverVersion = (string) $pdo->query('SELECT VERSION()')->fetchColumn();

    if ($dryRun) {
        $count = (int) $pdo->query(
            "SELECT COUNT(*) FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'"
        )->fetchColumn();

        backup_log($logFile, sprintf(
            'DRY-RUN: ستُنسخ قاعدة %s (%d جدولًا) إلى %s — الاحتفاظ %d نسخة.',
            $dbName,
            $count,
            $file,
            $keep
        ));
        exit(0);
    }

    $gz = gzopen($file, 'wb9');
    if ($gz === false) {
        throw new RuntimeException('تعذّر إنشاء ملف النسخة: ' . $file);
    }

    $write = static function (string $chunk) use ($gz): void {
        if (gzwrite($gz, $chunk) === false) {
            throw new RuntimeException('تعذّر الكتابة في ملف النسخة.');
        }
    };

    $write(sprintf(
        "-- لحظة — نسخة احتياطية لقاعدة البيانات\n"
        . "-- التاريخ: %s\n-- القاعدة: %s\n-- الخادم: %s\n"
        . "-- الاستعادة: gunzip < الملف | mysql -uUSER -pPASS DB\n\n"
        . "SET NAMES utf8mb4;\n"
        . "SET FOREIGN_KEY_CHECKS=0;\n"
        . "SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n",
        date('Y-m-d H:i:s'),
        $dbName,
        $serverVersion
    ));

    $tables = $pdo->query(
        "SELECT TABLE_NAME FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'
         ORDER BY TABLE_NAME"
    )->fetchAll(PDO::FETCH_COLUMN);

    $rowsTotal = 0;

    foreach ($tables as $table) {
        $table = (string) $table;

        $create = $pdo->query(sprintf('SHOW CREATE TABLE `%s`', $table))->fetch(PDO::FETCH_ASSOC);
        if (!is_array($create) || !isset($create['Create Table'])) {
            throw new RuntimeException('تعذّر قراءة بنية الجدول: ' . $table);
        }

        $write(sprintf(
            "\n-- ───── %s ─────\nDROP TABLE IF EXISTS `%s`;\n%s;\n\n",
            $table,
            $table,
            (string) $create['Create Table']
        ));

        $columns = $pdo->query(sprintf('SHOW COLUMNS FROM `%s`', $table))->fetchAll(PDO::FETCH_COLUMN);
        if ($columns === []) {
            continue;
        }

        $columnList = '`' . implode('`,`', array_map('strval', $columns)) . '`';
        $stmt = $pdo->query(sprintf('SELECT %s FROM `%s`', $columnList, $table));

        $batch = [];
        $flush = static function (array $batch) use ($write, $pdo, $table, $columnList, &$rowsTotal): void {
            if ($batch === []) {
                return;
            }

            $tuples = [];
            foreach ($batch as $row) {
                $values = [];
                foreach ($row as $value) {
                    $values[] = $value === null ? 'NULL' : $pdo->quote((string) $value);
                }
                $tuples[] = '(' . implode(',', $values) . ')';
            }

            $write(sprintf(
                "INSERT INTO `%s` (%s) VALUES\n%s;\n",
                $table,
                $columnList,
                implode(",\n", $tuples)
            ));

            $rowsTotal += count($batch);
        };

        while (($row = $stmt->fetch(PDO::FETCH_NUM)) !== false) {
            $batch[] = $row;
            if (count($batch) >= 200) {
                $flush($batch);
                $batch = [];
            }
        }
        $flush($batch);
    }

    $write("\n-- END OF BACKUP\n");

    if (!gzclose($gz)) {
        throw new RuntimeException('تعذّر إغلاق ملف النسخة.');
    }

    $size = (int) @filesize($file);
    if ($size < 1024) {
        throw new RuntimeException('ملف النسخة صغير جدًا — النسخة غير صالحة.');
    }

    // بصمة للتحقق من سلامة الملف عند النقل
    @file_put_contents($file . '.sha256', hash_file('sha256', $file) . '  ' . basename($file) . PHP_EOL);

    backup_log($logFile, sprintf(
        'OK: %s | %d جدولًا | %d صفًا | %.1f كيلوبايت | %.1f ثانية',
        basename($file),
        count($tables),
        $rowsTotal,
        $size / 1024,
        microtime(true) - $started
    ));
} catch (Throwable $e) {
    // ملف ناقص لا يُترك في المجلد
    if (isset($gz) && is_resource($gz)) {
        @gzclose($gz);
    }
    if (isset($file) && is_file($file)) {
        @unlink($file);
        @unlink($file . '.sha256');
    }

    backup_log($logFile, 'FAILED: ' . $e->getMessage());
    flock($lock, LOCK_UN);
    fclose($lock);
    exit(1);
}

// ─────────────────────────── حذف النسخ الأقدم ───────────────────────────

if ($keep > 0) {
    $files = glob($dir . '/lahdha-*.sql.gz') ?: [];
    rsort($files); // الأحدث أولًا (الاسم يحوي التاريخ)

    $old = array_slice($files, $keep);
    foreach ($old as $path) {
        @unlink($path);
        @unlink($path . '.sha256');
        backup_log($logFile, 'PRUNED: ' . basename($path));
    }
}

flock($lock, LOCK_UN);
fclose($lock);
