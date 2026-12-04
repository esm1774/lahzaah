<?php

declare(strict_types=1);

namespace Lahdha\Controllers;

use Lahdha\Core\Auth;
use Lahdha\Core\Session;
use Lahdha\Core\View;
use Lahdha\Models\Event;
use Lahdha\Models\GuestMessage;
use Lahdha\Services\ActivityLogger;
use Lahdha\Services\UploadService;

/**
 * مراجعة رسائل سجل الضيوف (نصية وصوتية) من قِبل المضيف.
 *
 * الرسائل تُحفظ بحالة pending ولا تظهر للعامة قبل اعتمادها.
 * كل عملية تتحقق من ملكية المستخدم للفعالية قبل التنفيذ.
 */
final class GuestMessageReviewController
{
    private const PER_PAGE = 20;

    /** الامتدادات المسموحة للرسائل الصوتية. */
    private const AUDIO_MIMES = [
        'audio/webm' => 'webm',
        'audio/ogg'  => 'ogg',
        'audio/mpeg' => 'mp3',
        'audio/mp4'  => 'm4a',
        'audio/x-m4a' => 'm4a',
    ];

    // ─────────────────────────── لوحة الرسائل ───────────────────────────

    public function index(array $params = []): void
    {
        $event = $this->ownedEvent($params);
        if ($event === null) {
            return;
        }

        $eventId = (int) $event['id'];
        $status = $this->statusFilter();

        $total = GuestMessage::reviewCount($eventId, $status);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = (int) ($_GET['page'] ?? 1);
        $page = $page < 1 ? 1 : min($page, $pages);

        $messages = GuestMessage::reviewList(
            $eventId,
            $status,
            self::PER_PAGE,
            ($page - 1) * self::PER_PAGE
        );

        View::render('events/messages', [
            'pageTitle'  => 'سجل الضيوف — ' . $event['title'],
            'active'     => 'events',
            'event'      => $event,
            'messages'   => $messages,
            'counts'     => GuestMessage::reviewCounts($eventId),
            'status'     => $status,
            'page'       => $page,
            'pages'      => $pages,
            'total'      => $total,
            'guestbookEnabled' => (int) $event['guestbook_enabled'] === 1,
        ]);
    }

    // ─────────────────────────── العمليات ───────────────────────────

    /** اعتماد رسالة. */
    public function approve(array $params = []): void
    {
        $this->applyStatus($params, 'approved');
    }

    /** رفض رسالة. */
    public function reject(array $params = []): void
    {
        $this->applyStatus($params, 'rejected');
    }

    /** حذف رسالة (حالة deleted — الملف يُمسح لاحقًا عبر Cron). */
    public function delete(array $params = []): void
    {
        $this->applyStatus($params, 'deleted');
    }

    /** إعادة رسالة إلى قائمة المراجعة. */
    public function requeue(array $params = []): void
    {
        $this->applyStatus($params, 'pending');
    }

    /** عملية جماعية على مجموعة رسائل. */
    public function bulk(array $params = []): void
    {
        $event = $this->ownedEvent($params);
        if ($event === null) {
            return;
        }

        $eventId = (int) $event['id'];
        $status = (string) ($_POST['status'] ?? '');

        if (!in_array($status, GuestMessage::REVIEW_STATUSES, true)) {
            $this->back($eventId, 'العملية المطلوبة غير صالحة.', 'error');
            return;
        }

        $ids = $_POST['ids'] ?? [];
        if (!is_array($ids)) {
            $ids = [$ids];
        }

        $count = GuestMessage::updateStatusBulk($eventId, $ids, $status);

        ActivityLogger::log('guest_message.bulk_' . $status, (int) Auth::id(), $eventId, [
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
            $count > 0 ? "تم $label " . $count . ' رسالة.' : 'لم يتم تحديد أي رسالة.',
            $count > 0 ? 'success' : 'error'
        );
    }

    /** تعديل اسم الضيف في رسالة. */
    public function guest(array $params = []): void
    {
        $event = $this->ownedEvent($params);
        if ($event === null) {
            return;
        }

        $eventId = (int) $event['id'];
        $messageId = (int) ($_POST['message_id'] ?? 0);

        $message = $messageId > 0 ? GuestMessage::findForEvent($eventId, $messageId) : null;
        if ($message === null) {
            $this->back($eventId, 'الرسالة غير موجودة في هذه الفعالية.', 'error');
            return;
        }

        $name = trim((string) ($_POST['guest_name'] ?? ''));
        $name = $name === '' ? null : mb_substr($name, 0, 100);

        GuestMessage::updateGuestName($eventId, $messageId, $name);

        ActivityLogger::log('guest_message.guest_renamed', (int) Auth::id(), $eventId, [
            'message_id' => $messageId,
            'name'       => $name,
        ]);

        $this->back($eventId, 'تم تعديل اسم الضيف.', 'success');
    }

    /**
     * تقديم ملف الرسالة الصوتية للمضيف — عبر Controller بعد التحقق من الملكية.
     */
    public function audio(array $params = []): void
    {
        $event = $this->ownedEvent($params);
        if ($event === null) {
            return;
        }

        $eventId = (int) $event['id'];
        $messageId = (int) ($params['messageId'] ?? 0);

        $message = $messageId > 0 ? GuestMessage::findForEvent($eventId, $messageId) : null;

        if ($message === null || empty($message['media_path'])) {
            $this->missingFile();
            return;
        }

        $relative = (string) $message['media_path'];
        $absolute = UploadService::absolutePath($relative);

        if (!is_file($absolute)) {
            $this->missingFile();
            return;
        }

        $extension = strtolower(pathinfo($absolute, PATHINFO_EXTENSION));
        $mime = 'audio/webm';

        foreach (self::AUDIO_MIMES as $type => $ext) {
            if ($ext === $extension) {
                $mime = $type;
                break;
            }
        }

        $size = @filesize($absolute);

        header('Content-Type: ' . $mime);
        if ($size !== false) {
            header('Content-Length: ' . $size);
        }
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');
        header('Accept-Ranges: none');

        readfile($absolute);
    }

    // ─────────────────────────── أدوات داخلية ───────────────────────────

    /**
     * تطبيق حالة على رسالة واحدة.
     */
    private function applyStatus(array $params, string $status): void
    {
        $event = $this->ownedEvent($params);
        if ($event === null) {
            return;
        }

        $eventId = (int) $event['id'];
        $messageId = (int) ($_POST['message_id'] ?? 0);

        $message = $messageId > 0 ? GuestMessage::findForEvent($eventId, $messageId) : null;
        if ($message === null) {
            $this->back($eventId, 'الرسالة غير موجودة في هذه الفعالية.', 'error');
            return;
        }

        GuestMessage::updateStatus($eventId, $messageId, $status);

        ActivityLogger::log('guest_message.' . $status, (int) Auth::id(), $eventId, [
            'message_id' => $messageId,
            'from'       => (string) $message['status'],
            'to'         => $status,
        ]);

        $message_text = match ($status) {
            'approved' => 'تم اعتماد الرسالة — ستظهر في المعرض والجدار الحي الآن.',
            'rejected' => 'تم رفض الرسالة.',
            'deleted'  => 'تم حذف الرسالة.',
            default    => 'أُعيدت الرسالة إلى قائمة المراجعة.',
        };

        $this->back($eventId, $message_text, 'success');
    }

    /** تصفية الحالة من الرابط — فارغة تعني كل الحالات. */
    private function statusFilter(): ?string
    {
        $status = trim((string) ($_GET['status'] ?? ''));

        return in_array($status, GuestMessage::REVIEW_STATUSES, true) ? $status : null;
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

    /** العودة إلى لوحة الرسائل مع رسالة، مع الحفاظ على التصفية الحالية. */
    private function back(int $eventId, string $message, string $type = 'success'): void
    {
        Session::flash($type, $message);

        $query = [];
        $status = $this->statusFilter();
        if ($status !== null) {
            $query['status'] = $status;
        }

        redirect('/events/' . $eventId . '/messages' . ($query === [] ? '' : '?' . http_build_query($query)));
    }

    private function deny(): void
    {
        http_response_code(403);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="UTF-8"><title>غير مسموح</title></head>'
            . '<body style="font-family: system-ui, sans-serif; text-align: center; padding: 4rem;">'
            . '<h1>غير مسموح (403)</h1><p>لا تملك صلاحية الوصول إلى رسائل هذه الفعالية.</p>'
            . '<p><a href="' . e(url('/events')) . '">العودة إلى فعالياتي</a></p>'
            . '</body></html>';
        exit;
    }

    private function missingFile(): void
    {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'الملف غير متاح.';
    }
}
