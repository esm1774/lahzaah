<?php
/**
 * تأكيد الحذف النهائي للفعالية.
 * @var array<string, mixed> $event
 * @var array<string, int|float> $stats
 */
$event = $event ?? [];
$stats = $stats ?? [];
?>

<section class="bg-gray-50 min-h-[80vh] flex items-center justify-center py-14 px-4">
    <div class="w-full max-w-lg bg-white rounded-2xl border border-red-100 shadow-sm p-8">
        <div class="text-center mb-6">
            <span class="inline-flex w-14 h-14 rounded-2xl bg-red-50 text-red-600 items-center justify-center text-xl mb-4">
                <i class="fa-solid fa-trash"></i>
            </span>
            <h1 class="text-xl font-extrabold text-gray-900">حذف «<?= e((string) $event['title']) ?>» نهائيًا؟</h1>
            <p class="text-sm text-gray-500 mt-3 leading-7">
                سيؤدي هذا إلى حذف الفعالية وكل صورها وألبوماتها ورسائل ضيوفها نهائيًا من قاعدة البيانات ومن التخزين.
                لا يمكن التراجع عن هذه الخطوة.
            </p>
        </div>

        <div class="rounded-xl bg-gray-50 p-4 text-xs text-gray-600 space-y-2 mb-6">
            <div class="flex items-center justify-between">
                <span>عدد الصور</span>
                <span class="font-bold text-gray-900 tabular"><?= (int) ($stats['total'] ?? 0) ?></span>
            </div>
            <div class="flex items-center justify-between">
                <span>المساحة المستخدمة</span>
                <span class="font-bold text-gray-900 tabular"><?= round(((int) ($stats['size_bytes'] ?? 0)) / 1048576, 1) ?> م.ب</span>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row gap-3">
            <a href="<?= url('/events/' . (int) $event['id']) ?>"
               class="flex-1 text-center px-6 py-3 rounded-xl border border-gray-200 text-gray-600 font-bold text-sm hover:bg-gray-50 transition">
                تراجع
            </a>
            <form method="post" action="<?= url('/events/' . (int) $event['id'] . '/purge') ?>" class="flex-1"
                  onsubmit="return confirm('تأكيد الحذف النهائي؟ لا يمكن التراجع.');">
                <?= csrf_field() ?>
                <button type="submit" class="w-full px-6 py-3 rounded-xl bg-red-600 hover:bg-red-700 text-white font-bold text-sm shadow-md shadow-red-600/25 transition">
                    حذف نهائي
                </button>
            </form>
        </div>
    </div>
</section>
