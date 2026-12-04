<?php

declare(strict_types=1);

namespace Lahdha\Models;

use Lahdha\Core\Database;

final class Plan
{
    /** @return array<int, array<string, mixed>> */
    public static function all(): array
    {
        $stmt = Database::connection()
            ->query('SELECT * FROM plans ORDER BY price ASC, id ASC');
        return $stmt->fetchAll();
    }

    public static function find(string $code): ?array
    {
        $stmt = Database::connection()
            ->prepare('SELECT * FROM plans WHERE code = :code LIMIT 1');
        $stmt->execute(['code' => $code]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function findById(int $id): ?array
    {
        $stmt = Database::connection()
            ->prepare('SELECT * FROM plans WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * الباقات الافتراضية المعروضة عند تعذّر الوصول لقاعدة البيانات.
     * @return array<int, array<string, mixed>>
     */
    public static function defaults(): array
    {
        return [
            [
                'code' => 'free', 'name_ar' => 'المجانية', 'price' => '0.00', 'billing' => 'once',
                'max_events' => 1, 'max_media_per_event' => 50, 'allow_video' => 0, 'max_video_seconds' => null,
                'allow_guestbook' => 0, 'allow_live_wall' => 0, 'storage_quota_gb' => 1,
            ],
            [
                'code' => 'basic', 'name_ar' => 'أساسية', 'price' => '99.00', 'billing' => 'once',
                'max_events' => 1, 'max_media_per_event' => 500, 'allow_video' => 1, 'max_video_seconds' => 60,
                'allow_guestbook' => 1, 'allow_live_wall' => 0, 'storage_quota_gb' => 10,
            ],
            [
                'code' => 'pro', 'name_ar' => 'احترافية', 'price' => '199.00', 'billing' => 'once',
                'max_events' => 1, 'max_media_per_event' => null, 'allow_video' => 1, 'max_video_seconds' => 120,
                'allow_guestbook' => 1, 'allow_live_wall' => 1, 'storage_quota_gb' => 50,
            ],
            [
                'code' => 'business', 'name_ar' => 'أعمال', 'price' => '149.00', 'billing' => 'monthly',
                'max_events' => null, 'max_media_per_event' => null, 'allow_video' => 1, 'max_video_seconds' => 120,
                'allow_guestbook' => 1, 'allow_live_wall' => 1, 'storage_quota_gb' => 200,
            ],
        ];
    }
}
