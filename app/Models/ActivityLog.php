<?php

declare(strict_types=1);

namespace Lahdha\Models;

use Lahdha\Core\Database;

/**
 * سجل النشاط — جدول activity_logs.
 * يعرض المضيف آخر العمليات على فعاليته (اعتماد/رفض/رفع/إعدادات…).
 */
final class ActivityLog
{
    /**
     * آخر العمليات على فعالية — الأحدث أولًا.
     *
     * @param array<int, string> $exclude عمليات عالية التكرار تُستبعد من اللوحة
     * @return array<int, array<string, mixed>>
     */
    public static function forEvent(int $eventId, int $limit = 12, array $exclude = []): array
    {
        $sql = 'SELECT id, user_id, action, ip_address, details, created_at
                FROM activity_logs
                WHERE event_id = :event';

        $params = ['event' => $eventId];

        if ($exclude !== []) {
            $placeholders = [];
            foreach (array_values($exclude) as $i => $action) {
                $key = 'ex' . $i;
                $placeholders[] = ':' . $key;
                $params[$key] = $action;
            }
            $sql .= ' AND action NOT IN (' . implode(', ', $placeholders) . ')';
        }

        $sql .= ' ORDER BY id DESC LIMIT :limit';

        $stmt = Database::connection()->prepare($sql);
        $stmt->bindValue(':event', $eventId, \PDO::PARAM_INT);

        foreach ($params as $key => $value) {
            if ($key !== 'event') {
                $stmt->bindValue(':' . $key, $value);
            }
        }

        $stmt->bindValue(':limit', max(1, $limit), \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * عدد زيارات المعرض والجدار الحي — لعرضه في إحصائيات الفعالية.
     */
    public static function visitCount(int $eventId): int
    {
        $stmt = Database::connection()->prepare(
            "SELECT COUNT(*) FROM activity_logs
             WHERE event_id = :event AND action IN ('gallery.view', 'wall.view')"
        );
        $stmt->bindValue(':event', $eventId, \PDO::PARAM_INT);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * عدد عمليات الرفع من الضيوف — لعرضه في إحصائيات الفعالية.
     */
    public static function uploadCount(int $eventId): int
    {
        $stmt = Database::connection()->prepare(
            "SELECT COUNT(*) FROM activity_logs
             WHERE event_id = :event AND action = 'guest.upload'"
        );
        $stmt->bindValue(':event', $eventId, \PDO::PARAM_INT);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }
}
