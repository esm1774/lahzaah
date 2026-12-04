<?php

declare(strict_types=1);

namespace Lahdha\Services;

use Lahdha\Core\Database;

/**
 * محدّد محاولات مبني على activity_logs — لا حاجة لتخزين إضافي.
 */
final class RateLimiter
{
    /**
     * @param string $action اسم العملية (مثل auth.login)
     * @param string $ip      عنوان العميل
     * @param int    $max     أقصى عدد محاولات مسموح
     * @param int    $windowSeconds نافذة الزمن بالثواني
     * @param int|null $eventId تقييد المحاولات بفعالية واحدة (اختياري)
     */
    public static function tooManyAttempts(
        string $action,
        string $ip,
        int $max = 5,
        int $windowSeconds = 60,
        ?int $eventId = null
    ): bool {
        return self::attempts($action, $ip, $windowSeconds, $eventId) >= $max;
    }

    public static function attempts(
        string $action,
        string $ip,
        int $windowSeconds = 60,
        ?int $eventId = null
    ): int {
        $sql = "
            SELECT COUNT(*) FROM activity_logs
            WHERE action = :action
              AND ip_address = :ip
              AND created_at >= (NOW() - INTERVAL :window SECOND)
        ";

        $params = [
            ':action' => $action,
            ':ip'    => $ip,
            ':window' => $windowSeconds,
        ];

        if ($eventId !== null) {
            $sql .= ' AND event_id = :event_id';
            $params[':event_id'] = $eventId;
        }

        $stmt = Database::connection()->prepare($sql);
        $stmt->bindValue(':action', $params[':action']);
        $stmt->bindValue(':ip', $params[':ip']);
        $stmt->bindValue(':window', $params[':window'], \PDO::PARAM_INT);

        if ($eventId !== null) {
            $stmt->bindValue(':event_id', $eventId, \PDO::PARAM_INT);
        }

        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }
}
