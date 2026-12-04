<?php
/**
 * @var string $content
 * @var string $pageTitle
 * @var string $active
 */
$pageTitle = $pageTitle ?? 'لحظة — اجمع صور ضيوفك في لحظة واحدة';
$active = $active ?? 'home';

$currentPath = current_path();
$isPrivatePage = (bool) preg_match('#^/(admin|dashboard|events|e/|gallery|wall|checkout|downloads|payments|media|login|register|verify-email|reset-password|forgot-password|cron)#', $currentPath);
$metaDescription = $metaDescription ?? 'لحظة — منصة عربية لجمع صور ضيوف الفعاليات عبر رابط واحد أو QR Code، بجودة أصلية، مع جدار حي وسجل ضيوف وأرشيف ZIP.';
$canonical = $canonical ?? absolute_url($currentPath);
$ogImage = $ogImage ?? absolute_url('/assets/images/og-cover.png');
$robotsContent = ($noindex ?? $isPrivatePage) ? 'noindex, nofollow' : 'index, follow, max-image-preview:large';
$siteName = 'لحظة';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($metaDescription) ?>">
    <meta name="robots" content="<?= e($robotsContent) ?>">
    <link rel="canonical" href="<?= e($canonical) ?>">
    <meta name="theme-color" content="#bf3560">
    <link rel="icon" type="image/svg+xml" href="<?= url('favicon.svg') ?>">
    <link rel="apple-touch-icon" href="<?= url('assets/images/og-cover.png') ?>">

    <meta property="og:locale" content="ar_SA">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?= e($siteName) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($metaDescription) ?>">
    <meta property="og:url" content="<?= e($canonical) ?>">
    <meta property="og:image" content="<?= e($ogImage) ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($pageTitle) ?>">
    <meta name="twitter:description" content="<?= e($metaDescription) ?>">
    <meta name="twitter:image" content="<?= e($ogImage) ?>">
    <link rel="preload" href="<?= url('assets/fonts/cairo-arabic.woff2') ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= asset('css/fonts.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/icons.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/tailwind.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <?php if ($active === 'home'): ?>
    <script type="application/ld+json">
    <?= json_encode([
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Organization',
                'name' => 'لحظة',
                'url' => absolute_url('/'),
                'logo' => absolute_url('/assets/images/og-cover.png'),
            ],
            [
                '@type' => 'WebSite',
                'name' => 'لحظة',
                'url' => absolute_url('/'),
                'inLanguage' => 'ar',
            ],
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>
    </script>
    <?php endif; ?>
</head>
<body class="font-sans bg-white text-gray-900 antialiased min-h-screen flex flex-col">
<?php if ((\Lahdha\Core\Session::hasCookie() || session_status() === PHP_SESSION_ACTIVE) && \Lahdha\Core\Session::get('impersonator_id') !== null): ?>
<div class="bg-amber-500 text-white text-xs font-bold">
    <div class="container mx-auto px-4 py-2 flex items-center justify-between gap-3">
        <span><i class="fa-solid fa-user-secret ml-1"></i> أنت تستعرض الموقع كهوية: <?= e((string) \Lahdha\Core\Session::get('impersonated_email', 'مستخدم')) ?></span>
        <form method="post" action="<?= url('/admin/impersonate/stop') ?>">
            <?= csrf_field() ?>
            <button type="submit" class="px-3 py-1.5 rounded-lg bg-white/20 hover:bg-white/30 transition">العودة إلى الإدارة</button>
        </form>
    </div>
</div>
<?php endif; ?>


<header class="sticky top-0 z-50 bg-white/90 backdrop-blur border-b border-gray-100">
    <div class="container mx-auto px-4 h-16 flex items-center justify-between">
        <a href="<?= url('/') ?>" class="flex items-center gap-2">
            <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 text-white flex items-center justify-center text-lg shadow-sm">
                <i class="fa-solid fa-camera-retro"></i>
            </span>
            <span class="text-xl font-extrabold text-brand-700">لحظة</span>
        </a>

        <nav class="hidden md:flex items-center gap-6 text-sm font-semibold text-gray-600">
            <a href="<?= url('/') ?>" class="hover:text-brand-600 transition <?= ($active ?? '') === 'home' ? 'text-brand-600' : '' ?>">الرئيسية</a>
            <a href="<?= url('/plans') ?>" class="hover:text-brand-600 transition <?= ($active ?? '') === 'plans' ? 'text-brand-600' : '' ?>">الباقات</a>
            <?php if (\Lahdha\Core\Auth::check()): ?>
                <a href="<?= url('/events') ?>" class="hover:text-brand-600 transition <?= ($active ?? '') === 'events' ? 'text-brand-600' : '' ?>">فعالياتي</a>
                <a href="<?= url('/dashboard') ?>" class="hover:text-brand-600 transition <?= ($active ?? '') === 'dashboard' ? 'text-brand-600' : '' ?>">لوحة التحكم</a>
            <?php endif; ?>
        </nav>

        <div class="flex items-center gap-2">
            <?php if (\Lahdha\Core\Auth::check()): ?>
                <a href="<?= url('/dashboard') ?>" class="hidden sm:inline-flex px-4 py-2 text-sm font-semibold text-brand-700 hover:bg-brand-50 rounded-lg transition">
                    <i class="fa-solid fa-gauge ml-1"></i> لوحة التحكم
                </a>
                <form method="post" action="<?= url('/logout') ?>" class="inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="px-4 py-2 text-sm font-bold text-gray-600 hover:bg-gray-100 rounded-lg transition">
                        <i class="fa-solid fa-right-from-bracket ml-1"></i> خروج
                    </button>
                </form>
            <?php else: ?>
                <a href="<?= url('/login') ?>" class="hidden sm:inline-flex px-4 py-2 text-sm font-semibold text-brand-700 hover:bg-brand-50 rounded-lg transition">
                    تسجيل الدخول
                </a>
                <a href="<?= url('/register') ?>" class="inline-flex px-4 py-2 text-sm font-bold text-white bg-brand-600 hover:bg-brand-700 rounded-lg shadow-sm transition">
                    ابدأ مجانًا
                </a>
            <?php endif; ?>
            <button id="mobile-menu-btn" class="md:hidden w-9 h-9 flex items-center justify-center text-gray-600" aria-label="القائمة">
                <i class="fa-solid fa-bars text-lg"></i>
            </button>
        </div>
    </div>

    <div id="mobile-menu" class="hidden md:hidden border-t border-gray-100 bg-white">
        <nav class="container mx-auto px-4 py-3 flex flex-col gap-1 text-sm font-semibold text-gray-700">
            <a href="<?= url('/') ?>" class="py-2 px-3 rounded-lg hover:bg-brand-50">الرئيسية</a>
            <a href="<?= url('/plans') ?>" class="py-2 px-3 rounded-lg hover:bg-brand-50">الباقات</a>
            <?php if (\Lahdha\Core\Auth::check()): ?>
                <a href="<?= url('/events') ?>" class="py-2 px-3 rounded-lg hover:bg-brand-50">فعالياتي</a>
                <a href="<?= url('/dashboard') ?>" class="py-2 px-3 rounded-lg hover:bg-brand-50 text-brand-700">لوحة التحكم</a>
                <form method="post" action="<?= url('/logout') ?>" class="mt-1">
                    <?= csrf_field() ?>
                    <button type="submit" class="w-full text-right py-2 px-3 rounded-lg hover:bg-brand-50 text-gray-600">
                        تسجيل الخروج
                    </button>
                </form>
            <?php else: ?>
                <a href="<?= url('/login') ?>" class="py-2 px-3 rounded-lg hover:bg-brand-50">تسجيل الدخول</a>
                <a href="<?= url('/register') ?>" class="py-2 px-3 rounded-lg hover:bg-brand-50 text-brand-700">ابدأ مجانًا</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="flex-1">
    <?php
    $hasSession = \Lahdha\Core\Session::hasCookie() || session_status() === PHP_SESSION_ACTIVE;
    $flashSuccess = $hasSession ? \Lahdha\Core\Session::pullFlash('success') : null;
    $flashError = $hasSession ? \Lahdha\Core\Session::pullFlash('error') : null;
    ?>
    <?php if ($flashSuccess !== null): ?>
        <div class="container mx-auto px-4 pt-4">
            <div class="rounded-xl bg-green-50 border border-green-200 text-green-800 text-sm p-4 flex items-center gap-2">
                <i class="fa-solid fa-circle-check"></i>
                <span><?= e($flashSuccess) ?></span>
            </div>
        </div>
    <?php endif; ?>
    <?php if ($flashError !== null): ?>
        <div class="container mx-auto px-4 pt-4">
            <div class="rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm p-4 flex items-center gap-2">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span><?= e($flashError) ?></span>
            </div>
        </div>
    <?php endif; ?>

    <?= $content ?>
</main>

<footer class="bg-gray-950 text-gray-300 mt-auto">
    <div class="container mx-auto px-4 py-12 grid gap-10 md:grid-cols-3">
        <div>
            <div class="flex items-center gap-2 mb-3">
                <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 text-white flex items-center justify-center">
                    <i class="fa-solid fa-camera-retro"></i>
                </span>
                <span class="text-xl font-extrabold text-white">لحظة</span>
            </div>
            <p class="text-sm leading-7 text-gray-400">
                منصة عربية لجمع صور وفيديوهات ضيوف فعاليتك عبر رابط واحد أو QR Code — بدون تطبيق وبدون حساب، وبجودة الصورة الأصلية.
            </p>
            <?php $wa = \Lahdha\Services\Settings::get('whatsapp', ''); ?>
            <?php if ($wa !== ''): ?>
                <a href="<?= e(whatsapp_url($wa, 'مرحبًا، أريد الاستفسار عن تصريح فعالية')) ?>" target="_blank" rel="noopener"
                   class="inline-flex items-center gap-2 mt-4 px-4 py-2 rounded-xl bg-green-500/10 text-green-400 text-xs font-bold hover:bg-green-500/20 transition">
                    <i class="fa-brands fa-whatsapp text-base"></i> واتساب: <?= e($wa) ?>
                </a>
            <?php endif; ?>
        </div>
        <div>
            <h4 class="text-white font-bold mb-4">روابط سريعة</h4>
            <ul class="space-y-2 text-sm">
                <li><a href="<?= url('/') ?>" class="hover:text-white transition">الرئيسية</a></li>
                <li><a href="<?= url('/plans') ?>" class="hover:text-white transition">الباقات والأسعار</a></li>
                <li><a href="<?= url('/about') ?>" class="hover:text-white transition">من نحن</a></li>
                <li><a href="#" class="hover:text-white transition">تسجيل الدخول</a></li>
            </ul>
        </div>
        <div>
            <h4 class="text-white font-bold mb-4">قانوني</h4>
            <ul class="space-y-2 text-sm">
                <li><a href="<?= url('/retention') ?>" class="hover:text-white transition">سياسة الاحتفاظ بالصور</a></li>
                <li><a href="<?= url('/privacy') ?>" class="hover:text-white transition">سياسة الخصوصية</a></li>
                <li><a href="<?= url('/terms') ?>" class="hover:text-white transition">الشروط وإخلاء المسؤولية</a></li>
                <li><a href="<?= url('/refund') ?>" class="hover:text-white transition">سياسة الاسترجاع</a></li>
                <li><a href="#" class="hover:text-white transition">الأسئلة الشائعة</a></li>
            </ul>
        </div>
    </div>
    <div class="border-t border-gray-800">
        <div class="container mx-auto px-4 py-4 text-xs text-gray-500 flex flex-col sm:flex-row items-center justify-between gap-2">
            <span>© <?= date('Y') ?> لحظة — جميع الحقوق محفوظة.</span>
            <span>صُنع بحب للمحتوى العربي</span>
        </div>
    </div>
</footer>

<script src="<?= asset('js/app.js') ?>"></script>
<?php if (!empty($scripts) && is_array($scripts)): ?>
    <?php foreach ($scripts as $script): ?>
        <script src="<?= asset('js/' . ltrim((string) $script, '/')) ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>
<!-- بانر الكوكيز -->
<div id="cookie-banner" class="hidden fixed bottom-0 inset-x-0 z-[70] p-3 sm:p-4">
    <div class="container mx-auto max-w-4xl bg-white border border-gray-100 shadow-2xl rounded-2xl p-4 sm:flex sm:items-center gap-4">
        <p class="text-[11px] text-gray-600 leading-6 flex-1">
            نستخدم كوكيز أساسية فقط لتشغيل الموقع (تسجيل الدخول وتذكّر هوية الضيف) — بلا كوكيز إعلانية أو تتبّع.
            <a href="<?= url('/privacy') ?>" class="text-brand-600 font-bold underline">سياسة الخصوصية</a>
        </p>
        <div class="flex items-center gap-2 mt-3 sm:mt-0 shrink-0">
            <a href="<?= url('/privacy') ?>" class="px-3 py-2 rounded-xl border border-gray-200 text-gray-600 text-[11px] font-bold">تفاصيل</a>
            <button type="button" data-cookie-accept class="px-5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-[11px] font-bold transition">موافق</button>
        </div>
    </div>
</div>
<script src="<?= asset('js/cookie-consent.js') ?>" defer></script>
</body>
</html>
