<?php /** @var array $rows @var int $page @var int $pages @var int $total */ ?>
<div class="space-y-4">
    <div class="bg-white rounded-2xl border border-gray-100 p-3 flex items-center justify-between">
        <p class="text-xs text-gray-500">كل إجراء إداري حساس يُسجَّل هنا مع IP والوقت.</p>
        <span class="text-[11px] text-gray-400"><?= (int) $total ?> سجل</span>
    </div>

    <div class="bg-white rounded-2xl border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-right text-xs">
                <thead class="bg-gray-50 text-gray-500">
                    <tr>
                        <th class="px-4 py-3 font-bold">#</th>
                        <th class="px-4 py-3 font-bold">المدير</th>
                        <th class="px-4 py-3 font-bold">الإجراء</th>
                        <th class="px-4 py-3 font-bold">الهدف</th>
                        <th class="px-4 py-3 font-bold">التفاصيل</th>
                        <th class="px-4 py-3 font-bold">IP</th>
                        <th class="px-4 py-3 font-bold">الوقت</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td class="px-4 py-2 text-gray-400"><?= (int) $r['id'] ?></td>
                            <td class="px-4 py-2 text-gray-600" dir="ltr"><?= e((string) ($r['email'] ?? '—')) ?></td>
                            <td class="px-4 py-2 font-mono text-gray-700"><?= e((string) $r['action']) ?></td>
                            <td class="px-4 py-2 text-gray-500"><?= e((string) ($r['target_type'] ?? '')) ?> <?= $r['target_id'] ? '#' . (int) $r['target_id'] : '' ?></td>
                            <td class="px-4 py-2 text-gray-400 text-[10px] max-w-xs truncate" dir="ltr"><?= e((string) ($r['details'] ?? '')) ?></td>
                            <td class="px-4 py-2 text-gray-400 font-mono text-[10px]"><?= e((string) ($r['ip_address'] ?? '')) ?></td>
                            <td class="px-4 py-2 text-gray-400 text-[10px]"><?= e((string) $r['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($rows === []): ?><tr><td colspan="7" class="py-10 text-center text-gray-400">لا سجلات.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($pages > 1): ?>
            <div class="flex items-center justify-center gap-2 py-3 text-[11px]">
                <?php for ($i = 1; $i <= min($pages, 15); $i++): ?>
                    <a href="?page=<?= $i ?>" class="px-3 py-1.5 rounded-lg <?= $i === $page ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-600' ?>"><?= $i ?></a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
