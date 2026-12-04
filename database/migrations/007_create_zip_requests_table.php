<?php

declare(strict_types=1);

/**
 * جدول طلبات الأرشيف الجماعي ZIP.
 * @param PDO $pdo
 */
return static function (PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS zip_requests (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            event_id BIGINT UNSIGNED NOT NULL,
            status ENUM('queued','processing','ready','failed','expired') NOT NULL DEFAULT 'queued',
            file_path VARCHAR(500) NULL,
            requested_by BIGINT UNSIGNED NULL,
            expires_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            KEY idx_zip_requests_status (status),
            KEY idx_zip_requests_event_id (event_id),
            CONSTRAINT fk_zip_requests_event FOREIGN KEY (event_id)
                REFERENCES events (id) ON DELETE CASCADE,
            CONSTRAINT fk_zip_requests_user FOREIGN KEY (requested_by)
                REFERENCES users (id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
};
