#!/usr/bin/env bash
# التحقق من ربط النطاق: DNS + Cloudflare + HTTPS + التحويلات
# الاستخدام:
#   bash tools/verify_domain.sh lahzaah.com [old-host] [origin-ip]
set -u

NEW_DOMAIN="${1:-lahzaah.com}"
OLD_DOMAIN="${2:-lahdha.ismserv.com}"
ORIGIN_IP="${3:-${ORIGIN_IP:-}}"

pass=0; fail=0; warn=0
ok()   { printf '  \033[32m✔\033[0m %s\n' "$1"; pass=$((pass+1)); }
bad()  { printf '  \033[31m✘\033[0m %s\n' "$1"; fail=$((fail+1)); }
meh()  { printf '  \033[33m!\033[0m %s\n' "$1"; warn=$((warn+1)); }
head_() { printf '\n\033[1m%s\033[0m\n' "$1"; }
# مهلة زمنية محمولة (macOS لا يملك timeout افتراضيًا)
tmo() { local n="$1"; shift; perl -e 'alarm shift; exec @ARGV' "$n" "$@"; }

command -v dig >/dev/null || { echo "dig غير متوفر"; exit 1; }

head_ "1) نيم سيرفرات $NEW_DOMAIN"
ns="$(dig +short NS "$NEW_DOMAIN" | tr '\n' ' ')"
echo "    $ns"
if grep -qi cloudflare <<<"$ns"; then
  ok "النطاق على Cloudflare"
else
  bad "النيم سيرفرات ليست Cloudflare — أكمل المرحلة ب في Spaceship"
fi

head_ "2) سجلات A العامة"
a="$(dig +short A "$NEW_DOMAIN" | tr '\n' ' ')"
echo "    $a"
if [ -z "$a" ]; then
  bad "لا يوجد سجل A — أضفه في Cloudflare (المرحلة 3)"
elif [ -n "$ORIGIN_IP" ] && grep -qx "$ORIGIN_IP" <<<"$(dig +short A "$NEW_DOMAIN")"; then
  meh "السجل A يشير مباشرة إلى الأصل (DNS only) — فعّل البروكسي البرتقالي إن أردت Cloudflare"
elif grep -qi cloudflare <<<"$ns"; then
  ok "الاستجابة عبر Cloudflare"
else
  bad "سجلات A لا تشير إلى الأصل ولا إلى Cloudflare — عدّل السجلات (المرحلة 3)"
fi

head_ "3) www"
www_cname="$(dig +short CNAME "www.$NEW_DOMAIN" | tr '\n' ' ')"
www_a="$(dig +short A "www.$NEW_DOMAIN" | tr '\n' ' ')"
echo "    CNAME: ${www_cname:-—}   A: ${www_a:-—}"
[ -n "$www_cname$www_a" ] && ok "www مضبوط" || bad "www غير مضبوط (أضف CNAME www → $NEW_DOMAIN)"

head_ "4) HTTP → HTTPS"
code="$(curl -s -o /dev/null -m 15 -w '%{http_code}' "http://$NEW_DOMAIN/")"
loc="$(curl -s -o /dev/null -m 15 -D - "http://$NEW_DOMAIN/" | awk 'tolower($1)=="location:"{print $2}' | tr -d '\r')"
echo "    $code → ${loc:-(بدون تحويل)}"
if [ "$code" = "301" ] || [ "$code" = "308" ]; then
  grep -q "^https://" <<<"$loc" && ok "تحويل إلى HTTPS" || bad "التحويل لا يشير إلى HTTPS"
elif [ "$code" = "200" ]; then
  meh "يعمل بدون HTTPS — شغّل Always Use HTTPS"
else
  bad "استجابة غير متوقعة ($code) — النطاق غير مضاف في DirectAdmin أو DNS لم ينتشر"
fi

head_ "5) HTTPS للصفحة الرئيسية"
out="$(curl -s -m 20 -o /dev/null -w '%{http_code} %{time_total}' "https://$NEW_DOMAIN/")"
echo "    $out"
[ "${out%% *}" = "200" ] && ok "الصفحة الرئيسية تعمل" || bad "الصفحة الرئيسية لا ترجع 200"

head_ "6) شهادة TLS"
cert_of() { # $1=host $2=port $3=sni
  echo | tmo 12 openssl s_client -connect "$1:$2" -servername "$3" 2>/dev/null \
    | openssl x509 -noout -subject -issuer -enddate 2>/dev/null
}
pub_cert="$(cert_of "$NEW_DOMAIN" 443 "$NEW_DOMAIN")"
if [ -n "$pub_cert" ]; then echo "$pub_cert" | sed 's/^/    /'; ok "شهادة عامة موجودة"; else bad "لا شهادة عامة للنطاق"; fi

head_ "7) شهادة الأصل (DirectAdmin ↔ Cloudflare)"
if [ -z "$ORIGIN_IP" ]; then
  meh "لم يُمرَّر عنوان الأصل — مرّر IP الخادم كوسيط ثالث أو عيّن ORIGIN_IP"
  org_cert=""
else
  org_cert="$(cert_of "$ORIGIN_IP" 443 "$NEW_DOMAIN")"
fi
if [ -z "$ORIGIN_IP" ]; then
  :
elif [ -z "$org_cert" ]; then
  bad "الأصل لا يستجيب لـ $NEW_DOMAIN على 443 — أضف النطاق في DirectAdmin وثبّت الشهادة"
else
  echo "$org_cert" | sed 's/^/    /'
  if grep -qiE 'cloudflare' <<<"$org_cert"; then
    ok "شهادة Cloudflare Origin مثبّتة على الأصل"
  elif grep -qi "let's encrypt" <<<"$org_cert"; then
    meh "شهادة Let's Encrypt على الأصل — تعمل مع Full (strict) لكن تحتاج تجديدًا كل 90 يومًا"
  else
    bad "شهادة الأصل ليست موثوقة من Cloudflare"
  fi
fi

head_ "8) تحويل النطاق القديم $OLD_DOMAIN"
loc="$(curl -s -o /dev/null -m 20 -D - "https://$OLD_DOMAIN/" | awk 'tolower($1)=="location:"{print $2}' | tr -d '\r')"
echo "    → ${loc:-(لا يوجد تحويل)}"
grep -q "$NEW_DOMAIN" <<<"$loc" && ok "القديم يحوّل إلى الجديد" || bad "أضف بلوك 301 في .htaccess (المرحلة 6.2)"

head_ "9) روابط SEO"
for f in sitemap.xml robots.txt; do
  body="$(curl -s -m 12 --connect-timeout 5 "https://$NEW_DOMAIN/$f" || true)"
  if grep -q "$NEW_DOMAIN" <<<"$body"; then
    ok "$f يشير إلى $NEW_DOMAIN"
  else
    bad "$f لا يشير إلى $NEW_DOMAIN (أو الصفحة غير متاحة)"
  fi
done

head_ "10) رؤوس Cloudflare"
h="$(curl -sI -m 20 "https://$NEW_DOMAIN/" | tr -d '\r')"
grep -qi '^server: cloudflare' <<<"$h" && ok "المرور عبر Cloudflare" || meh "لا يظهر server: cloudflare (قد يكون DNS only)"
grep -qi '^cf-cache-status' <<<"$h" && ok "الكاش يعمل" || meh "لا cf-cache-status (ليس خطأ بالضرورة)"

printf '\n\033[1mالنتيجة: %d ناجح، %d تحذير، %d فاشل\033[0m\n' "$pass" "$warn" "$fail"
[ "$fail" -eq 0 ] || exit 1
