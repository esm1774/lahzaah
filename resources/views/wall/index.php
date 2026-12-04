<?php
/**
 * الجدار الحي — عرض ملء الشاشة مع تحديث لحظي.
 * @var array<string, mixed> $event
 * @var array<int, array<string, mixed>> $media
 * @var array<int, array<string, mixed>> $messages
 * @var bool $guestbookEnabled
 * @var bool $hideGuestNames
 * @var string $streamUrl
 * @var string $feedUrl
 * @var string $galleryUrl
 * @var int $lastMediaId
 * @var int $lastMessageId
 * @var array<int, array<string, mixed>> $initialMedia
 */
$event = $event ?? [];
$media = $media ?? [];
$messages = $messages ?? [];
$guestbookEnabled = $guestbookEnabled ?? false;
$hideGuestNames = $hideGuestNames ?? false;
$eventTitle = (string) ($event['title'] ?? 'الجدار الحي');
?>

<div class="h-screen w-screen flex flex-col lg:flex-row">

    <!-- ─────────── منطقة العرض ─────────── -->
    <div class="relative flex-1 min-h-0 flex items-center justify-center bg-black">

        <div id="wall-stage" class="w-full h-full flex items-center justify-center p-2 sm:p-6">
            <?php if ($media === []): ?>
                <div class="text-center px-6">
                    <div class="w-20 h-20 rounded-3xl bg-white/5 text-white/25 flex items-center justify-center text-4xl mx-auto">
                        <i class="fa-regular fa-images"></i>
                    </div>
                    <p class="text-white/50 mt-6 text-sm font-bold">بانتظار أول صورة…</p>
                    <p class="text-white/25 mt-2 text-xs">ستظهر هنا فور اعتماد المضيف للصور</p>
                </div>
            <?php else: ?>
                <div id="wall-frame" class="relative w-full h-full">
                    <img id="wall-layer-a" class="wall-layer is-visible"
                         src="<?= e(url('/media/' . (int) $media[0]['id'])) ?>" alt="">
                    <img id="wall-layer-b" class="wall-layer" alt="" aria-hidden="true">
                </div>
            <?php endif; ?>
        </div>
        <!-- الشريط العلوي -->
        <div class="absolute top-0 right-0 left-0 z-20 flex items-center justify-between gap-3 px-4 sm:px-6 py-4 bg-gradient-to-b from-black/70 to-transparent pointer-events-none">
            <div class="pointer-events-auto flex items-center gap-3 min-w-0">
                <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 text-white flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-camera-retro"></i>
                </span>
                <div class="min-w-0">
                    <h1 class="text-sm sm:text-base font-extrabold text-white truncate"><?= e($eventTitle) ?></h1>
                    <p class="text-[11px] text-white/50 flex items-center gap-2">
                        <span id="wall-count"><?= count($media) ?></span> صورة
                        <span id="wall-status" class="inline-flex items-center gap-1.5">
                            <i class="fa-solid fa-circle text-[6px] text-green-400"></i> مباشر
                        </span>
                    </p>
                </div>
            </div>

            <div class="pointer-events-auto flex items-center gap-2">
                <?php if (!$hideGuestNames): ?>
                    <button type="button" id="wall-toggle-names"
                            class="w-10 h-10 rounded-xl bg-white/10 hover:bg-white/20 text-white/80 flex items-center justify-center transition"
                            title="إظهار/إخفاء أسماء الضيوف">
                        <i class="fa-regular fa-user"></i>
                    </button>
                <?php endif; ?>

                <button type="button" id="wall-toggle-play"
                        class="w-10 h-10 rounded-xl bg-white/10 hover:bg-white/20 text-white/80 flex items-center justify-center transition"
                        title="إيقاف/تشغيل العرض التلقائي">
                    <i class="fa-solid fa-pause"></i>
                </button>

                <a href="<?= e($galleryUrl) ?>"
                   class="w-10 h-10 rounded-xl bg-white/10 hover:bg-white/20 text-white/80 flex items-center justify-center transition"
                   title="المعرض">
                    <i class="fa-solid fa-grip"></i>
                </a>

                <button type="button" id="wall-fullscreen"
                        class="w-10 h-10 rounded-xl bg-white/10 hover:bg-white/20 text-white/80 flex items-center justify-center transition"
                        title="ملء الشاشة">
                    <i class="fa-solid fa-expand"></i>
                </button>
            </div>
        </div>

        <!-- اسم الضيف -->
        <div id="wall-caption"
             class="absolute bottom-6 right-1/2 translate-x-1/2 z-20 px-5 py-2.5 rounded-full bg-black/55 backdrop-blur text-center flex items-center gap-2 <?= $hideGuestNames ? 'hidden' : '' ?>">
            <span id="wall-caption-name" class="text-sm font-bold text-white"></span>
            <span id="wall-caption-dims" dir="ltr" class="tabular text-[11px] text-white/50"></span>
        </div>

        <!-- سهم التنقّل -->
        <button type="button" id="wall-prev"
                class="absolute top-1/2 -translate-y-1/2 right-3 z-20 w-11 h-11 rounded-full bg-white/10 hover:bg-white/20 text-white/70 flex items-center justify-center transition">
            <i class="fa-solid fa-chevron-right"></i>
        </button>
        <button type="button" id="wall-next"
                class="absolute top-1/2 -translate-y-1/2 left-3 z-20 w-11 h-11 rounded-full bg-white/10 hover:bg-white/20 text-white/70 flex items-center justify-center transition">
            <i class="fa-solid fa-chevron-left"></i>
        </button>

        <!-- شريط الحالة -->
        <div class="absolute bottom-3 left-1/2 -translate-x-1/2 z-20 flex items-center gap-1.5" id="wall-dots"></div>
    </div>

    <!-- ─────────── سجل الضيوف ─────────── -->
    <?php if ($guestbookEnabled): ?>
        <aside class="lg:w-80 xl:w-96 shrink-0 bg-gray-950 border-t lg:border-t-0 lg:border-r border-white/5 flex flex-col max-h-[40vh] lg:max-h-none">
            <div class="px-5 py-4 border-b border-white/5 flex items-center justify-between shrink-0">
                <h2 class="font-extrabold text-sm text-white flex items-center gap-2">
                    <i class="fa-regular fa-message text-brand-400"></i>
                    سجل الضيوف
                </h2>
                <span class="text-[11px] font-bold text-white/40"><?= count($messages) ?> رسالة</span>
            </div>

            <div id="wall-messages" class="flex-1 overflow-y-auto p-4 space-y-3">
                <?php if ($messages === []): ?>
                    <p id="wall-messages-empty" class="text-center text-[11px] text-white/25 py-8 leading-6">
                        لا توجد رسائل بعد —<br>ستظهر هنا فور اعتماد المضيف لها.
                    </p>
                <?php else: ?>
                    <?php foreach ($messages as $msg): ?>
                        <div class="rounded-xl bg-white/5 border border-white/5 px-3.5 py-3">
                            <div class="flex items-center gap-2 mb-1.5">
                                <span class="w-5 h-5 rounded-full bg-brand-500/30 text-brand-200 flex items-center justify-center text-[9px] shrink-0">★</span>
                                <span class="text-[11px] font-bold text-white/80 truncate">
                                    <?= $hideGuestNames ? 'ضيف' : e((string) ($msg['guest_name'] ?? 'ضيف')) ?>
                                </span>
                            </div>
                            <p class="text-xs text-white/60 leading-6 break-words whitespace-pre-line">
                                <?= e((string) ($msg['message_text'] ?? '')) ?>
                            </p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </aside>
    <?php endif; ?>
</div>

<script id="lahdha-wall-config"
        type="application/json"
        data-stream-url="<?= e($streamUrl) ?>"
        data-feed-url="<?= e($feedUrl) ?>"
        data-gallery-url="<?= e($galleryUrl) ?>"
        data-hide-names="<?= $hideGuestNames ? '1' : '0' ?>"
        data-guestbook="<?= $guestbookEnabled ? '1' : '0' ?>"
        data-last-media-id="<?= (int) ($lastMediaId ?? 0) ?>"
        data-last-message-id="<?= (int) ($lastMessageId ?? 0) ?>"></script>

<script id="lahdha-wall-initial" type="application/json"><?= json_encode(
    $initialMedia ?? [],
    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
) ?></script>
