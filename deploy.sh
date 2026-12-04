#!/usr/bin/env bash
#
# تجهيز حزمة رفع جاهزة للاستضافة.
#
#   ./deploy.sh            → يبني lahdha-deploy.zip في مجلد الجذر
#
# الحزمة تحتوي vendor/ (مهم!) ولا تحتوي .env ولا ملفات المستخدمين المرفوعة.

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ZIP="$ROOT/lahdha-deploy.zip"

cd "$ROOT"

echo "▸ فحص PHP…"
php -r 'if (PHP_VERSION_ID < 80200) { fwrite(STDERR, "يلزم PHP 8.2 فأحدث (الحالي " . PHP_VERSION . ")\n"); exit(1); }'

echo "▸ تثبيت الاعتماديات (مع vendor/)…"
if command -v composer >/dev/null 2>&1; then
    composer install --no-dev --optimize-autoloader --no-interaction
else
    echo "  ⚠ composer غير متوفر — سيُرفع vendor/ الموجود كما هو."
fi

echo "▸ التأكد من وجود vendor/autoload.php…"
[ -f vendor/autoload.php ] || { echo "✗ vendor/autoload.php مفقود — بنية الحزمة ستُنتج خطأ 500 على الخادم."; exit 1; }

echo "▸ بناء الحزمة…"
rm -f "$ZIP"

# نضمن وجود مجلدات التخزين الفارغة محليًا (بمحتوى .gitkeep) قبل الضغط
for dir in logs media covers zips audio tmp; do
    mkdir -p "storage/$dir"
    [ -f "storage/$dir/.gitkeep" ] || : > "storage/$dir/.gitkeep"
done

zip -rq "$ZIP" . \
    -x '.env' \
    -x '.git/*' \
    -x '.gitignore' \
    -x '.DS_Store' \
    -x 'lahdha-deploy.zip' \
    -x '.deploy-backup-*' \
    -x 'storage/media/*' \
    -x 'storage/covers/*' \
    -x 'storage/zips/*' \
    -x 'storage/audio/*' \
    -x 'storage/logs/*' \
    -x 'storage/tmp/*' \
    -x 'node_modules/*' \
    -x '*.md' \
    -x 'test.test' \
    -x 'vendor/endroid/qr-code/assets/noto_sans.otf' \
    -x 'vendor/endroid/qr-code/assets/open_sans.ttf'

# إضافة مجلدات storage الفارغة صراحةً (استثناها الاستعلام أعلاه)
zip -rq "$ZIP" \
    'storage/logs/.gitkeep' \
    'storage/media/.gitkeep' \
    'storage/covers/.gitkeep' \
    'storage/zips/.gitkeep' \
    'storage/audio/.gitkeep' \
    'storage/tmp/.gitkeep' 2>/dev/null || true

echo "✔ الحزمة جاهزة: $ZIP"
echo
echo "الخطوات التالية على الخادم:"
echo "  1) ارفع lahdha-deploy.zip إلى public_html وفكّه."
echo "  2) انسخ .env.example إلى .env واضبط APP_URL وDB_* وMAIL_*."
echo "  3) تأكد من وجود مجلد storage/ بصلاحية 755 ومجلد storage/logs بصلاحية 775."
echo "  4) فعّل رابط rewrite (RewriteEngine) وتأكد أن جذر الموقع هو جذر المشروع."
echo "  5) افتح https://example.com/diagnose.php?key=<DIAG_TOKEN> للتأكد من البيئة."
echo "  6) احذف diagnose.php من الخادم بعد التأكد."
