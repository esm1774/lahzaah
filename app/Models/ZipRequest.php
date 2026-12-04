<?php

declare(strict_types=1);

namespace Lahdha\Models;

use Lahdha\Core\Database;

/**
 * طلبات الأرشيف الجماعي (ZIP) — تُنشأ من لوحة المضيف وتُعالج عبر Cron.
 */
final class ZipRequest
{
    /** @return array<string, mixed>|null */
    public static function latest(int $eventId): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM zip_requests WHERE event_id = :event ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute(['event' => $eventId]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** @return array<int, array<string, mixed>> */
    public static function forEvent(int $eventId, int $limit = 10): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM zip_requests WHERE event_id = :event ORDER BY id DESC LIMIT :limit'
        );
        $stmt->bindValue(':event', $eventId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', max(1, $limit), \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /** طلب قيد الانتظار أو قيد المعالجة (لمنع التكرار). */
    public static function active(int $eventId): ?array
    {
        $stmt = Database::connection()->prepare(
            "SELECT * FROM zip_requests
             WHERE event_id = :event AND status IN ('queued', 'processing')
             ORDER BY id DESC LIMIT 1"
        );
        $stmt->execute(['event' => $eventId]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** طلب جاهز غير منتهي الصلاحية. */
    public static function ready(int $eventId): ?array
    {
        $stmt = Database::connection()->prepare(
            "SELECT * FROM zip_requests
             WHERE event_id = :event AND status = 'ready'
               AND (expires_at IS NULL OR expires_at > NOW())
             ORDER BY id DESC LIMIT 1"
        );
        $stmt->execute(['event' => $eventId]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public static function create(int $eventId, ?int $userId): int
    {
        $stmt = Database::connection()->prepare(
            "INSERT INTO zip_requests (event_id, status, requested_by, created_at)
             VALUES (:event, 'queued', :user, NOW())"
        );
        $stmt->execute(['event' => $eventId, 'user' => $userId]);

        return (int) Database::connection()->lastInsertId();
    }

    /**
     * حجز أول طلب في الانتظار وتحويله إلى processing (آمن مع عدة Cron).
     *
     * @return array<string, mixed>|null
     */
    public static function claimNext(): ?array
    {
        $pdo = Database::connection();

        $pdo->beginTransaction();

        try {
            $stmt = $pdo->query(
                "SELECT * FROM zip_requests
                 WHERE status = 'queued'
                 ORDER BY id ASC
                 LIMIT 1
                 FOR UPDATE"
            );
            $row = $stmt->fetch();

            if ($row === false) {
                $pdo->commit();
                return null;
            }

            $update = $pdo->prepare("UPDATE zip_requests SET status = 'processing' WHERE id = :id");
            $update->execute(['id' => (int) $row['id']]);

            $pdo->commit();

            $row['status'] = 'processing';

            return $row;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function markReady(int $id, string $path, string $token, int $size, string $expiresAt): void
    {
        $stmt = Database::connection()->prepare(
            "UPDATE zip_requests
             SET status = 'ready', file_path = :path, token = :token,
                 file_size = :size, expires_at = :expires, error_message = NULL
             WHERE id = :id"
        );
        $stmt->execute([
            'path'    => $path,
            'token'   => $token,
            'size'    => $size,
            'expires' => $expiresAt,
            'id'      => $id,
        ]);
    }

    public static function markFailed(int $id, string $error): void
    {
        $stmt = Database::connection()->prepare(
            "UPDATE zip_requests SET status = 'failed', error_message = :error WHERE id = :id"
        );
        $stmt->execute(['error' => mb_substr($error, 0, 255), 'id' => $id]);
    }

    /** @return array<string, mixed>|null */
    public static function findByToken(string $token): ?array
    {
        if (strlen($token) < 32) {
            return null;
        }

        $stmt = Database::connection()->prepare(
            'SELECT * FROM zip_requests WHERE token = :token LIMIT 1'
        );
        $stmt->execute(['token' => $token]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * الطلبات المنتهية التي ما زالت تحتفظ بملفات (لتنظيفها).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function expiredWithFiles(int $limit = 50): array
    {
        $stmt = Database::connection()->prepare(
            "SELECT * FROM zip_requests
             WHERE status = 'ready' AND expires_at IS NOT NULL AND expires_at <= NOW()
             ORDER BY id ASC LIMIT :limit"
        );
        $stmt->bindValue(':limit', max(1, $limit), \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public static function markExpired(int $id): void
    {
        $stmt = Database::connection()->prepare(
            "UPDATE zip_requests SET status = 'expired', file_path = NULL WHERE id = :id"
        );
        $stmt->execute(['id' => $id]);
    }
}
