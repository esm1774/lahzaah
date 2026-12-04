<?php

declare(strict_types=1);

namespace Lahdha\Models;

use Lahdha\Core\Database;

/**
 * سجل الضيوف — رسائل نصية وصوتية.
 * لا تُعرض للعامة إلا الرسائل المقبولة (approved).
 */
final class GuestMessage
{
    /** الحالات التي يمكن للمضيف تطبيقها من لوحة مراجعة الرسائل. */
    public const REVIEW_STATUSES = ['pending', 'approved', 'rejected', 'deleted'];

    /**
     * الرسائل المقبولة لفعالية (الأحدث أولًا).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function approvedForEvent(int $eventId, int $limit = 30): array
    {
        $stmt = Database::connection()->prepare(
            "SELECT id, event_id, guest_name, media_path, message_text, created_at
             FROM guest_messages
             WHERE event_id = :event AND status = 'approved'
             ORDER BY created_at DESC, id DESC
             LIMIT :limit"
        );
        $stmt->bindValue(':event', $eventId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', max(1, $limit), \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /** عدد الرسائل المقبولة. */
    public static function approvedCount(int $eventId): int
    {
        $stmt = Database::connection()->prepare(
            "SELECT COUNT(*) FROM guest_messages WHERE event_id = :event AND status = 'approved'"
        );
        $stmt->bindValue(':event', $eventId, \PDO::PARAM_INT);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * الرسائل المقبولة الأحدث من معرّف معيّن — لتحديث الجدار الحي لحظيًا.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function approvedAfterId(int $eventId, int $afterId, int $limit = 10): array
    {
        $stmt = Database::connection()->prepare(
            "SELECT id, event_id, guest_name, media_path, message_text, created_at
             FROM guest_messages
             WHERE event_id = :event AND status = 'approved' AND id > :after
             ORDER BY id ASC
             LIMIT :limit"
        );
        $stmt->bindValue(':event', $eventId, \PDO::PARAM_INT);
        $stmt->bindValue(':after', max(0, $afterId), \PDO::PARAM_INT);
        $stmt->bindValue(':limit', max(1, $limit), \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /** أحدث معرّف لرسالة مقبولة. */
    public static function latestApprovedId(int $eventId): int
    {
        $stmt = Database::connection()->prepare(
            "SELECT COALESCE(MAX(id), 0) FROM guest_messages WHERE event_id = :event AND status = 'approved'"
        );
        $stmt->bindValue(':event', $eventId, \PDO::PARAM_INT);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * تسجيل رسالة ضيف جديدة (نص و/أو صوت) بحالة pending.
     *
     * @param array{guest_name?: ?string, message_text?: ?string, media_path?: ?string, ip_address?: ?string} $data
     */
    public static function create(int $eventId, array $data): int
    {
        $stmt = Database::connection()->prepare(
            "INSERT INTO guest_messages
                (event_id, guest_name, media_path, message_text, ip_address, status, created_at)
             VALUES
                (:event, :name, :path, :text, :ip, 'pending', NOW())"
        );

        $stmt->execute([
            'event' => $eventId,
            'name'  => isset($data['guest_name']) ? mb_substr((string) $data['guest_name'], 0, 100) : null,
            'path'  => $data['media_path'] ?? null,
            'text'  => $data['message_text'] ?? null,
            'ip'    => $data['ip_address'] ?? null,
        ]);

        return (int) Database::connection()->lastInsertId();
    }

    // ─────────────────────────── لوحة مراجعة المضيف ───────────────────────────

    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM guest_messages WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** رسالة واحدة داخل فعالية — للتحقق من الانتماء قبل أي عملية. */
    public static function findForEvent(int $eventId, int $id): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM guest_messages WHERE id = :id AND event_id = :event LIMIT 1'
        );
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->bindValue(':event', $eventId, \PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * رسائل الفعالية للمراجعة — كل الحالات للمضيف فقط.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function reviewList(int $eventId, ?string $status = null, int $limit = 20, int $offset = 0): array
    {
        $sql = 'SELECT id, event_id, guest_name, media_path, message_text, ip_address, status, created_at
                FROM guest_messages
                WHERE event_id = :event';

        $params = ['event' => $eventId];

        if ($status !== null && in_array($status, self::REVIEW_STATUSES, true)) {
            $sql .= ' AND status = :status';
            $params['status'] = $status;
        }

        $sql .= " ORDER BY FIELD(status, 'pending', 'approved', 'rejected', 'deleted'),
                          created_at DESC, id DESC
                  LIMIT :limit OFFSET :offset";

        $stmt = Database::connection()->prepare($sql);
        $stmt->bindValue(':event', $eventId, \PDO::PARAM_INT);

        if (isset($params['status'])) {
            $stmt->bindValue(':status', $params['status']);
        }

        $stmt->bindValue(':limit', max(1, $limit), \PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /** عدد الرسائل المطابقة للتصفية. */
    public static function reviewCount(int $eventId, ?string $status = null): int
    {
        $sql = 'SELECT COUNT(*) FROM guest_messages WHERE event_id = :event';
        $params = ['event' => $eventId];

        if ($status !== null && in_array($status, self::REVIEW_STATUSES, true)) {
            $sql .= ' AND status = :status';
            $params['status'] = $status;
        }

        $stmt = Database::connection()->prepare($sql);
        $stmt->bindValue(':event', $eventId, \PDO::PARAM_INT);

        if (isset($params['status'])) {
            $stmt->bindValue(':status', $params['status']);
        }

        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * عدّاد لكل حالة — لبناء تبويبات التصفية.
     *
     * @return array<string, int>
     */
    public static function reviewCounts(int $eventId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT status, COUNT(*) AS total FROM guest_messages WHERE event_id = :event GROUP BY status'
        );
        $stmt->bindValue(':event', $eventId, \PDO::PARAM_INT);
        $stmt->execute();

        $counts = ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'deleted' => 0];

        foreach ($stmt->fetchAll() as $row) {
            $counts[(string) $row['status']] = (int) $row['total'];
        }

        $counts['all'] = array_sum($counts);

        return $counts;
    }

    /** تحديث حالة رسالة واحدة — مقيّد بالفعالية. */
    public static function updateStatus(int $eventId, int $id, string $status): bool
    {
        if (!in_array($status, self::REVIEW_STATUSES, true)) {
            return false;
        }

        $stmt = Database::connection()->prepare(
            'UPDATE guest_messages SET status = :status WHERE id = :id AND event_id = :event'
        );
        $stmt->bindValue(':status', $status);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->bindValue(':event', $eventId, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    /**
     * تحديث حالة مجموعة رسائل — مقيّدة بالفعالية.
     *
     * @param array<int, int> $ids
     */
    public static function updateStatusBulk(int $eventId, array $ids, string $status): int
    {
        if (!in_array($status, self::REVIEW_STATUSES, true)) {
            return 0;
        }

        $ids = array_values(array_unique(array_filter(
            array_map('intval', $ids),
            static fn (int $id): bool => $id > 0
        )));

        if ($ids === []) {
            return 0;
        }

        $placeholders = [];
        $params = ['event' => $eventId, 'status' => $status];

        foreach ($ids as $i => $id) {
            $key = 'id' . $i;
            $placeholders[] = ':' . $key;
            $params[$key] = $id;
        }

        $stmt = Database::connection()->prepare(
            'UPDATE guest_messages SET status = :status
             WHERE event_id = :event AND id IN (' . implode(', ', $placeholders) . ')'
        );
        $stmt->bindValue(':event', $eventId, \PDO::PARAM_INT);
        $stmt->bindValue(':status', $status);

        foreach ($ids as $i => $id) {
            $stmt->bindValue(':id' . $i, $id, \PDO::PARAM_INT);
        }

        $stmt->execute();

        return $stmt->rowCount();
    }

    /** تعديل اسم الضيف في رسالة — مقيّد بالفعالية. */
    public static function updateGuestName(int $eventId, int $id, ?string $guestName): bool
    {
        $stmt = Database::connection()->prepare(
            'UPDATE guest_messages SET guest_name = :name WHERE id = :id AND event_id = :event'
        );
        $stmt->bindValue(':name', $guestName);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->bindValue(':event', $eventId, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    /** الرسائل المحذوفة الأقدم من مدة محددة — لتنظيف الملفات عبر Cron. */
    public static function deletedBefore(int $days = 30): array
    {
        $stmt = Database::connection()->prepare(
            "SELECT id, media_path FROM guest_messages
             WHERE status = 'deleted' AND created_at < (NOW() - INTERVAL :days DAY)"
        );
        $stmt->bindValue(':days', max(1, $days), \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
