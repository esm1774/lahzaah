<?php

declare(strict_types=1);

/**
 * الدفع بالتحويل البنكي:
 * - رمز مرجعي فريد لكل طلب.
 * - إيصال + رقم العملية + بصمة الملف (منع التكرار).
 * - مراجعة إدارية (من/متى/ملاحظة).
 * - مهلة دفع 24 ساعة.
 * - فاتورة بسيطة.
 *
 * @param PDO $pdo
 */
return static function (PDO $pdo): void {
    $columns = [
        'reference_code'  => 'ALTER TABLE payments ADD COLUMN reference_code VARCHAR(40) NULL AFTER provider_ref',
        'receipt_path'    => 'ALTER TABLE payments ADD COLUMN receipt_path VARCHAR(500) NULL AFTER reference_code',
        'receipt_hash'    => 'ALTER TABLE payments ADD COLUMN receipt_hash CHAR(64) NULL AFTER receipt_path',
        'transaction_ref' => 'ALTER TABLE payments ADD COLUMN transaction_ref VARCHAR(120) NULL AFTER receipt_hash',
        'review_note'     => 'ALTER TABLE payments ADD COLUMN review_note VARCHAR(500) NULL AFTER transaction_ref',
        'reviewed_by'     => 'ALTER TABLE payments ADD COLUMN reviewed_by BIGINT UNSIGNED NULL AFTER review_note',
        'reviewed_at'     => 'ALTER TABLE payments ADD COLUMN reviewed_at DATETIME NULL AFTER reviewed_by',
        'expires_at'      => 'ALTER TABLE payments ADD COLUMN expires_at DATETIME NULL AFTER reviewed_at',
        'invoice_number'  => 'ALTER TABLE payments ADD COLUMN invoice_number VARCHAR(40) NULL AFTER expires_at',
        'invoice_issued_at' => 'ALTER TABLE payments ADD COLUMN invoice_issued_at DATETIME NULL AFTER invoice_number',
    ];

    foreach ($columns as $name => $sql) {
        if ($pdo->query("SHOW COLUMNS FROM payments LIKE " . $pdo->quote($name))->fetch() === false) {
            $pdo->exec($sql);
        }
    }

    if ($pdo->query("SHOW INDEX FROM payments WHERE Key_name = 'uniq_payment_reference'")->fetch() === false) {
        $pdo->exec('ALTER TABLE payments ADD UNIQUE KEY uniq_payment_reference (reference_code)');
    }
    if ($pdo->query("SHOW INDEX FROM payments WHERE Key_name = 'uniq_payment_receipt_hash'")->fetch() === false) {
        $pdo->exec('ALTER TABLE payments ADD UNIQUE KEY uniq_payment_receipt_hash (receipt_hash)');
    }

    // السعر الجديد للتصريح: 49 ر.س (غير مسجل ضريبة)
    $pdo->exec("UPDATE plans SET price = 49.00, updated_at = NOW() WHERE code = 'pass'");
    $pdo->exec("UPDATE plans SET name_ar = 'تصريح فعالية', max_media_per_event = 1000, storage_quota_gb = 10, allow_guestbook = 1, allow_live_wall = 1, is_active = 1 WHERE code = 'pass'");
};
