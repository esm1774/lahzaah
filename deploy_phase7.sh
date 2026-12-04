#!/usr/bin/env bash
#
# رفع تغييرات المرحلة السابعة على الاستضافة عبر FTP.
#   ./deploy_phase7.sh
#
# يرفع الملفات المتغيّرة فقط (لا vendor ولا .env ولا ملفات المستخدمين).

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

# ── بيانات FTP ────────────────────────────────────────────────────
# تُقرأ من متغيّرات البيئة، أو من .vscode/ftp.json إن وُجد.
# لا تُخزَّن كلمة المرور داخل السكربت.
FTP_HOST="${FTP_HOST:-}"
FTP_USER="${FTP_USER:-}"
FTP_PASS="${FTP_PASS:-}"

if [ -z "$FTP_HOST" ] && [ -f "$ROOT/.vscode/ftp.json" ]; then
  FTP_HOST=$(php -r '$j=json_decode(file_get_contents($argv[1]),true); echo (string)($j["host"]??"");' "$ROOT/.vscode/ftp.json")
  FTP_USER=$(php -r '$j=json_decode(file_get_contents($argv[1]),true); echo (string)($j["username"]??"");' "$ROOT/.vscode/ftp.json")
  FTP_PASS=$(php -r '$j=json_decode(file_get_contents($argv[1]),true); echo (string)($j["password"]??"");' "$ROOT/.vscode/ftp.json")
fi

if [ -z "$FTP_HOST" ] || [ -z "$FTP_USER" ] || [ -z "$FTP_PASS" ]; then
  echo "✗ بيانات FTP ناقصة. عيّن FTP_HOST وFTP_USER وFTP_PASS أو أنشئ .vscode/ftp.json."
  exit 1
fi

BASE="ftp://${FTP_HOST}"
AUTH="${FTP_USER}:${FTP_PASS}"

FILES=(
  "app/Controllers/GuestMessageReviewController.php"
  "app/Controllers/MediaReviewController.php"
  "app/Controllers/EventController.php"
  "app/Controllers/GalleryController.php"
  "app/Models/ActivityLog.php"
  "app/Models/GuestMessage.php"
  "app/Models/Media.php"
  "resources/views/events/messages.php"
  "resources/views/events/show.php"
  "resources/views/events/media.php"
  "resources/views/gallery/index.php"
  "routes/web.php"
  "cron/purge_deleted_media.php"
  "lahdha_plan.md"
)

ok=0
fail=0

for f in "${FILES[@]}"; do
  src="$ROOT/$f"

  if [ ! -f "$src" ]; then
    echo "  ✗ مفقود محليًا: $f"
    fail=$((fail + 1))
    continue
  fi

  dir="$(dirname "$f")"
  curl -s -o /dev/null -Q "CWD lahdha" -Q "MKD ${dir}" "${BASE}/lahdha/" --user "${AUTH}" || true

  code=$(curl -s -o /tmp/ftp_upload.log -w "%{http_code}" -T "$src" "${BASE}/lahdha/${f}" --user "${AUTH}" || true)

  if [ "$code" = "226" ] || [ "$code" = "250" ]; then
    echo "  ✓ $f"
    ok=$((ok + 1))
  else
    echo "  ✗ $f (رمز $code) — $(head -2 /tmp/ftp_upload.log)"
    fail=$((fail + 1))
  fi
done

echo
echo "✔ تم الرفع: $ok | فشل: $fail"
exit $((fail > 0 ? 1 : 0))
