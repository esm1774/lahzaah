#!/usr/bin/env bash
#
# رفع تغييرات «لحظة» على الاستضافة عبر FTP.
#   ./deploy_update.sh            → رفع الملفات + ترحيل قاعدة البيانات
#   ./deploy_update.sh --no-migrate → رفع الملفات فقط
#
# يرفع الملفات المتغيّرة فقط (لا vendor ولا .env ولا ملفات المستخدمين المرفوعة).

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

# النسخة الاحتياطية خارج مجلد المشروع — حتى لا تدخل في حزمة النشر
BACKUP="${DEPLOY_BACKUP_DIR:-/tmp}/lahdha-backup-$(date +%Y%m%d-%H%M%S)"
RUN_MIGRATE=1
[ "${1:-}" = "--no-migrate" ] && RUN_MIGRATE=0

FILES=(
  # ── Root ──
  ".htaccess"
  # ── Config ──
  "config/upload.php"
  "config/guest.php"
  "config/database.php"
  "config/app.php"
  # ── Services ──
  "app/Services/UploadService.php"
  "app/Services/GuestUploadTracker.php"
  "app/Services/GuestTokenService.php"
  "app/Services/DisplayImage.php"
  "app/Services/Totp.php"
  "app/Services/Settings.php"
  "app/Services/AdminAudit.php"
  "app/Services/EventLifecycle.php"
  "app/Services/DmarcImap.php"
  "app/Services/WhatsApp.php"
  "app/Services/DmarcParser.php"
  # ── Models ──
  "app/Models/Media.php"
  "app/Models/Event.php"
  "app/Models/GuestIdentity.php"
  "app/Models/ZipRequest.php"
  "app/Models/User.php"
  "app/Models/Payment.php"
  "app/Models/GuestMessage.php"
  # ── Controllers ──
  "app/Controllers/EventController.php"
  "app/Controllers/MediaController.php"
  "app/Controllers/MediaReviewController.php"
  "app/Controllers/GuestUploadController.php"
  "app/Controllers/GuestUploadsController.php"
  "app/Controllers/PublicEventController.php"
  "app/Controllers/GuestAuthController.php"
  "app/Controllers/GuestMessageController.php"
  "app/Controllers/ZipController.php"
  "app/Controllers/CronController.php"
  "cron/process_event_lifecycle.php"
  "cron/fetch_dmarc_reports.php"
  "app/Controllers/AdminBillingController.php"
  "app/Controllers/AdminModerationController.php"
  "app/Controllers/AdminEventsController.php"
  "app/Controllers/AdminUsersController.php"
  "app/Controllers/AdminDashboardController.php"
  "app/Controllers/AdminAuthController.php"
  "app/Controllers/AdminDmarcController.php"
  "app/Controllers/CheckoutController.php"
  "app/Middleware/AdminMiddleware.php"
  # ── Core / routes ──
  "app/helpers.php"
  "app/Core/Session.php"
  "app/Controllers/LiveWallController.php"
  "routes/web.php"
  # ── Migrations ──
  "database/migrations/013_add_guest_token_to_media.php"
  "database/migrations/014_add_guest_fingerprint_to_media.php"
  "database/migrations/015_create_guest_identities_and_file_hash.php"
  "database/migrations/016_add_performance_indexes.php"
  "database/migrations/017_add_zip_download_fields.php"
  "cron/create_admin.php"
  "database/migrations/018_create_admin_tables.php"
  "database/migrations/019_event_pass_lifecycle.php"
  "database/migrations/020_bank_transfer_payments.php"
  "database/migrate.php"
  # ── Cron ──
  "cron/backup_database.php"
  "cron/generate_thumbnails.php"
  "cron/process_zip_requests.php"
  "cron/test_mail.php"
  # ── Views ──
  "resources/views/events/guest.php"
  "resources/views/events/checkout_status.php"
  "resources/views/events/checkout.php"
  "resources/views/events/form.php"
  "resources/views/events/show.php"
  "resources/views/events/media.php"
  "resources/views/events/my_uploads.php"
  "resources/views/gallery/index.php"
  "resources/views/layouts/main.php"
  "resources/views/layouts/wall.php"
  "resources/views/events/gate.php"
  "resources/views/events/zips.php"
  "public/assets/js/vendor/html2canvas.min.js"
  "public/assets/js/qr-card.js"
  "resources/views/events/qr_card.php"
  "app/Controllers/QrCardController.php"
  "resources/views/wall/index.php"
  "resources/views/errors/403.php"
  "resources/views/errors/503.php"
  "public/robots.txt"
  "public/favicon.svg"
  "public/sitemap.xml"
  "robots.txt"
  "favicon.svg"
  "sitemap.xml"
  "resources/views/about.php"
  "resources/views/privacy.php"
  "resources/views/refund.php"
  "resources/views/retention.php"
  "resources/views/errors/410.php"
  "resources/views/admin/audit.php"
  "resources/views/admin/dmarc/show.php"
  "resources/views/admin/dmarc/index.php"
  "resources/views/payments/invoice.php"
  "resources/views/admin/settings.php"
  "resources/views/admin/payments.php"
  "resources/views/admin/plans.php"
  "resources/views/admin/moderation.php"
  "resources/views/admin/events/show.php"
  "resources/views/admin/events/index.php"
  "resources/views/admin/users/show.php"
  "resources/views/admin/users/index.php"
  "resources/views/admin/dashboard.php"
  "resources/views/admin/password.php"
  "resources/views/admin/two_factor_setup.php"
  "resources/views/admin/two_factor.php"
  "resources/views/admin/login.php"
  "resources/views/layouts/admin.php"
  # ── Assets ──
  "public/assets/css/app.css"
  "public/assets/css/tailwind.css"
  "public/assets/css/fonts.css"
  "public/assets/css/icons.css"
  "public/assets/fonts/cairo-arabic.woff2"
  "public/assets/fonts/cairo-latin.woff2"
  "public/assets/fonts/fa-solid.woff2"
  "public/assets/fonts/fa-regular.woff2"
  "public/assets/js/wall.js"
  "public/assets/js/guestbook.js"
  "public/assets/js/cookie-consent.js"
  "public/assets/js/upload.js"
  "public/assets/js/guest-token.js"
)

echo "▸ فحص الملفات محليًا…"
missing=0
for f in "${FILES[@]}"; do
  if [ ! -f "$ROOT/$f" ]; then
    echo "  ✗ مفقود: $f"
    missing=$((missing + 1))
  fi
done
[ "$missing" -eq 0 ] || { echo "✗ ملفات مفقودة — أُوقف الرفع."; exit 1; }

echo "▸ نسخة احتياطية من الملفات الموجودة على الخادم…"
mkdir -p "$BACKUP"
backed=0
for f in "${FILES[@]}"; do
  if curl -s -f -o "$BACKUP/$f" --create-dirs "${BASE}${REMOTE}/${f}" --user "$AUTH" 2>/dev/null; then
    backed=$((backed + 1))
  fi
done
echo "  ✔ نُسخ $backed ملف إلى $BACKUP"

echo "▸ الرفع…"
ok=0
fail=0
for f in "${FILES[@]}"; do
  dir="$(dirname "$f")"
  # خادم FTP يقبل المسارات النسبية فقط لأوامر CWD/MKD
  curl -s -o /dev/null -Q "CWD lahdha" -Q "MKD ${dir}" "${BASE}/lahdha/" --user "$AUTH" || true

  code=$(curl -s -o /tmp/ftp_upload.log -w "%{http_code}" -T "$ROOT/$f" "${BASE}${REMOTE}/${f}" --user "$AUTH" || true)

  if [ "$code" = "226" ] || [ "$code" = "250" ]; then
    echo "  ✓ $f"
    ok=$((ok + 1))
  else
    echo "  ✗ $f (رمز $code) — $(head -2 /tmp/ftp_upload.log)"
    fail=$((fail + 1))
  fi
done

echo
echo "▸ تم الرفع: $ok | فشل: $fail"
[ "$fail" -eq 0 ] || { echo "✗ فشل الرفع — لم يُشغَّل الترحيل."; exit 1; }

if [ "$RUN_MIGRATE" -eq 1 ]; then
  echo
  echo "▸ تشغيل الترحيلات على قاعدة بيانات الاستضافة…"
  php "$ROOT/database/migrate.php" --remote
fi

echo
echo "✔ اكتمل النشر. النسخة الاحتياطية: $BACKUP"
