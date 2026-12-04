<?php
/**
 * الصفحة الرئيسية
 * @var array<int, array<string, mixed>> $plans
 */
$planCards = [
    'free' => [
        'icon' => 'fa-seedling',
        'badge' => null,
        'features' => ['فعالية واحدة', '50 صورة بجودة أصلية', 'رابط و QR Code', 'معرض صور عام'],
        'cta' => 'ابدأ مجانًا',
    ],
    'basic' => [
        'icon' => 'fa-star',
        'badge' => 'الأكثر طلبًا',
        'features' => ['500 صورة + فيديو', 'سجل ضيوف (نص وصوت)', 'تحميل جماعي ZIP', 'دعم فني سريع'],
        'cta' => 'اشترِ الأساسية',
    ],
    'pro' => [
        'icon' => 'fa-crown',
        'badge' => null,
        'features' => ['صور غير محدودة', 'جدار صور حي Live Wall', 'فيديو حتى دقيقتين', 'رفع حتى 12 شهرًا'],
        'cta' => 'اشترِ الاحترافية',
    ],
    'business' => [
        'icon' => 'fa-building',
        'badge' => 'للأعمال',
        'features' => ['فعاليات غير محدودة', 'ألبومات متعددة', 'هوية القاعة الخاصة', 'تقارير وتقارير شهرية'],
        'cta' => 'اشترك للأعمال',
    ],
];
?>
<section class="relative overflow-hidden bg-gradient-to-b from-brand-50 via-white to-white">
    <div class="absolute -top-24 -left-24 w-96 h-96 bg-brand-200/40 rounded-full blur-3xl"></div>
    <div class="absolute -bottom-32 -right-20 w-[28rem] h-[28rem] bg-brand-100/60 rounded-full blur-3xl"></div>

    <div class="container mx-auto px-4 pt-16 pb-20 md:pt-24 md:pb-28 relative">
        <div class="max-w-3xl mx-auto text-center">
            <span class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-white border border-brand-200 text-brand-700 text-xs font-bold shadow-sm mb-6">
                <i class="fa-solid fa-bolt"></i>
                منصة عربية لصور الفعاليات
            </span>
            <h1 class="text-4xl md:text-6xl font-extrabold leading-tight text-gray-900 mb-6">
                اجمع صور ضيوفك
                <span class="text-brand-600">في لحظة واحدة</span>
            </h1>
            <p class="text-base md:text-xl text-gray-500 leading-9 mb-10">
                أنشئ فعالية، شارك رابطًا واحدًا أو QR Code، وشاهد صور ضيوفك تصل لحظيًا —
                بدون تطبيق، بدون حساب، وبجودة الصورة الأصلية دون أي ضغط.
            </p>
            <div class="flex flex-col sm:flex-row items-center justify-center gap-3">
                <a href="<?= url('/register') ?>" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-8 py-3.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold shadow-lg shadow-brand-600/25 transition">
                    <i class="fa-solid fa-plus"></i>
                    أنشئ فعاليتك مجانًا
                </a>
                <a href="<?= url('/plans') ?>" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-8 py-3.5 rounded-xl bg-white border border-gray-200 hover:border-brand-300 text-gray-700 font-bold transition">
                    <i class="fa-solid fa-tags text-brand-500"></i>
                    تصفح الباقات
                </a>
            </div>
            <p class="mt-6 text-xs text-gray-400">
                <i class="fa-solid fa-shield-halved"></i>
                صورك محفوظة بجودتها الأصلية — لا ضغط، لا إعادة ترميز، لا تحويل صيغة.
            </p>
        </div>
    </div>
</section>

<section class="py-16 md:py-24 bg-white">
    <div class="container mx-auto px-4">
        <div class="text-center max-w-2xl mx-auto mb-14">
            <h2 class="text-3xl md:text-4xl font-extrabold text-gray-900 mb-4">كل ما تحتاجه لاحتفالٍ لا يُنسى</h2>
            <p class="text-gray-500 leading-8">مميزات المنصات العالمية — بميزات إضافية مصممة للسوق العربي.</p>
        </div>

        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <?php
            $features = [
                ['icon' => 'fa-qrcode', 'title' => 'رابط و QR Code', 'desc' => 'شارك رابطًا واحدًا أو اطبع QR Code على الدعوات — الضيوف يرفعون من هواتفهم مباشرة.'],
                ['icon' => 'fa-image', 'title' => 'جودة أصلية 100%', 'desc' => 'لا ضغط، لا تغيير أبعاد، لا إعادة ترميز. الصور تصل كما التُقطت تمامًا.'],
                ['icon' => 'fa-display', 'title' => 'جدار صور حي', 'desc' => 'شاهد صور الضيوف تظهر لحظيًا على شاشة الحفل مع عرض تقديمي تلقائي.'],
                ['icon' => 'fa-book-open', 'title' => 'سجل الضيوف', 'desc' => 'رسائل نصية ورسائل صوتية من ضيوفك تُحفظ في ألبوم ذكريات جميل.'],
                ['icon' => 'fa-file-zipper', 'title' => 'تحميل جماعي ZIP', 'desc' => 'اجمع كل صور الفعالية في أرشيف واحد بجودتها الأصلية بنقرة واحدة.'],
                ['icon' => 'fa-layer-group', 'title' => 'فعاليات وألبومات متعددة', 'desc' => 'ألبوم لكل لحظة: الحفل، العشاء، الحناء — برابط واحد موحّد.'],
            ];
            foreach ($features as $f): ?>
                <div class="group p-7 rounded-2xl border border-gray-100 hover:border-brand-200 hover:shadow-xl hover:shadow-brand-100/50 bg-white transition duration-300">
                    <div class="w-12 h-12 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center text-xl mb-5 group-hover:bg-brand-600 group-hover:text-white transition">
                        <i class="fa-solid <?= e($f['icon']) ?>"></i>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 mb-2"><?= e($f['title']) ?></h3>
                    <p class="text-sm text-gray-500 leading-7"><?= e($f['desc']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="py-16 md:py-24 bg-gray-50">
    <div class="container mx-auto px-4">
        <div class="text-center max-w-2xl mx-auto mb-14">
            <h2 class="text-3xl md:text-4xl font-extrabold text-gray-900 mb-4">ثلاث خطوات فقط</h2>
            <p class="text-gray-500 leading-8">من التسجيل إلى استلام ذكرياتك — أسهل مما تتخيل.</p>
        </div>

        <div class="grid gap-8 md:grid-cols-3 max-w-4xl mx-auto">
            <?php
            $steps = [
                ['n' => '١', 'title' => 'أنشئ فعاليتك', 'desc' => 'سجّل حسابك مجانًا وأنشئ فعالية جديدة بالاسم والتاريخ.'],
                ['n' => '٢', 'title' => 'شارك الرابط أو QR', 'desc' => 'أرسل الرابط لضيوفك أو اطبع رمز QR على الدعوات والطاولات.'],
                ['n' => '٣', 'title' => 'استلم الذكريات', 'desc' => 'الصور تصل لحظيًا وتعتمدها بضغطة، ثم حمّلها كلها ZIP.'],
            ];
            foreach ($steps as $s): ?>
                <div class="text-center">
                    <div class="w-16 h-16 mx-auto mb-5 rounded-2xl bg-brand-600 text-white text-2xl font-extrabold flex items-center justify-center shadow-lg shadow-brand-600/30">
                        <?= $s['n'] ?>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 mb-2"><?= e($s['title']) ?></h3>
                    <p class="text-sm text-gray-500 leading-7"><?= e($s['desc']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section id="plans" class="py-16 md:py-24 bg-white scroll-mt-20">
    <div class="container mx-auto px-4">
        <div class="text-center max-w-2xl mx-auto mb-14">
            <h2 class="text-3xl md:text-4xl font-extrabold text-gray-900 mb-4">باقات تناسب كل مناسبة</h2>
            <p class="text-gray-500 leading-8">تصريح واحد لكل فعالية يفتح كل المزايا — مع فترة تحميل واضحة قبل الحذف.</p>
        </div>

        <div class="grid gap-6 sm:grid-cols-2 max-w-3xl mx-auto">
            <?php foreach (public_plans($plans) as $plan):
                $code = $plan['code'];
                $meta = plan_display($plan);
                $isFeatured = $code === 'pass';
                $price = (float) $plan['price'];
                $isFree = $price <= 0;
                ?>
                <div class="relative flex flex-col rounded-2xl border <?= $isFeatured ? 'border-brand-500 shadow-xl shadow-brand-100 scale-[1.02]' : 'border-gray-100' ?> bg-white p-7">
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
                    <ul class="space-y-2.5 text-sm text-gray-600 flex-1 mb-6">
                        <?php foreach ($meta['features'] as $feature): ?>
                            <li class="flex items-start gap-2">
                                <i class="fa-solid fa-check text-brand-500 mt-1 text-xs"></i>
                                <span><?= e($feature) ?></span>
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

        <p class="text-center text-xs text-gray-400 mt-8">
            الدفع بتحويل بنكي — 49 ر.س لكل فعالية
        </p>
    </div>
</section>

<section class="py-16 md:py-24 bg-gradient-to-br from-brand-700 via-brand-600 to-brand-800 text-white relative overflow-hidden">
    <div class="absolute inset-0 opacity-10" style="background-image: radial-gradient(circle at 20% 20%, white 1px, transparent 1px); background-size: 28px 28px;"></div>
    <div class="container mx-auto px-4 text-center relative max-w-2xl">
        <h2 class="text-3xl md:text-4xl font-extrabold mb-4">جاهز لتبدأ حفظ لحظاتك؟</h2>
        <p class="text-brand-100 leading-8 mb-8">أنشئ فعاليتك الأولى الآن — مجانًا وبدون بطاقة ائتمانية.</p>
        <a href="<?= url('/register') ?>" class="inline-flex items-center gap-2 px-10 py-4 rounded-xl bg-white text-brand-700 font-extrabold shadow-xl hover:scale-[1.03] transition">
            <i class="fa-solid fa-rocket"></i>
            ابدأ الآن مجانًا
        </a>
    </div>
</section>
