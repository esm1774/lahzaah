<?php

declare(strict_types=1);

/**
 * تقارير DMARC المجمّعة: التقرير + سجلات المصادر.
 *
 * @param PDO $pdo
 */
return static function (PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS dmarc_reports (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            report_id VARCHAR(120) NOT NULL,
            org_name VARCHAR(150) NULL,
            org_email VARCHAR(255) NULL,
            domain VARCHAR(255) NULL,
            date_begin DATETIME NULL,
            date_end DATETIME NULL,
            policy_p VARCHAR(20) NULL,
            policy_sp VARCHAR(20) NULL,
            policy_pct TINYINT NULL,
            messages_total INT UNSIGNED NOT NULL DEFAULT 0,
            messages_passed INT UNSIGNED NOT NULL DEFAULT 0,
            messages_failed INT UNSIGNED NOT NULL DEFAULT 0,
            source VARCHAR(20) NOT NULL DEFAULT 'upload',
            raw_xml MEDIUMTEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_dmarc_report (org_name, report_id),
            KEY idx_dmarc_date (date_begin)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS dmarc_records (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            report_id BIGINT UNSIGNED NOT NULL,
            source_ip VARCHAR(45) NULL,
            count INT UNSIGNED NOT NULL DEFAULT 0,
            disposition VARCHAR(20) NULL,
            dkim_result VARCHAR(20) NULL,
            spf_result VARCHAR(20) NULL,
            dkim_domain VARCHAR(255) NULL,
            spf_domain VARCHAR(255) NULL,
            header_from VARCHAR(255) NULL,
            KEY idx_dmarc_records_report (report_id),
            CONSTRAINT fk_dmarc_records_report FOREIGN KEY (report_id)
                REFERENCES dmarc_reports (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
};
