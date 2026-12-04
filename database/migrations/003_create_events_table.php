<?php

declare(strict_types=1);

/**
 * جدول الفعاليات — جوهر نظام Multi-tenant عبر owner_id.
 * @param PDO $pdo
 */
return static function (PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS events (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            owner_id BIGINT UNSIGNED NOT NULL,
            slug VARCHAR(255) NOT NULL,
            title VARCHAR(255) NOT NULL,
            description TEXT NULL,
            event_date DATETIME NULL,
            cover_image_path VARCHAR(500) NULL,
            status ENUM('active','ended','deleted') NOT NULL DEFAULT 'active',
            password_hash VARCHAR(255) NULL,
            expires_at DATETIME NULL,
            upload_enabled TINYINT(1) NOT NULL DEFAULT 1,
            max_uploads INT UNSIGNED NOT NULL DEFAULT 500,
            live_wall_enabled TINYINT(1) NOT NULL DEFAULT 0,
            live_wall_passcode VARCHAR(50) NULL,
            guestbook_enabled TINYINT(1) NOT NULL DEFAULT 1,
            video_enabled TINYINT(1) NOT NULL DEFAULT 0,
            plan_snapshot JSON NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_events_slug (slug),
            KEY idx_events_owner_id (owner_id),
            KEY idx_events_status (status),
            CONSTRAINT fk_events_owner FOREIGN KEY (owner_id)
                REFERENCES users (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
};
