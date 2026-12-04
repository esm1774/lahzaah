<?php
/** @var array<int, string> $errors @var array<string, string> $old */
$errors = $errors ?? [];
$old = array_merge(['email' => ''], $old ?? []);
?>
<section class="min-h-[80vh] flex items-center justify-center bg-gray-50 px-4 py-14">
    <div class="w-full max-w-md">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-8">
            <div class="text-center mb-8">
                <span class="inline-flex w-14 h-14 rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-white items-center justify-center text-xl mb-4">
                    <i class="fa-solid fa-right-to-bracket"></i>
                </span>
                <h1 class="text-2xl font-extrabold text-gray-900">تسجيل الدخول</h1>
                <p class="text-sm text-gray-500 mt-2">مرحبًا بعودتك — أدخل بياناتك للمتابعة.</p>
            </div>

            <?php if ($errors !== []): ?>
                <div class="mb-6 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm p-4 space-y-1">
                    <?php foreach ($errors as $err): ?>
                        <p><i class="fa-solid fa-circle-exclamation ml-1"></i> <?= e($err) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= url('/login') ?>" class="space-y-5">
                <?= \Lahdha\Core\Csrf::field() ?>

                <div>
                    <label for="email" class="block text-sm font-bold text-gray-700 mb-1.5">البريد الإلكتروني</label>
                    <input type="email" id="email" name="email" required autocomplete="email" dir="ltr"
                           value="<?= e($old['email'] ?? '') ?>"
                           class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:border-brand-500 focus:ring-2 focus:ring-brand-100 outline-none transition text-sm text-left"
                           placeholder="name@example.com">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="password" class="block text-sm font-bold text-gray-700">كلمة المرور</label>
                        <a href="<?= url('/forgot-password') ?>" class="text-xs font-semibold text-brand-600 hover:underline">
                            نسيتها؟
                        </a>
                    </div>
                    <input type="password" id="password" name="password" required autocomplete="current-password"
                           class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:border-brand-500 focus:ring-2 focus:ring-brand-100 outline-none transition text-sm"
                           placeholder="••••••••">
                </div>

                <button type="submit"
                        class="w-full py-3 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-sm shadow-md shadow-brand-600/25 transition">
                    <i class="fa-solid fa-right-to-bracket ml-1"></i>
                    دخول
                </button>
            </form>

            <p class="text-center text-sm text-gray-500 mt-6">
                ليس لديك حساب؟
                <a href="<?= url('/register') ?>" class="text-brand-600 font-bold hover:underline">أنشئ حسابًا مجانًا</a>
            </p>
        </div>
    </div>
</section>
