<?php

declare(strict_types=1);

/**
 * فهارس مركّبة للأداء:
 * - عدّ الزيارات/الرفع لكل فعالية (activity_logs).
 * - سرد الصور المقبولة وعدّ الحالات لكل فعالية (media).
 *
 * @param PDO $pdo
 */
return static function (PDO $pdo): void {
    $indexes = [
        'idx_activity_event_action' => 'ALTER TABLE activity_logs ADD INDEX idx_activity_event_action (event_id, action, created_at)',
        'idx_media_event_status_created' => 'ALTER TABLE media ADD INDEX idx_media_event_status_created (event_id, status, created_at)',
    ];

    foreach ($indexes as $name => $sql) {
        $exists = $pdo->query(
            "SHOW INDEX FROM " . (str_starts_with($name, 'idx_activity') ? 'activity_logs' : 'media') .
            " WHERE Key_name = " . $pdo->quote($name)
        )->fetch();

        if ($exists === false) {
            $pdo->exec($sql);
        }
    }
};
