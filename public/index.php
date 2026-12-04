<?php

declare(strict_types=1);

use Lahdha\Core\Bootstrap;
use Lahdha\Core\Router;

/**
 * النقطة الوحيدة المعروضة للويب — كل الطلبات تمر من هنا.
 */

define('BASE_PATH', dirname(__DIR__));

/**
 * معالج الأخطاء المبكر — يُسجَّل قبل تحميل Composer حتى لا يضيع الخطأ
 * (نسخة PHP قديمة، vendor مفقود) داخل صفحة 500 فارغة.
 */
(static function (): void {
    $handled = false;

    set_error_handler(static function (int $severity, string $message, string $file = '', int $line = 0): bool {
        if ((error_reporting() & $severity) === 0) {
            return false;
        }
        Bootstrap::log('PHP[' . $severity . ']: ' . $message . ' in ' . $file . ':' . $line);
        return true;
    });

    register_shutdown_function(static function () use (&$handled): void {
        if ($handled) {
            return;
        }

        $error = error_get_last();
        if ($error === null || !in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            return;
        }

        Bootstrap::log('Fatal: ' . $error['message'] . ' in ' . $error['file'] . ':' . $error['line']);

        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=utf-8');
        }

        echo '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><title>خطأ</title></head>'
            . '<body style="font-family:system-ui,sans-serif;padding:2rem">'
            . '<h1>خطأ في الخادم</h1>'
            . '<p>راجع <code>storage/logs/php-error.log</code> لمزيد من التفاصيل.</p>'
            . '</body></html>';
    });

    set_exception_handler(static function (Throwable $e) use (&$handled): void {
        $handled = true;

        Bootstrap::log('Uncaught ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());

        $debug = function_exists('config') ? (bool) config('app.debug', false) : false;

        // ضغط قاعدة البيانات أو انقطاعها المؤقت → صفحة انشغال بدل 500
        $message = $e->getMessage();
        $overloaded = preg_match(
            '/Too many connections|Connection refused|server has gone away|Operation not permitted|SQLSTATE\[HY000\]\[2002\]|max_user_connections/i',
            $message
        ) === 1;

        if ($overloaded) {
            if (!headers_sent()) {
                http_response_code(503);
                header('Retry-After: 60');
                header('Cache-Control: no-store');
            }

            $retryAfter = 60;
            require BASE_PATH . '/resources/views/errors/503.php';
            exit;
        }

        $problems = Bootstrap::inspect(true);
        Bootstrap::renderErrorPage($e, $problems, $debug);
        exit;
    });
})();

// ── 1) إصدار PHP ───────────────────────────────────────────────────────────
if (PHP_VERSION_ID < 80200) {
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><title>خطأ</title></head>'
        . '<body style="font-family:system-ui,sans-serif;padding:2rem">'
        . '<h1>إصدار PHP غير مناسب</h1>'
        . '<p>إصدار PHP على الخادم هو <strong>' . PHP_VERSION . '</strong> والمطلوب <strong>8.2</strong> فأحدث.</p>'
        . '<p>غيّر إصدار PHP من لوحة الاستضافة (MultiPHP / Select PHP Version) ثم أعد تحميل الصفحة.</p>'
        . '</body></html>';
    exit;
}

// ── 2) ملفات Composer ───────────────────────────────────────────────────────
$autoload = BASE_PATH . '/vendor/autoload.php';
if (!is_file($autoload)) {
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><title>خطأ</title></head>'
        . '<body style="font-family:system-ui,sans-serif;padding:2rem">'
        . '<h1>مجلد vendor/ غير موجود</h1>'
        . '<p>ارفع مجلد <code>vendor/</code> مع المشروع إلى الخادم، أو نفّذ في مجلد المشروع:</p>'
        . '<pre style="direction:ltr;text-align:left;background:#0f172a;color:#e2e8f0;padding:1rem;border-radius:8px">'
        . 'composer install --no-dev --optimize-autoloader</pre>'
        . '</body></html>';
    exit;
}

require $autoload;

// ── 3) متغيرات البيئة ──────────────────────────────────────────────────────
Dotenv\Dotenv::createImmutable(BASE_PATH)->safeLoad();

// توقيت التطبيق (مهم لمقارنة تواريخ الانتهاء والصلاحيات)
date_default_timezone_set((string) config('app.timezone', 'Asia/Riyadh'));

$debug = (bool) config('app.debug', false);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', BASE_PATH . '/storage/logs/php-error.log');

if ($debug) {
    error_reporting(E_ALL);
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
}

// ── 3أ) حماية الرفع من تزامن زائد (قبل أي اتصال قاعدة بيانات) ─────────
$__path = current_path();
$isUploadRequest = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
    && preg_match('#^/e/[^/]+/upload/?$#', $__path) === 1;

// الطلبات التي تلمس قاعدة البيانات فقط (الصفحات المخزّنة لا تدخل البوابة)
$needsDb = $isUploadRequest
    || preg_match('#^/(e/|gallery/|media/|events/|dashboard|admin|payments/|downloads/)#', $__path) === 1;

if ($needsDb) {
    $slots = $isUploadRequest
        ? (int) config('app.concurrency.max_uploads', 12)
        : (int) config('app.concurrency.max_dynamic', 18);
    $wait = $isUploadRequest
        ? (int) config('app.concurrency.upload_wait_ms', 1500)
        : (int) config('app.concurrency.dynamic_wait_ms', 1200);

    if (!\Lahdha\Services\ConcurrencyGate::acquire('db', $slots, $wait)) {
        http_response_code(429);
        header('Retry-After: 5');
        header('Cache-Control: no-store');

        if ($isUploadRequest) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok' => false,
                'code' => 'busy',
                'message' => 'هناك ضغط على الرفع الآن — أعد المحاولة بعد لحظات.',
            ], JSON_UNESCAPED_UNICODE);
        } else {
            header('Content-Type: text/html; charset=utf-8');
            echo '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><title>الموقع مزدحم</title>'
                . '<meta name="viewport" content="width=device-width, initial-scale=1">'
                . '<style>body{font-family:system-ui,Tahoma;background:#fdf5f7;color:#3f0e1e;display:flex;min-height:100vh;align-items:center;justify-content:center;margin:0;padding:24px}'
                . 'div{max-width:420px;background:#fff;border:1px solid #f7d0dc;border-radius:20px;padding:32px;text-align:center}h1{font-size:20px;margin:0 0 10px}p{color:#6b7280;font-size:14px;line-height:1.9;margin:0 0 16px}'
                . 'a{display:inline-block;background:#bf3560;color:#fff;text-decoration:none;padding:12px 24px;border-radius:12px;font-weight:700;font-size:14px}</style></head><body><div>'
                . '<div style="font-size:40px">⏳</div><h1>الموقع مزدحم قليلًا</h1>'
                . '<p>هناك عدد كبير من الزوار الآن. أعد المحاولة بعد لحظات.</p>'
                . '<a href="">إعادة المحاولة</a></div></body></html>';
        }
        exit;
    }
}

// ── 3ب) وضع الصيانة: ملف storage/maintenance.flag يفعّل صفحة 503 فورًا ─────
$requestStartedAt = microtime(true);
$requestPath = current_path();

if ($requestPath !== '/health' && is_file(BASE_PATH . '/storage/maintenance.flag')) {
    http_response_code(503);
    header('Retry-After: 120');
    header('Cache-Control: no-store');
    require BASE_PATH . '/resources/views/errors/503.php';
    exit;
}

// تسجيل الطلبات البطيئة (> 2.5 ثانية) لمراقبة الأداء
register_shutdown_function(static function () use ($requestStartedAt): void {
    $elapsed = microtime(true) - $requestStartedAt;

    if ($elapsed < 2.5) {
        return;
    }

    @file_put_contents(
        BASE_PATH . '/storage/logs/slow.log',
        date('Y-m-d H:i:s') . ' ' . round($elapsed, 2) . 's '
        . (string) ($_SERVER['REQUEST_METHOD'] ?? '?') . ' '
        . (string) ($_SERVER['REQUEST_URI'] ?? '?') . PHP_EOL,
        FILE_APPEND | LOCK_EX
    );
});

// ── 4) فحص مبدئي للبيئة (تسجيل فقط — لا يوقف الصفحة) ───────────────────────
$problems = Bootstrap::inspect();
if ($problems !== []) {
    Bootstrap::logOnce('environment', 'Environment issues: ' . implode(' | ', $problems));
}

// أمان أساسي
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

// الجلسة تُفتح عند الحاجة فقط (انظر Session::ensure) — أخف للصفحات العامة

// المسارات
require BASE_PATH . '/routes/web.php';

Router::dispatch();
