<?php
/**
 * تخطيط لوحة السوبر أدمن.
 *
 * @var string $content
 * @var string $pageTitle
 * @var string $adminActive
 */
$pageTitle = $pageTitle ?? 'لوحة الإدارة';
$adminActive = $adminActive ?? '';
$admin = \Lahdha\Models\User::find((int) \Lahdha\Core\Session::get('admin_id'));
$adminName = $admin['name'] ?? $admin['email'] ?? 'مدير';

$badges = ['payments' => 0, 'moderation' => 0];
try {
    $pdo = \Lahdha\Core\Database::connection();
    $badges['payments'] = (int) $pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'pending' AND receipt_path IS NOT NULL")->fetchColumn();
    $badges['moderation'] = (int) $pdo->query("SELECT COUNT(*) FROM media WHERE status = 'pending'")->fetchColumn()
        + (int) $pdo->query("SELECT COUNT(*) FROM guest_messages WHERE status = 'pending'")->fetchColumn();
} catch (\Throwable) {
    // قاعدة البيانات غير متاحة — بلا شارات
}

$nav = [
    'dashboard'  => ['/admin', 'fa-gauge', 'نظرة عامة'],
    'users'      => ['/admin/users', 'fa-users', 'المستخدمون'],
    'events'     => ['/admin/events', 'fa-calendar-check', 'الفعاليات'],
    'moderation' => ['/admin/moderation', 'fa-shield-halved', 'المراجعة العامة'],
    'plans'      => ['/admin/plans', 'fa-layer-group', 'الباقات'],
    'payments'   => ['/admin/payments', 'fa-credit-card', 'المدفوعات'],
    'settings'   => ['/admin/settings', 'fa-gear', 'الإعدادات'],
    'audit'      => ['/admin/audit', 'fa-clipboard-list', 'سجل التدقيق'],
    'dmarc'      => ['/admin/dmarc', 'fa-envelope-open-text', 'تقارير DMARC'],
];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="preload" href="<?= url('assets/fonts/cairo-arabic.woff2') ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= asset('css/fonts.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/icons.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/tailwind.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="font-sans bg-gray-50 text-gray-900 antialiased min-h-screen">
<div class="flex min-h-screen">

    <!-- الشريط الجانبي -->
    <aside class="w-64 shrink-0 bg-gray-900 text-gray-300 hidden lg:flex flex-col">
        <div class="h-16 flex items-center gap-2 px-5 border-b border-white/10">
            <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 text-white flex items-center justify-center">
                <i class="fa-solid fa-camera-retro"></i>
            </span>
            <div>
                <p class="text-white font-extrabold leading-4">لحظة</p>
                <p class="text-[10px] text-gray-400">لوحة السوبر أدمن</p>
            </div>
        </div>

        <nav class="p-3 space-y-1 flex-1 overflow-y-auto">
            <?php foreach ($nav as $key => [$href, $icon, $label]): ?>
                <a href="<?= url($href) ?>"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition
                   <?= $adminActive === $key ? 'bg-brand-600 text-white shadow' : 'hover:bg-white/5 hover:text-white' ?>">
                    <i class="fa-solid <?= $icon ?> w-4 text-center"></i>
                    <?= e($label) ?>
                    <?php if (($badges[$key] ?? 0) > 0): ?>
                        <span class="mr-auto min-w-5 h-5 px-1.5 rounded-full bg-brand-500 text-white text-[10px] font-bold flex items-center justify-center"><?= (int) $badges[$key] ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="p-3 border-t border-white/10 space-y-1">
            <a href="<?= url('/') ?>" target="_blank" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm hover:bg-white/5">
                <i class="fa-solid fa-arrow-up-right-from-square w-4 text-center"></i> فتح الموقع
            </a>
            <a href="<?= url('/admin/password') ?>" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm hover:bg-white/5">
                <i class="fa-solid fa-key w-4 text-center"></i> كلمة المرور
            </a>
            <form method="post" action="<?= url('/admin/logout') ?>">
                <?= csrf_field() ?>
                <button type="submit" class="w-full flex items-center gap-3 px-3 py-2 rounded-xl text-sm hover:bg-red-500/10 hover:text-red-300 transition">
                    <i class="fa-solid fa-right-from-bracket w-4 text-center"></i> تسجيل الخروج
                </button>
            </form>
        </div>
    </aside>

    <!-- المحتوى -->
    <div class="flex-1 min-w-0 flex flex-col">
        <header class="h-16 bg-white border-b border-gray-100 flex items-center justify-between px-4 sm:px-6 sticky top-0 z-40">
            <div class="flex items-center gap-2">
                <button type="button" id="admin-menu-btn" aria-label="القائمة"
                        class="lg:hidden w-9 h-9 rounded-xl bg-gray-100 text-gray-700 flex items-center justify-center">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <a href="<?= url('/admin') ?>" class="lg:hidden w-9 h-9 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center">
                    <i class="fa-solid fa-camera-retro"></i>
                </a>
                <h1 class="font-extrabold text-gray-900 text-sm sm:text-base"><?= e($pageTitle) ?></h1>
            </div>

            <div class="flex items-center gap-3">
                <span class="hidden sm:inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-gray-50 text-xs font-bold text-gray-500">
                    <i class="fa-solid fa-user-shield"></i> <?= e((string) $adminName) ?>
                </span>
                <a href="<?= url('/') ?>" class="text-gray-400 hover:text-brand-600 transition" title="الموقع">
                    <i class="fa-solid fa-house"></i>
                </a>
            </div>
        </header>

        <!-- قائمة الجوال (Hamburger) -->
        <div id="admin-menu" class="hidden lg:hidden bg-white border-b border-gray-100 shadow-sm">
            <nav class="p-3 grid grid-cols-2 gap-1.5">
                <?php foreach ($nav as $key => [$href, $icon, $label]): ?>
                    <a href="<?= url($href) ?>"
                       class="flex items-center gap-2 px-3 py-2.5 rounded-xl text-xs font-bold transition
                       <?= $adminActive === $key ? 'bg-brand-600 text-white' : 'bg-gray-50 text-gray-700' ?>">
                        <i class="fa-solid <?= $icon ?> w-4 text-center"></i> <?= e($label) ?>
                        <?php if (($badges[$key] ?? 0) > 0): ?>
                            <span class="min-w-5 h-5 px-1.5 rounded-full bg-brand-500 text-white text-[10px] font-bold flex items-center justify-center"><?= (int) $badges[$key] ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
                <a href="<?= url('/admin/password') ?>" class="flex items-center gap-2 px-3 py-2.5 rounded-xl text-xs font-bold bg-gray-50 text-gray-700">
                    <i class="fa-solid fa-key w-4 text-center"></i> كلمة المرور
                </a>
                <form method="post" action="<?= url('/admin/logout') ?>" class="contents">
                    <?= csrf_field() ?>
                    <button type="submit" class="flex items-center gap-2 px-3 py-2.5 rounded-xl text-xs font-bold bg-red-50 text-red-600">
                        <i class="fa-solid fa-right-from-bracket w-4 text-center"></i> تسجيل الخروج
                    </button>
                </form>
            </nav>
        </div>



        <main class="p-4 sm:p-6 flex-1"><?= $content ?></main>

        <footer class="px-6 py-4 text-center text-[11px] text-gray-400">
            لوحة إدارة لحظة — كل الإجراءات الحساسة تُسجَّل في سجل التدقيق.
        </footer>
    </div>
</div>
<script>
    (function () {
        var btn = document.getElementById('admin-menu-btn');
        var menu = document.getElementById('admin-menu');
        if (!btn || !menu) return;
        btn.addEventListener('click', function () {
            menu.classList.toggle('hidden');
        });
    })();
</script>
</body>
</html>
