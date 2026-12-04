<?php

declare(strict_types=1);

/**
 * فحص سجلات بريد النطاق من الخادم — CLI فقط.
 *
 * الاستخدام:
 *   php cron/check_mail_dns.php [domain]
 *
 * يطبع MX وSPF وDMARC وDKIM مع حكم على كل سجل، ولا يكشف أي كلمة مرور.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'هذا السكربت يعمل من الطرفية فقط.';
    exit;
}

$domain = strtolower(trim((string) ($_SERVER['argv'][1] ?? 'lahzaah.com')));
$domain = preg_replace('/^https?:\/\//', '', $domain) ?? $domain;
$domain = rtrim(explode('/', $domain)[0], '.');

$okCount = 0;
$badCount = 0;

function line(string $label, string $value, string $verdict = ''): void
{
    printf("  %-14s %s%s\n", $label, $value, $verdict !== '' ? "  {$verdict}" : '');
}

function ok(string $m): void { global $okCount; $okCount++; echo "  \033[32m✔\033[0m {$m}\n"; }
function bad(string $m): void { global $badCount; $badCount++; echo "  \033[31m✘\033[0m {$m}\n"; }
function warn(string $m): void { echo "  \033[33m!\033[0m {$m}\n"; }

function txt(string $name): array
{
    $out = [];
    foreach ((array) @dns_get_record($name, DNS_TXT) as $rec) {
        $v = $rec['txt'] ?? '';
        if (isset($rec['entries']) && is_array($rec['entries'])) {
            $v = implode('', $rec['entries']);
        }
        $v = trim((string) $v, '"');
        if ($v !== '') {
            $out[] = $v;
        }
    }

    if ($out === []) {
        $out = txt_doh($name);
    }

    return $out;
}

/**
 * احتياط: استعلام TXT عبر DNS-over-HTTPS.
 * يلزم لأن بعض خوادم الأسماء المحلية تُخفق في أسماء طويلة أو ترفض استعلامات
 * سجلات TXT الخاصة بمفاتيح DKIM.
 *
 * @return list<string>
 */
function txt_doh(string $name): array
{
    $out = [];

    if (!function_exists('curl_init')) {
        return $out;
    }

    $url = 'https://cloudflare-dns.com/dns-query?name=' . rawurlencode($name) . '&type=TXT';
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_HTTPHEADER     => ['accept: application/dns-json'],
    ]);
    $body = curl_exec($ch);
    curl_close($ch);

    $json = is_string($body) ? json_decode($body, true) : null;
    foreach ((array) ($json['Answer'] ?? []) as $answer) {
        if ((int) ($answer['type'] ?? 0) !== 16) {
            continue;
        }
        $value = trim((string) ($answer['data'] ?? ''), '"');
        $value = str_replace('" "', '', $value);

        if ($value !== '') {
            $out[] = $value;
        }
    }

    return $out;
}

echo "\n=== فحص بريد {$domain} ===\n\n";

// ── MX ──────────────────────────────────────────────────────────────
echo "MX:\n";
$mx = (array) @dns_get_record($domain, DNS_MX);
usort($mx, static fn ($a, $b) => ((int) ($a['pri'] ?? 0)) <=> ((int) ($b['pri'] ?? 0)));
$mxHosts = [];
foreach ($mx as $rec) {
    $host = rtrim((string) ($rec['target'] ?? ''), '.');
    $mxHosts[] = $host;
    line((string) ($rec['pri'] ?? '?'), $host);
}
if ($mxHosts === []) {
    bad('لا يوجد سجل MX — لن يصل أي بريد');
} elseif (count(array_unique(array_map(static fn ($h) => preg_replace('/^mx\d+\./', '', $h), $mxHosts))) > 1) {
    bad('أكثر من مزوّد بريد في نفس النطاق — احذف سجلات المزوّد غير المستخدم');
} else {
    ok('مزوّد واحد: ' . implode(', ', $mxHosts));
}

// ── SPF ─────────────────────────────────────────────────────────────
echo "\nSPF:\n";
$spf = array_values(array_filter(txt($domain), static fn ($t) => stripos($t, 'v=spf1') === 0));
if (count($spf) === 0) {
    bad('لا يوجد سجل SPF');
} elseif (count($spf) > 1) {
    bad('يوجد ' . count($spf) . ' سجلات SPF — يجب أن يكون واحدًا فقط (permerror)');
    foreach ($spf as $s) {
        line('', $s);
    }
} else {
    ok('سجل SPF واحد');
    line('', $spf[0]);
    if (stripos($spf[0], 'spf.titan.email') !== false) {
        ok('يشمل مزوّد Titan');
    } else {
        warn('لا يشمل include:spf.titan.email');
    }
}

// ── DMARC ───────────────────────────────────────────────────────────
echo "\nDMARC:\n";
$dmarc = array_values(array_filter(txt('_dmarc.' . $domain), static fn ($t) => stripos($t, 'v=dmarc1') === 0));
if ($dmarc === []) {
    bad('لا يوجد سجل DMARC');
} else {
    ok('سجل DMARC موجود');
    line('', $dmarc[0]);
}

// ── DKIM ────────────────────────────────────────────────────────────
echo "\nDKIM:\n";
$selectors = ['titan1', 'titan2', 'titan', 'default', 'hostingermail-a', 'hostingermail-b', 's1', 'dkim'];
$found = false;
foreach ($selectors as $sel) {
    $name = $sel . '._domainkey.' . $domain;
    foreach (txt($name) as $t) {
        $found = true;
        if (stripos($t, 'v=dkim1') !== 0 && stripos($t, 'v=DMARC1') === 0) {
            bad("{$sel}: يحتوي قيمة DMARC بدل مفتاح DKIM — احذف هذا السجل");
            continue;
        }
        if (stripos($t, 'v=dkim1') !== 0) {
            bad("{$sel}: لا يبدأ بـ v=DKIM1");
            continue;
        }
        if (preg_match('/p=([A-Za-z0-9+\/=]+)/', $t, $m) !== 1) {
            bad("{$sel}: لا يحتوي مفتاح p=");
            continue;
        }
        $key = $m[1];
        $raw = base64_decode($key, true);
        if ($raw === false) {
            bad("{$sel}: المفتاح ليس Base64 صالحًا (نُسخ ناقصًا؟)");
            continue;
        }
        $len = strlen($key);
        line($sel, "طول المفتاح {$len} حرفًا");
        if ($len < 300) {
            bad("{$sel}: المفتاح قصير جدًا — غالبًا منسوخ ناقصًا");
            continue;
        }
        if (strpos($key, 'IDAQAB') === false) {
            warn("{$sel}: لا يحتوي IDAQAB (قد يكون مفتاحًا غير RSA)");
        }
        ok("{$sel}: مفتاح DKIM صالح الشكل");
    }
}
if (!$found) {
    bad('لا يوجد أي سجل DKIM — أضفه من لوحة Titan');
}

printf("\n=== النتيجة: %d سليم، %d خطأ ===\n\n", $okCount, $badCount);
exit($badCount === 0 ? 0 : 1);
