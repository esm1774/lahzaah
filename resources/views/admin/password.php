<?php $error = $error ?? null; $success = $success ?? null; ?>
<div class="max-w-lg">
    <div class="bg-white rounded-2xl border border-gray-100 p-6">
        <h2 class="font-extrabold text-gray-900">تغيير كلمة مرور الإدارة</h2>
        <p class="text-xs text-gray-500 mt-1">استخدم كلمة مرور قوية وفريدة.</p>

        <?php if ($error): ?><div class="mt-4 rounded-xl bg-red-50 border border-red-100 text-red-700 text-xs font-bold p-3"><?= e($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="mt-4 rounded-xl bg-green-50 border border-green-100 text-green-700 text-xs font-bold p-3"><?= e($success) ?></div><?php endif; ?>

        <form method="post" action="<?= url('/admin/password') ?>" class="mt-5 space-y-4">
            <?= csrf_field() ?>
            <div>
                <label class="block text-xs font-bold text-gray-500 mb-1.5">كلمة المرور الحالية</label>
                <input type="password" name="current_password" required class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm focus:bg-white focus:border-brand-400 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-500 mb-1.5">كلمة المرور الجديدة</label>
                <input type="password" name="new_password" required minlength="8" class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm focus:bg-white focus:border-brand-400 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-500 mb-1.5">تأكيد كلمة المرور</label>
                <input type="password" name="new_password_confirmation" required minlength="8" class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm focus:bg-white focus:border-brand-400 focus:outline-none">
            </div>
            <button type="submit" class="px-5 py-3 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-sm font-bold transition">حفظ</button>
        </form>
    </div>
</div>
