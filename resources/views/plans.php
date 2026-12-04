<?php
/**
 * صفحة الباقات
 * @var array<int, array<string, mixed>> $plans
 */
$details = [
    'free' => [
        'icon' => 'fa-seedling',
        'badge' => null,
        'features' => ['فعالية واحدة', '50 صورة بجودة أصلية', 'رابط رفع + QR Code', 'معرض صور عام', 'دعم عبر البريد'],
        'limits' => ['الصور فقط — لا فيديو', 'بدون سجل ضيوف', 'بدون جدار حي'],
        'cta' => 'ابدأ مجانًا',
    ],
    'basic' => [
        'icon' => 'fa-star',
        'badge' => 'الأكثر طلبًا',
        'features' => ['حتى 500 صورة وفيديو', 'سجل ضيوف نصي وصوتي', 'تحميل جماعي ZIP', 'معرض + Lightbox', 'دعم فني سريع'],
        'limits' => ['بدون جدار حي', 'رفع حتى 3 أشهر'],
        'cta' => 'اشترِ الأساسية',
    ],
    'pro' => [
        'icon' => 'fa-crown',
        'badge' => 'الأقوى',
        'features' => ['صور غير محدودة', 'جدار صور حي Live Wall', 'فيديو حتى دقيقتين', 'رفع حتى 12 شهرًا', 'أولوية في الدعم'],
        'limits' => [],
        'cta' => 'اشترِ الاحترافية',
    ],
    'business' => [
        'icon' => 'fa-building',
        'badge' => 'للقاعات والمنظمين',
        'features' => ['فعاليات غير محدودة', 'ألبومات متعددة لكل فعالية', 'هوية القاعة (شعار ولون)', 'تقارير شهرية', 'إدارة فريق'],
        'limits' => ['اشتراك شهري', 'حصة تخزين شهرية'],
        'cta' => 'تواصل معنا',
    ],
];
?>
<section class="bg-gradient-to-b from-brand-50 to-white py-14 md:py-20">
    <div class="container mx-auto px-4 text-center max-w-2xl">
        <h1 class="text-3xl md:text-5xl font-extrabold text-gray-900 mb-4">الباقات والأسعار</h1>
        <p class="text-gray-500 leading-8">دفعة واحدة لكل فعالية — بدون اشتراكات شهرية. ابدأ بتجربة مجانية أو فعّل تصريح فعاليتك.</p>
    </div>
</section>

<section class="pb-20 bg-white">
    <div class="container mx-auto px-4">
        <div class="grid gap-6 sm:grid-cols-2 max-w-3xl mx-auto">
            <?php foreach (public_plans($plans) as $plan):
                $code = $plan['code'];
                $meta = plan_display($plan);
                $isFeatured = $code === 'pass';
                $price = (float) $plan['price'];
                $isFree = $price <= 0;
                ?>
                <div class="relative flex flex-col rounded-2xl border <?= $isFeatured ? 'border-brand-500 shadow-xl shadow-brand-100' : 'border-gray-100' ?> bg-white p-7">
                    <?php if ($meta['badge']): ?>
                        <span class="absolute -top-3 right-1/2 translate-x-1/2 px-3 py-1 rounded-full bg-brand-600 text-white text-[11px] font-bold shadow"><?= e($meta['badge']) ?></span>
                    <?php endif; ?>

                    <div class="w-11 h-11 rounded-xl <?= $isFeatured ? 'bg-brand-600 text-white' : 'bg-brand-50 text-brand-600' ?> flex items-center justify-center text-lg mb-4">
                        <i class="fa-solid <?= e($meta['icon']) ?>"></i>
                    </div>
                    <h3 class="text-lg font-extrabold text-gray-900"><?= e($plan['name_ar']) ?></h3>
                    <div class="mt-3 mb-5">
                        <?php if ($isFree): ?>
                            <span class="text-3xl font-extrabold text-gray-900">مجاني</span>
                        <?php else: ?>
                            <span class="text-3xl font-extrabold text-gray-900"><?= number_format($price) ?></span>
                            <span class="text-sm font-bold text-gray-400">ر.س</span>
                            <span class="block text-xs text-gray-400 mt-1">
                                <?= $plan['billing'] === 'monthly' ? 'شهريًا' : 'لمرة واحدة لكل فعالية' ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <ul class="space-y-2.5 text-sm text-gray-600 flex-1 mb-4">
                        <?php foreach ($meta['features'] as $feature): ?>
                            <li class="flex items-start gap-2">
                                <i class="fa-solid fa-check text-brand-500 mt-1 text-xs"></i>
                                <span><?= e($feature) ?></span>
                            </li>
                        <?php endforeach; ?>
                        <?php foreach ($meta['limits'] as $limit): ?>
                            <li class="flex items-start gap-2 text-gray-400">
                                <i class="fa-solid fa-minus mt-1 text-xs"></i>
                                <span><?= e($limit) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <a href="<?= \Lahdha\Core\Auth::check() ? url('/events') : url('/register') ?>" class="block text-center px-5 py-3 rounded-xl font-bold text-sm transition <?= $isFeatured
                        ? 'bg-brand-600 hover:bg-brand-700 text-white shadow-md shadow-brand-600/25'
                        : 'bg-brand-50 hover:bg-brand-100 text-brand-700' ?>">
                        <?= e($meta['cta']) ?>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="max-w-3xl mx-auto mt-16 rounded-2xl bg-gray-50 border border-gray-100 p-8">
            <h2 class="text-xl font-extrabold text-gray-900 mb-4 text-center">
                <i class="fa-solid fa-circle-question text-brand-500"></i>
                أسئلة متكررة
            </h2>
            <div class="space-y-4 text-sm">
                <details class="group bg-white rounded-xl border border-gray-100 p-4">
                    <summary class="font-bold text-gray-800 cursor-pointer list-none flex items-center justify-between">
                        هل تُضغط الصور عند الرفع؟
                        <i class="fa-solid fa-chevron-down text-gray-400 transition group-open:rotate-180"></i>
                    </summary>
                    <p class="text-gray-500 leading-7 mt-3">لا إطلاقًا. نحفظ الصورة بجودتها الأصلية تمامًا — بلا ضغط، بلا تغيير أبعاد، بلا إعادة ترميز.</p>
                </details>
                <details class="group bg-white rounded-xl border border-gray-100 p-4">
                    <summary class="font-bold text-gray-800 cursor-pointer list-none flex items-center justify-between">
                        هل يحتاج الضيوف لتحميل تطبيق؟
                        <i class="fa-solid fa-chevron-down text-gray-400 transition group-open:rotate-180"></i>
                    </summary>
                    <p class="text-gray-500 leading-7 mt-3">لا. الضيف يفتح الرابط أو يمسح QR Code من كاميرا هاتفه ويرفع صوره مباشرة من المتصفح.</p>
                </details>
                <details class="group bg-white rounded-xl border border-gray-100 p-4">
                    <summary class="font-bold text-gray-800 cursor-pointer list-none flex items-center justify-between">
                        متى تُحذف الصور نهائيًا؟
                        <i class="fa-solid fa-chevron-down text-gray-400 transition group-open:rotate-180"></i>
                    </summary>
                    <p class="text-gray-500 leading-7 mt-3">تبقى صورك محفوظة حتى 30 يومًا بعد انتهاء الفعالية، ويمكنك تحميلها قبل إعادتها إلى نظام الحذف التلقائي.</p>
                </details>
            </div>
        </div>
    </div>
</section>
