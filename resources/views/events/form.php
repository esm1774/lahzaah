<?php
/**
 * نموذج إنشاء/تعديل فعالية.
 * @var string $mode create|edit
 * @var array<string, mixed>|null $event
 * @var array<string, mixed> $plan
 * @var array<string, mixed> $limits
 * @var array<int, string> $errors
 * @var array<string, mixed> $old
 */
$mode = $mode ?? 'create';
$event = $event ?? null;
$plan = $plan ?? [];
$limits = $limits ?? [];
$errors = $errors ?? [];
$old = array_merge([
    'title'              => '',
    'description'       => '',
    'event_date'        => '',
    'expires_at'        => '',
    'upload_enabled'    => 1,
    'guestbook_enabled' => 1,
    'live_wall_enabled' => 0,
    'live_wall_passcode' => '',
    'hide_guest_names'  => 0,
], $old ?? []);

$isEdit = $mode === 'edit';
$action = $isEdit ? url('/events/' . (int) $event['id'] . '/update') : url('/events');
$maxDays = ($plan['code'] ?? 'free') === 'free'
    ? (int) config('upload.free_max_days', 30)
    : (int) config('upload.paid_max_days', 365);
$maxUploads = $limits['max_media'] ?? ($limits['max_uploads'] ?? 500);
?>

<section class="bg-gray-50 min-h-[80vh] py-10">
    <div class="container mx-auto px-4 max-w-3xl">

        <div class="mb-8">
            <a href="<?= url('/events') ?>" class="text-xs font-bold text-gray-500 hover:text-brand-600 transition">
                <i class="fa-solid fa-arrow-right ml-1"></i> عودة إلى فعالياتي
            </a>
            <h1 class="text-2xl md:text-3xl font-extrabold text-gray-900 mt-2">
                <?= $isEdit ? 'تعديل الفعالية' : 'فعالية جديدة' ?>
            </h1>
            <p class="text-sm text-gray-500 mt-1">
                <?= $isEdit
                    ? 'حدّث بيانات الفعالية — التغييرات تُحفظ فورًا.'
                    : 'أنشئ فعالية وشارك رابطها أو رمز QR مع ضيوفك.' ?>
            </p>
        </div>

        <?php if ($errors !== []): ?>
            <div class="mb-6 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-sm p-5 space-y-2">
                <?php foreach ($errors as $err): ?>
                    <p><i class="fa-solid fa-circle-exclamation ml-1"></i> <?= e($err) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= $action ?>" enctype="multipart/form-data" class="space-y-6">
            <?= csrf_field() ?>

            <!-- المعلومات الأساسية -->
            <div class="bg-white rounded-2xl border border-gray-100 p-6">
                <h2 class="font-extrabold text-gray-900 mb-5 flex items-center gap-2">
                    <span class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center text-sm">
                        <i class="fa-solid fa-circle-info"></i>
                    </span>
                    معلومات الفعالية
                </h2>

                <div class="space-y-5">
                    <div>
                        <label for="title" class="block text-sm font-bold text-gray-700 mb-1.5">اسم الفعالية *</label>
                        <input type="text" id="title" name="title" required maxlength="255" value="<?= e((string) $old['title']) ?>"
                               class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:border-brand-500 focus:ring-2 focus:ring-brand-100 outline-none transition text-sm"
                               placeholder="مثال: حفل زفاف أحمد وسارة">
                    </div>

                    <div>
                        <label for="description" class="block text-sm font-bold text-gray-700 mb-1.5">وصف قصير</label>
                        <textarea id="description" name="description" rows="3" maxlength="5000"
                                  class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:border-brand-500 focus:ring-2 focus:ring-brand-100 outline-none transition text-sm"
                                  placeholder="اكتب جملة ترحيب للضيوف…"><?= e((string) $old['description']) ?></textarea>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="event_date" class="block text-sm font-bold text-gray-700 mb-1.5">تاريخ الفعالية</label>
                            <input type="datetime-local" id="event_date" name="event_date" value="<?= e((string) $old['event_date']) ?>"
                                   class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:border-brand-500 focus:ring-2 focus:ring-brand-100 outline-none transition text-sm">
                        </div>
                        <div>
                            <label for="expires_at" class="block text-sm font-bold text-gray-700 mb-1.5">تاريخ انتهاء الرفع</label>
                            <input type="datetime-local" id="expires_at" name="expires_at" value="<?= e((string) $old['expires_at']) ?>"
                                   class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:border-brand-500 focus:ring-2 focus:ring-brand-100 outline-none transition text-sm">
                            <p class="text-xs text-gray-400 mt-1.5">الحد الأقصى حسب باقتك: <?= $maxDays ?> يومًا.</p>
                        </div>
                    </div>

                    <div>
                        <label for="cover" class="block text-sm font-bold text-gray-700 mb-1.5">صورة الغلاف (اختياري)</label>
                        <input type="file" id="cover" name="cover" accept="image/jpeg,image/png,image/gif,image/webp,.jpg,.jpeg,.png,.gif,.webp"
                               class="w-full text-xs text-gray-600 file:mr-3 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:bg-brand-50 file:text-brand-700 file:font-bold hover:file:bg-brand-100 transition">
                        <p class="text-xs text-gray-400 mt-1.5">
                            JPEG أو PNG أو GIF أو WebP — بحد أقصى <?= (int) config('upload.max_cover_mb', 10) ?> ميجابايت.
                        </p>
                        <?php if ($isEdit && !empty($event['cover_image_path'])): ?>
                            <div class="mt-3 flex items-center gap-3">
                                <img src="<?= url('/events/' . (int) $event['id'] . '/cover') ?>" alt="صورة الغلاف الحالية"
                                     class="w-20 h-14 rounded-lg object-cover border border-gray-100">
                                <label class="text-xs font-bold text-gray-600 flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="remove_cover" value="1" class="accent-brand-600">
                                    إزالة صورة الغلاف
                                </label>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- الحماية -->
            <div class="bg-white rounded-2xl border border-gray-100 p-6">
                <h2 class="font-extrabold text-gray-900 mb-5 flex items-center gap-2">
                    <span class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center text-sm">
                        <i class="fa-solid fa-lock"></i>
                    </span>
                    كلمة مرور الفعالية
                </h2>

                <label for="password" class="block text-sm font-bold text-gray-700 mb-1.5">كلمة مرور (اختياري)</label>
                <input type="password" id="password" name="password" autocomplete="new-password"
                       class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:border-brand-500 focus:ring-2 focus:ring-brand-100 outline-none transition text-sm"
                       placeholder="<?= $isEdit && !empty($event['password_hash']) ? 'تُركت كلمة المرور الحالية — اكتب كلمة جديدة لتغييرها' : 'اتركها فارغة ليدخل الجميع دون كلمة مرور' ?>">
                <p class="text-xs text-gray-400 mt-1.5">
                    عندما تكون كلمة المرور موجودة يطلبها الضيف قبل الرفع، وتُخزَّن مشفّرة بخوارزمية password_hash.
                </p>
            </div>

            <!-- المزايا -->
            <div class="bg-white rounded-2xl border border-gray-100 p-6">
                <h2 class="font-extrabold text-gray-900 mb-5 flex items-center gap-2">
                    <span class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center text-sm">
                        <i class="fa-solid fa-sliders"></i>
                    </span>
                    مزايا الفعالية
                </h2>

                <div class="space-y-3">
                    <label class="flex items-start gap-3 p-4 rounded-xl border border-gray-200 hover:border-brand-200 transition cursor-pointer">
                        <input type="checkbox" name="upload_enabled" value="1" class="mt-1 accent-brand-600"
                            <?= (int) $old['upload_enabled'] === 1 ? 'checked' : '' ?>>
                        <span>
                            <span class="block text-sm font-bold text-gray-800">تفعيل رفع الصور</span>
                            <span class="block text-xs text-gray-500 mt-0.5">الحد الأقصى <?= (int) $maxUploads ?> صورة حسب باقتك.</span>
                        </span>
                    </label>

                    <label class="flex items-start gap-3 p-4 rounded-xl border border-gray-200 hover:border-brand-200 transition cursor-pointer">
                        <input type="checkbox" name="guestbook_enabled" value="1" class="mt-1 accent-brand-600"
                            <?= (int) $old['guestbook_enabled'] === 1 ? 'checked' : '' ?>>
                        <span>
                            <span class="block text-sm font-bold text-gray-800">تفعيل سجل الضيوف</span>
                            <span class="block text-xs text-gray-500 mt-0.5">يسمح للضيوف بكتابة رسائل نصية وصوتية للفعالية.</span>
                        </span>
                    </label>

                    <label class="flex items-start gap-3 p-4 rounded-xl border border-gray-200 hover:border-brand-200 transition cursor-pointer">
                        <input type="checkbox" name="live_wall_enabled" value="1" class="mt-1 accent-brand-600"
                            <?= (int) $old['live_wall_enabled'] === 1 ? 'checked' : '' ?>>
                        <span>
                            <span class="block text-sm font-bold text-gray-800">تفعيل الجدار الحي</span>
                            <span class="block text-xs text-gray-500 mt-0.5">عرض الصور لحظيًا على شاشة الحفل برمز مرور منفصل.</span>
                        </span>
                    </label>

                    <div id="wall-passcode-wrap" class="hidden">
                        <label for="live_wall_passcode" class="block text-sm font-bold text-gray-700 mb-1.5">رمز الجدار الحي</label>
                        <input type="text" id="live_wall_passcode" name="live_wall_passcode" maxlength="50" autocomplete="off"
                               class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:border-brand-500 focus:ring-2 focus:ring-brand-100 outline-none transition text-sm"
                               placeholder="مثال: 4821">
                        <p class="text-xs text-gray-400 mt-1.5">رمز رقمي يظهر على شاشة الحفل فقط — يختلف عن كلمة مرور الفعالية.</p>
                    </div>

                    <label class="flex items-start gap-3 p-4 rounded-xl border border-gray-200 hover:border-brand-200 transition cursor-pointer">
                        <input type="checkbox" name="hide_guest_names" value="1" class="mt-1 accent-brand-600"
                            <?= (int) ($old['hide_guest_names'] ?? 0) === 1 ? 'checked' : '' ?>>
                        <span>
                            <span class="block text-sm font-bold text-gray-800">إخفاء أسماء الضيوف على الجدار الحي</span>
                            <span class="block text-xs text-gray-500 mt-0.5">مناسب لوضع العرض على شاشة القاعة — الصور تظهر بدون أسماء.</span>
                        </span>
                    </label>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row items-center gap-3 justify-end">
                <a href="<?= url('/events') ?>" class="px-6 py-3 rounded-xl border border-gray-200 text-gray-600 font-bold text-sm hover:bg-gray-50 transition">
                    إلغاء
                </a>
                <button type="submit" class="px-8 py-3 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-sm shadow-lg shadow-brand-600/25 transition">
                    <i class="fa-solid fa-floppy-disk ml-1"></i>
                    <?= $isEdit ? 'حفظ التعديلات' : 'إنشاء الفعالية' ?>
                </button>
            </div>
        </form>
    </div>
</section>

<script>
    (function () {
        var toggle = document.getElementById('live_wall_enabled');
        var wrap = document.getElementById('wall-passcode-wrap');
        if (!toggle || !wrap) { return; }
        function sync() {
            wrap.classList.toggle('hidden', !toggle.checked);
        }
        toggle.addEventListener('change', sync);
        sync();
    })();
</script>
