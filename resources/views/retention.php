<?php
/** @var int $passDays @var int $graceDays */
$passDays = $passDays ?? 7;
$graceDays = $graceDays ?? 30;
?>
<section class="bg-gray-50 py-12">
    <div class="container mx-auto px-4 max-w-3xl">
        <div class="bg-white rounded-3xl border border-gray-100 p-6 sm:p-10">
            <h1 class="text-2xl font-extrabold text-gray-900">سياسة الاحتفاظ بالصور</h1>
            <p class="text-sm text-gray-500 mt-2 leading-8">
                نوضح هنا مدة بقاء صور فعاليتك وكيف يمكنك الاحتفاظ بنسخة منها.
            </p>

            <div class="mt-6 space-y-4">
                <div class="rounded-2xl bg-brand-50 p-4">
                    <h2 class="font-bold text-brand-800">1) فترة الرفع</h2>
                    <p class="text-sm text-gray-600 mt-1 leading-7">
                        تبدأ عند تفعيل التصريح وتستمر <strong><?= (int) $passDays ?> أيام</strong>، أو حتى
                        <strong>48 ساعة بعد تاريخ الفعالية</strong> — أيهما أبعد. خلالها يرفع الضيوف الصور ويعمل الجدار الحي.
                    </p>
                </div>

                <div class="rounded-2xl bg-amber-50 p-4">
                    <h2 class="font-bold text-amber-800">2) فترة التحميل</h2>
                    <p class="text-sm text-gray-600 mt-1 leading-7">
                        بعد انتهاء الرفع تبدأ فترة تحميل <strong><?= (int) $graceDays ?> يومًا</strong>،
                        يمكنك خلالها عرض الصور والرسائل وتحميل أرشيف ZIP كامل.
                    </p>
                </div>

                <div class="rounded-2xl bg-red-50 p-4">
                    <h2 class="font-bold text-red-700">3) الحذف النهائي</h2>
                    <p class="text-sm text-gray-600 mt-1 leading-7">
                        بعد انتهاء فترة التحميل تُحذف الصور والرسائل والأرشيفات نهائيًا من الخادم،
                        ويصبح رابط الفعالية غير متاح. نرسل تذكيرات بالبريد قبل الحذف بـ 7 و3 ويوم واحد.
                    </p>
                </div>

                <div class="rounded-2xl bg-gray-50 p-4">
                    <h2 class="font-bold text-gray-800">4) نوصي دائمًا</h2>
                    <p class="text-sm text-gray-600 mt-1 leading-7">
                        حمّل نسخة ZIP واحتفظ بها في مكان آمن قبل انتهاء فترة التحميل. يمكن طلب
                        تمديد فترة التحميل قبل انتهائها.
                    </p>
                </div>
            </div>

            <div class="mt-8 flex flex-wrap gap-3">
                <a href="<?= url('/') ?>" class="px-5 py-3 rounded-xl bg-brand-600 text-white text-sm font-bold">ابدأ فعالية</a>
                <a href="<?= url('/plans') ?>" class="px-5 py-3 rounded-xl border border-gray-200 text-gray-700 text-sm font-bold">الباقات</a>
            </div>
        </div>
    </div>
</section>
