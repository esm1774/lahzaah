<?php

declare(strict_types=1);

/**
 * مشغّل المُعبِّئات — الاستخدام:
 *   php database/seed.php
 * ينفّذ ملفات القائمة في database/seeds/ بالترتيب (قابلة للتنفيذ عدة مرات).
 */

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/vendor/autoload.php';

Dotenv\Dotenv::createImmutable(BASE_PATH)->safeLoad();

date_default_timezone_set((string) config('app.timezone', 'Asia/Riyadh'));

$pdo = Lahdha\Core\Database::connection();

$files = glob(BASE_PATH . '/database/seeds/*.php');
sort($files);

foreach ($files as $file) {
    $name = basename($file);
    $seed = require $file;
    if (!is_callable($seed)) {
        fwrite(STDERR, "خطأ: {$name} لا يُرجع callable\n");
        exit(1);
    }
    echo "جارٍ القائمة: {$name} ... ";
    $seed($pdo);
    echo "تم ✓\n";
}

echo "اكتملت القائمة.\n";
