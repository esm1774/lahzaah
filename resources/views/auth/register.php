<?php
/** @var array<int, string> $errors @var array<string, string> $old */
$errors = $errors ?? [];
$old = array_merge(['email' => '', 'name' => ''], $old ?? []);
?>
<section class="min-h-[80vh] flex items-center justify-center bg-gray-50 px-4 py-14">
    <div class="w-full max-w-md">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-8">
            <div class="text-center mb-8">
                <span class="inline-flex w-14 h-14 rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-white items-center justify-center text-xl mb-4">
                    <i class="fa-solid fa-user-plus"></i>
                </span>
                <h1 class="text-2xl font-extrabold text-gray-900">إنشاء حساب جديد</h1>
                <p class="text-sm text-gray-500 mt-2">حساب مجاني يبدأ بفعالية واحدة و50 صورة.</p>
            </div>

            <?php if ($errors !== []): ?>
                <div class="mb-6 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm p-4 space-y-1">
                    <?php foreach ($errors as $err): ?>
                        <p><i class="fa-solid fa-circle-exclamation ml-1"></i> <?= e($err) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= url('/register') ?>" class="space-y-5">
                <?= \Lahdha\Core\Csrf::field() ?>

                <div>
                    <label for="name" class="block text-sm font-bold text-gray-700 mb-1.5">الاسم</label>
                    <input type="text" id="name" name="name" maxlength="100" autocomplete="name"
                           value="<?= e($old['name'] ?? '') ?>"
                           class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:border-brand-500 focus:ring-2 focus:ring-brand-100 outline-none transition text-sm"
                           placeholder="اسمك الكامل">
                </div>

                <div>
                    <label for="email" class="block text-sm font-bold text-gray-700 mb-1.5">البريد الإلكتروني</label>
                    <input type="email" id="email" name="email" required autocomplete="email" dir="ltr"
                           value="<?= e($old['email'] ?? '') ?>"
                           class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:border-brand-500 focus:ring-2 focus:ring-brand-100 outline-none transition text-sm text-left"
                           placeholder="name@example.com">
                </div>

                <div>
                    <label for="password" class="block text-sm font-bold text-gray-700 mb-1.5">كلمة المرور</label>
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
                    <i class="fa-solid fa-plus ml-1"></i>
                    إنشاء الحساب
                </button>
            </form>

            <p class="text-center text-sm text-gray-500 mt-6">
                لديك حساب بالفعل؟
                <a href="<?= url('/login') ?>" class="text-brand-600 font-bold hover:underline">سجّل الدخول</a>
            </p>
        </div>

        <p class="text-center text-xs text-gray-400 mt-6 leading-6">
            بإنشاء حسابك أنت توافق على
            <a href="#" class="hover:text-brand-600">شروط الاستخدام</a> و
            <a href="#" class="hover:text-brand-600">سياسة الخصوصية</a>.
        </p>
    </div>
</section>
