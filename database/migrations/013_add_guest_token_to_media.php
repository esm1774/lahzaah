<?php

declare(strict_types=1);

/**
 * رمز الضيف الدائم — يربط الصور بجهاز الضيف عبر الجلسات والكوكيز.
 *
 * بدون هذا العمود كان سجل صور الضيف محصورًا في جلسة PHP (تنتهي بعد
 * 24 دقيقة خمولًا) فيفقد الضيف صوره بمجرد عودته بعد ساعات.
 */
return static function (PDO $pdo): void {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'media'
          AND COLUMN_NAME = 'guest_token'
    ");
    $stmt->execute();

    if ((int) $stmt->fetchColumn() === 0) {
        $pdo->exec(
            "ALTER TABLE media ADD COLUMN guest_token VARCHAR(64) NULL AFTER ip_address"
        );
        $pdo->exec(
            'CREATE INDEX idx_media_guest_token ON media (guest_token)'
        );
    }
};
