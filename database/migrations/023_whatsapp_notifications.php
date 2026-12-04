<?php

declare(strict_types=1);

/**
 * إشعارات واتساب: رقم العميل على الدفعة + سجل الإشعارات.
 *
 * @param PDO $pdo
 */
return static function (PDO $pdo): void {
    if ($pdo->query("SHOW COLUMNS FROM payments LIKE 'customer_phone'")->fetch() === false) {
        $pdo->exec('ALTER TABLE payments ADD COLUMN customer_phone VARCHAR(20) NULL AFTER notes');
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS whatsapp_notifications (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            type ENUM('admin','customer','test') NOT NULL DEFAULT 'admin',
            to_phone VARCHAR(20) NOT NULL,
            message TEXT NULL,
            provider VARCHAR(30) NOT NULL DEFAULT 'none',
            status ENUM('queued','sent','failed','skipped') NOT NULL DEFAULT 'queued',
            error VARCHAR(500) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            sent_at DATETIME NULL,
            KEY idx_wa_status (status),
            KEY idx_wa_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
};
