<?php

declare(strict_types=1);

/**
 * مُعبِّئ جدول الباقات بالباقات الأربع.
 * @param PDO $pdo
 */
return static function (PDO $pdo): void {
    $stmt = $pdo->prepare("
        INSERT INTO plans
            (code, name_ar, price, billing, max_events, max_media_per_event,
             allow_video, max_video_seconds, allow_guestbook, allow_live_wall,
             storage_quota_gb, created_at, updated_at)
        VALUES
            (:code, :name_ar, :price, :billing, :max_events, :max_media_per_event,
             :allow_video, :max_video_seconds, :allow_guestbook, :allow_live_wall,
             :storage_quota_gb, NOW(), NOW())
        ON DUPLICATE KEY UPDATE
            name_ar = VALUES(name_ar),
            price = VALUES(price),
            billing = VALUES(billing),
            max_events = VALUES(max_events),
            max_media_per_event = VALUES(max_media_per_event),
            allow_video = VALUES(allow_video),
            max_video_seconds = VALUES(max_video_seconds),
            allow_guestbook = VALUES(allow_guestbook),
            allow_live_wall = VALUES(allow_live_wall),
            storage_quota_gb = VALUES(storage_quota_gb),
            updated_at = NOW()
    ");

    $plans = [
        // المجانية: فعالية واحدة، 50 صورة، صور فقط
        [
            'code' => 'free', 'name_ar' => 'المجانية', 'price' => '0.00', 'billing' => 'once',
            'max_events' => 1, 'max_media_per_event' => 50, 'allow_video' => 0, 'max_video_seconds' => null,
            'allow_guestbook' => 0, 'allow_live_wall' => 0, 'storage_quota_gb' => 1,
        ],
        // الأساسية: 99 ر.س لمرة واحدة — 500 صورة + فيديو + سجل ضيوف + ZIP
        [
            'code' => 'basic', 'name_ar' => 'أساسية', 'price' => '99.00', 'billing' => 'once',
            'max_events' => 1, 'max_media_per_event' => 500, 'allow_video' => 1, 'max_video_seconds' => 60,
            'allow_guestbook' => 1, 'allow_live_wall' => 0, 'storage_quota_gb' => 10,
        ],
        // الاحترافية: 199 ر.س — صور غير محدودة + Live Wall + فيديو دقيقتين + رفع 12 شهرًا
        [
            'code' => 'pro', 'name_ar' => 'احترافية', 'price' => '199.00', 'billing' => 'once',
            'max_events' => 1, 'max_media_per_event' => null, 'allow_video' => 1, 'max_video_seconds' => 120,
            'allow_guestbook' => 1, 'allow_live_wall' => 1, 'storage_quota_gb' => 50,
        ],
        // الأعمال: اشتراك شهري — فعاليات غير محدودة وألبومات وهوية القاعة
        [
            'code' => 'business', 'name_ar' => 'أعمال', 'price' => '149.00', 'billing' => 'monthly',
            'max_events' => null, 'max_media_per_event' => null, 'allow_video' => 1, 'max_video_seconds' => 120,
            'allow_guestbook' => 1, 'allow_live_wall' => 1, 'storage_quota_gb' => 200,
        ],
    ];

    foreach ($plans as $plan) {
        $stmt->execute($plan);
    }
};
