<?php

declare(strict_types=1);

/**
 * جدول المستخدمين.
 * @param PDO $pdo
 */
return static function (PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(255) NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            name VARCHAR(100) NULL,
            role ENUM('user','admin') NOT NULL DEFAULT 'user',
            plan_id BIGINT UNSIGNED NULL,
            email_verified_at DATETIME NULL,
            remember_token VARCHAR(100) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_users_email (email),
            KEY idx_users_plan_id (plan_id),
            CONSTRAINT fk_users_plan FOREIGN KEY (plan_id)
                REFERENCES plans (id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
};
