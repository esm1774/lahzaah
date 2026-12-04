<?php

declare(strict_types=1);

namespace Lahdha\Controllers;

use Lahdha\Core\Database;
use Lahdha\Core\Session;
use Lahdha\Core\View;
use Lahdha\Models\Event;
use Lahdha\Models\Plan;
use Lahdha\Models\User;
use Lahdha\Services\AdminAudit;
use Lahdha\Services\DisplayImage;
use Lahdha\Services\UploadService;

/** إدارة الفعاليات من لوحة الإدارة. */
final class AdminEventsController
{
    public function index(): void
    {
        $pdo = Database::connection();
        $q = trim((string) ($_GET['q'] ?? ''));
        $status = (string) ($_GET['status'] ?? '');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $per = 25;
        $offset = ($page - 1) * $per;

        $where = [];
        $params = [];

        if ($q !== '') {
            $where[] = '(e.title LIKE :q OR e.slug LIKE :q OR u.email LIKE :q)';
            $params['q'] = '%' . $q . '%';
        }
        if (in_array($status, ['active', 'ended', 'deleted'], true)) {
            $where[] = 'e.status = :status';
            $params['status'] = $status;
        }

        $sqlWhere = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);

        $count = $pdo->prepare('SELECT COUNT(*) FROM events e JOIN users u ON u.id = e.owner_id' . $sqlWhere);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $list = $pdo->prepare(
            "SELECT e.*, u.email AS owner_email,
                    (SELECT COUNT(*) FROM media m WHERE m.event_id = e.id) AS media_count,
                    (SELECT COALESCE(SUM(m.size_bytes),0) FROM media m WHERE m.event_id = e.id) AS storage
             FROM events e JOIN users u ON u.id = e.owner_id" . $sqlWhere . '
             ORDER BY e.id DESC LIMIT ' . $per . ' OFFSET ' . $offset
        );
        $list->execute($params);

        View::render('admin/events/index', [
            'pageTitle'   => 'الفعاليات — لوحة الإدارة',
            'adminActive' => 'events',
            'rows'        => $list->fetchAll(),
            'total'       => $total,
            'page'        => $page,
            'pages'       => max(1, (int) ceil($total / $per)),
            'q'           => $q,
            'status'      => $status,
        ], 'layouts/admin');
    }

    public function show(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $event = Event::find($id);

        if ($event === null) {
            $this->notFound();
            return;
        }

        $pdo = Database::connection();

        $owner = User::find((int) $event['owner_id']);
        $stats = Event::stats($id);

        $media = $pdo->query(
            "SELECT id, storage_path, status, guest_name, created_at FROM media
             WHERE event_id = $id ORDER BY id DESC LIMIT 12"
        )->fetchAll();

        $messages = $pdo->query(
            "SELECT id, guest_name, message_text, media_path, status, created_at FROM guest_messages
             WHERE event_id = $id ORDER BY id DESC LIMIT 10"
        )->fetchAll();

        $zips = $pdo->query(
            "SELECT id, status, file_size, expires_at, created_at FROM zip_requests
             WHERE event_id = $id ORDER BY id DESC LIMIT 5"
        )->fetchAll();

        View::render('admin/events/show', [
            'pageTitle'   => $event['title'] . ' — لوحة الإدارة',
            'adminActive' => 'events',
            'event'       => $event,
            'owner'       => $owner,
            'stats'       => $stats,
            'media'       => $media,
            'messages'    => $messages,
            'zips'        => $zips,
            'plans'       => Plan::all(),
            'success'     => Session::pullFlash('success'),
            'error'       => Session::pullFlash('error'),
        ], 'layouts/admin');
    }

    public function action(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $event = Event::find($id);

        if ($event === null) {
            $this->notFound();
            return;
        }

        $pdo = Database::connection();
        $action = (string) ($_POST['do'] ?? '');
        $done = null;

        switch ($action) {
            case 'toggle_upload':
                $pdo->exec('UPDATE events SET upload_enabled = 1 - upload_enabled, updated_at = NOW() WHERE id = ' . $id);
                $done = 'تم تبديل حالة الرفع.';
                break;

            case 'end':
                $pdo->exec("UPDATE events SET status = 'ended', updated_at = NOW() WHERE id = " . $id);
                $done = 'تم إنهاء الفعالية.';
                break;

            case 'activate':
                $pdo->exec("UPDATE events SET status = 'active', updated_at = NOW() WHERE id = " . $id);
                $done = 'تم تنشيط الفعالية.';
                break;

            case 'extend':
                $days = max(1, min(365, (int) ($_POST['days'] ?? 7)));
                $pdo->exec(
                    'UPDATE events SET expires_at = DATE_ADD(GREATEST(NOW(), COALESCE(expires_at, NOW())), INTERVAL ' . $days . ' DAY), updated_at = NOW() WHERE id = ' . $id
                );
                $done = 'تم تمديد الفعالية ' . $days . ' يومًا.';
                break;

            case 'activate_pass':
                \Lahdha\Services\EventLifecycle::activate($id);
                $done = 'تم تفعيل تصريح الفعالية.';
                break;

            case 'extend_grace':
                $days = max(1, min(365, (int) ($_POST['days'] ?? 30)));
                $pdo->exec(
                    'UPDATE events SET grace_until = DATE_ADD(GREATEST(NOW(), COALESCE(grace_until, NOW())), INTERVAL ' . $days . ' DAY), status = "ended", updated_at = NOW() WHERE id = ' . $id
                );
                $done = 'تم تمديد فترة التحميل ' . $days . ' يومًا.';
                break;

            case 'set_plan':
                $planId = (int) ($_POST['plan_id'] ?? 0);
                $plan = $planId > 0 ? Plan::findById($planId) : null;

                if ($plan !== null) {
                    $snapshot = Event::planSnapshot($plan);
                    $stmt = $pdo->prepare('UPDATE events SET plan_snapshot = :snap, max_uploads = :max, updated_at = NOW() WHERE id = :id');
                    $stmt->execute([
                        'snap' => json_encode($snapshot, JSON_UNESCAPED_UNICODE),
                        'max'  => (int) ($plan['max_media_per_event'] ?? 500),
                        'id'   => $id,
                    ]);
                    $done = 'تم تحديث باقة الفعالية.';
                }
                break;

            case 'transfer':
                $email = strtolower(trim((string) ($_POST['email'] ?? '')));
                $newOwner = $email === '' ? null : User::findByEmail($email);

                if ($newOwner === null) {
                    Session::flash('error', 'لا يوجد مستخدم بهذا البريد.');
                    redirect('/admin/events/' . $id);
                }

                $pdo->exec('UPDATE events SET owner_id = ' . (int) $newOwner['id'] . ', updated_at = NOW() WHERE id = ' . $id);
                $done = 'تم نقل ملكية الفعالية.';
                break;

            case 'purge':
                $confirm = trim((string) ($_POST['confirm_slug'] ?? ''));

                if ($confirm !== (string) $event['slug']) {
                    Session::flash('error', 'اكتب رابط الفعالية (slug) بدقة لتأكيد الحذف النهائي.');
                    redirect('/admin/events/' . $id);
                }

                $this->purgeFiles($id, $event);
                Event::purge($id);
                AdminAudit::log('admin.event_purged', 'event', $id, ['slug' => $event['slug'], 'title' => $event['title']]);

                Session::flash('success', 'تم حذف الفعالية وكل ملفاتها نهائيًا.');
                redirect('/admin/events');
        }

        if ($done !== null) {
            AdminAudit::log('admin.event_' . $action, 'event', $id, ['slug' => $event['slug']]);
            Session::flash('success', $done);
        }

        redirect('/admin/events/' . $id);
    }

    /** حذف كل ملفات الفعالية من التخزين قبل حذف صفوفها. */
    private function purgeFiles(int $eventId, array $event): void
    {
        $pdo = Database::connection();

        $media = $pdo->query('SELECT storage_path FROM media WHERE event_id = ' . $eventId)->fetchAll();
        foreach ($media as $row) {
            $path = (string) $row['storage_path'];
            foreach (DisplayImage::SIZES as $size) {
                @unlink(BASE_PATH . '/storage/' . DisplayImage::relativePath($path, $size));
            }
            UploadService::delete($path);
        }

        $messages = $pdo->query('SELECT media_path FROM guest_messages WHERE event_id = ' . $eventId)->fetchAll();
        foreach ($messages as $row) {
            if (!empty($row['media_path'])) {
                UploadService::delete((string) $row['media_path']);
            }
        }

        $zips = $pdo->query('SELECT file_path FROM zip_requests WHERE event_id = ' . $eventId)->fetchAll();
        foreach ($zips as $row) {
            if (!empty($row['file_path'])) {
                UploadService::delete((string) $row['file_path']);
            }
        }

        if (!empty($event['cover_image_path'])) {
            UploadService::delete((string) $event['cover_image_path']);
        }
    }

    private function notFound(): void
    {
        http_response_code(404);
        View::render('errors/404', ['pageTitle' => 'الفعالية غير موجودة'], null);
    }
}
