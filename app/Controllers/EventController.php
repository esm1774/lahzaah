<?php

declare(strict_types=1);

namespace Lahdha\Controllers;

use Lahdha\Core\Auth;
use Lahdha\Core\Session;
use Lahdha\Core\View;
use Lahdha\Models\ActivityLog;
use Lahdha\Models\Album;
use Lahdha\Models\Event;
use Lahdha\Models\GuestMessage;
use Lahdha\Models\Plan;
use Lahdha\Services\ActivityLogger;
use Lahdha\Services\QrCodeService;
use Lahdha\Services\UploadService;

/**
 * إدارة الفعاليات: الإنشاء، التعديل، الحذف، الإعدادات، وQR Code.
 * كل عملية إدارية تتأكد من ملكية المستخدم للفعالية.
 */
final class EventController
{
    // ─────────────────────────── قائمة الفعاليات ───────────────────────────

    public function index(array $params = []): void
    {
        $ownerId = (int) Auth::id();

        View::render('events/index', [
            'pageTitle' => 'فعالياتي — لحظة',
            'active'    => 'events',
            'events'    => Event::forOwner($ownerId),
            'plan'      => $this->currentPlan($ownerId),
        ]);
    }

    // ─────────────────────────── نموذج الإنشاء ───────────────────────────

    public function create(array $params = []): void
    {
        $ownerId = (int) Auth::id();
        $plan = $this->currentPlan($ownerId);

        if (!$this->canCreateEvent($ownerId, $plan)) {
            Session::flash('error', 'بلغت الحد الأقصى للفعاليات في باقتك الحالية — قم بالترقية أو احذف فعالية.');
            redirect('/events');
        }

        View::render('events/form', [
            'pageTitle' => 'فعالية جديدة — لحظة',
            'active'    => 'events',
            'mode'      => 'create',
            'event'     => null,
            'albums'    => [],
            'plan'      => $plan,
            'limits'    => Event::planSnapshot($plan),
            'errors'    => [],
            'old'       => $this->emptyInput(),
        ]);
    }

    public function store(array $params = []): void
    {
        $ownerId = (int) Auth::id();
        $plan = $this->currentPlan($ownerId);

        if (!$this->canCreateEvent($ownerId, $plan)) {
            Session::flash('error', 'بلغت الحد الأقصى للفعاليات في باقتك الحالية — قم بالترقية أو احذف فعالية.');
            redirect('/events');
        }

        [$errors, $clean] = $this->validateInput($_POST, $plan, null);

        // صورة الغلاف — نفس قواعد أمان رفع الصور
        $coverPath = null;
        if (isset($_FILES['cover']) && (int) ($_FILES['cover']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $maxMb = (int) config('upload.max_cover_mb', 10);
            $stored = UploadService::storeImage($_FILES['cover'], (string) config('upload.covers', 'covers'), $maxMb);
            if (!$stored['ok']) {
                $errors[] = (string) $stored['error'];
            } else {
                $coverPath = (string) $stored['path'];
            }
        }

        if ($errors !== []) {
            View::render('events/form', [
                'pageTitle' => 'فعالية جديدة — لحظة',
                'active'    => 'events',
                'mode'      => 'create',
                'event'     => null,
                'albums'    => [],
                'plan'      => $plan,
                'limits'    => Event::planSnapshot($plan),
                'errors'    => $errors,
                'old'       => $clean,
            ]);
            return;
        }

        $snapshot = Event::planSnapshot($plan);
        $maxUploads = $snapshot['max_media_per_event'] ?? 100000;

        $eventId = Event::create($ownerId, [
            'title'               => $clean['title'],
            'description'        => $clean['description'],
            'event_date'         => $clean['event_date'],
            'expires_at'         => $clean['expires_at'],
            'cover_image_path'   => $coverPath,
            'password_hash'      => $clean['password_hash'],
            'upload_enabled'     => $clean['upload_enabled'],
            'guestbook_enabled'  => $clean['guestbook_enabled'],
            'live_wall_enabled'  => $clean['live_wall_enabled'],
            'live_wall_passcode' => $clean['live_wall_passcode'],
            'hide_guest_names'   => $clean['hide_guest_names'],
            'max_uploads'        => (int) $maxUploads,
            'plan_snapshot'      => $snapshot,
        ]);

        ActivityLogger::log('event.created', $ownerId, $eventId, [
            'title' => $clean['title'],
            'slug'  => Event::find($eventId)['slug'] ?? null,
        ]);

        Session::flash('success', 'تم إنشاء الفعالية بنجاح — شارك الرابط أو رمز QR مع ضيوفك.');
        redirect('/events/' . $eventId);
    }

    // ─────────────────────────── صفحة إدارة الفعالية ───────────────────────────

    public function show(array $params = []): void
    {
        $event = $this->ownedEvent($params);
        if ($event === null) {
            return;
        }

        $ownerId = (int) Auth::id();
        $limits = Event::limits($event);
        $eventId = (int) $event['id'];
        $stats = Event::stats($eventId);

        View::render('events/show', [
            'pageTitle' => $event['title'] . ' — لحظة',
            'active'    => 'events',
            'event'     => $event,
            'albums'    => Album::forEvent($eventId),
            'stats'     => $stats,
            'limits'    => $limits,
            // رابط المشاركة يجب أن يكون مطلقًا (نفس ما يُرمَّز داخل QR)
            'uploadUrl' => absolute_url('/e/' . $event['slug']),
            'qrUrl'     => url('/events/' . $eventId . '/qr'),
            'visits'    => ActivityLog::visitCount($eventId),
            // السجل قد يكون ناقصًا (ترحيل/استعادة) — نضمن ألا يقل العدّاد عن عدد الوسائط الفعلي
            'uploads'   => max(ActivityLog::uploadCount($eventId), (int) $stats['total']),
            'messages'  => GuestMessage::reviewCounts($eventId),
            'activity'  => ActivityLog::forEvent($eventId, 12, [
                'gallery.view',
                'wall.view',
                'wall.stream',
                'wall.feed',
                'guest.upload_attempt',
            ]),
        ]);
    }

    // ─────────────────────────── التعديل ───────────────────────────

    public function edit(array $params = []): void
    {
        $event = $this->ownedEvent($params);
        if ($event === null) {
            return;
        }

        $ownerId = (int) Auth::id();
        $plan = $this->currentPlan($ownerId);

        View::render('events/form', [
            'pageTitle' => 'تعديل: ' . $event['title'] . ' — لحظة',
            'active'    => 'events',
            'mode'      => 'edit',
            'event'     => $event,
            'albums'    => Album::forEvent((int) $event['id']),
            'plan'      => $plan,
            'limits'    => Event::limits($event),
            'errors'    => [],
            'old'       => $this->inputFromEvent($event),
        ]);
    }

    public function update(array $params = []): void
    {
        $event = $this->ownedEvent($params);
        if ($event === null) {
            return;
        }

        $ownerId = (int) Auth::id();
        $plan = $this->currentPlan($ownerId);

        [$errors, $clean] = $this->validateInput($_POST, $plan, $event);

        $data = [
            'title'              => $clean['title'],
            'description'       => $clean['description'],
            'event_date'        => $clean['event_date'],
            'expires_at'        => $clean['expires_at'],
            'upload_enabled'    => $clean['upload_enabled'],
            'guestbook_enabled' => $clean['guestbook_enabled'],
            'live_wall_enabled' => $clean['live_wall_enabled'],
            'hide_guest_names'  => $clean['hide_guest_names'],
        ];

        // كلمة المرور — تُغيَّر فقط عند إدخال قيمة جديدة
        if ($clean['password_hash'] !== null) {
            $data['password_hash'] = $clean['password_hash'];
        }

        // رمز الجدار الحي — يُخزَّن مشفّرًا
        if ($clean['live_wall_passcode'] !== null) {
            $data['live_wall_passcode'] = $clean['live_wall_passcode'];
        }

        // صورة الغلاف
        $coverPath = $event['cover_image_path'];
        $removeCover = isset($_POST['remove_cover']);
        $hasNewCover = isset($_FILES['cover'])
            && (int) ($_FILES['cover']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

        if ($hasNewCover) {
            $maxMb = (int) config('upload.max_cover_mb', 10);
            $stored = UploadService::storeImage($_FILES['cover'], (string) config('upload.covers', 'covers'), $maxMb);
            if (!$stored['ok']) {
                $errors[] = (string) $stored['error'];
            } else {
                $coverPath = (string) $stored['path'];
            }
        } elseif ($removeCover) {
            $coverPath = null;
        }

        if ($errors !== []) {
            View::render('events/form', [
                'pageTitle' => 'تعديل: ' . $event['title'] . ' — لحظة',
                'active'    => 'events',
                'mode'      => 'edit',
                'event'     => $event,
                'albums'    => Album::forEvent((int) $event['id']),
                'plan'      => $plan,
                'limits'    => Event::limits($event),
                'errors'    => $errors,
                'old'       => $clean,
            ]);
            return;
        }

        $data['cover_image_path'] = $coverPath;
        Event::update((int) $event['id'], $data);

        // حذف ملف الغلاف القديم بعد نجاح التعديل
        if ($hasNewCover || ($removeCover && $event['cover_image_path'] !== null)) {
            UploadService::delete($event['cover_image_path'] === null ? null : (string) $event['cover_image_path']);
        }

        ActivityLogger::log('event.updated', $ownerId, (int) $event['id'], [
            'title' => $clean['title'],
        ]);

        Session::flash('success', 'تم حفظ تعديلات الفعالية.');
        redirect('/events/' . $event['id']);
    }

    // ─────────────────────────── الإعدادات السريعة ───────────────────────────

    public function settings(array $params = []): void
    {
        $event = $this->ownedEvent($params);
        if ($event === null) {
            return;
        }

        $ownerId = (int) Auth::id();

        $data = [
            'upload_enabled'    => isset($_POST['upload_enabled']) ? 1 : 0,
            'guestbook_enabled' => isset($_POST['guestbook_enabled']) ? 1 : 0,
            'live_wall_enabled' => isset($_POST['live_wall_enabled']) ? 1 : 0,
            'hide_guest_names'  => isset($_POST['hide_guest_names']) ? 1 : 0,
        ];

        $passcode = trim((string) ($_POST['live_wall_passcode'] ?? ''));
        if ($passcode !== '') {
            $data['live_wall_passcode'] = password_hash($passcode, PASSWORD_DEFAULT);
        } elseif (isset($_POST['remove_wall_passcode'])) {
            $data['live_wall_passcode'] = null;
        }

        Event::update((int) $event['id'], $data);

        ActivityLogger::log('event.settings_updated', $ownerId, (int) $event['id'], $data);

        Session::flash('success', 'تم تحديث إعدادات الفعالية.');
        redirect('/events/' . $event['id']);
    }

    // ─────────────────────────── الحذف ───────────────────────────

    public function destroy(array $params = []): void
    {
        $event = $this->ownedEvent($params);
        if ($event === null) {
            return;
        }

        $ownerId = (int) Auth::id();
        Event::softDelete((int) $event['id']);

        ActivityLogger::log('event.deleted', $ownerId, (int) $event['id'], [
            'title' => $event['title'],
        ]);

        Session::flash('success', 'تم حذف الفعالية. يمكنك حذفها نهائيًا من صفحة الفعاليات.');
        redirect('/events');
    }

    public function deleteConfirm(array $params = []): void
    {
        $event = $this->ownedEvent($params);
        if ($event === null) {
            return;
        }

        View::render('events/delete', [
            'pageTitle' => 'حذف نهائي — ' . $event['title'] . ' — لحظة',
            'active'    => 'events',
            'event'     => $event,
            'stats'     => Event::stats((int) $event['id']),
        ]);
    }

    public function purge(array $params = []): void
    {
        $event = $this->ownedEvent($params);
        if ($event === null) {
            return;
        }

        $ownerId = (int) Auth::id();

        UploadService::delete($event['cover_image_path'] === null ? null : (string) $event['cover_image_path']);
        Event::purge((int) $event['id']);

        // السجل لا يشير إلى الفعالية المحذوفة (مفتاح أجنبي) — نترك event_id فارغًا ونحفظ المعرّف في التفاصيل
        ActivityLogger::log('event.purged', $ownerId, null, [
            'event_id' => (int) $event['id'],
            'title'    => $event['title'],
        ]);

        Session::flash('success', 'تم حذف الفعالية نهائيًا.');
        redirect('/events');
    }

    // ─────────────────────────── QR Code وصورة الغلاف ───────────────────────────

    public function qr(array $params = []): void
    {
        $event = $this->ownedEvent($params);
        if ($event === null) {
            return;
        }

        // رابط مطلق — المسح بكاميرا الهاتف لا يقبل المسار النسبي
        $target = absolute_url('/e/' . $event['slug']);

        // حجم قابل للضبط للطباعة عالية الدقة (100–1200 بكسل)
        $size = max(100, min(1200, (int) ($_GET['size'] ?? 420)));

        try {
            $png = QrCodeService::png($target, $size);
        } catch (\Throwable $e) {
            error_log('qr generation: ' . $e->getMessage());
            http_response_code(500);
            echo 'تعذّر توليد رمز QR';
            return;
        }

        $download = isset($_GET['download']);
        header('Content-Type: image/png');
        header('Content-Length: ' . strlen($png));
        // مدة قصيرة: بعد تصحيح النطاق يجب أن يظهر رمز QR الجديد سريعًا
        header('Cache-Control: private, max-age=60');
        header(
            'Content-Disposition: ' . ($download ? 'attachment' : 'inline')
            . '; filename="lahdha-qr-' . preg_replace('/[^a-z0-9\-]/i', '', (string) $event['slug']) . '.png"'
        );
        echo $png;
    }

    public function cover(array $params = []): void
    {
        $event = $this->ownedEvent($params);
        if ($event === null) {
            return;
        }

        $path = $event['cover_image_path'];
        if ($path === null || !UploadService::exists((string) $path)) {
            http_response_code(404);
            return;
        }

        $absolute = UploadService::absolutePath((string) $path);
        $mime = match (strtolower(pathinfo($absolute, PATHINFO_EXTENSION))) {
            'png'  => 'image/png',
            'gif'  => 'image/gif',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string) filesize($absolute));
        header('Cache-Control: private, max-age=3600');
        header('X-Content-Type-Options: nosniff');
        readfile($absolute);
    }

    // ─────────────────────────── أدوات داخلية ───────────────────────────

    /** يجلب الفعالية مع التأكد من الملكية — يوقف الطلب عند الفشل. */
    private function ownedEvent(array $params): ?array
    {
        $id = (int) ($params['id'] ?? 0);
        $ownerId = (int) Auth::id();

        if ($id <= 0) {
            $this->deny();
            return null;
        }

        $event = Event::findOwned($id, $ownerId);
        if ($event === null) {
            $this->deny();
            return null;
        }

        return $event;
    }

    private function deny(): void
    {
        http_response_code(403);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><title>غير مسموح</title></head>'
            . '<body style="font-family: system-ui, sans-serif; text-align: center; padding: 4rem;">'
            . '<h1>غير مسموح (403)</h1><p>لا تملك صلاحية الوصول إلى هذه الفعالية.</p>'
            . '<p><a href="' . e(url('/events')) . '">العودة إلى فعالياتي</a></p>'
            . '</body></html>';
        exit;
    }

    /** @return array<string, mixed>|null */
    private function currentPlan(int $userId): ?array
    {
        $user = Auth::user();
        $planId = $user['plan_id'] ?? null;

        if ($planId !== null) {
            $plan = Plan::findById((int) $planId);
            if ($plan !== null) {
                return $plan;
            }
        }

        return Plan::find('free') ?? Plan::defaults()[0];
    }

    /** @param array<string, mixed>|null $plan */
    private function canCreateEvent(int $ownerId, ?array $plan): bool
    {
        $max = $plan['max_events'] ?? null;
        if ($max === null) {
            return true;
        }

        return Event::countForOwner($ownerId) < (int) $max;
    }

    /**
     * التحقق من المدخلات وتحويلها لقيم آمنة للتخزين.
     *
     * @param array<string, mixed> $input
     * @param array<string, mixed>|null $plan
     * @param array<string, mixed>|null $event
     * @return array{0: array<int, string>, 1: array<string, mixed>}
     */
    private function validateInput(array $input, ?array $plan, ?array $event): array
    {
        $errors = [];

        $title = trim((string) ($input['title'] ?? ''));
        if ($title === '') {
            $errors[] = 'اسم الفعالية مطلوب.';
        } elseif (mb_strlen($title) > 255) {
            $errors[] = 'اسم الفعالية لا يتجاوز 255 حرفًا.';
        }

        $description = trim((string) ($input['description'] ?? ''));
        if (mb_strlen($description) > 5000) {
            $errors[] = 'الوصف لا يتجاوز 5000 حرف.';
        }

        $eventDate = $this->parseDate((string) ($input['event_date'] ?? ''));
        $expiresAt = $this->parseDate((string) ($input['expires_at'] ?? ''));

        $maxDays = $this->maxEventDays($plan);

        if ($expiresAt !== null) {
            $limit = (new \DateTimeImmutable())->modify('+' . $maxDays . ' days');
            if ($expiresAt > $limit) {
                $errors[] = 'تاريخ الانتهاء لا يتجاوز ' . $maxDays . ' يومًا حسب باقتك.';
            }
            if ($eventDate !== null && $expiresAt <= $eventDate) {
                $errors[] = 'تاريخ الانتهاء يجب أن يكون بعد تاريخ الفعالية.';
            }
        }

        $password = trim((string) ($input['password'] ?? ''));
        $passwordHash = null;
        if ($password !== '') {
            if (mb_strlen($password) < 4) {
                $errors[] = 'كلمة مرور الفعالية يجب ألا تقل عن 4 أحرف.';
            } else {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            }
        } elseif ($event !== null && $event['password_hash'] !== null) {
            // الإبقاء على كلمة المرور الحالية عند ترك الحقل فارغًا
            $passwordHash = null;
        }

        $liveWallEnabled = isset($input['live_wall_enabled']) ? 1 : 0;
        $hideGuestNames = isset($input['hide_guest_names']) ? 1 : 0;
        $wallPasscode = trim((string) ($input['live_wall_passcode'] ?? ''));
        $wallPasscodeHash = null;

        if ($liveWallEnabled === 1) {
            $hasPasscode = $event !== null && $event['live_wall_passcode'] !== null;
            if ($wallPasscode !== '') {
                if (mb_strlen($wallPasscode) < 4) {
                    $errors[] = 'رمز الجدار الحي يجب ألا يقل عن 4 أحرف.';
                } else {
                    $wallPasscodeHash = password_hash($wallPasscode, PASSWORD_DEFAULT);
                }
            } elseif (!$hasPasscode) {
                $errors[] = 'أدخل رمز مرور للجدار الحي أو أوقف تفعيله.';
            }
        }

        return [
            $errors,
            [
                'title'              => $title,
                'description'       => $description,
                'event_date'        => $eventDate,
                'expires_at'        => $expiresAt,
                'password_hash'     => $passwordHash,
                'upload_enabled'    => isset($input['upload_enabled']) ? 1 : 0,
                'guestbook_enabled' => isset($input['guestbook_enabled']) ? 1 : 0,
                'live_wall_enabled' => $liveWallEnabled,
                'hide_guest_names'  => $hideGuestNames,
                'live_wall_passcode' => $wallPasscodeHash,
            ],
        ];
    }

    /** تحويل حقل datetime-local إلى صيغة MySQL. */
    private function parseDate(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        $value = str_replace('T', ' ', $value);
        $timestamp = strtotime($value);
        if ($timestamp === false) {
            return null;
        }

        return date('Y-m-d H:i:s', $timestamp);
    }

    /** @param array<string, mixed>|null $plan */
    private function maxEventDays(?array $plan): int
    {
        $code = (string) ($plan['code'] ?? 'free');
        $paid = (int) config('upload.paid_max_days', 365);
        $free = (int) config('upload.free_max_days', 30);

        return $code === 'free' ? $free : $paid;
    }

    /** @return array<string, mixed> */
    private function emptyInput(): array
    {
        return [
            'title'              => '',
            'description'       => '',
            'event_date'        => '',
            'expires_at'        => '',
            'upload_enabled'    => 1,
            'guestbook_enabled' => 1,
            'live_wall_enabled' => 0,
            'live_wall_passcode' => '',
            'hide_guest_names'  => 0,
        ];
    }

    /**
     * تعبئة النموذج ببيانات الفعالية الحالية.
     * @param array<string, mixed> $event
     * @return array<string, mixed>
     */
    private function inputFromEvent(array $event): array
    {
        return [
            'title'              => (string) $event['title'],
            'description'       => (string) ($event['description'] ?? ''),
            'event_date'        => $this->toInputDate($event['event_date'] ?? null),
            'expires_at'        => $this->toInputDate($event['expires_at'] ?? null),
            'upload_enabled'    => (int) $event['upload_enabled'],
            'guestbook_enabled' => (int) $event['guestbook_enabled'],
            'live_wall_enabled' => (int) $event['live_wall_enabled'],
            'live_wall_passcode' => '',
            'hide_guest_names'  => (int) ($event['hide_guest_names'] ?? 0),
        ];
    }

    private function toInputDate(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $timestamp = strtotime((string) $value);

        return $timestamp === false ? '' : date('Y-m-d\TH:i', $timestamp);
    }
}
