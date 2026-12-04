<?php
/** @var array $user @var array $events @var array $payments @var array $activity */
$suspended = !empty($user['suspended_at']);
?>
<div class="space-y-4">
    <?php if ($error): ?><div class="rounded-xl bg-red-50 border border-red-100 text-red-700 text-xs font-bold p-3"><?= e($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="rounded-xl bg-green-50 border border-green-100 text-green-700 text-xs font-bold p-3"><?= e($success) ?></div><?php endif; ?>

    <div class="grid lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 bg-white rounded-2xl border border-gray-100 p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-extrabold text-gray-900"><?= e((string) ($user['name'] ?: 'بدون اسم')) ?></h2>
                    <p class="text-xs text-gray-400" dir="ltr"><?= e((string) $user['email']) ?></p>
                    <p class="text-[11px] text-gray-400 mt-2">
                        مسجّل: <?= e((string) $user['created_at']) ?>
                        <?php if (!empty($user['last_login_at'])): ?> · آخر دخول: <?= e((string) $user['last_login_at']) ?><?php endif; ?>
                        <?php if (!empty($user['last_login_ip'])): ?> · IP: <?= e((string) $user['last_login_ip']) ?><?php endif; ?>
                    </p>
                </div>
                <span class="shrink-0 px-3 py-1.5 rounded-xl text-[10px] font-bold <?= $suspended ? 'bg-red-50 text-red-600' : ((string) $user['role'] === 'admin' ? 'bg-purple-50 text-purple-600' : 'bg-green-50 text-green-600') ?>">
                    <?= $suspended ? 'معلّق' : ((string) $user['role'] === 'admin' ? 'مدير' : 'نشط') ?>
                </span>
            </div>

            <div class="flex flex-wrap gap-2 mt-5">
                <form method="post" action="<?= url('/admin/users/' . (int) $user['id'] . '/action') ?>"><?= csrf_field() ?>
                    <input type="hidden" name="do" value="<?= $suspended ? 'unsuspend' : 'suspend' ?>">
                    <button class="px-3 py-2 rounded-xl text-[11px] font-bold <?= $suspended ? 'bg-green-600 text-white' : 'bg-amber-50 text-amber-700' ?>"><?= $suspended ? 'إلغاء التعليق' : 'تعليق الحساب' ?></button>
                </form>

                <form method="post" action="<?= url('/admin/users/' . (int) $user['id'] . '/action') ?>"><?= csrf_field() ?>
                    <input type="hidden" name="do" value="<?= empty($user['email_verified_at']) ? 'verify' : 'unverify' ?>">
                    <button class="px-3 py-2 rounded-xl bg-gray-100 text-gray-700 text-[11px] font-bold"><?= empty($user['email_verified_at']) ? 'توثيق البريد' : 'إلغاء التوثيق' ?></button>
                </form>

                <form method="post" action="<?= url('/admin/users/' . (int) $user['id'] . '/action') ?>"><?= csrf_field() ?>
                    <input type="hidden" name="do" value="reset_link">
                    <button class="px-3 py-2 rounded-xl bg-gray-100 text-gray-700 text-[11px] font-bold">إرسال رابط إعادة التعيين</button>
                </form>

                <form method="post" action="<?= url('/admin/users/' . (int) $user['id'] . '/action') ?>"><?= csrf_field() ?>
                    <input type="hidden" name="do" value="<?= (string) $user['role'] === 'admin' ? 'make_user' : 'make_admin' ?>">
                    <button class="px-3 py-2 rounded-xl bg-purple-50 text-purple-700 text-[11px] font-bold"><?= (string) $user['role'] === 'admin' ? 'إزالة صلاحية الإدارة' : 'منح صلاحية الإدارة' ?></button>
                </form>

                <?php if ((string) $user['role'] !== 'admin'): ?>
                    <form method="post" action="<?= url('/admin/users/' . (int) $user['id'] . '/impersonate') ?>"><?= csrf_field() ?>
                        <button class="px-3 py-2 rounded-xl bg-brand-600 text-white text-[11px] font-bold">انتحال الهوية</button>
                    </form>
                <?php endif; ?>

                <?php if ((int) $user['id'] !== (int) \Lahdha\Core\Session::get('admin_id')): ?>
                    <form method="post" action="<?= url('/admin/users/' . (int) $user['id'] . '/action') ?>" onsubmit="return confirm('حذف المستخدم نهائيًا؟')"><?= csrf_field() ?>
                        <input type="hidden" name="do" value="delete">
                        <button class="px-3 py-2 rounded-xl bg-red-50 text-red-600 text-[11px] font-bold">حذف</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 p-5">
            <h3 class="font-extrabold text-gray-900 text-sm mb-3">ملخص</h3>
            <dl class="space-y-2 text-[11px]">
                <div class="flex justify-between"><dt class="text-gray-500">الباقة</dt><dd class="font-bold"><?= e((string) ($user['plan_id'] ?? '—')) ?></dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">الفعاليات</dt><dd class="font-bold"><?= count($events) ?></dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">المدفوعات</dt><dd class="font-bold"><?= count($payments) ?></dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">التوثيق</dt><dd class="font-bold"><?= empty($user['email_verified_at']) ? 'غير موثّق' : 'موثّق' ?></dd></div>
            </dl>
        </div>
    </div>

    <div class="grid lg:grid-cols-2 gap-4">
        <div class="bg-white rounded-2xl border border-gray-100 p-5">
            <h3 class="font-extrabold text-gray-900 text-sm mb-3">الفعاليات</h3>
            <ul class="divide-y divide-gray-50">
                <?php foreach ($events as $e): ?>
                    <li class="py-2 flex items-center justify-between gap-2 text-[11px]">
                        <a href="<?= url('/admin/events/' . (int) $e['id']) ?>" class="font-bold text-gray-700 hover:text-brand-600 truncate"><?= e((string) $e['title']) ?></a>
                        <span class="text-gray-400 shrink-0"><?= (int) $e['media_count'] ?> صورة · <?= e((string) $e['status']) ?></span>
                    </li>
                <?php endforeach; ?>
                <?php if ($events === []): ?><li class="py-3 text-center text-xs text-gray-400">لا فعاليات.</li><?php endif; ?>
            </ul>
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 p-5">
            <h3 class="font-extrabold text-gray-900 text-sm mb-3">المدفوعات</h3>
            <ul class="divide-y divide-gray-50">
                <?php foreach ($payments as $p): ?>
                    <li class="py-2 flex items-center justify-between gap-2 text-[11px]">
                        <span class="font-bold text-gray-700"><?= e((string) ($p['plan_name'] ?? '—')) ?></span>
                        <span class="text-gray-500"><?= e((string) $p['amount']) ?> ر.س · <?= e((string) $p['status']) ?></span>
                    </li>
                <?php endforeach; ?>
                <?php if ($payments === []): ?><li class="py-3 text-center text-xs text-gray-400">لا مدفوعات.</li><?php endif; ?>
            </ul>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-gray-100 p-5">
        <h3 class="font-extrabold text-gray-900 text-sm mb-3">آخر النشاطات</h3>
        <ul class="divide-y divide-gray-50">
            <?php foreach ($activity as $a): ?>
                <li class="py-2 flex justify-between text-[11px]">
                    <span class="font-mono text-gray-600"><?= e((string) $a['action']) ?></span>
                    <span class="text-gray-400"><?= e((string) $a['created_at']) ?></span>
                </li>
            <?php endforeach; ?>
            <?php if ($activity === []): ?><li class="py-3 text-center text-xs text-gray-400">لا نشاط.</li><?php endif; ?>
        </ul>
    </div>
</div>
