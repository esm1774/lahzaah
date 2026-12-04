<?php
/** @var array $report @var array $records */
?>
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <a href="<?= url('/admin/dmarc') ?>" class="text-xs font-bold text-gray-500 hover:text-brand-600">← كل التقارير</a>
        <span class="text-[10px] text-gray-400"><?= e((string) $report['source']) ?> — <?= e((string) $report['created_at']) ?></span>
    </div>

    <div class="bg-white rounded-2xl border border-gray-100 p-5 grid sm:grid-cols-2 lg:grid-cols-4 gap-3 text-[11px]">
        <div><p class="text-gray-400 font-bold">المصدر</p><p class="font-bold mt-1"><?= e((string) $report['org_name']) ?></p></div>
        <div><p class="text-gray-400 font-bold">النطاق</p><p class="font-bold mt-1"><?= e((string) $report['domain']) ?></p></div>
        <div><p class="text-gray-400 font-bold">الفترة</p><p class="font-bold mt-1"><?= e((string) $report['date_begin']) ?> → <?= e((string) $report['date_end']) ?></p></div>
        <div><p class="text-gray-400 font-bold">السياسة</p><p class="font-bold mt-1"><?= e((string) $report['policy_p']) ?> / <?= (int) $report['policy_pct'] ?>%</p></div>
        <div><p class="text-gray-400 font-bold">إجمالي الرسائل</p><p class="font-extrabold mt-1"><?= number_format((int) $report['messages_total']) ?></p></div>
        <div><p class="text-gray-400 font-bold">نجحت</p><p class="font-extrabold mt-1 text-green-600"><?= number_format((int) $report['messages_passed']) ?></p></div>
        <div><p class="text-gray-400 font-bold">فشلت</p><p class="font-extrabold mt-1 text-red-600"><?= number_format((int) $report['messages_failed']) ?></p></div>
        <div><p class="text-gray-400 font-bold">المعرّف</p><p class="font-mono text-[10px] mt-1 truncate" dir="ltr"><?= e((string) $report['report_id']) ?></p></div>
    </div>

    <div class="bg-white rounded-2xl border border-gray-100 overflow-hidden">
        <div class="px-5 py-3 border-b border-gray-100"><h2 class="font-extrabold text-gray-900 text-sm">المصادر (<?= count($records) ?>)</h2></div>
        <div class="overflow-x-auto">
            <table class="w-full text-right text-[11px]">
                <thead class="bg-gray-50 text-gray-500">
                    <tr>
                        <th class="px-4 py-2 font-bold">IP</th>
                        <th class="px-4 py-2 font-bold">العدد</th>
                        <th class="px-4 py-2 font-bold">القرار</th>
                        <th class="px-4 py-2 font-bold">DKIM</th>
                        <th class="px-4 py-2 font-bold">SPF</th>
                        <th class="px-4 py-2 font-bold">Header From</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php foreach ($records as $r): ?>
                        <tr>
                            <td class="px-4 py-2 font-mono" dir="ltr"><?= e((string) $r['source_ip']) ?></td>
                            <td class="px-4 py-2 font-bold"><?= number_format((int) $r['count']) ?></td>
                            <td class="px-4 py-2"><span class="px-2 py-0.5 rounded-lg text-[10px] font-bold <?= (string) $r['disposition'] === 'none' ? 'bg-green-50 text-green-600' : 'bg-red-50 text-red-600' ?>"><?= e((string) $r['disposition']) ?></span></td>
                            <td class="px-4 py-2"><?= e((string) $r['dkim_result']) ?><?= $r['dkim_domain'] ? ' · ' . e((string) $r['dkim_domain']) : '' ?></td>
                            <td class="px-4 py-2"><?= e((string) $r['spf_result']) ?><?= $r['spf_domain'] ? ' · ' . e((string) $r['spf_domain']) : '' ?></td>
                            <td class="px-4 py-2 text-gray-500"><?= e((string) ($r['header_from'] ?? '')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($records === []): ?><tr><td colspan="6" class="py-8 text-center text-gray-400">لا سجلات.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
