<?php

declare(strict_types=1);

namespace Lahdha\Controllers;

use Lahdha\Core\Auth;
use Lahdha\Core\Session;
use Lahdha\Core\View;
use Lahdha\Models\Album;
use Lahdha\Models\Event;
use Lahdha\Models\Media;
use Lahdha\Services\ActivityLogger;
use Lahdha\Services\UploadService;

/**
 * لوحة مراجعة صور الضيوف من قِبل المضيف.
 *
 * الصور تُرفع بحالة pending ولا تظهر للعامة قبل اعتمادها، فهذه الشاشات
 * هي المسار الوحيد الذي ينقل الصورة من pending إلى approved.
 * كل عملية تتحقق من ملكية المستخدم للفعالية قبل التنفيذ.
 */
final class MediaReviewController
{
    private const PER_PAGE = 24;

    // ─────────────────────────── لوحة المراجعة ───────────────────────────

    public function index(array $params = []): void
    {
        $event = $this->ownedEvent($params);
        if ($event === null) {
            return;
        }

        $eventId = (int) $event['id'];

        $status = $this->statusFilter();
        $albumFilter = $this->albumFilter();

        $filters = [
            'status'        => $status,
            'album_id'      => $albumFilter['album_id'],
            'without_album' => $albumFilter['without_album'],
        ];

        $total = Media::reviewCount($eventId, $filters);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));

        $page = (int) ($_GET['page'] ?? 1);
        $page = $page < 1 ? 1 : min($page, $pages);

        $media = Media::reviewList($eventId, $filters, self::PER_PAGE, ($page - 1) * self::PER_PAGE);

        View::render('events/media', [
            'pageTitle'   => 'مراجعة الصور — ' . $event['title'],
            'active'      => 'events',
            'event'       => $event,
            'albums'      => Album::forEvent($eventId),
            'media'       => $media,
            'counts'      => Media::reviewCounts($eventId, [
                'album_id'      => $albumFilter['album_id'],
                'without_album' => $albumFilter['without_album'],
            ]),
            'status'      => $status,
            'albumFilter' => $albumFilter['raw'],
            'page'        => $page,
            'pages'       => $pages,
            'total'       => $total,
        ]);
    }

    // ─────────────────────────── عمليات المراجعة ───────────────────────────

    /** اعتماد صورة واحدة. */
    public function approve(array $params = []): void
    {
        $this->applyStatus($params, 'approved');
    }

    /** رفض صورة واحدة. */
    public function reject(array $params = []): void
    {
        $this->applyStatus($params, 'rejected');
    }

    /** إعادة صورة إلى قائمة المراجعة. */
    public function requeue(array $params = []): void
    {
        $this->applyStatus($params, 'pending');
    }

    /**
     * حذف صورة (حالة deleted) — لا تُعرض للعامة، ويُمسح ملفها نهائيًا لاحقًا عبر Cron.
     */
    public function delete(array $params = []): void
    {
        $this->applyStatus($params, 'deleted');
    }

    /** عملية جماعية على مجموعة صور. */
    public function bulk(array $params = []): void
    {
        $event = $this->ownedEvent($params);
        if ($event === null) {
            return;
        }

        $eventId = (int) $event['id'];
        $status = (string) ($_POST['status'] ?? '');

        if (!in_array($status, Media::BULK_STATUSES, true)) {
            $this->back($eventId, 'العملية المطلوبة غير صالحة.', 'error');
            return;
        }

        $ids = $_POST['ids'] ?? [];
        if (!is_array($ids)) {
            $ids = [$ids];
        }

        $count = Media::updateStatusBulk($eventId, $ids, $status);

        ActivityLogger::log('media.bulk_' . $status, (int) Auth::id(), $eventId, [
            'status' => $status,
            'count'  => $count,
        ]);

        $label = match ($status) {
            'approved' => 'اعتماد',
            'rejected' => 'رفض',
            'deleted'  => 'حذف',
            default    => 'إعادة للمراجعة',
        };

        $this->back(
            $eventId,
            $count > 0 ? "تم $label " . $count . ' صورة.' : 'لم يتم تحديد أي صورة.',
            $count > 0 ? 'success' : 'error'
        );
    }

    /** تعديل اسم الضيف المرتبط بصورة. */
    public function guest(array $params = []): void
    {
        $event = $this->ownedEvent($params);
        if ($event === null) {
            return;
        }

        $eventId = (int) $event['id'];
        $mediaId = (int) ($_POST['media_id'] ?? 0);

        $media = $mediaId > 0 ? Media::findForEvent($eventId, $mediaId) : null;
        if ($media === null) {
            $this->back($eventId, 'الصورة غير موجودة في هذه الفعالية.', 'error');
            return;
        }

        $name = trim((string) ($_POST['guest_name'] ?? ''));
        $name = $name === '' ? null : mb_substr($name, 0, 100);

        Media::updateGuestName($eventId, $mediaId, $name);

        ActivityLogger::log('media.guest_renamed', (int) Auth::id(), $eventId, [
            'media_id' => $mediaId,
            'name'     => $name,
        ]);

        $this->back($eventId, 'تم تعديل اسم الضيف.', 'success');
    }

    /** نقل صورة إلى ألبوم (أو إخراجها من الألبومات). */
    public function album(array $params = []): void
    {
        $event = $this->ownedEvent($params);
        if ($event === null) {
            return;
        }

        $eventId = (int) $event['id'];
        $mediaId = (int) ($_POST['media_id'] ?? 0);

        $media = $mediaId > 0 ? Media::findForEvent($eventId, $mediaId) : null;
        if ($media === null) {
            $this->back($eventId, 'الصورة غير موجودة في هذه الفعالية.', 'error');
            return;
        }

        $albumId = (int) ($_POST['album_id'] ?? 0);

        if ($albumId > 0 && Album::findOwned($albumId, (int) Auth::id()) === null) {
            $this->back($eventId, 'الألبوم لا يخصّك.', 'error');
            return;
        }

        Media::updateAlbum($eventId, $mediaId, $albumId > 0 ? $albumId : null);

        ActivityLogger::log('media.album_changed', (int) Auth::id(), $eventId, [
            'media_id' => $mediaId,
            'album_id' => $albumId > 0 ? $albumId : null,
        ]);

        $this->back($eventId, 'تم نقل الصورة إلى الألبوم.', 'success');
    }

    /**
     * تقديم ملف صورة للمضيف — يشمل الصور المعلّقة والمرفوضة.
     * التحقق: ملكية الفعالية + انتماء الصورة لتلك الفعالية.
     */
    public function file(array $params = []): void
    {
        $event = $this->ownedEvent($params);
        if ($event === null) {
            return;
        }

        $eventId = (int) $event['id'];
        $mediaId = (int) ($params['mediaId'] ?? 0);

        $media = $mediaId > 0 ? Media::findForEvent($eventId, $mediaId) : null;
        if ($media === null) {
            $this->missingFile();
            return;
        }

        $served = UploadService::stream(
            (string) $media['storage_path'],
            (string) $media['mime_type'],
            (string) ($media['original_filename'] ?? 'photo'),
            false
        );

        if (!$served) {
            $this->missingFile();
        }
    }

    // ─────────────────────────── أدوات داخلية ───────────────────────────

    /**
     * تطبيق حالة على صورة واحدة.
     *
     * @param string $status approved | rejected | pending
     */
    private function applyStatus(array $params, string $status): void
    {
        $event = $this->ownedEvent($params);
        if ($event === null) {
            return;
        }

        $eventId = (int) $event['id'];
        $mediaId = (int) ($_POST['media_id'] ?? 0);

        $media = $mediaId > 0 ? Media::findForEvent($eventId, $mediaId) : null;
        if ($media === null) {
            $this->back($eventId, 'الصورة غير موجودة في هذه الفعالية.', 'error');
            return;
        }

        Media::updateStatusForEvent($eventId, $mediaId, $status);

        ActivityLogger::log('media.' . $status, (int) Auth::id(), $eventId, [
            'media_id' => $mediaId,
            'from'     => (string) $media['status'],
            'to'       => $status,
        ]);

        $message = match ($status) {
            'approved' => 'تم اعتماد الصورة — ستظهر في المعرض الآن.',
            'rejected' => 'تم رفض الصورة.',
            'deleted'  => 'تم حذف الصورة — لن تظهر للضيوف، ويُمسح ملفها نهائيًا لاحقًا.',
            default    => 'أُعيدت الصورة إلى قائمة المراجعة.',
        };

        $this->back($eventId, $message, 'success');
    }

    /**
     * حالة التصفية من الرابط — فارغة تعني كل الحالات.
     */
    private function statusFilter(): ?string
    {
        $status = trim((string) ($_GET['status'] ?? ''));

        return in_array($status, Media::REVIEW_STATUSES, true) ? $status : null;
    }

    /**
     * تصفية الألبوم من الرابط — '' يعني الكل، 'none' يعني بلا ألبوم.
     *
     * @return array{raw: string, album_id: ?int, without_album: bool}
     */
    private function albumFilter(): array
    {
        $raw = trim((string) ($_GET['album'] ?? ''));

        if ($raw === 'none') {
            return ['raw' => $raw, 'album_id' => null, 'without_album' => true];
        }

        if ($raw !== '' && ctype_digit($raw)) {
            $albumId = (int) $raw;
            if ($albumId > 0) {
                return ['raw' => $raw, 'album_id' => $albumId, 'without_album' => false];
            }
        }

        return ['raw' => '', 'album_id' => null, 'without_album' => false];
    }

    /** @return array<string, mixed>|null */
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

    /** العودة إلى لوحة المراجعة مع رسالة، مع الحفاظ على الفلاتر الحالية. */
    private function back(int $eventId, string $message, string $type = 'success'): void
    {
        Session::flash($type, $message);

        $query = [];
        $status = $this->statusFilter();
        if ($status !== null) {
            $query['status'] = $status;
        }

        $album = $this->albumFilter()['raw'];
        if ($album !== '') {
            $query['album'] = $album;
        }

        redirect('/events/' . $eventId . '/media' . ($query === [] ? '' : '?' . http_build_query($query)));
    }

    private function deny(): void
    {
        http_response_code(403);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><title>غير مسموح</title></head>'
            . '<body style="font-family: system-ui, sans-serif; text-align: center; padding: 4rem;">'
            . '<h1>غير مسموح (403)</h1><p>لا تملك صلاحية الوصول إلى صور هذه الفعالية.</p>'
            . '<p><a href="' . e(url('/events')) . '">العودة إلى فعالياتي</a></p>'
            . '</body></html>';
        exit;
    }

    private function missingFile(): void
    {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'الصورة غير متاحة.';
    }
}
