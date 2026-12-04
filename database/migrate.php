<?php

declare(strict_types=1);

/**
 * مشغّل الترحيلات — الاستخدام:
 *   php database/migrate.php             → القاعدة المحلية
 *   php database/migrate.php --remote    → قاعدة بيانات الاستضافة (REMOTE_DB_*)
 * ينفّذ الملفات غير المنفّذة في database/migrations/ بالترتيب.
 *
 * قاعدة أساسية: الترحيلات تُعدّل **البنية فقط** (جداول/أعمدة/فهارس) ولا تمسّ
 * البيانات. لذلك يرفض المشغّل أي ترحيل يحتوي أوامر حذف — إلا بطلب صريح
 * عبر --allow-destructive.
 */

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/vendor/autoload.php';

Dotenv\Dotenv::createImmutable(BASE_PATH)->safeLoad();

date_default_timezone_set((string) config('app.timezone', 'Asia/Riyadh'));

$remote = in_array('--remote', $argv ?? [], true);
$allowDestructive = in_array('--allow-destructive', $argv ?? [], true);

/**
 * أوامر SQL التي تحذف بيانات أو جداول — تُرفض افتراضيًا.
 *
 * @return list<string>
 */
function destructive_statements(string $sql): array
{
    $patterns = [
        'DROP DATABASE' => '/\bDROP\s+DATABASE\b/i',
        'DROP TABLE'    => '/\bDROP\s+TABLE\b/i',
        'TRUNCATE'      => '/\bTRUNCATE\s+(TABLE\s+)?/i',
        'DELETE FROM'   => '/\bDELETE\s+FROM\b/i',
        'DROP COLUMN'   => '/\bDROP\s+COLUMN\b/i',
    ];

    $found = [];
    foreach ($patterns as $label => $pattern) {
        if (preg_match($pattern, $sql) === 1) {
            $found[] = $label;
        }
    }

    return $found;
}

$pdo = $remote
    ? Lahdha\Core\Database::remote()
    : Lahdha\Core\Database::connection();

$target = $remote
    ? sprintf('%s@%s/%s', (string) config('database.remote.name'), (string) config('database.remote.host'), (string) config('database.remote.name'))
    : sprintf('%s@%s/%s', (string) config('database.name'), (string) config('database.host'), (string) config('database.name'));

echo "الهدف: {$target}\n";

$pdo->exec("
    CREATE TABLE IF NOT EXISTS migrations (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        migration VARCHAR(255) NOT NULL UNIQUE,
        executed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

$done = $pdo->query('SELECT migration FROM migrations')->fetchAll(PDO::FETCH_COLUMN);
$files = glob(BASE_PATH . '/database/migrations/*.php');
sort($files);

$ran = 0;
foreach ($files as $file) {
    $name = basename($file);
    if (in_array($name, $done, true)) {
        continue;
    }

    // حماية البيانات: لا ترحيل يحذف جداول أو صفوفًا أو أعمدة
    if (!$allowDestructive) {
        $forbidden = destructive_statements((string) file_get_contents($file));
        if ($forbidden !== []) {
            fwrite(STDERR, sprintf(
                "✗ أُوقف الترحيل: %s يحتوي أوامر مدمّرة (%s).\n"
                . "  الترحيلات تُعدّل البنية فقط. أصلح الملف، أو نفّذ بـ --allow-destructive إن كنت متأكدًا.\n",
                $name,
                implode(', ', $forbidden)
            ));
            exit(1);
        }
    }

    $migration = require $file;
    if (!is_callable($migration)) {
        fwrite(STDERR, "خطأ: {$name} لا يُرجع callable\n");
        exit(1);
    }
    echo "جارٍ الترحيل: {$name} ... ";
    $migration($pdo);
    $stmt = $pdo->prepare('INSERT INTO migrations (migration) VALUES (:m)');
    $stmt->execute(['m' => $name]);
    echo "تم ✓\n";
    $ran++;
}

echo $ran === 0 ? "لا توجد ترحيلات جديدة.\n" : "تم تنفيذ {$ran} ترحيل.\n";
