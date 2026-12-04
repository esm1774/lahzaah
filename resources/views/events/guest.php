<?php
/**
 * صفحة الضيف العامة — رفع الصور.
 * @var array<string, mixed> $event
 * @var array<int, array<string, mixed>> $albums
 * @var bool $uploadClosed
 * @var bool $isExpired
 * @var bool $requiresPassword
 * @var array<string, mixed> $limits
 * @var int|null $limit
 * @var int $used
 * @var int|null $remaining
 * @var int $maxSizeMb
 * @var string $uploadUrl
 * @var string $verifyUrl
 * @var int $myUploadsCount
 * @var array<int, array<string, mixed>> $myUploads
 * @var string $personalUrl
 * @var string $identityName
 * @var bool $guestbookEnabled
 * @var string $messageUrl
 * @var int $maxMessageChars
 * @var int $maxAudioSeconds
 * @var array<string, mixed> $lifecycle
 */
$event = $event ?? [];
$albums = $albums ?? [];
$limit = $limit ?? null;
$remaining = $remaining ?? null;
$used = $used ?? 0;
$maxSizeMb = $maxSizeMb ?? 20;
$myUploads = $myUploads ?? [];
$myUploadsCount = $myUploadsCount ?? 0;
$personalUrl = $personalUrl ?? '';
$identityName = $identityName ?? '';
$guestbookEnabled = $guestbookEnabled ?? false;
$messageUrl = $messageUrl ?? '';
$maxMessageChars = $maxMessageChars ?? 500;
$maxAudioSeconds = $maxAudioSeconds ?? 60;
$lifecycle = $lifecycle ?? [];

$statusLabels = [
    'pending'  => ['label' => 'بانتظار الموافقة', 'class' => 'bg-amber-50 text-amber-700', 'icon' => 'fa-clock'],
    'approved' => ['label' => 'معتمدة', 'class' => 'bg-green-50 text-green-700', 'icon' => 'fa-circle-check'],
    'rejected' => ['label' => 'مرفوضة', 'class' => 'bg-red-50 text-red-700', 'icon' => 'fa-circle-xmark'],
];
?>
<section class="min-h-screen bg-gradient-to-b from-brand-50 via-gray-50 to-gray-50 py-6 sm:py-10">
    <div class="container mx-auto px-4 max-w-2xl">

        <?php if (($lifecycle['state'] ?? '') === 'grace'): ?>
            <div class="mb-4 rounded-2xl bg-amber-50 border border-amber-200 px-4 py-3 text-center">
                <p class="text-xs font-bold text-amber-800">
                    <i class="fa-solid fa-hourglass-half ml-1"></i>
                    انتهت فترة الرفع — يمكنك عرض صورك وتحميلها حتى <?= e((string) ($lifecycle['grace_until'] ?? '')) ?>
                    <?php if (($lifecycle['days_left'] ?? null) !== null): ?>
                        (متبقي <?= (int) $lifecycle['days_left'] ?> يومًا)
                    <?php endif; ?>
                </p>
            </div>
        <?php elseif (($lifecycle['state'] ?? '') === 'active'): ?>
            <div class="mb-4 rounded-2xl bg-white/80 border border-brand-100 px-4 py-2.5 text-center">
                <p class="text-[11px] font-bold text-gray-500">
                    <i class="fa-regular fa-clock ml-1"></i>
                    فترة الرفع متاحة حتى <?= e((string) ($lifecycle['upload_until'] ?? '')) ?>
                </p>
            </div>
        <?php endif; ?>

        <!-- بطاقة الفعالية -->
        <div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="h-44 sm:h-56 bg-gradient-to-br from-brand-200 to-brand-300 relative">
                <?php if (!empty($event['cover_image_path'])): ?>
                    <img src="<?= url('/events/' . (int) $event['id'] . '/cover') ?>" alt="<?= e((string) $event['title']) ?>"
                         class="w-full h-full object-cover" loading="lazy">
                <?php else: ?>
                    <div class="w-full h-full flex items-center justify-center text-brand-300 text-6xl">
                        <i class="fa-regular fa-images"></i>
                    </div>
                <?php endif; ?>

                <div class="absolute top-4 right-4">
                    <span class="inline-flex items-center gap-2 text-xs font-bold text-white bg-black/40 backdrop-blur px-3 py-1.5 rounded-full">
                        <i class="fa-solid fa-camera-retro"></i> لحظة
                    </span>
                </div>
            </div>

            <div class="p-6 sm:p-8 text-center">
                <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 break-words"><?= e((string) $event['title']) ?></h1>

                <?php if (!empty($event['description'])): ?>
                    <p class="text-sm text-gray-600 leading-8 mt-3 whitespace-pre-line"><?= e((string) $event['description']) ?></p>
                <?php endif; ?>

                <!-- مؤشرات سريعة -->
                <div class="mt-5 flex flex-wrap items-center justify-center gap-2 text-xs font-bold">
                    <?php if ($limit !== null): ?>
                        <span class="inline-flex items-center gap-1.5 text-gray-600 bg-gray-50 border border-gray-100 px-3 py-1.5 rounded-lg">
                            <i class="fa-solid fa-images text-brand-500"></i>
                            <span id="media-used"><?= (int) $used ?></span> / <?= (int) $limit ?> صورة
                        </span>
                    <?php endif; ?>
                    <?php if ($albums !== []): ?>
                        <span class="inline-flex items-center gap-1.5 text-gray-600 bg-gray-50 border border-gray-100 px-3 py-1.5 rounded-lg">
                            <i class="fa-solid fa-folder-open text-brand-500"></i>
                            <?= count($albums) ?> ألبوم
                        </span>
                    <?php endif; ?>
                    <span class="inline-flex items-center gap-1.5 text-gray-600 bg-gray-50 border border-gray-100 px-3 py-1.5 rounded-lg">
                        <i class="fa-solid fa-shield-halved text-brand-500"></i>
                        بدون ضغط
                    </span>
                </div>

                <!-- تبويب «صوري» — ظاهر دائمًا -->
                <a href="#my-uploads-section" id="my-uploads-link"
                   class="mt-4 inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-brand-50 hover:bg-brand-100 text-brand-700 text-xs font-bold transition">
                    <i class="fa-regular fa-images ml-1"></i>
                    <span id="my-uploads-label">صوري (<?= (int) $myUploadsCount ?>) — صورك التي رفعتها</span>
                </a>

                <!-- قسم «صوري» -->
                <div id="my-uploads-section" class="mt-5 pt-5 border-t border-gray-100 text-right">
                    <p class="text-[11px] font-bold text-gray-500 mb-3 flex items-center gap-1.5">
                        <i class="fa-solid fa-mobile-screen-button text-brand-500"></i>
                        صورك على هذا الجهاز — محفوظة حتى بعد إغلاق الصفحة
                    </p>

                    <p id="my-uploads-empty"
                       class="text-xs text-gray-400 leading-6 rounded-xl bg-gray-50 border border-dashed border-gray-200 p-4 <?= $myUploadsCount > 0 ? 'hidden' : '' ?>">
                        لم ترفع صورًا من هذا الجهاز بعد — ستظهر صورك هنا تلقائيًا بعد الرفع.
                    </p>

                    <div id="my-uploads-grid" class="grid grid-cols-3 sm:grid-cols-6 gap-2 <?= $myUploads === [] ? 'hidden' : '' ?>">
                        <?php foreach ($myUploads as $item): ?>
                            <?php
                            $mediaId = (int) $item['id'];
                            $state = $statusLabels[(string) $item['status']] ?? $statusLabels['pending'];
                            ?>
                            <a href="<?= url('/e/' . $event['slug'] . '/my-uploads') ?>"
                               class="group relative block aspect-square rounded-xl overflow-hidden bg-gray-100 border border-gray-100"
                               title="<?= e($state['label']) ?>">
                                <img src="<?= url('/e/' . $event['slug'] . '/media/' . $mediaId . '/600.jpg') ?>"
                                     alt="صورة رفعتها" loading="lazy" decoding="async"
                                     class="w-full h-full object-cover group-hover:scale-105 transition">
                                <span class="absolute bottom-1 right-1 inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[9px] font-bold <?= e($state['class']) ?>">
                                    <i class="fa-solid <?= e($state['icon']) ?>"></i>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    </div>

                    <a id="my-uploads-all" href="<?= url('/e/' . $event['slug'] . '/my-uploads') ?>"
                       class="mt-3 inline-flex items-center gap-1 text-[11px] font-bold text-brand-600 hover:text-brand-700 <?= $myUploadsCount > count($myUploads) ? '' : 'hidden' ?>">
                        عرض كل صوري (<span id="my-uploads-all-count"><?= (int) $myUploadsCount ?></span>)
                        <i class="fa-solid fa-arrow-left"></i>
                    </a>

                    <?php if (!empty($personalUrl)): ?>
                        <!-- احتياطي: رابط يحمل الرمز — يعمل حتى لو فُقدت كوكيز الجهاز -->
                        <div class="mt-4 rounded-xl bg-gray-50 border border-gray-100 p-3 text-right">
                            <p class="text-[10px] font-bold text-gray-500 mb-1.5">
                                <i class="fa-solid fa-floppy-disk text-brand-500 ml-1"></i>
                                احفظ رابط صورك — يفتحها من أي جهاز أو بعد حذف بيانات المتصفح
                            </p>
                            <div class="flex items-center gap-2">
                                <input type="text" id="guest-personal-link" readonly value="<?= e($personalUrl) ?>" dir="ltr"
                                       class="flex-1 min-w-0 px-2 py-1.5 rounded-lg border border-gray-200 bg-white text-[10px]">
                                <button type="button" id="guest-copy-personal"
                                        class="w-8 h-8 shrink-0 inline-flex items-center justify-center rounded-lg border border-gray-200 text-gray-500 hover:text-brand-600 transition">
                                    <i class="fa-regular fa-copy text-xs"></i>
                                </button>
                            </div>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="<?= url('/e/' . $event['slug'] . '/switch') ?>" class="mt-3">
                        <?= csrf_field() ?>
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 text-[11px] font-bold text-gray-500 hover:text-brand-600">
                            <i class="fa-solid fa-arrows-rotate"></i> لست <?= e($identityName) ?>؟ تبديل الهوية
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- ─────────── بوابة كلمة المرور ─────────── -->
        <div id="password-panel" class="mt-5 <?= $requiresPassword ? '' : 'hidden' ?>">
            <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 sm:p-8">
                <div class="text-center">
                    <div class="w-14 h-14 rounded-2xl bg-brand-50 text-brand-600 flex items-center justify-center text-2xl mx-auto">
                        <i class="fa-solid fa-lock"></i>
                    </div>
                    <h2 class="font-extrabold text-gray-900 mt-4">هذه الفعالية محمية</h2>
                    <p class="text-xs text-gray-500 leading-7 mt-2">
                        أدخل كلمة مرور الفعالية للمتابعة ورفع صورك.
                    </p>
                </div>

                <form id="password-form" class="mt-6 space-y-4" autocomplete="off">
                    <?= csrf_field() ?>
                    <div>
                        <label for="event-password" class="block text-xs font-bold text-gray-600 mb-2">كلمة مرور الفعالية</label>
                        <div class="relative">
                            <input type="password" id="event-password" name="password" required
                                   class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 pl-11 text-sm text-gray-900 focus:bg-white focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100 transition"
                                   placeholder="••••••••">
                            <i class="fa-solid fa-key absolute top-1/2 -translate-y-1/2 right-4 text-gray-300"></i>
                        </div>
                    </div>

                    <p id="password-error" class="hidden text-xs font-bold text-red-600 bg-red-50 border border-red-100 rounded-xl px-4 py-3"></p>

                    <button type="submit" id="password-submit"
                            class="w-full px-5 py-3.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-sm font-extrabold shadow-sm transition disabled:opacity-60">
                        <i class="fa-solid fa-arrow-left ml-1"></i> فتح الرفع
                    </button>
                </form>
            </div>
        </div>

        <!-- ─────────── لوحة الرفع ─────────── -->
        <div id="upload-panel" class="mt-5 <?= $requiresPassword ? 'hidden' : '' ?>">
            <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 sm:p-8">

                <?php if ($uploadClosed): ?>
                    <!-- الرفع مغلق -->
                    <div class="text-center py-6">
                        <div class="w-14 h-14 rounded-2xl bg-gray-100 text-gray-400 flex items-center justify-center text-2xl mx-auto">
                            <i class="fa-solid fa-lock"></i>
                        </div>
                        <h2 class="font-extrabold text-gray-900 mt-4">الرفع غير متاح الآن</h2>
                        <p class="text-xs text-gray-500 leading-7 mt-2">
                            <?php if ($isExpired): ?>
                                انتهت صلاحية رفع الصور لهذه الفعالية.
                            <?php elseif ((string) ($event['status'] ?? 'active') !== 'active'): ?>
                                انتهت هذه الفعالية ولم يعد الرفع متاحًا.
                            <?php else: ?>
                                أوقف المضيف رفع الصور مؤقتًا لهذه الفعالية.
                            <?php endif; ?>
                        </p>
                    </div>
                <?php else: ?>

                    <!-- اختيار الألبوم -->
                    <?php if ($albums !== []): ?>
                        <div class="mb-6">
                            <label class="block text-xs font-bold text-gray-600 mb-2">
                                <i class="fa-solid fa-folder-open text-brand-500 ml-1"></i>
                                اختر الألبوم (اختياري)
                            </label>
                            <div id="album-list" class="flex flex-wrap gap-2">
                                <label class="album-chip cursor-pointer">
                                    <input type="radio" name="album_id" value="" class="hidden" checked>
                                    <span class="inline-flex items-center gap-1.5 text-xs font-bold text-gray-600 bg-gray-50 border border-gray-100 px-3 py-2 rounded-lg transition">
                                        <i class="fa-solid fa-images"></i> بدون ألبوم
                                    </span>
                                </label>
                                <?php foreach ($albums as $album): ?>
                                    <label class="album-chip cursor-pointer">
                                        <input type="radio" name="album_id" value="<?= (int) $album['id'] ?>" class="hidden">
                                        <span class="inline-flex items-center gap-1.5 text-xs font-bold text-gray-600 bg-gray-50 border border-gray-100 px-3 py-2 rounded-lg transition">
                                            <i class="fa-solid fa-folder-open"></i> <?= e((string) $album['title']) ?>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- هوية الضيف -->
                    <div class="mb-6 flex items-center justify-between gap-3 rounded-xl bg-brand-50/60 border border-brand-100 px-4 py-3">
                        <p class="text-xs font-bold text-brand-800 min-w-0 truncate">
                            <i class="fa-regular fa-user text-brand-500 ml-1"></i>
                            ترفع باسم: <span class="font-extrabold"><?= e($identityName) ?></span>
                        </p>
                        <form method="post" action="<?= url('/e/' . $event['slug'] . '/switch') ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="text-[11px] font-bold text-brand-600 hover:text-brand-700 whitespace-nowrap">
                                تغيير
                            </button>
                        </form>
                    </div>

                    <!-- منطقة السحب والإفلات -->
                    <div id="drop-zone"
                         class="relative rounded-2xl border-2 border-dashed border-brand-200 bg-brand-50/50 px-4 py-8 sm:py-10 text-center transition cursor-pointer hover:border-brand-400 hover:bg-brand-50">
                        <input type="file" id="file-input" class="hidden" multiple
                               accept="image/jpeg,image/png,image/gif,image/webp,.jpg,.jpeg,.png,.gif,.webp">
                        <div class="w-16 h-16 rounded-2xl bg-white text-brand-500 shadow-sm flex items-center justify-center text-3xl mx-auto">
                            <i class="fa-solid fa-cloud-arrow-up"></i>
                        </div>
                        <p class="font-extrabold text-gray-900 mt-4">اضغط لاختيار صورك</p>
                        <p class="text-xs text-gray-500 mt-1.5">أو اسحب الصور وأفلتها هنا</p>
                        <p class="text-[11px] text-gray-400 mt-3">
                            JPG · JPEG · PNG · GIF · WebP — حتى <?= (int) $maxSizeMb ?> ميجابايت للصورة · بدون ضغط
                        </p>
                    </div>

                    <!-- قائمة الملفات -->
                    <ul id="upload-list" class="mt-5 space-y-3 empty:hidden"></ul>

                    <!-- الرسائل -->
                    <div id="upload-alert" class="hidden mt-5 rounded-xl text-sm font-bold px-4 py-3"></div>

                    <!-- ملاحظة -->
                    <p class="text-center text-[11px] text-gray-400 mt-6 leading-6">
                        <i class="fa-solid fa-shield-halved ml-1"></i>
                        صورك تُحفظ بجودتها الأصلية تمامًا، وتظهر في المعرض بعد موافقة المضيف.
                    </p>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($guestbookEnabled && !$isExpired && (string) $event['status'] === 'active'): ?>
            <!-- سجل الضيوف: رسالة نصية أو صوتية -->
            <div id="guestbook-panel" class="mt-5">
                <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 sm:p-8">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="font-extrabold text-gray-900 flex items-center gap-2">
                            <span class="w-9 h-9 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center text-sm">
                                <i class="fa-solid fa-message"></i>
                            </span>
                            سجل الضيوف
                        </h2>
                        <span class="text-[11px] font-bold text-gray-400">اختياري</span>
                    </div>

                    <p class="text-xs text-gray-500 leading-7 mt-2">
                        شارك رسالة نصية أو تسجيلًا صوتيًا — تظهر للجميع بعد موافقة المضيف.
                    </p>

                    <div class="mt-4 flex gap-2">
                        <button type="button" data-gb-tab="text" class="gb-tab flex-1 px-3 py-2.5 rounded-xl text-xs font-bold bg-brand-50 text-brand-700">
                            <i class="fa-solid fa-pen ml-1"></i> رسالة نصية
                        </button>
                        <button type="button" data-gb-tab="audio" class="gb-tab flex-1 px-3 py-2.5 rounded-xl text-xs font-bold bg-gray-50 text-gray-600">
                            <i class="fa-solid fa-microphone ml-1"></i> رسالة صوتية
                        </button>
                    </div>

                    <!-- نص -->
                    <div id="gb-text" class="mt-4">
                        <textarea id="gb-message" rows="3" maxlength="<?= (int) $maxMessageChars ?>"
                                  class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm focus:bg-white focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100 transition"
                                  placeholder="اكتب رسالتك للعروسين…"></textarea>
                        <div class="flex items-center justify-between mt-1.5">
                            <span class="text-[11px] text-gray-400"><span id="gb-count">0</span> / <?= (int) $maxMessageChars ?></span>
                            <button type="button" id="gb-send-text"
                                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold transition disabled:opacity-50">
                                <i class="fa-solid fa-paper-plane ml-1"></i> إرسال
                            </button>
                        </div>
                    </div>

                    <!-- صوت -->
                    <div id="gb-audio" class="mt-4 hidden">
                        <div class="rounded-xl border border-dashed border-brand-200 bg-brand-50/40 p-4 text-center">
                            <button type="button" id="gb-record"
                                    class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-sm font-bold transition">
                                <i class="fa-solid fa-microphone ml-1"></i> ابدأ التسجيل
                            </button>
                            <p id="gb-timer" class="text-[11px] text-gray-500 mt-2" dir="ltr">0:00 / <?= (int) $maxAudioSeconds ?>s</p>
                            <p class="text-[11px] text-gray-400 mt-1">حتى <?= (int) $maxAudioSeconds ?> ثانية</p>
                        </div>

                        <audio id="gb-preview" controls class="hidden w-full mt-3"></audio>

                        <input type="file" id="gb-file" class="hidden" accept="audio/webm,audio/ogg,audio/mpeg,audio/mp4,audio/x-m4a,.webm,.ogg,.mp3,.m4a">

                        <div class="flex items-center gap-2 mt-3">
                            <button type="button" id="gb-pick-file"
                                    class="flex-1 px-3 py-2.5 rounded-xl border border-gray-200 text-gray-600 text-xs font-bold hover:bg-gray-50 transition">
                                <i class="fa-solid fa-folder-open ml-1"></i> اختيار ملف صوتي
                            </button>
                            <button type="button" id="gb-send-audio" disabled
                                    class="flex-1 px-3 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold transition disabled:opacity-40">
                                <i class="fa-solid fa-paper-plane ml-1"></i> إرسال الصوت
                            </button>
                        </div>
                    </div>

                    <div id="gb-alert" class="hidden mt-4 rounded-xl text-xs font-bold px-4 py-3"></div>
                </div>
            </div>

            <script id="lahdha-guestbook-config" type="application/json"
                    data-message-url="<?= e($messageUrl) ?>"
                    data-csrf="<?= e(csrf_token()) ?>"
                    data-max-chars="<?= (int) $maxMessageChars ?>"
                    data-max-seconds="<?= (int) $maxAudioSeconds ?>"
                    data-max-bytes="<?= (int) config('upload.max_audio_mb', 10) * 1024 * 1024 ?>"></script>
        <?php endif; ?>

        <p class="text-center text-xs text-gray-400 mt-6">
            Powered by <span class="font-bold text-brand-600">لحظة</span>
        </p>
    </div>
</section>

<script id="lahdha-upload-config"
        type="application/json"
        data-upload-url="<?= e($uploadUrl) ?>"
        data-media-base="<?= url('/e/' . $event['slug'] . '/media') ?>"
        data-verify-url="<?= e($verifyUrl) ?>"
        data-csrf="<?= e(csrf_token()) ?>"
        data-max-size="<?= (int) $maxSizeMb * 1024 * 1024 ?>"
        data-max-size-mb="<?= (int) $maxSizeMb ?>"
        data-remaining="<?= $remaining === null ? '' : (int) $remaining ?>"
        data-limit="<?= $limit === null ? '' : (int) $limit ?>"></script>

<?= guest_token_config() ?>

<script>
    // إذا كانت له صور سابقة، ننتقل مباشرة إلى قسم «صوري» ليراها فور المسح
    (function () {
        var count = <?= (int) $myUploadsCount ?>;
        var section = document.getElementById('my-uploads-section');
        if (count > 0 && section) {
            setTimeout(function () {
                section.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }, 350);
        }
    })();
</script>

<script>
    (function () {
        var button = document.getElementById('guest-copy-personal');
        var input = document.getElementById('guest-personal-link');
        if (!button || !input) { return; }
        button.addEventListener('click', function () {
            var done = function () {
                var icon = button.querySelector('i');
                if (!icon) { return; }
                icon.className = 'fa-solid fa-check text-green-600 text-xs';
                setTimeout(function () { icon.className = 'fa-regular fa-copy text-xs'; }, 1600);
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
