<?php

declare(strict_types=1);

return [
    'name'     => env('APP_NAME', 'لحظة'),
    'env'      => env('APP_ENV', 'production'),
    'url'      => rtrim(env('APP_URL', 'http://localhost/lahdha'), '/'),
    'debug'    => filter_var(env('APP_DEBUG', false), FILTER_VALIDATE_BOOL),
    'timezone' => env('APP_TIMEZONE', 'Asia/Riyadh'),
    'locale'   => env('APP_LOCALE', 'ar'),

    'session' => [
        'name'     => env('SESSION_NAME', 'lahdha_session'),
        'lifetime' => (int) env('SESSION_LIFETIME', 7200),
    ],

    // صفحات العرض العام (المعرض والجدار الحي)
    'public' => [
        // أقصى عدد زيارات صفحة المعرض في الدقيقة لكل IP
        'gallery_rate_limit' => (int) env('GALLERY_RATE_LIMIT', 120),
        // أقصى عدد زيارات صفحة الجدار الحي في الدقيقة لكل IP
        'wall_rate_limit'    => (int) env('WALL_RATE_LIMIT', 120),
        // أقصى عدد محاولات لرمز الجدار الحي في الدقيقة لكل IP
        'wall_passcode_attempts' => (int) env('WALL_PASSCODE_ATTEMPTS', 5),
        // مدة اتصال SSE الواحدة بالثواني (يعيد العميل الاتصال بعدها)
        // قصيرة عمدًا: كل بثّ يحجز عاملاً واتصال قاعدة بيانات
        'wall_stream_seconds' => (int) env('WALL_STREAM_SECONDS', 20),
        // الفاصل بين استعلامات البث (ثوانٍ)
        'wall_stream_interval' => (int) env('WALL_STREAM_INTERVAL', 4),
        // أقصى عدد فتحات بثّ لكل IP في الدقيقة (كل شاشة تعيد الاتصال كل ~20 ثانية)
        'wall_stream_open_limit' => (int) env('WALL_STREAM_OPEN_LIMIT', 6),
        // عدد الصور في صفحة المعرض الواحدة
        'gallery_page_size' => (int) env('GALLERY_PAGE_SIZE', 48),
        // أقصى عدد صور في ردّ الجدار الحي الواحد
        'wall_batch_size' => (int) env('WALL_BATCH_SIZE', 20),
    ],

    // إصدار الشروط وإخلاء المسؤولية (يُحفظ مع كل دفعة)
    'terms_version' => env('TERMS_VERSION', '1.0'),

    // بريد الموقع: تُقرأ القيم من جدول settings أولًا، وهذه هي القيم الافتراضية
    'support_email' => env('SUPPORT_EMAIL', 'support@lahzaah.com'),
    'notify_email'  => env('NOTIFY_EMAIL', 'admin@lahzaah.com'),

    // إشعارات واتساب (اختياري)
    'whatsapp' => [
        'provider'      => (string) env('WHATSAPP_PROVIDER', 'none'), // none | callmebot | meta
        'admin'         => (string) env('WHATSAPP_ADMIN', '0507949591'),
        'callmebot_key' => (string) env('CALLMEBOT_APIKEY', ''),
        'meta_token'    => (string) env('META_WA_TOKEN', ''),
        'meta_phone_id' => (string) env('META_PHONE_ID', ''),
        'meta_template' => (string) env('META_TEMPLATE', ''),
        'meta_lang'     => (string) env('META_TEMPLATE_LANG', 'ar'),
    ],

    // جلب تقارير DMARC من صندوق البريد
    'dmarc' => [
        'imap_host'    => (string) env('DMARC_IMAP_HOST', 'imap.titan.email'),
        'imap_port'    => (int) env('DMARC_IMAP_PORT', 993),
        'imap_user'    => (string) env('DMARC_IMAP_USER', ''),
        'imap_pass'    => (string) env('DMARC_IMAP_PASS', ''),
        'imap_mailbox' => (string) env('DMARC_IMAP_MAILBOX', 'INBOX'),
    ],

    // حماية الرفع من استنزاف اتصالات قاعدة البيانات
    'concurrency' => [
        'max_uploads' => (int) env('MAX_CONCURRENT_UPLOADS', 12),
        'upload_wait_ms' => (int) env('UPLOAD_GATE_WAIT_MS', 1500),
        'max_dynamic' => (int) env('MAX_CONCURRENT_DYNAMIC', 18),
        'dynamic_wait_ms' => (int) env('DYNAMIC_GATE_WAIT_MS', 1200),
    ],

    'mail' => [
        'host' => env('MAIL_HOST', 'smtp.titan.email'),
        'port' => (int) env('MAIL_PORT', 465),
        // ssl (465) أو tls (587) أو none
        'encryption' => (string) env('MAIL_ENCRYPTION', 'ssl'),
        'timeout' => (int) env('MAIL_TIMEOUT', 20),
        'user' => env('MAIL_USER', ''),
        'pass' => env('MAIL_PASS', ''),
        'from' => [
            'address' => env('MAIL_FROM_ADDRESS', 'admin@lahzaah.com'),
            'name'    => env('MAIL_FROM_NAME', 'لحظة'),
        ],
        // الردود تذهب إلى الدعم لا إلى صندوق الإدارة
        'reply_to' => [
            'address' => env('MAIL_REPLY_TO_ADDRESS', 'support@lahzaah.com'),
            'name'    => env('MAIL_REPLY_TO_NAME', 'دعم لحظة'),
        ],

        // توقيع DKIM (يرفع موثوقية التسليم)
        'dkim' => [
            'domain'     => (string) env('DKIM_DOMAIN', ''),
            'selector'   => (string) env('DKIM_SELECTOR', 'lahdha'),
            'private'    => (string) env('DKIM_PRIVATE_KEY', ''),
            'passphrase' => (string) env('DKIM_PASSPHRASE', ''),
        ],
    ],
];
