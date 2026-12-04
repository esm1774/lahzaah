<?php

declare(strict_types=1);

/**
 * بنية لوحة السوبر أدمن:
 * - حقول إدارة على users (تعليق، 2FA، آخر دخول).
 * - جدول تدقيق إداري.
 * - جدول إعدادات.
 * - تفعيل/تعطيل الباقات + ملاحظات الدفع.
 *
 * @param PDO $pdo
 */
return static function (PDO $pdo): void {
    $userColumns = [
        'suspended_at'        => 'ALTER TABLE users ADD COLUMN suspended_at DATETIME NULL',
        'admin_totp_secret'   => 'ALTER TABLE users ADD COLUMN admin_totp_secret VARCHAR(64) NULL',
        'admin_totp_enabled'  => 'ALTER TABLE users ADD COLUMN admin_totp_enabled TINYINT(1) NOT NULL DEFAULT 0',
        'last_login_at'       => 'ALTER TABLE users ADD COLUMN last_login_at DATETIME NULL',
        'last_login_ip'       => 'ALTER TABLE users ADD COLUMN last_login_ip VARCHAR(45) NULL',
    ];

    foreach ($userColumns as $name => $sql) {
        if ($pdo->query("SHOW COLUMNS FROM users LIKE " . $pdo->quote($name))->fetch() === false) {
            $pdo->exec($sql);
        }
    }

    if ($pdo->query("SHOW COLUMNS FROM plans LIKE 'is_active'")->fetch() === false) {
        $pdo->exec('ALTER TABLE plans ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1');
    }

    if ($pdo->query("SHOW COLUMNS FROM payments LIKE 'notes'")->fetch() === false) {
        $pdo->exec('ALTER TABLE payments ADD COLUMN notes VARCHAR(255) NULL');
    }

    if ($pdo->query("SHOW COLUMNS FROM payments LIKE 'paid_at'")->fetch() === false) {
        $pdo->exec('ALTER TABLE payments ADD COLUMN paid_at DATETIME NULL');
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS admin_audit (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            admin_id BIGINT UNSIGNED NULL,
            action VARCHAR(100) NOT NULL,
            target_type VARCHAR(50) NULL,
            target_id BIGINT UNSIGNED NULL,
            details TEXT NULL,
            ip_address VARCHAR(45) NULL,
            user_agent VARCHAR(255) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            KEY idx_admin_audit_admin (admin_id),
            KEY idx_admin_audit_created (created_at),
            CONSTRAINT fk_admin_audit_admin FOREIGN KEY (admin_id)
                REFERENCES users (id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS settings (
            `key` VARCHAR(100) NOT NULL PRIMARY KEY,
            `value` TEXT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
};
