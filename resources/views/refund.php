<?php
/** @var array $seller */
$seller = $seller ?? [];
?>
<section class="bg-gray-50 py-12">
    <div class="container mx-auto px-4 max-w-3xl">
        <div class="bg-white rounded-3xl border border-gray-100 p-6 sm:p-10">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-extrabold text-gray-900">سياسة الاسترجاع</h1>
                    <p class="text-xs text-gray-400 mt-1">آخر تحديث <?= date('Y-m-d') ?></p>
                </div>
                <a href="<?= url('/') ?>" class="text-xs font-bold text-brand-600 hover:underline">الرئيسية</a>
            </div>

            <div class="mt-6 space-y-6 text-sm text-gray-600 leading-8">
                <div class="rounded-2xl bg-brand-50 p-4">
                    <p class="text-brand-900 font-bold">الخدمة رقمية تُفعَّل لمرة واحدة لكل فعالية (تصريح فعالية). نوضح هنا حالات الاسترجاع بوضوح قبل الشراء.</p>
                </div>

                <div>
                    <h2 class="font-extrabold text-gray-900 mb-1">1) قبل تفعيل التصريح</h2>
                    <p>يمكنك طلب استرجاع كامل للمبلغ قبل اعتماد الدفع وتفعيل التصريح، خلال <strong>7 أيام</strong> من تاريخ التحويل، بشرط عدم استخدام الخدمة. يُعاد المبلغ إلى نفس وسيلة الدفع بعد خصم أي رسوم تحويل فعلية إن وُجدت.</p>
                </div>

                <div>
                    <h2 class="font-extrabold text-gray-900 mb-1">2) بعد تفعيل التصريح</h2>
                    <p>لا يُسترد المبلغ بعد تفعيل التصريح وبدء فترة الرفع، لأن الخدمة أصبحت متاحة ومستهلكة. ويشمل ذلك عدم استخدام الفعالية أو عدم رفع الضيوف للصور، أو إلغاء الحفل بعد التفعيل.</p>
                </div>

                <div>
                    <h2 class="font-extrabold text-gray-900 mb-1">3) حالات استثنائية</h2>
                    <ul class="list-disc pr-5 space-y-1">
                        <li><strong>عطل تقني يمنع استخدام الخدمة</strong> ولم نتمكن من إصلاحه خلال مدة معقولة: استرجاع كامل أو رصيد بديل حسب اختيارك.</li>
                        <li><strong>تحويل مكرر</strong> لنفس الفعالية: يُسترد المبلغ الزائد بعد التحقق.</li>
                        <li><strong>رفض التحقق من التحويل:</strong> يمكنك رفع إيصال صحيح بدلًا من الاسترجاع، أو طلب استرجاع المبلغ.</li>
                        <li><strong>خطأ في المبلغ المحوَّل:</strong> يُعاد الفرق أو يُطلب استكماله.</li>
                    </ul>
                </div>

                <div>
                    <h2 class="font-extrabold text-gray-900 mb-1">4) ما لا يُعد سببًا للاسترجاع</h2>
                    <ul class="list-disc pr-5 space-y-1">
                        <li>انتهاء فترة الاحتفاظ وحذف الصور بعد إشعارات مسبقة.</li>
                        <li>عدم تحميل العميل نسخة ZIP خلال فترة التحميل.</li>
                        <li>عدم إعجاب الضيوف بالصور أو قلة عددها.</li>
                        <li>انقطاع مؤقت في الإنترنت أو أعطال خارجة عن إرادتنا.</li>
                    </ul>
                </div>

                <div>
                    <h2 class="font-extrabold text-gray-900 mb-1">5) طريقة طلب الاسترجاع</h2>
                    <p>أرسل إلى
                        <?php if (!empty($seller['email'])): ?><span dir="ltr"><?= e((string) $seller['email']) ?></span><?php else: ?>بريد الدعم<?php endif; ?>
                        <?php if (!empty($seller['phone'])): ?> أو واتساب <span dir="ltr"><?= e((string) $seller['phone']) ?></span><?php endif; ?>
                        المعلومات التالية: البريد المسجّل، اسم الفعالية/رابطها، المرجع `LAH-…`، رقم عملية التحويل، وسبب الطلب. نؤكد الاستلام ونعالج الطلب خلال <strong>5–7 أيام عمل</strong>.
                    </p>
                </div>

                <div>
                    <h2 class="font-extrabold text-gray-900 mb-1">6) مدة الإعادة</h2>
                    <p>تُعاد المبالغ إلى نفس وسيلة الدفع خلال <strong>5–7 أيام عمل</strong> من الموافقة، وقد يختلف وقت الظهور حسب البنك.</p>
                </div>

                <div>
                    <h2 class="font-extrabold text-gray-900 mb-1">7) النزاعات</h2>
                    <p>نفضّل حل أي نزاع وديًا أولًا. وتخضع هذه السياسة لأنظمة المملكة العربية السعودية، بما في ذلك أنظمة حماية المستهلك والتجارة الإلكترونية، ولا تمنع هذه السياسة أي حق نظامي مقرر لك.</p>
                </div>
            </div>

            <div class="mt-8 flex flex-wrap gap-3">
                <a href="<?= url('/terms') ?>" class="px-5 py-3 rounded-xl bg-brand-600 text-white text-sm font-bold">الشروط وإخلاء المسؤولية</a>
                <a href="<?= url('/privacy') ?>" class="px-5 py-3 rounded-xl border border-gray-200 text-gray-700 text-sm font-bold">سياسة الخصوصية</a>
            </div>
        </div>
    </div>
</section>
