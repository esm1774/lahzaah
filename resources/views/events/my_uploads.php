<?php
/**
 * قائمة «صوري» — ما رفعه الضيف وحالة كل صورة.
 *
 * @var array<string, mixed> $event
 * @var array<int, array<string, mixed>> $media
 * @var string $galleryUrl
 * @var string $uploadUrl
 * @var string $personalUrl
 */
$event = $event ?? [];
$media = $media ?? [];
$galleryUrl = $galleryUrl ?? '';
$uploadUrl = $uploadUrl ?? '';
$personalUrl = $personalUrl ?? '';

$slug = (string) ($event['slug'] ?? '');

$statusLabels = [
    'pending'  => ['قيد المراجعة', 'bg-amber-100 text-amber-700', 'بانتظار موافقة المضيف — ستظهر في المعرض فور اعتمادها.'],
    'approved' => ['معروضة', 'bg-green-100 text-green-700', 'مقبولة من المضيف وتظهر الآن في المعرض.'],
    'rejected' => ['مرفوضة', 'bg-red-100 text-red-600', 'لم يعتمد المضيف هذه الصورة. يمكنك حذفها ورفع نسخة أخرى.'],
];
?>

<section class="bg-gray-50 min-h-[80vh] py-8">
    <div class="container mx-auto px-4 max-w-5xl">

        <!-- الترويسة -->
        <div class="bg-white rounded-2xl border border-gray-100 p-6 mb-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="min-w-0">
                    <h1 class="text-xl md:text-2xl font-extrabold text-gray-900 flex items-center gap-2">
                        <span class="w-9 h-9 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center text-sm">
                            <i class="fa-regular fa-images"></i>
                        </span>
                        صوري
                    </h1>
                    <p class="text-xs text-gray-400 mt-2">
                        <?= count($media) ?> صورة رفعتها في فعالية
                        <span class="font-bold text-gray-600"><?= e((string) ($event['title'] ?? '')) ?></span>
                    </p>
                </div>

                <div class="flex items-center gap-2 shrink-0 flex-wrap">
                    <a href="<?= e($uploadUrl) ?>"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold transition">
                        <i class="fa-solid fa-cloud-arrow-up ml-1"></i> رفع صور
                    </a>
                    <a href="<?= e($galleryUrl) ?>" target="_blank" rel="noopener"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-gray-200 text-gray-600 text-xs font-bold hover:bg-gray-50 transition">
                        <i class="fa-regular fa-images ml-1"></i> المعرض العام
                    </a>
                </div>
            </div>

            <?php if ($personalUrl !== ''): ?>
                <!-- الرابط الشخصي: يحمل رمز الضيف فيفتح صوره من أي جهاز -->
                <div class="mt-5 pt-5 border-t border-gray-100">
                    <label for="personal-link" class="block text-xs font-bold text-gray-600 mb-1.5">
                        <i class="fa-solid fa-key text-brand-500 ml-1"></i>
                        رابط صورك الشخصي — احفظه لفتح صورك من أي جهاز
                    </label>
                    <div class="flex items-center gap-2">
                        <input type="text" id="personal-link" readonly value="<?= e($personalUrl) ?>" dir="ltr"
                               class="flex-1 px-3 py-2 rounded-lg border border-gray-200 bg-gray-50 text-xs focus:outline-none focus:border-brand-300">
                        <button type="button" id="copy-personal"
                                class="w-10 h-10 shrink-0 inline-flex items-center justify-center rounded-lg border border-gray-200 text-gray-500 hover:text-brand-600 hover:border-brand-200 transition"
                                title="نسخ الرابط">
                            <i class="fa-regular fa-copy"></i>
                        </button>
                    </div>
                    <p class="text-[11px] text-gray-400 mt-2">
                        أي شخص يحصل على هذا الرابط يمكنه رؤية صورك — لا تشاركه إلا مع من تثق به.
                    </p>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($media === []): ?>
            <div class="bg-white rounded-2xl border border-gray-100 p-12 text-center">
                <div class="w-16 h-16 rounded-2xl bg-gray-50 text-gray-300 flex items-center justify-center text-3xl mx-auto">
                    <i class="fa-regular fa-image"></i>
                </div>
                <p class="text-sm font-bold text-gray-700 mt-4">لم ترفع أي صورة بعد</p>
                <p class="text-xs text-gray-400 mt-1.5">صورك ستظهر هنا مع حالتها بعد رفعها.</p>
                <a href="<?= e($uploadUrl) ?>"
                   class="inline-flex items-center gap-2 mt-6 px-6 py-3 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold transition">
                    <i class="fa-solid fa-cloud-arrow-up ml-1"></i> ارفع صورك الآن
                </a>
            </div>
        <?php else: ?>
            <div class="grid gap-4 grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
                <?php foreach ($media as $item):
                    $mediaId = (int) $item['id'];
                    $itemStatus = (string) $item['status'];
                    [$label, $class, $hint] = $statusLabels[$itemStatus] ?? ['مبدولة', 'bg-gray-100 text-gray-500', ''];
                    ?>
                    <div class="bg-white rounded-2xl border border-gray-100 overflow-hidden flex flex-col">

                        <div class="relative aspect-square bg-gray-50">
                            <img src="<?= url('/e/' . $slug . '/media/' . $mediaId . '/600.jpg') ?>"
                                 alt="صورة رفعتها" decoding="async"
                                 loading="lazy"
                                 class="w-full h-full object-cover">

                            <span class="absolute top-2 left-2 px-2.5 py-1 rounded-lg text-[11px] font-bold <?= e($class) ?>">
                                <?= e($label) ?>
                            </span>
                        </div>

                        <div class="p-4 flex flex-col gap-3 flex-1">
                            <p class="text-[11px] text-gray-500 leading-6"><?= e($hint) ?></p>

                            <p class="text-[11px] text-gray-400 flex items-center justify-between mt-auto">
                                <span class="truncate"><?= e((string) ($item['original_filename'] ?? '')) ?></span>
                                <span dir="ltr" class="shrink-0"><?= e(date('Y/m/d H:i', strtotime((string) $item['created_at']))) ?></span>
                            </p>

                            <form method="post" action="<?= url('/e/' . $slug . '/media/' . $mediaId . '/delete') ?>"
                                  onsubmit="return confirm('حذف هذه الصورة؟ لن تظهر في المعرض بعد الآن.');">
                                <?= csrf_field() ?>
                                <button type="submit" class="w-full px-3 py-2 rounded-lg bg-red-50 hover:bg-red-100 text-red-600 text-xs font-bold transition">
                                    <i class="fa-solid fa-trash ml-1"></i> حذف الصورة
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <p class="text-center text-xs text-gray-400 mt-6">
            تُربط صورك بهذا الجهاز تلقائيًا — امسح رمز QR نفسه مرة أخرى لتجدها،
            أو احفظ «رابط صورك الشخصي» أعلاه لفتحها من أي جهاز.
        </p>
    </div>
</section>

<?= guest_token_config() ?>

<script>
    (function () {
        var button = document.getElementById('copy-personal');
        var input = document.getElementById('personal-link');
        if (!button || !input) { return; }

        button.addEventListener('click', function () {
            var done = function () {
                var icon = button.querySelector('i');
                if (!icon) { return; }
                icon.className = 'fa-solid fa-check text-green-600';
                setTimeout(function () { icon.className = 'fa-regular fa-copy'; }, 1600);
            };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(input.value).then(done);
                return;
            }
            input.select();
            try { document.execCommand('copy'); done(); } catch (e) { /* تجاهل */ }
        });
    })();
</script>
