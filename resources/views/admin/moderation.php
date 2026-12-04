<?php
/** @var string $tab @var array $rows @var int $total @var int $page @var int $pages @var int $range */
?>
<div class="space-y-4">
    <?php if ($error): ?><div class="rounded-xl bg-red-50 border border-red-100 text-red-700 text-xs font-bold p-3"><?= e($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="rounded-xl bg-green-50 border border-green-100 text-green-700 text-xs font-bold p-3"><?= e($success) ?></div><?php endif; ?>

    <div class="flex items-center gap-2">
        <a href="<?= url('/admin/moderation?tab=media') ?>" class="px-4 py-2 rounded-xl text-xs font-bold <?= $tab === 'media' ? 'bg-brand-600 text-white' : 'bg-white text-gray-600 border border-gray-100' ?>">الصور المعلّقة</a>
        <a href="<?= url('/admin/moderation?tab=messages') ?>" class="px-4 py-2 rounded-xl text-xs font-bold <?= $tab === 'messages' ? 'bg-brand-600 text-white' : 'bg-white text-gray-600 border border-gray-100' ?>">الرسائل المعلّقة</a>
        <span class="mr-auto text-[11px] text-gray-400"><?= (int) $total ?> عنصر</span>
    </div>

    <?php if ($tab === 'messages'): ?>
        <form method="post" action="<?= url('/admin/moderation/messages') ?>" class="bg-white rounded-2xl border border-gray-100">
            <?= csrf_field() ?>
            <div class="p-3 border-b border-gray-100 flex gap-2">
                <button name="do" value="approve" class="px-3 py-2 rounded-xl bg-green-600 text-white text-[11px] font-bold">اعتماد المحدد</button>
                <button name="do" value="reject" class="px-3 py-2 rounded-xl bg-amber-50 text-amber-700 text-[11px] font-bold">رفض المحدد</button>
            </div>
            <ul class="divide-y divide-gray-50">
                <?php foreach ($rows as $m): ?>
                    <li class="p-4 flex gap-3 items-start">
                        <input type="checkbox" name="ids[]" value="<?= (int) $m['id'] ?>" class="mt-1 accent-brand-600">
                        <div class="flex-1 min-w-0">
                            <p class="text-[11px] text-gray-400"><?= e((string) $m['event_title']) ?> · <?= e((string) ($m['guest_name'] ?: 'ضيف')) ?> · <?= e((string) $m['created_at']) ?></p>
                            <?php if (!empty($m['message_text'])): ?>
                                <p class="text-sm text-gray-800 mt-1 whitespace-pre-line"><?= e((string) $m['message_text']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($m['media_path'])): ?>
                                <audio controls preload="none" src="<?= url('/admin/messages/' . (int) $m['id'] . '/audio') ?>" class="mt-2 w-full max-w-sm"></audio>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
                <?php if ($rows === []): ?><li class="py-10 text-center text-xs text-gray-400">لا رسائل معلّقة.</li><?php endif; ?>
            </ul>
        </form>
    <?php else: ?>
        <form method="post" action="<?= url('/admin/moderation/media') ?>" class="bg-white rounded-2xl border border-gray-100">
            <?= csrf_field() ?>
            <div class="p-3 border-b border-gray-100 flex flex-wrap gap-2 items-center">
                <button name="do" value="approve" class="px-3 py-2 rounded-xl bg-green-600 text-white text-[11px] font-bold">اعتماد المحدد</button>
                <button name="do" value="reject" class="px-3 py-2 rounded-xl bg-amber-50 text-amber-700 text-[11px] font-bold">رفض المحدد</button>
                <button name="do" value="delete" class="px-3 py-2 rounded-xl bg-red-50 text-red-600 text-[11px] font-bold">حذف المحدد</button>
                <span class="mr-auto text-[10px] text-gray-400">الصور تُعرض بحجم مصغّر — اضغط للفتح بالحجم الكامل.</span>
            </div>
            <div class="grid grid-cols-3 sm:grid-cols-5 lg:grid-cols-6 gap-2 p-3">
                <?php foreach ($rows as $m): ?>
                    <label class="relative block aspect-square rounded-xl overflow-hidden bg-gray-100 cursor-pointer group">
                        <input type="checkbox" name="ids[]" value="<?= (int) $m['id'] ?>" class="absolute top-2 right-2 z-10 accent-brand-600">
                        <a href="<?= url('/admin/media/' . (int) $m['id'] . '/file') ?>" target="_blank" class="block w-full h-full">
                            <img src="<?= url('/admin/media/' . (int) $m['id'] . '/file') ?>" alt="" class="w-full h-full object-cover" loading="lazy">
                        </a>
                        <span class="absolute bottom-0 inset-x-0 bg-black/60 text-white text-[9px] p-1 truncate"><?= e((string) ($m['guest_name'] ?: 'ضيف')) ?> · <?= e((string) $m['event_title']) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <?php if ($rows === []): ?><p class="py-10 text-center text-xs text-gray-400">لا صور معلّقة.</p><?php endif; ?>
        </form>
    <?php endif; ?>

    <?php if ($pages > 1): ?>
        <div class="flex items-center justify-center gap-2 text-[11px]">
            <?php for ($i = 1; $i <= min($pages, 10); $i++): ?>
                <a href="?<?= http_build_query(['tab' => $tab, 'page' => $i]) ?>" class="px-3 py-1.5 rounded-lg <?= $i === $page ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-600' ?>"><?= $i ?></a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>
