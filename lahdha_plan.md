# خطة مشروع «لحظة» — Lahdha
## منصة عربية متكاملة لجمع وعرض صور الفعاليات — قائمة مهام جاهزة للذكاء الاصطناعي

> **اسم العمل الرمزي:** لحظة (Lahdha) — قابل للتغيير.
> **ملاحظة:** الاسم السابق EventShare متعارض مع منتج أجنبي قائم، يجب عدم استخدامه.

---

## 1. نظرة عامة

### فكرة المشروع
منصة SaaS عربية متعددة المستخدمين تجمع مميزات المنافسين العالميين (Wedibox, GuestCam, Kululu, GuestReel, WedUploader) في منتج واحد مخصص للسوق العربي:

- جمع صور وفيديوهات الضيوف عبر رابط أو QR Code، بدون تطبيق أو حساب.
- جدار صور حي (Live Photo Wall): ظهور الصور لحظيًا على شاشة الحفل.
- سجل الضيوف: رسائل نصية ورسائل صوتية.
- تحميل جماعي ZIP بجودة أصلية.
- إدارة فعاليات متعددة بحساب واحد (نموذج B2B للقاعات والمنظمين والمصورين).
- ألبومات متعددة داخل فعالية واحدة برمز واحد.

### مبادئ ثابتة
- الحفاظ على جودة الصور الأصلية: لا ضغط، لا تغيير أبعاد، لا إعادة ترميز.
- واجهة عربية RTL Mobile-First (dir="rtl" lang="ar").
- الحزمة التقنية المعتمدة: **PHP 8.2+، MySQL 8.0+، HTML5، CSS3، JavaScript، Tailwind CSS، Bootstrap 5، Font Awesome 6، PHPMailer، مكتبة QR لـ PHP**.
- بنية Multi-tenant: كل فعالية وصورة ورسالة مرتبطة بمعرّف المالك. لا يمكن لمستخدم الوصول إلى بيانات لا يملكها.

### الباقات المستهدفة

| الباقة | السعر | الحدود |
|---|---|---|
| مجانية | 0 | فعالية واحدة، 50 صورة، صور فقط |
| أساسية | 99 ر.س لمرة واحدة لكل فعالية | 500 صورة + فيديو، رسائل ضيوف، تحميل ZIP |
| احترافية | 199 ر.س لكل فعالية | صور غير محدودة، Live Wall، فيديو حتى دقيقتين، رفع حتى 12 شهرًا |
| أعمال (B2B) | اشتراك شهري 149–299 ر.س | فعاليات غير محدودة، ألبومات متعددة، هوية القاعة، تقارير |

---

## 2. المهام الجاهزة للذكاء الاصطناعي

---

### المهمة 1: إنشاء هيكل المشروع والبنية الأساسية

```text
أنشئ مشروع PHP 8.2 + MySQL 8.0 باسم Lahdha.

المتطلبات:
- مشروع SaaS متعدد المستخدمين (Multi-tenant).
- واجهة عربية RTL كاملة.
- تصميم Mobile-First متوافق مع الهواتف والأجهزة اللوحية وأجهزة الكمبيوتر.
- استخدام Tailwind CSS وBootstrap 5 وFont Awesome 6.
- استخدام PDO وPrepared Statements لجميع استعلامات قاعدة البيانات.
- فصل البيانات بين المستخدمين عبر owner_id.
- حفظ المتغيرات الحساسة في ملف .env (لا تضع أي مفاتيح سرية داخل الكود).
- خط عربي واضح: Cairo أو Tajawal أو IBM Plex Sans Arabic.

أنشئ هيكل مجلدات منظم يتضمن:
- public                    (النقطة الوحيدة المعروضة للويب)
- storage/                  (خارج public: صور، فيديو، أرشيفات ZIP — مع تعطيل تنفيذ السكربتات داخله)
- app/Controllers
- app/Models
- app/Middleware
- app/Services
- app/Jobs                  (مهام خلفية مثل بناء ZIP)
- config
- database/migrations
- database/seeds
- resources/views
- routes
- cron/                     (سكربتات Cron)

أنشئ:
- Layout عربي RTL متجاوب (Header + Footer).
- صفحة رئيسية تعرّف بالخدمة والباقات.
- نظام تحميل ملف .env عبر مكتبة مثل vlucas/phpdotenv.
- اتصال آمن بقاعدة البيانات باستخدام PDO.
- نظام Routing بسيط يوجه الطلبات إلى Controllers.
- نظام عرض Views منظّم.
- سكربت seed يملأ جدول plans بالباقات الأربع (free, basic, pro, business).
```

---

### المهمة 2: إنشاء قاعدة البيانات والميجريشنز

```text
أنشئ migrations لقاعدة بيانات MySQL باسم lahdha.

أنشئ الجداول التالية:

1) users
- id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY
- email VARCHAR(255) NOT NULL UNIQUE
- password_hash VARCHAR(255) NOT NULL
- name VARCHAR(100) NULL
- role ENUM('user','admin') NOT NULL DEFAULT 'user'
- plan_id BIGINT UNSIGNED NULL (FK إلى plans)
- email_verified_at DATETIME NULL
- remember_token VARCHAR(100) NULL
- created_at / updated_at

2) plans
- id, code VARCHAR(50) UNIQUE (free/basic/pro/business)
- name_ar VARCHAR(100)
- price DECIMAL(10,2), billing ENUM('once','monthly')
- max_events INT, max_media_per_event INT
- allow_video TINYINT(1), max_video_seconds INT
- allow_guestbook TINYINT(1), allow_live_wall TINYINT(1)
- storage_quota_gb INT

3) events
- id, owner_id (FK users ON DELETE CASCADE)
- slug VARCHAR(255) UNIQUE
- title VARCHAR(255), description TEXT NULL
- event_date DATETIME NULL
- cover_image_path VARCHAR(500) NULL
- status ENUM('active','ended','deleted') DEFAULT 'active'
- password_hash VARCHAR(255) NULL
- expires_at DATETIME NULL
- upload_enabled TINYINT(1) DEFAULT 1
- max_uploads INT DEFAULT 500
- live_wall_enabled TINYINT(1) DEFAULT 0
- live_wall_passcode VARCHAR(50) NULL
- guestbook_enabled TINYINT(1) DEFAULT 1
- video_enabled TINYINT(1) DEFAULT 0
- plan_snapshot JSON NULL

4) albums (ألبومات داخل الفعالية)
- id, event_id (FK ON DELETE CASCADE)
- title VARCHAR(255), sort_order INT DEFAULT 0

5) media
- id, event_id (FK ON DELETE CASCADE), album_id (FK ON DELETE SET NULL)
- storage_path VARCHAR(500)
- original_filename VARCHAR(255)
- mime_type VARCHAR(100)
- media_type ENUM('image','video') DEFAULT 'image'
- size_bytes BIGINT, width INT NULL, height INT NULL
- duration_seconds INT NULL
- storage_quota_source ENUM('platform','google_drive') DEFAULT 'platform'
- guest_name VARCHAR(100) NULL
- ip_address VARCHAR(45) NULL
- status ENUM('pending','approved','rejected','deleted') DEFAULT 'pending'
- created_at

6) guest_messages (سجل الضيوف)
- id, event_id (FK ON DELETE CASCADE)
- guest_name VARCHAR(100) NULL
- media_path VARCHAR(500) NULL (الرسالة الصوتية)
- message_text TEXT NULL
- ip_address VARCHAR(45) NULL
- status ENUM('pending','approved','rejected','deleted') DEFAULT 'pending'
- created_at

7) zip_requests (طلبات الأرشيف الجماعي)
- id, event_id (FK ON DELETE CASCADE)
- status ENUM('queued','processing','ready','failed','expired')
- file_path VARCHAR(500) NULL
- requested_by BIGINT UNSIGNED NULL
- expires_at DATETIME NULL, created_at

8) payments
- id, user_id (FK), event_id NULL, plan_id (FK)
- amount DECIMAL(10,2), currency CHAR(3) DEFAULT 'SAR'
- provider VARCHAR(50), provider_ref VARCHAR(255)
- status ENUM('pending','paid','failed','refunded')
- created_at

9) activity_logs (كما في الخطة الأصلية)
- id, user_id NULL (FK SET NULL), event_id NULL (FK CASCADE)
- action VARCHAR(100), ip_address VARCHAR(45)
- user_agent TEXT, details JSON, created_at

القواعد:
- مفاتيح أساسية BIGINT UNSIGNED AUTO_INCREMENT.
- Foreign Keys مع ON DELETE CASCADE أو SET NULL حسب الحالة.
- فهارس على: events.slug, events.owner_id, events.status,
  media.event_id, media.status, media.created_at,
  guest_messages.event_id, activity_logs.user_id, activity_logs.event_id,
  activity_logs.action, zip_requests.status.
- استخدام password_hash لتخزين كلمات المرور وحماية كلمة مرور الفعالية.
- استخدام ENUM للحالات.
```

---

### المهمة 3: نظام المصادقة وإدارة المستخدمين

```text
أنشئ نظام مصادقة آمن لـ PHP وMySQL.

المتطلبات:
- تسجيل مستخدم جديد (البريد، الاسم، كلمة المرور، تأكيد كلمة المرور).
- تسجيل دخول وتسجيل خروج.
- استعادة كلمة مرور عبر Token يصل بالبريد باستخدام PHPMailer، صالح لمدة ساعة.
- ربط المستخدم بالباقة المجانية تلقائيًا عند التسجيل.
- Middleware لحماية الصفحات الخاصة وتوجيه غير المسجلين لصفحة الدخول.

القواعد الأمنية:
- password_hash / password_verify.
- session_regenerate_id(true) بعد تسجيل الدخول.
- كوكيز الجلسة: HttpOnly + Secure + SameSite=Strict.
- CSRF Token في كل نموذج.
- Rate Limiting: 5 محاولات دخول لكل دقيقة لكل IP (سجل في activity_logs).
- Prepared Statements لكل الاستعلامات.
- htmlspecialchars عند عرض أي بيانات.
- تسجيل عمليات الدخول والخروج والفشل في activity_logs.
- التحقق من البريد عبر رابط تحقق قبل تفعيل الحساب (اختياري لكن مفضل).
```

---

### المهمة 4: نظام الفعاليات والألبومات وQR Code

```text
أنشئ نظام إدارة فعاليات وألبومات.

المتطلبات:
- إنشاء فعالية جديدة: الاسم، الوصف، تاريخ الفعالية، تاريخ الانتهاء (حتى 12 شهرًا في الباقات المدفوعة)، صورة غلاف اختيارية.
- توليد Slug فريد عشوائي آمن للرابط (لا يكون متسلسلًا قابلًا للتخمين).
- كلمة مرور اختيارية للفعالية (password_hash).
- تفعيل أو إيقاف الرفع، تفعيل/إيقاف سجل الضيوف، تفعيل Live Wall مع رمز مرور منفصل.
- إنشاء ألبومات متعددة داخل الفعالية (الحفل، العشاء، الحناء...) مع إمكانية إعادة الترتيب — والضيف يختار الألبوم عند الرفع.
- تعديل الفعالية وحذفها وحذفها نهائيًا بعد تأكيد.
- قائمة فعاليات المستخدم مع حالة كل فعالية وعدد الصور.
- توليد QR Code لرابط الرفع (PNG قابل للتنزيل للطباعة + زر نسخ الرابط).
- عرض مفاتيح الباقة المطبقة على الفعالية من plan_snapshot.

القواعد الأمنية:
- التحقق من ملكية المستخدم للفعالية قبل أي تعديل أو حذف أو عرض.
- Prepared Statements، CSRF Token، htmlspecialchars.
- صورة الغلاف تخضع لنفس قواعد أمان رفع الصور.
- تسجيل إنشاء/تعديل/حذف الفعاليات في activity_logs.
```

---

### المهمة 5: نظام رفع الصور للضيوف (MVP)

```text
أنشئ نظام رفع صور آمن للضيوف.

المتطلبات:
- صفحة رفع عامة عبر الرابط /e/{slug} أو مسح QR Code — بدون حساب وبدون تطبيق.
- التحقق من: وجود الفعالية، حالتها active، عدم تجاوز expires_at، تفعيل upload_enabled، عدم تجاوز حد الباقة (plan_snapshot.max_media_per_event و max_uploads).
- التحقق من كلمة مرور الفعالية إن وجدت (جلسة تحقق مؤقتة).
- رفع متعدد للصور عبر AJAX/Fetch مع شريط تقدم لكل ملف.
- اختيار الألبوم قبل الرفع (إن وُجدت ألبومات).
- اسم الضيف اختياري (guest_name).
- حفظ الصورة بجودتها الأصلية: لا ضغط، لا تغيير أبعاد، لا إعادة ترميز، لا تحويل صيغة.
- توليد اسم ملف فريد وآمن (UUID) — عدم استخدام الاسم الأصلي في التخزين.
- حفظ الملف في storage/ خارج public، وحفظ البيانات في جدول media بحالة pending.
- رسائل نجاح/فشل واضحة بالعربية.

القواعد الأمنية (التحقق كلها في الخادم):
- الأنواع المسموحة: JPEG, JPG, PNG, GIF, WebP.
- الحد الأقصى لحجم الصورة: 20MB.
- التحقق من: الامتداد + MIME type + Magic Bytes + getimagesize + الحجم.
- منع ملفات PHP وHTML وSVG غير الموثوقة وكل ملف تنفيذي.
- Rate Limiting: 10 صور لكل دقيقة لكل IP.
- CSRF Token، Prepared Statements.
- تسجيل ip_address لكل رفع في media و activity_logs.
```

---

### المهمة 6: معرض الصور العام وLightbox وLive Photo Wall

```text
أنشئ معرضًا عامًا وجدارًا حيًا للفعالية.

المتطلبات:
- صفحة معرض عامة /gallery/{slug} تعرض الصور المقبولة (approved) فقط.
- شبكة صور متجاوبة مع Lazy Loading.
- Lightbox عند النقر مع تنقل بين الصور.
- صفحة Live Wall بملء الشاشة /wall/{slug} محمية برمز المرور live_wall_passcode:
  - تحديث لحظي للصور الجديدة المقبولة عبر Server-Sent Events (SSE) أو Polling كل 5 ثوانٍ (متوافق مع PHP بدون WebSocket).
  - عرض الصور بحركة انسيابية + وضع Slideshow تلقائي.
  - إخفاء أسماء الضيوف في وضع العرض على الشاشة (اختياري).
- عرض الرسائل النصية المقبولة في شريط جانبي على الجدار (إن فُعّل guestbook).

القواعد الأمنية:
- عدم عرض الصور أو الرسائل ذات الحالة pending أو rejected أو deleted أبدًا.
- لا تكشف مسارات التخزين الحقيقية — عرض عبر Controller وسيط يتحقق من الحالة.
- Rate Limiting على صفحات العرض العامة.
- htmlspecialchars لكل بيانات الضيوف المعروضة.
```

---

### المهمة 7: لوحة تحكم المضيف وإدارة الصور والرسائل

```text
أنشئ لوحة تحكم المضيف الكاملة.

المتطلبات:
- إحصائيات كل فعالية: عدد الصور حسب الحالة، عدد الضيوف المرفوعين، عدد الزيارات، مساحة التخزين.
- عرض كل الصور المرفوعة مع فلترة حسب الحالة (pending/approved/rejected/deleted) والألبوم.
- الموافقة على الصور (فردي أو جماعي)، الرفض، الحذف مع نافذة تأكيد.
- عرض ومراجعة رسائل سجل الضيوف (النصية والصوتية) مع نفس آلية الموافقة/الرفض.
- تعديل اسم الضيف المرتبط بصورة.
- إدارة الألبومات: إضافة، تعديل، حذف، إعادة ترتيب.
- سجل النشاط الخاص بالفعالية (آخر العمليات).
- تفعيل/إيقاف: الرفع، سجل الضيوف، الجدار الحي.
- الصور المقبولة تظهر فورًا في المعرض والجدار الحي.

القواعد الأمنية:
- التحقق من ملكية المستخدم للفعالية قبل كل عملية (موافقة/رفض/حذف).
- Prepared Statements، CSRF Token، htmlspecialchars.
- الحذف ينقل الحالة إلى deleted مع إمكانية حذف نهائي للملف من storage/ بعد فترة.
- تسجيل كل عملية موافقة/رفض/حذف في activity_logs مع التفاصيل.
```

---

### المهمة 8: سجل الضيوف (رسائل نصية وصوتية)

```text
أنشئ نظام سجل ضيوف (Guestbook).

المتطلبات:
- في صفحة الرفع، قسم اختياري لإرسال رسالة نصية (حتى 500 حرف) أو رسالة صوتية (حتى 60 ثانية) باسم الضيف.
- تسجيل صوتي مباشر من المتصفح عبر MediaRecorder API (WebM/MP3) أو رفع ملف صوتي مسجل مسبقًا.
- حفظ الرسائل بحالة pending وعرضها للمضيف للمراجعة.
- عرض الرسائل المقبولة في المعرض العام وعلى الجدار الحي.

القواعد الأمنية:
- الأنواع الصوتية المسموحة: WebM, MP3, M4A, OGG — مع التحقق من Magic Bytes و MIME في الخادم.
- الحد الأقصى لحجم الرسالة الصوتية: 10MB.
- htmlspecialchars للنصوص عند العرض.
- Rate Limiting: 5 رسائل لكل دقيقة لكل IP.
- منع رفع أي ملفات تنفيذية بأي امتداد.
- CSRF Token، Prepared Statements، تسجيل ip_address.
```

---

### المهمة 9: التحميل الجماعي ZIP والمهام الخلفية

```text
أنشئ نظام تحميل جماعي للصور.

المتطلبات:
- زر «تحميل الكل» في لوحة المضيف يضع طلبًا في zip_requests بحالة queued.
- Cron Job كل دقيقة يعالج الطلبات:
  - يجمع الصور المقبولة للفعالية في ملف ZIP واحد بأسمائها الأصلية.
  - يحفظ ZIP في storage/ ويحدث الحالة إلى ready مع expires_at بعد 24 ساعة.
  - يرسل بريدًا للمضيف عبر PHPMailer عند الجاهزية مع رابط تحميل موقّت.
- صفحة تحميل تعرض حالة الطلب وروابط التنزيل.
- حذف ملفات ZIP المنتهية صلاحيتها تلقائيًا عبر Cron.

القواعد الأمنية:
- رابط التحميل: Token عشوائي غير قابل للتخمين، صالح 24 ساعة، يتحقق من ملكية المستخدم للفعالية.
- عدم كشف مسار ZIP الحقيقي في public.
- حد أقصى لحجم الأرشيف الواحد (مثلاً 2GB) مع رسالة واضحة عند التجاوز.
- تسجيل إنشاء الطلب واكتماله في activity_logs.
```

---

### المهمة 10: الباقات والمدفوعات

```text
أنشئ نظام باقات ومدفوعات.

المتطلبات:
- عرض صفحة الباقات والأسعار بالعربية.
- دمج بوابة دفع مناسبة للسوق العربي (مثل Moyasar أو Tap): دفع لمرة واحدة للباقات الأساسية/الاحترافية، اشتراك شهري لباقة الأعمال.
- Webhook + تحقق من التوقيع لتأكيد الدفع قبل تفعيل الباقة.
- عند الدفع: إنشاء سجل في payments، وربط الفعالية بخطة plan_snapshot (نسخة JSON من حدود الباقة وقت الشراء بحيث لا تتأثر بتغييرات الباقات لاحقًا).
- ترقية/تجديد الباقة وتنبيه المضيف قبل انتهاء الفعالية أو نفاد الحدود.
- عند بلوغ الحد الأقصى للصور: عرض رسالة ترقية بدل رفض صامت.

القواعد الأمنية:
- عدم الثقة بأي قيمة سعر قادمة من العميل — الأسعار من جدول plans حصرًا.
- التحقق من حالة الدفع من مزود الدفع في الخادم فقط.
- تسجيل كل عملية دفع/فشل/استرداد في activity_logs.
- idempotency: عدم تفعيل الباقة مرتين لنفس عملية الدفع.
```

---

### المهمة 11: دعم الفيديو والتصدير إلى Google Drive (المرحلة المتقدمة)

```text
المهمة 11أ — الفيديو:
- السماح برفع فيديو من الضيوف في الباقات المدفوعة فقط (video_enabled).
- الأنواع المسموحة: MP4, WebM, MOV — الحد الأقصى: دقيقتان، 200MB.
- التحقق من Magic Bytes للفيديو (توقيعات ftyp/box headers) + MIME + getimagesize لا ينطبق — استخدم ffprobe إن توفر أو التحقق من هيكل الحاوية.
- عرض الفيديو في المعرض والجدار الحي عبر وسم video HTML5.
- توليد صورة مصغرة اختيارية (اختياري، ولا يمس الملف الأصلي).

المهمة 11ب — Google Drive:
- ربط حساب المضيف بـ Google Drive عبر OAuth 2.0.
- نسخ كل ملف جديد مقبول تلقائيًا إلى مجلد الفعالية في Drive (الملف الأصلي يبقى على المنصة).
- عرض حالة المزامنة لكل ملف (storage_quota_source).

القواعد الأمنية:
- نفس قواعد أمان الرفع كاملة + فحص Magic Bytes للفيديو.
- تخزين رموز OAuth مشفرة ومنتهية الصلاحية قابلة للتجديد.
- Rate Limiting مشدد على رفع الفيديو: 3 لكل دقيقة لكل IP.
```

---

### المهمة 12: لوحة الأعمال B2B (المرحلة المتقدمة)

```text
أنشئ لوحة حسابات الأعمال (القاعات، منظمو الحفلات، المصورون).

المتطلبات:
- اشتراك شهري بفعاليات غير محدودة ضمن حصة تخزين شهرية (storage_quota_gb).
- هوية القاعة: رفع شعار واختيار لون، يظهر في صفحات الضيوف والمعرض والجدار الحي بدل شعار المنصة.
- تقرير شهري: عدد الفعاليات، الصور، الضيوف، مساحة التخزين (تُرسل بالبريد وPDF).
- فواتير PDF لكل عملية دفع.
- إدارة فريق: دعوة موظفين بصلاحيات محددة (مشاهدة/إدارة) على فعاليات محددة.

القواعد الأمنية:
- التحقق من اشتراك فعال (paid وضمن الدورة) قبل إنشاء فعالية جديدة.
- صلاحيات الموظفين على مستوى الفعالية وليس الحساب كله.
- تسجيل عمليات فريق العمل في activity_logs.
```

---

### المهمة 13: الأمان النهائي والاختبار والإطلاق

```text
أضف طبقة الأمان النهائية واجرِ الاختبارات الشاملة.

المهام:
- مراجعة جميع الاستعلامات: Prepared Statements إلزامي.
- مراجعة جميع المخرجات: htmlspecialchars.
- مراجعة جميع النماذج: CSRF Token.
- مراجعة رفع الملفات: الأنواع والأحجام والتوقيعات في الخادم.
- تعطيل تنفيذ أي سكربتات في storage/ (htaccess/إعدادات الخادم + صلاحيات).
- تفعيل HTTPS إجباريًا + Security Headers (HSTS, X-Frame-Options, CSP...).
- تأمين الجلسات: HttpOnly + Secure + SameSite=Strict.
- Rate Limiting: الدخول، الرفع، الرسائل، صفحات العرض.
- اختبار SQL Injection وXSS وCSRF.
- اختبار رفع ملفات ضارة (PHP مموه كصورة، SVG خبيث، فيديو مموه).
- اختبار Brute Force على الدخول وكلمات مرور الفعاليات.
- اختبار الحمل: 100 ضيف يرفعون في نفس الدقيقة، وتصفح الجدار الحي أثناءه.
- اختبار RTL والتجربة على iPhone وAndroid وiPad والكمبيوتر.
- نسخ احتياطي يومي لقاعدة البيانات والتخزين + اختبار الاستعادة فعليًا.
- صفحات: سياسة الخصوصية، شروط الاستخدام، سياسة احتفاظ بالصور وحذفها، أسئلة شائعة.
- إطلاق تجريبي: 5–10 قاعات/منظمين بالباقة المجانية مقابل ملاحظاتهم.
```

---

## 3. Security Checklist النهائي

- [ ] PDO وPrepared Statements في كل استعلام.
- [ ] htmlspecialchars عند عرض أي بيانات من المستخدم.
- [ ] CSRF Token في كل نموذج.
- [ ] password_hash / password_verify لكلمة المرور وكلمة مرور الفعالية.
- [ ] جلسات آمنة: HttpOnly + Secure + SameSite=Strict.
- [ ] session_regenerate_id(true) بعد الدخول.
- [ ] HTTPS إجباري + Security Headers.
- [ ] Rate Limiting: الدخول (5/دقيقة)، الصور (10/دقيقة)، الفيديو (3/دقيقة)، الرسائل (5/دقيقة).
- [ ] تحقق خادمي كامل من الملفات: امتداد + MIME + Magic Bytes + الحجم + getimagesize.
- [ ] منع PHP/HTML/SVG وكل الملفات التنفيذية.
- [ ] أسماء ملفات عشوائية (UUID) — لا أسماء أصلية في التخزين.
- [ ] الصور في storage/ خارج public + تعطيل التنفيذ داخله.
- [ ] التحقق من ملكية الفعالية قبل أي عملية إدارة.
- [ ] عرض الصور والرسائل عبر Controller وسيط بعد التحقق من الحالة approved.
- [ ] روابط ZIP موقّتة (24 ساعة) بـ Token غير قابل للتخمين.
- [ ] تسجيل كل العمليات الحساسة في activity_logs.
- [ ] نسخ احتياطي يومي مُختبَر الاستعادة.
- [ ] سياسة احتفاظ وحذف تلقائي بعد انتهاء الفعالية.
- [ ] اختبارات: SQLi، XSS، CSRF، رفع ملفات ضارة، Brute Force، حمل متزامن.

---

## 4. تقدير الوقت

| المرحلة | المهام | المدة |
|---|---|---:|
| التأسيس | 1–2 | أسبوع |
| MVP | 3–7 | 6–8 أسابيع |
| مزايا المنافسين | 8–10 | 3–4 أسابيع |
| الأمان والإطلاق | 13 | 2–3 أسابيع |
| **الإصدار الأول القابل للبيع** | **1–10 + 13** | **12–16 أسبوعًا (~3–4 أشهر)** |
| المتقدمة (اختيارية لاحقًا) | 11–12 | 6–8 أسابيع |

---

## 5. التوصية التنفيذية

1. نفّذ المهام 1–10 + 13 كإصدار أول يدخل السوق بعد ~3–4 أشهر.
2. أجّل المهمة 11 (فيديو/Google Drive) والمهمة 12 (B2B) حتى أول 20 عميلًا يدفعون — اعرضهما كميزتين «قريبًا» وقِس الطلب.
3. لا تبدأ التنفيذ قبل: اعتماد اسم نهائي، حجز نطاق، وتحديد بوابة الدفع.
4. ابدأ التسويق من المهمة 10: قاعات أفراح ومنظمو حفلات في مدينتك يستخدمون الباقة المجانية، واطلب شهادة واحدة من كل منهم مقابل اشتراك أعمال.

---

## 6. سجل التنفيذ (Progress Log)

| # | المهمة | الحالة | ملاحظات |
|---|---|---|---|
| 1 | هيكل المشروع والبنية الأساسية | ✅ منجزة | Plain PHP + PDO + Router + Middleware + Views + Storage خارج public |
| 2 | قاعدة البيانات والميجريشنز | ✅ منجزة | 12 migration (001–012) مطبّقة على القاعدة المحلية وعلى الاستضافة |
| 3 | المصادقة وإدارة المستخدمين | ✅ منجزة | تسجيل/دخول/خروج + Rate Limiting + CSRF + activity_logs |
| 4 | الفعاليات والألبومات وQR Code | ✅ منجزة | CRUD + ألبومات + QR PNG + رابط ضيف + plan_snapshot + لوحة تحكم |
| 5 | رفع الصور للضيوف | ✅ منجزة | صفحة `/e/{slug}` + رفع AJAX بشريط تقدم + بوابة كلمة مرور + حصة الباقة |
| 6 | المعرض العام وLightbox وLive Wall | ✅ منجزة | `/gallery/{slug}` + `/wall/{slug}` + SSE + فلترة ألبومات + ترقيم صفحات |
| 7 | لوحة تحكم المضيف وإدارة الصور والرسائل | ✅ منجزة | `/events/{id}/media` + `/events/{id}/messages` + سجل النشاط + إحصائيات + Cron للتنظيف |
| 8 | سجل الضيوف (رسائل نصية وصوتية) | ✅ منجزة | إرسال نص/تسجيل صوتي من صفحة الضيف (MediaRecorder) + تحقق Magic Bytes + 10MB + 5/دقيقة + مراجعة واعتماد |
| 9 | التحميل الجماعي ZIP والمهام الخلفية | ✅ منجزة | طلب من لوحة المضيف + Cron يبني الأرشيف + رابط موقّت 24 ساعة + بريد + تنظيف منتهي |

### مخرجات المهمة 7

- `app/Controllers/GuestMessageReviewController.php` — لوحة مراجعة سجل الضيوف: `index` + `approve`/`reject`/`requeue`/`delete` + `bulk` + `guest` + `audio`.
- `resources/views/events/messages.php` — واجهة الرسائل: تبويبات الحالة، عدّادات، مشغّل صوتي، عمليات جماعية.
- `app/Models/ActivityLog.php` — `forEvent` (آخر العمليات مع استبعاد العمليات عالية التكرار) + `visitCount` + `uploadCount`.
- `app/Models/GuestMessage.php` — `reviewList` / `reviewCount` / `reviewCounts` / `updateStatus` / `updateStatusBulk` / `updateGuestName` / `findForEvent` / `deletedBefore`.
- `app/Models/Media.php` — `BULK_STATUSES` + `updateStatusForEvent` (تحديث الحالة مقيّد بالفعالية).
- `app/Controllers/MediaReviewController.php` — إضافة `delete` (حالة deleted) + السماح بالحذف الجماعي.
- `app/Controllers/EventController.php` — تمرير `visits` / `uploads` / `messages` / `activity` إلى صفحة الفعالية.
- `resources/views/events/show.php` — إحصائيات الزيارات ومحاولات الرفع + رابط سجل الضيوف + لوحة «آخر العمليات».
- `resources/views/events/media.php` — زر «حذف الصورة» + تبويب «محذوفة» + حذف جماعي.
- `resources/views/gallery/index.php` — قسم «سجل الضيوف» في المعرض العام (الرسائل المعتمدة فقط).
- `cron/purge_deleted_media.php` — حذف نهائي لملفات الصور والرسائل المحذوفة (`--days=30`، `--dry-run`).
- تحديث: `routes/web.php`، `app/Controllers/GalleryController.php`.

### اختبارات المهمة 7

- `php /tmp/lahdha_phase7_test.php` → **57/57** (لوحة الرسائل: فلترة، اعتماد/رفض/حذف/استرجاع، عمليات جماعية، تعديل الاسم، الملف الصوتي، CSRF، XSS — عزل بين المستخدمين 403 — حذف الصور فرديًا/جماعيًا واسترجاعها — سجل النشاط والإحصائيات — سكربت Cron).
- اختبار متصفح فعلي (Chrome headless + CDP): لوحة الرسائل (RTL، تبويبات، مشغّل صوتي، أزرار العمليات)، صفحة الفعالية (إحصائيات + «آخر العمليات»)، لوحة الصور (زر الحذف + تبويب المحذوف).
- `phase4` 46/46 · `phase4_security` 22/22 · `phase5` 75/75 · `phase6` 64/64 (بلا انحدار).

### ملاحظات المرحلة 7

- **كل عملية مقيّدة بالملكية**: `Event::findOwned()` + `GuestMessage::findForEvent()` + `Media::updateStatusForEvent()` — لا يمكن المساس برسالة أو صورة من فعالية أخرى حتى لو توفّر المعرّف.
- **الرسائل الصوتية** تُقدَّم عبر `/events/{id}/messages/{messageId}/audio` (Controller وسيط يتحقق من الملكية والحالة) بنوع MIME صحيح (`audio/webm|ogg|mpeg|mp4`) و`Cache-Control: private, no-store` — لا يُكشف مسار التخزين.
- **الحذف على مرحلتين**: الحذف من اللوحة ينقل الحالة إلى `deleted` (يمكن استرجاعه)، و`cron/purge_deleted_media.php` يمسح الملف من `storage/` ويحذف السجل نهائيًا بعد 30 يومًا افتراضيًا (`--days=` للتخصيص، `--dry-run` للمعاينة).
- **سجل النشاط** يعرض آخر 12 عملية مع ترجمة عربية لكل إجراء، مع استبعاد العمليات عالية التكرار (زيارات المعرض/الجدار الحي ومحاولات الرفع) لأنها تُعرض كإحصائيات.
- **العدّادات**: الزيارات = `gallery.view` + `wall.view`، محاولات الرفع = `guest.upload`، محفوظان في `activity_logs` فلا تحتاج جدولًا إضافيًا.
- **ملاحظة for عند النشر**: أضف Cron على الخادم: `17 4 * * * php /home/USER/domains/DOMAIN/public_html/lahdha/cron/purge_deleted_media.php --days=30`.

### مخرجات المهمة 6

- `app/Controllers/GalleryController.php` — المعرض العام: ترقيم صفحات، فلترة بالألبوم، حدّ محاولات.
- `app/Controllers/LiveWallController.php` — الجدار الحي: `show` + `verify` (رمز الدخول) + `stream` (SSE) + `feed` (Polling).
- `app/Services/LiveWallAccessService.php` — جلسة تحقق مؤقتة لرمز الجدار الحي (مخزَّن بـ `password_hash`).
- `app/Models/GuestMessage.php` — رسائل سجل الضيوف المقبولة فقط.
- `app/Models/Media.php` — `approvedList` / `approvedCount` / `approvedAfterId` / `approvedLatest` / `latestApprovedId`.
- `resources/views/gallery/index.php` + `resources/views/wall/index.php` + `resources/views/wall/locked.php`
- `resources/views/layouts/wall.php` (تخطيط ملء الشاشة بلا ترويسة/تذييل) + `resources/views/errors/429.php`
- `public/assets/js/gallery.js` (Lightbox) + `public/assets/js/wall.js` (SSE + Slideshow + سجل الضيوف)
- `database/migrations/012_add_hide_guest_names_to_events.php` — خيار «إخفاء أسماء الضيوف» على الجدار الحي.
- تحديث: `routes/web.php`، `app/Models/Event.php`، `app/Controllers/EventController.php`، `app/helpers.php`، `config/app.php`، `resources/views/events/show.php`، `resources/views/events/form.php`، `public/assets/css/app.css`.

### اختبارات المهمة 6

- `php /tmp/lahdha_phase6_test.php` → **64/64** (المعرض: المقبولة فقط، لا تسريب لمسار التخزين، فلترة ألبومات، ترقيم صفحات، 404/429 — الجدار الحي: بوابة الرمز، CSRF، SSE `text/event-stream` مع `event: media/messages`، Polling بـ `since`، منع الوصول بلا تحقق، إخفاء الأسماء، XSS).
- اختبار متصفح فعلي (Chrome headless + CDP): المعرض على 390×844 (شبكة عمودين) و1280×1600، Lightbox يعمل مع التنقّل والعدّاد والأبعاد، الجدار الحي بملء الشاشة مع السجل الجانبي، وبثّ صور جديدة لحظيًا (العدّاد انتقل 10 → 12 أثناء العرض).
- `php /tmp/lahdha_phase4_test.php` → **46/46** و `php /tmp/lahdha_phase4_security_test.php` → **22/22** و `php /tmp/lahdha_phase5_test.php` → **75/75** (بلا انحدار).

### ملاحظات المرحلة 6

- **لا يُكشف مسار التخزين أبدًا**: المعرض والجدار الحي يعرضان الصور عبر `/media/{id}` فقط، والـ feed/SSE يعيدان `{id, url, width, height, guest, created}`.
- **البث اللحظي**: SSE على `/wall/{slug}/stream` (اتصال واحد ~55 ثانية ثم يعيد العميل الاتصال) مع بديل Polling على `/wall/{slug}/feed` كل 5 ثوانٍ إذا فشل SSE ثلاث مرات. الاستجابة تُرسل بـ `X-Accel-Buffering: no` لتفادي التخزين المؤقت في Nginx/Proxy.
- **رمز الجدار الحي** منفصل عن كلمة مرور الفعالية، ويُخزَّن مشفّرًا (`password_hash`)، والجلسة تحمل علم نجاح التحقق لكل فعالية على حدة (5 محاولات فاشلة/دقيقة).
- **حدود العرض العام**: 120 زيارة/دقيقة لكل IP للمعرض وللجدار الحي → رد 429 بصفحة عربية.
- **إخفاء أسماء الضيوف** خيار مستقل في إعدادات الفعالية (`events.hide_guest_names`): عند تفعيله لا تُرسَل الأسماء إلى المتصفح إطلاقًا (صور ورسائل) ويختفي زر التبديل.
- **JSON**: كل الردود تُرمَّز بـ `JSON_HEX_TAG|AMP|APOS|QUOT` لمنع أي تسريب HTML داخل JSON، و`JSON_UNESCAPED_SLASHES` لإبقاء الروابط مقروءة.
- **ملاحظة for عند النشر**: ترحيل 012 يضيف عمود `events.hide_guest_names` — يجب تشغيل `php database/migrate.php` على الخادم (أو ALTER TABLE يدويًا).

### مخرجات المهمة 5

- `app/Models/Media.php` (create/findApproved/countForEvent/approvedForEvent/updateStatus...)
- `app/Controllers/GuestUploadController.php` (رفع + تحقق كلمة المرور) و `app/Controllers/MediaController.php` (تقديم الوسائط المقبولة)
- `app/Services/GuestAccessService.php` (جلسة تحقق مؤقتة لكل فعالية)
- `public/assets/js/upload.js` (سحب وإفلات + رفع متزامن بشريط تقدم لكل ملف +_messages بالعربية)
- `resources/views/events/guest.php` (إعادة كتابة كاملة: اختيار ألبوم، اسم ضيف، منطقة رفع، بوابة كلمة مرور)
- تحديث: `routes/web.php`، `app/Controllers/PublicEventController.php`، `app/Middleware/CsrfMiddleware.php` (رد JSON لطلبات AJAX)، `app/Services/RateLimiter.php` (تقييد بفعالية)، `app/helpers.php` (`json_response` + `wants_json`)، `config/upload.php`، `resources/views/layouts/main.php` (دعم `$scripts`)

### اختبارات المهمة 5

- `php /tmp/lahdha_phase5_test.php` → **75/75** (رفع ناجح JPEG/PNG/GIF/WebP، رفض PHP/SVG/HTML/نص/فارغ/كبير، UUID + تخزين خارج public، ألبوم معزول، كلمة المرور، الحصة، CSRF، تقديم الوسائط، تحديد المحاولات، العزل بين الفعاليات).
- اختبار متصفح فعلي (Chrome headless): اختيار ملف حقيقي → شريط التقدم 100% → «تم الرفع ✓ بانتظار موافقة المضيف» → سجل جديد في `media` بحالة `pending`.
- `php /tmp/lahdha_phase4_test.php` → **46/46** و `php /tmp/lahdha_phase4_security_test.php` → **22/22** (بلا انحدار).

### ملاحظات المرحلة 5

- **حدّان للتجاوز (Rate Limiting)**: 10 صور ناجحة/دقيقة لكل (IP + فعالية) — `guest.upload`، و30 محاولة خام/دقيقة — `guest.upload_attempt` (تشمل المرفوضة لمنع الإغراق دون حرمان الضيف بسبب ملف خطأ). كلمة مرور الفعالية: 5 محاولات فاشلة/دقيقة — `guest.password_failed`.
- الحصة الفعلية = أصغر قيمة بين `plan_snapshot.max_media_per_event` و `events.max_uploads`، وعند بلوغها تُعرض رسالة ترقية بدل الرفض الصامت.
- الصور المرفوعة بحالة `pending` لا تظهر للعامة إطلاقًا: المسار `/media/{id}` يقدّم `approved` فقط، والملفات خارج `public/` داخل `storage/media/{event_id}/` بأسماء UUID.
- كلمة مرور الفعالية تُخزَّن بـ `password_hash` فقط؛ الجلسة تحمل علم نجاح التحقق لكل فعالية على حدة.
- الملفات تُقدَّم بـ `Content-Disposition` مزدوج (ASCII + `filename*=UTF-8''`) لدعم الأسماء العربية.
- **ملاحظة for عند النشر**: `upload_max_filesize` و `post_max_size` في php.ini يجب أن يكونا ≥ 40M (قيمة XAMPP الحالية 40M) لتقديم 20 ميجابايت للصورة.

### مخرجات المهمة 4

- `app/Models/Event.php`، `app/Models/Album.php`، `app/Models/Plan.php` (+`findById`)
- `app/Services/UploadService.php` (فحص MIME/Magic Bytes + تخزين UUID خارج public)، `app/Services/QrCodeService.php`
- `app/Controllers/EventController.php`، `AlbumController.php`، `PublicEventController.php`، `DashboardController.php`
- `resources/views/events/{index,form,show,delete,guest}.php` + تحديث `dashboard/index.php` و`layouts/main.php`
- `database/migrations/011_widen_live_wall_passcode.php` (توسيع العمود إلى VARCHAR(255) لتخزين hash)

### اختبارات المهمة 4

- `php /tmp/lahdha_phase4_test.php` → **46/46** (تدفق كامل: إنشاء، QR، غلاف، ألبومات، ترتيب، حذف ناعم/نهائي، عزل بين المستخدمين).
- `php /tmp/lahdha_phase4_security_test.php` → **22/22** (رفض PHP/SVG/HTML متنكرة، منع XSS، منع الوصول المباشر لمجلد storage، hash لكلمة المرور ورمز الجدار الحي، slug غير قابل للتخمين، حذف الغلاف القديم عند الاستبدال).

### ملاحظات المرحلة 4

- `endroid/qr-code` مثبَّت بالإصدار v5 (v6 يتطلب PHP ≥ 8.4 بينما الخادم على PHP 8.2.4)، مع `config.platform.php = 8.2.4` في `composer.json`.
- صفحة الضيف `/e/{slug}` معاينة عامة فقط؛ رفع الصور للضيوف هو المهمة 5.
- صور الغلاف تُقدَّم عبر مسار محمي `/events/{id}/cover` — يحتاج الأمر مسار وسائط عام في المهمة 5 حتى يراها الضيف غير المسجل.
- إصلاح: تسجيل `event.purged` في `activity_logs` أصبح بـ `event_id = NULL` (لتجنب تعارض المفتاح الأجنبي بعد الحذف النهائي).

## لوحة السوبر أدمن (مضافة)

- ✅ دخول محمي بـ 2FA (TOTP) + كلمة مرور.
- ✅ نظرة عامة وتنبيهات وصحة النظام.
- ✅ إدارة المستخدمين والفعاليات + انتحال الهوية.
- ✅ مراجعة عامة للصور والرسائل.
- ✅ إدارة الباقات والمدفوعات (يدويًا حتى ربط البوابة).
- ✅ الإعدادات + وضع الصيانة + سجل تدقيق.

## نموذج التصريح (منفّذ)

- ✅ حقول pass_started_at / upload_until / grace_until / purged_at.
- ✅ باقة «تصريح فعالية» 149 ر.س (1000 صورة/10GB).
- ✅ إغلاق الرفع تلقائيًا + 410 بعد فترة السماح.
- ✅ تذكيرات بريد 7/3/1 + حذف مجدول (Cron + رابط ويب محمي).
- ✅ صفحة سياسة الاحتفاظ + عدّاد في لوحة المضيف وصفحة الضيف.
- ⏳ الشراء الذاتي عبر بوابة دفع (المهمة 10).

## الدفع بالتحويل البنكي (منفّذ)

- ✅ صفحة دفع + رمز مرجعي + IBAN (من الإعدادات).
- ✅ رفع إيصال إلزامي (صور/PDF) + رقم عملية + منع التكرار.
- ✅ مهلة 24 ساعة وانتهاء تلقائي.
- ✅ مراجعة إدارية (اعتماد/رفض + بريد) وتفعيل تلقائي للتصريح.
- ✅ فاتورة بسيطة بدون ضريبة (49 ر.س).
- ⏳ إدخال IBAN واسم المستفيد من الإعدادات.

## الشروط وإخلاء المسؤولية (منفّذ)

- ✅ صفحة /terms بنص عربي شامل (12 بندًا).
- ✅ موافقة إلزامية عند الدفع + حفظ الإصدار والوقت وIP.
- ✅ سطر إخلاء في الفاتورة + روابط في الفوتر.

## بانر الكوكيز ومن نحن (منفّذ)

- ✅ بانر كوكيز أساسي مرة واحدة (localStorage + كوكي سنة).
- ✅ صفحة /about مع وسائل تواصل.
- ✅ روابط في الفوتر.

## SEO (منفّذ)

- ✅ وصف/canonical/OG/Twitter + صورة 1200×630.
- ✅ JSON-LD وrobots وsitemap.
- ✅ noindex للصفحات الخاصة + 404/410 مصممة.

## الإشعارات (منفّذ)

- ✅ بريد للإدارة عند طلب دفع جديد.
- ✅ بريد للعميل عند الاعتماد/الرفض.
- ✅ شارات تنبيه في لوحة الإدارة.

## بطاقة QR للطباعة (منفّذ)

- ✅ 3 قوالب بألوان ثابتة (معرض/برنامج/اجتماع).
- ✅ حقول اختيارية ومعاينة حية.
- ✅ تصدير PNG بدقة A4 300dpi + QR منفصل 1200px.
