<?php

declare(strict_types=1);

return [
    // الحد الأقصى لحجم الصورة الواحدة (ميغابايت)
    'max_image_mb' => (int) env('UPLOAD_MAX_IMAGE_MB', 20),

    // الحد الأقصى لحجم صورة الغلاف (ميغابايت)
    'max_cover_mb' => (int) env('UPLOAD_MAX_COVER_MB', 10),

    // الجذر الفعلي لمجلد التخزين — خارج public دائمًا
    'root' => BASE_PATH . '/storage',

    // المجلدات الفرعية داخل التخزين
    'covers' => 'covers',
    'media'  => 'media',
    'audio'  => 'audio',
    'zips'   => 'zips',

    // أقصى عدد صور يرفعه الضيف الواحد في الدقيقة (لكل فعالية ولكل IP)
    'guest_rate_limit' => (int) env('GUEST_UPLOAD_RATE_LIMIT', 10),

    // أقصى عدد محاولات رفع خام في الدقيقة (يشمل المحاولات الفاشلة — منع الإغراق)
    'guest_rate_limit_attempts' => (int) env('GUEST_UPLOAD_RATE_LIMIT_ATTEMPTS', 30),

    // ── سجل الضيوف (رسائل نصية وصوتية) ──
    // الحد الأقصى لحجم الرسالة الصوتية (ميغابايت)
    'max_audio_mb' => (int) env('UPLOAD_MAX_AUDIO_MB', 10),
    // الحد الأقصى لمدة التسجيل بالثواني (يُفرض في المتصفح)
    'max_audio_seconds' => (int) env('GUEST_MESSAGE_MAX_SECONDS', 60),
    // الحد الأقصى لعدد أحرف الرسالة النصية
    'max_message_chars' => (int) env('GUEST_MESSAGE_MAX_CHARS', 500),
    // أقصى عدد رسائل ناجحة لكل دقيقة (لكل IP وفعالية)
    'guest_message_rate_limit' => (int) env('GUEST_MESSAGE_RATE_LIMIT', 5),
    // أقصى عدد محاولات خام لكل دقيقة
    'guest_message_attempts' => (int) env('GUEST_MESSAGE_ATTEMPTS', 10),
    // الأنواع الصوتية المسموحة: MIME => الامتداد المحفوظ
    'audio_allowed' => [
        'audio/webm'  => 'webm',
        'audio/ogg'   => 'ogg',
        'audio/mpeg'  => 'mp3',
        'audio/mp4'   => 'm4a',
        'audio/x-m4a' => 'm4a',
    ],

    // ── إيصالات التحويل البنكي ──
    'receipts' => 'receipts',
    'max_receipt_mb' => (int) env('UPLOAD_MAX_RECEIPT_MB', 5),

    // ── التحميل الجماعي ZIP ──
    // أقصى حجم للأرشيف الواحد (غيغابايت)
    'zip_max_gb' => (int) env('ZIP_MAX_GB', 2),
    // صلاحية رابط التحميل بالساعات
    'zip_expiry_hours' => (int) env('ZIP_EXPIRY_HOURS', 24),

    // أقصى عدد محاولات لكلمة مرور الفعالية في الدقيقة
    'guest_password_attempts' => (int) env('GUEST_PASSWORD_ATTEMPTS', 5),

    // الأنواع المسموحة: MIME => الامتداد المحفوظ
    'allowed' => [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    ],

    // امتدادات إدخال إضافية مقبولة لكل MIME (بخلاف الامتداد المحفوظ أعلاه)
    // مثال: يُقبل الملف .jpeg ويُحفظ باسم .jpg
    'allowed_extensions' => [
        'image/jpeg' => ['jpeg'],
        'image/png'  => [],
        'image/gif'  => [],
        'image/webp' => [],
    ],

    // أقصى مدة صلاحية الفعالية: مجانية = 30 يومًا، مدفوعة = 12 شهرًا
    'free_max_days'  => (int) env('EVENT_FREE_MAX_DAYS', 30),
    'paid_max_days'  => (int) env('EVENT_PAID_MAX_DAYS', 365),
];
