<?php

declare(strict_types=1);

/**
 * إثبات موافقة العميل على الشروط وإخلاء المسؤولية وقت الدفع.
 *
 * @param PDO $pdo
 */
return static function (PDO $pdo): void {
    $columns = [
        'terms_accepted_at' => 'ALTER TABLE payments ADD COLUMN terms_accepted_at DATETIME NULL AFTER review_note',
        'terms_version'     => 'ALTER TABLE payments ADD COLUMN terms_version VARCHAR(20) NULL AFTER terms_accepted_at',
        'terms_ip'          => 'ALTER TABLE payments ADD COLUMN terms_ip VARCHAR(45) NULL AFTER terms_version',
    ];

    foreach ($columns as $name => $sql) {
        if ($pdo->query("SHOW COLUMNS FROM payments LIKE " . $pdo->quote($name))->fetch() === false) {
            $pdo->exec($sql);
        }
    }
};
