# خطة مشروع EventShare

## منصة SaaS متعددة المستخدمين لمشاركة صور الفعاليات

## 1. نظرة عامة

### فكرة المشروع
منصة متعددة المستخدمين تتيح لصاحب الفعالية إنشاء معرض صور خاص، ثم مشاركة رابط أو QR Code مع الضيوف لرفع صورهم مباشرة من الهاتف أو المتصفح، من دون تثبيت تطبيق أو إنشاء حساب.

### نطاق المرحلة الأولى
- الصور فقط.
- لا يوجد رفع فيديو في MVP.
- الحفاظ على جودة الصورة الأصلية دون ضغط أو إعادة ترميز.
- واجهة عربية RTL متوافقة مع الهواتف والأجهزة اللوحية وأجهزة الكمبيوتر.
- نظام متعدد المستخدمين بحيث يملك كل مستخدم فعالياته وصوره الخاصة.

### التقنيات المعتمدة
- PHP 8.2 أو أحدث.
- MySQL 8.0 أو أحدث.
- HTML5.
- CSS3.
- JavaScript.
- Tailwind CSS.
- Bootstrap 5.
- Font Awesome 6.
- PHPMailer أو مكتبة بريد مناسبة.
- مكتبة توليد QR Code لـ PHP.

## 2. نموذج العمل

### المستخدمون
- **المضيف:** ينشئ حسابًا، ينشئ فعالية، يحصل على رابط وQR Code، ويدير الصور المرفوعة.
- **الضيف:** يفتح رابط الفعالية أو يمسح QR Code، ثم يرفع صورة أو أكثر دون تسجيل.
- **المدير:** يدير المستخدمين والفعاليات عند الحاجة، ويصل إلى تقارير وسجلات النظام.

### نموذج Multi-tenant
يستخدم المشروع قاعدة بيانات واحدة، مع ربط كل فعالية وكل صورة بمعرّف المالك:

```text
User
 └── Event
      └── Media
```

- كل مستخدم يرى فعالياته فقط.
- كل فعالية مرتبطة بـ `owner_id`.
- كل صورة مرتبطة بـ `event_id`.
- لا يمكن للمستخدم الوصول إلى فعالية أو صورة لا يملكها.

## 3. متطلبات الواجهة

### اللغة والاتجاه
- اللغة الافتراضية: العربية.
- اتجاه الصفحات: RTL.
- استخدام `dir="rtl"` و`lang="ar"` في مستند HTML.
- دعم الأرقام العربية أو الإنجليزية بحسب تفضيل العميل.

### التوافق مع الشاشات
- تصميم Mobile-First.
- اختبار على iPhone وAndroid وiPad وأجهزة الكمبيوتر.
- شبكة صور متجاوبة.
- أزرار ونماذج مناسبة للمس.
- دعم المتصفحات الحديثة.

### التصميم
- Tailwind CSS للتصميم الأساسي والشبكة المتجاوبة.
- Bootstrap 5 للمكونات الجاهزة عند الحاجة.
- Font Awesome 6 للأيقونات.
- خط عربي واضح مثل Cairo أو Tajawal أو IBM Plex Sans Arabic.
- ألوان هادئة ومتناسقة.
- صفحات بسيطة وسريعة.

## 4. متطلبات رفع الصور

### القاعدة الأساسية
يجب رفع الصور وحفظها بجودتها الأصلية.

- لا يتم ضغط الصور.
- لا يتم تغيير أبعاد الصورة.
- لا يتم إعادة ترميز الصورة.
- لا يتم تحويل الصورة إلى صيغة أخرى.
- يتم حفظ الملف كما رفعه الضيف.

### أنواع الملفات المسموحة
- JPEG / JPG.
- PNG.
- GIF.
- WebP.

### حدود الرفع
- الحد الأقصى المقترح لكل صورة: 20MB.
- الحد الأقصى المقترح لعدد الصور لكل فعالية: 500 صورة.
- يمكن تعديل الحدود من إعدادات الفعالية أو الباقة.

### التحقق من الملفات
يجب التحقق في الخادم وليس في المتصفح فقط:

- التحقق من امتداد الملف.
- التحقق من MIME type.
- التحقق من Magic Bytes أو توقيع الملف.
- التحقق من حجم الملف.
- التحقق من أن الملف صورة فعلية باستخدام دالة مثل `getimagesize()`.
- منع الملفات التنفيذية وملفات PHP وملفات HTML وملفات SVG غير الموثوقة.
- توليد اسم ملف جديد آمن بدل الاعتماد على اسم الملف الأصلي.

## 5. قاعدة البيانات

### الجداول الأساسية

#### جدول المستخدمين users

```sql
CREATE TABLE users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(255) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  name VARCHAR(100) NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  email_verified_at DATETIME NULL,
  remember_token VARCHAR(100) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

#### جدول الفعاليات events

```sql
CREATE TABLE events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  owner_id BIGINT UNSIGNED NOT NULL,
  slug VARCHAR(255) NOT NULL UNIQUE,
  title VARCHAR(255) NOT NULL,
  description TEXT NULL,
  event_date DATETIME NULL,
  cover_image_path VARCHAR(500) NULL,
  status ENUM('active','ended','deleted') NOT NULL DEFAULT 'active',
  password_hash VARCHAR(255) NULL,
  expires_at DATETIME NULL,
  upload_enabled TINYINT(1) NOT NULL DEFAULT 1,
  max_uploads INT NOT NULL DEFAULT 500,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_events_owner FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE INDEX idx_events_slug ON events(slug);
CREATE INDEX idx_events_owner ON events(owner_id);
CREATE INDEX idx_events_status ON events(status);
```

#### جدول الصور media

```sql
CREATE TABLE media (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id BIGINT UNSIGNED NOT NULL,
  storage_path VARCHAR(500) NOT NULL,
  original_filename VARCHAR(255) NOT NULL,
  mime_type VARCHAR(100) NOT NULL,
  size_bytes BIGINT NOT NULL,
  width INT NULL,
  height INT NULL,
  guest_name VARCHAR(100) NULL,
  ip_address VARCHAR(45) NULL,
  status ENUM('pending','approved','rejected','deleted') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_media_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
);

CREATE INDEX idx_media_event ON media(event_id);
CREATE INDEX idx_media_status ON media(status);
CREATE INDEX idx_media_created ON media(created_at DESC);
```

#### جدول سجلات النشاط activity_logs

```sql
CREATE TABLE activity_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NULL,
  event_id BIGINT UNSIGNED NULL,
  action VARCHAR(100) NOT NULL,
  ip_address VARCHAR(45) NULL,
  user_agent TEXT NULL,
  details JSON NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_logs_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
);

CREATE INDEX idx_logs_user ON activity_logs(user_id);
CREATE INDEX idx_logs_event ON activity_logs(event_id);
CREATE INDEX idx_logs_action ON activity_logs(action);
```

## 6. مراحل تنفيذ المشروع

### المرحلة 1: الإعداد والبنية الأساسية

المدة المقترحة: أسبوع إلى أسبوعين.

#### المهام

- إعداد بيئة PHP وMySQL وComposer.
- إنشاء هيكل مشروع PHP منظم.
- إعداد Git وGitHub.
- إنشاء قاعدة بيانات MySQL.
- تنفيذ الجداول والفهارس.
- إعداد Tailwind CSS وBootstrap وFont Awesome.
- إنشاء Layout عربي RTL متجاوب.
- إنشاء Header وFooter وصفحة رئيسية.
- إعداد ملف `.env` للمتغيرات الحساسة.
- إعداد اتصال آمن بقاعدة البيانات باستخدام PDO وPrepared Statements.

### المرحلة 2: المصادقة وإدارة المستخدمين

المدة المقترحة: أسبوع إلى أسبوعين.

#### المهام

- إنشاء صفحة تسجيل مستخدم جديد.
- التحقق من صحة البريد وكلمة المرور والاسم.
- تشفير كلمة المرور باستخدام `password_hash`.
- إنشاء صفحة تسجيل دخول.
- إنشاء جلسة آمنة بعد تسجيل الدخول.
- إنشاء صفحة استعادة كلمة المرور.
- إنشاء Token صالح لمدة ساعة لإعادة تعيين كلمة المرور.
- إنشاء Middleware لحماية الصفحات الخاصة.
- توجيه غير المسجلين إلى صفحة تسجيل الدخول.
- تسجيل عمليات الدخول والخروج في سجلات النشاط.

### المرحلة 3: إنشاء الفعاليات وإدارة QR

المدة المقترحة: أسبوع إلى أسبوعين.

#### المهام

- إنشاء نموذج إضافة فعالية.
- إدخال الاسم والوصف وتاريخ الفعالية وتاريخ الانتهاء.
- إضافة صورة غلاف اختيارية.
- توليد Slug فريد للرابط.
- إضافة كلمة مرور اختيارية للفعالية.
- إنشاء صفحة عرض الفعالية.
- توليد QR Code لرابط الرفع.
- عرض QR Code وإتاحة تنزيله للطباعة.
- عرض رابط الفعالية مع زر نسخ.
- إنشاء صفحة قائمة فعاليات المستخدم.
- تعديل الفعالية.
- حذف الفعالية.
- تفعيل أو إيقاف الرفع.

### المرحلة 4: رفع الصور للضيوف

المدة المقترحة: أسبوعان إلى ثلاثة أسابيع.

#### المهام

- إنشاء صفحة رفع عامة عبر الرابط.
- التحقق من وجود الفعالية وحالتها وتاريخ انتهائها.
- التحقق من كلمة المرور إن وجدت.
- إنشاء نموذج اختيار صورة من الهاتف.
- رفع الصورة عبر AJAX أو Fetch.
- عرض شريط تقدم أثناء الرفع.
- عرض رسالة نجاح أو فشل واضحة.
- التحقق من نوع الملف وحجمه في الخادم.
- التحقق من Magic Bytes.
- توليد اسم ملف فريد وآمن.
- حفظ الصورة في مجلد تخزين خارج `public`.
- حفظ بيانات الصورة في جدول `media`.
- إنشاء معرض صور للفعالية.
- عرض الصور في شبكة متجاوبة.
- تكبير الصورة عند النقر باستخدام Lightbox.
- تحميل الصور بشكل تدريجي Lazy Loading.
- منع عرض الصور غير الموافق عليها.

### المرحلة 5: إدارة الصور من قبل المضيف

المدة المقترحة: أسبوع إلى أسبوعين.

#### المهام

- إنشاء لوحة تحكم المضيف.
- عرض عدد الصور وعدد الضيوف والزيارات.
- عرض الصور المرفوعة لكل فعالية.
- عرض حالة كل صورة: بانتظار المراجعة، مقبولة، مرفوضة، محذوفة.
- إمكانية الموافقة على الصور قبل ظهورها.
- إمكانية رفض الصور.
- حذف الصور مع تأكيد.
- منع المستخدم من إدارة صور فعالية لا يملكها.
- تسجيل كل عملية حذف أو موافقة أو رفض في سجلات النشاط.
- عرض سجلات النشاط للمضيف.

### المرحلة 6: الأمان والاختبار والإطلاق

المدة المقترحة: أسبوع إلى أسبوعين.

#### المهام

- مراجعة جميع الاستعلامات للتأكد من استخدام Prepared Statements.
- مراجعة جميع المخرجات باستخدام `htmlspecialchars`.
- مراجعة جميع النماذج للتأكد من وجود CSRF Token.
- مراجعة رفع الملفات وتقييد الأنواع والحجم.
- تفعيل HTTPS.
- إضافة Security Headers.
- تأمين الجلسات باستخدام HttpOnly وSecure وSameSite.
- تفعيل Rate Limiting لتسجيل الدخول ورفع الصور.
- اختبار SQL Injection.
- اختبار XSS.
- اختبار رفع ملفات ضارة.
- اختبار Brute Force.
- اختبار التجربة على الهواتف الحقيقية.
- إصلاح الأخطاء الحرجة.
- إنشاء نسخة احتياطية لقاعدة البيانات والصور.
- إعداد صفحة سياسة الخصوصية وشروط الاستخدام.
- إعداد صفحة الأسئلة الشائعة.
- إطلاق نسخة تجريبية لعدد محدود من المستخدمين.

## 7. قائمة مهام جاهزة للذكاء الاصطناعي

### المهمة 1: إنشاء هيكل المشروع

```text
أنشئ مشروع PHP 8.2 + MySQL 8.0 باسم EventShare.

المتطلبات:
- مشروع SaaS متعدد المستخدمين.
- واجهة عربية RTL كاملة.
- متوافق مع الهواتف والأجهزة اللوحية وأجهزة الكمبيوتر.
- استخدام Tailwind CSS وBootstrap 5 وFont Awesome 6.
- استخدام PDO وPrepared Statements لجميع استعلامات قاعدة البيانات.
- فصل البيانات بين المستخدمين عبر owner_id.
- حفظ المتغيرات الحساسة في ملف .env.

أنشئ هيكل مجلدات منظم يتضمن:
- public
- app/Controllers
- app/Models
- app/Middleware
- app/Services
- config
- database/migrations
- resources/views
- routes

لا تضف أي مفاتيح سرية داخل الكود.
```

### المهمة 2: إنشاء قاعدة البيانات

```text
أنشئ migrations لقاعدة بيانات MySQL باسم EventShare.

أنشئ الجداول التالية:
- users
- events
- media
- activity_logs

المتطلبات:
- استخدم BIGINT UNSIGNED AUTO_INCREMENT للمفاتيح الأساسية.
- استخدم Foreign Keys مع ON DELETE CASCADE.
- استخدم فهارس للأداء.
- استخدم ENUM للحالات.
- استخدم password_hash لتخزين كلمات المرور المشفرة.
- استخدم password_hash لحماية كلمة مرور الفعالية.
- استخدم storage_path لحفظ مسار الصورة في التخزين.
- استخدم ip_address لتسجيل عنوان IP للضيف.
- استخدم activity_logs لتسجيل كل العمليات الأمنية.

أضف فهارس على:
- events.slug
- events.owner_id
- media.event_id
- media.created_at
- activity_logs.user_id
- activity_logs.event_id
```

### المهمة 3: إنشاء نظام المصادقة

```text
أنشئ نظام مصادقة آمن لـ PHP وMySQL.

المتطلبات:
- تسجيل مستخدم جديد.
- تسجيل دخول.
- تسجيل خروج.
- استعادة كلمة مرور.
- تأمين الجلسات.

القواعد الأمنية:
- استخدم password_hash لتشفير كلمة المرور.
- استخدم password_verify للتحقق منها.
- استخدم session_regenerate_id بعد تسجيل الدخول.
- استخدم HttpOnly وSecure وSameSite=Strict في الكوكيز.
- استخدم CSRF Token في كل نموذج.
- استخدم Rate Limiting: 5 محاولات دخول لكل دقيقة لكل IP.
- استخدم Prepared Statements لمنع SQL Injection.
- استخدم htmlspecialchars لمنع XSS.
- سجل عمليات الدخول والخروج في activity_logs.
```

### المهمة 4: إنشاء نظام الفعاليات وQR

```text
أنشئ نظام إدارة فعاليات لـ EventShare.

المتطلبات:
- إنشاء فعالية جديدة.
- تعديل فعالية.
- حذف فعالية.
- عرض قائمة فعاليات المستخدم.
- توليد Slug فريد للرابط.
- إضافة كلمة مرور اختيارية للفعالية.
- تحديد تاريخ انتهاء الفعالية.
- تفعيل أو إيقاف الرفع.
- توليد QR Code لرابط الرفع.
- عرض QR Code وإتاحة تنزيله للطباعة.
- عرض رابط الفعالية مع زر نسخ.

القواعد الأمنية:
- تأكد أن المستخدم يملك الفعالية قبل التعديل أو الحذف.
- استخدم Prepared Statements.
- استخدم CSRF Token.
- استخدم htmlspecialchars عند عرض البيانات.
```

### المهمة 5: إنشاء نظام رفع الصور

```text
أنشئ نظام رفع صور آمن للضيوف في EventShare.

المتطلبات:
- فتح صفحة الرفع عبر رابط الفعالية أو QR Code.
- عدم مطالبة الضيف بإنشاء حساب.
- السماح برفع الصور فقط في هذه المرحلة.
- السماح بأنواع الملفات: JPEG، JPG، PNG، GIF، WebP.
- الحد الأقصى لحجم الصورة: 20MB.
- الحد الأقصى لعدد الصور لكل فعالية: 500 صورة.
- رفع الصورة عبر AJAX أو Fetch.
- عرض شريط تقدم أثناء الرفع.
- حفظ الصورة بجودتها الأصلية.
- عدم ضغط الصورة.
- عدم تغيير أبعاد الصورة.
- عدم إعادة ترميز الصورة.
- عدم تحويل الصورة إلى صيغة أخرى.
- توليد اسم ملف فريد وآمن.
- حفظ الصورة في مجلد خارج public.
- حفظ بيانات الصورة في جدول media.

القواعد الأمنية:
- تحقق من وجود الفعالية وحالتها وتاريخ انتهائها.
- تحقق من كلمة مرور الفعالية إن وجدت.
- تحقق من MIME type وامتداد الملف وMagic Bytes وحجم الملف في الخادم.
- استخدم getimagesize للتأكد من أن الملف صورة فعلية.
- منع ملفات PHP وHTML وSVG غير الموثوقة.
- استخدم Rate Limiting: 10 صور لكل دقيقة لكل IP.
- استخدم CSRF Token.
- استخدم Prepared Statements.
- لا تستخدم اسم الملف الأصلي في التخزين.
```

### المهمة 6: إنشاء معرض الصور ولوحة المضيف

```text
أنشئ معرض صور ولوحة تحكم للمضيف في EventShare.

المتطلبات:
- عرض الصور المقبولة فقط في معرض الفعالية.
- عرض الصور في شبكة متجاوبة.
- تكبير الصورة عند النقر باستخدام Lightbox.
- تحميل الصور بشكل تدريجي Lazy Loading.
- عرض عدد الصور وعدد الضيوف والزيارات للمضيف.
- عرض الصور المرفوعة لكل فعالية في لوحة المضيف.
- عرض حالة كل صورة: بانتظار المراجعة، مقبولة، مرفوضة، محذوفة.
- السماح للمضيف بالموافقة أو الرفض أو الحذف.
- طلب تأكيد قبل حذف أي صورة.
- منع المضيف من إدارة صور فعالية لا يملكها.
- تسجيل كل عملية موافقة أو رفض أو حذف في activity_logs.

القواعد الأمنية:
- استخدم Prepared Statements.
- استخدم CSRF Token.
- استخدم htmlspecialchars.
- تحقق من ملكية المستخدم للفعالية قبل أي عملية.
- لا تعرض الصور المرفوضة أو المحذوفة أو غير الموافق عليها.
```

### المهمة 7: الأمان النهائي والاختبار

```text
أضف طبقة أمان نهائية لمشروع EventShare.

المهام:
- مراجعة جميع الاستعلامات للتأكد من استخدام Prepared Statements.
- مراجعة جميع المخرجات باستخدام htmlspecialchars.
- مراجعة جميع النماذج للتأكد من وجود CSRF Token.
- مراجعة رفع الملفات وتقييد الأنواع والحجم.
- تفعيل HTTPS.
- إضافة Security Headers.
- تأمين الجلسات باستخدام HttpOnly وSecure وSameSite.
- تفعيل Rate Limiting لتسجيل الدخول ورفع الصور.
- اختبار SQL Injection.
- اختبار XSS.
- اختبار رفع ملفات ضارة.
- اختبار Brute Force.
- اختبار التجربة على الهواتف الحقيقية.
- إصلاح الأخطاء الحرجة.
- إنشاء نسخة احتياطية لقاعدة البيانات والصور.
```

## 8. Security Checklist

- [ ] استخدام PDO وPrepared Statements في كل استعلام.
- [ ] استخدام `htmlspecialchars` عند عرض أي بيانات من المستخدم.
- [ ] استخدام CSRF Token في كل نموذج.
- [ ] تشفير كلمات المرور باستخدام `password_hash`.
- [ ] التحقق من كلمات المرور باستخدام `password_verify`.
- [ ] استخدام جلسات آمنة: HttpOnly، Secure، SameSite=Strict.
- [ ] استخدام `session_regenerate_id(true)` بعد تسجيل الدخول.
- [ ] تفعيل HTTPS إجباريًا.
- [ ] إضافة Security Headers.
- [ ] تفعيل Rate Limiting لتسجيل الدخول.
- [ ] تفعيل Rate Limiting لرفع الصور.
- [ ] التحقق من MIME type في الخادم.
- [ ] التحقق من امتداد الملف في الخادم.
- [ ] التحقق من Magic Bytes في الخادم.
- [ ] التحقق من حجم الملف في الخادم.
- [ ] استخدام `getimagesize` للتأكد من أن الملف صورة فعلية.
- [ ] منع ملفات PHP وHTML وSVG غير الموثوقة.
- [ ] توليد اسم ملف جديد آمن بدل اسم الملف الأصلي.
- [ ] حفظ الصور في مجلد خارج `public`.
- [ ] عدم السماح بتنفيذ ملفات PHP من مجلد التخزين.
- [ ] التحقق من ملكية المستخدم للفعالية قبل التعديل أو الحذف.
- [ ] التحقق من ملكية المستخدم للصورة قبل الموافقة أو الرفض أو الحذف.
- [ ] تسجيل كل العمليات الحساسة في `activity_logs`.
- [ ] إنشاء نسخ احتياطي دوري لقاعدة البيانات والصور.
- [ ] اختبار SQL Injection.
- [ ] اختبار XSS.
- [ ] اختبار رفع ملفات ضارة.
- [ ] اختبار Brute Force.
- [ ] اختبار RTL على الهواتف والأجهزة اللوحية وأجهزة الكمبيوتر.

## 9. تقدير الوقت

| المرحلة | المدة المقترحة |
|---|---:|
| الإعداد والبنية الأساسية | 1-2 أسبوع |
| المصادقة وإدارة المستخدمين | 1-2 أسبوع |
| الفعاليات وQR | 1-2 أسبوع |
| رفع الصور للضيوف | 2-3 أسابيع |
| إدارة الصور من قبل المضيف | 1-2 أسبوع |
| الأمان والاختبار والإطلاق | 1-2 أسبوع |
| **الإجمالي** | **7-13 أسبوع** |

## 10. التوصية التنفيذية

ابدأ ببناء MVP محدود جدًا:

1. تسجيل ودخول المضيف.
2. إنشاء فعالية.
3. توليد رابط وQR Code.
4. صفحة رفع صورة واحدة أو عدة صور.
5. معرض صور بسيط.
6. حذف الصور من لوحة المضيف.
7. كلمة مرور اختيارية للفعالية.
8. تاريخ انتهاء للفعالية.

لا تضف فيديو أو ألبومات أو عرضًا حيًا أو علامة بيضاء قبل التحقق من أن المستخدمين يستخدمون الخدمة فعليًا ويقبلون الدفع مقابلها.