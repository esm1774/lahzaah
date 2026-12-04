<?php

declare(strict_types=1);

/**
 * إنشاء (أو ترقية) حساب سوبر أدمن.
 *
 * الاستخدام:
 *   php cron/create_admin.php admin@example.com "كلمة-مرور-قوية"
 *
 * - يرقّي الحساب إن كان موجودًا ويعيد تعيين كلمة المرور.
 * - لا يفعّل 2FA؛ تُطلب من داخل اللوحة عند أول دخول.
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

$email = strtolower(trim((string) ($argv[1] ?? '')));
$password = (string) ($argv[2] ?? '');

if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($password) < 8) {
    fwrite(STDERR, "الاستخدام: php cron/create_admin.php admin@example.com \"كلمة-مرور-قوية\"\n");
    exit(1);
}

$pdo = Lahdha\Core\Database::connection();
$hash = password_hash($password, PASSWORD_DEFAULT);
$existing = Lahdha\Models\User::findByEmail($email);

if ($existing === null) {
    $stmt = $pdo->prepare(
        "INSERT INTO users (email, password_hash, name, role, plan_id, email_verified_at, created_at, updated_at)
         VALUES (:email, :hash, 'مدير النظام', 'admin', NULL, NOW(), NOW(), NOW())"
    );
    $stmt->execute(['email' => $email, 'hash' => $hash]);
    echo "تم إنشاء حساب المدير: {$email}\n";
} else {
    $pdo->prepare(
        "UPDATE users SET role = 'admin', password_hash = :hash, email_verified_at = NOW(), suspended_at = NULL, updated_at = NOW() WHERE id = :id"
    )->execute(['hash' => $hash, 'id' => (int) $existing['id']]);
    echo "تم ترقية الحساب وتعيين كلمة المرور: {$email}\n";
}

echo "سجّل الدخول من /admin/login ثم أكمل إعداد التحقق بخطوتين.\n";
