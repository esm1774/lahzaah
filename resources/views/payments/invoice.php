<?php
/** @var array $payment @var array|null $event @var array|null $plan @var array $seller @var array $buyer */
$payment = $payment ?? [];
$event = $event ?? [];
$plan = $plan ?? [];
$seller = $seller ?? [];
$buyer = $buyer ?? [];
$amount = (float) ($payment['amount'] ?? 0);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>فاتورة <?= e((string) ($payment['invoice_number'] ?? '')) ?> — لحظة</title>
    <link rel="stylesheet" href="<?= asset('css/fonts.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/icons.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/tailwind.css') ?>">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
        }
    </style>
</head>
<body class="font-sans bg-gray-100 text-gray-900 py-8">
<div class="max-w-2xl mx-auto px-4">
    <div class="no-print mb-4 flex justify-between">
        <a href="<?= url('/events/' . (int) ($event['id'] ?? 0) . '/checkout/status') ?>" class="text-sm font-bold text-gray-600 hover:text-brand-600">← حالة الطلب</a>
        <button onclick="window.print()" class="px-4 py-2 rounded-xl bg-brand-600 text-white text-xs font-bold">طباعة / حفظ PDF</button>
    </div>

    <div class="bg-white rounded-2xl border border-gray-200 p-8">
        <div class="flex items-start justify-between gap-4 pb-6 border-b border-gray-100">
            <div>
                <p class="text-lg font-extrabold text-brand-700"><?= e((string) ($seller['name'] ?? 'لحظة')) ?></p>
                <?php if (!empty($seller['email'])): ?><p class="text-[11px] text-gray-500 mt-1" dir="ltr"><?= e((string) $seller['email']) ?></p><?php endif; ?>
                <?php if (!empty($seller['phone'])): ?><p class="text-[11px] text-gray-500" dir="ltr"><?= e((string) $seller['phone']) ?></p><?php endif; ?>
                <p class="text-[11px] text-gray-400 mt-2">المملكة العربية السعودية</p>
            </div>
            <div class="text-left">
                <p class="text-xs font-bold text-gray-400">فاتورة</p>
                <p class="font-mono font-extrabold text-sm mt-1" dir="ltr"><?= e((string) ($payment['invoice_number'] ?? '')) ?></p>
                <p class="text-[11px] text-gray-400 mt-1"><?= e((string) ($payment['paid_at'] ?? '')) ?></p>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4 py-5 text-[11px]">
            <div>
                <p class="font-bold text-gray-400 mb-1">إلى</p>
                <p class="font-bold text-gray-800"><?= e((string) ($buyer['name'] ?? '')) ?></p>
                <p class="text-gray-500" dir="ltr"><?= e((string) ($buyer['email'] ?? '')) ?></p>
            </div>
            <div>
                <p class="font-bold text-gray-400 mb-1">طريقة الدفع</p>
                <p class="font-bold text-gray-800">تحويل بنكي</p>
                <?php if (!empty($payment['transaction_ref'])): ?>
                    <p class="text-gray-500" dir="ltr">#<?= e((string) $payment['transaction_ref']) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <table class="w-full text-xs mt-2">
            <thead>
                <tr class="bg-gray-50 text-gray-500">
                    <th class="text-right px-3 py-2 font-bold rounded-r-lg">الوصف</th>
                    <th class="text-left px-3 py-2 font-bold rounded-l-lg">المبلغ</th>
                </tr>
            </thead>
            <tbody>
                <tr class="border-b border-gray-100">
                    <td class="px-3 py-4">
                        <p class="font-bold text-gray-800"><?= e((string) ($plan['name_ar'] ?? 'تصريح فعالية')) ?></p>
                        <p class="text-[11px] text-gray-500 mt-1">فعالية: <?= e((string) ($event['title'] ?? '—')) ?></p>
                    </td>
                    <td class="px-3 py-4 text-left font-bold"><?= e(number_format($amount, 2)) ?> ر.س</td>
                </tr>
            </tbody>
        </table>

        <div class="mt-4 flex justify-end">
            <div class="w-64 text-xs">
                <div class="flex justify-between py-1"><span class="text-gray-500">المجموع</span><span class="font-bold"><?= e(number_format($amount, 2)) ?> ر.س</span></div>
                <div class="flex justify-between py-1 border-t border-gray-100 mt-1 pt-2"><span class="font-extrabold">الإجمالي</span><span class="font-extrabold text-brand-700"><?= e(number_format($amount, 2)) ?> ر.س</span></div>
            </div>
        </div>


        <p class="mt-6 pt-4 border-t border-gray-100 text-[10px] text-gray-400 leading-5">
            إخلاء مسؤولية: تُقدَّم الخدمة «حسب المتاح» دون ضمان استمراريتها، وتقتصر المسؤولية — حيث تثبت — على المبلغ المدفوع لهذه الفاتورة.
            <?php if (!empty($payment['terms_version'])): ?> (الإصدار <?= e((string) $payment['terms_version']) ?>)<?php endif; ?>
            <a href="<?= url('/terms') ?>" class="underline">الشروط الكاملة</a>.
        </p>
    </div>
</div>
</body>
</html>
