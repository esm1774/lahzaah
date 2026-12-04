# ربط lahzaah.com — Cloudflare + استضافة Hostinger (لحظة)

دليل تنفيذي مُخصّص لهذا المشروع. اتبع المراحل بالترتيب، ولا تنفّذ المرحلة 5.2
(تحويل النطاق القديم) قبل أن تعمل `https://lahzaah.com` فعليًا.

> **تصحيح مهم (28 أكتوبر):** الاستضافة الحالية **Hostinger (hPanel)** وليست
> DirectAdmin ولا HostGator. كان `DEPLOY.md` يذكر DirectAdmin بالخطأ. هذا الدليل
> مبني على فحص فعلي للخادم: رؤوس الاستجابة تحتوي `platform: hostinger` و
> `panel: hpanel`، وعنوان `<SERVER_IP>` مملوك لـ Hostinger، والمنفذ 2222
> (لوحة DirectAdmin) مغلق.

---

## 0) الوضع الحالي — مُتحقَّق منه فعليًا

| البند | القيمة |
|---|---|
| الاستضافة | **Hostinger — hPanel** (LiteSpeed، PHP 8.2.35) |
| عنوان الخادم (الأصل) | `<SERVER_IP>` |
| مستخدم الاستضافة | `<HOSTING_USER>` |
| مسار التطبيق الحالي | `/home/<HOSTING_USER>/domains/ismserv.com/public_html/lahdha` |
| `ismserv.com` | على Cloudflare (`clayton`/`brit.ns.cloudflare.com`) |
| `lahzaah.com` | على Cloudflare (`mina`/`viddy.ns.cloudflare.com`) — **DNS مكتمل** |
| شهادة كلاودفلير لـ lahzaah.com | ✅ صادرة (Let's Encrypt، حتى 25 يناير 2027) |
| استجابة الأصل لـ `Host: lahzaah.com` | **403 Forbidden** ← النطاق غير مُضاف في hPanel |
| HTTPS عبر كلاودفلير | **525** ← لا شهادة للنطاق على الأصل |
| الموقع القديم | `https://lahdha.ismserv.com` يعمل (`200`) |

**الخلاصة:** الجانب السحابي (DNS) انتهى. المتبقي كله على hPanel: إضافة النطاق،
نقل الملفات، وشهادة SSL.

**القرار المعتمد:** `lahzaah.com` هو النطاق الأساسي والتطبيق على جذره،
و`lahdha.ismserv.com` يتحوّل 301 إليه (تبقى رموز QR القديمة تعمل).

---

## 1) هل أربط النطاق بـ HostGator؟

**لا.** `HostGator` شركة استضافة مختلفة عن `Hostinger` (تشابه الأسماء فقط).

- استضافتك الحالية — التي تحتوي ملفات الموقع وقاعدة البيانات — هي **Hostinger**.
- لو وجّهت `lahzaah.com` إلى HostGator فسيظهر موقع فارغ أو صفحة افتراضية، ولن
  يظهر موقع «لحظة» إطلاقًا.
- لفعل ذلك بشكل صحيح ستحتاج **ترحيلًا كاملًا**: ملفات + قاعدة بيانات MySQL +
  مهام cron + شهادة SSL، ثم توجيه DNS إلى IP هوستجر.

لذلك: اربط النطاق بـ **Hostinger** (نفس الحساب الحالي). لا حاجة لأي تغيير في
كلاودفلير بعد الآن.

> لو كانت لديك خطة HostGator تريد استخدامها فعلًا، أخبرني وأجهّز خطة ترحيل
> منفصلة (تصدير/استيراد قاعدة البيانات + رفع الملفات + إعادة ضبط `.env`).

---

## 2) المرحلة أ — إضافة النطاق في hPanel

1. ادخل <https://hpanel.hostinger.com> بحسابك.
2. **Websites** (أو **Domains**) → **Add website / Add domain**.
3. اكتب `lahzaah.com` → Continue.
4. عند السؤال عن نوع الموقع اختر **Empty website / Existing files** — لا تثبيت
   WordPress ولا أي قالب، التطبيق PHP جاهز.
5. سيُنشأ جذر جديد:
   ```
   /home/<HOSTING_USER>/domains/lahzaah.com/public_html
   ```
6. احذف `default.php` أو `index.html` الافتراضي إن وُجد، وإلا سيحجب التطبيق.

> ⚠️ لا تستخدم خيار «Parked domain / Alias» — سيخدم `lahzaah.com` من جذر
> `ismserv.com` فيصبح التطبيق على `lahzaah.com/lahdha` وتفشل كل أصول CSS/JS
> (404). يجب أن يكون النطاق موقعًا مستقلًا بجذر خاص.

**التحقق:** بعد الإضافة سيتحول `http://lahzaah.com` من `403` إلى `200` (صفحة
Hostinger الافتراضية) — هذا تقدم طبيعي وليس خطأ.

---

## 3) المرحلة ب — نقل ملفات التطبيق

التطبيق موضوع **على جذر النطاق** (`index.php` و`.htaccess` و`public/` في الأعلى)،
لذا يجب نسخ محتوى `lahdha/` إلى جذر `public_html` الجديد مباشرة.

### الطريقة 1 — File Manager (بدون أوامر)

hPanel → **Files → File Manager**:

1. ادخل `/domains/ismserv.com/public_html/lahdha`.
2. حدّد كل الملفات (Ctrl+A) → **Copy**.
3. انتقل إلى `/domains/lahzaah.com/public_html` → **Paste**.
4. انتظر انتهاء النسخ (مجلد `storage/` قد يكون كبيرًا).

### الطريقة 2 — FTP (أسرع وأدق)

من hPanel: **Files → FTP Accounts** لمعرفة المضيف والمستخدم وكلمة المرور.

```bash
brew install lftp

lftp -u '<HOSTING_USER>,PASSWORD' <SERVER_IP> -e "
  mirror -R --parallel=4 --verbose \
    /domains/ismserv.com/public_html/lahdha \
    /domains/lahzaah.com/public_html ;
  bye"
```

تحقّق:

```bash
curl -s -o /dev/null -w '%{http_code}\n' -H 'Host: lahzaah.com' http://<SERVER_IP>/
# 200 أو 301 = الملفات في مكانها. 403 = الجذر ما زال فارغًا/افتراضيًا.
```

### الصلاحيات

من File Manager: المجلدات `755`، الملفات `644`، والمجلدات القابلة للكتابة
(`storage/logs`، `storage/media`، `storage/covers`، `storage/zips`،
`storage/audio`، `storage/receipts`) → **775**.

---

## 4) المرحلة ج — شهادة SSL على Hostinger

الخطط المشتركة في Hostinger **لا تقبل رفع شهادة مخصّصة** (مثل Cloudflare
Origin Certificate)، لذا استخدم شهادة Hostinger المجانية (Let's Encrypt):

1. hPanel → **Websites → lahzaah.com → Security → SSL**.
2. اضغط **Install SSL** واختر `lahzaah.com` و`www.lahzaah.com`.
3. إن فشل الإصدار (شائع حين يكون البروكسي مفعّلًا)، فالحل:
   - Cloudflare → DNS → اجعل سجل `A` و`CNAME www` **DNS only** (سحابة رمادية).
   - أعد المحاولة في hPanel.
   - بعد نجاح الإصدار أعد تفعيل البروكسي (برتقالي).
4. فعّل **Force HTTPS** من نفس الصفحة إن توفّر.

### ضبط كلاودفلير

- **SSL/TLS → Overview:** **Full (strict)** إن نجحت الشهادة، وإلا **Full** مؤقتًا.
- **Edge Certificates:** Always Use HTTPS ✅، Automatic HTTPS Rewrites ✅،
  Minimum TLS 1.2.
- تجنّب **Flexible** تمامًا — يسبب حلقات تحويل ويخفي مشاكل HTTPS.

### تحقق

```bash
echo | openssl s_client -connect <SERVER_IP>:443 -servername lahzaah.com 2>/dev/null \
  | openssl x509 -noout -subject -issuer -enddate
curl -sI https://lahzaah.com/ | head -3
```

---

## 5) المرحلة د — إعدادات التطبيق

### 5.1 `.env` في جذر النطاق الجديد

```ini
APP_ENV=production
APP_URL=https://lahzaah.com
APP_DEBUG=false
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=<HOSTING_USER>_lahdah
DB_USER=<HOSTING_USER>_lahdah
DB_PASS=<كما هي>
```

قاعدة البيانات نفسها تُخدم من النطاقين — لا تُغيَّر.

### 5.2 `.htaccess` — تحويل النطاق القديم (آخر خطوة)

أضف في **أعلى** `.htaccess` بعد أن يعمل `https://lahzaah.com`:

```apache
    # ── lahzaah.com أصبح النطاق الأساسي ──────────────────────────
    RewriteCond %{HTTP_HOST} ^(www\.)?lahdha\.ismserv\.com$ [NC]
    RewriteRule ^(.*)$ https://lahzaah.com/$1 [R=301,L]
```

واحذف البلوك القديم (يصبح حلقة تحويل):

```apache
    RewriteCond %{HTTP_HOST} ^lahdha\.ismserv\.com$ [NC]
    RewriteRule ^lahdha/(.*)$ /$1 [R=301,L]
```

وحدّث تحويل `ismserv.com` ليذهب إلى النطاق الجديد:

```apache
    RewriteCond %{HTTP_HOST} ^(www\.)?ismserv\.com$ [NC]
    RewriteRule ^(.*)$ https://lahzaah.com/$1 [R=301,L]
```

> اترك على الخادم القديم **بلوك التحويل فقط**؛ رموز QR المطبوعة تظل تعمل.

### 5.3 sitemap و robots

محدّثة في المستودع إلى `https://lahzaah.com` (في `sitemap.xml`، `robots.txt`،
ونسخهما داخل `public/`).

### 5.4 مهام Cron

hPanel → **Advanced → Cron Jobs**. غيّر المسارات إلى:

```
/opt/alt/php82/usr/bin/php /home/<HOSTING_USER>/domains/lahzaah.com/public_html/cron/backup_database.php --keep=14
*/2 * * * * /opt/alt/php82/usr/bin/php /home/<HOSTING_USER>/domains/lahzaah.com/public_html/cron/process_zip_requests.php --limit=3
*/5 * * * * /opt/alt/php82/usr/bin/php /home/<HOSTING_USER>/domains/lahzaah.com/public_html/cron/process_event_lifecycle.php
```

وبدائل الويب:

```
https://lahzaah.com/cron-zip?key=<CRON_KEY>
https://lahzaah.com/cron-lifecycle?key=<CRON_KEY>
```

⚠️ لا تشغّل النسختين معًا — قد تُعالَج الطلبات مرتين.

### 5.5 PHP

hPanel → **Advanced → PHP Configuration** للنطاق الجديد: الإصدار 8.2،
`upload_max_filesize=40M`، `post_max_size=40M`، `memory_limit=256M`.

---

## 6) التحقق النهائي

```bash
bash tools/verify_domain.sh lahzaah.com lahdha.ismserv.com <SERVER_IP>
```

ثم في المتصفح:

- تسجيل الدخول وإنشاء فعالية (قاعدة البيانات ✔)
- رفع صورة ضيف (الكتابة على `storage/` ✔)
- إنشاء QR ومسحه (يتبع نطاق الطلب ✔)
- تحميل ZIP (cron ✔)

---

## 7) البريد: `admin@lahzaah.com` و`support@lahzaah.com`

### 7.1 إنشاء الصندوقين في hPanel

1. hPanel → **Emails** → **Create email account**.
2. اختر النطاق `lahzaah.com`، الاسم `admin`، وكلمة مرور قوية → Create.
3. أعد الخطوة نفسها بالاسم `support`.
4. من **Connect devices** (أو تفاصيل الحساب) ستجد القيم الرسمية للمضيفين — طابقها
   مع التالي.

> شرط أساسي: يجب أن يكون `lahzaah.com` مُضافًا كموقع في hPanel أولًا (المرحلة 2)،
> وإلا لن تظهر خيارات البريد له.

### 7.2 سجلات DNS المطلوبة في Cloudflare

**استبدل** سجل `MX` الحالي (الذي يشير إلى `mail.lahzaah.com`) بسجلي Hostinger:

| Type | Name | Content | Priority | Proxy |
|---|---|---|---|---|
| MX | `@` | `mx1.titan.email` | `10` | — |
| MX | `@` | `mx2.titan.email` | `20` | — |

**وحدّث SPF** (سجل TXT للجذر) — يجب أن يكون **سجل SPF واحد فقط**:

```
v=spf1 include:spf.titan.email ~all
```

> Hostinger Email مدعوم بـ **Titan**: استخدم سجلات `titan.email` وليس
> `hostinger.com`. وجود سجلي SPF أو مزوّدي MX معًا يعطّل البريد.

**أضف DKIM** من hPanel → Emails → `lahzaah.com` → DNS settings: يعرض السجل
والمفتاح الجاهزين للنسخ (اسمه عادة يبدأ بـ `hostingermail`). ألصقه في Cloudflare
كما هو حرفيًا.

**احذف** سجل `A mail` القديم (يشير إلى خادم الويب <SERVER_IP> ولا يخدم بريدًا).

> كل السجلات أعلاه **DNS only** (رمادية). لا تضعها خلف البروكسي.

### 7.3 إعدادات التطبيق

في `.env` على الخادم:

```ini
MAIL_HOST=smtp.titan.email
MAIL_PORT=465
MAIL_ENCRYPTION=ssl
MAIL_USER=admin@lahzaah.com
MAIL_PASS=<كلمة مرور الصندوق>
MAIL_FROM_ADDRESS=admin@lahzaah.com
MAIL_FROM_NAME="لحظة"
MAIL_REPLY_TO_ADDRESS=support@lahzaah.com
MAIL_REPLY_TO_NAME="دعم لحظة"

SUPPORT_EMAIL=support@lahzaah.com
NOTIFY_EMAIL=admin@lahzaah.com
```

- `MAIL_FROM_ADDRESS` يجب أن يكون **صندوقًا موجودًا فعلًا** على النطاق. استخدام
  عنوان غير موجود يعطي الخطأ
  `553 Sender address rejected: not logged in`.
- `MAIL_USER` هو الحساب الذي يصادق على SMTP — عادة `admin@lahzaah.com`.
- بديل المنفذ: `587` مع `MAIL_ENCRYPTION=tls` لو حجب المزوّد 465.

من لوحة الإدارة (`/admin/settings`) اضبط:
- **بريد الدعم** = `support@lahzaah.com` (يظهر في الشروط، الخصوصية، الاسترداد،
  الفواتير، ورابط التواصل).
- **بريد الإشعارات** = `admin@lahzaah.com` (يستلم طلبات التفعيل الجديدة).

هذان الحقلان يُخزَّنان في جدول `settings` ولهما الأولوية على قيم `.env`.

### 7.4 الاختبار

```bash
# من Cron في hPanel أو من الطرفية إن توفرت
php cron/test_mail.php admin@lahzaah.com
php cron/test_mail.php support@lahzaah.com
```

ثم أرسل رسالة من Gmail إلى `support@lahzaah.com` وتأكد من وصولها (وهذا يختبر
MX وليس SMTP فقط).

### 7.5 تغيير بريد دخول المدير الحالي

تغيير `admin@` كـ **بريد تسجيل دخول** لحسابك في `users` ليس عبر `.env`، بل:

```sql
UPDATE users SET email = 'admin@lahzaah.com', email_verified_at = NOW() WHERE id = <ID>;
```

من hPanel → **Databases → phpMyAdmin**. لا تنسَ تحديث بريد الاستعادة في أي مكان
آخر تستخدمه.

---

## 8) المخاطر والملاحظات

| الخطر | المعالجة |
|---|---|
| الخلط بين Hostinger وHostGator | استضافتك Hostinger؛ ربط النطاق بهوستجر يتطلب ترحيلًا كاملًا |
| استخدام Alias/Parked domain | يجعل التطبيق على `/lahdha` وتفشل الأصول — استخدم موقعًا مستقلًا |
| ترك `index.html` الافتراضي | يحجب `index.php` — احذفه |
| نسيان تحديث Cron | يتوقف ZIP والنسخ الاحتياطي بصمت |
| SSL يفشل بسبب البروكسي | أوقف البروكسي مؤقتًا للتحقق ثم أعد تفعيله |
| وضع SSL = Flexible | حلقات تحويل وأخطاء `525`/`526` — استخدم Full (strict) |
| حذف النسخة القديمة مبكرًا | أبقها 48 ساعة وتأكد من `storage/` الجديد |
| كلمة مرور FTP مكشوفة في `deploy_phase7.sh` | غيّرها من hPanel وانقلها إلى متغير بيئة |
| بقاء MX القديم (`mail.lahzaah.com`) | لن يصل أي بريد — استبدله بـ `mx1/mx2.titan.email` |
| إرسال من عنوان غير موجود | خطأ 553 — اجعل `MAIL_FROM_ADDRESS` صندوقًا حقيقيًا |
| HSTS مبكرًا | لا تفعّله قبل استقرار SSL على النطاقين |

---

## 9) ترتيب التنفيذ المختصر

1. hPanel → Add domain `lahzaah.com` (موقع فارغ).
2. انسخ الملفات إلى `domains/lahzaah.com/public_html` (بدون `/lahdha`).
3. احذف الملف الافتراضي واضبط الصلاحيات.
4. SSL من hPanel (أوقف بروكسي كلاودفلير مؤقتًا إن فشل).
5. كلاودفلير: Full (strict) + Always Use HTTPS + أعد البروكسي.
6. `.env` + Cron.
7. أنشئ `admin@` و`support@` في hPanel، وحدّث MX/SPF/DKIM في Cloudflare.
8. اضبط بريد الدعم والإشعارات من لوحة الإدارة، واختبر بـ `cron/test_mail.php`.
9. اختبر الموقع، ثم فعّل 301 من النطاق القديم.
