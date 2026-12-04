<?php /** @var string|null $error */ $error = $error ?? null; ?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'دخول الإدارة') ?></title>
    <link rel="stylesheet" href="<?= asset('css/fonts.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/icons.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/tailwind.css') ?>">
    <style>
        input:-webkit-autofill, input:-webkit-autofill:hover, input:-webkit-autofill:focus {
            -webkit-text-fill-color: #fff !important;
            -webkit-box-shadow: 0 0 0 1000px #030712 inset !important;
            transition: background-color 9999s ease-in-out 0s;
        }
    </style>
</head>
<body class="font-sans bg-gray-950 text-gray-100 min-h-screen flex items-center justify-center p-4">
<div class="w-full max-w-md">
    <div class="text-center mb-8">
        <div class="w-14 h-14 mx-auto rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 flex items-center justify-center text-2xl text-white shadow-lg">
            <i class="fa-solid fa-camera-retro"></i>
        </div>
        <h1 class="mt-4 text-2xl font-extrabold">لوحة السوبر أدمن</h1>
        <p class="text-gray-400 text-xs mt-1">دخول محمي بالتحقق بخطوتين</p>
    </div>

    <form method="post" action="<?= url('/admin/login') ?>" class="bg-gray-900 border border-white/10 rounded-2xl p-6 space-y-4">
        <?= csrf_field() ?>
        <?php if ($error): ?>
            <div class="rounded-xl bg-red-500/10 border border-red-500/20 text-red-300 text-xs font-bold p-3"><?= e($error) ?></div>
        <?php endif; ?>
        <div>
            <label class="block text-xs font-bold text-gray-400 mb-1.5">البريد الإلكتروني</label>
            <input type="email" name="email" required autofocus class="w-full rounded-xl bg-gray-950 border border-white/10 px-4 py-3 text-sm text-white placeholder-gray-500 focus:border-brand-500 focus:outline-none">
        </div>
        <div>
            <label class="block text-xs font-bold text-gray-400 mb-1.5">كلمة المرور</label>
            <input type="password" name="password" required class="w-full rounded-xl bg-gray-950 border border-white/10 px-4 py-3 text-sm text-white placeholder-gray-500 focus:border-brand-500 focus:outline-none">
        </div>
        <button type="submit" class="w-full rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-sm py-3 transition">متابعة</button>
        <p class="text-center text-[11px] text-gray-500">هذه اللوحة مخصصة لإدارة المنصة فقط.</p>
    </form>
</div>
</body>
</html>
