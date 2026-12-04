<?php

declare(strict_types=1);

namespace Lahdha\Services;

use Lahdha\Core\Database;

/**
 * تسجيل العمليات الحساسة في activity_logs.
 */
final class ActivityLogger
{
    public static function log(
        string $action,
        ?int $userId = null,
        ?int $eventId = null,
        array $details = []
    ): void {
        $stmt = Database::connection()->prepare("
            INSERT INTO activity_logs (user_id, event_id, action, ip_address, user_agent, details, created_at)
            VALUES (:user_id, :event_id, :action, :ip, :ua, :details, NOW())
        ");

        $stmt->execute([
            'user_id' => $userId,
            'event_id' => $eventId,
            'action'  => $action,
            'ip'      => self::ip(),
            'ua'      => mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 1000),
            'details' => $details === [] ? null : json_encode($details, JSON_UNESCAPED_UNICODE),
        ]);
    }

    /**
     * تسجيل عملية عالية التكرار (زيارة/بثّ) مرة واحدة كل مدة لكل IP وفعالية.
     *
     * يقلّل كتابات قاعدة البيانات في الصفحات العامة، مع إبقاء عدّاد الزيارات
     * معبّرًا (زيارة واحدة كل نافذة زمنية بدل كل تحديث).
     */
    public static function logThrottled(
        string $action,
        ?int $eventId,
        int $minutes = 30,
        array $details = []
    ): void {
        if ($eventId === null) {
            return;
        }

        $stmt = Database::connection()->prepare(
            'SELECT 1 FROM activity_logs
             WHERE action = :action AND ip_address = :ip AND event_id = :event
               AND created_at >= (NOW() - INTERVAL :window MINUTE)
             LIMIT 1'
        );
        $stmt->bindValue(':action', $action);
        $stmt->bindValue(':ip', self::ip());
        $stmt->bindValue(':event', $eventId, \PDO::PARAM_INT);
        $stmt->bindValue(':window', max(1, $minutes), \PDO::PARAM_INT);
        $stmt->execute();

        if ($stmt->fetchColumn() !== false) {
            return;
        }

        self::log($action, null, $eventId, $details);
    }

    public static function ip(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }
}
