<?php

declare(strict_types=1);

/**
 * جدول الباقات — الترحيل الأساسي الأول.
 * @param PDO $pdo
 */
return static function (PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS plans (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            code VARCHAR(50) NOT NULL UNIQUE,
            name_ar VARCHAR(100) NOT NULL,
            price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            billing ENUM('once','monthly') NOT NULL DEFAULT 'once',
            max_events INT UNSIGNED NULL COMMENT 'NULL = غير محدود',
            max_media_per_event INT UNSIGNED NULL COMMENT 'NULL = غير محدود',
            allow_video TINYINT(1) NOT NULL DEFAULT 0,
            max_video_seconds INT UNSIGNED NULL,
            allow_guestbook TINYINT(1) NOT NULL DEFAULT 1,
            allow_live_wall TINYINT(1) NOT NULL DEFAULT 0,
            storage_quota_gb INT UNSIGNED NOT NULL DEFAULT 1,
            created_at TIMESTAMP NULL DEFAULT NULL,
            updated_at TIMESTAMP NULL DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
};
