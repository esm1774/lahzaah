<?php
/** @var array $event @var array|null $owner @var array $stats @var array $media @var array $messages @var array $zips @var array $plans */
$expired = !empty($event['expires_at']) && strtotime((string) $event['expires_at']) < time();
?>
<div class="space-y-4">
    <?php if ($error): ?><div class="rounded-xl bg-red-50 border border-red-100 text-red-700 text-xs font-bold p-3"><?= e($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="rounded-xl bg-green-50 border border-green-100 text-green-700 text-xs font-bold p-3"><?= e($success) ?></div><?php endif; ?>

    <div class="bg-white rounded-2xl border border-gray-100 p-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h2 class="text-lg font-extrabold text-gray-900"><?= e((string) $event['title']) ?></h2>
                <p class="text-[11px] text-gray-400 font-mono" dir="ltr"><?= e((string) $event['slug']) ?></p>
                <p class="text-[11px] text-gray-500 mt-2">
                    المالك: <?= $owner ? '<a class="font-bold text-brand-600 hover:underline" href="' . url('/admin/users/' . (int) $owner['id']) . '">' . e((string) $owner['email']) . '</a>' : '—' ?>
                    · النوع: <?= e((string) $event['event_type']) ?>
                    · الحالة: <?= e((string) $event['status']) ?>
                    <?= $expired ? ' · <span class="text-red-600 font-bold">منتهية</span>' : '' ?>
                </p>
                <p class="text-[11px] text-gray-500 mt-1">
                    <?= (int) ($stats['total'] ?? 0) ?> صورة · <?= (int) ($stats['guests'] ?? 0) ?> ضيف
                    · الرفع: <?= !empty($event['upload_enabled']) ? 'مفتوح' : 'مغلق' ?>
                    · الجدار: <?= !empty($event['live_wall_enabled']) ? 'مفعّل' : 'متوقف' ?>
                </p>
            </div>
            <div class="flex gap-2">
                <a href="<?= url('/e/' . $event['slug']) ?>" target="_blank" class="px-3 py-2 rounded-xl bg-gray-100 text-gray-700 text-[11px] font-bold">صفحة الضيف</a>
                <a href="<?= url('/gallery/' . $event['slug']) ?>" target="_blank" class="px-3 py-2 rounded-xl bg-gray-100 text-gray-700 text-[11px] font-bold">المعرض</a>
            </div>
        </div>
    </div>

    <div class="grid lg:grid-cols-2 gap-4">
        <div class="bg-white rounded-2xl border border-gray-100 p-5">
            <h3 class="font-extrabold text-gray-900 text-sm mb-3">إجراءات</h3>
            <div class="flex flex-wrap gap-2">
                <form method="post" action="<?= url('/admin/events/' . (int) $event['id'] . '/action') ?>"><?= csrf_field() ?>
                    <input type="hidden" name="do" value="toggle_upload">
                    <button class="px-3 py-2 rounded-xl bg-gray-100 text-gray-700 text-[11px] font-bold"><?= !empty($event['upload_enabled']) ? 'إغلاق الرفع' : 'فتح الرفع' ?></button>
                </form>
                <form method="post" action="<?= url('/admin/events/' . (int) $event['id'] . '/action') ?>"><?= csrf_field() ?>
                    <input type="hidden" name="do" value="<?= (string) $event['status'] === 'active' ? 'end' : 'activate' ?>">
                    <button class="px-3 py-2 rounded-xl bg-amber-50 text-amber-700 text-[11px] font-bold"><?= (string) $event['status'] === 'active' ? 'إنهاء الفعالية' : 'تنشيط' ?></button>
                </form>
                <form method="post" action="<?= url('/admin/events/' . (int) $event['id'] . '/action') ?>" class="flex items-center gap-1"><?= csrf_field() ?>
                    <input type="hidden" name="do" value="extend">
                    <input type="number" name="days" value="7" min="1" max="365" class="w-16 rounded-lg border border-gray-200 px-2 py-2 text-[11px]">
                    <button class="px-3 py-2 rounded-xl bg-emerald-50 text-emerald-700 text-[11px] font-bold">تمديد (أيام)</button>
                </form>
            </div>

            <div class="mt-4 rounded-xl bg-gray-50 p-3 text-[11px] text-gray-600">
                <p><span class="font-bold">التصريح:</span> <?= e((string) ($event['pass_started_at'] ?? 'لم يُفعّل')) ?></p>
                <p class="mt-1"><span class="font-bold">نهاية الرفع:</span> <?= e((string) ($event['upload_until'] ?? '—')) ?></p>
                <p class="mt-1"><span class="font-bold">نهاية التحميل:</span> <?= e((string) ($event['grace_until'] ?? '—')) ?></p>
            </div>

            <div class="flex flex-wrap gap-2 mt-3">
                <form method="post" action="<?= url('/admin/events/' . (int) $event['id'] . '/action') ?>"><?= csrf_field() ?>
                    <input type="hidden" name="do" value="activate_pass">
                    <button class="px-3 py-2 rounded-xl bg-brand-600 text-white text-[11px] font-bold">تفعيل التصريح (<?= (int) \Lahdha\Services\EventLifecycle::passDays() ?> أيام رفع)</button>
                </form>
                <form method="post" action="<?= url('/admin/events/' . (int) $event['id'] . '/action') ?>" class="flex items-center gap-1"><?= csrf_field() ?>
                    <input type="hidden" name="do" value="extend_grace">
                    <input type="number" name="days" value="30" min="1" max="365" class="w-16 rounded-lg border border-gray-200 px-2 py-2 text-[11px]">
                    <button class="px-3 py-2 rounded-xl bg-amber-50 text-amber-700 text-[11px] font-bold">تمديد التحميل</button>
                </form>
            </div>

            <form method="post" action="<?= url('/admin/events/' . (int) $event['id'] . '/action') ?>" class="mt-4 flex items-end gap-2"><?= csrf_field() ?>
                <input type="hidden" name="do" value="set_plan">
                <div class="flex-1">
                    <label class="block text-[10px] font-bold text-gray-500 mb-1">الباقة اللحظية</label>
                    <select name="plan_id" class="w-full rounded-lg border border-gray-200 bg-gray-50 px-2 py-2 text-[11px]">
                        <?php foreach ($plans as $p): ?>
                            <option value="<?= (int) $p['id'] ?>"><?= e((string) $p['name_ar']) ?> — <?= e((string) $p['price']) ?> ر.س</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button class="px-3 py-2 rounded-xl bg-brand-600 text-white text-[11px] font-bold">تطبيق</button>
            </form>

            <form method="post" action="<?= url('/admin/events/' . (int) $event['id'] . '/action') ?>" class="mt-3 flex items-end gap-2"><?= csrf_field() ?>
                <input type="hidden" name="do" value="transfer">
                <div class="flex-1">
                    <label class="block text-[10px] font-bold text-gray-500 mb-1">نقل الملكية (بريد المستخدم)</label>
                    <input type="email" name="email" required class="w-full rounded-lg border border-gray-200 bg-gray-50 px-2 py-2 text-[11px]">
                </div>
                <button class="px-3 py-2 rounded-xl bg-gray-900 text-white text-[11px] font-bold">نقل</button>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-red-100 p-5">
            <h3 class="font-extrabold text-red-600 text-sm mb-1">منطقة الخطر</h3>
            <p class="text-[11px] text-gray-500 leading-6">حذف نهائي لكل صور الفعالية ورسائلها وأرشيفاتها وقاعدة بياناتها. لا يمكن التراجع.</p>
            <form method="post" action="<?= url('/admin/events/' . (int) $event['id'] . '/action') ?>" class="mt-3 flex gap-2" onsubmit="return confirm('تأكيد الحذف النهائي؟')"><?= csrf_field() ?>
                <input type="hidden" name="do" value="purge">
                <input type="text" name="confirm_slug" required placeholder="<?= e((string) $event['slug']) ?>" class="flex-1 rounded-lg border border-red-200 bg-red-50 px-2 py-2 text-[11px] font-mono" dir="ltr">
                <button class="px-3 py-2 rounded-xl bg-red-600 text-white text-[11px] font-bold">حذف نهائي</button>
            </form>
        </div>
    </div>

    <div class="grid lg:grid-cols-2 gap-4">
        <div class="bg-white rounded-2xl border border-gray-100 p-5">
            <h3 class="font-extrabold text-gray-900 text-sm mb-3">أحدث الصور</h3>
            <div class="grid grid-cols-4 gap-2">
                <?php foreach ($media as $m): ?>
                    <a href="<?= url('/admin/media/' . (int) $m['id'] . '/file') ?>" target="_blank" class="block aspect-square rounded-lg bg-gray-100 overflow-hidden">
                        <img src="<?= url('/admin/media/' . (int) $m['id'] . '/file') ?>" alt="" class="w-full h-full object-cover" loading="lazy">
                    </a>
                <?php endforeach; ?>
            </div>
            <?php if ($media === []): ?><p class="text-xs text-gray-400">لا صور.</p><?php endif; ?>
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 p-5">
            <h3 class="font-extrabold text-gray-900 text-sm mb-3">آخر الرسائل وZIP</h3>
            <ul class="divide-y divide-gray-50 text-[11px]">
                <?php foreach ($messages as $m): ?>
                    <li class="py-2 flex justify-between gap-2">
                        <span class="text-gray-700 truncate"><?= e((string) ($m['guest_name'] ?: 'ضيف')) ?>: <?= e(mb_substr((string) ($m['message_text'] ?? 'رسالة صوتية'), 0, 40)) ?></span>
                        <span class="text-gray-400 shrink-0"><?= e((string) $m['status']) ?></span>
                    </li>
                <?php endforeach; ?>
                <?php foreach ($zips as $z): ?>
                    <li class="py-2 flex justify-between gap-2">
                        <span class="text-gray-700">ZIP #<?= (int) $z['id'] ?></span>
                        <span class="text-gray-400"><?= e((string) $z['status']) ?></span>
                    </li>
                <?php endforeach; ?>
                <?php if ($messages === [] && $zips === []): ?><li class="py-3 text-gray-400">لا عناصر.</li><?php endif; ?>
            </ul>
        </div>
    </div>
</div>
