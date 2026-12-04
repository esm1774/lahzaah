<?php

declare(strict_types=1);

namespace Lahdha\Models;

use Lahdha\Core\Database;

/**
 * الألبومات داخل الفعالية الواحدة — يستضيفها الضيف وقت الرفع.
 */
final class Album
{
    /** @return array<int, array<string, mixed>> */
    public static function forEvent(int $eventId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM albums WHERE event_id = :event ORDER BY sort_order ASC, id ASC'
        );
        $stmt->execute(['event' => $eventId]);
        return $stmt->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM albums WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** ألبوم داخل فعالية يملكها المستخدم فقط. */
    public static function findOwned(int $id, int $ownerId): ?array
    {
        $stmt = Database::connection()->prepare("
            SELECT a.* FROM albums a
            INNER JOIN events e ON e.id = a.event_id
            WHERE a.id = :id AND e.owner_id = :owner
            LIMIT 1
        ");
        $stmt->execute(['id' => $id, 'owner' => $ownerId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function create(int $eventId, string $title): int
    {
        $stmt = Database::connection()->prepare("
            INSERT INTO albums (event_id, title, sort_order, created_at, updated_at)
            VALUES (:event, :title, :sort_order, NOW(), NOW())
        ");
        $stmt->execute([
            'event'      => $eventId,
            'title'      => $title,
            'sort_order' => self::nextSortOrder($eventId),
        ]);

        return (int) Database::connection()->lastInsertId();
    }

    public static function update(int $id, string $title): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE albums SET title = :title, updated_at = NOW() WHERE id = :id'
        );
        $stmt->execute(['title' => $title, 'id' => $id]);
    }

    public static function delete(int $id): void
    {
        $stmt = Database::connection()->prepare('DELETE FROM albums WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /** تبديل ترتيب ألبوم مع جاره (تحريك لأعلى / لأسفل). */
    public static function move(int $id, string $direction): bool
    {
        $album = self::find($id);
        if ($album === null) {
            return false;
        }

        $eventId = (int) $album['event_id'];
        $current = (int) $album['sort_order'];

        if ($direction === 'up') {
            $stmt = Database::connection()->prepare(
                'SELECT * FROM albums WHERE event_id = :event AND sort_order < :current ORDER BY sort_order DESC LIMIT 1'
            );
            $stmt->execute(['event' => $eventId, 'current' => $current]);
        } else {
            $stmt = Database::connection()->prepare(
                'SELECT * FROM albums WHERE event_id = :event AND sort_order > :current ORDER BY sort_order ASC LIMIT 1'
            );
            $stmt->execute(['event' => $eventId, 'current' => $current]);
        }

        $sibling = $stmt->fetch();
        if ($sibling === false) {
            return false;
        }

        $update = Database::connection()->prepare(
            'UPDATE albums SET sort_order = :sort, updated_at = NOW() WHERE id = :id'
        );
        $update->execute(['sort' => (int) $sibling['sort_order'], 'id' => $id]);
        $update->execute(['sort' => $current, 'id' => (int) $sibling['id']]);

        return true;
    }

    /** إعادة ترتيب كامل بناءً على قائمة معرّفات مرتّبة. */
    public static function reorder(int $eventId, array $orderedIds): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE albums SET sort_order = :sort, updated_at = NOW() WHERE id = :id AND event_id = :event');

        $order = 0;
        foreach ($orderedIds as $id) {
            if (!is_numeric($id)) {
                continue;
            }
            $stmt->execute(['sort' => $order, 'id' => (int) $id, 'event' => $eventId]);
            $order++;
        }
    }

    public static function nextSortOrder(int $eventId): int
    {
        $stmt = Database::connection()->prepare(
            'SELECT COALESCE(MAX(sort_order), -1) + 1 FROM albums WHERE event_id = :event'
        );
        $stmt->execute(['event' => $eventId]);
        return (int) $stmt->fetchColumn();
    }
}
