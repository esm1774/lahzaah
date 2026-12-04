# لحظة (Lahzaah)

منصة عربية لجمع وعرض صور الفعاليات: يرفع الضيوف صورهم عبر رمز QR أو رابط،
وتظهر في جدار مباشر ومعرض قابل للمراجعة، مع لوحة إدارة وباقات اشتراك.

## المتطلبات

- PHP 8.2 أو أحدث مع امتدادات `pdo_mysql` و`mbstring` و`gd` (أو `imagick`)
- MySQL 8 / MariaDB
- Composer
- خادم ويب (Apache + `.htaccess` أو LiteSpeed) — التطبيق مبني بلغة PHP بدون إطار عمل

## التشغيل محليًا

```bash
composer install
cp .env.example .env        # ثم عدّل بيانات قاعدة البيانات والبريد
# أنشئ قاعدة البيانات ثم نفّذ الترحيلات
php database/migrate.php
php -S 127.0.0.1:8000 -t public
```

افتح `http://127.0.0.1:8000`.

> ملاحظة: `document root` يجب أن يشير إلى `public/`. الملفات الحساسة
> (`.env`، `vendor/`، `storage/`) محجوبة عبر `.htaccess`.

## بنية المشروع

| المسار | الوصف |
|---|---|
| `app/` | النواة، المتحكمات، النماذج، الخدمات |
| `config/` | إعدادات التطبيق |
| `public/` | نقطة الدخول والأصول العامة (`index.php`، CSS، JS، الصور) |
| `resources/views/` | قوالب PHP |
| `routes/` | تعريف المسارات |
| `database/` | الترحيلات وسكربتات الصيانة |
| `cron/` | مهام مجدولة (تنظيف، نسخ احتياطي، دورة حياة الفعاليات) |
| `docs/` | أدلة الاستخدام والتشغيل |
| `storage/` | ملفات التشغيل (لا تُرفع لمستودع Git) |
| `tests/` | اختبارات الأحمال |

## النشر

راجع [`DEPLOY.md`](DEPLOY.md) لخطوات النشر على الاستضافة، و[`PROJECT_MAP.md`](PROJECT_MAP.md)
لخريطة معمارية مفصّلة.

سكربتات النشر تقرأ بيانات FTP من متغيّرات البيئة أو من `.vscode/ftp.json`:

```bash
cp .vscode/ftp.example.json .vscode/ftp.json   # ثم املأ القيم
./deploy_update.sh
```

## ملاحظات أمنية

- لا تُرفع `.env` ولا `storage/` ولا `vendor/` ولا `.vscode/ftp.json` إلى المستودع.
- بدّل قيم `CRON_KEY` و`DIAG_TOKEN` وكلمات المرور قبل النشر.
- `config/app.php` يقرأ كل الإعدادات من `.env` — لا تضع أسرارًا داخل الكود.
