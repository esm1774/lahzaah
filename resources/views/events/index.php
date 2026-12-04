<?php
/**
 * قائمة فعاليات المستخدم.
 * @var array<int, array<string, mixed>> $events
 * @var array<string, mixed> $plan
 */
$events = $events ?? [];
$plan = $plan ?? [];
$maxEvents = $plan['max_events'] ?? null;
?>

<section class="bg-gray-50 min-h-[80vh] py-10">
    <div class="container mx-auto px-4 max-w-6xl">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
            <div>
                <h1 class="text-2xl md:text-3xl font-extrabold text-gray-900">فعالياتي</h1>
                <p class="text-sm text-gray-500 mt-1">
                    <?= count($events) ?> فعالية
                    <?php if ($maxEvents !== null): ?>
                        · الحد في باقتك: <?= (int) $maxEvents ?> فعالية
                    <?php else: ?>
                        · باقتك: <?= e((string) ($plan['name_ar'] ?? 'أعمال')) ?> — فعاليات غير محدودة
                    <?php endif; ?>
                </p>
            </div>
            <a href="<?= url('/events/create') ?>"
               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-sm font-bold shadow-md shadow-brand-600/25 transition self-start">
                <i class="fa-solid fa-plus"></i>
                فعالية جديدة
            </a>
        </div>

        <?php if ($events === []): ?>
            <div class="bg-white rounded-2xl border border-gray-100 p-12 text-center">
                <div class="text-5xl mb-4">📸</div>
                <h2 class="text-xl font-extrabold text-gray-900 mb-2">لا توجد فعاليات بعد</h2>
                <p class="text-sm text-gray-500 leading-7 max-w-md mx-auto mb-6">
                    أنشئ فعالية، شارك الرابط وQR Code مع ضيوفك، وشاهد صورهم تصل لحظيًا بجودتها الأصلية.
                </p>
                <a href="<?= url('/events/create') ?>"
                   class="inline-flex items-center gap-2 px-8 py-3 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-sm shadow-lg shadow-brand-600/25 transition">
                    <i class="fa-solid fa-plus"></i>
                    إنشاء فعالية
                </a>
            </div>
        <?php else: ?>
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <?php foreach ($events as $event): ?>
                    <?php
                    $isExpired = $event['expires_at'] !== null && strtotime((string) $event['expires_at']) < time();
                    $status = $event['status'] === 'ended' ? 'ended' : ($isExpired ? 'expired' : 'active');
                    $statusLabel = ['active' => 'نشطة', 'ended' => 'منتهية', 'expired' => 'منتهية الصلاحية'][$status];
                    $statusClass = $status === 'active'
                        ? 'bg-green-50 text-green-700 border-green-200'
                        : 'bg-gray-100 text-gray-600 border-gray-200';
                    ?>
                    <article class="bg-white rounded-2xl border border-gray-100 overflow-hidden flex flex-col hover:shadow-lg hover:shadow-brand-900/5 transition">
                        <div class="h-36 bg-gradient-to-br from-brand-100 to-brand-200 relative overflow-hidden">
                            <?php if (!empty($event['cover_image_path'])): ?>
                                <img src="<?= url('/events/' . (int) $event['id'] . '/cover') ?>"
                                     alt="<?= e((string) $event['title']) ?>"
                                     class="w-full h-full object-cover" loading="lazy">
                            <?php else: ?>
                                <div class="w-full h-full flex items-center justify-center text-brand-400 text-4xl">
                                    <i class="fa-regular fa-images"></i>
                                </div>
                            <?php endif; ?>
                            <span class="absolute top-3 right-3 text-xs font-bold px-2.5 py-1 rounded-full border <?= $statusClass ?>">
                                <?= e($statusLabel) ?>
                            </span>
                        </div>

                        <div class="p-5 flex-1 flex flex-col">
                            <h3 class="font-extrabold text-gray-900 leading-7"><?= e((string) $event['title']) ?></h3>

                            <p class="text-xs text-gray-400 mt-1 flex items-center gap-1">
                                <i class="fa-regular fa-calendar"></i>
                                <?= $event['event_date'] ? e(date('Y/m/d', strtotime((string) $event['event_date']))) : 'بلا تاريخ محدد' ?>
                            </p>

                            <div class="flex items-center gap-4 mt-4 text-xs text-gray-500">
                                <span><i class="fa-solid fa-image text-brand-400"></i> <?= (int) $event['media_count'] ?> صورة</span>
                                <span><i class="fa-solid fa-folder text-brand-400"></i> <?= (int) $event['album_count'] ?> ألبوم</span>
                            </div>

                            <div class="mt-4 pt-4 border-t border-gray-100 flex items-center gap-2">
                                <a href="<?= url('/events/' . (int) $event['id']) ?>"
                                   class="flex-1 text-center px-4 py-2 rounded-lg bg-brand-50 hover:bg-brand-100 text-brand-700 text-xs font-bold transition">
                                    إدارة الفعالية
                                </a>
                                <a href="<?= url('/events/' . (int) $event['id'] . '/qr') ?>" target="_blank" rel="noopener"
                                   class="w-9 h-9 inline-flex items-center justify-center rounded-lg border border-gray-200 text-gray-500 hover:text-brand-600 hover:border-brand-200 transition"
                                   title="عرض رمز QR">
                                    <i class="fa-solid fa-qrcode"></i>
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
