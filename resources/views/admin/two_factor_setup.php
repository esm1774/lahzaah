<?php /** @var string $secret @var string $qr @var string|null $error */ $error = $error ?? null; ?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'تأمين اللوحة') ?></title>
    <link rel="stylesheet" href="<?= asset('css/fonts.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/icons.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/tailwind.css') ?>">
</head>
<body class="font-sans bg-gray-950 text-gray-100 min-h-screen flex items-center justify-center p-4">
<div class="w-full max-w-md bg-gray-900 border border-white/10 rounded-2xl p-6 space-y-4">
    <div class="text-center">
        <h1 class="text-lg font-extrabold">تأمين لوحة الإدارة</h1>
        <p class="text-xs text-gray-400 mt-1 leading-6">
            امسح رمز QR بتطبيق Google Authenticator أو Authy، ثم أدخل الرمز لتأكيد التفعيل.
        </p>
    </div>

    <?php if ($error): ?>
        <div class="rounded-xl bg-red-500/10 border border-red-500/20 text-red-300 text-xs font-bold p-3"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="bg-white rounded-2xl p-4 flex items-center justify-center">
        <img src="<?= e($qr) ?>" alt="QR" width="240" height="240" class="w-60 h-60">
    </div>

    <div class="rounded-xl bg-gray-950 border border-white/10 p-3 text-center">
        <p class="text-[10px] text-gray-500 mb-1">أو أدخل المفتاح يدويًا</p>
        <code class="text-xs text-brand-300 tracking-widest select-all"><?= e(chunk_split($secret, 4, ' ')) ?></code>
    </div>

    <form method="post" action="<?= url('/admin/2fa') ?>" class="space-y-3">
        <?= csrf_field() ?>
        <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required autofocus
               placeholder="000000" class="w-full text-center tracking-[0.5em] text-xl font-extrabold rounded-xl bg-gray-950 border border-white/10 px-4 py-3 text-white placeholder-gray-600 focus:border-brand-500 focus:outline-none">
        <button type="submit" class="w-full rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-sm py-3 transition">
            تفعيل التحقق بخطوتين
        </button>
    </form>

    <form method="post" action="<?= url('/admin/logout') ?>">
        <?= csrf_field() ?>
        <button type="submit" class="w-full text-center text-[11px] text-gray-500 hover:text-gray-300">تسجيل الخروج</button>
    </form>
</div>
</body>
</html>
