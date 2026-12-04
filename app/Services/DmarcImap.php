<?php

declare(strict_types=1);

namespace Lahdha\Services;

/** جلب تقارير DMARC من صندوق البريد عبر IMAP. */
final class DmarcImap
{
    /**
     * @return array{ok: bool, stored: int, duplicate: int, errors: array<int, string>, skipped: int}
     */
    public static function fetch(int $limit = 20): array
    {
        $result = ['ok' => false, 'stored' => 0, 'duplicate' => 0, 'errors' => [], 'skipped' => 0];

        if (!function_exists('imap_open')) {
            $result['errors'][] = 'امتداد IMAP غير متاح على الخادم.';

            return $result;
        }

        $host = (string) config('app.dmarc.imap_host', '');
        $port = (int) config('app.dmarc.imap_port', 993);
        $user = (string) config('app.dmarc.imap_user', '');
        $pass = (string) config('app.dmarc.imap_pass', '');
        $mailbox = (string) config('app.dmarc.imap_mailbox', 'INBOX');

        if ($host === '' || $user === '' || $pass === '') {
            $result['errors'][] = 'بيانات IMAP غير مضبوطة (DMARC_IMAP_USER/PASS).';

            return $result;
        }

        $path = '{' . $host . ':' . $port . '/imap/ssl}' . $mailbox;
        $imap = @imap_open($path, $user, $pass, 0, 1);

        if ($imap === false) {
            $result['errors'][] = 'تعذّر الاتصال بالبريد: ' . (imap_last_error() ?: 'خطأ غير معروف');

            return $result;
        }

        try {
            // نبحث فقط عن رسائل تقارير DMARC لتجنّب مسح البريد الشخصي
            $ids = @imap_search($imap, 'UNSEEN SUBJECT "Report domain"', SE_UID);

            if ($ids === false || $ids === []) {
                $ids = @imap_search($imap, 'UNSEEN SUBJECT "DMARC"', SE_UID);
            }

            if ($ids === false || $ids === []) {
                $result['ok'] = true;

                return $result;
            }

            $ids = array_slice($ids, 0, max(1, $limit));

            foreach ($ids as $uid) {
                $msgNo = @imap_msgno($imap, $uid);

                if (!$msgNo) {
                    continue;
                }

                $structure = @imap_fetchstructure($imap, $msgNo);
                if ($structure === null) {
                    $result['skipped']++;
                    continue;
                }

                $attachments = [];
                self::collect($imap, $msgNo, $structure, '', $attachments);

                $handled = false;

                foreach ($attachments as $xml) {
                    $parsed = DmarcParser::parseAndStore($xml, 'imap');

                    if ($parsed['status'] === 'stored') {
                        $result['stored']++;
                        $handled = true;
                    } elseif ($parsed['status'] === 'duplicate') {
                        $result['duplicate']++;
                        $handled = true;
                    } elseif (isset($parsed['error'])) {
                        $result['errors'][] = $parsed['error'];
                    }
                }

                if ($handled) {
                    @imap_setflag_full($imap, (string) $msgNo, '\\Seen');
                } else {
                    $result['skipped']++;
                }
            }

            $result['ok'] = true;
        } finally {
            imap_close($imap);
        }

        return $result;
    }

    /** @param array<int, string> $out */
    private static function collect($imap, int $msgNo, object $part, string $prefix, array &$out): void
    {
        $parts = $part->parts ?? [];

        if ($parts === []) {
            if ($prefix === '') {
                return;
            }

            $payload = self::attachmentPayload($imap, $msgNo, $part, $prefix);
            if ($payload !== null) {
                $out[] = $payload;
            }

            return;
        }

        foreach ($parts as $index => $child) {
            $section = $prefix === '' ? (string) ($index + 1) : $prefix . '.' . ($index + 1);
            self::collect($imap, $msgNo, $child, $section, $out);
        }
    }

    private static function attachmentPayload($imap, int $msgNo, object $part, string $section): ?string
    {
        $subtype = strtolower((string) ($part->subtype ?? ''));
        $type = (int) ($part->type ?? -1);
        $name = self::filename($part);

        $looksReport = in_array($subtype, ['xml', 'zip', 'gzip', 'x-gzip'], true)
            || preg_match('/\.(xml|zip|gz)$/i', $name) === 1;

        if (!$looksReport) {
            return null;
        }

        $body = @imap_fetchbody($imap, $msgNo, $section, FT_PEEK);
        if (!is_string($body) || $body === '') {
            return null;
        }

        $encoding = (int) ($part->encoding ?? 0);
        $body = match ($encoding) {
            3 => base64_decode($body, true) ?: '',
            4 => quoted_printable_decode($body),
            default => $body,
        };

        if ($body === '') {
            return null;
        }

        // gzip
        if ($subtype === 'gzip' || $subtype === 'x-gzip' || str_ends_with($name, '.gz')) {
            $decoded = @gzdecode($body);
            if ($decoded !== false) {
                $body = $decoded;
            }
        }

        // zip
        if ($subtype === 'zip' || str_ends_with($name, '.zip')) {
            $tmp = tempnam(sys_get_temp_dir(), 'dmarc');
            file_put_contents($tmp, $body);

            $zip = new \ZipArchive();
            $inner = null;

            if ($zip->open($tmp) === true) {
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $entry = (string) $zip->getNameIndex($i);
                    if (preg_match('/\.xml$/i', $entry) === 1) {
                        $inner = (string) $zip->getFromIndex($i);
                        break;
                    }
                }
                $zip->close();
            }

            @unlink($tmp);
            $body = $inner ?? '';
        }

        return $body !== '' && str_contains($body, '<feedback') ? $body : null;
    }

    private static function filename(object $part): string
    {
        if (!empty($part->dparameters)) {
            foreach ($part->dparameters as $param) {
                if (in_array(strtolower((string) ($param->attribute ?? '')), ['filename', 'name'], true)) {
                    return (string) $param->value;
                }
            }
        }

        if (!empty($part->parameters)) {
            foreach ($part->parameters as $param) {
                if (in_array(strtolower((string) ($param->attribute ?? '')), ['filename', 'name'], true)) {
                    return (string) $param->value;
                }
            }
        }

        return '';
    }
}
