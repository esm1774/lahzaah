<?php

declare(strict_types=1);

/**
 * 1) جدول هويات الضيوف — لاسترجاع الصور من جهاز آخر بالاسم + رمز سري.
 * 2) بصمة الملف (SHA-256) في media — لمنع رفع نفس الصورة مرتين.
 *
 * @param PDO $pdo
 */
return static function (PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS guest_identities (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            event_id BIGINT UNSIGNED NOT NULL,
            name VARCHAR(100) NOT NULL,
            pin_hash VARCHAR(255) NOT NULL,
            token VARCHAR(64) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_event_name (event_id, name),
            KEY idx_event_token (event_id, token),
            CONSTRAINT fk_guest_identities_event FOREIGN KEY (event_id)
                REFERENCES events (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $column = $pdo->query("SHOW COLUMNS FROM media LIKE 'file_hash'")->fetch();

    if ($column === false) {
        $pdo->exec(
            "ALTER TABLE media
             ADD COLUMN file_hash CHAR(64) NULL
             COMMENT 'بصمة SHA-256 للملف — لمنع رفع نفس الصورة مرتين'
             AFTER size_bytes"
        );
    }

    $index = $pdo->query(
        "SHOW INDEX FROM media WHERE Key_name = 'idx_event_file_hash'"
    )->fetch();

    if ($index === false) {
        $pdo->exec('ALTER TABLE media ADD INDEX idx_event_file_hash (event_id, file_hash)');
    }
};
