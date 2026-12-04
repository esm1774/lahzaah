<?php

declare(strict_types=1);

namespace Lahdha\Models;

use Lahdha\Core\Database;

/**
 * وسائط الفعالية — صور الضيوف (وم لاحقًا الفيديو).
 * الملف الفعلي يُحفظ خارج public، والجدول يخزّن المسار والمعلومات فقط.
 */
final class Media
{
    /** الحالات التي تُحتسب ضمن حصة الفعالية (المحذوفة لا تُحتسب). */
    public const COUNTED_STATUSES = ['pending', 'approved', 'rejected'];

    /** الحالات التي يمكن للمضيف تطبيقها من لوحة المراجعة. */
    public const REVIEW_STATUSES = ['pending', 'approved', 'rejected'];

    /** الحالات المسموحة في العمليات الجماعية (تشمل الحذف). */
    public const BULK_STATUSES = ['pending', 'approved', 'rejected', 'deleted'];

    /**
     * تسجيل وسائط جديدة بحالة pending.
     *
     * @param array{
     *     album_id?: ?int,
     *     storage_path: string,
     *     original_filename?: ?string,
     *     mime_type: string,
     *     media_type?: string,
     *     size_bytes?: int,
     *     width?: ?int,
     *     height?: ?int,
     *     duration_seconds?: ?int,
     *     guest_name?: ?string,
     *     ip_address?: ?string,
     *     guest_token?: ?string,
     *     status?: string
     * } $data
     */
    public static function create(int $eventId, array $data): int
    {
        $stmt = Database::connection()->prepare("
            INSERT INTO media (
                event_id, album_id, storage_path, original_filename, mime_type, media_type,
                size_bytes, file_hash, width, height, duration_seconds, storage_quota_source,
                guest_name, ip_address, guest_token, guest_fingerprint, status, created_at
            ) VALUES (
                :event_id, :album_id, :storage_path, :original_filename, :mime_type, :media_type,
                :size_bytes, :file_hash, :width, :height, :duration_seconds, 'platform',
                :guest_name, :ip_address, :guest_token, :guest_fingerprint, :status, NOW()
            )
        ");

        $stmt->execute([
            'event_id'          => $eventId,
            'album_id'          => $data['album_id'] ?? null,
            'storage_path'      => $data['storage_path'],
            'original_filename' => $data['original_filename'] ?? null,
            'mime_type'         => $data['mime_type'],
            'media_type'        => $data['media_type'] ?? 'image',
            'size_bytes'        => (int) ($data['size_bytes'] ?? 0),
            'file_hash'         => $data['file_hash'] ?? null,
            'width'             => $data['width'] ?? null,
            'height'            => $data['height'] ?? null,
            'duration_seconds'  => $data['duration_seconds'] ?? null,
            'guest_name'        => $data['guest_name'] ?? null,
            'ip_address'        => $data['ip_address'] ?? null,
            'guest_token'       => $data['guest_token'] ?? null,
            'guest_fingerprint' => $data['guest_fingerprint'] ?? null,
            'status'            => $data['status'] ?? 'pending',
        ]);

        return (int) Database::connection()->lastInsertId();
    }

    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM media WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** وسائط مقبولة فقط — العنصر الوحيد المسموح عرضه للعامة. */
    public static function findApproved(int $id): ?array
    {
        $stmt = Database::connection()->prepare(
            "SELECT * FROM media WHERE id = :id AND status = 'approved' LIMIT 1"
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** وسائط فعالية معيّنة (للتحقق من الانتماء قبل أي عملية). */
    public static function findForEvent(int $eventId, int $id): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM media WHERE id = :id AND event_id = :event LIMIT 1'
        );
        $stmt->execute(['id' => $id, 'event' => $eventId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** وسائط داخل فعالية يملكها المستخدم فقط — بوابة كل عمليات المراجعة. */
    public static function findOwned(int $id, int $ownerId): ?array
    {
        $stmt = Database::connection()->prepare("
            SELECT m.* FROM media m
            INNER JOIN events e ON e.id = m.event_id
            WHERE m.id = :id AND e.owner_id = :owner
            LIMIT 1
        ");
        $stmt->execute(['id' => $id, 'owner' => $ownerId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * عدد الوسائط المحتسبة في حصة الفعالية.
     *
     * @param array<int, string> $statuses
     */
    public static function countForEvent(int $eventId, array $statuses = self::COUNTED_STATUSES): int
    {
        $placeholders = [];
        $params = ['event' => $eventId];

        foreach (array_values($statuses) as $i => $status) {
            $key = 'st' . $i;
            $placeholders[] = ':' . $key;
            $params[$key] = $status;
        }

        $stmt = Database::connection()->prepare(
            'SELECT COUNT(*) FROM media WHERE event_id = :event AND status IN (' . implode(', ', $placeholders) . ')'
        );
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /**
     * الصور المقبولة لفعالية (للمعرض والجدار الحي).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function approvedForEvent(int $eventId, int $limit = 60, int $offset = 0): array
    {
        $stmt = Database::connection()->prepare(
            "SELECT * FROM media
             WHERE event_id = :event AND status = 'approved'
             ORDER BY created_at ASC, id ASC
             LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue(':event', $eventId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', max(1, $limit), \PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * قائمة الصور المقبولة مع إمكانية الفلترة بألبوم معيّن (صفحات المعرض).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function approvedList(int $eventId, int $limit = 48, int $offset = 0, ?int $albumId = null): array
    {
        $sql = "SELECT id, album_id, original_filename, mime_type, media_type,
                       size_bytes, width, height, guest_name, created_at
                FROM media
                WHERE event_id = :event AND status = 'approved'";

        $params = ['event' => $eventId];

        if ($albumId !== null) {
            $sql .= ' AND album_id = :album';
            $params['album'] = $albumId;
        }

        $sql .= ' ORDER BY created_at DESC, id DESC LIMIT :limit OFFSET :offset';

        $stmt = Database::connection()->prepare($sql);
        $stmt->bindValue(':event', $eventId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', max(1, $limit), \PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), \PDO::PARAM_INT);

        foreach ($params as $key => $value) {
            if ($key !== 'event') {
                $stmt->bindValue(':' . $key, $value, \PDO::PARAM_INT);
            }
        }

        $stmt->execute();

        return $stmt->fetchAll();
    }

    /** عدد الصور المقبولة (مع فلترة ألبوم اختيارية). */
    public static function approvedCount(int $eventId, ?int $albumId = null): int
    {
        $sql = "SELECT COUNT(*) FROM media WHERE event_id = :event AND status = 'approved'";
        $params = ['event' => $eventId];

        if ($albumId !== null) {
            $sql .= ' AND album_id = :album';
            $params['album'] = $albumId;
        }

        $stmt = Database::connection()->prepare($sql);
        $stmt->bindValue(':event', $eventId, \PDO::PARAM_INT);

        if ($albumId !== null) {
            $stmt->bindValue(':album', $albumId, \PDO::PARAM_INT);
        }

        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * الصور المقبولة الأحدث من معرّف معيّن — لتحديث الجدار الحي لحظيًا.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function approvedAfterId(int $eventId, int $afterId, int $limit = 20): array
    {
        $stmt = Database::connection()->prepare(
            "SELECT id, album_id, original_filename, mime_type, media_type,
                    size_bytes, width, height, guest_name, created_at
             FROM media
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

    /** أحدث معرّف لصورة مقبولة في الفعالية. */
    public static function latestApprovedId(int $eventId): int
    {
        $stmt = Database::connection()->prepare(
            "SELECT COALESCE(MAX(id), 0) FROM media WHERE event_id = :event AND status = 'approved'"
        );
        $stmt->bindValue(':event', $eventId, \PDO::PARAM_INT);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * أحدث الصور المقبولة مع ترتيبها زمنيًا (الأقدم ضمن المعروض أولًا).
     * تُستخدم لشاشة الجدار الحي.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function approvedLatest(int $eventId, int $limit = 20): array
    {
        $stmt = Database::connection()->prepare(
            "SELECT id, album_id, original_filename, mime_type, media_type,
                    size_bytes, width, height, guest_name, created_at
             FROM (
                SELECT id, album_id, original_filename, mime_type, media_type,
                       size_bytes, width, height, guest_name, created_at
                FROM media
                WHERE event_id = :event AND status = 'approved'
                ORDER BY id DESC
                LIMIT :limit
             ) AS recent
             ORDER BY id ASC"
        );
        $stmt->bindValue(':event', $eventId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', max(1, $limit), \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * وسائط محدّدة ضمن فعالية واحدة — بترتيب تنازلي بالمعرّف.
     *
     * تُستخدم لقائمة «صوري» في جلسة الضيف.
     *
     * @param array<int, int> $ids
     * @return array<int, array<string, mixed>>
     */
    public static function findManyByIds(int $eventId, array $ids): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $ids),
            static fn (int $id): bool => $id > 0
        )));

        if ($ids === []) {
            return [];
        }

        $placeholders = [];
        $params = ['event' => $eventId];

        foreach ($ids as $i => $id) {
            $key = 'id' . $i;
            $placeholders[] = ':' . $key;
            $params[$key] = $id;
        }

        $stmt = Database::connection()->prepare(
            'SELECT id, album_id, storage_path, original_filename, mime_type, media_type,
                    size_bytes, width, height, guest_name, status, created_at
             FROM media
             WHERE event_id = :event AND id IN (' . implode(', ', $placeholders) . ')
             ORDER BY id DESC'
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value, \PDO::PARAM_INT);
        }
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /** @param array<int, string> $statuses */
    public static function countByStatus(int $eventId, array $statuses): int
    {
        return self::countForEvent($eventId, $statuses);
    }

    /**
     * رمز الضيف المرتبط ببصمة جهاز — للاسترجاع فقط.
     *
     * يُعاد الرمز فقط إذا كانت البصمة مرتبطة برمز واحد لا أكثر؛
     * وجود رمزين يعني جهازين متطابقين (أو بصمة غير مميزة) فلا نخمّن.
     */
    public static function tokenForFingerprint(int $eventId, string $fingerprint): ?string
    {
        $stmt = Database::connection()->prepare(
            "SELECT guest_token, COUNT(*) AS total
             FROM media
             WHERE event_id = :event
               AND guest_fingerprint = :fp
               AND guest_token IS NOT NULL
               AND guest_token <> ''
               AND status <> 'deleted'
             GROUP BY guest_token
             ORDER BY total DESC, MAX(id) DESC
             LIMIT 2"
        );
        $stmt->execute(['event' => $eventId, 'fp' => $fingerprint]);

        $rows = $stmt->fetchAll();

        return count($rows) === 1 ? (string) $rows[0]['guest_token'] : null;
    }

    /**
     * وسيط بنفس بصمة الملف داخل الفعالية — لمنع الرفع المكرر.
     *
     * @return array<string, mixed>|null
     */
    public static function findByFileHash(int $eventId, string $hash): ?array
    {
        $stmt = Database::connection()->prepare(
            "SELECT id, status, guest_name, created_at
             FROM media
             WHERE event_id = :event AND file_hash = :hash AND status NOT IN ('deleted', 'rejected')
             ORDER BY id DESC
             LIMIT 1"
        );
        $stmt->execute(['event' => $eventId, 'hash' => $hash]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * وسائط ضيف معيّن داخل فعالية — بحث برمز الجهاز الدائم.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function findByGuestToken(int $eventId, string $token): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT id, album_id, storage_path, original_filename, mime_type, media_type,
                    size_bytes, width, height, guest_name, status, created_at
             FROM media
             WHERE event_id = :event AND guest_token = :token AND status <> :deleted
             ORDER BY id DESC'
        );
        $stmt->execute(['event' => $eventId, 'token' => $token, 'deleted' => 'deleted']);

        return $stmt->fetchAll();
    }

    // ─────────────────────── لوحة مراجعة صور المضيف ───────────────────────

    /**
     * شرط الفلترة في لوحة المراجعة (الحالة + الألبوم) مع معاملاته.
     *
     * @param array{status?: ?string, album_id?: ?int, without_album?: bool} $filters
     * @return array{0: string, 1: array<string, mixed>}
     */
    private static function reviewWhere(int $eventId, array $filters): array
    {
        $where = 'event_id = :event';
        $params = ['event' => $eventId];

        $status = $filters['status'] ?? null;
        if (is_string($status) && in_array($status, self::REVIEW_STATUSES, true)) {
            $where .= ' AND status = :status';
            $params['status'] = $status;
        }

        $albumId = $filters['album_id'] ?? null;
        if ($albumId !== null && $albumId > 0) {
            $where .= ' AND album_id = :album';
            $params['album'] = $albumId;
        } elseif (!empty($filters['without_album'])) {
            $where .= ' AND album_id IS NULL';
        }

        return [$where, $params];
    }

    /**
     * صور الفعالية للمراجعة — كل الحالات (بما فيها المحذوفة) للمضيف فقط.
     *
     * @param array{status?: ?string, album_id?: ?int, without_album?: bool} $filters
     * @return array<int, array<string, mixed>>
     */
    public static function reviewList(int $eventId, array $filters = [], int $limit = 24, int $offset = 0): array
    {
        [$where, $params] = self::reviewWhere($eventId, $filters);

        $sql = "SELECT id, album_id, storage_path, original_filename, mime_type, media_type,
                       size_bytes, width, height, guest_name, ip_address, status, created_at
                FROM media
                WHERE {$where}
                ORDER BY FIELD(status, 'pending', 'approved', 'rejected', 'deleted'),
                         created_at DESC, id DESC
                LIMIT :limit OFFSET :offset";

        $stmt = Database::connection()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value, is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', max(1, $limit), \PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * عدد الصور المطابقة لفلاتر المراجعة.
     *
     * @param array{status?: ?string, album_id?: ?int, without_album?: bool} $filters
     */
    public static function reviewCount(int $eventId, array $filters = []): int
    {
        [$where, $params] = self::reviewWhere($eventId, $filters);

        $sql = "SELECT COUNT(*) FROM media WHERE {$where}";

        $stmt = Database::connection()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value, is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * عدّاد لكل حالة داخل الفلاتر الحالية — لبناء تبويبات التصفية.
     *
     * @param array{status?: ?string, album_id?: ?int, without_album?: bool} $filters
     * @return array<string, int>
     */
    public static function reviewCounts(int $eventId, array $filters = []): array
    {
        [$where, $params] = self::reviewWhere($eventId, $filters);

        $sql = "SELECT status, COUNT(*) AS total
                FROM media
                WHERE {$where}
                GROUP BY status";

        $stmt = Database::connection()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value, is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $stmt->execute();

        $counts = ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'deleted' => 0];
        foreach ($stmt->fetchAll() as $row) {
            $counts[(string) $row['status']] = (int) $row['total'];
        }
        $counts['all'] = array_sum($counts);

        return $counts;
    }

    /**
     * تحديث حالة مجموعة وسائط — مقيّدة بالفعالية لمنع العبث بصور فعالية أخرى.
     *
     * @param array<int, int> $ids
     */
    public static function updateStatusBulk(int $eventId, array $ids, string $status): int
    {
        if (!in_array($status, self::BULK_STATUSES, true)) {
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
            'UPDATE media SET status = :status
             WHERE event_id = :event AND id IN (' . implode(', ', $placeholders) . ')'
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value, is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $stmt->execute();

        // rowCount() يحدّ الصفوف المُغيَّرة فقط — نحسب عدد الصور الموجودة
        // في الحالة الجديدة لنُبلّغ المضيف بالعدد الحقيقي.
        $count = Database::connection()->prepare(
            'SELECT COUNT(*) FROM media
             WHERE event_id = :event AND status = :status AND id IN (' . implode(', ', $placeholders) . ')'
        );
        foreach ($params as $key => $value) {
            $count->bindValue(':' . $key, $value, is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $count->execute();

        return (int) $count->fetchColumn();
    }

    /** تحديث حالة الوسيط (approved / rejected / deleted / pending). */
    public static function updateStatus(int $id, string $status): void
    {
        $allowed = ['pending', 'approved', 'rejected', 'deleted'];
        if (!in_array($status, $allowed, true)) {
            return;
        }

        $stmt = Database::connection()->prepare('UPDATE media SET status = :status WHERE id = :id');
        $stmt->execute(['status' => $status, 'id' => $id]);
    }

    /**
     * تحديث حالة الوسيط — مقيّد بالفعالية لمنع العبث بصور فعالية أخرى.
     */
    public static function updateStatusForEvent(int $eventId, int $id, string $status): bool
    {
        if (!in_array($status, ['pending', 'approved', 'rejected', 'deleted'], true)) {
            return false;
        }

        $stmt = Database::connection()->prepare(
            'UPDATE media SET status = :status WHERE id = :id AND event_id = :event'
        );
        $stmt->bindValue(':status', $status);
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->bindValue(':event', $eventId, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    /** تعديل اسم الضيف المرتبط بالصورة — مقيّد بالفعالية. */
    public static function updateGuestName(int $eventId, int $id, ?string $guestName): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE media SET guest_name = :name WHERE id = :id AND event_id = :event'
        );
        $stmt->execute(['name' => $guestName, 'id' => $id, 'event' => $eventId]);
    }

    /** إسناد الألبوم — مقيّد بالفعالية. */
    public static function updateAlbum(int $eventId, int $id, ?int $albumId): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE media SET album_id = :album WHERE id = :id AND event_id = :event'
        );
        $stmt->execute(['album' => $albumId, 'id' => $id, 'event' => $eventId]);
    }

    /** حذف نهائي من قاعدة البيانات (يُستخدم مع حذف الملف من التخزين). */
    public static function delete(int $id): void
    {
        $stmt = Database::connection()->prepare('DELETE FROM media WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}
