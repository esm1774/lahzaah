<?php

declare(strict_types=1);

/**
 * جدول سجل الضيوف — رسائل نصية وصوتية.
 * @param PDO $pdo
 */
return static function (PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS guest_messages (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            event_id BIGINT UNSIGNED NOT NULL,
            guest_name VARCHAR(100) NULL,
            media_path VARCHAR(500) NULL COMMENT 'الرسالة الصوتية',
            message_text TEXT NULL,
            ip_address VARCHAR(45) NULL,
            status ENUM('pending','approved','rejected','deleted') NOT NULL DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            KEY idx_guest_messages_event_id (event_id),
            KEY idx_guest_messages_status (status),
            CONSTRAINT fk_guest_messages_event FOREIGN KEY (event_id)
                REFERENCES events (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
};
