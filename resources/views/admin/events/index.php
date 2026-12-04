<?php /** @var array $rows @var int $total @var int $page @var int $pages @var string $q @var string $status */ ?>
<div class="space-y-4">
    <form method="get" class="bg-white rounded-2xl border border-gray-100 p-3 flex flex-wrap gap-2 items-center">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="اسم الفعالية / الرابط / بريد المالك…" class="flex-1 min-w-56 rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-xs focus:bg-white focus:outline-none">
        <select name="status" class="rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-xs">
            <option value="">كل الحالات</option>
            <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>نشطة</option>
            <option value="ended" <?= $status === 'ended' ? 'selected' : '' ?>>منتهية</option>
            <option value="deleted" <?= $status === 'deleted' ? 'selected' : '' ?>>محذوفة</option>
        </select>
        <button class="px-4 py-2 rounded-xl bg-gray-900 text-white text-xs font-bold">بحث</button>
        <span class="text-[11px] text-gray-400 mr-auto"><?= (int) $total ?> فعالية</span>
    </form>

    <div class="bg-white rounded-2xl border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-right text-xs">
                <thead class="bg-gray-50 text-gray-500">
                    <tr>
                        <th class="px-4 py-3 font-bold">#</th>
                        <th class="px-4 py-3 font-bold">الفعالية</th>
                        <th class="px-4 py-3 font-bold">المالك</th>
                        <th class="px-4 py-3 font-bold">الصور</th>
                        <th class="px-4 py-3 font-bold">المساحة</th>
                        <th class="px-4 py-3 font-bold">الحالة</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php foreach ($rows as $e): ?>
                        <tr class="hover:bg-gray-50/60">
                            <td class="px-4 py-3 text-gray-400"><?= (int) $e['id'] ?></td>
                            <td class="px-4 py-3">
                                <a href="<?= url('/admin/events/' . (int) $e['id']) ?>" class="font-bold text-gray-800 hover:text-brand-600"><?= e((string) $e['title']) ?></a>
                                <p class="text-[10px] text-gray-400 font-mono" dir="ltr"><?= e((string) $e['slug']) ?></p>
                            </td>
                            <td class="px-4 py-3 text-gray-500" dir="ltr"><?= e((string) $e['owner_email']) ?></td>
                            <td class="px-4 py-3"><?= (int) $e['media_count'] ?></td>
                            <td class="px-4 py-3 text-gray-500"><?= e(number_format(((int) $e['storage']) / 1048576, 1)) ?> MB</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-1 rounded-lg text-[10px] font-bold <?= (string) $e['status'] === 'active' ? 'bg-green-50 text-green-600' : 'bg-gray-100 text-gray-500' ?>">
                                    <?= e((string) $e['status']) ?>
                                </span>
                                <?php if (empty($e['upload_enabled'])): ?><span class="px-2 py-1 rounded-lg bg-amber-50 text-amber-600 text-[10px] font-bold">الرفع مغلق</span><?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-left">
                                <a href="<?= url('/admin/events/' . (int) $e['id']) ?>" class="px-3 py-1.5 rounded-lg bg-gray-900 text-white text-[10px] font-bold">فتح</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($pages > 1): ?>
            <div class="flex items-center justify-center gap-2 py-3 text-[11px]">
                <?php for ($i = 1; $i <= min($pages, 10); $i++): ?>
                    <a href="?<?= http_build_query(array_filter(['q' => $q, 'status' => $status, 'page' => $i])) ?>"
                       class="px-3 py-1.5 rounded-lg <?= $i === $page ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-600' ?>"><?= $i ?></a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
