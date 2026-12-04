<?php
/** @var string $token @var array<int, string> $errors */
$errors = $errors ?? [];
?>
<section class="min-h-[80vh] flex items-center justify-center bg-gray-50 px-4 py-14">
    <div class="w-full max-w-md">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-8">
            <div class="text-center mb-8">
                <span class="inline-flex w-14 h-14 rounded-2xl bg-brand-50 text-brand-600 items-center justify-center text-xl mb-4">
                    <i class="fa-solid fa-lock"></i>
                </span>
                <h1 class="text-2xl font-extrabold text-gray-900">كلمة مرور جديدة</h1>
                <p class="text-sm text-gray-500 mt-2">اختر كلمة مرور قوية لا تقل عن 8 أحرف.</p>
            </div>

            <?php if ($errors !== []): ?>
                <div class="mb-6 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm p-4 space-y-1">
                    <?php foreach ($errors as $err): ?>
                        <p><i class="fa-solid fa-circle-exclamation ml-1"></i> <?= e($err) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= url('/reset-password') ?>" class="space-y-5">
                <?= \Lahdha\Core\Csrf::field() ?>
                <input type="hidden" name="token" value="<?= e($token) ?>">

                <div>
                    <label for="password" class="block text-sm font-bold text-gray-700 mb-1.5">كلمة المرور الجديدة</label>
                    <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password"
                           class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:border-brand-500 focus:ring-2 focus:ring-brand-100 outline-none transition text-sm"
                           placeholder="8 أحرف على الأقل">
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-bold text-gray-700 mb-1.5">تأكيد كلمة المرور</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password"
                           class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:border-brand-500 focus:ring-2 focus:ring-brand-100 outline-none transition text-sm"
                           placeholder="أعد إدخال كلمة المرور">
                </div>

                <button type="submit"
                        class="w-full py-3 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-sm shadow-md shadow-brand-600/25 transition">
                    <i class="fa-solid fa-check ml-1"></i>
                    حفظ كلمة المرور الجديدة
                </button>
            </form>
        </div>
    </div>
</section>
