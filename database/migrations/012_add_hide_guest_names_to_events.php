<?php

declare(strict_types=1);

/**
 * خيار إخفاء أسماء الضيوف على الجدار الحي (وضع العرض على شاشة الحفل).
 */
return static function (PDO $pdo): void {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'events'
          AND COLUMN_NAME = 'hide_guest_names'
    ");
    $stmt->execute();

    if ((int) $stmt->fetchColumn() === 0) {
        $pdo->exec(
            "ALTER TABLE events ADD COLUMN hide_guest_names TINYINT(1) NOT NULL DEFAULT 0 AFTER live_wall_enabled"
        );
    }
};
