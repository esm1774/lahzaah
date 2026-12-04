<?php

declare(strict_types=1);

/**
 * نموذج التصريح ودورة حياة الفعالية:
 * - pass_started_at: لحظة تفعيل التصريح.
 * - upload_until: نهاية فترة الرفع/الجدار.
 * - grace_until: نهاية فترة التحميل (بعدها حذف).
 * - purged_at: تاريخ الحذف النهائي.
 * - warned_stage: آخر تذكير أُرسل (7/3/1).
 * - باقة «تصريح فعالية».
 *
 * @param PDO $pdo
 */
return static function (PDO $pdo): void {
    $columns = [
        'pass_started_at' => 'ALTER TABLE events ADD COLUMN pass_started_at DATETIME NULL AFTER expires_at',
        'upload_until'    => 'ALTER TABLE events ADD COLUMN upload_until DATETIME NULL AFTER pass_started_at',
        'grace_until'     => 'ALTER TABLE events ADD COLUMN grace_until DATETIME NULL AFTER upload_until',
        'purged_at'       => 'ALTER TABLE events ADD COLUMN purged_at DATETIME NULL AFTER grace_until',
        'warned_stage'    => 'ALTER TABLE events ADD COLUMN warned_stage TINYINT NOT NULL DEFAULT 0 AFTER purged_at',
    ];

    foreach ($columns as $name => $sql) {
        if ($pdo->query("SHOW COLUMNS FROM events LIKE " . $pdo->quote($name))->fetch() === false) {
            $pdo->exec($sql);
        }
    }

    if ($pdo->query("SHOW INDEX FROM events WHERE Key_name = 'idx_events_grace'")->fetch() === false) {
        $pdo->exec('ALTER TABLE events ADD INDEX idx_events_grace (grace_until, purged_at)');
    }

    // باقة التصريح (مرة واحدة)
    $exists = $pdo->query("SELECT id FROM plans WHERE code = 'pass' LIMIT 1")->fetch();
    if ($exists === false) {
        $pdo->exec("
            INSERT INTO plans
                (code, name_ar, price, billing, max_events, max_media_per_event,
                 allow_video, max_video_seconds, allow_guestbook, allow_live_wall,
                 storage_quota_gb, is_active, created_at, updated_at)
            VALUES
                ('pass', 'تصريح فعالية', 149.00, 'once', 1, 1000,
                 0, 0, 1, 1, 10, 1, NOW(), NOW())
        ");
    }
};
