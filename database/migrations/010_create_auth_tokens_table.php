<?php

declare(strict_types=1);

/**
 * جدول رموز المصادقة (استعادة كلمة المرور + تحقق البريد)
 * + فهرس مركّب لخادم الحد من محاولات الدخول.
 * @param PDO $pdo
 */
return static function (PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS auth_tokens (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            token_hash CHAR(64) NOT NULL COMMENT 'sha256 للرمز — لا يُخزَّن الرمز الخام',
            type ENUM('password_reset','email_verification') NOT NULL,
            expires_at DATETIME NOT NULL,
            used_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_auth_tokens_token_hash (token_hash),
            KEY idx_auth_tokens_user_id (user_id),
            KEY idx_auth_tokens_type_expires (type, expires_at),
            CONSTRAINT fk_auth_tokens_user FOREIGN KEY (user_id)
                REFERENCES users (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE INDEX idx_activity_logs_action_ip
        ON activity_logs (action, ip_address, created_at)
    ");
};
