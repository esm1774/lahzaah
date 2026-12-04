<?php /** صفحة استعادة كلمة المرور */ ?>
<section class="min-h-[80vh] flex items-center justify-center bg-gray-50 px-4 py-14">
    <div class="w-full max-w-md">
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-8">
            <div class="text-center mb-8">
                <span class="inline-flex w-14 h-14 rounded-2xl bg-brand-50 text-brand-600 items-center justify-center text-xl mb-4">
                    <i class="fa-solid fa-key"></i>
                </span>
                <h1 class="text-2xl font-extrabold text-gray-900">استعادة كلمة المرور</h1>
                <p class="text-sm text-gray-500 mt-2 leading-7">أدخل بريدك وسنرسل لك رابطًا صالحًا لمدة ساعة.</p>
            </div>

            <form method="post" action="<?= url('/forgot-password') ?>" class="space-y-5">
                <?= \Lahdha\Core\Csrf::field() ?>

                <div>
                    <label for="email" class="block text-sm font-bold text-gray-700 mb-1.5">البريد الإلكتروني</label>
                    <input type="email" id="email" name="email" required autocomplete="email" dir="ltr"
                           class="w-full px-4 py-2.5 rounded-xl border border-gray-200 focus:border-brand-500 focus:ring-2 focus:ring-brand-100 outline-none transition text-sm text-left"
                           placeholder="name@example.com">
                </div>

                <button type="submit"
                        class="w-full py-3 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-sm shadow-md shadow-brand-600/25 transition">
                    <i class="fa-solid fa-paper-plane ml-1"></i>
                    إرسال رابط الاستعادة
                </button>
            </form>

            <p class="text-center text-sm text-gray-500 mt-6">
                تذكّرتها؟
                <a href="<?= url('/login') ?>" class="text-brand-600 font-bold hover:underline">سجّل الدخول</a>
            </p>
        </div>
    </div>
</section>
