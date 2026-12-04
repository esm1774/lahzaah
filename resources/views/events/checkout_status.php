<?php
/** @var array $event @var array $payments @var array|null $latest */
$eventId = (int) ($event['id'] ?? 0);
$labels = [
    'pending'  => ['بانتظار التحقق', 'bg-amber-50 text-amber-700', 'fa-clock'],
    'paid'     => ['مفعّل', 'bg-green-50 text-green-700', 'fa-circle-check'],
    'failed'   => ['مرفوض / منتهي', 'bg-red-50 text-red-700', 'fa-circle-xmark'],
    'refunded' => ['مسترد', 'bg-gray-100 text-gray-600', 'fa-rotate-left'],
];
?>
<section class="bg-gray-50 min-h-screen py-8">
    <div class="container mx-auto px-4 max-w-3xl">
        <div class="flex items-center justify-between gap-3 mb-6">
            <div>
                <h1 class="text-xl font-extrabold text-gray-900">حالة تفعيل التصريح</h1>
                <p class="text-xs text-gray-500 mt-1"><?= e((string) ($event['title'] ?? '')) ?></p>
            </div>
            <a href="<?= url('/events/' . $eventId) ?>" class="px-4 py-2.5 rounded-xl border border-gray-200 text-gray-600 text-xs font-bold hover:bg-white">الفعالية</a>
        </div>

        <?php if ($error): ?><div class="mb-4 rounded-xl bg-red-50 border border-red-100 text-red-700 text-xs font-bold p-3"><?= e($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="mb-4 rounded-xl bg-green-50 border border-green-100 text-green-700 text-xs font-bold p-3"><?= e($success) ?></div><?php endif; ?>

        <?php if ($payments === []): ?>
            <div class="bg-white rounded-2xl border border-gray-100 p-8 text-center">
                <p class="text-sm text-gray-500">لا يوجد طلب دفع بعد.</p>
                <a href="<?= url('/events/' . $eventId . '/checkout') ?>" class="inline-block mt-4 px-5 py-3 rounded-xl bg-brand-600 text-white text-sm font-bold">تفعيل التصريح</a>
            </div>
        <?php else: ?>
            <div class="bg-white rounded-2xl border border-gray-100 overflow-hidden">
                <ul class="divide-y divide-gray-100">
                    <?php foreach ($payments as $payment): ?>
                        <?php
                        $status = (string) $payment['status'];
                        [$label, $class, $icon] = $labels[$status] ?? [$status, 'bg-gray-100 text-gray-600', 'fa-circle'];
                        $expired = $status === 'pending' && !empty($payment['expires_at']) && strtotime((string) $payment['expires_at']) < time();
                        ?>
                        <li class="p-5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold <?= e($class) ?>"><i class="fa-solid <?= $icon ?> ml-1"></i> <?= e($label) ?></span>
                                    <span class="text-[11px] text-gray-400 font-mono"><?= e((string) $payment['reference_code']) ?></span>
                                </div>
                                <span class="text-xs font-bold text-gray-800"><?= e((string) $payment['amount']) ?> ر.س</span>
                            </div>

                            <p class="text-[11px] text-gray-400 mt-2">
                                <?= e((string) $payment['created_at']) ?>
                                <?php if (!empty($payment['transaction_ref'])): ?> · رقم العملية: <span dir="ltr"><?= e((string) $payment['transaction_ref']) ?></span><?php endif; ?>
                                <?php if ($status === 'pending' && !empty($payment['expires_at'])): ?> · تنتهي المهلة <?= e((string) $payment['expires_at']) ?><?php endif; ?>
                            </p>

                            <?php if (!empty($payment['review_note'])): ?>
                                <p class="mt-2 rounded-lg bg-red-50 text-red-700 text-[11px] font-bold p-2"><?= e((string) $payment['review_note']) ?></p>
                            <?php endif; ?>

                            <div class="flex flex-wrap gap-2 mt-3">
                                <?php if (!empty($payment['receipt_path'])): ?>
                                    <a href="<?= url('/payments/' . (int) $payment['id'] . '/receipt') ?>" target="_blank" class="px-3 py-2 rounded-xl border border-gray-200 text-gray-600 text-[11px] font-bold">عرض الإيصال</a>
                                <?php endif; ?>
                                <?php if ($status === 'paid'): ?>
                                    <a href="<?= url('/payments/' . (int) $payment['id'] . '/invoice') ?>" target="_blank" class="px-3 py-2 rounded-xl bg-gray-900 text-white text-[11px] font-bold">الفاتورة</a>
                                    <a href="<?= url('/events/' . $eventId . '/zips') ?>" class="px-3 py-2 rounded-xl bg-brand-600 text-white text-[11px] font-bold">تحميل الصور</a>
                                <?php elseif ($status === 'pending' && !$expired): ?>
                                    <span class="px-3 py-2 rounded-xl bg-amber-50 text-amber-700 text-[11px] font-bold">بانتظار مراجعة التحويل…</span>
                                <?php else: ?>
                                    <a href="<?= url('/events/' . $eventId . '/checkout') ?>" class="px-3 py-2 rounded-xl bg-brand-600 text-white text-[11px] font-bold">محاولة جديدة</a>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>
</section>
