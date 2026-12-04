<?php /** @var array $values */ ?>
<div class="max-w-2xl space-y-4">
    <?php if ($error): ?><div class="rounded-xl bg-red-50 border border-red-100 text-red-700 text-xs font-bold p-3"><?= e($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="rounded-xl bg-green-50 border border-green-100 text-green-700 text-xs font-bold p-3"><?= e($success) ?></div><?php endif; ?>

    <form method="post" action="<?= url('/admin/settings') ?>" class="bg-white rounded-2xl border border-gray-100 p-5 space-y-4">
        <?= csrf_field() ?>
        <div class="grid sm:grid-cols-2 gap-3">
            <label class="block"><span class="text-[10px] text-gray-500 font-bold">اسم الموقع</span>
                <input name="site_name" value="<?= e($values['site_name']) ?>" class="w-full mt-1 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm"></label>
            <label class="block"><span class="text-[10px] text-gray-500 font-bold">بريد الدعم</span>
                <input name="support_email" type="email" value="<?= e($values['support_email']) ?>" class="w-full mt-1 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm" dir="ltr"></label>
            <label class="block"><span class="text-[10px] text-gray-500 font-bold">مدة الفعالية الافتراضية (أيام)</span>
                <input name="default_event_days" type="number" min="1" value="<?= e($values['default_event_days']) ?>" class="w-full mt-1 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm"></label>
            <label class="block"><span class="text-[10px] text-gray-500 font-bold">مدة التصريح — أيام الرفع</span>
                <input name="pass_days" type="number" min="1" value="<?= e($values['pass_days']) ?>" class="w-full mt-1 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm"></label>
            <label class="block"><span class="text-[10px] text-gray-500 font-bold">فترة التحميل بعد الفعالية (أيام)</span>
                <input name="grace_days" type="number" min="0" value="<?= e($values['grace_days']) ?>" class="w-full mt-1 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm"></label>
        </div>

        <div class="border-t border-gray-100 pt-4">
            <h3 class="text-xs font-extrabold text-gray-800 mb-3">بيانات التحويل البنكي</h3>
            <div class="grid sm:grid-cols-2 gap-3">
                <label class="block"><span class="text-[10px] text-gray-500 font-bold">اسم البنك</span>
                    <input name="bank_name" value="<?= e($values['bank_name']) ?>" class="w-full mt-1 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm"></label>
                <label class="block"><span class="text-[10px] text-gray-500 font-bold">اسم المستفيد</span>
                    <input name="bank_beneficiary" value="<?= e($values['bank_beneficiary']) ?>" class="w-full mt-1 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm"></label>
                <label class="block"><span class="text-[10px] text-gray-500 font-bold">IBAN (تحويل بنكي)</span>
                    <input name="bank_iban" value="<?= e($values['bank_iban']) ?>" dir="ltr" class="w-full mt-1 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm font-mono"></label>
                <label class="block"><span class="text-[10px] text-gray-500 font-bold">رقم STC Bank (تحويل على الجوال)</span>
                    <input name="stc_phone" value="<?= e($values['stc_phone']) ?>" dir="ltr" class="w-full mt-1 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm font-mono"></label>
                <label class="block"><span class="text-[10px] text-gray-500 font-bold">رقم واتساب التواصل</span>
                    <input name="whatsapp" value="<?= e($values['whatsapp']) ?>" dir="ltr" class="w-full mt-1 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm font-mono"></label>
                <label class="block"><span class="text-[10px] text-gray-500 font-bold">هاتف الدعم (اختياري)</span>
                    <input name="support_phone" value="<?= e($values['support_phone']) ?>" dir="ltr" class="w-full mt-1 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm"></label>
                <label class="block"><span class="text-[10px] text-gray-500 font-bold">بريد إشعارات الإدارة (طلبات الدفع)</span>
                    <input name="notify_email" type="email" value="<?= e($values['notify_email']) ?>" dir="ltr" class="w-full mt-1 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm"></label>
                <label class="block"><span class="text-[10px] text-gray-500 font-bold">رقم واتساب الإدارة</span>
                    <input name="whatsapp_admin" value="<?= e($values['whatsapp_admin']) ?>" dir="ltr" placeholder="05xxxxxxxx" class="w-full mt-1 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm font-mono"></label>
            </div>
        </div>

        <div class="rounded-xl border <?= $values['maintenance'] ? 'border-red-200 bg-red-50' : 'border-gray-200 bg-gray-50' ?> p-4">
            <label class="flex items-start gap-3 cursor-pointer">
                <input type="checkbox" name="maintenance" <?= $values['maintenance'] ? 'checked' : '' ?> class="mt-1 accent-red-600">
                <span>
                    <span class="block text-sm font-bold text-gray-800">وضع الصيانة</span>
                    <span class="block text-[11px] text-gray-500 mt-1">عند التفعيل يرى الزوار صفحة «الموقع مشغول» (503) بينما تعمل اللوحة و/health.</span>
                </span>
            </label>
        </div>

        <button class="px-5 py-2.5 rounded-xl bg-brand-600 text-white text-sm font-bold">حفظ الإعدادات</button>
    </form>

    <div class="bg-white rounded-2xl border border-gray-100 p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-extrabold text-gray-900">إشعارات واتساب</h3>
                <p class="text-[11px] text-gray-500 mt-1 leading-6">
                    المزوّد: <span class="font-bold"><?= e($whatsapp['provider']) ?></span>
                    <?php if ($whatsapp['provider'] === 'none'): ?>
                        — غير مفعّل (تُسجَّل الإشعارات فقط).
                    <?php elseif ($whatsapp['ready']): ?>
                        — <span class="text-green-600 font-bold">جاهز</span>
                    <?php else: ?>
                        — <span class="text-amber-700 font-bold">ناقص الإعدادات</span>
                    <?php endif; ?>
                </p>
                <p class="text-[10px] text-gray-400 mt-1">
                    التفعيل عبر متغيرات البيئة: <code>WHATSAPP_PROVIDER=callmebot</code> + <code>CALLMEBOT_APIKEY</code>
                    (أو Meta: <code>META_WA_TOKEN</code> + <code>META_PHONE_ID</code>).
                </p>
            </div>
            <form method="post" action="<?= url('/admin/whatsapp-test') ?>"><?= csrf_field() ?>
                <button class="px-4 py-2.5 rounded-xl bg-green-600 text-white text-xs font-bold" <?= $whatsapp['provider'] === 'none' ? 'disabled' : '' ?>>
                    <i class="fa-brands fa-whatsapp ml-1"></i> رسالة اختبار
                </button>
            </form>
        </div>

        <?php if ($whatsapp['recent'] !== []): ?>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-right text-[10px]">
                    <thead class="text-gray-400"><tr><th class="py-1 font-bold">النوع</th><th class="py-1 font-bold">الرقم</th><th class="py-1 font-bold">الحالة</th><th class="py-1 font-bold">الوقت</th></tr></thead>
                    <tbody class="divide-y divide-gray-50">
                        <?php foreach ($whatsapp['recent'] as $n): ?>
                            <tr>
                                <td class="py-1.5"><?= e((string) $n['type']) ?></td>
                                <td class="py-1.5 font-mono" dir="ltr"><?= e((string) $n['to_phone']) ?></td>
                                <td class="py-1.5 font-bold <?= $n['status'] === 'sent' ? 'text-green-600' : ($n['status'] === 'failed' ? 'text-red-600' : 'text-gray-500') ?>"><?= e((string) $n['status']) ?></td>
                                <td class="py-1.5 text-gray-400"><?= e((string) $n['created_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <form method="post" action="<?= url('/admin/mail-test') ?>" class="bg-white rounded-2xl border border-gray-100 p-5 flex flex-wrap items-center justify-between gap-3">
        <?= csrf_field() ?>
        <div>
            <h3 class="text-sm font-extrabold text-gray-900">اختبار البريد</h3>
            <p class="text-[11px] text-gray-500 mt-1">يرسل رسالة حقيقية إلى: <span dir="ltr" class="font-bold"><?= e($values['notify_email'] ?: $values['support_email']) ?></span></p>
            <p class="text-[10px] text-gray-400 mt-1">SMTP: <?= e((string) config('app.mail.host')) ?>:<?= (int) config('app.mail.port') ?> — من: <?= e((string) config('app.mail.from.address')) ?></p>
        </div>
        <button type="submit" class="px-4 py-2.5 rounded-xl bg-gray-900 text-white text-xs font-bold">
            <i class="fa-solid fa-paper-plane ml-1"></i> إرسال رسالة اختبار
        </button>
    </form>
</div>
