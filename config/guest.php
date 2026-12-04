<?php

declare(strict_types=1);

return [
    // كوكي رمز الضيف الدائم — اسم الكوكي
    'token_cookie' => env('GUEST_TOKEN_COOKIE', 'lahdha_guest'),

    // عمر كوكي رمز الضيف بالثواني (سنة افتراضيًا)
    'token_max_age' => (int) env('GUEST_TOKEN_MAX_AGE', 31536000),

    // بصمة الجهاز — بديل عند تعذّر التخزين المحلي (تصفّح خاص/سياسة متشددة)
    'fingerprint_enabled' => filter_var(env('GUEST_FINGERPRINT_ENABLED', true), FILTER_VALIDATE_BOOL),

    // ملح يُضاف قبل التجزئة — يمنع بناء جداول تجميع مسبق لبصمات خام
    'fingerprint_salt' => (string) env('GUEST_FINGERPRINT_SALT', 'lahdha-guest-v1'),
];
