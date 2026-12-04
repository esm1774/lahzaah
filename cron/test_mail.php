<?php

declare(strict_types=1);

/**
 * اختبار إعدادات البريد — من Cron/الطرفية فقط.
 *
 * الاستخدام:
 *   php cron/test_mail.php you@example.com
 *
 * يطبع نتيجة الإرسال وأي خطأ من SMTP (دون كشف كلمة المرور).
 */

define('BASE_PATH', dirname(__DIR__));

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'هذا السكربت يعمل من الطرفية فقط.';
    exit;
}

require BASE_PATH . '/vendor/autoload.php';

Dotenv\Dotenv::createImmutable(BASE_PATH)->safeLoad();

$to = trim((string) ($_SERVER['argv'][1] ?? ''));

if ($to === '' || filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
    fwrite(STDERR, "الاستخدام: php cron/test_mail.php you@example.com\n");
    exit(1);
}

echo "المضيف: " . (string) config('app.mail.host') . ':' . (string) config('app.mail.port')
    . ' | التشفير: ' . (string) config('app.mail.encryption', 'tls')
    . ' | المرسل: ' . (string) config('app.mail.from.address') . PHP_EOL;

$ok = Lahdha\Services\MailService::send(
    $to,
    'اختبار البريد — لحظة',
    '<div dir="rtl" style="font-family:Tahoma,Arial,sans-serif;padding:16px">'
    . '<h2>اختبار إعدادات البريد</h2>'
    . '<p>إذا وصلتك هذه الرسالة فإعدادات SMTP تعمل بشكل صحيح.</p>'
    . '<p style="color:#6b7280;font-size:13px">' . date('Y-m-d H:i:s') . '</p>'
    . '</div>'
);

echo $ok ? "✔ تم الإرسال بنجاح إلى {$to}\n" : "✗ فشل الإرسال — راجع storage/logs/php-error.log\n";
exit($ok ? 0 : 1);
