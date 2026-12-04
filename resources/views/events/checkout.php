<?php
/**
 * تفعيل التصريح بالتحويل البنكي.
 * @var array $event @var array $plan @var array $payment @var array $bank
 * @var int $maxMb @var string|null $error @var string|null $success
 */
$event = $event ?? [];
$plan = $plan ?? [];
$payment = $payment ?? [];
$bank = $bank ?? [];
$maxMb = $maxMb ?? 5;
$eventId = (int) ($event['id'] ?? 0);
$price = (float) ($plan['price'] ?? 49);
$reference = (string) ($payment['reference_code'] ?? '');
$hasReceipt = !empty($payment['receipt_path']);
$expires = (string) ($payment['expires_at'] ?? '');
$bankReady = trim((string) ($bank['iban'] ?? '')) !== '' && trim((string) ($bank['beneficiary'] ?? '')) !== '';
?>
<section class="bg-gray-50 min-h-screen py-8">
    <div class="container mx-auto px-4 max-w-3xl">

        <div class="flex items-center justify-between gap-3 mb-6">
            <div>
                <h1 class="text-xl md:text-2xl font-extrabold text-gray-900">تفعيل تصريح الفعالية</h1>
                <p class="text-xs text-gray-500 mt-1"><?= e((string) ($event['title'] ?? '')) ?></p>
            </div>
            <a href="<?= url('/events/' . $eventId) ?>" class="px-4 py-2.5 rounded-xl border border-gray-200 text-gray-600 text-xs font-bold hover:bg-white">رجوع</a>
        </div>

        <?php if ($error): ?><div class="mb-4 rounded-xl bg-red-50 border border-red-100 text-red-700 text-xs font-bold p-3"><?= e($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="mb-4 rounded-xl bg-green-50 border border-green-100 text-green-700 text-xs font-bold p-3"><?= e($success) ?></div><?php endif; ?>

        <div class="grid md:grid-cols-5 gap-4">
            <div class="md:col-span-3 space-y-4">
                <div class="bg-white rounded-2xl border border-gray-100 p-5">
                    <h2 class="font-extrabold text-gray-900 text-sm">بيانات التحويل</h2>
                    <p class="text-[11px] text-gray-500 mt-1">حوّل المبلغ من تطبيق بنكك إلى الحساب التالي، ثم ارفع الإيصال.</p>

                    <?php if (!$bankReady): ?>
                        <div class="mt-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-[11px] font-bold p-3">
                            لم تُضبط بيانات الحساب البنكي بعد. أضفها من إعدادات لوحة الإدارة.
                        </div>
                    <?php endif; ?>

                    <div class="mt-4 space-y-3">
                        <?php if (trim((string) ($bank['stc_phone'] ?? '')) !== ''): ?>
                            <div class="rounded-xl border border-brand-100 bg-brand-50/50 p-4">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-xs font-extrabold text-gray-800"><i class="fa-solid fa-mobile-screen text-brand-600 ml-1"></i> STC Bank — تحويل على رقم الجوال</p>
                                    <span class="text-[10px] font-bold bg-white text-brand-700 px-2 py-1 rounded-lg">الأسرع</span>
                                </div>
                                <div class="flex items-center gap-2 mt-2">
                                    <code id="stc-phone" class="font-mono font-extrabold text-lg text-gray-900 select-all" dir="ltr"><?= e((string) $bank['stc_phone']) ?></code>
                                    <button type="button" data-copy="stc-phone" class="text-gray-400 hover:text-brand-600"><i class="fa-regular fa-copy"></i></button>
                                </div>
                                <p class="text-[10px] text-gray-500 mt-2 leading-5">من تطبيق STC Bank → تحويل → أدخل رقم الجوال أعلاه، واكتب الرمز المرجعي في الملاحظات.</p>
                            </div>
                        <?php endif; ?>

                        <div class="rounded-xl border border-gray-200 bg-gray-50 p-4">
                            <p class="text-xs font-extrabold text-gray-800"><i class="fa-solid fa-building-columns text-gray-500 ml-1"></i> تحويل بنكي (IBAN)</p>
                            <?php if (trim((string) ($bank['iban'] ?? '')) !== '' || trim((string) ($bank['beneficiary'] ?? '')) !== ''): ?>
                                <dl class="mt-2 space-y-1.5 text-[11px]">
                                    <div class="flex justify-between"><dt class="text-gray-500">البنك</dt><dd class="font-bold text-gray-800"><?= e((string) ($bank['name'] ?? '')) ?></dd></div>
                                    <div class="flex justify-between"><dt class="text-gray-500">اسم المستفيد</dt><dd class="font-bold text-gray-800"><?= e((string) ($bank['beneficiary'] ?? '')) ?></dd></div>
                                    <div class="flex justify-between items-center gap-2">
                                        <dt class="text-gray-500">IBAN</dt>
                                        <dd class="flex items-center gap-2">
                                            <code id="iban" class="font-mono text-[10px] text-gray-800 select-all" dir="ltr"><?= e((string) ($bank['iban'] ?? '')) ?></code>
                                            <button type="button" data-copy="iban" class="text-gray-400 hover:text-brand-600"><i class="fa-regular fa-copy"></i></button>
                                        </dd>
                                    </div>
                                </dl>
                            <?php else: ?>
                                <p class="text-[10px] text-amber-700 font-bold mt-2">سيُضاف IBAN قريبًا — استخدم STC Bank حاليًا.</p>
                            <?php endif; ?>
                        </div>

                        <dl class="space-y-2 text-xs pt-1">
                            <div class="flex justify-between gap-3"><dt class="text-gray-500">المبلغ</dt><dd class="font-extrabold text-brand-700"><?= e(number_format($price, 2)) ?> ر.س</dd></div>
                            <div class="flex justify-between gap-3 items-center border-t border-gray-100 pt-2">
                                <dt class="text-gray-500">الرمز المرجعي (اكتبه في الملاحظات)</dt>
                                <dd class="flex items-center gap-2">
                                    <code id="ref" class="font-mono font-bold text-[11px] text-gray-900 select-all"><?= e($reference) ?></code>
                                    <button type="button" data-copy="ref" class="text-gray-400 hover:text-brand-600"><i class="fa-regular fa-copy"></i></button>
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <?php if (trim((string) ($bank['whatsapp'] ?? '')) !== ''): ?>
                        <a href="<?= e(whatsapp_url((string) $bank['whatsapp'], 'مرحبًا، لدي سؤال بخصوص تفعيل تصريح فعالية: ' . (string) ($event['title'] ?? ''))) ?>"
                           target="_blank" rel="noopener"
                           class="mt-3 inline-flex w-full items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-green-50 text-green-700 text-[11px] font-bold hover:bg-green-100 transition">
                            <i class="fa-brands fa-whatsapp text-sm"></i> تواصل معنا عبر واتساب
                        </a>
                    <?php endif; ?>

                    <div class="mt-4 rounded-xl bg-gray-50 p-3 text-[11px] text-gray-500 leading-6">
                        <p><i class="fa-solid fa-circle-info ml-1"></i> اكتب الرمز المرجعي في حقل «ملاحظات/الغرض» أثناء التحويل.</p>
                        <p>التحقق يتم خلال ساعات العمل، ويُفعَّل التصريح تلقائيًا بعد الاعتماد.</p>
                        <?php if ($expires !== ''): ?><p class="text-amber-700 font-bold">مهلة الطلب: حتى <?= e($expires) ?> (24 ساعة).</p><?php endif; ?>
                    </div>
                </div>

                <?php if (!$hasReceipt): ?>
                    <form method="post" action="<?= url('/events/' . $eventId . '/checkout') ?>" enctype="multipart/form-data" class="bg-white rounded-2xl border border-gray-100 p-5 space-y-4">
                        <?= csrf_field() ?>
                        <div>
                            <label class="block text-[11px] font-bold text-gray-500 mb-1.5">رقم عملية التحويل (إلزامي)</label>
                            <input type="text" name="transaction_ref" required maxlength="120"
                                   class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm focus:bg-white focus:border-brand-400 focus:outline-none"
                                   placeholder="من تطبيق البنك / الإيصال">
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-gray-500 mb-1.5">صورة الإيصال (JPG / PNG / PDF — حتى <?= (int) $maxMb ?>MB)</label>
                            <input type="file" name="receipt" required accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf"
                                   class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm file:ml-3 file:px-3 file:py-1.5 file:rounded-lg file:bg-brand-50 file:text-brand-700 file:border-0 file:text-xs file:font-bold">
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-gray-500 mb-1.5">رقم واتساب (اختياري — لتصلك إشعارات التفعيل)</label>
                            <input type="tel" name="whatsapp_phone" maxlength="16" dir="ltr" placeholder="05xxxxxxxx"
                                   class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm focus:bg-white focus:border-brand-400 focus:outline-none">
                        </div>

                        <label class="flex items-start gap-2 text-[11px] text-gray-600 leading-6">
                            <input type="checkbox" name="terms_accepted" required class="mt-1 accent-brand-600">
                            <span>أوافق على <a href="<?= url('/terms') ?>" target="_blank" class="text-brand-600 font-bold underline">الشروط وإخلاء المسؤولية</a> و<a href="<?= url('/privacy') ?>" target="_blank" class="text-brand-600 font-bold underline">سياسة الخصوصية</a>، وأقرّ بمسؤوليتي عن تحميل نسخة من الصور قبل انتهاء فترة الاحتفاظ.</span>
                        </label>

                        <button type="submit" class="w-full py-3 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-sm font-bold transition">
                            <i class="fa-solid fa-paper-plane ml-1"></i> إرسال الطلب للتحقق
                        </button>
                    </form>
                <?php else: ?>
                    <div class="bg-white rounded-2xl border border-green-200 p-5">
                        <h2 class="font-bold text-green-700 text-sm"><i class="fa-solid fa-circle-check ml-1"></i> تم إرسال إيصالك</h2>
                        <p class="text-xs text-gray-500 mt-2">الطلب الآن «بانتظار التحقق». ستصلك رسالة بريد عند التفعيل.</p>
                        <div class="flex gap-2 mt-4">
                            <a href="<?= url('/events/' . $eventId . '/checkout/status') ?>" class="px-4 py-2.5 rounded-xl bg-gray-900 text-white text-xs font-bold">حالة الطلب</a>
                            <a href="<?= url('/payments/' . (int) ($payment['id'] ?? 0) . '/receipt') ?>" target="_blank" class="px-4 py-2.5 rounded-xl border border-gray-200 text-gray-600 text-xs font-bold">عرض الإيصال</a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="md:col-span-2">
                <div class="bg-white rounded-2xl border border-gray-100 p-5">
                    <h3 class="font-extrabold text-gray-900 text-sm">ماذا يشمل التصريح؟</h3>
                    <ul class="mt-3 space-y-2 text-[11px] text-gray-600 leading-6">
                        <li><i class="fa-solid fa-check text-green-600 ml-1"></i> رفع حتى <?= (int) ($plan['max_media_per_event'] ?? 1000) ?> صورة</li>
                        <li><i class="fa-solid fa-check text-green-600 ml-1"></i> جدار حي في الحفل</li>
                        <li><i class="fa-solid fa-check text-green-600 ml-1"></i> سجل ضيوف (نص + صوت)</li>
                        <li><i class="fa-solid fa-check text-green-600 ml-1"></i> فترة تحميل <?= (int) \Lahdha\Services\EventLifecycle::graceDays() ?> يومًا + أرشيف ZIP</li>
                        <li><i class="fa-solid fa-check text-green-600 ml-1"></i> مساحة حتى <?= (int) ($plan['storage_quota_gb'] ?? 10) ?>GB</li>
                    </ul>
                    <p class="mt-4 text-[11px] text-gray-400 leading-6">الدفع بتحويل بنكي — لا توجد رسوم إضافية.</p>
                </div>
            </div>
        </div>
    </div>
</section>
<script>
    document.querySelectorAll('[data-copy]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var el = document.getElementById(btn.getAttribute('data-copy'));
            if (!el) return;
            navigator.clipboard.writeText(el.textContent.trim()).then(function () {
                btn.innerHTML = '<i class="fa-solid fa-check text-green-600"></i>';
                setTimeout(function () { btn.innerHTML = '<i class="fa-regular fa-copy"></i>'; }, 1500);
            });
        });
    });
</script>
