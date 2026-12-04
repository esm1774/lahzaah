<?php
/**
 * بطاقة QR قابلة للتحميل كصورة — قوالب: معرض / برنامج / اجتماع.
 *
 * @var array $event @var array $templates @var string $qrUrl @var string $qrDownload @var string $coverUrl @var string $eventDate
 */
$event = $event ?? [];
$templates = $templates ?? [];
$qrUrl = $qrUrl ?? '';
$qrDownload = $qrDownload ?? '';
$coverUrl = $coverUrl ?? '';
$eventDate = $eventDate ?? '';
$eventId = (int) ($event['id'] ?? 0);
$defaultTitle = (string) ($event['title'] ?? '');
$defaultDate = $eventDate;
?>
<style>
    #qr-card { width: 620px; height: 877px; position: relative; overflow: hidden; border-radius: 0; font-family: 'Cairo', sans-serif; }
    #qr-card .card-brand { display:flex; align-items:center; gap:10px; font-weight:800; letter-spacing:.5px; }
    #qr-card .card-title { font-weight: 800; line-height: 1.25; word-break: break-word; }
    #qr-card .qr-box { background:#fff; padding:18px; border-radius:22px; }
    #qr-card .qr-box img { width:100%; height:100%; display:block; }

    #qr-card.tpl-exhibition { background:#0b1220; color:#f8fafc; }
    #qr-card.tpl-exhibition .accent { color:#d4af37; }
    #qr-card.tpl-exhibition .card-cover { border-color:#d4af37; }
    #qr-card.tpl-exhibition .card-line { background:linear-gradient(90deg,transparent,#d4af37,transparent); }
    #qr-card.tpl-exhibition .badge { background:rgba(212,175,55,.12); color:#d4af37; border:1px solid rgba(212,175,55,.35); }

    #qr-card.tpl-program { background:linear-gradient(160deg,#081a33 0%,#123f7a 60%,#0b2a52 100%); color:#fff; }
    #qr-card.tpl-program .accent { color:#38bdf8; }
    #qr-card.tpl-program .card-cover { border-color:#38bdf8; }
    #qr-card.tpl-program .card-line { background:linear-gradient(90deg,transparent,#38bdf8,transparent); }
    #qr-card.tpl-program .badge { background:rgba(56,189,248,.12); color:#7dd3fc; border:1px solid rgba(56,189,248,.35); }

    #qr-card.tpl-meeting { background:#ffffff; color:#064e3b; }
    #qr-card.tpl-meeting .accent { color:#059669; }
    #qr-card.tpl-meeting .card-cover { border-color:#10b981; }
    #qr-card.tpl-meeting .card-line { background:linear-gradient(90deg,transparent,#10b981,transparent); }
    #qr-card.tpl-meeting .badge { background:#ecfdf5; color:#047857; border:1px solid #a7f3d0; }

    #qr-card.tpl-wedding { background:#fdf7f1; color:#3f2d20; }
    #qr-card.tpl-wedding .accent { color:#b08d57; }
    #qr-card.tpl-wedding .card-cover { border-color:#e7cfa4; }
    #qr-card.tpl-wedding .card-line { background:linear-gradient(90deg,transparent,#b08d57,transparent); }
    #qr-card.tpl-wedding .badge { background:#f6ead9; color:#8a6a3b; border:1px solid #e7cfa4; }

    #qr-card.tpl-graduation { background:#0f1b33; color:#f8fafc; }
    #qr-card.tpl-graduation .accent { color:#e8c05a; }
    #qr-card.tpl-graduation .card-cover { border-color:#e8c05a; }
    #qr-card.tpl-graduation .card-line { background:linear-gradient(90deg,transparent,#e8c05a,transparent); }
    #qr-card.tpl-graduation .badge { background:rgba(232,192,90,.12); color:#f1d488; border:1px solid rgba(232,192,90,.35); }

    #qr-card.tpl-newborn { background:#f0fdf4; color:#14532d; }
    #qr-card.tpl-newborn .accent { color:#059669; }
    #qr-card.tpl-newborn .card-cover { border-color:#6ee7b7; }
    #qr-card.tpl-newborn .card-line { background:linear-gradient(90deg,transparent,#10b981,transparent); }
    #qr-card.tpl-newborn .badge { background:#dcfce7; color:#15803d; border:1px solid #bbf7d0; }

    #qr-card.tpl-opening { background:#4a0d1a; color:#fff7ed; }
    #qr-card.tpl-opening .accent { color:#eab308; }
    #qr-card.tpl-opening .card-cover { border-color:#eab308; }
    #qr-card.tpl-opening .card-line { background:linear-gradient(90deg,transparent,#eab308,transparent); }
    #qr-card.tpl-opening .badge { background:rgba(234,179,8,.14); color:#fde68a; border:1px solid rgba(234,179,8,.4); }

    #qr-card .deco { position:absolute; inset:0; width:100%; height:100%; display:none; pointer-events:none; z-index:0; }
    #qr-card .card-inner { position:relative; z-index:1; }
    #qr-card.tpl-wedding .deco-wedding,
    #qr-card.tpl-graduation .deco-graduation,
    #qr-card.tpl-newborn .deco-newborn,
    #qr-card.tpl-opening .deco-opening { display:block; }

    #qr-card .card-cover { width:132px; height:132px; border-radius:50%; object-fit:cover; border:3px solid #fff; }
    #qr-card .card-emblem { width:132px; height:132px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:46px; border:3px solid currentColor; margin-bottom:18px; background:rgba(255,255,255,.35); }
    #qr-card.has-cover .card-emblem { display:none; }
    #qr-card .emblem { display:none; line-height:1; }
    #qr-card.tpl-wedding .emblem-wedding,
    #qr-card.tpl-graduation .emblem-graduation,
    #qr-card.tpl-newborn .emblem-newborn,
    #qr-card.tpl-opening .emblem-opening,
    #qr-card.tpl-exhibition .emblem-exhibition,
    #qr-card.tpl-program .emblem-program,
    #qr-card.tpl-meeting .emblem-meeting { display:inline; }
    #qr-card .meta-row { display:flex; align-items:center; justify-content:center; gap:8px; font-size:17px; font-weight:600; opacity:.85; }
</style>

<section class="bg-gray-50 min-h-screen py-8">
    <div class="container mx-auto px-4 max-w-5xl">

        <div class="flex items-center justify-between gap-3 mb-6">
            <div>
                <h1 class="text-xl md:text-2xl font-extrabold text-gray-900">بطاقة QR للطباعة</h1>
                <p class="text-xs text-gray-500 mt-1"><?= e((string) ($event['title'] ?? '')) ?> — حمّلها كصورة واطبعها بأي مقاس.</p>
            </div>
            <a href="<?= url('/events/' . $eventId) ?>" class="px-4 py-2.5 rounded-xl border border-gray-200 text-gray-600 text-xs font-bold hover:bg-white">رجوع</a>
        </div>

        <div class="grid lg:grid-cols-5 gap-5">

            <!-- المعاينة -->
            <div class="lg:col-span-3">
                <div class="bg-white rounded-2xl border border-gray-100 p-4">
                    <div id="card-viewport" class="overflow-hidden rounded-xl" style="height:460px;">
                        <div id="qr-card" class="tpl-wedding">
                            <!-- رسومات تعبيرية لكل مناسبة -->
                            <svg class="deco deco-wedding" viewBox="0 0 620 877" fill="none" stroke="#b08d57" stroke-width="1.6" aria-hidden="true">
                                <g opacity=".38">
                                    <path d="M36 36c70 12 104 46 116 116"/>
                                    <path d="M36 36c12 70 46 104 116 116"/>
                                    <path d="M36 70c30 6 44 22 50 52"/>
                                    <circle cx="74" cy="74" r="5" fill="#b08d57" stroke="none"/>
                                    <circle cx="98" cy="98" r="3.5" fill="#b08d57" stroke="none"/>
                                    <path d="M584 841c-70-12-104-46-116-116"/>
                                    <path d="M584 841c-12-70-46-104-116-116"/>
                                    <circle cx="546" cy="803" r="5" fill="#b08d57" stroke="none"/>
                                </g>
                            </svg>

                            <svg class="deco deco-graduation" viewBox="0 0 620 877" fill="currentColor" aria-hidden="true">
                                <g opacity=".14" color="#e8c05a">
                                    <path d="M310 96l126 48-126 48-126-48z"/>
                                    <path d="M184 172v44c0 22 56 38 126 38s126-16 126-38v-44" fill="none" stroke="currentColor" stroke-width="3"/>
                                    <circle cx="436" cy="120" r="7"/>
                                    <circle cx="470" cy="96" r="4"/>
                                    <circle cx="160" cy="90" r="4"/>
                                </g>
                            </svg>

                            <svg class="deco deco-newborn" viewBox="0 0 620 877" fill="currentColor" aria-hidden="true">
                                <g opacity=".35" color="#34d399">
                                    <circle cx="80" cy="90" r="12"/><circle cx="108" cy="76" r="18"/><circle cx="140" cy="92" r="12"/>
                                    <circle cx="520" cy="120" r="9"/><circle cx="548" cy="104" r="14"/><circle cx="574" cy="122" r="9"/>
                                    <path d="M120 760l6 16 16 6-16 6-6 16-6-16-16-6 16-6z"/>
                                    <path d="M500 700l5 13 13 5-13 5-5 13-5-13-13-5 13-5z"/>
                                </g>
                            </svg>

                            <svg class="deco deco-opening" viewBox="0 0 620 877" fill="none" stroke="#eab308" aria-hidden="true">
                                <g opacity=".35">
                                    <path d="M0 150c170 55 330 55 620 0" stroke-width="3"/>
                                    <path d="M0 168c170 55 330 55 620 0" stroke-width="1.5"/>
                                    <path d="M300 150c-20-28-8-52 10-52s30 24 10 52c20-28 32-52 10-52s-30 24-10 52z" fill="#eab308" stroke="none" opacity=".55"/>
                                    <circle cx="310" cy="150" r="5" fill="#eab308" stroke="none"/>
                                </g>
                            </svg>

                            <div class="card-inner" style="padding:46px 46px 34px; height:100%; display:flex; flex-direction:column;">
                                <div class="flex items-center justify-between">
                                    <div class="card-brand" style="font-size:20px;">
                                        <span style="width:34px;height:34px;border-radius:10px;background:rgba(255,255,255,.14);display:flex;align-items:center;justify-content:center;font-size:16px;">📷</span>
                                        لحظة
                                    </div>
                                    <span class="badge" style="font-size:12px;padding:6px 12px;border-radius:999px;font-weight:700;">بطاقة مشاركة</span>
                                </div>

                                <div style="flex:1; display:flex; flex-direction:column; align-items:center; justify-content:center; text-align:center; padding-top:10px;">
                                    <div class="card-emblem" aria-hidden="true">
                                        <span class="emblem emblem-wedding">💍</span>
                                        <span class="emblem emblem-graduation">🎓</span>
                                        <span class="emblem emblem-newborn">👶</span>
                                        <span class="emblem emblem-opening">🎀</span>
                                        <span class="emblem emblem-exhibition">🏛️</span>
                                        <span class="emblem emblem-program">🎤</span>
                                        <span class="emblem emblem-meeting">🤝</span>
                                    </div>
                                    <img id="card-cover" src="<?= e($coverUrl) ?>" alt="" class="card-cover" style="<?= $coverUrl === '' ? 'display:none;' : '' ?> margin-bottom:18px;">

                                    <h2 id="card-title" class="card-title" style="font-size:40px; max-width:100%;"><?= e($defaultTitle) ?></h2>
                                    <div class="card-line" style="width:120px;height:2px;margin:14px 0;"></div>
                                    <p id="card-subtitle" class="accent" style="font-size:19px;font-weight:700;">امسح الرمز وشارك صورك معنا</p>

                                    <div style="margin-top:18px; display:flex; flex-direction:column; gap:6px;">
                                        <div id="card-date-row" class="meta-row" style="<?= $defaultDate === '' ? 'display:none;' : '' ?>">
                                            <span style="opacity:.55;font-size:14px;">التاريخ</span><span id="card-date"><?= e($defaultDate) ?></span>
                                        </div>
                                        <div id="card-venue-row" class="meta-row" style="display:none;">
                                            <span style="opacity:.55;font-size:14px;">المكان</span><span id="card-venue"></span>
                                        </div>
                                    </div>
                                </div>

                                <div style="display:flex; flex-direction:column; align-items:center; gap:14px;">
                                    <div class="qr-box" style="width:250px;height:250px;">
                                        <img id="card-qr" src="<?= e($qrUrl) ?>" alt="QR">
                                    </div>
                                    <p style="font-size:13px; opacity:.7; font-weight:600;">صوّر وشارك لحظاتك عبر QR</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <p class="text-[10px] text-gray-400 text-center mt-3">تُصدَّر الصورة بدقة 2480×3508 بكسل (A4 عند 300dpi) — قابلة للطباعة بأي مقاس.</p>
                </div>
            </div>

            <!-- التحكم -->
            <div class="lg:col-span-2 space-y-4">
                <div class="bg-white rounded-2xl border border-gray-100 p-4">
                    <h2 class="text-xs font-extrabold text-gray-800 mb-2">القالب</h2>
                    <div class="grid grid-cols-3 gap-2">
                        <?php foreach ($templates as $key => $tpl): ?>
                            <label class="cursor-pointer">
                                <input type="radio" name="tpl" value="<?= e($key) ?>" class="peer sr-only" <?= $key === 'wedding' ? 'checked' : '' ?>>
                                <span class="block text-center rounded-xl border border-gray-200 px-2 py-2.5 text-[11px] font-bold text-gray-600 peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:text-brand-700">
                                    <?= e($tpl['name']) ?>
                                    <span class="block text-[9px] font-normal text-gray-400 mt-0.5"><?= e($tpl['hint']) ?></span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-gray-100 p-4 space-y-3">
                    <h2 class="text-xs font-extrabold text-gray-800">البيانات (كلها اختيارية)</h2>

                    <label class="block">
                        <span class="text-[10px] text-gray-500 font-bold">اسم الفعالية</span>
                        <input id="in-title" type="text" value="<?= e($defaultTitle) ?>" maxlength="80" class="w-full mt-1 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm">
                    </label>
                    <label class="block">
                        <span class="text-[10px] text-gray-500 font-bold">سطر دعوة</span>
                        <input id="in-subtitle" type="text" value="امسح الرمز وشارك صورك معنا" maxlength="60" class="w-full mt-1 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm">
                    </label>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="block">
                            <span class="text-[10px] text-gray-500 font-bold">التاريخ</span>
                            <input id="in-date" type="text" value="<?= e($defaultDate) ?>" placeholder="2026-01-01" class="w-full mt-1 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm">
                        </label>
                        <label class="block">
                            <span class="text-[10px] text-gray-500 font-bold">المكان</span>
                            <input id="in-venue" type="text" placeholder="قاعة…" class="w-full mt-1 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm">
                        </label>
                    </div>
                    <?php if ($coverUrl !== ''): ?>
                        <label class="flex items-center gap-2 text-[11px] font-bold text-gray-600">
                            <input id="in-cover" type="checkbox" checked class="accent-brand-600"> إظهار صورة الفعالية
                        </label>
                    <?php endif; ?>
                </div>

                <div class="bg-white rounded-2xl border border-gray-100 p-4 space-y-2">
                    <button id="export-card" type="button" class="w-full py-3 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-sm font-bold transition">
                        <i class="fa-solid fa-download ml-1"></i> تحميل البطاقة PNG
                    </button>
                    <a href="<?= e($qrDownload) ?>" class="block text-center w-full py-2.5 rounded-xl border border-gray-200 text-gray-700 text-xs font-bold hover:bg-gray-50">
                        <i class="fa-solid fa-qrcode ml-1"></i> تحميل رمز QR فقط (1200px)
                    </a>
                    <p id="export-status" class="text-center text-[10px] text-gray-400 h-4"></p>
                </div>
            </div>
        </div>
    </div>
</section>

<script id="qr-card-config" type="application/json"
        data-slug="<?= e((string) ($event['slug'] ?? '')) ?>"
        data-has-cover="<?= $coverUrl !== '' ? '1' : '0' ?>"></script>
<script src="<?= asset('js/vendor/html2canvas.min.js') ?>"></script>
<script src="<?= asset('js/qr-card.js') ?>"></script>
