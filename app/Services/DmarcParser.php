<?php

declare(strict_types=1);

namespace Lahdha\Services;

use Lahdha\Core\Database;
use SimpleXMLElement;

/** تحليل تقارير DMARC المجمّعة (XML) وتخزينها — يدعم البادئات ومساحات الأسماء. */
final class DmarcParser
{
    /** @return array{status: string, id?: int, total?: int, passed?: int, failed?: int, error?: string} */
    public static function parseAndStore(string $xml, string $source = 'upload'): array
    {
        $xml = trim($xml);

        if ($xml === '' || !str_contains($xml, '<feedback')) {
            return ['status' => 'error', 'error' => 'الملف ليس تقرير DMARC صالحًا.'];
        }

        $previous = libxml_use_internal_errors(true);
        $doc = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if ($doc === false) {
            return ['status' => 'error', 'error' => 'تعذّر قراءة XML.'];
        }

        $reportId = self::text($doc, '*[local-name()="report_metadata"]/*[local-name()="report_id"]');
        $orgName = self::text($doc, '*[local-name()="report_metadata"]/*[local-name()="org_name"]');

        if ($reportId === '') {
            return ['status' => 'error', 'error' => 'التقرير بلا معرّف.'];
        }

        $pdo = Database::connection();
        $exists = $pdo->prepare('SELECT id FROM dmarc_reports WHERE report_id = :rid AND org_name = :org LIMIT 1');
        $exists->execute(['rid' => $reportId, 'org' => $orgName]);

        if ($exists->fetchColumn() !== false) {
            return ['status' => 'duplicate'];
        }

        $begin = (int) self::text($doc, '*[local-name()="report_metadata"]/*[local-name()="date_range"]/*[local-name()="begin"]');
        $end = (int) self::text($doc, '*[local-name()="report_metadata"]/*[local-name()="date_range"]/*[local-name()="end"]');

        $records = [];
        $total = 0;
        $passed = 0;

        foreach ($doc->xpath('*[local-name()="record"]') ?: [] as $record) {
            $count = (int) self::text($record, '*[local-name()="row"]/*[local-name()="count"]');
            $disposition = self::text($record, '*[local-name()="row"]/*[local-name()="policy_evaluated"]/*[local-name()="disposition"]');
            $dkim = self::text($record, '*[local-name()="row"]/*[local-name()="policy_evaluated"]/*[local-name()="dkim"]');
            $spf = self::text($record, '*[local-name()="row"]/*[local-name()="policy_evaluated"]/*[local-name()="spf"]');

            $records[] = [
                'source_ip'   => substr(self::text($record, '*[local-name()="row"]/*[local-name()="source_ip"]'), 0, 45),
                'count'       => $count,
                'disposition' => $disposition !== '' ? $disposition : 'none',
                'dkim_result' => $dkim,
                'spf_result'  => $spf,
                'dkim_domain' => substr(self::text($record, '*[local-name()="auth_results"]/*[local-name()="dkim"]/*[local-name()="domain"]'), 0, 255),
                'spf_domain'  => substr(self::text($record, '*[local-name()="auth_results"]/*[local-name()="spf"]/*[local-name()="domain"]'), 0, 255),
                'header_from' => substr(self::text($record, '*[local-name()="identifiers"]/*[local-name()="header_from"]'), 0, 255),
            ];

            $total += $count;
            $passed += ($disposition === 'none' || $disposition === '') ? $count : 0;
        }

        $pdo->beginTransaction();

        try {
            $insert = $pdo->prepare(
                'INSERT INTO dmarc_reports
                    (report_id, org_name, org_email, domain, date_begin, date_end,
                     policy_p, policy_sp, policy_pct, messages_total, messages_passed, messages_failed,
                     source, raw_xml, created_at)
                 VALUES
                    (:rid, :org, :email, :domain, :begin, :end, :p, :sp, :pct, :total, :passed, :failed,
                     :source, :raw, NOW())'
            );
            $insert->execute([
                'rid'    => $reportId,
                'org'    => $orgName,
                'email'  => substr(self::text($doc, '*[local-name()="report_metadata"]/*[local-name()="email"]'), 0, 255),
                'domain' => substr(self::text($doc, '*[local-name()="policy_published"]/*[local-name()="domain"]'), 0, 255),
                'begin'  => $begin > 0 ? date('Y-m-d H:i:s', $begin) : null,
                'end'    => $end > 0 ? date('Y-m-d H:i:s', $end) : null,
                'p'      => self::text($doc, '*[local-name()="policy_published"]/*[local-name()="p"]'),
                'sp'     => self::text($doc, '*[local-name()="policy_published"]/*[local-name()="sp"]'),
                'pct'    => (int) self::text($doc, '*[local-name()="policy_published"]/*[local-name()="pct"]'),
                'total'  => $total,
                'passed' => $passed,
                'failed' => max(0, $total - $passed),
                'source' => $source,
                'raw'    => $xml,
            ]);

            $reportDbId = (int) $pdo->lastInsertId();

            $recordStmt = $pdo->prepare(
                'INSERT INTO dmarc_records
                    (report_id, source_ip, count, disposition, dkim_result, spf_result,
                     dkim_domain, spf_domain, header_from)
                 VALUES
                    (:report, :ip, :count, :disposition, :dkim, :spf, :dkim_domain, :spf_domain, :header_from)'
            );

            foreach ($records as $record) {
                $recordStmt->execute([
                    'report'      => $reportDbId,
                    'ip'          => $record['source_ip'],
                    'count'       => $record['count'],
                    'disposition' => $record['disposition'],
                    'dkim'        => $record['dkim_result'],
                    'spf'         => $record['spf_result'],
                    'dkim_domain' => $record['dkim_domain'],
                    'spf_domain'  => $record['spf_domain'],
                    'header_from' => $record['header_from'],
                ]);
            }

            $pdo->commit();

            return [
                'status' => 'stored',
                'id'     => $reportDbId,
                'total'  => $total,
                'passed' => $passed,
                'failed' => max(0, $total - $passed),
            ];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('dmarc parse: ' . $e->getMessage());

            return ['status' => 'error', 'error' => 'تعذّر حفظ التقرير.'];
        }
    }

    private static function text(SimpleXMLElement $context, string $path): string
    {
        $nodes = $context->xpath($path);

        return $nodes === false || $nodes === [] ? '' : trim((string) $nodes[0]);
    }
}
