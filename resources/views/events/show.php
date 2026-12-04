<?php
/**
 * صفحة إدارة الفعالية: QR، الرابط، الإعدادات، الألبومات، ومفاتيح الباقة.
 * @var array<string, mixed> $event
 * @var array<int, array<string, mixed>> $albums
 * @var array<string, int|float> $stats
 * @var array<string, mixed> $limits
 * @var string $uploadUrl
 * @var string $qrUrl
 * @var int $visits
 * @var int $uploads
 * @var array<string, int> $messages
 * @var array<int, array<string, mixed>> $activity
 */
$event = $event ?? [];
$albums = $albums ?? [];
$stats = $stats ?? [];
$limits = $limits ?? [];
$uploadUrl = $uploadUrl ?? '';
$qrUrl = $qrUrl ?? '';
$visits = $visits ?? 0;
$uploads = $uploads ?? 0;
$messages = $messages ?? [];
$activity = $activity ?? [];

$isExpired = !empty($event['expires_at']) && strtotime((string) $event['expires_at']) < time();
$sizeMb = round(((int) ($stats['size_bytes'] ?? 0)) / 1048576, 1);
?>

<section class="bg-gray-50 min-h-[80vh] py-8">
    <div class="container mx-auto px-4 max-w-5xl">

        <!-- الترويسة -->
        <div class="bg-white rounded-2xl border border-gray-100 overflow-hidden mb-6">
            <div class="h-32 bg-gradient-to-br from-brand-100 to-brand-200 relative">
                <?php if (!empty($event['cover_image_path'])): ?>
                    <img src="<?= url('/events/' . (int) $event['id'] . '/cover') ?>" alt="<?= e((string) $event['title']) ?>"
                         class="w-full h-full object-cover">
                <?php else: ?>
                    <div class="w-full h-full flex items-center justify-center text-brand-300 text-5xl">
                        <i class="fa-regular fa-images"></i>
                    </div>
                <?php endif; ?>
            </div>

            <div class="p-6">
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h1 class="text-xl md:text-2xl font-extrabold text-gray-900 break-words"><?= e((string) $event['title']) ?></h1>
                            <span class="text-xs font-bold px-2.5 py-1 rounded-full border <?= $isExpired ? 'bg-gray-100 text-gray-600 border-gray-200' : 'bg-green-50 text-green-700 border-green-200' ?>">
                                <?= $isExpired ? 'انتهت صلاحية الرفع' : 'فعالية نشطة' ?>
                            </span>
                        </div>
                        <p class="text-xs text-gray-400 mt-2 flex items-center gap-3 flex-wrap">
                            <span><i class="fa-regular fa-calendar ml-1"></i><?= $event['event_date'] ? e(date('Y/m/d — H:i', strtotime((string) $event['event_date']))) : 'بلا تاريخ' ?></span>
                            <span><i class="fa-regular fa-clock ml-1"></i><?= $event['expires_at'] ? e(date('Y/m/d', strtotime((string) $event['expires_at']))) : 'بلا انتهاء' ?></span>
                            <span dir="ltr" class="tabular"><i class="fa-solid fa-link ml-1"></i><?= e((string) $event['slug']) ?></span>
                        </p>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <a href="<?= url('/events/' . (int) $event['id'] . '/edit') ?>"
                           class="px-4 py-2.5 rounded-xl border border-gray-200 text-gray-700 text-xs font-bold hover:bg-gray-50 transition">
                            <i class="fa-solid fa-pen ml-1"></i> تعديل
                        </a>
                        <form method="post" action="<?= url('/events/' . (int) $event['id'] . '/delete') ?>"
                              onsubmit="return confirm('هل تريد حذف الفعالية؟ ستنتقل لقائمة الفعاليات ويمكنك حذفها نهائيًا لاحقًا.');">
                            <?= csrf_field() ?>
                            <button type="submit" class="px-4 py-2.5 rounded-xl border border-red-200 text-red-600 text-xs font-bold hover:bg-red-50 transition">
                                <i class="fa-solid fa-trash ml-1"></i> حذف
                            </button>
                        </form>
                    </div>
                </div>

                <!-- روابط العرض العام -->
                <div class="mt-5 pt-5 border-t border-gray-100 flex flex-wrap items-center gap-2">
                    <span class="text-xs font-bold text-gray-400">روابط العرض:</span>

                    <a href="<?= url('/gallery/' . $event['slug']) ?>" target="_blank" rel="noopener"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-brand-50 hover:bg-brand-100 text-brand-700 text-xs font-bold transition">
                        <i class="fa-regular fa-images ml-1"></i> المعرض العام
                    </a>

                    <?php if ((int) $event['live_wall_enabled'] === 1): ?>
                        <a href="<?= url('/wall/' . $event['slug']) ?>" target="_blank" rel="noopener"
                           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gray-900 hover:bg-black text-white text-xs font-bold transition">
                            <i class="fa-solid fa-tv ml-1"></i> الجدار الحي
                        </a>
                    <?php else: ?>
                        <span class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gray-50 text-gray-400 text-xs font-bold">
                            <i class="fa-solid fa-tv ml-1"></i> الجدار الحي (غير مفعّل)
                        </span>
                    <?php endif; ?>

                    <a href="<?= url('/e/' . $event['slug']) ?>" target="_blank" rel="noopener"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-gray-200 text-gray-600 text-xs font-bold hover:bg-gray-50 transition">
                        <i class="fa-solid fa-cloud-arrow-up ml-1"></i> صفحة رفع الضيوف
                    </a>

                    <a href="<?= url('/events/' . (int) $event['id'] . '/zips') ?>"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-gray-200 text-gray-600 text-xs font-bold hover:bg-gray-50 transition">
                        <i class="fa-solid fa-file-zipper ml-1"></i> تحميل كل الصور
                    </a>

                    <a href="<?= url('/events/' . (int) $event['id'] . '/qr-card') ?>"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-gray-200 text-gray-600 text-xs font-bold hover:bg-gray-50 transition">
                        <i class="fa-solid fa-id-card ml-1"></i> بطاقة QR للطباعة
                    </a>
                </div>

                <?php if (!empty($event['description'])): ?>
                    <p class="text-sm text-gray-600 leading-7 mt-4 whitespace-pre-line"><?= e((string) $event['description']) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <?php
        $lifecycleState = \Lahdha\Services\EventLifecycle::state($event);
        $daysLeft = \Lahdha\Services\EventLifecycle::daysLeft($event);
        ?>
        <div class="rounded-2xl border <?= $lifecycleState === 'grace' ? 'border-amber-200 bg-amber-50' : 'border-gray-100 bg-white' ?> p-4 mb-6 flex flex-wrap items-center justify-between gap-3">
            <div class="text-xs">
                <?php if ($lifecycleState === 'active'): ?>
                    <p class="font-bold text-gray-800"><i class="fa-solid fa-circle-check text-green-600 ml-1"></i> فترة الرفع مفتوحة — حتى <?= e((string) ($event['upload_until'] ?? '—')) ?></p>
                    <p class="text-gray-500 mt-1">تبدأ فترة التحميل بعدها وتستمر <?= (int) \Lahdha\Services\EventLifecycle::graceDays() ?> يومًا.</p>
                <?php elseif ($lifecycleState === 'grace'): ?>
                    <p class="font-bold text-amber-800"><i class="fa-solid fa-hourglass-half ml-1"></i> انتهت فترة الرفع — التحميل متاح حتى <?= e((string) ($event['grace_until'] ?? '—')) ?></p>
                    <p class="text-amber-700 mt-1">متبقي <?= (int) ($daysLeft ?? 0) ?> يومًا ثم تُحذف الصور نهائيًا.</p>
                <?php elseif ($lifecycleState === 'purged'): ?>
                    <p class="font-bold text-red-700"><i class="fa-solid fa-trash ml-1"></i> انتهت مدة الاحتفاظ وتم حذف محتوى الفعالية.</p>
                <?php else: ?>
                    <p class="font-bold text-gray-700">لم يُفعَّل التصريح بعد — الرفع مغلق.</p>
                    <p class="text-gray-500 mt-1">فعّل التصريح لبدء فترة الرفع (<?= (int) \Lahdha\Services\EventLifecycle::passDays() ?> أيام).</p>
                <?php endif; ?>
            </div>
            <div class="flex gap-2">
                <?php if ($lifecycleState === 'draft'): ?>
                    <a href="<?= url('/events/' . (int) $event['id'] . '/checkout') ?>" class="px-4 py-2 rounded-xl bg-brand-600 text-white text-xs font-bold">
                        <i class="fa-solid fa-bolt ml-1"></i> تفعيل التصريح
                    </a>
                <?php endif; ?>
                <a href="<?= url('/events/' . (int) $event['id'] . '/zips') ?>" class="px-4 py-2 rounded-xl bg-gray-900 text-white text-xs font-bold">
                    <i class="fa-solid fa-file-zipper ml-1"></i> تحميل كل الصور
                </a>
            </div>
        </div>

        <!-- رابط الرفع وQR -->
        <div class="grid gap-6 lg:grid-cols-3 mb-6">
            <div class="bg-white rounded-2xl border border-gray-100 p-6 lg:col-span-1">
                <h2 class="font-extrabold text-gray-900 mb-4 flex items-center gap-2">
                    <span class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center text-sm">
                        <i class="fa-solid fa-qrcode"></i>
                    </span>
                    رمز QR
                </h2>

                <div class="rounded-xl border border-gray-100 p-4 bg-white flex items-center justify-center">
                    <img src="<?= e($qrUrl) ?>" alt="رمز QR الخاص بالفعالية" class="w-full max-w-[240px]" id="qr-image">
                </div>

                <a href="<?= e($qrUrl) ?>?download=1"
                   class="mt-4 w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-brand-50 hover:bg-brand-100 text-brand-700 text-xs font-bold transition">
                    <i class="fa-solid fa-download ml-1"></i> تنزيل PNG للطباعة
                </a>

                <div class="mt-4">
                    <label class="block text-xs font-bold text-gray-600 mb-1.5">رابط رفع الضيوف</label>
                    <div class="flex items-center gap-2">
                        <input type="text" id="share-link" readonly value="<?= e($uploadUrl) ?>" dir="ltr"
                               class="flex-1 px-3 py-2 rounded-lg border border-gray-200 bg-gray-50 text-xs focus:outline-none focus:border-brand-300">
                        <button type="button" id="copy-link"
                                class="w-10 h-10 shrink-0 inline-flex items-center justify-center rounded-lg border border-gray-200 text-gray-500 hover:text-brand-600 hover:border-brand-200 transition"
                                title="نسخ الرابط">
                            <i class="fa-regular fa-copy"></i>
                        </button>
                    </div>
                    <p class="text-xs text-gray-400 mt-2">
                        اطبع رمز QR على طاولات الضيوف أو شارك الرابط مباشرة.
                    </p>
                </div>
            </div>

            <!-- الإحصائيات -->
            <div class="lg:col-span-2 grid gap-4 sm:grid-cols-2">
                <div class="bg-white rounded-2xl border border-gray-100 p-6">
                    <h3 class="font-bold text-gray-800 text-sm mb-4 flex items-center gap-2">
                        <span class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center text-sm">
                            <i class="fa-solid fa-chart-simple"></i>
                        </span>
                        الصور
                    </h3>
                    <div class="grid grid-cols-3 gap-3 text-center">
                        <a href="<?= url('/events/' . (int) $event['id'] . '/media?status=approved') ?>"
                           class="rounded-xl bg-green-50 py-3 hover:bg-green-100 transition">
                            <p class="text-2xl font-extrabold text-green-700"><?= (int) ($stats['approved'] ?? 0) ?></p>
                            <p class="text-[11px] text-green-600 mt-0.5">مقبولة</p>
                        </a>
                        <a href="<?= url('/events/' . (int) $event['id'] . '/media?status=pending') ?>"
                           class="rounded-xl bg-amber-50 py-3 hover:bg-amber-100 transition">
                            <p class="text-2xl font-extrabold text-amber-700"><?= (int) ($stats['pending'] ?? 0) ?></p>
                            <p class="text-[11px] text-amber-600 mt-0.5">بانتظار المراجعة</p>
                        </a>
                        <a href="<?= url('/events/' . (int) $event['id'] . '/media') ?>"
                           class="rounded-xl bg-gray-50 py-3 hover:bg-gray-100 transition">
                            <p class="text-2xl font-extrabold text-gray-700"><?= (int) ($stats['total'] ?? 0) ?></p>
                            <p class="text-[11px] text-gray-500 mt-0.5">الإجمالي</p>
                        </a>
                    </div>

                    <a href="<?= url('/events/' . (int) $event['id'] . '/media') ?>"
                       class="mt-4 w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold transition">
                        <i class="fa-solid fa-clipboard-check ml-1"></i> فتح لوحة مراجعة الصور
                    </a>
                </div>

                <div class="bg-white rounded-2xl border border-gray-100 p-6">
                    <h3 class="font-bold text-gray-800 text-sm mb-4 flex items-center gap-2">
                        <span class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center text-sm">
                            <i class="fa-solid fa-users"></i>
                        </span>
                        الضيوف والتخزين
                    </h3>
                    <div class="space-y-3 text-sm">
                        <div class="flex items-center justify-between">
                            <span class="text-gray-500 text-xs">عدد الضيوف المرفوعين</span>
                            <span class="font-bold text-gray-900 tabular"><?= (int) ($stats['guests'] ?? 0) ?></span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-500 text-xs">عدد محاولات الرفع</span>
                            <span class="font-bold text-gray-900 tabular"><?= (int) ($uploads ?? 0) ?></span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-500 text-xs">زيارات المعرض والجدار الحي</span>
                            <span class="font-bold text-gray-900 tabular"><?= (int) ($visits ?? 0) ?></span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-500 text-xs">المساحة المستخدمة</span>
                            <span class="font-bold text-gray-900 tabular"><?= $sizeMb ?> م.ب</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-500 text-xs">حد الباقة</span>
                            <span class="font-bold text-gray-900"><?= (int) ($limits['max_uploads'] ?? 500) ?> صورة</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-500 text-xs">حصة التخزين</span>
                            <span class="font-bold text-gray-900"><?= (int) ($limits['storage_quota_gb'] ?? 1) ?> ج.ب</span>
                        </div>
                    </div>

                    <a href="<?= url('/events/' . (int) $event['id'] . '/messages') ?>"
                       class="mt-4 w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-gray-200 hover:bg-gray-50 text-gray-700 text-xs font-bold transition">
                        <i class="fa-regular fa-message ml-1"></i>
                        سجل الضيوف — <?= (int) ($messages['pending'] ?? 0) ?> بانتظار المراجعة
                    </a>
                </div>

                <!-- مفاتيح الباقة المطبقة -->
                <div class="bg-white rounded-2xl border border-gray-100 p-6 sm:col-span-2">
                    <h3 class="font-bold text-gray-800 text-sm mb-4 flex items-center gap-2">
                        <span class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center text-sm">
                            <i class="fa-solid fa-key"></i>
                        </span>
                        مفاتيح الباقة المطبقة على الفعالية
                    </h3>
                    <div class="grid gap-2 sm:grid-cols-2 text-xs">
                        <div class="flex items-center justify-between rounded-lg bg-gray-50 px-3 py-2">
                            <span class="text-gray-500">الباقة</span>
                            <span class="font-bold text-gray-800"><?= e((string) ($limits['plan_name'] ?? 'المجانية')) ?></span>
                        </div>
                        <div class="flex items-center justify-between rounded-lg bg-gray-50 px-3 py-2">
                            <span class="text-gray-500">أقصى عدد صور</span>
                            <span class="font-bold text-gray-800"><?= $limits['max_media'] === null ? 'غير محدود' : (int) $limits['max_media'] ?></span>
                        </div>
                        <div class="flex items-center justify-between rounded-lg bg-gray-50 px-3 py-2">
                            <span class="text-gray-500">الفيديو</span>
                            <span class="font-bold <?= !empty($limits['allow_video']) ? 'text-green-600' : 'text-gray-400' ?>">
                                <?= !empty($limits['allow_video']) ? 'مسموح' : 'غير مسموح' ?>
                            </span>
                        </div>
                        <div class="flex items-center justify-between rounded-lg bg-gray-50 px-3 py-2">
                            <span class="text-gray-500">سجل الضيوف</span>
                            <span class="font-bold <?= !empty($limits['allow_guestbook']) ? 'text-green-600' : 'text-gray-400' ?>">
                                <?= !empty($limits['allow_guestbook']) ? 'مسموح' : 'غير مسموح' ?>
                            </span>
                        </div>
                        <div class="flex items-center justify-between rounded-lg bg-gray-50 px-3 py-2">
                            <span class="text-gray-500">الجدار الحي</span>
                            <span class="font-bold <?= !empty($limits['allow_live_wall']) ? 'text-green-600' : 'text-gray-400' ?>">
                                <?= !empty($limits['allow_live_wall']) ? 'مسموح' : 'غير مسموح' ?>
                            </span>
                        </div>
                        <div class="flex items-center justify-between rounded-lg bg-gray-50 px-3 py-2">
                            <span class="text-gray-500">أقصى مدة فيديو</span>
                            <span class="font-bold text-gray-800"><?= $limits['max_video_seconds'] ? (int) $limits['max_video_seconds'] . ' ثانية' : '—' ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- سجل النشاط -->
        <div class="bg-white rounded-2xl border border-gray-100 p-6 mb-6">
            <h2 class="font-extrabold text-gray-900 mb-4 flex items-center gap-2">
                <span class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </span>
                آخر العمليات
            </h2>

            <?php
            $activityLabels = [
                'guest.upload'          => ['رفع ضيف صورة', 'fa-cloud-arrow-up', 'text-blue-600 bg-blue-50'],
                'guest.upload_attempt'  => ['محاولة رفع', 'fa-triangle-exclamation', 'text-amber-600 bg-amber-50'],
                'guest.password'        => ['تحقق ضيف بكلمة المرور', 'fa-key', 'text-gray-600 bg-gray-50'],
                'guest.password_failed' => ['كلمة مرور خاطئة', 'fa-lock', 'text-red-600 bg-red-50'],
                'media.approved'        => ['اعتماد صورة', 'fa-check', 'text-green-600 bg-green-50'],
                'media.rejected'        => ['رفض صورة', 'fa-xmark', 'text-red-600 bg-red-50'],
                'media.deleted'         => ['حذف صورة', 'fa-trash', 'text-gray-600 bg-gray-50'],
                'media.pending'         => ['إعادة صورة للمراجعة', 'fa-rotate-left', 'text-amber-600 bg-amber-50'],
                'media.guest_renamed'   => ['تعديل اسم ضيف', 'fa-user-pen', 'text-gray-600 bg-gray-50'],
                'media.album_changed'   => ['نقل صورة لألبوم', 'fa-folder-open', 'text-gray-600 bg-gray-50'],
                'guest_message.approved' => ['اعتماد رسالة', 'fa-comment-dots', 'text-green-600 bg-green-50'],
                'guest_message.rejected' => ['رفض رسالة', 'fa-comment-slash', 'text-red-600 bg-red-50'],
                'guest_message.deleted'  => ['حذف رسالة', 'fa-trash', 'text-gray-600 bg-gray-50'],
                'gallery.view'          => ['زيارة المعرض', 'fa-images', 'text-gray-600 bg-gray-50'],
                'wall.view'             => ['زيارة الجدار الحي', 'fa-tv', 'text-gray-600 bg-gray-50'],
                'event.settings_updated' => ['تحديث إعدادات الفعالية', 'fa-sliders', 'text-gray-600 bg-gray-50'],
                'event.updated'         => ['تعديل بيانات الفعالية', 'fa-pen', 'text-gray-600 bg-gray-50'],
            ];
            ?>

            <?php if (empty($activity)): ?>
                <p class="text-xs text-gray-400 py-6 text-center">لا توجد عمليات مسجّلة بعد.</p>
            <?php else: ?>
                <ul class="space-y-2">
                    <?php foreach ($activity as $row):
                        $action = (string) ($row['action'] ?? '');
                        [$label, $icon, $class] = $activityLabels[$action] ?? [$action, 'fa-circle', 'text-gray-500 bg-gray-50'];
                        $details = json_decode((string) ($row['details'] ?? ''), true);
                        $extra = '';

                        if (is_array($details)) {
                            if (isset($details['count'])) {
                                $extra = ' — ' . (int) $details['count'] . ' عنصر';
                            } elseif (isset($details['media_id'])) {
                                $extra = ' — صورة #' . (int) $details['media_id'];
                            } elseif (isset($details['message_id'])) {
                                $extra = ' — رسالة #' . (int) $details['message_id'];
                            } elseif (isset($details['title'])) {
                                $extra = ' — ' . (string) $details['title'];
                            }
                        }
                        ?>
                        <li class="flex items-center gap-3 px-3 py-2.5 rounded-xl bg-gray-50">
                            <span class="w-8 h-8 rounded-lg flex items-center justify-center text-xs shrink-0 <?= e($class) ?>">
                                <i class="fa-solid <?= e($icon) ?>"></i>
                            </span>
                            <span class="text-xs font-bold text-gray-700 truncate"><?= e($label) ?><?= e($extra) ?></span>
                            <span dir="ltr" class="text-[11px] text-gray-400 mr-auto shrink-0 tabular">
                                <?= e(date('Y/m/d H:i', strtotime((string) $row['created_at']))) ?>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <!-- الإعدادات والألبومات -->
        <div class="grid gap-6 lg:grid-cols-2 mb-6">
            <!-- الإعدادات -->
            <div class="bg-white rounded-2xl border border-gray-100 p-6">
                <h2 class="font-extrabold text-gray-900 mb-5 flex items-center gap-2">
                    <span class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center text-sm">
                        <i class="fa-solid fa-sliders"></i>
                    </span>
                    إعدادات الفعالية
                </h2>

                <form method="post" action="<?= url('/events/' . (int) $event['id'] . '/settings') ?>" class="space-y-3">
                    <?= csrf_field() ?>

                    <label class="flex items-center justify-between gap-3 p-3 rounded-xl border border-gray-200 cursor-pointer">
                        <span class="text-sm font-bold text-gray-700">رفع الصور</span>
                        <input type="checkbox" name="upload_enabled" value="1" class="accent-brand-600 w-5 h-5"
                            <?= (int) $event['upload_enabled'] === 1 ? 'checked' : '' ?>>
                    </label>

                    <label class="flex items-center justify-between gap-3 p-3 rounded-xl border border-gray-200 cursor-pointer">
                        <span class="text-sm font-bold text-gray-700">سجل الضيوف</span>
                        <input type="checkbox" name="guestbook_enabled" value="1" class="accent-brand-600 w-5 h-5"
                            <?= (int) $event['guestbook_enabled'] === 1 ? 'checked' : '' ?>>
                    </label>

                    <label class="flex items-center justify-between gap-3 p-3 rounded-xl border border-gray-200 cursor-pointer">
                        <span class="text-sm font-bold text-gray-700">الجدار الحي</span>
                        <input type="checkbox" name="live_wall_enabled" value="1" class="accent-brand-600 w-5 h-5"
                            <?= (int) $event['live_wall_enabled'] === 1 ? 'checked' : '' ?>>
                    </label>

                    <label class="flex items-center justify-between gap-3 p-3 rounded-xl border border-gray-200 cursor-pointer">
                        <span class="text-sm font-bold text-gray-700">
                            إخفاء أسماء الضيوف على الجدار الحي
                            <span class="block text-[11px] font-normal text-gray-400 mt-0.5">مناسب لوضع العرض على شاشة القاعة</span>
                        </span>
                        <input type="checkbox" name="hide_guest_names" value="1" class="accent-brand-600 w-5 h-5 shrink-0"
                            <?= (int) ($event['hide_guest_names'] ?? 0) === 1 ? 'checked' : '' ?>>
                    </label>

                    <div>
                        <label for="live_wall_passcode" class="block text-xs font-bold text-gray-600 mb-1.5">رمز الجدار الحي</label>
                        <div class="flex items-center gap-2">
                            <input type="text" id="live_wall_passcode" name="live_wall_passcode" maxlength="50" autocomplete="off"
                                   class="flex-1 px-3 py-2 rounded-lg border border-gray-200 text-xs focus:outline-none focus:border-brand-300"
                                   placeholder="<?= !empty($event['live_wall_passcode']) ? 'مُعرَّف — اكتب رمزًا جديدًا لتغييره' : 'مثال: 4821' ?>">
                            <?php if (!empty($event['live_wall_passcode'])): ?>
                                <label class="flex items-center gap-1.5 text-[11px] text-gray-500 cursor-pointer whitespace-nowrap">
                                    <input type="checkbox" name="remove_wall_passcode" value="1" class="accent-red-600"> إزالة
                                </label>
                            <?php endif; ?>
                        </div>
                    </div>

                    <button type="submit" class="w-full py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold transition">
                        <i class="fa-solid fa-floppy-disk ml-1"></i> حفظ الإعدادات
                    </button>
                </form>
            </div>

            <!-- الألبومات -->
            <div class="bg-white rounded-2xl border border-gray-100 p-6">
                <h2 class="font-extrabold text-gray-900 mb-5 flex items-center gap-2">
                    <span class="w-8 h-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center text-sm">
                        <i class="fa-solid fa-folder"></i>
                    </span>
                    ألبومات الفعالية
                </h2>

                <?php if ($albums === []): ?>
                    <p class="text-xs text-gray-400 leading-7 mb-4">
                        لا توجد ألبومات بعد. أضف ألبومات (الحفل، العشاء، الحناء…) ليختار الضيف Album عند رفع صوره.
                    </p>
                <?php else: ?>
                    <ul class="space-y-2 mb-5">
                        <?php foreach ($albums as $index => $album): ?>
                            <li class="flex items-center gap-2 p-3 rounded-xl border border-gray-200">
                                <span class="w-7 h-7 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center text-xs font-bold shrink-0">
                                    <?= $index + 1 ?>
                                </span>

                                <form method="post" action="<?= url('/albums/' . (int) $album['id'] . '/update') ?>" class="flex-1 flex items-center gap-2">
                                    <?= csrf_field() ?>
                                    <input type="text" name="title" value="<?= e((string) $album['title']) ?>" maxlength="255"
                                           class="flex-1 px-3 py-1.5 rounded-lg border border-gray-200 text-xs focus:outline-none focus:border-brand-300">
                                    <button type="submit" class="w-8 h-8 rounded-lg border border-gray-200 text-gray-400 hover:text-brand-600 transition" title="حفظ الاسم">
                                        <i class="fa-solid fa-check"></i>
                                    </button>
                                </form>

                                <form method="post" action="<?= url('/albums/' . (int) $album['id'] . '/move') ?>" class="inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="direction" value="up">
                                    <button type="submit" class="w-8 h-8 rounded-lg border border-gray-200 text-gray-400 hover:text-brand-600 transition disabled:opacity-30"
                                            title="تحريك لأعلى" <?= $index === 0 ? 'disabled' : '' ?>>
                                        <i class="fa-solid fa-arrow-up"></i>
                                    </button>
                                </form>

                                <form method="post" action="<?= url('/albums/' . (int) $album['id'] . '/move') ?>" class="inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="direction" value="down">
                                    <button type="submit" class="w-8 h-8 rounded-lg border border-gray-200 text-gray-400 hover:text-brand-600 transition disabled:opacity-30"
                                            title="تحريك لأسفل" <?= $index === count($albums) - 1 ? 'disabled' : '' ?>>
                                        <i class="fa-solid fa-arrow-down"></i>
                                    </button>
                                </form>

                                <form method="post" action="<?= url('/albums/' . (int) $album['id'] . '/delete') ?>" class="inline"
                                      onsubmit="return confirm('حذف هذا الألبوم؟ الصور ستبقى مرتبطة بالفعالية.');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="w-8 h-8 rounded-lg border border-red-100 text-red-400 hover:text-red-600 transition" title="حذف الألبوم">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <form method="post" action="<?= url('/events/' . (int) $event['id'] . '/albums') ?>" class="flex items-center gap-2">
                    <?= csrf_field() ?>
                    <input type="text" name="title" maxlength="255" placeholder="اسم ألبوم جديد…"
                           class="flex-1 px-4 py-2.5 rounded-xl border border-gray-200 text-sm focus:outline-none focus:border-brand-300">
                    <button type="submit" class="px-4 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold transition">
                        <i class="fa-solid fa-plus ml-1"></i> إضافة
                    </button>
                </form>
            </div>
        </div>

        <!-- منطقة الخطر -->
        <div class="bg-white rounded-2xl border border-red-100 p-6">
            <h2 class="font-extrabold text-red-700 mb-3 flex items-center gap-2">
                <i class="fa-solid fa-triangle-exclamation"></i>
                منطقة الخطر
            </h2>
            <p class="text-xs text-gray-500 leading-7 mb-4">
                الحذف النهائي يمسح الفعالية وكل صورها وألبوماتها نهائيًا ولا يمكن التراجع عنه.
            </p>
            <a href="<?= url('/events/' . (int) $event['id'] . '/delete') ?>"
               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl border border-red-200 text-red-600 text-xs font-bold hover:bg-red-50 transition">
                <i class="fa-solid fa-trash ml-1"></i> حذف الفعالية نهائيًا
            </a>
        </div>
    </div>
</section>

<script>
    (function () {
        var button = document.getElementById('copy-link');
        var input = document.getElementById('share-link');
        if (!button || !input) { return; }
        button.addEventListener('click', function () {
            var done = function () {
                var icon = button.querySelector('i');
                if (!icon) { return; }
                icon.className = 'fa-solid fa-check text-green-600';
                setTimeout(function () { icon.className = 'fa-regular fa-copy'; }, 1600);
            };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(input.value).then(done);
                return;
            }
            input.select();
            try { document.execCommand('copy'); done(); } catch (e) { /* تجاهل */ }
        });
    })();
</script>
