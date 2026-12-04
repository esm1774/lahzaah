<?php
/**
 * التحميل الجماعي ZIP — طلب جديد وحالة الطلبات السابقة.
 *
 * @var array<string, mixed> $event
 * @var array<int, array<string, mixed>> $requests
 * @var int $maxGb
 * @var int $expiry
 * @var string|null $error
 * @var string|null $success
 */
$event = $event ?? [];
$requests = $requests ?? [];
$maxGb = $maxGb ?? 2;
$expiry = $expiry ?? 24;
$error = $error ?? null;
$success = $success ?? null;
$eventId = (int) ($event['id'] ?? 0);

$labels = [
    'queued'     => ['في الانتظار', 'bg-gray-100 text-gray-600'],
    'processing' => ['قيد التجهيز', 'bg-amber-100 text-amber-700'],
    'ready'      => ['جاهز للتحميل', 'bg-green-100 text-green-700'],
    'failed'     => ['فشل', 'bg-red-100 text-red-700'],
    'expired'    => ['انتهت صلاحيته', 'bg-gray-100 text-gray-500'],
];
?>
<section class="bg-gray-50 min-h-[80vh] py-8">
    <div class="container mx-auto px-4 max-w-3xl">

        <div class="flex items-center justify-between gap-3 mb-6">
            <div class="min-w-0">
                <h1 class="text-xl md:text-2xl font-extrabold text-gray-900">تحميل كل الصور</h1>
                <p class="text-xs text-gray-500 mt-1 truncate"><?= e((string) ($event['title'] ?? '')) ?></p>
            </div>
            <a href="<?= url('/events/' . $eventId) ?>"
               class="shrink-0 inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-gray-200 text-gray-600 text-xs font-bold hover:bg-white transition">
                <i class="fa-solid fa-arrow-right ml-1"></i> الفعالية
            </a>
        </div>

        <?php if ($error): ?>
            <div class="mb-4 rounded-xl bg-red-50 border border-red-100 text-red-700 text-sm font-bold p-3"><i class="fa-solid fa-circle-exclamation ml-1"></i> <?= e($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="mb-4 rounded-xl bg-green-50 border border-green-100 text-green-700 text-sm font-bold p-3"><i class="fa-solid fa-circle-check ml-1"></i> <?= e($success) ?></div>
        <?php endif; ?>

        <div class="bg-white rounded-2xl border border-gray-100 p-6">
            <div class="flex items-start gap-3">
                <span class="w-11 h-11 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center text-lg shrink-0">
                    <i class="fa-solid fa-file-zipper"></i>
                </span>
                <div class="min-w-0">
                    <h2 class="font-extrabold text-gray-900">أرشيف الصور المقبولة</h2>
                    <p class="text-xs text-gray-500 leading-7 mt-1">
                        يجمع كل الصور <strong>المعتمدة</strong> في ملف ZIP بأسمائها الأصلية.
                        الحد الأقصى <?= (int) $maxGb ?> غيغابايت، والرابط صالح <?= (int) $expiry ?> ساعة.
                        ستستلم بريدًا عند الجاهزية.
                    </p>
                </div>
            </div>

            <form method="post" action="<?= url('/events/' . $eventId . '/zip') ?>" class="mt-5">
                <?= csrf_field() ?>
                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-sm font-bold transition">
                    <i class="fa-solid fa-file-zipper ml-1"></i> طلب أرشيف جديد
                </button>
            </form>
        </div>

        <div class="mt-6 bg-white rounded-2xl border border-gray-100 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100">
                <h2 class="font-bold text-gray-900 text-sm">طلباتك السابقة</h2>
            </div>

            <?php if ($requests === []): ?>
                <p class="px-6 py-10 text-center text-sm text-gray-400">لا توجد طلبات بعد.</p>
            <?php else: ?>
                <ul class="divide-y divide-gray-100">
                    <?php foreach ($requests as $request): ?>
                        <?php
                        $status = (string) $request['status'];
                        [$label, $class] = $labels[$status] ?? [$status, 'bg-gray-100 text-gray-600'];
                        $expired = !empty($request['expires_at']) && strtotime((string) $request['expires_at']) <= time();
                        $canDownload = $status === 'ready' && !$expired && !empty($request['token']);
                        ?>
                        <li class="px-6 py-4 flex flex-wrap items-center gap-3">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] font-bold <?= e($class) ?>"><?= e($label) ?></span>

                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-bold text-gray-700">
                                    <?= e((string) ($request['created_at'] ?? '')) ?>
                                </p>
                                <p class="text-[11px] text-gray-400 mt-0.5">
                                    <?php if ($status === 'ready' && !$expired): ?>
                                        متاح حتى <?= e((string) ($request['expires_at'] ?? '')) ?>
                                        <?php if (!empty($request['file_size'])): ?>
                                            · <?= e(number_format(((int) $request['file_size']) / 1048576, 1)) ?> م.ب
                                        <?php endif; ?>
                                    <?php elseif ($status === 'failed' && !empty($request['error_message'])): ?>
                                        <?= e((string) $request['error_message']) ?>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </p>
                            </div>

                            <?php if ($canDownload): ?>
                                <a href="<?= url('/downloads/' . (string) $request['token']) ?>"
                                   class="shrink-0 inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-green-600 hover:bg-green-700 text-white text-xs font-bold transition">
                                    <i class="fa-solid fa-download ml-1"></i> تحميل
                                </a>
                            <?php elseif ($status === 'expired' || ($status === 'ready' && $expired)): ?>
                                <span class="text-[11px] text-gray-400">اطلب أرشيفًا جديدًا</span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <p class="text-center text-[11px] text-gray-400 mt-6 leading-6">
            <i class="fa-solid fa-shield-halved ml-1"></i>
            الرابط موقّت وغير قابل للتخمين، ويتطلب تسجيل الدخول بحساب مالك الفعالية.
        </p>
    </div>
</section>
