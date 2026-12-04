<?php
/** @var array $stats @var array $health @var array $recent */
$kpis = [
    ['المستخدمون', $stats['users'], 'fa-users', 'text-brand-600 bg-brand-50', '/admin/users'],
    ['الفعاليات النشطة', $stats['active'], 'fa-calendar-check', 'text-emerald-600 bg-emerald-50', '/admin/events?status=active'],
    ['الصور', number_format($stats['media']), 'fa-image', 'text-sky-600 bg-sky-50', '/admin/moderation'],
    ['المعلّقة (صور)', $stats['pending'], 'fa-clock', 'text-amber-600 bg-amber-50', '/admin/moderation'],
    ['رسائل معلّقة', $stats['msg_pending'], 'fa-comment-dots', 'text-fuchsia-600 bg-fuchsia-50', '/admin/moderation?tab=messages'],
    ['المساحة', round($stats['storage'] / 1073741824, 2) . ' GB', 'fa-hard-drive', 'text-gray-600 bg-gray-100', null],
    ['الإيرادات', number_format($stats['revenue'], 2) . ' ر.س', 'fa-credit-card', 'text-green-600 bg-green-50', '/admin/payments'],
    ['طلبات ZIP', $stats['zip_queue'], 'fa-file-zipper', 'text-indigo-600 bg-indigo-50', null],
];
$alerts = [];
if ($health['maintenance']) $alerts[] = ['وضع الصيانة مفعّل — الموقع يعرض 503 للزوار.', 'red'];
if ($stats['zip_failed'] > 0) $alerts[] = [$stats['zip_failed'] . ' طلب ZIP فاشل — راجع الطلبات.', 'amber'];
if ($stats['payments_pending'] > 0) $alerts[] = [$stats['payments_pending'] . ' دفعة معلّقة بحاجة لمراجعة.', 'amber'];
if ($health['disk_used'] !== null && $health['disk_used'] > 80) $alerts[] = ['مساحة التخزين مستخدمة بنسبة ' . $health['disk_used'] . '%.', 'red'];
if ($health['backup'] === null) $alerts[] = ['لا توجد نسخة احتياطية قاعدة بيانات — فعّل Cron النسخ.', 'red'];
?>
<div class="space-y-6">

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <?php foreach ($kpis as [$label, $value, $icon, $classes, $href]): ?>
            <?php $tag = $href ? 'a' : 'div'; ?>
            <<?= $tag ?> <?= $href ? 'href="' . url($href) . '"' : '' ?> class="bg-white rounded-2xl border border-gray-100 p-4 hover:shadow-sm transition">
                <div class="flex items-center justify-between">
                    <span class="w-9 h-9 rounded-xl <?= $classes ?> flex items-center justify-center text-sm"><i class="fa-solid <?= $icon ?>"></i></span>
                    <span class="text-xl font-extrabold text-gray-900"><?= e((string) $value) ?></span>
                </div>
                <p class="text-[11px] font-bold text-gray-500 mt-2"><?= e($label) ?></p>
            </<?= $tag ?>>
        <?php endforeach; ?>
    </div>

    <div class="grid lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 bg-white rounded-2xl border border-gray-100 p-5">
            <h2 class="font-extrabold text-gray-900 text-sm">آخر 24 ساعة</h2>
            <div class="grid grid-cols-3 gap-3 mt-4 text-center">
                <div class="rounded-xl bg-gray-50 p-3"><p class="text-lg font-extrabold"><?= (int) $signups24 ?></p><p class="text-[10px] text-gray-500 mt-1">تسجيل جديد</p></div>
                <div class="rounded-xl bg-gray-50 p-3"><p class="text-lg font-extrabold"><?= (int) $uploads24 ?></p><p class="text-[10px] text-gray-500 mt-1">صورة مرفوعة</p></div>
                <div class="rounded-xl bg-gray-50 p-3"><p class="text-lg font-extrabold"><?= (int) $failed24 ?></p><p class="text-[10px] text-gray-500 mt-1">محاولة مرفوضة</p></div>
            </div>

            <h3 class="font-bold text-gray-800 text-xs mt-6 mb-2">أحدث النشاطات</h3>
            <ul class="divide-y divide-gray-50">
                <?php foreach ($recent as $row): ?>
                    <li class="py-2 flex items-center justify-between gap-2 text-[11px]">
                        <span class="font-mono text-gray-600 truncate"><?= e((string) $row['action']) ?></span>
                        <span class="text-gray-400 shrink-0"><?= e((string) $row['created_at']) ?></span>
                    </li>
                <?php endforeach; ?>
                <?php if ($recent === []): ?><li class="py-4 text-center text-xs text-gray-400">لا نشاط بعد.</li><?php endif; ?>
            </ul>
        </div>

        <div class="space-y-4">
            <?php if ($alerts !== []): ?>
                <div class="bg-white rounded-2xl border border-gray-100 p-4">
                    <h2 class="font-extrabold text-gray-900 text-sm mb-2">تنبيهات</h2>
                    <ul class="space-y-2">
                        <?php foreach ($alerts as [$text, $color]): ?>
                            <li class="text-[11px] font-bold rounded-lg p-2 <?= $color === 'red' ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-700' ?>"><?= e($text) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="bg-white rounded-2xl border border-gray-100 p-4">
                <h2 class="font-extrabold text-gray-900 text-sm mb-3">صحة النظام</h2>
                <dl class="space-y-2 text-[11px]">
                    <div class="flex justify-between"><dt class="text-gray-500">قاعدة البيانات</dt><dd class="font-bold <?= $health['db'] ? 'text-green-600' : 'text-red-600' ?>"><?= $health['db'] ? 'متصل' : 'خطأ' ?></dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">PHP</dt><dd class="font-bold text-gray-700"><?= e($health['php']) ?></dd></div>
                    <?php if ($health['disk_free'] !== null): ?>
                        <div class="flex justify-between"><dt class="text-gray-500">مساحة حرة</dt><dd class="font-bold text-gray-700"><?= e((string) $health['disk_free']) ?> GB</dd></div>
                    <?php endif; ?>
                    <?php if ($health['load'] !== null): ?>
                        <div class="flex justify-between"><dt class="text-gray-500">حمل الخادم</dt><dd class="font-bold text-gray-700"><?= e((string) $health['load']) ?></dd></div>
                    <?php endif; ?>
                    <div class="flex justify-between"><dt class="text-gray-500">آخر نسخة احتياطية</dt><dd class="font-bold text-gray-700"><?= $health['backup'] ? e($health['backup']['time']) : 'لا يوجد' ?></dd></div>
                    <div class="flex justify-between"><dt class="text-gray-500">الصيانة</dt><dd class="font-bold <?= $health['maintenance'] ? 'text-red-600' : 'text-green-600' ?>"><?= $health['maintenance'] ? 'مفعّلة' : 'متوقفة' ?></dd></div>
                </dl>
                <a href="<?= url('/admin/settings') ?>" class="mt-3 block text-center text-[11px] font-bold text-brand-600 hover:underline">إدارة الإعدادات</a>
            </div>
        </div>
    </div>
</div>
