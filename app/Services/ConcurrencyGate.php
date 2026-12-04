<?php

declare(strict_types=1);

namespace Lahdha\Services;

/**
 * حدّ تزامن عام عبر أقفال ملفات (بدون قاعدة بيانات).
 * يُستخدم لحماية الرفع من استنزاف اتصالات MySQL في الذروة.
 */
final class ConcurrencyGate
{
    /** @var array<int, resource> */
    private static array $held = [];

    /**
     * يحاول حجز خانة خلال المهلة المحددة. يعيد true إذا نجح.
     */
    public static function acquire(string $name, int $slots, int $waitMs = 1500): bool
    {
        $slots = max(1, $slots);
        $dir = BASE_PATH . '/storage/locks';

        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $deadline = microtime(true) + ($waitMs / 1000);

        do {
            for ($i = 0; $i < $slots; $i++) {
                $path = $dir . '/' . preg_replace('/[^a-z0-9_-]/i', '', $name) . '-' . $i . '.lock';
                $handle = @fopen($path, 'c');

                if ($handle === false) {
                    continue;
                }

                if (@flock($handle, LOCK_EX | LOCK_NB)) {
                    self::$held[] = $handle;

                    return true;
                }

                @fclose($handle);
            }

            usleep(80000);
        } while (microtime(true) < $deadline);

        return false;
    }

    public static function releaseAll(): void
    {
        foreach (self::$held as $handle) {
            @flock($handle, LOCK_UN);
            @fclose($handle);
        }

        self::$held = [];
    }
}
