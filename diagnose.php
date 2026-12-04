<?php

declare(strict_types=1);

/**
 * أداة فحص بيئة الاستضافة — تعمل بدون Composer وبدون .env.
 *
 * الاستخدام:
 *   1) ارفع هذا الملف إلى جذر المشروع على الخادم.
 *   2) افتح: https://example.com/diagnose.php?key=YOUR_TOKEN
 *      (الـ token موجود في .env باسم DIAG_TOKEN)
 *   3) بعد الإصلاح احذف هذا الملف من الخادم.
 */

const DIAG_BASE = __DIR__;

/**
 * يحوّل قيم php.ini المختصرة (40M / 512K / 2G) إلى عدد بالبايت.
 */
function diagnose_bytes(mixed $value): int
{
    $raw = trim((string) $value);
    if ($raw === '') {
        return 0;
    }

    $unit = strtolower($raw[strlen($raw) - 1]);
    $number = (float) $raw;

    return match ($unit) {
        'g'     => (int) ($number * 1024 * 1024 * 1024),
        'm'     => (int) ($number * 1024 * 1024),
        'k'     => (int) ($number * 1024),
        default => (int) $raw,
    };
}

$token = trim((string) ($_GET['key'] ?? ''));
$envPath = DIAG_BASE . '/.env';

// قراءة .env بشكل يدوي (لا نستخدم Dotenv لأنه قد لا يكون موجودًا)
$env = [];
if (is_file($envPath)) {
    foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $value = trim($value);
        if (
            (str_starts_with($value, '"') && str_ends_with($value, '"'))
            || (str_starts_with($value, "'") && str_ends_with($value, "'"))
        ) {
            $value = substr($value, 1, -1);
        }
        $env[trim($key)] = $value;
    }
}

$expected = trim((string) ($env['DIAG_TOKEN'] ?? ''));
$hasEnv = is_file($envPath);

// الحماية: إن كان .env موجودًا فيجب تمرير التوكن.
// إن لم يكن .env موجودًا (تثبيت جديد مكسور) نسمح بالعرض بدون أسرار.
$authorized = !$hasEnv || ($expected !== '' && $token !== '' && hash_equals($expected, $token));

if (!$authorized) {
    http_response_code(403);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><title>ممنوع</title></head>'
        . '<body style="font-family:system-ui,sans-serif;padding:2rem;text-align:center">'
        . '<h1>ممنوع</h1><p>هذه الأداة تتطلب مفتاحًا. أضف <code>DIAG_TOKEN=…</code> إلى ملف <code>.env</code> '
        . 'ثم افتح الصفحة مع <code>?key=…</code>.</p>'
        . '</body></html>';
    exit;
}

// ── الفحوصات ────────────────────────────────────────────────────────────────
$checks = [];

$checks[] = [
    'إصدار PHP',
    PHP_VERSION,
    PHP_VERSION_ID >= 80200,
    'المطلوب 8.2 فأحدث',
];

foreach (['pdo_mysql', 'mbstring', 'gd', 'fileinfo', 'json', 'openssl'] as $ext) {
    $checks[] = [
        'امتداد ' . $ext,
        extension_loaded($ext) ? 'مفعّل' : 'غير مفعّل',
        extension_loaded($ext),
        'مطلوب للتطبيق',
    ];
}

$checks[] = [
    'مجلد vendor/',
    is_file(DIAG_BASE . '/vendor/autoload.php') ? 'موجود' : 'مفقود',
    is_file(DIAG_BASE . '/vendor/autoload.php'),
    'إلا إذا كان مشروعًا بدون Composer',
];

$checks[] = [
    'ملف .env',
    is_file($envPath) ? 'موجود' : 'مفقود',
    is_file($envPath),
    'انسخ .env.example إلى .env',
];

$checks[] = [
    'حدود الرفع (upload_max_filesize)',
    (string) ini_get('upload_max_filesize'),
    diagnose_bytes(ini_get('upload_max_filesize')) >= 20 * 1024 * 1024,
    'يُفضّل 40M أو أكثر',
];

$checks[] = [
    'حدود POST (post_max_size)',
    (string) ini_get('post_max_size'),
    diagnose_bytes(ini_get('post_max_size')) >= 20 * 1024 * 1024,
    'يُفضّل 40M أو أكثر',
];

foreach (['logs', 'media', 'covers', 'zips', 'audio', 'tmp'] as $dir) {
    $path = DIAG_BASE . '/storage/' . $dir;
    $exists = is_dir($path);
    $writable = $exists && is_writable($path);
    $checks[] = [
        'storage/' . $dir,
        $exists ? ($writable ? 'موجود وقابل للكتابة' : 'موجود وغير قابل للكتابة') : 'مفقود',
        $writable,
        'صلاحية 755 أو 775',
    ];
}

$checks[] = [
    '.htaccess في الجذر',
    is_file(DIAG_BASE . '/.htaccess') ? 'موجود' : 'مفقود',
    is_file(DIAG_BASE . '/.htaccess'),
    'مطلوب للتوجيه',
];

$checks[] = [
    'public/.htaccess',
    is_file(DIAG_BASE . '/public/.htaccess') ? 'موجود' : 'مفقود',
    is_file(DIAG_BASE . '/public/.htaccess'),
    'مطلوب إذا كان جذر الموقع داخل public/',
];

// اتصال قاعدة البيانات
$dbOk = false;
    $dbMessage = 'لم يُختبر (لا يوجد .env أو pdo_mysql غير مفعّل)';
$dbHost = (string) ($env['DB_HOST'] ?? '');
$dbName = (string) ($env['DB_NAME'] ?? '');

if ($dbHost !== '' && extension_loaded('pdo_mysql')) {
    try {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $dbHost,
            $env['DB_PORT'] ?? '3306',
            $dbName
        );
        $pdo = new PDO($dsn, (string) ($env['DB_USER'] ?? ''), (string) ($env['DB_PASS'] ?? ''), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
        ]);
        $dbOk = true;
        $dbMessage = 'اتصال ناجح (' . $dbName . ' على ' . $dbHost . ')';
    } catch (Throwable $e) {
        $dbMessage = 'فشل: ' . $e->getMessage();
    }
}

$checks[] = ['قاعدة البيانات', $dbMessage, $dbOk, 'تحقّق من DB_* في .env'];

$failed = 0;
foreach ($checks as $check) {
    if (!$check[2]) {
        $failed++;
    }
}

$h = static fn(string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

echo '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="utf-8">'
    . '<meta name="viewport" content="width=device-width,initial-scale=1">'
    . '<title>فحص بيئة الاستضافة</title><style>'
    . 'body{font-family:system-ui,"Segoe UI",Tahoma,sans-serif;background:#f1f5f9;margin:0;padding:2rem;color:#0f172a}'
    . '.box{max-width:900px;margin:0 auto}.sum{background:#fff;border-radius:14px;padding:1.5rem;margin-bottom:1rem;'
    . 'box-shadow:0 1px 3px rgba(0,0,0,.08)}'
    . '.ok{color:#15803d}.bad{color:#b91c1c;font-weight:700}table{width:100%;border-collapse:collapse;background:#fff;'
    . 'border-radius:14px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,.08)}'
    . 'th,td{padding:.7rem .9rem;text-align:right;border-bottom:1px solid #e2e8f0;font-size:.9rem}'
    . 'th{background:#f8fafc;font-weight:700}code{background:#f1f5f9;padding:.1rem .4rem;border-radius:4px}'
    . '</style></head><body><div class="box">';

echo '<div class="sum"><h1 style="margin:0 0 .5rem">فحص بيئة الاستضافة</h1>';
echo $failed === 0
    ? '<p class="ok" style="font-weight:700">✔ كل الفحوصات ناجحة.</p>'
    : '<p class="bad">✘ ' . $failed . ' فحص فاشل — راجع الصفوف الحمراء أدناه.</p>';
echo '</div>';

echo '<table><thead><tr><th>الفحص</th><th>النتيجة</th><th>الحالة</th><th>ملاحظة</th></tr></thead><tbody>';
foreach ($checks as $check) {
    [$name, $value, $ok, $note] = $check;
    echo '<tr>'
        . '<td>' . $h($name) . '</td>'
        . '<td><code>' . $h((string) $value) . '</code></td>'
        . '<td class="' . ($ok ? 'ok' : 'bad') . '">' . ($ok ? '✔' : '✘') . '</td>'
        . '<td class="muted">' . $h((string) $note) . '</td>'
        . '</tr>';
}
echo '</tbody></table>';

echo '<div class="sum" style="margin-top:1rem">'
    . '<p class="muted">لا تحذف هذا الملف قبل حل المشكلة، ثم احذفه من الخادم.</p>'
    . '</div>';

echo '</div></body></html>';
