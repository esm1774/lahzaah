<?php

declare(strict_types=1);

namespace Lahdha\Core;

use Throwable;

/**
 * فحص بيئة التشغيل قبل تشغيل التطبيق.
 *
 * الهدف: تحويل خطأ 500 الفارغ على الاستضافة إلى رسالة واضحة قابلة للإصلاح
 * (vendor مفقود، .env ناقص، إصدار PHP قديم، صلاحية storage، قاعدة بيانات).
 */
final class Bootstrap
{
    public const MIN_PHP_VERSION = '8.2.0';

    /** @var array<int, string> */
    private static array $problems = [];

    /** @var array<int, string> */
    private static array $warnings = [];

    /**
     * يجمع مشاكل البيئة التي تعطل التشغيل.
     *
     * @return array<int, string>
     */
    public static function inspect(bool $checkDatabase = false): array
    {
        if (self::$problems !== []) {
            return self::$problems;
        }

        if (PHP_VERSION_ID < 80200) {
            self::$problems[] = sprintf(
                'إصدار PHP على الخادم هو %s بينما المطلوب %s فأحدث — غيّر إصدار PHP من لوحة الاستضافة (MultiPHP / Select PHP Version).',
                PHP_VERSION,
                self::MIN_PHP_VERSION
            );
        }

        if (!is_file(BASE_PATH . '/vendor/autoload.php')) {
            self::$problems[] = 'مجلد vendor/ غير موجود على الخادم — ارفعه مع المشروع أو نفّذ: composer install --no-dev --optimize-autoloader';
        }

        if (!is_file(BASE_PATH . '/.env')) {
            self::$problems[] = 'ملف .env غير موجود على الخادم — انسخ .env.example إلى .env واضبط APP_URL وبيانات قاعدة بيانات الاستضافة.';
        }

        self::inspectStorage();

        if ($checkDatabase && function_exists('config')) {
            $databaseProblem = self::inspectDatabase();
            if ($databaseProblem !== null) {
                self::$problems[] = $databaseProblem;
            }
        }

        return self::$problems;
    }

    /**
     * تنبيهات لا تعطّل الصفحة لكنها تُنشئ مشاكل لاحقًا.
     *
     * @return array<int, string>
     */
    public static function warnings(): array
    {
        return self::$warnings;
    }

    /**
     * يسجّل خطأ قاتلًا في ملف السجل مع مسار احتياطي إن لم يكن المجلد قابلًا للكتابة.
     */
    public static function log(string $message): void
    {
        $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;

        $logDir = BASE_PATH . '/storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0775, true);
        }

        if (is_dir($logDir) && is_writable($logDir)) {
            @file_put_contents($logDir . '/php-error.log', $line, FILE_APPEND | LOCK_EX);
        }

        @error_log(rtrim($line));
    }

    /**
     * يسجّل الرسالة مرة واحدة فقط ما لم تتغيّر — يمنع تضخّم السجل عند تكرار نفس المشكلة.
     */
    public static function logOnce(string $key, string $message): void
    {
        $stateDir = BASE_PATH . '/storage/tmp';
        if (!is_dir($stateDir)) {
            @mkdir($stateDir, 0775, true);
        }

        $stateFile = $stateDir . '/log-once-' . preg_replace('/[^a-z0-9_-]/i', '', $key) . '.txt';
        $hash = md5($message);

        if (is_dir($stateDir) && is_writable($stateDir)) {
            if (is_file($stateFile) && trim((string) @file_get_contents($stateFile)) === $hash) {
                return;
            }
            @file_put_contents($stateFile, $hash);
        }

        self::log($message);
    }

    /**
     * صفحة خطأ عربية أنيقة تشرح سبب العطل وكيفية إصلاحه.
     *
     * @param array<int, string> $problems
     */
    public static function renderErrorPage(Throwable $e, array $problems, bool $debug): void
    {
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=utf-8');
        }

        $reference = strtoupper(bin2hex(random_bytes(3)));
        $message = self::redact($e->getMessage());
        $location = $e->getFile() . ':' . $e->getLine();

        $h = static function (string $text): string {
            return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        };

        echo '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>خطأ 500 — لمحة</title>'
            . '<style>'
            . 'body{font-family:system-ui,"Segoe UI",Tahoma,sans-serif;background:#f8fafc;color:#0f172a;margin:0;padding:2rem}'
            . '.box{max-width:820px;margin:0 auto;background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:1.75rem}'
            . 'h1{margin:0 0 .35rem;font-size:1.4rem;color:#b91c1c}'
            . '.ref{display:inline-block;background:#fee2e2;color:#b91c1c;border-radius:999px;padding:.2rem .7rem;font-size:.8rem;font-weight:700}'
            . 'h2{margin:1.5rem 0 .5rem;font-size:1rem}'
            . 'ul{margin:.25rem 0;padding-inline-start:1.25rem}'
            . 'li{margin:.4rem 0;line-height:1.7}'
            . 'pre{background:#0f172a;color:#e2e8f0;padding:1rem;border-radius:10px;overflow:auto;font-size:.8rem;direction:ltr;text-align:left}'
            . 'code{background:#f1f5f9;padding:.1rem .35rem;border-radius:4px;direction:ltr;display:inline-block}'
            . '.muted{color:#64748b;font-size:.85rem}'
            . '</style></head><body><div class="box">';

        echo '<h1>خطأ 500 — تعذّر تشغيل التطبيق</h1>';
        echo '<p class="muted">مرجع الخطأ: <span class="ref">' . $h($reference) . '</span></p>';

        if ($problems !== []) {
            echo '<h2>أسباب محتملة في إعدادات الخادم</h2><ul>';
            foreach ($problems as $problem) {
                echo '<li>' . $h($problem) . '</li>';
            }
            echo '</ul>';
        }

        echo '<h2>تفاصيل الخطأ</h2>';
        if ($debug) {
            echo '<pre>' . $h(self::redact(get_class($e) . ': ' . $message . "\n\n" . $e->getTraceAsString())) . '</pre>';
        } else {
            echo '<p class="muted">' . $h($message) . '</p>';
            echo '<p class="muted">الموقع: <code>' . $h($location) . '</code></p>';
            echo '<p>التفاصيل الكاملة مسجّلة في <code>storage/logs/php-error.log</code> — '
                . 'راجع هذا الملف عبر لوحة الاستضافة أو File Manager.</p>';
        }

        echo '</div></body></html>';
    }

    // ---------------------------------------------------------------------

    /**
     * يخفي كلمات المرور من الرسائل المعروضة للمستخدم.
     */
    private static function redact(string $message): string
    {
        if (!function_exists('config')) {
            return $message;
        }

        foreach (['database.pass', 'database.remote.pass'] as $key) {
            $secret = (string) config($key, '');
            if ($secret !== '' && str_contains($message, $secret)) {
                $message = str_replace($secret, '***', $message);
            }
        }

        return $message;
    }

    private static function inspectStorage(): void
    {
        foreach (['logs', 'media', 'covers', 'zips', 'audio', 'tmp'] as $dir) {
            $path = BASE_PATH . '/storage/' . $dir;

            if (!is_dir($path)) {
                @mkdir($path, 0775, true);
            }

            if (!is_dir($path)) {
                self::$problems[] = 'مجلد storage/' . $dir . ' غير موجود على الخادم — أنشئه وارفع محتوياته.';
                continue;
            }

            if (!is_writable($path)) {
                self::$problems[] = 'مجلد storage/' . $dir . ' غير قابل للكتابة — امنحه صلاحية 755 أو 775 من File Manager.';
            }
        }
    }

    private static function inspectDatabase(): ?string
    {
        if (!function_exists('config')) {
            return null;
        }

        try {
            Database::connection();
            return null;
        } catch (Throwable $e) {
            $host = (string) config('database.host', '');
            $name = (string) config('database.name', '');
            $user = (string) config('database.user', '');

            return sprintf(
                'تعذّر الاتصال بقاعدة البيانات (%s@%s/%s): %s — تحقّق من DB_HOST وDB_NAME وDB_USER وDB_PASS في ملف .env، '
                . 'ومن إنشاء قاعدة البيانات على الاستضافة وتفعيلها من cPanel.',
                $user,
                $host,
                $name,
                $e->getMessage()
            );
        }
    }

    /** منع النسخ. */
    private function __construct()
    {
    }
}
