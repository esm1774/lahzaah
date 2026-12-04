<?php
/** @var array $seller @var int $retentionDays */
$seller = $seller ?? [];
$retentionDays = $retentionDays ?? 30;
?>
<section class="bg-gray-50 py-12">
    <div class="container mx-auto px-4 max-w-3xl">
        <div class="bg-white rounded-3xl border border-gray-100 p-6 sm:p-10">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-extrabold text-gray-900">سياسة الخصوصية</h1>
                    <p class="text-xs text-gray-400 mt-1">آخر تحديث <?= date('Y-m-d') ?></p>
                </div>
                <a href="<?= url('/') ?>" class="text-xs font-bold text-brand-600 hover:underline">الرئيسية</a>
            </div>

            <div class="mt-6 space-y-6 text-sm text-gray-600 leading-8">
                <div>
                    <h2 class="font-extrabold text-gray-900 mb-1">1) من نحن</h2>
                    <p>«<?= e((string) ($seller['name'] ?? 'لحظة')) ?>» منصة لجمع صور ضيوف الفعاليات وعرضها. نحن المتحكم في البيانات الشخصية التي تُجمع عبر المنصة، ويمكن التواصل معنا عبر
                        <?php if (!empty($seller['email'])): ?><span dir="ltr"><?= e((string) $seller['email']) ?></span><?php else: ?>بريد الدعم<?php endif; ?>
                        <?php if (!empty($seller['phone'])): ?> أو واتساب <span dir="ltr"><?= e((string) $seller['phone']) ?></span><?php endif; ?>.
                    </p>
                </div>

                <div>
                    <h2 class="font-extrabold text-gray-900 mb-1">2) البيانات التي نجمعها</h2>
                    <ul class="list-disc pr-5 space-y-1">
                        <li><strong>بيانات الحساب:</strong> الاسم، البريد الإلكتروني، كلمة المرور (مشفّرة)، وحالة التوثيق.</li>
                        <li><strong>بيانات الفعالية:</strong> العنوان، التاريخ، الوصف، وصورة الغلاف.</li>
                        <li><strong>محتوى الضيوف:</strong> الاسم الذي يُدخله الضيف، الصور، والرسائل النصية والصوتية.</li>
                        <li><strong>بيانات تقنية:</strong> عنوان IP، نوع المتصفح، ووقت الاستخدام — للأمان ومنع الإساءة.</li>
                        <li><strong>بيانات الدفع:</strong> المبلغ، مرجع التحويل، رقم العملية، وصورة الإيصال. لا نحتفظ ببيانات بطاقات (الدفع حاليًا بتحويل بنكي).</li>
                    </ul>
                </div>

                <div>
                    <h2 class="font-extrabold text-gray-900 mb-1">3) الغرض من المعالجة</h2>
                    <p>نستخدم البيانات لتقديم الخدمة وتشغيل الفعالية، والتحقق من الدفع، والدعم الفني، وحماية المنصة من الإساءة، والوفاء بالالتزامات النظامية. لا نبيع بياناتك ولا نشاركها لأغراض تسويقية.</p>
                </div>

                <div>
                    <h2 class="font-extrabold text-gray-900 mb-1">4) الأساس النظامي</h2>
                    <p>نعالج البيانات استنادًا إلى تنفيذ العقد معك، وموافقتك عند رفع المحتوى، ومصالحنا المشروعة في الأمان، والالتزامات النظامية.</p>
                </div>

                <div>
                    <h2 class="font-extrabold text-gray-900 mb-1">5) ملفات تعريف الارتباط والتخزين المحلي</h2>
                    <p>نستخدم كوكي جلسة واحدًا (<?= e((string) config('app.session.name', 'lahdha_session')) ?>) لتسجيل الدخول، وتخزينًا محليًا في متصفح الضيف لتذكّر رمز الهوية على الجهاز. لا نستخدم كوكيز إعلانية أو تتبّعًا خارجيًا.</p>
                </div>

                <div>
                    <h2 class="font-extrabold text-gray-900 mb-1">6) مشاركة البيانات مع مزوّدي الخدمة</h2>
                    <p>نستعين بمزوّدي استضافة وبريد إلكتروني لتشغيل الخدمة، ونشارك معهم الحد الأدنى اللازم فقط. لا نشارك بياناتك مع أي طرف آخر إلا بموجب النظام أو بموافقتك.</p>
                </div>

                <div>
                    <h2 class="font-extrabold text-gray-900 mb-1">7) مدة الاحتفاظ</h2>
                    <ul class="list-disc pr-5 space-y-1">
                        <li>محتوى الفعالية يُحفظ حتى انتهاء فترة الرفع ثم فترة تحميل <strong><?= (int) $retentionDays ?> يومًا</strong>، وبعدها يُحذف نهائيًا.</li>
                        <li>بيانات الحساب تبقى ما دام الحساب نشطًا، وتُحذف عند طلب الحذف ما لم يوجد التزام نظامي بالاحتفاظ.</li>
                        <li>النسخ الاحتياطية للقاعدة تُحفظ لمدة محدودة (حتى 14 يومًا) ثم تُستبدل.</li>
                        <li>سجلات الأمان والأخطاء تُحفظ لمدة محدودة لأغراض الحماية.</li>
                    </ul>
                </div>

                <div>
                    <h2 class="font-extrabold text-gray-900 mb-1">8) حقوقك</h2>
                    <p>يحق لك طلب الوصول إلى بياناتك أو تصحيحها أو حذفها أو تقييد معالجتها أو الاعتراض عليها، وسحب موافقتك. أرسل طلبك إلى بريد الدعم وسنستجيب خلال المدة النظامية.</p>
                </div>

                <div>
                    <h2 class="font-extrabold text-gray-900 mb-1">9) الأمان</h2>
                    <p>نستخدم تشفير كلمات المرور، واتصالات مشفّرة (HTTPS)، وتقييد الوصول، ومراقبة المحاولات المشبوهة. ومع ذلك لا يمكن ضمان أمان مطلق لأي خدمة على الإنترنت.</p>
                </div>

                <div>
                    <h2 class="font-extrabold text-gray-900 mb-1">10) خصوصية الضيوف</h2>
                    <p>عند مسح QR، يُطلب من الضيف اسمه ورمز سري من 4 أرقام. تُحفظ الصور مرتبطة بهويته على الجهاز، ولا يمكن استرجاع هويته تلقائيًا من بصمة الجهاز حمايةً لخصوصيته. ويُنبَّه الضيف بأن الصور تظهر للمضيف وقد تظهر في المعرض/الجدار بعد الموافقة.</p>
                </div>

                <div>
                    <h2 class="font-extrabold text-gray-900 mb-1">11) الأطفال</h2>
                    <p>الخدمة غير موجهة لمن هم دون 18 عامًا، ولا نجمع بياناتهم عمدًا. إن وصلتنا بيانات طفل دون موافقة ولي الأمر سنحذفها.</p>
                </div>

                <div>
                    <h2 class="font-extrabold text-gray-900 mb-1">12) التعديلات</h2>
                    <p>قد نحدّث هذه السياسة، وسننشر تاريخ التحديث في أعلى الصفحة. استمرار استخدام الخدمة بعد التحديث يعني موافقتك على النسخة المحدّثة.</p>
                </div>

                <div>
                    <h2 class="font-extrabold text-gray-900 mb-1">13) التواصل</h2>
                    <p>
                        <?= e((string) ($seller['name'] ?? 'لحظة')) ?>
                        <?php if (!empty($seller['email'])): ?> — <span dir="ltr"><?= e((string) $seller['email']) ?></span><?php endif; ?>
                        <?php if (!empty($seller['phone'])): ?> — واتساب <span dir="ltr"><?= e((string) $seller['phone']) ?></span><?php endif; ?>
                    </p>
                </div>
            </div>

            <div class="mt-8 flex flex-wrap gap-3">
                <a href="<?= url('/terms') ?>" class="px-5 py-3 rounded-xl bg-brand-600 text-white text-sm font-bold">الشروط وإخلاء المسؤولية</a>
                <a href="<?= url('/refund') ?>" class="px-5 py-3 rounded-xl border border-gray-200 text-gray-700 text-sm font-bold">سياسة الاسترجاع</a>
            </div>
        </div>
    </div>
</section>
