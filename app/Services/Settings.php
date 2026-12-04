<?php

declare(strict_types=1);

namespace Lahdha\Services;

use Lahdha\Core\Database;

/** إعدادات الموقع المحفوظة في جدول settings. */
final class Settings
{
    /** @var array<string, string>|null */
    private static ?array $cache = null;

    public static function get(string $key, string $default = ''): string
    {
        $all = self::all();

        return $all[$key] ?? $default;
    }

    public static function set(string $key, string $value): void
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO settings (`key`, `value`, updated_at) VALUES (:k, :v, NOW())
             ON DUPLICATE KEY UPDATE `value` = VALUES(`value`), updated_at = NOW()'
        );
        $stmt->execute(['k' => $key, 'v' => $value]);

        self::$cache = null;
        FileCache::forget('settings');
    }

    /** @return array<string, string> */
    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $cached = FileCache::get('settings', 60);
        if (is_array($cached)) {
            return self::$cache = $cached;
        }

        try {
            $rows = Database::connection()->query('SELECT `key`, `value` FROM settings')->fetchAll();
        } catch (\Throwable) {
            return self::$cache = [];
        }

        $out = [];
        foreach ($rows as $row) {
            $out[(string) $row['key']] = (string) ($row['value'] ?? '');
        }

        FileCache::put('settings', $out);

        return self::$cache = $out;
    }
}
