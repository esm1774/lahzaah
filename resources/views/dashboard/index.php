<?php
/**
 * @var array<string, mixed> $user
 * @var array<string, mixed> $plan
 * @var array<int, array<string, mixed>> $events
 * @var int $eventsCount
 * @var int $mediaTotal
 * @var int $mediaApproved
 * @var int|null $maxEvents
 * @var int|null $maxMedia
 */
$verified = $user['email_verified_at'] !== null;
?>

<section class="bg-gray-50 min-h-[80vh] py-10">
    <div class="container mx-auto px-4 max-w-5xl">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
            <div>
                <h1 class="text-2xl md:text-3xl font-extrabold text-gray-900">
                    مرحبًا، <?= e($user['name'] ?: 'صديقنا') ?>
                </h1>
                <p class="text-sm text-gray-500 mt-1" dir="ltr" style="text-align: right;"><?= e($user['email']) ?></p>
            </div>
            <a href="<?= url('/events/create') ?>" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-sm font-bold shadow-md shadow-brand-600/25 transition self-start">
                <i class="fa-solid fa-plus"></i>
                فعالية جديدة
            </a>
        </div>

        <?php if (!$verified): ?>
            <div class="mb-8 rounded-2xl bg-amber-50 border border-amber-200 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <p class="text-sm text-amber-800 leading-7">
                    <i class="fa-solid fa-triangle-exclamation ml-1"></i>
                    لم تؤكّد بريدك بعد — تأكيد البريد يساعد في حماية حسابك.
                </p>
                <form method="post" action="<?= url('/resend-verification') ?>" class="shrink-0">
                    <?= csrf_field() ?>
                    <button type="submit"
                            class="px-4 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold transition">
                        إعادة إرسال رابط التأكيد
                    </button>
                </form>
            </div>
        <?php endif; ?>

        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 mb-10">
            <div class="bg-white rounded-2xl border border-gray-100 p-6">
                <div class="flex items-center gap-3 mb-3">
                    <span class="w-10 h-10 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center">
                        <i class="fa-solid fa-calendar-check"></i>
                    </span>
                    <h3 class="font-bold text-gray-800 text-sm">فعالياتي</h3>
                </div>
                <p class="text-3xl font-extrabold text-gray-900"><?= (int) $eventsCount ?></p>
                <p class="text-xs text-gray-400 mt-1">
                    <?= $maxEvents === null ? 'فعاليات غير محدودة' : 'من أصل ' . (int) $maxEvents . ' في باقتك' ?>
                </p>
                <a href="<?= url('/events') ?>" class="inline-block mt-3 text-xs font-bold text-brand-600 hover:underline">
                    إدارة الفعاليات ←
                </a>
            </div>

            <div class="bg-white rounded-2xl border border-gray-100 p-6">
                <div class="flex items-center gap-3 mb-3">
                    <span class="w-10 h-10 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center">
                        <i class="fa-solid fa-images"></i>
                    </span>
                    <h3 class="font-bold text-gray-800 text-sm">الصور المستقبَلة</h3>
                </div>
                <p class="text-3xl font-extrabold text-gray-900"><?= (int) $mediaTotal ?></p>
                <p class="text-xs text-gray-400 mt-1">
                    <?= (int) $mediaApproved ?> منها مقبولة في المعرض
                </p>
            </div>

            <div class="bg-white rounded-2xl border border-gray-100 p-6">
                <div class="flex items-center gap-3 mb-3">
                    <span class="w-10 h-10 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center">
                        <i class="fa-solid fa-layer-group"></i>
                    </span>
                    <h3 class="font-bold text-gray-800 text-sm">الباقة الحالية</h3>
                </div>
                <p class="text-2xl font-extrabold text-brand-600"><?= e((string) ($plan['name_ar'] ?? 'المجانية')) ?></p>
                <p class="text-xs text-gray-400 mt-1">
                    <?= $maxEvents === null ? 'فعاليات غير محدودة' : (int) $maxEvents . ' فعالية' ?>
                    · <?= $maxMedia === null ? 'صور غير محدودة' : (int) $maxMedia . ' صورة' ?>
                </p>
                <a href="<?= url('/plans') ?>" class="inline-block mt-3 text-xs font-bold text-brand-600 hover:underline">
                    ترقية الباقة ←
                </a>
            </div>
        </div>

        <?php if ($events === []): ?>
            <div class="bg-white rounded-2xl border border-gray-100 p-10 text-center">
                <div class="text-5xl mb-4">📸</div>
                <h2 class="text-xl font-extrabold text-gray-900 mb-2">ابدأ بإنشاء فعاليتك الأولى</h2>
                <p class="text-sm text-gray-500 leading-7 max-w-md mx-auto mb-6">
                    أنشئ فعالية، شارك الرابط وQR Code مع ضيوفك، وشاهد صورهم تصل لحظيًا بجودتها الأصلية.
                </p>
                <a href="<?= url('/events/create') ?>" class="inline-flex items-center gap-2 px-8 py-3 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-sm shadow-lg shadow-brand-600/25 transition">
                    <i class="fa-solid fa-plus"></i>
                    إنشاء فعالية
                </a>
                <p class="text-xs text-gray-400 mt-4">
                    <i class="fa-solid fa-wand-magic-sparkles text-brand-400"></i>
                    يمكنك إدارة الفعاليات وألبوماتها من صفحة «فعالياتي»
                </p>
            </div>
        <?php else: ?>
            <div class="bg-white rounded-2xl border border-gray-100 p-6">
                <div class="flex items-center justify-between mb-5">
                    <h2 class="font-extrabold text-gray-900">آخر الفعاليات</h2>
                    <a href="<?= url('/events') ?>" class="text-xs font-bold text-brand-600 hover:underline">عرض الكل ←</a>
                </div>

                <ul class="divide-y divide-gray-100">
                    <?php foreach (array_slice($events, 0, 5) as $event): ?>
                        <li class="py-3 flex items-center gap-3">
                            <span class="w-10 h-10 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center shrink-0">
                                <i class="fa-regular fa-images"></i>
                            </span>
                            <div class="min-w-0 flex-1">
                                <a href="<?= url('/events/' . (int) $event['id']) ?>"
                                   class="block text-sm font-bold text-gray-800 truncate hover:text-brand-600 transition">
                                    <?= e((string) $event['title']) ?>
                                </a>
                                <p class="text-xs text-gray-400">
                                    <?= (int) $event['media_count'] ?> صورة · <?= (int) $event['album_count'] ?> ألبوم
                                </p>
                            </div>
                            <a href="<?= url('/events/' . (int) $event['id'] . '/qr') ?>" target="_blank" rel="noopener"
                               class="w-9 h-9 inline-flex items-center justify-center rounded-lg border border-gray-200 text-gray-400 hover:text-brand-600 transition"
                               title="رمز QR">
                                <i class="fa-solid fa-qrcode"></i>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>
</section>
