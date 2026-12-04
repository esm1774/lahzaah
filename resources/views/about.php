<?php
/** @var array $seller */
$seller = $seller ?? [];
$wa = (string) ($seller['phone'] ?? '');
?>
<section class="bg-gradient-to-b from-brand-50 to-white py-14 md:py-20">
    <div class="container mx-auto px-4 max-w-3xl text-center">
        <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white border border-brand-100 text-brand-700 text-[11px] font-bold">
            <i class="fa-solid fa-camera-retro"></i> لحظة
        </span>
        <h1 class="mt-5 text-3xl md:text-5xl font-extrabold text-gray-900 leading-tight">نحفظ لحظاتك… ثم نعيدها لك</h1>
        <p class="mt-4 text-gray-500 leading-8 text-sm md:text-base max-w-2xl mx-auto">
            «لحظة» منصة عربية تساعدك على جمع صور ضيوف فعاليتك في مكان واحد — عبر رابط واحد أو QR Code،
            بجودة الصورة الأصلية، وبدون أن يُثبّت الضيف أي تطبيق.
        </p>
    </div>
</section>

<section class="pb-16 bg-white">
    <div class="container mx-auto px-4 max-w-4xl space-y-6">

        <div class="grid md:grid-cols-2 gap-4">
            <div class="rounded-3xl border border-gray-100 bg-white p-6">
                <span class="w-10 h-10 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center"><i class="fa-solid fa-bullseye"></i></span>
                <h2 class="mt-4 font-extrabold text-gray-900">رسالتنا</h2>
                <p class="mt-2 text-sm text-gray-600 leading-7">
                    أن يعيش كل منظم فعالية لحظته دون قلق على الصور: يرفع الضيوف بحرية، وتصل الصور للمضيف كاملة وبجودتها الأصلية،
                    مع وضوح تام في مدة الاحتفاظ وكيفية التحميل.
                </p>
            </div>
            <div class="rounded-3xl border border-gray-100 bg-white p-6">
                <span class="w-10 h-10 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center"><i class="fa-solid fa-shield-halved"></i></span>
                <h2 class="mt-4 font-extrabold text-gray-900">الخصوصية أولًا</h2>
                <p class="mt-2 text-sm text-gray-600 leading-7">
                    لا نستخدم كوكيز إعلانية، ولا نبيع بياناتك. هوية الضيف محفوظة على جهازه، ورموز التحقق لا تُستنتج من بصمة الجهاز،
                    والمحتوى يُحذف نهائيًا بعد انتهاء فترة الاحتفاظ المعلنة.
                </p>
            </div>
        </div>

        <div class="rounded-3xl border border-gray-100 bg-gray-50 p-6">
            <h2 class="font-extrabold text-gray-900 text-lg">ماذا تقدّم «لحظة»؟</h2>
            <div class="grid sm:grid-cols-2 gap-4 mt-4 text-sm text-gray-600">
                <div class="flex items-start gap-2"><i class="fa-solid fa-qrcode text-brand-600 mt-1"></i><span>رابط رفع وQR Code يعملان من كاميرا الهاتف بلا تطبيق.</span></div>
                <div class="flex items-start gap-2"><i class="fa-solid fa-image text-brand-600 mt-1"></i><span>حفظ الصور بجودتها الأصلية تمامًا — دون ضغط أو إعادة ترميز.</span></div>
                <div class="flex items-start gap-2"><i class="fa-solid fa-tv text-brand-600 mt-1"></i><span>جدار صور حي (Live Wall) يظهر فيه كل جديد أثناء الحفل.</span></div>
                <div class="flex items-start gap-2"><i class="fa-solid fa-comment-dots text-brand-600 mt-1"></i><span>سجل ضيوف: رسائل نصية وصوتية بعد موافقة المضيف.</span></div>
                <div class="flex items-start gap-2"><i class="fa-solid fa-file-zipper text-brand-600 mt-1"></i><span>تحميل جماعي ZIP لكل الصور في خطوة واحدة.</span></div>
                <div class="flex items-start gap-2"><i class="fa-regular fa-clock text-brand-600 mt-1"></i><span>مدة احتفاظ واضحة وعدّاد للتحميل قبل الحذف.</span></div>
            </div>
        </div>

        <div class="grid sm:grid-cols-3 gap-4">
            <div class="rounded-2xl border border-gray-100 p-5 text-center">
                <span class="text-2xl font-extrabold text-brand-600">01</span>
                <p class="mt-2 text-sm font-bold text-gray-800">أنشئ فعاليتك</p>
                <p class="text-[11px] text-gray-500 mt-1 leading-5">من لوحة التحكم خلال دقيقة.</p>
            </div>
            <div class="rounded-2xl border border-gray-100 p-5 text-center">
                <span class="text-2xl font-extrabold text-brand-600">02</span>
                <p class="mt-2 text-sm font-bold text-gray-800">شارك الرابط أو QR</p>
                <p class="text-[11px] text-gray-500 mt-1 leading-5">الضيوف يرفعون من المتصفح مباشرة.</p>
            </div>
            <div class="rounded-2xl border border-gray-100 p-5 text-center">
                <span class="text-2xl font-extrabold text-brand-600">03</span>
                <p class="mt-2 text-sm font-bold text-gray-800">شاهد وحمّل</p>
                <p class="text-[11px] text-gray-500 mt-1 leading-5">جدار حي، ثم أرشيف ZIP قبل انتهاء المدة.</p>
            </div>
        </div>

        <div class="rounded-3xl bg-gray-900 text-white p-8 text-center">
            <h2 class="text-xl font-extrabold">لديك سؤال أو فعالية قادمة؟</h2>
            <p class="text-sm text-gray-300 mt-2">نسعد بخدمتك — تواصل معنا مباشرة.</p>
            <div class="mt-5 flex flex-wrap justify-center gap-3">
                <?php if ($wa !== ''): ?>
                    <a href="<?= e(whatsapp_url($wa, 'مرحبًا، أريد الاستفسار عن تصريح فعالية')) ?>" target="_blank" rel="noopener"
                       class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-green-500 hover:bg-green-600 text-white text-sm font-bold">
                        <i class="fa-brands fa-whatsapp"></i> واتساب
                    </a>
                <?php endif; ?>
                <?php if (!empty($seller['email'])): ?>
                    <a href="mailto:<?= e((string) $seller['email']) ?>" class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-white/10 hover:bg-white/20 text-white text-sm font-bold">
                        <i class="fa-regular fa-envelope"></i> البريد
                    </a>
                <?php endif; ?>
                <a href="<?= url('/plans') ?>" class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-sm font-bold">الباقات</a>
            </div>
        </div>

        <p class="text-center text-[11px] text-gray-400">
            <?= e((string) ($seller['name'] ?? 'لحظة')) ?> — المملكة العربية السعودية
        </p>
    </div>
</section>
