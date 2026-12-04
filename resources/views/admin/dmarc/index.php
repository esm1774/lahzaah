<?php
/** @var array $stats @var array $reports @var array $failures @var bool $imapReady */
$total = (int) ($stats['total'] ?? 0);
$passed = (int) ($stats['passed'] ?? 0);
$failed = (int) ($stats['failed'] ?? 0);
$rate = $total > 0 ? round($passed / $total * 100, 1) : null;
?>
<div class="space-y-4">
    <?php if ($error): ?><div class="rounded-xl bg-red-50 border border-red-100 text-red-700 text-xs font-bold p-3"><?= e($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="rounded-xl bg-green-50 border border-green-100 text-green-700 text-xs font-bold p-3"><?= e($success) ?></div><?php endif; ?>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white rounded-2xl border border-gray-100 p-4"><p class="text-[10px] text-gray-500 font-bold">التقارير</p><p class="text-xl font-extrabold mt-1"><?= (int) ($stats['reports'] ?? 0) ?></p></div>
        <div class="bg-white rounded-2xl border border-gray-100 p-4"><p class="text-[10px] text-gray-500 font-bold">إجمالي الرسائل</p><p class="text-xl font-extrabold mt-1"><?= number_format($total) ?></p></div>
        <div class="bg-white rounded-2xl border border-gray-100 p-4"><p class="text-[10px] text-gray-500 font-bold">نسبة النجاح</p><p class="text-xl font-extrabold mt-1 text-green-600"><?= $rate === null ? '—' : $rate . '%' ?></p></div>
        <div class="bg-white rounded-2xl border border-gray-100 p-4"><p class="text-[10px] text-gray-500 font-bold">رسائل فاشلة</p><p class="text-xl font-extrabold mt-1 <?= $failed > 0 ? 'text-red-600' : 'text-gray-900' ?>"><?= number_format($failed) ?></p></div>
    </div>

    <div class="grid lg:grid-cols-2 gap-4">
        <form method="post" action="<?= url('/admin/dmarc/fetch') ?>" class="bg-white rounded-2xl border border-gray-100 p-5">
            <?= csrf_field() ?>
            <h2 class="font-extrabold text-gray-900 text-sm">جلب من البريد</h2>
            <p class="text-[11px] text-gray-500 mt-1 leading-6">
                يقرأ الرسائل غير المقروءة في صندوق الإدارة ويستخرج مرفقات XML/ZIP/GZ.
                <?php if (!$imapReady): ?><span class="text-amber-700 font-bold">بيانات IMAP غير مضبوطة بعد.</span><?php endif; ?>
            </p>
            <button type="submit" <?= $imapReady ? '' : 'disabled' ?> class="mt-3 px-4 py-2.5 rounded-xl bg-brand-600 text-white text-xs font-bold disabled:opacity-40">
                <i class="fa-solid fa-rotate ml-1"></i> جلب التقارير الآن
            </button>
        </form>

        <form method="post" action="<?= url('/admin/dmarc/upload') ?>" enctype="multipart/form-data" class="bg-white rounded-2xl border border-gray-100 p-5">
            <?= csrf_field() ?>
            <h2 class="font-extrabold text-gray-900 text-sm">رفع تقرير</h2>
            <p class="text-[11px] text-gray-500 mt-1">XML أو ZIP أو GZ (حتى 5MB).</p>
            <div class="mt-3 flex gap-2">
                <input type="file" name="report" required accept=".xml,.zip,.gz,application/xml,application/zip,application/gzip"
                       class="flex-1 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-[11px] file:ml-2 file:px-2 file:py-1 file:rounded-md file:bg-brand-50 file:text-brand-700 file:border-0 file:text-[10px] file:font-bold">
                <button class="px-4 py-2.5 rounded-xl bg-gray-900 text-white text-xs font-bold">استيراد</button>
            </div>
        </form>
    </div>

    <?php if ($failures !== []): ?>
        <div class="bg-white rounded-2xl border border-red-100 p-5">
            <h2 class="font-extrabold text-red-700 text-sm mb-2">أعلى المصادر الفاشلة</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-right text-[11px]">
                    <thead class="text-gray-500"><tr><th class="py-1 font-bold">IP</th><th class="py-1 font-bold">Header From</th><th class="py-1 font-bold">الرسائل</th></tr></thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php foreach ($failures as $f): ?>
                            <tr><td class="py-2 font-mono" dir="ltr"><?= e((string) $f['source_ip']) ?></td><td class="py-2 text-gray-500"><?= e((string) ($f['hf'] ?? '')) ?></td><td class="py-2 font-bold"><?= number_format((int) $f['c']) ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <div class="bg-white rounded-2xl border border-gray-100 overflow-hidden">
        <div class="px-5 py-3 border-b border-gray-100 flex items-center justify-between">
            <h2 class="font-extrabold text-gray-900 text-sm">أحدث التقارير</h2>
            <span class="text-[10px] text-gray-400">آخر تحديث: <?= e((string) ($stats['last_at'] ?? '—')) ?></span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-right text-[11px]">
                <thead class="bg-gray-50 text-gray-500">
                    <tr>
                        <th class="px-4 py-2 font-bold">المصدر</th>
                        <th class="px-4 py-2 font-bold">النطاق</th>
                        <th class="px-4 py-2 font-bold">الفترة</th>
                        <th class="px-4 py-2 font-bold">الرسائل</th>
                        <th class="px-4 py-2 font-bold">فشل</th>
                        <th class="px-4 py-2"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php foreach ($reports as $r): ?>
                        <tr class="hover:bg-gray-50/60">
                            <td class="px-4 py-2 font-bold text-gray-700"><?= e((string) ($r['org_name'] ?: '—')) ?></td>
                            <td class="px-4 py-2 text-gray-500"><?= e((string) ($r['domain'] ?: '—')) ?></td>
                            <td class="px-4 py-2 text-gray-400"><?= e((string) $r['date_begin']) ?> → <?= e((string) $r['date_end']) ?></td>
                            <td class="px-4 py-2"><?= number_format((int) $r['messages_total']) ?></td>
                            <td class="px-4 py-2 <?= (int) $r['messages_failed'] > 0 ? 'text-red-600 font-bold' : 'text-gray-400' ?>"><?= number_format((int) $r['messages_failed']) ?></td>
                            <td class="px-4 py-2 text-left"><a href="<?= url('/admin/dmarc/' . (int) $r['id']) ?>" class="px-2 py-1 rounded-lg bg-gray-900 text-white text-[10px] font-bold">تفاصيل</a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($reports === []): ?><tr><td colspan="6" class="py-10 text-center text-gray-400">لا توجد تقارير بعد — استخدم «جلب التقارير الآن».</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
