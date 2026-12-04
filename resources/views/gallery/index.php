<?php
/**
 * المعرض العام للفعالية — الصور المقبولة فقط.
 * @var array<string, mixed> $event
 * @var array<int, array<string, mixed>> $albums
 * @var int|null $albumId
 * @var array<int, array<string, mixed>> $media
 * @var int $total
 * @var int $page
 * @var int $pages
 * @var int $pageSize
 * @var string|null $wallUrl
 * @var string $uploadUrl
 * @var array<int, array<string, mixed>> $messages
 * @var bool $guestbookEnabled
 */
$event = $event ?? [];
$albums = $albums ?? [];
$media = $media ?? [];
$albumId = $albumId ?? null;
$total = $total ?? 0;
$page = $page ?? 1;
$pages = $pages ?? 1;
$wallUrl = $wallUrl ?? null;
$uploadUrl = $uploadUrl ?? '';
$messages = $messages ?? [];
$guestbookEnabled = $guestbookEnabled ?? false;
$eventTitle = (string) ($event['title'] ?? 'معرض');
?>

<section class="bg-gray-50 min-h-screen">

    <!-- الترويسة -->
    <div class="relative bg-white border-b border-gray-100">
        <?php if (!empty($event['cover_image_path'])): ?>
            <div class="h-44 sm:h-64 bg-gray-200 overflow-hidden">
                <img src="<?= url('/events/' . (int) $event['id'] . '/cover') ?>" alt="<?= e($eventTitle) ?>"
                     class="w-full h-full object-cover" loading="lazy">
            </div>
        <?php endif; ?>

        <div class="container mx-auto px-4 py-6 sm:py-8">
            <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                <div class="min-w-0">
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-bold text-brand-700 bg-brand-50 border border-brand-100 px-3 py-1.5 rounded-full">
                        <i class="fa-regular fa-images"></i>
                        معرض لحظة
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 mt-3 break-words"><?= e($eventTitle) ?></h1>

                    <?php if (!empty($event['description'])): ?>
                        <p class="text-sm text-gray-600 leading-8 mt-2 whitespace-pre-line"><?= e((string) $event['description']) ?></p>
                    <?php endif; ?>

                    <p class="text-xs text-gray-400 mt-3 flex items-center gap-3 flex-wrap">
                        <span><i class="fa-solid fa-image ml-1"></i><?= (int) $total ?> صورة</span>
                        <span><i class="fa-solid fa-shield-halved ml-1"></i>بجودة أصلية</span>
                    </p>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <?php if ($wallUrl !== null): ?>
                        <a href="<?= e($wallUrl) ?>"
                           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gray-900 hover:bg-black text-white text-xs font-bold transition">
                            <i class="fa-solid fa-tv ml-1"></i> الجدار الحي
                        </a>
                    <?php endif; ?>
                    <a href="<?= e($uploadUrl) ?>"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold transition">
                        <i class="fa-solid fa-cloud-arrow-up ml-1"></i> أضف صورك
                    </a>
                </div>
            </div>

            <!-- فلترة بالألبومات -->
            <?php if ($albums !== []): ?>
                <div class="mt-6 flex flex-wrap items-center gap-2">
                    <a href="<?= url('/gallery/' . $event['slug']) ?>"
                       class="inline-flex items-center gap-1.5 text-xs font-bold px-3.5 py-2 rounded-lg border transition <?= $albumId === null ? 'bg-brand-600 border-brand-600 text-white' : 'bg-white border-gray-200 text-gray-600 hover:border-brand-300' ?>">
                        <i class="fa-solid fa-border-all"></i> الكل
                    </a>
                    <?php foreach ($albums as $album): ?>
                        <?php $isActive = $albumId !== null && (int) $album['id'] === $albumId; ?>
                        <a href="<?= url('/gallery/' . $event['slug'] . '?album=' . (int) $album['id']) ?>"
                           class="inline-flex items-center gap-1.5 text-xs font-bold px-3.5 py-2 rounded-lg border transition <?= $isActive ? 'bg-brand-600 border-brand-600 text-white' : 'bg-white border-gray-200 text-gray-600 hover:border-brand-300' ?>">
                            <i class="fa-solid fa-folder-open"></i> <?= e((string) $album['title']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- الشبكة -->
    <div class="container mx-auto px-4 py-6 sm:py-10">
        <?php if ($media === []): ?>
            <div class="bg-white rounded-3xl border border-gray-100 shadow-sm py-16 px-6 text-center">
                <div class="w-16 h-16 rounded-2xl bg-brand-50 text-brand-300 flex items-center justify-center text-3xl mx-auto">
                    <i class="fa-regular fa-images"></i>
                </div>
                <h2 class="font-extrabold text-gray-900 mt-5">لا توجد صور بعد</h2>
                <p class="text-xs text-gray-500 leading-7 mt-2 max-w-sm mx-auto">
                    لم يتم اعتماد أي صورة حتى الآن. شارك رابط الرفع مع ضيوفك لتظهر صورهم هنا فورًا.
                </p>
                <a href="<?= e($uploadUrl) ?>"
                   class="inline-flex items-center gap-2 mt-6 px-6 py-3 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold transition">
                    <i class="fa-solid fa-cloud-arrow-up ml-1"></i> رفع صورة
                </a>
            </div>
        <?php else: ?>
            <div id="gallery-grid" class="grid gap-3 sm:gap-4 grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
                <?php foreach ($media as $index => $item): ?>
                    <?php $mid = (int) $item['id']; ?>
                    <button type="button"
                            class="gallery-item group relative block w-full overflow-hidden rounded-2xl border border-gray-100 bg-gray-100 aspect-square focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                            data-id="<?= $mid ?>"
                            data-src="<?= e(url('/media/' . $mid . '/1920.jpg')) ?>"
                            data-index="<?= (int) $index ?>"
                            data-guest="<?= e((string) ($item['guest_name'] ?? '')) ?>"
                            data-width="<?= $item['width'] === null ? '' : (int) $item['width'] ?>"
                            data-height="<?= $item['height'] === null ? '' : (int) $item['height'] ?>">
                        <img src="<?= e(url('/media/' . $mid . '/600.jpg')) ?>"
                             srcset="<?= e(url('/media/' . $mid . '/600.jpg')) ?> 600w, <?= e(url('/media/' . $mid . '/1200.jpg')) ?> 1200w"
                             sizes="(max-width: 640px) 50vw, (max-width: 1024px) 33vw, 25vw"
                             width="<?= $item['width'] === null ? '' : (int) $item['width'] ?>"
                             height="<?= $item['height'] === null ? '' : (int) $item['height'] ?>"
                             alt="<?= e((string) ($item['original_filename'] ?? 'صورة')) ?>"
                             loading="lazy" decoding="async"
                             class="w-full h-full object-cover transition duration-500 group-hover:scale-105">

                        <?php if (!empty($item['guest_name'])): ?>
                            <span class="absolute bottom-2 right-2 max-w-[80%] truncate text-[11px] font-bold text-white bg-black/55 backdrop-blur px-2.5 py-1 rounded-lg">
                                <?= e((string) $item['guest_name']) ?>
                            </span>
                        <?php endif; ?>

                        <span class="absolute inset-0 bg-black/0 group-hover:bg-black/20 transition pointer-events-none"></span>
                    </button>
                <?php endforeach; ?>
            </div>

            <!-- التنقّل بين الصفحات -->
            <?php if ($pages > 1): ?>
                <nav class="mt-8 flex items-center justify-center gap-2 flex-wrap" aria-label="صفحات المعرض">
                    <?php
                    $query = [];
                    if ($albumId !== null) {
                        $query['album'] = (int) $albumId;
                    }
                    $query['page'] = $page - 1;
                    $prevUrl = url('/gallery/' . $event['slug'] . '?' . http_build_query($query));
                    $query['page'] = $page + 1;
                    $nextUrl = url('/gallery/' . $event['slug'] . '?' . http_build_query($query));
                    ?>
                    <?php if ($page > 1): ?>
                        <a href="<?= e($prevUrl) ?>"
                           class="px-4 py-2 rounded-lg bg-white border border-gray-200 text-gray-600 text-xs font-bold hover:border-brand-300 transition">
                            <i class="fa-solid fa-chevron-right ml-1"></i> السابق
                        </a>
                    <?php endif; ?>

                    <span class="text-xs font-bold text-gray-500 px-3 py-2">
                        صفحة <?= (int) $page ?> من <?= (int) $pages ?>
                    </span>

                    <?php if ($page < $pages): ?>
                        <a href="<?= e($nextUrl) ?>"
                           class="px-4 py-2 rounded-lg bg-white border border-gray-200 text-gray-600 text-xs font-bold hover:border-brand-300 transition">
                            التالي <i class="fa-solid fa-chevron-left mr-1"></i>
                        </a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>

        <!-- ─────────── سجل الضيوف ─────────── -->
        <?php if ($guestbookEnabled): ?>
            <div class="mt-8 bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
                <h2 class="font-extrabold text-gray-900 flex items-center gap-2 mb-4">
                    <span class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center text-sm">
                        <i class="fa-regular fa-message"></i>
                    </span>
                    سجل الضيوف
                </h2>

                <?php if ($messages === []): ?>
                    <p class="text-xs text-gray-400 text-center py-6">لا توجد رسائل بعد.</p>
                <?php else: ?>
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <?php foreach ($messages as $msg): ?>
                            <div class="rounded-xl bg-gray-50 border border-gray-100 px-4 py-3">
                                <p class="text-[11px] font-bold text-brand-600 mb-1.5 flex items-center gap-1.5">
                                    <i class="fa-regular fa-user"></i>
                                    <?= e((string) ($msg['guest_name'] ?? 'ضيف')) ?>
                                </p>
                                <p class="text-xs text-gray-700 leading-7 whitespace-pre-line break-words">
                                    <?= e((string) ($msg['message_text'] ?? '')) ?>
                                </p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- ─────────── Lightbox ─────────── -->
<div id="lightbox" class="fixed inset-0 z-[100] hidden">
    <div id="lightbox-backdrop" class="absolute inset-0 bg-black/95 backdrop-blur-sm"></div>

    <button type="button" id="lightbox-close"
            class="absolute top-4 left-4 z-10 w-11 h-11 rounded-full bg-white/10 hover:bg-white/20 text-white text-lg flex items-center justify-center transition"
            aria-label="إغلاق">
        <i class="fa-solid fa-xmark"></i>
    </button>

    <button type="button" id="lightbox-prev"
            class="absolute top-1/2 -translate-y-1/2 right-4 z-10 w-12 h-12 rounded-full bg-white/10 hover:bg-white/20 text-white text-lg flex items-center justify-center transition"
            aria-label="السابق">
        <i class="fa-solid fa-chevron-right"></i>
    </button>

    <button type="button" id="lightbox-next"
            class="absolute top-1/2 -translate-y-1/2 left-4 z-10 w-12 h-12 rounded-full bg-white/10 hover:bg-white/20 text-white text-lg flex items-center justify-center transition"
            aria-label="التالي">
        <i class="fa-solid fa-chevron-left"></i>
    </button>

    <figure class="relative z-[1] h-full w-full flex flex-col items-center justify-center p-4 sm:p-10">
        <img id="lightbox-image" src="" alt="" class="max-h-[78vh] max-w-full object-contain rounded-xl shadow-2xl">
        <figcaption id="lightbox-caption" class="mt-4 text-xs text-white/70 text-center flex items-center gap-2">
            <span id="lightbox-caption-name"></span>
            <span id="lightbox-caption-dims" dir="ltr" class="tabular"></span>
        </figcaption>
    </figure>

    <div id="lightbox-counter" class="absolute bottom-5 left-1/2 -translate-x-1/2 text-xs font-bold text-white/60"></div>
</div>

<script id="lahdha-gallery-config" type="application/json"
        data-total="<?= (int) $total ?>"></script>
