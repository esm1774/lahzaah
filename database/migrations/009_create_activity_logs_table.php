<?php

declare(strict_types=1);

/**
 * جدول سجل النشاط — تتبع كل العمليات الحساسة.
 * @param PDO $pdo
 */
return static function (PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS activity_logs (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NULL,
            event_id BIGINT UNSIGNED NULL,
            action VARCHAR(100) NOT NULL,
            ip_address VARCHAR(45) NULL,
            user_agent TEXT NULL,
            details JSON NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            KEY idx_activity_logs_user_id (user_id),
            KEY idx_activity_logs_event_id (event_id),
            KEY idx_activity_logs_action (action),
            CONSTRAINT fk_activity_logs_user FOREIGN KEY (user_id)
                REFERENCES users (id) ON DELETE SET NULL,
            CONSTRAINT fk_activity_logs_event FOREIGN KEY (event_id)
                REFERENCES events (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
};
