<?php

declare(strict_types=1);

/**
 * جدول الوسائط — صور وفيديوهات الضيوف بجودتها الأصلية.
 * @param PDO $pdo
 */
return static function (PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS media (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            event_id BIGINT UNSIGNED NOT NULL,
            album_id BIGINT UNSIGNED NULL,
            storage_path VARCHAR(500) NOT NULL,
            original_filename VARCHAR(255) NULL,
            mime_type VARCHAR(100) NOT NULL,
            media_type ENUM('image','video') NOT NULL DEFAULT 'image',
            size_bytes BIGINT UNSIGNED NOT NULL DEFAULT 0,
            width INT UNSIGNED NULL,
            height INT UNSIGNED NULL,
            duration_seconds INT UNSIGNED NULL,
            storage_quota_source ENUM('platform','google_drive') NOT NULL DEFAULT 'platform',
            guest_name VARCHAR(100) NULL,
            ip_address VARCHAR(45) NULL,
            status ENUM('pending','approved','rejected','deleted') NOT NULL DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            KEY idx_media_event_id (event_id),
            KEY idx_media_album_id (album_id),
            KEY idx_media_status (status),
            KEY idx_media_created_at (created_at),
            CONSTRAINT fk_media_event FOREIGN KEY (event_id)
                REFERENCES events (id) ON DELETE CASCADE,
            CONSTRAINT fk_media_album FOREIGN KEY (album_id)
                REFERENCES albums (id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
};
