<?php /** @var array $plans */ ?>
<div class="space-y-4">
    <?php if ($error): ?><div class="rounded-xl bg-red-50 border border-red-100 text-red-700 text-xs font-bold p-3"><?= e($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="rounded-xl bg-green-50 border border-green-100 text-green-700 text-xs font-bold p-3"><?= e($success) ?></div><?php endif; ?>

    <?php foreach ($plans as $p): ?>
        <form method="post" action="<?= url('/admin/plans/save') ?>" class="bg-white rounded-2xl border border-gray-100 p-5">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">

            <div class="flex items-center justify-between gap-3 mb-4">
                <div class="flex items-center gap-2">
                    <span class="px-2 py-1 rounded-lg bg-gray-100 text-[10px] font-bold font-mono"><?= e((string) $p['code']) ?></span>
                    <h3 class="font-extrabold text-gray-900 text-sm"><?= e((string) $p['name_ar']) ?></h3>
                </div>
                <label class="flex items-center gap-2 text-[11px] font-bold text-gray-500">
                    <input type="checkbox" name="is_active" <?= !empty($p['is_active']) ? 'checked' : '' ?> class="accent-brand-600"> مفعّلة
                </label>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <label class="block"><span class="text-[10px] text-gray-500 font-bold">الاسم</span>
                    <input name="name_ar" value="<?= e((string) $p['name_ar']) ?>" class="w-full mt-1 rounded-lg border border-gray-200 bg-gray-50 px-2 py-2 text-xs"></label>
                <label class="block"><span class="text-[10px] text-gray-500 font-bold">الرمز</span>
                    <input name="code" value="<?= e((string) $p['code']) ?>" class="w-full mt-1 rounded-lg border border-gray-200 bg-gray-50 px-2 py-2 text-xs font-mono"></label>
                <label class="block"><span class="text-[10px] text-gray-500 font-bold">السعر</span>
                    <input name="price" type="number" step="0.01" value="<?= e((string) $p['price']) ?>" class="w-full mt-1 rounded-lg border border-gray-200 bg-gray-50 px-2 py-2 text-xs"></label>
                <label class="block"><span class="text-[10px] text-gray-500 font-bold">الدورة</span>
                    <select name="billing" class="w-full mt-1 rounded-lg border border-gray-200 bg-gray-50 px-2 py-2 text-xs">
                        <option value="once" <?= (string) $p['billing'] === 'once' ? 'selected' : '' ?>>مرة واحدة</option>
                        <option value="monthly" <?= (string) $p['billing'] === 'monthly' ? 'selected' : '' ?>>شهري</option>
                    </select></label>
                <label class="block"><span class="text-[10px] text-gray-500 font-bold">أقصى فعاليات</span>
                    <input name="max_events" type="number" value="<?= (int) $p['max_events'] ?>" class="w-full mt-1 rounded-lg border border-gray-200 bg-gray-50 px-2 py-2 text-xs"></label>
                <label class="block"><span class="text-[10px] text-gray-500 font-bold">أقصى صور/فعالية</span>
                    <input name="max_media_per_event" type="number" value="<?= (int) $p['max_media_per_event'] ?>" class="w-full mt-1 rounded-lg border border-gray-200 bg-gray-50 px-2 py-2 text-xs"></label>
                <label class="block"><span class="text-[10px] text-gray-500 font-bold">مساحة (GB)</span>
                    <input name="storage_quota_gb" type="number" value="<?= (int) $p['storage_quota_gb'] ?>" class="w-full mt-1 rounded-lg border border-gray-200 bg-gray-50 px-2 py-2 text-xs"></label>
                <label class="block"><span class="text-[10px] text-gray-500 font-bold">أقصى مدة فيديو (ث)</span>
                    <input name="max_video_seconds" type="number" value="<?= (int) $p['max_video_seconds'] ?>" class="w-full mt-1 rounded-lg border border-gray-200 bg-gray-50 px-2 py-2 text-xs"></label>
            </div>

            <div class="flex flex-wrap gap-4 mt-3 text-[11px] font-bold text-gray-600">
                <label class="flex items-center gap-1"><input type="checkbox" name="allow_video" <?= !empty($p['allow_video']) ? 'checked' : '' ?> class="accent-brand-600"> فيديو</label>
                <label class="flex items-center gap-1"><input type="checkbox" name="allow_guestbook" <?= !empty($p['allow_guestbook']) ? 'checked' : '' ?> class="accent-brand-600"> سجل الضيوف</label>
                <label class="flex items-center gap-1"><input type="checkbox" name="allow_live_wall" <?= !empty($p['allow_live_wall']) ? 'checked' : '' ?> class="accent-brand-600"> الجدار الحي</label>
            </div>

            <button class="mt-4 px-4 py-2 rounded-xl bg-brand-600 text-white text-[11px] font-bold">حفظ الباقة</button>
        </form>
    <?php endforeach; ?>

    <form method="post" action="<?= url('/admin/plans/save') ?>" class="bg-white rounded-2xl border border-dashed border-gray-200 p-5">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="0">
        <h3 class="font-extrabold text-gray-900 text-sm mb-3">إضافة باقة</h3>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <input name="code" required placeholder="الرمز (english)" class="rounded-lg border border-gray-200 bg-gray-50 px-2 py-2 text-xs font-mono">
            <input name="name_ar" required placeholder="الاسم بالعربية" class="rounded-lg border border-gray-200 bg-gray-50 px-2 py-2 text-xs">
            <input name="price" type="number" step="0.01" value="0" class="rounded-lg border border-gray-200 bg-gray-50 px-2 py-2 text-xs">
            <input name="max_media_per_event" type="number" value="500" class="rounded-lg border border-gray-200 bg-gray-50 px-2 py-2 text-xs">
        </div>
        <label class="flex items-center gap-2 text-[11px] font-bold text-gray-600 mt-3"><input type="checkbox" name="is_active" checked class="accent-brand-600"> مفعّلة</label>
        <button class="mt-3 px-4 py-2 rounded-xl bg-gray-900 text-white text-[11px] font-bold">إنشاء</button>
    </form>
</div>
