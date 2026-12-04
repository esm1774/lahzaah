<?php
/**
 * لوحة مراجعة رسائل سجل الضيوف — قِبل المضيف (مالك الفعالية).
 *
 * @var array<string, mixed> $event
 * @var array<int, array<string, mixed>> $messages
 * @var array<string, int> $counts
 * @var string|null $status
 * @var int $page
 * @var int $pages
 * @var int $total
 * @var bool $guestbookEnabled
 */
$event = $event ?? [];
$messages = $messages ?? [];
$counts = $counts ?? [];
$status = $status ?? null;
$page = (int) ($page ?? 1);
$pages = (int) ($pages ?? 1);
$total = (int) ($total ?? 0);
$guestbookEnabled = $guestbookEnabled ?? false;

$eventId = (int) ($event['id'] ?? 0);

$statusLabels = [
    'pending'  => ['بانتظار المراجعة', 'bg-amber-100 text-amber-700'],
    'approved' => ['مقبولة', 'bg-green-100 text-green-700'],
    'rejected' => ['مرفوضة', 'bg-red-100 text-red-600'],
    'deleted'  => ['محذوفة', 'bg-gray-100 text-gray-500'],
];

/** رابط يحافظ على التصفية الحالية. */
$link = static function (array $overrides = []) use ($status, $eventId): string {
    $params = array_filter([
        'status' => $status,
    ], static fn ($v) => $v !== null && $v !== '');

    foreach ($overrides as $key => $value) {
        if ($value === null || $value === '') {
            unset($params[$key]);
        } else {
            $params[$key] = $value;
        }
    }

    return url('/events/' . $eventId . '/messages') . ($params === [] ? '' : '?' . http_build_query($params));
};
?>

<section class="bg-gray-50 min-h-[80vh] py-8">
    <div class="container mx-auto px-4 max-w-5xl">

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
                            <i class="fa-regular fa-message"></i>
                        </span>
                        سجل الضيوف
                    </h1>
                    <p class="text-xs text-gray-400 mt-2">
                        فعالية <span class="font-bold text-gray-600"><?= e((string) ($event['title'] ?? '')) ?></span>
                        — لا تظهر أي رسالة للعامة قبل اعتمادها هنا.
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

            <?php if (!$guestbookEnabled): ?>
                <p class="mt-4 text-[11px] font-bold text-amber-700 bg-amber-50 border border-amber-100 rounded-xl px-4 py-3">
                    <i class="fa-solid fa-triangle-exclamation ml-1"></i>
                    سجل الضيوف مُعطَّل في إعدادات هذه الفعالية — لن تظهر الرسائل للضيوف حتى تعيد تفعيله.
                </p>
            <?php endif; ?>
        </div>

        <!-- التصفية -->
        <div class="bg-white rounded-2xl border border-gray-100 p-4 mb-6">
            <div class="flex items-center gap-2 flex-wrap">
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

            <label class="mt-3 flex items-center gap-2 text-xs font-bold text-gray-400 cursor-pointer select-none">
                <input type="checkbox" id="select-all" class="w-4 h-4 accent-brand-600 cursor-pointer">
                تحديد كل الرسائل المعروضة
            </label>
        </div>

        <!-- نموذج العمليات الجماعية -->
        <form id="messages-form" method="post" action="<?= url('/events/' . $eventId . '/messages/bulk') ?>">
            <?= csrf_field() ?>
        </form>

        <!-- شريط الإجراءات الجماعية -->
        <div id="bulk-bar" class="hidden sticky top-20 z-40 mb-4 bg-gray-900 text-white rounded-2xl px-5 py-3 flex items-center gap-3 flex-wrap shadow-lg">
            <span class="text-xs font-bold">
                <span id="bulk-count">0</span> رسالة محددة
            </span>
            <div class="flex items-center gap-2 flex-wrap mr-auto">
                <button type="submit" form="messages-form" name="status" value="approved"
                        class="px-4 py-2 rounded-xl bg-green-600 hover:bg-green-500 text-white text-xs font-bold transition">
                    <i class="fa-solid fa-check ml-1"></i> اعتماد المحدد
                </button>
                <button type="submit" form="messages-form" name="status" value="rejected"
                        class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-500 text-white text-xs font-bold transition">
                    <i class="fa-solid fa-xmark ml-1"></i> رفض المحدد
                </button>
                <button type="submit" form="messages-form" name="status" value="deleted"
                        class="px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold transition"
                        onclick="return confirm('حذف الرسائل المحددة؟ لن تظهر في المعرض، وتُمسح ملفاتها نهائيًا لاحقًا.');">
                    <i class="fa-solid fa-trash ml-1"></i> حذف المحدد
                </button>
            </div>
            <button type="button" id="bulk-clear" class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 text-white text-xs transition"
                    title="إلغاء التحديد">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <?php if ($messages === []): ?>
            <div class="bg-white rounded-2xl border border-gray-100 p-12 text-center">
                <div class="w-16 h-16 rounded-2xl bg-gray-50 text-gray-300 flex items-center justify-center text-3xl mx-auto">
                    <i class="fa-regular fa-message"></i>
                </div>
                <p class="text-sm font-bold text-gray-700 mt-4">لا توجد رسائل في هذه الفئة</p>
                <p class="text-xs text-gray-400 mt-1.5">ستظهر هنا فور كتابة الضيوف رسائلهم.</p>
            </div>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($messages as $message):
                    $messageId = (int) $message['id'];
                    $itemStatus = (string) $message['status'];
                    [$statusLabel, $statusClass] = $statusLabels[$itemStatus] ?? ['مبدولة', 'bg-gray-100 text-gray-500'];
                    $guestName = trim((string) ($message['guest_name'] ?? ''));
                    $text = trim((string) ($message['message_text'] ?? ''));
                    $hasAudio = !empty($message['media_path']);
                    ?>
                    <div class="bg-white rounded-2xl border border-gray-100 p-5 flex flex-col gap-3">

                        <div class="flex items-start gap-3">
                            <span class="w-9 h-9 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center shrink-0">
                                <i class="fa-regular fa-user"></i>
                            </span>

                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-bold text-gray-900 truncate">
                                    <?= $guestName !== '' ? e($guestName) : 'ضيف' ?>
                                </p>
                                <p class="text-[11px] text-gray-400 mt-0.5">
                                    <span dir="ltr" class="tabular"><?= e(date('Y/m/d H:i', strtotime((string) $message['created_at']))) ?></span>
                                    <?php if (!empty($message['ip_address'])): ?>
                                        · <span dir="ltr"><?= e((string) $message['ip_address']) ?></span>
                                    <?php endif; ?>
                                </p>
                            </div>

                            <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold <?= e($statusClass) ?> shrink-0">
                                <?= e($statusLabel) ?>
                            </span>
                        </div>

                        <?php if ($text !== ''): ?>
                            <p class="text-sm text-gray-700 leading-8 whitespace-pre-line break-words"><?= e($text) ?></p>
                        <?php endif; ?>

                        <?php if ($hasAudio): ?>
                            <div class="bg-gray-50 border border-gray-100 rounded-xl px-4 py-3">
                                <p class="text-[11px] font-bold text-gray-400 mb-2">
                                    <i class="fa-solid fa-microphone ml-1"></i> رسالة صوتية
                                </p>
                                <audio controls preload="none"
                                       src="<?= url('/events/' . $eventId . '/messages/' . $messageId . '/audio') ?>"
                                       class="w-full"></audio>
                            </div>
                        <?php endif; ?>

                        <form method="post" action="<?= url('/events/' . $eventId . '/messages/approve') ?>"
                              class="flex flex-col sm:flex-row sm:items-center gap-2 pt-1 border-t border-gray-50">
                            <?= csrf_field() ?>
                            <input type="hidden" name="message_id" value="<?= $messageId ?>">

                            <input type="text" name="guest_name" maxlength="100" value="<?= e($guestName) ?>"
                                   placeholder="اسم الضيف"
                                   class="flex-1 px-3 py-2 rounded-lg border border-gray-200 text-xs focus:outline-none focus:border-brand-300">

                            <div class="flex items-center gap-2 flex-wrap">
                                <button type="submit" formaction="<?= url('/events/' . $eventId . '/messages/guest') ?>"
                                        class="px-3 py-2 rounded-lg bg-gray-50 hover:bg-gray-100 text-gray-600 text-[11px] font-bold transition">
                                    حفظ الاسم
                                </button>

                                <button type="submit" formaction="<?= url('/events/' . $eventId . '/messages/approve') ?>"
                                        class="px-3 py-2 rounded-lg bg-green-50 hover:bg-green-100 text-green-700 text-xs font-bold transition">
                                    <i class="fa-solid fa-check ml-1"></i> اعتماد
                                </button>

                                <button type="submit" formaction="<?= url('/events/' . $eventId . '/messages/reject') ?>"
                                        class="px-3 py-2 rounded-lg bg-red-50 hover:bg-red-100 text-red-600 text-xs font-bold transition">
                                    <i class="fa-solid fa-xmark ml-1"></i> رفض
                                </button>

                                <?php if ($itemStatus === 'deleted'): ?>
                                    <button type="submit" formaction="<?= url('/events/' . $eventId . '/messages/requeue') ?>"
                                            class="px-3 py-2 rounded-lg bg-gray-50 hover:bg-gray-100 text-gray-600 text-[11px] font-bold transition">
                                        <i class="fa-solid fa-rotate-left ml-1"></i> استرجاع
                                    </button>
                                <?php else: ?>
                                    <button type="submit" formaction="<?= url('/events/' . $eventId . '/messages/delete') ?>"
                                            class="px-3 py-2 rounded-lg bg-gray-50 hover:bg-gray-100 text-gray-500 text-[11px] font-bold transition"
                                            onclick="return confirm('حذف هذه الرسالة؟');">
                                        <i class="fa-solid fa-trash ml-1"></i> حذف
                                    </button>
                                <?php endif; ?>
                            </div>
                        </form>

                        <label class="flex items-center gap-2 text-[11px] font-bold text-gray-400 cursor-pointer select-none">
                            <input form="messages-form" type="checkbox" name="ids[]" value="<?= $messageId ?>"
                                   class="check-item w-4 h-4 accent-brand-600 cursor-pointer">
                            تحديد هذه الرسالة
                        </label>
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
            <?= (int) $total ?> رسالة — <?= (int) ($counts['pending'] ?? 0) ?> بانتظار المراجعة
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
