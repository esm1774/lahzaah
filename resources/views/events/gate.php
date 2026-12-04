<?php
/**
 * بوابة الضيف: الاسم + الرمز السري قبل الرفع.
 *
 * @var array<string, mixed> $event
 * @var string|null $error
 * @var string|null $success
 */
$event = $event ?? [];
$error = $error ?? null;
$success = $success ?? null;
$slug = (string) ($event['slug'] ?? '');
?>
<section class="min-h-screen bg-gradient-to-b from-brand-50 via-gray-50 to-gray-50 flex items-center py-10">
    <div class="container mx-auto px-4 max-w-md">

        <div class="text-center mb-6">
            <div class="w-14 h-14 rounded-2xl bg-brand-50 text-brand-600 flex items-center justify-center text-2xl mx-auto">
                <i class="fa-solid fa-camera-retro"></i>
            </div>
            <h1 class="text-xl font-extrabold text-gray-900 mt-4 break-words"><?= e((string) ($event['title'] ?? '')) ?></h1>
            <p class="text-xs text-gray-500 mt-2">اكتب اسمك ورمزًا سريًا من 4 أرقام لتبدأ.</p>
        </div>

        <?php if ($error): ?>
            <div class="mb-4 rounded-xl bg-red-50 border border-red-100 text-red-700 text-xs font-bold p-3 leading-6">
                <i class="fa-solid fa-circle-exclamation ml-1"></i> <?= e($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="mb-4 rounded-xl bg-green-50 border border-green-100 text-green-700 text-xs font-bold p-3 leading-6">
                <i class="fa-solid fa-circle-check ml-1"></i> <?= e($success) ?>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= url('/e/' . $slug . '/start') ?>"
              class="bg-white rounded-3xl border border-gray-100 shadow-sm p-6 space-y-4">
            <?= csrf_field() ?>

            <div>
                <label for="guest-name" class="block text-xs font-bold text-gray-600 mb-1.5">اسمك</label>
                <input type="text" id="guest-name" name="name" required maxlength="100"
                       autocomplete="name" autofocus
                       class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50 text-sm focus:outline-none focus:border-brand-300 focus:bg-white">
            </div>

            <div>
                <label for="guest-pin" class="block text-xs font-bold text-gray-600 mb-1.5">رقم سري (4 أرقام)</label>
                <input type="password" id="guest-pin" name="pin" required inputmode="numeric"
                       pattern="\d{4}" maxlength="4" dir="ltr" autocomplete="off"
                       class="w-full px-4 py-3 rounded-xl border border-gray-200 bg-gray-50 text-sm tracking-[0.5em] text-center focus:outline-none focus:border-brand-300 focus:bg-white">
                <p class="text-[11px] text-gray-400 mt-2 leading-5">
                    احفظ الاسم والرمز — بهما تعود لصورك من أي جهاز.
                </p>
            </div>

            <button type="submit"
                    class="w-full inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-sm font-bold transition">
                <i class="fa-solid fa-arrow-left ml-1"></i> متابعة
            </button>
        </form>
    </div>
</section>
