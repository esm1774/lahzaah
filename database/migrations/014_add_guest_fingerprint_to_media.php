<?php

declare(strict_types=1);

/**
 * بصمة الجهاز للضيف — تُستخدم كوسيلة استرجاع لرمز الضيف عندما تُفقد
 * الكوكيز/التخزين المحلي (المتصفحات الداخلية، التصفح الخاص).
 *
 * لا تُستخدم البصمة كهوية بحد ذاتها: عند وجود أكثر من رمز مرتبط بالبصمة
 * نفسها (جهازان متطابقان) لا يُسترجع أي رمز.
 *
 * @param PDO $pdo
 */
return static function (PDO $pdo): void {
    $column = $pdo->query("SHOW COLUMNS FROM media LIKE 'guest_fingerprint'")->fetch();

    if ($column === false) {
        $pdo->exec(
            'ALTER TABLE media
             ADD COLUMN guest_fingerprint VARCHAR(64) NULL
             COMMENT \'تجزئة بصمة الجهاز — لاسترجاع رمز الضيف\'
             AFTER guest_token'
        );
    }

    $index = $pdo->query(
        "SHOW INDEX FROM media WHERE Key_name = 'idx_guest_fingerprint'"
    )->fetch();

    if ($index === false) {
        $pdo->exec('ALTER TABLE media ADD INDEX idx_guest_fingerprint (event_id, guest_fingerprint)');
    }
};
