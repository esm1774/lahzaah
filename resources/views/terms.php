<?php
/** @var string $version @var array $seller @var int $retentionDays */
$seller = $seller ?? [];
$version = $version ?? '1.0';
$retentionDays = $retentionDays ?? 30;
?>
<section class="bg-gray-50 py-12">
    <div class="container mx-auto px-4 max-w-3xl">
        <div class="bg-white rounded-3xl border border-gray-100 p-6 sm:p-10">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-extrabold text-gray-900">الشروط وإخلاء المسؤولية</h1>
                    <p class="text-xs text-gray-400 mt-1">الإصدار <?= e($version) ?> — آخر تحديث <?= date('Y-m-d') ?></p>
                </div>
                <a href="<?= url('/') ?>" class="text-xs font-bold text-brand-600 hover:underline">الرئيسية</a>
            </div>

            <div class="mt-6 space-y-6 text-sm text-gray-600 leading-8">
                <div>
                    <h2 class="font-extrabold text-gray-900 mb-1">1) طبيعة الخدمة</h2>
                    <p>«لحظة» منصة لجمع صور ضيوف الفعاليات وعرضها عبر رابط أو QR Code. الخدمة أداة عرض ومشاركة وليست خدمة أرشفة دائمة، ويُقدَّم التصريح لفعالية واحدة ولمدة محددة تُعلن عند الشراء.</p>
                </div>

                <div>
                    <h2 class="font-extrabold text-gray-900 mb-1">2) الحساب والاستخدام</h2>
                    <p>يلتزم العميل بصحة بياناته، وبعدم استخدام الخدمة في محتوى مخالف للأنظمة أو منتهك لحقوق الغير أو مسيء. ويحق للمنصة تعليق أي حساب أو محتوى مخالف.</p>
                </div>

                <div>
                    <h2 class="font-extrabold text-gray-900 mb-1">3) المحتوى وحقوق الغير</h2>
                    <p>المحتوى المرفوع (صور، رسائل، صوت) مسؤولية من رفعه. ويقرّ العميل بحصوله على موافقة الضيوف على تصويرهم ومشاركة صورهم، وبأنه المالك أو المرخَّص له بالمحتوى.</p>
                </div>

                <div>
                    <h2 class="font-extrabold text-gray-900 mb-1">4) الدفع والتحقق</h2>
                    <p>يتم الدفع حاليًا بتحويل بنكي (STC Bank أو تحويل إلى IBAN). يُفعَّل التصريح بعد التحقق من التحويل خلال ساعات العمل، ويجب إرفاق إيصال صحيح ورقم عملية التحويل. ولا تتحمل المنصة مسؤولية تأخر التحويل أو رفضه من قبل البنك.</p>
                </div>

                <div>
                    <h2 class="font-extrabold text-gray-900 mb-1">5) الاحتفاظ والحذف</h2>
                    <p>تنتهي فترة الرفع وفق ما يُعلن عند التفعيل، ثم تبدأ فترة تحميل <strong><?= (int) $retentionDays ?> يومًا</strong>. بعدها تُحذف الصور والرسائل والأرشيفات نهائيًا. ويلتزم العميل بتحميل نسخة كاملة (ZIP) قبل انتهاء الفترة، ويُعدّ عدم تحميله مسؤولية عليه.</p>
                </div>

                <div>
                    <h2 class="font-extrabold text-gray-900 mb-1">6) توفر الخدمة</h2>
                    <p>نسعى لتوفير خدمة مستقرة، لكننا لا نضمن عدم انقطاعها أو خلوّها من الأخطاء. وقد نجري صيانة مجدولة أو اضطرارية، وقد تتأثر الخدمة بمزوّدي الاستضافة أو الشبكة أو الدفع.</p>
                </div>

                <div class="rounded-2xl bg-amber-50 border border-amber-100 p-4">
                    <h2 class="font-extrabold text-amber-900 mb-1">7) إخلاء المسؤولية</h2>
                    <p class="text-amber-900/90">تُقدَّم الخدمة «حسب المتاح» ومع بذل العناية المعقولة، دون ضمان استمراريتها أو خلوّها من الأخطاء التقنية. ولا تتحمل المنصة مسؤولية أي انقطاع أو خلل ناتج عن أعطال الاستضافة أو الشبكة أو خدمات الدفع أو الظروف الخارجة عن إرادتها، ولا عن الأضرار غير المباشرة أو فقدان بيانات لم يحمّل العميل نسخة منها خلال فترة الاحتفاظ المعلنة.</p>
                </div>

                <div>
                    <h2 class="font-extrabold text-gray-900 mb-1">8) حدود المسؤولية</h2>
                    <p>تقتصر مسؤولية المنصة — حيث تثبت — على المبلغ المدفوع لهذه الفعالية، ولا تشمل الأضرار غير المباشرة أو فقدان الأرباح أو السمعة. ولا يسري هذا الحد في حالات الغش أو الإهمال الجسيم أو ما يمنعه النظام.</p>
                </div>

                <div>
                    <h2 class="font-extrabold text-gray-900 mb-1">9) القوة القاهرة</h2>
                    <p>لا تُعد المنصة مسؤولة عن أي إخلال ناتج عن أحداث خارجة عن إرادتها المعقولة، مثل الكوارث أو انقطاع الإنترنت أو الهجمات السيبرانية أو قرارات الجهات المختصة.</p>
                </div>

                <div>
                    <h2 class="font-extrabold text-gray-900 mb-1">10) التعديلات والقانون الواجب التطبيق</h2>
                    <p>يحق للمنصة تحديث هذه الشروط، ويُطبَّق الإصدار المعلن وقت الدفع. وتخضع هذه الشروط لأنظمة المملكة العربية السعودية، وتختص محاكمها بأي نزاع.</p>
                </div>

                <div>
                    <h2 class="font-extrabold text-gray-900 mb-1">11) التواصل</h2>
                    <p>
                        <?= e((string) ($seller['name'] ?? 'لحظة')) ?>
                        <?php if (!empty($seller['email'])): ?> — <span dir="ltr"><?= e((string) $seller['email']) ?></span><?php endif; ?>
                        <?php if (!empty($seller['phone'])): ?> — <span dir="ltr"><?= e((string) $seller['phone']) ?></span><?php endif; ?>
                    </p>
                </div>
            </div>

            <div class="mt-8 flex flex-wrap gap-3">
                <a href="<?= url('/plans') ?>" class="px-5 py-3 rounded-xl bg-brand-600 text-white text-sm font-bold">الباقات</a>
                <a href="<?= url('/privacy') ?>" class="px-5 py-3 rounded-xl border border-gray-200 text-gray-700 text-sm font-bold">سياسة الخصوصية</a>
                <a href="<?= url('/refund') ?>" class="px-5 py-3 rounded-xl border border-gray-200 text-gray-700 text-sm font-bold">سياسة الاسترجاع</a>
                <a href="<?= url('/retention') ?>" class="px-5 py-3 rounded-xl border border-gray-200 text-gray-700 text-sm font-bold">سياسة الاحتفاظ</a>
            </div>
        </div>
    </div>
</section>
