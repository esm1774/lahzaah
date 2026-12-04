<?php
/**
 * تخطيط مبسّط بلا ترويسة/تذييل — يُستخدم لصفحات بملء الشاشة (الجدار الحي).
 * @var string $content
 * @var string $pageTitle
 */
$pageTitle = $pageTitle ?? 'لحظة';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <title><?= e($pageTitle) ?></title>
    <link rel="preload" href="<?= url('assets/fonts/cairo-arabic.woff2') ?>" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="<?= asset('css/fonts.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/icons.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/tailwind.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="font-sans bg-black text-white antialiased min-h-screen overflow-hidden">
    <?= $content ?>
<?php if (!empty($scripts) && is_array($scripts)): ?>
    <?php foreach ($scripts as $script): ?>
        <script src="<?= asset('js/' . ltrim((string) $script, '/')) ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
