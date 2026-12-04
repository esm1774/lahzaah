<?php
/** @var array $rows @var int $total @var int $page @var int $pages @var string $q @var string $role @var string $state */
?>
<div class="space-y-4">
    <form method="get" class="bg-white rounded-2xl border border-gray-100 p-3 flex flex-wrap gap-2 items-center">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="بريد أو اسم…" class="flex-1 min-w-48 rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-xs focus:bg-white focus:outline-none">
        <select name="role" class="rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-xs">
            <option value="">كل الأدوار</option>
            <option value="user" <?= $role === 'user' ? 'selected' : '' ?>>مستخدم</option>
            <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>مدير</option>
        </select>
        <select name="state" class="rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-xs">
            <option value="">كل الحالات</option>
            <option value="verified" <?= $state === 'verified' ? 'selected' : '' ?>>موثّق</option>
            <option value="unverified" <?= $state === 'unverified' ? 'selected' : '' ?>>غير موثّق</option>
            <option value="suspended" <?= $state === 'suspended' ? 'selected' : '' ?>>معلّق</option>
        </select>
        <button class="px-4 py-2 rounded-xl bg-gray-900 text-white text-xs font-bold">بحث</button>
        <span class="text-[11px] text-gray-400 mr-auto"><?= (int) $total ?> مستخدم</span>
    </form>

    <div class="bg-white rounded-2xl border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-right text-xs">
                <thead class="bg-gray-50 text-gray-500">
                    <tr>
                        <th class="px-4 py-3 font-bold">#</th>
                        <th class="px-4 py-3 font-bold">المستخدم</th>
                        <th class="px-4 py-3 font-bold">الباقة</th>
                        <th class="px-4 py-3 font-bold">الفعاليات</th>
                        <th class="px-4 py-3 font-bold">الحالة</th>
                        <th class="px-4 py-3 font-bold">آخر دخول</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php foreach ($rows as $u): ?>
                        <tr class="hover:bg-gray-50/60">
                            <td class="px-4 py-3 text-gray-400"><?= (int) $u['id'] ?></td>
                            <td class="px-4 py-3">
                                <p class="font-bold text-gray-800"><?= e((string) ($u['name'] ?: '—')) ?></p>
                                <p class="text-[11px] text-gray-400" dir="ltr"><?= e((string) $u['email']) ?></p>
                            </td>
                            <td class="px-4 py-3"><?= e((string) ($u['plan_name'] ?? '—')) ?></td>
                            <td class="px-4 py-3"><?= (int) $u['events_count'] ?></td>
                            <td class="px-4 py-3">
                                <?php if (!empty($u['suspended_at'])): ?>
                                    <span class="px-2 py-1 rounded-lg bg-red-50 text-red-600 text-[10px] font-bold">معلّق</span>
                                <?php elseif ((string) $u['role'] === 'admin'): ?>
                                    <span class="px-2 py-1 rounded-lg bg-purple-50 text-purple-600 text-[10px] font-bold">مدير</span>
                                <?php elseif (empty($u['email_verified_at'])): ?>
                                    <span class="px-2 py-1 rounded-lg bg-amber-50 text-amber-600 text-[10px] font-bold">غير موثّق</span>
                                <?php else: ?>
                                    <span class="px-2 py-1 rounded-lg bg-green-50 text-green-600 text-[10px] font-bold">نشط</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-gray-400 text-[11px]"><?= e((string) ($u['last_login_at'] ?? '—')) ?></td>
                            <td class="px-4 py-3 text-left">
                                <a href="<?= url('/admin/users/' . (int) $u['id']) ?>" class="px-3 py-1.5 rounded-lg bg-gray-900 text-white text-[10px] font-bold">فتح</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($pages > 1): ?>
            <div class="flex items-center justify-center gap-2 py-3 text-[11px]">
                <?php for ($i = 1; $i <= min($pages, 10); $i++): ?>
                    <a href="?<?= http_build_query(array_filter(['q' => $q, 'role' => $role, 'state' => $state, 'page' => $i])) ?>"
                       class="px-3 py-1.5 rounded-lg <?= $i === $page ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-600' ?>"><?= $i ?></a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
