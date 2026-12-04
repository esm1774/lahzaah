<?php

declare(strict_types=1);

/**
 * توسيع عمود رمز الجدار الحي (live_wall_passcode) ليستوعب password_hash.
 */
return static function (PDO $pdo): void {
    $stmt = $pdo->prepare("
        SELECT CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'events'
          AND COLUMN_NAME = 'live_wall_passcode'
    ");
    $stmt->execute();
    $length = $stmt->fetchColumn();

    if ($length !== false && (int) $length < 255) {
        $pdo->exec("ALTER TABLE events MODIFY live_wall_passcode VARCHAR(255) NULL DEFAULT NULL");
    }
};
