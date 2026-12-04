<?php

declare(strict_types=1);

/**
 * دوال مساعدة عامة — تُحمَّل تلقائيًا عبر Composer autoload files.
 */

if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? null;
        if ($value === null) {
            return $default;
        }
        return match (strtolower((string) $value)) {
            'true' => true,
            'false' => false,
            'null' => null,
            default => $value,
        };
    }
}

if (!function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        static $cache = [];
        $segments = explode('.', $key, 2);
        $file = $segments[0];
        $item = $segments[1] ?? null;

        if (!isset($cache[$file])) {
            $path = BASE_PATH . '/config/' . $file . '.php';
            $cache[$file] = is_file($path) ? require $path : [];
        }

        if ($item === null) {
            return $cache[$file];
        }

        $value = $cache[$file];
        foreach (explode('.', $item) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }
        return $value;
    }
}

if (!function_exists('e')) {
    /** ترميز أي مخرجات HTML لمنع XSS. */
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('base_path')) {
    /**
     * المسار الأساسي للروابط (بدون نهاية) — مثال: /lahdha أو '' على النطاق الجذر.
     *
     * يُشتق من مسار الطلب الفعلي (SCRIPT_NAME) لا من APP_URL، حتى يبقى صحيحًا
     * بعد نقل الموقع من مجلد فرعي إلى نطاق جذري (أو العكس) دون تعديل .env.
     */
    function base_path(): string
    {
        static $base = null;
        if ($base !== null) {
            return $base;
        }

        $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));

        // سطر أوامر (Cron / اختبارات): SCRIPT_NAME هو مسار سكربت وليس مسار موقع
        if (PHP_SAPI !== 'cli' && $script !== '' && str_ends_with($script, '.php')) {
            $dir = rtrim((string) dirname($script), '/');

            // الواجهة الأمامية داخل public/ — لا تظهر في مسار الموقع
            if ($dir === '/public' || $dir === 'public') {
                $dir = '';
            } elseif (str_ends_with($dir, '/public')) {
                $dir = substr($dir, 0, -7);
            }

            if ($dir === '.' || $dir === '/') {
                $dir = '';
            }

            return $base = $dir;
        }

        // لا يوجد طلب ويب (CLI / Cron) — نعود إلى APP_URL
        $path = parse_url((string) config('app.url', ''), PHP_URL_PATH);
        return $base = is_string($path) ? rtrim($path, '/') : '';
    }
}

if (!function_exists('url')) {
    /** رابط كامل داخل التطبيق. */
    function url(string $path = ''): string
    {
        if ($path === '') {
            return base_path() === '' ? '/' : base_path() . '/';
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        return base_path() . '/' . ltrim($path, '/');
    }
}

if (!function_exists('absolute_url')) {
    /**
     * رابط مطلق كامل (النطاق + المسار).
     *
     * ضروري للمواضع التي لا تعمل بالمسار النسبي:
     * رمز QR (المسح بكاميرا الهاتف) وروابط المشاركة ورسائل البريد الإلكتروني.
     *
     * الأفضلية لنطاق الطلب الحالي: رمز QR يجب أن يفتح نفس الموقع الذي
     * يعمل عليه المضيف الآن، حتى لو كان APP_URL قديمًا أو محليًا.
     * ويُستخدم APP_URL فقط في السياقات التي لا يوجد فيها طلب (CLI / Cron / البريد).
     */
    function absolute_url(string $path = ''): string
    {
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        $requestHost = trim((string) ($_SERVER['HTTP_HOST'] ?? ''));

        if ($requestHost !== '') {
            $base = ($secure ? 'https://' : 'http://') . $requestHost . base_path();
        } else {
            $base = rtrim((string) config('app.url', ''), '/');

            if ($base === '') {
                return $path === '' ? '/' : '/' . ltrim($path, '/');
            }
        }

        if ($path === '') {
            return $base . '/';
        }

        return $base . '/' . ltrim($path, '/');
    }
}

if (!function_exists('asset')) {
    /** رابط أصل ثابت. */
    function asset(string $path): string
    {
        $relative = 'assets/' . ltrim($path, '/');
        $url = url($relative);

        // نسخة مبنية على وقت تعديل الملف: تمنع تقديم نسخة قديمة من الـ JS/CSS
        // عبر التخزين المؤقت (Cloudflare/المتصفح) بعد كل نشر.
        $file = BASE_PATH . '/public/' . $relative;
        $version = is_file($file) ? (string) filemtime($file) : '';

        return $version === '' ? $url : $url . '?v=' . $version;
    }
}

if (!function_exists('current_path')) {
    /** مسار الطلب الحالي — يفضّل المعامل __p القادم من .htaccess. */
    function current_path(): string
    {
        if (isset($_GET['__p'])) {
            return '/' . ltrim(rawurldecode((string) $_GET['__p']), '/');
        }

        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $uri = is_string($uri) ? $uri : '/';
        $base = base_path();
        if ($base !== '' && str_starts_with($uri, $base)) {
            $uri = substr($uri, strlen($base));
        }
        return '/' . ltrim($uri, '/');
    }
}

if (!function_exists('redirect')) {
    function redirect(string $path, int $status = 302): never
    {
        header('Location: ' . url($path), true, $status);
        exit;
    }
}

if (!function_exists('view')) {
    function view(string $template, array $data = [], ?string $layout = 'layouts/main'): void
    {
        Lahdha\Core\View::render($template, $data, $layout);
    }
}

if (!function_exists('db')) {
    function db(): PDO
    {
        return Lahdha\Core\Database::connection();
    }
}

if (!function_exists('json_response')) {
    /** رد JSON للطلبات البرمجية (AJAX) مع إيقاف التنفيذ. */
    function json_response(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        exit;
    }
}

if (!function_exists('wants_json')) {
    /** هل الطلب من المتصفح عبر AJAX/JSON؟ */
    function wants_json(): bool
    {
        $accept = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');
        $requestedWith = (string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');

        return str_contains($accept, 'application/json')
            || strcasecmp($requestedWith, 'XMLHttpRequest') === 0
            || str_contains((string) ($_SERVER['HTTP_CONTENT_TYPE'] ?? ''), 'application/json');
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Lahdha\Core\Csrf::token();
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return Lahdha\Core\Csrf::field();
    }
}

if (!function_exists('auth')) {
    function auth(): Lahdha\Core\Auth
    {
        return new Lahdha\Core\Auth();
    }
}

if (!function_exists('guest_token_config')) {
    /**
     * عنصر إعدادات رمز الضيف — يقرأه public/assets/js/guest-token.js.
     *
     * يجب أن يسبق تحميل السكربت في الصفحة.
     */
    function guest_token_config(): string
    {
        return '<script id="lahdha-guest-config" type="application/json"'
            . ' data-cookie="' . e(\Lahdha\Services\GuestTokenService::cookieName()) . '"'
            . ' data-max-age="' . (int) \Lahdha\Services\GuestTokenService::maxAge() . '"'
            . ' data-fingerprint="' . (config('guest.fingerprint_enabled', true) ? '1' : '0') . '"'
            . ' data-salt="' . e((string) config('guest.fingerprint_salt', 'lahdha-guest-v1')) . '">'
            . '</script>';
    }
}

/**
 * رابط واتساب من رقم محلي (05xxxxxxxx → 9665xxxxxxxx).
 */
function whatsapp_url(string $phone, string $text = ''): string
{
    $digits = preg_replace('/\D/', '', $phone) ?? '';

    if (str_starts_with($digits, '0')) {
        $digits = '966' . substr($digits, 1);
    } elseif (str_starts_with($digits, '5') && strlen($digits) === 9) {
        $digits = '966' . $digits;
    }

    $url = 'https://wa.me/' . $digits;

    if ($text !== '') {
        $url .= '?text=' . rawurlencode($text);
    }

    return $url;
}

/**
 * مزايا الباقة المعروضة في الصفحات العامة — ديناميكية من بيانات الباقة.
 *
 * @param array<string, mixed> $plan
 * @return array{icon: string, badge: ?string, features: array<int, string>, limits: array<int, string>, cta: string}
 */
function plan_display(array $plan): array
{
    $code = (string) ($plan['code'] ?? '');
    $maxPhotos = (int) ($plan['max_media_per_event'] ?? 0);
    $maxEvents = (int) ($plan['max_events'] ?? 1);
    $storage = (int) ($plan['storage_quota_gb'] ?? 1);

    $features = [];

    if ($maxEvents > 1) {
        $features[] = 'حتى ' . $maxEvents . ' فعالية';
    } else {
        $features[] = 'فعالية واحدة كاملة';
    }

    $features[] = 'رفع حتى ' . number_format($maxPhotos) . ' صورة بجودة أصلية';

    if (!empty($plan['allow_live_wall'])) {
        $features[] = 'جدار صور حي (Live Wall)';
    }
    if (!empty($plan['allow_guestbook'])) {
        $features[] = 'سجل ضيوف: رسائل نصية وصوتية';
    }

    $features[] = 'تحميل جماعي ZIP لكل الصور';

    if ($code === 'pass') {
        $features[] = 'فترة تحميل ' . \Lahdha\Services\EventLifecycle::graceDays() . ' يومًا بعد الحفل';
        $features[] = 'فترة رفع ' . \Lahdha\Services\EventLifecycle::passDays() . ' أيام (أو حتى 48 ساعة بعد الحفل)';
        $features[] = 'مساحة حتى ' . $storage . 'GB';
        $features[] = 'دعم عبر البريد';
    } else {
        $features[] = 'معرض صور عام + Lightbox';
        $features[] = 'رابط رفع + QR Code';
        $features[] = 'دعم عبر البريد';
    }

    $limits = [];
    if (empty($plan['allow_video'])) {
        $limits[] = 'الصور فقط — بدون فيديو';
    }

    $meta = match ($code) {
        'pass'     => ['icon' => 'fa-crown', 'badge' => 'الأنسب للأعراس', 'cta' => \Lahdha\Core\Auth::check() ? 'اختر فعالية وفعّل التصريح' : 'ابدأ الآن'],
        'free'     => ['icon' => 'fa-seedling', 'badge' => null, 'cta' => 'جرّب مجانًا'],
        'business' => ['icon' => 'fa-building', 'badge' => 'للقاعات', 'cta' => 'تواصل معنا'],
        default    => ['icon' => 'fa-tag', 'badge' => null, 'cta' => 'ابدأ'],
    };

    return [
        'icon'     => $meta['icon'],
        'badge'    => $meta['badge'],
        'features' => $features,
        'limits'   => $limits,
        'cta'      => $meta['cta'],
    ];
}

/**
 * الباقات المعروضة للعامة: التصريح أولًا ثم المجانية.
 *
 * @param array<int, array<string, mixed>> $plans
 * @return array<int, array<string, mixed>>
 */
function public_plans(array $plans): array
{
    $byCode = [];
    foreach ($plans as $plan) {
        $byCode[(string) ($plan['code'] ?? '')] = $plan;
    }

    if (!isset($byCode['pass'])) {
        return $plans;
    }

    $out = [$byCode['pass']];
    if (isset($byCode['free'])) {
        $out[] = $byCode['free'];
    }

    return $out;
}

/** رؤوس كاش عامة للصفحات المتاحة للزوار غير المسجلين (تقلل ضغط PHP/MySQL). */
function public_cache_headers(int $seconds = 120): void
{
    if (headers_sent()) {
        return;
    }

    if (\Lahdha\Core\Session::hasCookie() || \Lahdha\Core\Auth::id() !== null) {
        return;
    }

    header('Cache-Control: public, max-age=0, s-maxage=' . max(30, $seconds));
    header('X-Lahdha-Cache: public');
}
