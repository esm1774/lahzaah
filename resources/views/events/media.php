<?php
/**
 * لوحة مراجعة صور الضيوف — قِبل المضيف (مالك الفعالية).
 *
 * @var array<string, mixed> $event
 * @var array<int, array<string, mixed>> $albums
 * @var array<int, array<string, mixed>> $media
 * @var array<string, int> $counts
 * @var string|null $status
 * @var string $albumFilter
 * @var int $page
 * @var int $pages
 * @var int $total
 */
$event = $event ?? [];
$albums = $albums ?? [];
$media = $media ?? [];
$counts = $counts ?? [];
$status = $status ?? null;
$albumFilter = $albumFilter ?? '';
$page = (int) ($page ?? 1);
$pages = (int) ($pages ?? 1);
$total = (int) ($total ?? 0);

$eventId = (int) ($event['id'] ?? 0);

$statusLabels = [
    'pending'  => ['بانتظار المراجعة', 'bg-amber-100 text-amber-700'],
    'approved' => ['مقبولة', 'bg-green-100 text-green-700'],
    'rejected' => ['مرفوضة', 'bg-red-100 text-red-600'],
    'deleted'  => ['محذوفة', 'bg-gray-100 text-gray-500'],
];

/** رابط يحافظ على الفلاتر الحالية. */
$link = static function (array $overrides = []) use ($status, $albumFilter, $eventId): string {
    $params = array_filter([
        'status' => $status,
        'album'  => $albumFilter,
    ], static fn ($v) => $v !== null && $v !== '');

    foreach ($overrides as $key => $value) {
        if ($value === null || $value === '') {
            unset($params[$key]);
        } else {
            $params[$key] = $value;
        }
    }

    return url('/events/' . $eventId . '/media') . ($params === [] ? '' : '?' . http_build_query($params));
};
?>

<section class="bg-gray-50 min-h-[80vh] py-8">
    <div class="container mx-auto px-4 max-w-6xl">

        <!-- الترويسة -->
        <div class="bg-white rounded-2xl border border-gray-100 p-6 mb-6">
            <a href="<?= url('/events/' . $eventId) ?>"
               class="inline-flex items-center gap-1.5 text-xs font-bold text-gray-400 hover:text-brand-600 transition mb-3">
                <i class="fa-solid fa-arrow-right ml-1"></i> رجوع إلى صفحة الفعالية
            </a>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="min-w-0">
                    <h1 class="text-xl md:text-2xl font-extrabold text-gray-900 flex items-center gap-2">
                        <span class="w-9 h-9 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center text-sm">
                            <i class="fa-solid fa-clipboard-check"></i>
                        </span>
                        مراجعة الصور
                    </h1>
                    <p class="text-xs text-gray-400 mt-2">
                        فعالية <span class="font-bold text-gray-600"><?= e((string) ($event['title'] ?? '')) ?></span>
                        — الصور المرفوعة لا تظهر في المعرض قبل اعتمادها هنا.
                    </p>
                </div>

                <div class="flex items-center gap-2 shrink-0 flex-wrap">
                    <span class="px-3 py-2 rounded-xl bg-amber-50 text-amber-700 text-xs font-bold">
                        <i class="fa-regular fa-clock ml-1"></i> <?= (int) ($counts['pending'] ?? 0) ?> بانتظار المراجعة
                    </span>
                    <span class="px-3 py-2 rounded-xl bg-green-50 text-green-700 text-xs font-bold">
                        <i class="fa-regular fa-circle-check ml-1"></i> <?= (int) ($counts['approved'] ?? 0) ?> مقبولة
                    </span>
                </div>
            </div>
        </div>

        <!-- التصفية -->
        <div class="bg-white rounded-2xl border border-gray-100 p-4 mb-6">
            <div class="flex items-center gap-2 flex-wrap mb-4">
                <span class="text-xs font-bold text-gray-400">الحالة:</span>

                <?php
                $tabs = [
                    ''         => ['الكل', (int) ($counts['all'] ?? 0)],
                    'pending'  => ['بانتظار المراجعة', (int) ($counts['pending'] ?? 0)],
                    'approved' => ['مقبولة', (int) ($counts['approved'] ?? 0)],
                    'rejected' => ['مرفوضة', (int) ($counts['rejected'] ?? 0)],
                    'deleted'  => ['محذوفة', (int) ($counts['deleted'] ?? 0)],
                ];
                foreach ($tabs as $value => [$label, $count]):
                    $isActive = ($status ?? '') === $value;
                    ?>
                    <a href="<?= $link(['status' => $value]) ?>"
                       class="px-3.5 py-2 rounded-xl text-xs font-bold transition <?= $isActive ? 'bg-brand-600 text-white' : 'bg-gray-50 text-gray-600 hover:bg-gray-100' ?>">
                        <?= e($label) ?>
                        <span class="<?= $isActive ? 'text-brand-100' : 'text-gray-400' ?>">(<?= $count ?>)</span>
                    </a>
                <?php endforeach; ?>
            </div>

            <form method="get" class="flex items-center gap-2 flex-wrap">
                <?php if ($status !== null): ?>
                    <input type="hidden" name="status" value="<?= e($status) ?>">
                <?php endif; ?>

                <label for="album" class="text-xs font-bold text-gray-400">الألبوم:</label>
                <select id="album" name="album"
                        class="px-3 py-2 rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-brand-300">
                    <option value="" <?= $albumFilter === '' ? 'selected' : '' ?>>كل الألبومات</option>
                    <option value="none" <?= $albumFilter === 'none' ? 'selected' : '' ?>>بلا ألبوم</option>
                    <?php foreach ($albums as $album): ?>
                        <option value="<?= (int) $album['id'] ?>" <?= $albumFilter === (string) (int) $album['id'] ? 'selected' : '' ?>>
                            <?= e((string) $album['title']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" class="px-4 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold transition">
                    <i class="fa-solid fa-filter ml-1"></i> تصفية
                </button>

                <a href="<?= url('/events/' . $eventId . '/media') ?>"
                   class="px-4 py-2 rounded-xl text-gray-400 hover:text-gray-600 text-xs font-bold transition">
                    إعادة تعيين
                </a>
            </form>

            <label class="mt-3 flex items-center gap-2 text-xs font-bold text-gray-400 cursor-pointer select-none">
                <input type="checkbox" id="select-all" class="w-4 h-4 accent-brand-600 cursor-pointer">
                تحديد كل الصور المعروضة
            </label>
        </div>

        <!-- نموذج العمليات الجماعية — يُشار إليه عبر السمة form (لا احتواء) -->
        <form id="media-form" method="post" action="<?= url('/events/' . $eventId . '/media/bulk') ?>">
            <?= csrf_field() ?>
        </form>

        <!-- شريط الإجراءات الجماعية -->
        <div id="bulk-bar" class="hidden sticky top-20 z-40 mb-4 bg-gray-900 text-white rounded-2xl px-5 py-3 flex items-center gap-3 flex-wrap shadow-lg">
            <span class="text-xs font-bold">
                <span id="bulk-count">0</span> صورة محددة
            </span>
            <div class="flex items-center gap-2 flex-wrap mr-auto">
                <button type="submit" form="media-form" name="status" value="approved"
                        class="px-4 py-2 rounded-xl bg-green-600 hover:bg-green-500 text-white text-xs font-bold transition">
                    <i class="fa-solid fa-check ml-1"></i> اعتماد المحدد
                </button>
                <button type="submit" form="media-form" name="status" value="rejected"
                        class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-500 text-white text-xs font-bold transition">
                    <i class="fa-solid fa-xmark ml-1"></i> رفض المحدد
                </button>
                <button type="submit" form="media-form" name="status" value="pending"
                        class="px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold transition">
                    <i class="fa-solid fa-rotate-left ml-1"></i> إعادة للمراجعة
                </button>
                <button type="submit" form="media-form" name="status" value="deleted"
                        class="px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold transition"
                        onclick="return confirm('حذف الصور المحددة؟ لن تظهر للضيوف، وتُمسح ملفاتها نهائيًا لاحقًا.');">
                    <i class="fa-solid fa-trash ml-1"></i> حذف المحدد
                </button>
            </div>
            <button type="button" id="bulk-clear" class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 text-white text-xs transition"
                    title="إلغاء التحديد">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <?php if ($media === []): ?>
            <div class="bg-white rounded-2xl border border-gray-100 p-12 text-center">
                <div class="w-16 h-16 rounded-2xl bg-gray-50 text-gray-300 flex items-center justify-center text-3xl mx-auto">
                    <i class="fa-regular fa-images"></i>
                </div>
                <p class="text-sm font-bold text-gray-700 mt-4">لا توجد صور في هذه الفئة</p>
                <p class="text-xs text-gray-400 mt-1.5">ستظهر هنا فور رفع الضيوف لصور جديدة.</p>
            </div>
        <?php else: ?>
            <div class="grid gap-4 grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
                <?php foreach ($media as $item):
                    $mediaId = (int) $item['id'];
                    $itemStatus = (string) $item['status'];
                    [$statusLabel, $statusClass] = $statusLabels[$itemStatus] ?? ['مبدولة', 'bg-gray-100 text-gray-500'];
                    $guestName = trim((string) ($item['guest_name'] ?? ''));
                    $albumId = $item['album_id'] === null ? null : (int) $item['album_id'];
                    ?>
                    <div class="bg-white rounded-2xl border border-gray-100 overflow-hidden flex flex-col">

                        <!-- الصورة -->
                        <div class="relative aspect-square bg-gray-50">
                            <img src="<?= url('/events/' . $eventId . '/media/' . $mediaId . '/file') ?>"
                                 alt="صورة مرفوعة"
                                 loading="lazy"
                                 class="w-full h-full object-cover">

                            <label class="absolute top-2 right-2 w-7 h-7 rounded-lg bg-white/90 shadow flex items-center justify-center cursor-pointer">
                                <input form="media-form" type="checkbox" name="ids[]" value="<?= $mediaId ?>"
                                       class="check-item w-4 h-4 accent-brand-600 cursor-pointer">
                            </label>

                            <span class="absolute top-2 left-2 px-2.5 py-1 rounded-lg text-[11px] font-bold <?= e($statusClass) ?>">
                                <?= e($statusLabel) ?>
                            </span>
                        </div>

                        <!-- التفاصيل والعمليات -->
                        <form method="post" action="<?= url('/events/' . $eventId . '/media/approve') ?>"
                              class="p-4 flex flex-col gap-3 flex-1">
                            <?= csrf_field() ?>
                            <input type="hidden" name="media_id" value="<?= $mediaId ?>">

                            <div>
                                <label class="block text-[11px] font-bold text-gray-400 mb-1">اسم الضيف</label>
                                <input type="text" name="guest_name" maxlength="100" value="<?= e($guestName) ?>"
                                       placeholder="بدون اسم"
                                       class="w-full px-3 py-2 rounded-lg border border-gray-200 text-xs focus:outline-none focus:border-brand-300">
                            </div>

                            <div>
                                <label class="block text-[11px] font-bold text-gray-400 mb-1">الألبوم</label>
                                <select name="album_id"
                                        class="w-full px-3 py-2 rounded-lg border border-gray-200 text-xs focus:outline-none focus:border-brand-300">
                                    <option value="">بلا ألبوم</option>
                                    <?php foreach ($albums as $album): ?>
                                        <option value="<?= (int) $album['id'] ?>" <?= $albumId === (int) $album['id'] ? 'selected' : '' ?>>
                                            <?= e((string) $album['title']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <p class="text-[11px] text-gray-400 flex items-center justify-between mt-auto">
                                <span class="truncate"><?= e((string) ($item['original_filename'] ?? '')) ?></span>
                                <span dir="ltr" class="shrink-0"><?= e(date('Y/m/d H:i', strtotime((string) $item['created_at']))) ?></span>
                            </p>

                            <div class="flex items-center gap-2 pt-1">
                                <button type="submit" formaction="<?= url('/events/' . $eventId . '/media/approve') ?>"
                                        class="flex-1 px-3 py-2 rounded-lg bg-green-50 hover:bg-green-100 text-green-700 text-xs font-bold transition">
                                    <i class="fa-solid fa-check ml-1"></i> اعتماد
                                </button>
                                <button type="submit" formaction="<?= url('/events/' . $eventId . '/media/reject') ?>"
                                        class="flex-1 px-3 py-2 rounded-lg bg-red-50 hover:bg-red-100 text-red-600 text-xs font-bold transition">
                                    <i class="fa-solid fa-xmark ml-1"></i> رفض
                                </button>
                            </div>

                            <div class="flex items-center gap-2">
                                <button type="submit" formaction="<?= url('/events/' . $eventId . '/media/guest') ?>"
                                        class="flex-1 px-3 py-2 rounded-lg bg-gray-50 hover:bg-gray-100 text-gray-600 text-[11px] font-bold transition">
                                    حفظ الاسم
                                </button>
                                <button type="submit" formaction="<?= url('/events/' . $eventId . '/media/album') ?>"
                                        class="flex-1 px-3 py-2 rounded-lg bg-gray-50 hover:bg-gray-100 text-gray-600 text-[11px] font-bold transition">
                                    حفظ الألبوم
                                </button>
                            </div>

                            <div class="flex items-center gap-2">
                                <?php if ($itemStatus === 'deleted'): ?>
                                    <button type="submit" formaction="<?= url('/events/' . $eventId . '/media/requeue') ?>"
                                            class="flex-1 px-3 py-2 rounded-lg bg-gray-50 hover:bg-gray-100 text-gray-600 text-[11px] font-bold transition">
                                        <i class="fa-solid fa-rotate-left ml-1"></i> استرجاع الصورة
                                    </button>
                                <?php else: ?>
                                    <button type="submit" formaction="<?= url('/events/' . $eventId . '/media/delete') ?>"
                                            class="flex-1 px-3 py-2 rounded-lg bg-gray-50 hover:bg-gray-100 text-gray-500 text-[11px] font-bold transition"
                                            onclick="return confirm('حذف هذه الصورة؟ لن تظهر للضيوف، ويُمسح ملفها نهائيًا لاحقًا.');">
                                        <i class="fa-solid fa-trash ml-1"></i> حذف الصورة
                                    </button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- الترقيم -->
        <?php if ($pages > 1): ?>
            <div class="flex items-center justify-center gap-2 mt-6 flex-wrap">
                <?php for ($i = 1; $i <= $pages; $i++): ?>
                    <a href="<?= $link(['page' => $i]) ?>"
                       class="w-9 h-9 rounded-xl flex items-center justify-center text-xs font-bold transition <?= $i === $page ? 'bg-brand-600 text-white' : 'bg-white text-gray-600 border border-gray-100 hover:bg-gray-50' ?>">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>

        <p class="text-center text-xs text-gray-400 mt-6">
            <?= $total ?> صورة — <?= (int) ($counts['pending'] ?? 0) ?> بانتظار المراجعة
        </p>
    </div>
</section>

<script>
    (function () {
        var bar = document.getElementById('bulk-bar');
        var counter = document.getElementById('bulk-count');
        var clearBtn = document.getElementById('bulk-clear');
        var selectAll = document.getElementById('select-all');

        if (!bar || !counter) { return; }

        var boxes = document.querySelectorAll('input.check-item');

        function sync() {
            var total = 0;
            Array.prototype.forEach.call(boxes, function (box) {
                if (box.checked) { total += 1; }
            });
            counter.textContent = total;
            bar.classList.toggle('hidden', total === 0);
            if (selectAll) {
                selectAll.checked = total > 0 && total === boxes.length;
            }
        }

        Array.prototype.forEach.call(boxes, function (box) {
            box.addEventListener('change', sync);
        });

        if (selectAll) {
            selectAll.addEventListener('change', function () {
                Array.prototype.forEach.call(boxes, function (box) {
                    box.checked = selectAll.checked;
                });
                sync();
            });
        }

        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                Array.prototype.forEach.call(boxes, function (box) {
                    box.checked = false;
                });
                sync();
            });
        }

        sync();
    })();
</script>
