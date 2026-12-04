<?php

declare(strict_types=1);

namespace Lahdha\Services;

/** كاش ملفات بسيط (بدون قاعدة بيانات) للبيانات العامة. */
final class FileCache
{
    private static function path(string $key): string
    {
        $safe = preg_replace('/[^a-z0-9_-]/i', '', $key) ?: 'cache';

        return BASE_PATH . '/storage/cache/' . $safe . '.json';
    }

    public static function get(string $key, int $ttl): mixed
    {
        $path = self::path($key);

        if (!is_file($path)) {
            return null;
        }

        if (time() - (int) @filemtime($path) > $ttl) {
            return null;
        }

        $raw = @file_get_contents($path);
        if ($raw === false || $raw === '') {
            return null;
        }

        $data = json_decode($raw, true);

        return json_last_error() === JSON_ERROR_NONE ? $data : null;
    }

    public static function put(string $key, mixed $value): void
    {
        $dir = BASE_PATH . '/storage/cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $tmp = self::path($key) . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($tmp, json_encode($value, JSON_UNESCAPED_UNICODE)) !== false) {
            @rename($tmp, self::path($key));
        }
    }

    public static function forget(string $key): void
    {
        @unlink(self::path($key));
    }
}
