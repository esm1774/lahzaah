<?php

declare(strict_types=1);

namespace Lahdha\Controllers;

use Lahdha\Core\Database;
use Lahdha\Core\Session;
use Lahdha\Core\View;
use Lahdha\Models\GuestMessage;
use Lahdha\Models\Media;
use Lahdha\Services\AdminAudit;
use Lahdha\Services\UploadService;

/** المراجعة العامة: كل الصور والرسائل المعلّقة عبر الفعاليات. */
final class AdminModerationController
{
    public function index(): void
    {
        $pdo = Database::connection();
        $tab = (string) ($_GET['tab'] ?? 'media');
        $range = max(1, (int) ($_GET['range'] ?? 0));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $per = 40;
        $offset = ($page - 1) * $per;
        $rangeSql = $range > 0 ? ' AND m.created_at >= (NOW() - INTERVAL ' . $range . ' DAY)' : '';

        if ($tab === 'messages') {
            $total = (int) $pdo->query("SELECT COUNT(*) FROM guest_messages WHERE status = 'pending'")->fetchColumn();
            $rows = $pdo->query(
                "SELECT g.*, e.title AS event_title, e.slug AS event_slug
                 FROM guest_messages g JOIN events e ON e.id = g.event_id
                 WHERE g.status = 'pending' ORDER BY g.id DESC LIMIT $per OFFSET $offset"
            )->fetchAll();
        } else {
            $total = (int) $pdo->query("SELECT COUNT(*) FROM media WHERE status = 'pending'")->fetchColumn();
            $rows = $pdo->query(
                "SELECT m.*, e.title AS event_title, e.slug AS event_slug
                 FROM media m JOIN events e ON e.id = m.event_id
                 WHERE m.status = 'pending'" . $rangeSql . "
                 ORDER BY m.id DESC LIMIT $per OFFSET $offset"
            )->fetchAll();
        }

        View::render('admin/moderation', [
            'pageTitle'   => 'المراجعة العامة — لوحة الإدارة',
            'adminActive' => 'moderation',
            'tab'         => $tab,
            'range'       => $range,
            'rows'        => $rows,
            'total'       => $total,
            'page'        => $page,
            'pages'       => max(1, (int) ceil($total / $per)),
            'success'     => Session::pullFlash('success'),
            'error'       => Session::pullFlash('error'),
        ], 'layouts/admin');
    }

    public function mediaAction(): void
    {
        $do = (string) ($_POST['do'] ?? '');
        $ids = array_values(array_filter(array_map('intval', (array) ($_POST['ids'] ?? []))));

        $status = match ($do) {
            'approve' => 'approved',
            'reject'  => 'rejected',
            'delete'  => 'deleted',
            default   => null,
        };

        if ($status !== null && $ids !== []) {
            $list = implode(',', $ids);
            $pdo = Database::connection();

            if ($status === 'deleted') {
                $pdo->exec("UPDATE media SET status = 'deleted' WHERE id IN ($list)");
            } else {
                $pdo->exec("UPDATE media SET status = " . $pdo->quote($status) . " WHERE id IN ($list)");
            }

            AdminAudit::log('admin.media_' . $do, 'media', null, ['ids' => $ids]);
            Session::flash('success', 'تم تحديث ' . count($ids) . ' صورة.');
        }

        redirect('/admin/moderation?tab=media');
    }

    public function messageAction(): void
    {
        $do = (string) ($_POST['do'] ?? '');
        $ids = array_values(array_filter(array_map('intval', (array) ($_POST['ids'] ?? []))));

        $status = match ($do) {
            'approve' => 'approved',
            'reject'  => 'rejected',
            default   => null,
        };

        if ($status !== null && $ids !== []) {
            $list = implode(',', $ids);
            $pdo = Database::connection();
            $pdo->exec("UPDATE guest_messages SET status = " . $pdo->quote($status) . " WHERE id IN ($list)");

            AdminAudit::log('admin.message_' . $do, 'guest_message', null, ['ids' => $ids]);
            Session::flash('success', 'تم تحديث ' . count($ids) . ' رسالة.');
        }

        redirect('/admin/moderation?tab=messages');
    }

    /** معاينة صورة بأي حالة (للمراجعة). */
    public function mediaFile(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $media = Media::find($id);

        if ($media === null || empty($media['storage_path'])) {
            http_response_code(404);
            return;
        }

        $absolute = UploadService::absolutePath((string) $media['storage_path']);

        if (!is_file($absolute)) {
            http_response_code(404);
            return;
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($absolute);
        $size = (int) @filesize($absolute);

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . $size);
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');

        readfile($absolute);
    }

    /** الاستماع لرسالة صوتية بأي حالة. */
    public function messageAudio(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $message = GuestMessage::find($id);

        if ($message === null || empty($message['media_path'])) {
            http_response_code(404);
            return;
        }

        $absolute = UploadService::absolutePath((string) $message['media_path']);

        if (!is_file($absolute)) {
            http_response_code(404);
            return;
        }

        $extension = strtolower(pathinfo($absolute, PATHINFO_EXTENSION));
        $mime = match ($extension) {
            'ogg'  => 'audio/ogg',
            'mp3'  => 'audio/mpeg',
            'm4a'  => 'audio/mp4',
            default => 'audio/webm',
        };

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (int) @filesize($absolute));
        header('Cache-Control: private, no-store');

        readfile($absolute);
    }
}
