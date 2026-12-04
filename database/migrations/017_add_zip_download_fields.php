<?php

declare(strict_types=1);

/**
 * أعمدة إضافية لطلبات ZIP:
 * - token: رابط تحميل عشوائي غير قابل للتخمين.
 * - file_size: حجم الأرشيف لعرضه للمضيف.
 * - error_message: سبب الفشل.
 *
 * @param PDO $pdo
 */
return static function (PDO $pdo): void {
    $columns = [
        'token' => "ALTER TABLE zip_requests ADD COLUMN token CHAR(64) NULL AFTER file_path",
        'file_size' => "ALTER TABLE zip_requests ADD COLUMN file_size BIGINT UNSIGNED NULL AFTER token",
        'error_message' => "ALTER TABLE zip_requests ADD COLUMN error_message VARCHAR(255) NULL AFTER file_size",
    ];

    foreach ($columns as $name => $sql) {
        $exists = $pdo->query("SHOW COLUMNS FROM zip_requests LIKE " . $pdo->quote($name))->fetch();
        if ($exists === false) {
            $pdo->exec($sql);
        }
    }

    $index = $pdo->query("SHOW INDEX FROM zip_requests WHERE Key_name = 'uniq_zip_token'")->fetch();
    if ($index === false) {
        $pdo->exec('ALTER TABLE zip_requests ADD UNIQUE KEY uniq_zip_token (token)');
    }

    $index = $pdo->query("SHOW INDEX FROM zip_requests WHERE Key_name = 'idx_zip_event_created'")->fetch();
    if ($index === false) {
        $pdo->exec('ALTER TABLE zip_requests ADD INDEX idx_zip_event_created (event_id, created_at)');
    }
};
