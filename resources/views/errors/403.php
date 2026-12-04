<?php
/**
 * @var string $pageTitle
 * @var string $message
 * @var string $backUrl
 * @var string $backLabel
 */
$message = $message ?? 'لا تملك صلاحية الوصول إلى هذه الصفحة.';
$backUrl = $backUrl ?? url('/');
$backLabel = $backLabel ?? 'العودة';
?>
<section class="min-h-[60vh] flex items-center justify-center bg-white px-4">
    <div class="text-center max-w-md">
        <div class="text-7xl mb-6">🔒</div>
        <h1 class="text-3xl md:text-4xl font-extrabold text-gray-900 mb-3">403 — غير مسموح</h1>
        <p class="text-gray-500 leading-8 mb-8"><?= e($message) ?></p>
        <a href="<?= e($backUrl) ?>" class="inline-flex items-center gap-2 px-8 py-3 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold transition">
            <i class="fa-solid fa-arrow-right"></i>
            <?= e($backLabel) ?>
        </a>
    </div>
</section>
