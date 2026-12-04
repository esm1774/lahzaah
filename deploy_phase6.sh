#!/usr/bin/env bash
#
# رفع تغييرات المرحلة السادسة على الاستضافة عبر FTP.
#   ./deploy_phase6.sh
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

REMOTE="${FTP_REMOTE:-/lahdha}"
BASE="ftp://${FTP_HOST}"
AUTH="${FTP_USER}:${FTP_PASS}"

FILES=(
  # ── Controllers ──
  "app/Controllers/GalleryController.php"
  "app/Controllers/LiveWallController.php"
  "app/Controllers/EventController.php"
  # ── Models ──
  "app/Models/Media.php"
  "app/Models/GuestMessage.php"
  "app/Models/Event.php"
  # ── Services ──
  "app/Services/LiveWallAccessService.php"
  # ── Core / config / routes ──
  "app/helpers.php"
  "config/app.php"
  "routes/web.php"
  # ── Migrations ──
  "database/migrations/012_add_hide_guest_names_to_events.php"
  # ── Views ──
  "resources/views/gallery/index.php"
  "resources/views/wall/index.php"
  "resources/views/wall/locked.php"
  "resources/views/layouts/wall.php"
  "resources/views/errors/429.php"
  "resources/views/events/show.php"
  "resources/views/events/form.php"
  # ── Assets ──
  "public/assets/js/gallery.js"
  "public/assets/js/wall.js"
  "public/assets/css/app.css"
  # ── Docs ──
  "lahdha_plan.md"
)

mkdir_ftp() {
  # خادم FTP يقبل المسارات النسبية فقط لأوامر CWD/MKD
  local dir="${1#/lahdha/}"
  curl -s -o /dev/null -Q "CWD lahdha" -Q "MKD ${dir}" "${BASE}/lahdha/" --user "$AUTH" || true
}

echo "▸ إنشاء المجلدات الناقصة…"
for dir in resources/views/gallery resources/views/wall; do
  mkdir_ftp "$dir"
done

ok=0
fail=0

for f in "${FILES[@]}"; do
  src="$ROOT/$f"

  if [ ! -f "$src" ]; then
    echo "  ✗ مفقود محليًا: $f"
    fail=$((fail + 1))
    continue
  fi

  # تأكد أن مجلد الوجهة موجود
  dir="$(dirname "$f")"
  curl -s -o /dev/null -Q "CWD lahdha" -Q "MKD ${dir}" "${BASE}/lahdha/" --user "$AUTH" || true

  code=$(curl -s -o /tmp/ftp_upload.log -w "%{http_code}" -T "$src" "${BASE}${REMOTE}/${f}" --user "$AUTH" || true)

  if [ "$code" = "226" ] || [ "$code" = "250" ]; then
    echo "  ✓ $f"
    ok=$((ok + 1))
  else
    echo "  ✗ $f (رمز $code) — $(cat /tmp/ftp_upload.log | head -2)"
    fail=$((fail + 1))
  fi
done

echo
echo "✔ تم الرفع: $ok | فشل: $fail"
exit $((fail > 0 ? 1 : 0))
