<?php /** @var array $rows @var array $plans @var float $revenue @var int $pending @var float $thisMonth */ ?>
<div class="space-y-4">
    <?php if ($error): ?><div class="rounded-xl bg-red-50 border border-red-100 text-red-700 text-xs font-bold p-3"><?= e($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="rounded-xl bg-green-50 border border-green-100 text-green-700 text-xs font-bold p-3"><?= e($success) ?></div><?php endif; ?>

    <div class="grid grid-cols-3 gap-3">
        <div class="bg-white rounded-2xl border border-gray-100 p-4"><p class="text-[10px] text-gray-500 font-bold">إجمالي الإيرادات</p><p class="text-xl font-extrabold text-green-600 mt-1"><?= e(number_format($revenue, 2)) ?> ر.س</p></div>
        <div class="bg-white rounded-2xl border border-gray-100 p-4"><p class="text-[10px] text-gray-500 font-bold">هذا الشهر</p><p class="text-xl font-extrabold text-gray-900 mt-1"><?= e(number_format($thisMonth, 2)) ?> ر.س</p></div>
        <div class="bg-white rounded-2xl border border-gray-100 p-4"><p class="text-[10px] text-gray-500 font-bold">دفعات معلّقة</p><p class="text-xl font-extrabold text-amber-600 mt-1"><?= (int) $pending ?></p></div>
    </div>

    <?php
    $pendingRows = array_values(array_filter($rows, static fn ($p) => (string) $p['status'] === 'pending' && !empty($p['receipt_path'])));
    ?>
    <?php if ($pendingRows !== []): ?>
        <div class="bg-white rounded-2xl border border-amber-200 overflow-hidden">
            <div class="px-5 py-3 bg-amber-50 border-b border-amber-100">
                <h3 class="font-extrabold text-amber-800 text-sm"><i class="fa-solid fa-hourglass-half ml-1"></i> بانتظار التحقق (<?= count($pendingRows) ?>)</h3>
            </div>
            <ul class="divide-y divide-gray-100">
                <?php foreach ($pendingRows as $p): ?>
                    <li class="p-5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-xs font-bold text-gray-800"><?= e((string) $p['email']) ?> — <?= e((string) ($p['plan_name'] ?? '')) ?></p>
                                <p class="text-[11px] text-gray-400 mt-1">
                                    مرجع: <span class="font-mono"><?= e((string) ($p['reference_code'] ?? '')) ?></span>
                                    · عملية: <span class="font-mono" dir="ltr"><?= e((string) ($p['transaction_ref'] ?? '')) ?></span>
                                    <?php if (!empty($p['expires_at'])): ?> · تنتهي <?= e((string) $p['expires_at']) ?><?php endif; ?>
                                </p>
                            </div>
                            <span class="font-extrabold text-gray-900 text-sm"><?= e((string) $p['amount']) ?> ر.س</span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 mt-3">
                            <a href="<?= url('/admin/payments/' . (int) $p['id'] . '/receipt') ?>" target="_blank" class="px-3 py-2 rounded-xl border border-gray-200 text-gray-600 text-[11px] font-bold">عرض الإيصال</a>
                            <form method="post" action="<?= url('/admin/payments/' . (int) $p['id'] . '/approve') ?>"><?= csrf_field() ?>
                                <button class="px-4 py-2 rounded-xl bg-green-600 text-white text-[11px] font-bold">اعتماد وتفعيل</button>
                            </form>
                            <form method="post" action="<?= url('/admin/payments/' . (int) $p['id'] . '/reject') ?>" class="flex items-center gap-1"><?= csrf_field() ?>
                                <input name="review_note" required placeholder="سبب الرفض" class="w-48 rounded-lg border border-gray-200 px-2 py-2 text-[11px]">
                                <button class="px-3 py-2 rounded-xl bg-red-50 text-red-600 text-[11px] font-bold">رفض</button>
                            </form>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= url('/admin/payments/add') ?>" class="bg-white rounded-2xl border border-gray-100 p-5">
        <?= csrf_field() ?>
        <h3 class="font-extrabold text-gray-900 text-sm mb-3">تسجيل دفعة يدوية</h3>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <input name="email" type="email" required placeholder="بريد المستخدم" class="rounded-lg border border-gray-200 bg-gray-50 px-2 py-2 text-xs" dir="ltr">
            <select name="plan_id" class="rounded-lg border border-gray-200 bg-gray-50 px-2 py-2 text-xs">
                <?php foreach ($plans as $p): ?><option value="<?= (int) $p['id'] ?>"><?= e((string) $p['name_ar']) ?> — <?= e((string) $p['price']) ?></option><?php endforeach; ?>
            </select>
            <input name="amount" type="number" step="0.01" min="0" required placeholder="المبلغ" class="rounded-lg border border-gray-200 bg-gray-50 px-2 py-2 text-xs">
            <select name="status" class="rounded-lg border border-gray-200 bg-gray-50 px-2 py-2 text-xs">
                <option value="paid">مدفوعة</option><option value="pending">معلّقة</option><option value="refunded">مستردة</option><option value="failed">فاشلة</option>
            </select>
            <input name="event_slug" placeholder="slug فعالية (اختياري)" class="rounded-lg border border-gray-200 bg-gray-50 px-2 py-2 text-xs font-mono" dir="ltr">
            <input name="provider" placeholder="المزوّد (manual)" value="manual" class="rounded-lg border border-gray-200 bg-gray-50 px-2 py-2 text-xs">
            <input name="provider_ref" placeholder="مرجع الدفع" class="rounded-lg border border-gray-200 bg-gray-50 px-2 py-2 text-xs">
            <input name="notes" placeholder="ملاحظات" class="rounded-lg border border-gray-200 bg-gray-50 px-2 py-2 text-xs">
        </div>
        <p class="text-[10px] text-gray-400 mt-2">الدفعة «المدفوعة» تمنح المستخدم الباقة تلقائيًا، وإن حُددت فعالية تُطبَّق عليها الباقة أيضًا.</p>
        <button class="mt-3 px-4 py-2 rounded-xl bg-brand-600 text-white text-[11px] font-bold">تسجيل</button>
    </form>

    <div class="bg-white rounded-2xl border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-right text-xs">
                <thead class="bg-gray-50 text-gray-500">
                    <tr>
                        <th class="px-4 py-3 font-bold">#</th>
                        <th class="px-4 py-3 font-bold">المستخدم</th>
                        <th class="px-4 py-3 font-bold">الباقة</th>
                        <th class="px-4 py-3 font-bold">المبلغ</th>
                        <th class="px-4 py-3 font-bold">الحالة</th>
                        <th class="px-4 py-3 font-bold">التاريخ</th>
                        <th class="px-4 py-3 font-bold">إجراء</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php foreach ($rows as $p): ?>
                        <tr>
                            <td class="px-4 py-3 text-gray-400"><?= (int) $p['id'] ?></td>
                            <td class="px-4 py-3 text-gray-600" dir="ltr"><?= e((string) $p['email']) ?></td>
                            <td class="px-4 py-3"><?= e((string) ($p['plan_name'] ?? '—')) ?><?= !empty($p['event_title']) ? '<span class="text-gray-400"> · ' . e((string) $p['event_title']) . '</span>' : '' ?></td>
                            <td class="px-4 py-3 font-bold"><?= e((string) $p['amount']) ?> <?= e((string) $p['currency']) ?></td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-1 rounded-lg text-[10px] font-bold <?= (string) $p['status'] === 'paid' ? 'bg-green-50 text-green-600' : ((string) $p['status'] === 'pending' ? 'bg-amber-50 text-amber-600' : 'bg-gray-100 text-gray-500') ?>"><?= e((string) $p['status']) ?></span>
                            </td>
                            <td class="px-4 py-3 text-gray-400 text-[10px]"><?= e((string) $p['created_at']) ?></td>
                            <td class="px-4 py-3">
                                <form method="post" action="<?= url('/admin/payments/status') ?>" class="flex gap-1"><?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                    <select name="status" class="rounded-lg border border-gray-200 px-1 py-1 text-[10px]">
                                        <?php foreach (['paid', 'pending', 'refunded', 'failed'] as $st): ?>
                                            <option value="<?= $st ?>" <?= (string) $p['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button class="px-2 py-1 rounded-lg bg-gray-900 text-white text-[10px] font-bold">حفظ</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($rows === []): ?><tr><td colspan="7" class="py-10 text-center text-gray-400">لا مدفوعات.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
