<?php

declare(strict_types=1);

/**
 * جدول المدفوعات.
 * @param PDO $pdo
 */
return static function (PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS payments (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            event_id BIGINT UNSIGNED NULL,
            plan_id BIGINT UNSIGNED NOT NULL,
            amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            currency CHAR(3) NOT NULL DEFAULT 'SAR',
            provider VARCHAR(50) NOT NULL,
            provider_ref VARCHAR(255) NULL,
            status ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            KEY idx_payments_user_id (user_id),
            KEY idx_payments_status (status),
            KEY idx_payments_provider_ref (provider, provider_ref),
            CONSTRAINT fk_payments_user FOREIGN KEY (user_id)
                REFERENCES users (id) ON DELETE CASCADE,
            CONSTRAINT fk_payments_event FOREIGN KEY (event_id)
                REFERENCES events (id) ON DELETE SET NULL,
            CONSTRAINT fk_payments_plan FOREIGN KEY (plan_id)
                REFERENCES plans (id) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
};
