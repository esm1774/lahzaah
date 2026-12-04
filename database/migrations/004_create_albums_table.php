<?php

declare(strict_types=1);

/**
 * جدول الألبومات داخل الفعالية الواحدة.
 * @param PDO $pdo
 */
return static function (PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS albums (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            event_id BIGINT UNSIGNED NOT NULL,
            title VARCHAR(255) NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_albums_event_id (event_id),
            CONSTRAINT fk_albums_event FOREIGN KEY (event_id)
                REFERENCES events (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
};
