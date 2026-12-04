<?php

declare(strict_types=1);

namespace Lahdha\Models;

use Lahdha\Core\Database;

/**
 * الفعاليات — جدول events.
 * كل فعالية مرتبطة بمالكها (owner_id) لضمان فصل البيانات بين المستخدمين.
 */
final class Event
{
    /** الأعمدة المسموح بتعديلها عبر update() — قائمة بيضاء تمنع حقن SQL. */
    private const EDITABLE = [
        'title',
        'description',
        'event_date',
        'expires_at',
        'cover_image_path',
        'password_hash',
        'upload_enabled',
        'guestbook_enabled',
        'live_wall_enabled',
        'live_wall_passcode',
        'hide_guest_names',
        'max_uploads',
        'status',
        'plan_snapshot',
    ];

    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM events WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** @return array<string, mixed>|null */
    public static function findBySlug(string $slug): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM events WHERE slug = :slug LIMIT 1');
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** فعالية يملكها المستخدم فقط — used for كل عمليات الإدارة. */
    public static function findOwned(int $id, int $ownerId): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM events WHERE id = :id AND owner_id = :owner LIMIT 1'
        );
        $stmt->execute(['id' => $id, 'owner' => $ownerId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * قائمة فعاليات المستخدم مع عدد الصور والألبومات.
     * @return array<int, array<string, mixed>>
     */
    public static function forOwner(int $ownerId): array
    {
        $stmt = Database::connection()->prepare("
            SELECT e.*,
                (SELECT COUNT(*) FROM media m WHERE m.event_id = e.id AND m.status <> 'deleted') AS media_count,
                (SELECT COUNT(*) FROM media m WHERE m.event_id = e.id AND m.status = 'approved')  AS approved_count,
                (SELECT COUNT(*) FROM media m WHERE m.event_id = e.id AND m.status = 'pending')   AS pending_count,
                (SELECT COUNT(*) FROM albums a WHERE a.event_id = e.id) AS album_count
            FROM events e
            WHERE e.owner_id = :owner AND e.status <> 'deleted'
            ORDER BY e.created_at DESC
        ");
        $stmt->execute(['owner' => $ownerId]);
        return $stmt->fetchAll();
    }

    /** عدد الفعاليات النشطة للمستخدم (لحد الباقة). */
    public static function countForOwner(int $ownerId): int
    {
        $stmt = Database::connection()->prepare(
            "SELECT COUNT(*) FROM events WHERE owner_id = :owner AND status <> 'deleted'"
        );
        $stmt->execute(['owner' => $ownerId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * إنشاء فعالية جديدة.
     *
     * @param array{
     *     title: string,
     *     description?: ?string,
     *     event_date?: ?string,
     *     expires_at?: ?string,
     *     cover_image_path?: ?string,
     *     password_hash?: ?string,
     *     upload_enabled?: int,
     *     guestbook_enabled?: int,
     *     live_wall_enabled?: int,
     *     live_wall_passcode?: ?string,
     *     max_uploads?: int,
     *     plan_snapshot?: array<string, mixed>
     * } $data
     */
    public static function create(int $ownerId, array $data): int
    {
        $slug = self::uniqueSlug();

        $stmt = Database::connection()->prepare("
            INSERT INTO events (
                owner_id, slug, title, description, event_date, expires_at,
                cover_image_path, status, password_hash, upload_enabled, max_uploads,
                live_wall_enabled, live_wall_passcode, guestbook_enabled, video_enabled,
                plan_snapshot, created_at, updated_at
            ) VALUES (
                :owner_id, :slug, :title, :description, :event_date, :expires_at,
                :cover_image_path, 'active', :password_hash, :upload_enabled, :max_uploads,
                :live_wall_enabled, :live_wall_passcode, :guestbook_enabled, :video_enabled,
                :plan_snapshot, NOW(), NOW()
            )
        ");

        $stmt->execute([
            'owner_id'            => $ownerId,
            'slug'                => $slug,
            'title'               => $data['title'],
            'description'        => $data['description'] ?? null,
            'event_date'         => $data['event_date'] ?? null,
            'expires_at'         => $data['expires_at'] ?? null,
            'cover_image_path'   => $data['cover_image_path'] ?? null,
            'password_hash'      => $data['password_hash'] ?? null,
            'upload_enabled'     => (int) ($data['upload_enabled'] ?? 1),
            'max_uploads'        => (int) ($data['max_uploads'] ?? 500),
            'live_wall_enabled'  => (int) ($data['live_wall_enabled'] ?? 0),
            'live_wall_passcode' => $data['live_wall_passcode'] ?? null,
            'guestbook_enabled'  => (int) ($data['guestbook_enabled'] ?? 1),
            'video_enabled'      => (int) ($data['video_enabled'] ?? 0),
            'plan_snapshot'      => json_encode($data['plan_snapshot'] ?? [], JSON_UNESCAPED_UNICODE),
        ]);

        return (int) Database::connection()->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public static function update(int $id, array $data): void
    {
        $sets = [];
        $params = ['id' => $id];

        foreach (self::EDITABLE as $column) {
            if (!array_key_exists($column, $data)) {
                continue;
            }
            $sets[] = "`{$column}` = :{$column}";
            $params[$column] = $data[$column];
        }

        if ($sets === []) {
            return;
        }

        $stmt = Database::connection()->prepare(
            'UPDATE events SET ' . implode(', ', $sets) . ', updated_at = NOW() WHERE id = :id'
        );
        $stmt->execute($params);
    }

    /** حذف منطقي (soft delete) — تبقى البيانات قابلة للاسترجاع. */
    public static function softDelete(int $id): void
    {
        $stmt = Database::connection()->prepare(
            "UPDATE events SET status = 'deleted', updated_at = NOW() WHERE id = :id"
        );
        $stmt->execute(['id' => $id]);
    }

    /** إرجاع فعالية محذوفة إلى الحالة النشطة. */
    public static function restore(int $id): void
    {
        $stmt = Database::connection()->prepare(
            "UPDATE events SET status = 'active', updated_at = NOW() WHERE id = :id"
        );
        $stmt->execute(['id' => $id]);
    }

    /** حذف نهائي — تُحذف الألبومات والصور تلقائيًا عبر ON DELETE CASCADE. */
    public static function purge(int $id): void
    {
        $stmt = Database::connection()->prepare('DELETE FROM events WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /**
     * إحصائيات الفعالية: عدد الصور لكل حالة + عدد الضيوف + المساحة المستخدمة.
     * @return array<string, int|float>
     */
    public static function stats(int $eventId): array
    {
        $stmt = Database::connection()->prepare("
            SELECT
                SUM(status = 'approved') AS approved,
                SUM(status = 'pending')  AS pending,
                SUM(status = 'rejected') AS rejected,
                SUM(status = 'deleted')  AS deleted,
                COUNT(*)                 AS total,
                COUNT(DISTINCT CASE
                    WHEN NULLIF(guest_name, '')  IS NOT NULL THEN CONCAT('n:', guest_name)
                    WHEN NULLIF(guest_token, '') IS NOT NULL THEN CONCAT('t:', guest_token)
                    ELSE 'unknown'
                END) AS guests,
                COALESCE(SUM(size_bytes), 0) AS size_bytes
            FROM media WHERE event_id = :id
        ");
        $stmt->execute(['id' => $eventId]);
        $row = $stmt->fetch() ?: [];

        return [
            'approved'   => (int) ($row['approved'] ?? 0),
            'pending'    => (int) ($row['pending'] ?? 0),
            'rejected'   => (int) ($row['rejected'] ?? 0),
            'deleted'    => (int) ($row['deleted'] ?? 0),
            'total'      => (int) ($row['total'] ?? 0),
            'guests'     => (int) ($row['guests'] ?? 0),
            'size_bytes' => (int) ($row['size_bytes'] ?? 0),
        ];
    }

    /**
     * Slug عشوائي غير قابل للتخمين (32 حرفًا من أبجدية بدون أحرف متشابهة).
     */
    public static function randomSlug(int $length = 24): string
    {
        $alphabet = 'abcdefghijkmnopqrstuvwxyz23456789';
        $size = strlen($alphabet);
        $bytes = random_bytes($length);

        $slug = '';
        for ($i = 0; $i < $length; $i++) {
            $slug .= $alphabet[ord($bytes[$i]) % $size];
        }

        return $slug;
    }

    /** slug فريد — إعادة المحاولة عند التعارض (احتمال ضئيل). */
    public static function uniqueSlug(int $attempts = 5): string
    {
        for ($i = 0; $i < $attempts; $i++) {
            $slug = self::randomSlug();
            $stmt = Database::connection()->prepare('SELECT 1 FROM events WHERE slug = :slug LIMIT 1');
            $stmt->execute(['slug' => $slug]);
            if ($stmt->fetchColumn() === false) {
                return $slug;
            }
        }

        return self::randomSlug() . bin2hex(random_bytes(4));
    }

    /**
     * نسخة JSON من حدود الباقة وقت إنشاء الفعالية (plan_snapshot)
     * حتى لا تتأثر حدود الفعالية بتعديلات الباقات لاحقًا.
     *
     * @param array<string, mixed>|null $plan
     * @return array<string, mixed>
     */
    public static function planSnapshot(?array $plan): array
    {
        $plan ??= Plan::defaults()[0];

        return [
            'plan_id'              => isset($plan['id']) ? (int) $plan['id'] : null,
            'code'                 => (string) ($plan['code'] ?? 'free'),
            'name_ar'              => (string) ($plan['name_ar'] ?? 'المجانية'),
            'max_media_per_event'  => isset($plan['max_media_per_event']) && $plan['max_media_per_event'] !== null
                ? (int) $plan['max_media_per_event']
                : null,
            'max_uploads'          => isset($plan['max_uploads']) && $plan['max_uploads'] !== null
                ? (int) $plan['max_uploads']
                : null,
            'allow_video'          => (bool) ($plan['allow_video'] ?? false),
            'max_video_seconds'    => isset($plan['max_video_seconds']) && $plan['max_video_seconds'] !== null
                ? (int) $plan['max_video_seconds']
                : null,
            'allow_guestbook'      => (bool) ($plan['allow_guestbook'] ?? false),
            'allow_live_wall'      => (bool) ($plan['allow_live_wall'] ?? false),
            'storage_quota_gb'     => (int) ($plan['storage_quota_gb'] ?? 1),
            'captured_at'          => date('Y-m-d H:i:s'),
        ];
    }

    /**
     * حدود مطبَّقة على الفعالية من plan_snapshot (مع بدائل آمنة).
     * @param array<string, mixed> $event
     * @return array<string, mixed>
     */
    public static function limits(array $event): array
    {
        $snapshot = json_decode((string) ($event['plan_snapshot'] ?? ''), true);
        if (!is_array($snapshot)) {
            $snapshot = [];
        }

        $maxMedia = $snapshot['max_media_per_event'] ?? null;

        return [
            'plan_name'        => (string) ($snapshot['name_ar'] ?? 'المجانية'),
            'plan_code'        => (string) ($snapshot['code'] ?? 'free'),
            'max_media'        => $maxMedia === null ? null : (int) $maxMedia,
            'max_uploads'      => (int) ($event['max_uploads'] ?? ($maxMedia ?? 500)),
            'allow_video'      => (bool) ($snapshot['allow_video'] ?? false),
            'max_video_seconds' => $snapshot['max_video_seconds'] ?? null,
            'allow_guestbook'  => (bool) ($snapshot['allow_guestbook'] ?? false),
            'allow_live_wall'  => (bool) ($snapshot['allow_live_wall'] ?? false),
            'storage_quota_gb' => (int) ($snapshot['storage_quota_gb'] ?? 1),
        ];
    }
}
