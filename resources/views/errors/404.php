<?php
/** @var string $pageTitle @var string|null $message */
$pageTitle = $pageTitle ?? 'الصفحة غير موجودة — لحظة';
$message = $message ?? 'يبدو أن هذه اللحظة ضاعت… ربما تم حذف الفعالية أو تغيّر الرابط.';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($pageTitle) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= url('favicon.svg') ?>">
    <link rel="stylesheet" href="<?= asset('css/fonts.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/icons.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/tailwind.css') ?>">
</head>
<body class="font-sans bg-gray-50 text-gray-900 min-h-screen flex flex-col">
    <header class="bg-white border-b border-gray-100">
        <div class="container mx-auto px-4 h-16 flex items-center justify-between">
            <a href="<?= url('/') ?>" class="flex items-center gap-2">
                <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 text-white flex items-center justify-center"><i class="fa-solid fa-camera-retro"></i></span>
                <span class="text-xl font-extrabold text-brand-700">لحظة</span>
            </a>
            <a href="<?= url('/plans') ?>" class="text-xs font-bold text-gray-500 hover:text-brand-600">الباقات</a>
        </div>
    </header>

    <main class="flex-1 flex items-center justify-center px-4 py-16">
        <div class="text-center max-w-md">
            <div class="text-6xl mb-6">🌙</div>
            <h1 class="text-3xl font-extrabold mb-3">404 — الصفحة غير موجودة</h1>
            <p class="text-gray-500 leading-8 mb-8"><?= e($message) ?></p>
            <div class="flex flex-wrap justify-center gap-2">
                <a href="<?= url('/') ?>" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-sm font-bold transition">
                    <i class="fa-solid fa-house"></i> الرئيسية
                </a>
                <a href="<?= url('/plans') ?>" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl border border-gray-200 text-gray-600 text-sm font-bold hover:bg-white transition">الباقات</a>
            </div>
        </div>
    </main>
</body>
</html>
