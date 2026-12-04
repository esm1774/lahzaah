<?php

declare(strict_types=1);

namespace Lahdha\Core;

use PDO;
use RuntimeException;

/**
 * اتصال PDO وحيد لكل التطبيق — Prepared Statements إلزامية.
 */
final class Database
{
    private static ?PDO $pdo = null;
    private static ?PDO $remote = null;

    public static function connection(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $host = (string) config('database.host', '127.0.0.1');
        $port = (int) config('database.port', 3306);
        $name = (string) config('database.name', 'lahdha');
        $charset = (string) config('database.charset', 'utf8mb4');

        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $name, $charset);

        $candidates = [[
            'user' => (string) config('database.user', 'root'),
            'pass' => (string) config('database.pass', ''),
        ]];

        foreach ((array) config('database.pool', []) as $extra) {
            if (!empty($extra['user']) && !empty($extra['pass'])) {
                $candidates[] = ['user' => (string) $extra['user'], 'pass' => (string) $extra['pass']];
            }
        }

        // توزيع عشوائي على المستخدمين لتوزيع الاتصالات
        shuffle($candidates);

        $lastError = null;
        $connected = false;

        foreach ($candidates as $credentials) {
            for ($attempt = 0; $attempt < 2; $attempt++) {
                try {
                    self::$pdo = new PDO($dsn, $credentials['user'], $credentials['pass'], self::options());
                    $connected = true;
                    break 2;
                } catch (\PDOException $e) {
                    $lastError = $e;
                    if (!str_contains($e->getMessage(), 'Operation not permitted')
                        && !str_contains($e->getMessage(), 'Too many connections')
                        && !str_contains($e->getMessage(), 'Connection refused')) {
                        break;
                    }
                    usleep(120000);
                }
            }
        }

        if (!$connected) {
            throw new RuntimeException(
                'تعذر الاتصال بقاعدة البيانات: ' . ($lastError !== null ? $lastError->getMessage() : 'لا يوجد اتصال'),
                0,
                $lastError
            );
        }

        // توحيد توقيت قاعدة البيانات مع توقيت التطبيق
        try {
            $offset = (new \DateTimeImmutable('now', new \DateTimeZone((string) config('app.timezone', 'Asia/Riyadh'))))->format('P');
            self::$pdo->exec("SET time_zone = '" . $offset . "'");
        } catch (\Throwable) {
            // بعض الخوادم تمنع تغيير المنطقة
        }

        return self::$pdo;
    }

    /** إغلاق الاتصال الحالي (يُستخدم في بثّ الجدار بين الاستعلامات). */
    public static function disconnect(): void
    {
        self::$pdo = null;
    }

    /** اتصال بقاعدة البيانات على الاستضافة (لأداة الترحيل). */
    public static function remote(): PDO
    {
        if (self::$remote instanceof PDO) {
            return self::$remote;
        }

        $host = (string) config('database.remote.host', '');
        if ($host === '') {
            throw new RuntimeException('بيانات اتصال الاستضافة غير مُعدّة (REMOTE_DB_* في .env).');
        }

        $port = (int) config('database.remote.port', 3306);
        $name = (string) config('database.remote.name', '');
        $charset = (string) config('database.remote.charset', 'utf8mb4');

        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $name, $charset);

        try {
            self::$remote = new PDO(
                $dsn,
                (string) config('database.remote.user', ''),
                (string) config('database.remote.pass', ''),
                self::options()
            );
        } catch (\PDOException $e) {
            throw new RuntimeException('تعذر الاتصال بقاعدة بيانات الاستضافة: ' . $e->getMessage(), 0, $e);
        }

        return self::$remote;
    }

    /** @return array<int, mixed> */
    private static function options(): array
    {
        return [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_STRINGIFY_FETCHES  => false,
        ];
    }

    /** منع النسخ. */
    private function __construct()
    {
    }
}
