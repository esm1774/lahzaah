<?php
/**
 * بوابة الجدار الحي — تُعرض عند وجود رمز مرور غير مُتحقَّق منه.
 * @var array<string, mixed> $event
 * @var string $verifyUrl
 */
$event = $event ?? [];
$verifyUrl = $verifyUrl ?? '';
$eventTitle = (string) ($event['title'] ?? 'الجدار الحي');
?>

<section class="min-h-screen bg-gradient-to-b from-gray-950 via-gray-900 to-gray-950 flex items-center justify-center px-4 py-10">
    <div class="w-full max-w-md">

        <div class="text-center mb-8">
            <span class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-white text-2xl shadow-lg">
                <i class="fa-solid fa-tv"></i>
            </span>
            <h1 class="text-2xl font-extrabold text-white mt-5 break-words"><?= e($eventTitle) ?></h1>
            <p class="text-xs text-white/50 mt-2">الجدار الحي — أدخل رمز الدخول للمتابعة</p>
        </div>

        <div class="bg-white rounded-3xl shadow-2xl p-7 sm:p-8">
            <form id="wall-passcode-form" autocomplete="off" class="space-y-4">
                <?= csrf_field() ?>

                <div>
                    <label for="wall-passcode" class="block text-xs font-bold text-gray-600 mb-2">رمز الدخول</label>
                    <div class="relative">
                        <input type="password" id="wall-passcode" name="passcode" required
                               inputmode="numeric" autocomplete="off"
                               class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 pl-11 text-sm text-gray-900 focus:bg-white focus:border-brand-400 focus:outline-none focus:ring-2 focus:ring-brand-100 transition"
                               placeholder="••••••">
                        <i class="fa-solid fa-key absolute top-1/2 -translate-y-1/2 right-4 text-gray-300"></i>
                    </div>
                </div>

                <p id="wall-passcode-error" class="hidden text-xs font-bold text-red-600 bg-red-50 border border-red-100 rounded-xl px-4 py-3"></p>

                <button type="submit" id="wall-passcode-submit"
                        class="w-full px-5 py-3.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-sm font-extrabold shadow-sm transition disabled:opacity-60">
                    <i class="fa-solid fa-arrow-left ml-1"></i> فتح الجدار الحي
                </button>
            </form>

            <p class="text-center text-[11px] text-gray-400 mt-5 leading-6">
                <i class="fa-solid fa-shield-halved ml-1"></i>
                هذه الصفحة مخصّصة لعرض الصور على شاشة الحفل.
            </p>
        </div>
    </div>
</section>

<script id="lahdha-wall-lock-config"
        type="application/json"
        data-verify-url="<?= e($verifyUrl) ?>"></script>
