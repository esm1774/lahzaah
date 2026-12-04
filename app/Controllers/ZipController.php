<?php

declare(strict_types=1);

namespace Lahdha\Controllers;

use Lahdha\Core\Auth;
use Lahdha\Core\Session;
use Lahdha\Core\View;
use Lahdha\Models\Event;
use Lahdha\Models\ZipRequest;
use Lahdha\Services\ActivityLogger;
use Lahdha\Services\RateLimiter;

/**
 * التحميل الجماعي ZIP — إنشاء الطلب وعرض حالته وتقديم الرابط الموقّت.
 * البناء الفعلي يتم في Cron (cron/process_zip_requests.php).
 */
final class ZipController
{
    public function index(array $params = []): void
    {
        $event = $this->ownedEvent($params);
        if ($event === null) {
            return;
        }

        $eventId = (int) $event['id'];

        View::render('events/zips', [
            'pageTitle' => 'تحميل الصور — ' . $event['title'],
            'active'    => 'events',
            'event'     => $event,
            'requests'  => ZipRequest::forEvent($eventId, 10),
            'maxGb'     => (int) config('upload.zip_max_gb', 2),
            'expiry'    => (int) config('upload.zip_expiry_hours', 24),
            'error'     => Session::pullFlash('error'),
            'success'   => Session::pullFlash('success'),
        ]);
    }

    public function request(array $params = []): void
    {
        $event = $this->ownedEvent($params);
        if ($event === null) {
            return;
        }

        $eventId = (int) $event['id'];
        $userId = (int) Auth::id();
        $ip = ActivityLogger::ip();

        if (RateLimiter::tooManyAttempts('zip.request', $ip, 5, 3600, $eventId)) {
            Session::flash('error', 'طلبت الأرشيف عدة مرات خلال ساعة — انتظر قليلًا.');
            redirect('/events/' . $eventId . '/zips');
        }

        ActivityLogger::log('zip.request', $userId, $eventId, ['result' => 'requested']);

        if (ZipRequest::active($eventId) !== null) {
            Session::flash('success', 'طلبك قيد التجهيز بالفعل — سيصلك بريد عند الجاهزية.');
            redirect('/events/' . $eventId . '/zips');
        }

        $ready = ZipRequest::ready($eventId);
        if ($ready !== null) {
            Session::flash('success', 'لديك أرشيف جاهز — استخدم رابط التحميل أدناه.');
            redirect('/events/' . $eventId . '/zips');
        }

        ZipRequest::create($eventId, $userId);

        Session::flash('success', 'تم إنشاء طلب الأرشيف — سيُجهَّز خلال دقائق ويصلك بريد عند الجاهزية.');
        redirect('/events/' . $eventId . '/zips');
    }

    /** تقديم ملف ZIP عبر رابط موقّت — مع التحقق من الملكية والصلاحية. */
    public function download(array $params = []): void
    {
        $token = (string) ($params['token'] ?? '');
        $request = ZipRequest::findByToken($token);

        if ($request === null) {
            $this->notFound();
            return;
        }

        $event = Event::findOwned((int) $request['event_id'], (int) Auth::id());

        if ($event === null) {
            http_response_code(403);
            View::render('errors/403', [
                'pageTitle' => 'غير مسموح',
                'message'   => 'هذا الرابط لا يخص حسابك.',
            ], null);
            return;
        }

        if ((string) $request['status'] !== 'ready' || empty($request['file_path'])) {
            $this->notFound();
            return;
        }

        if (!empty($request['expires_at']) && strtotime((string) $request['expires_at']) <= time()) {
            $this->expired();
            return;
        }

        $relative = (string) $request['file_path'];
        $absolute = BASE_PATH . '/storage/' . ltrim($relative, '/');

        if (!is_file($absolute)) {
            $this->notFound();
            return;
        }

        $size = (int) @filesize($absolute);
        $filename = 'lahdha-' . preg_replace('/[^a-z0-9-]/i', '', (string) $event['slug']) . '.zip';

        ActivityLogger::log('zip.download', (int) Auth::id(), (int) $event['id'], ['zip_request_id' => (int) $request['id']]);

        header('Content-Type: application/zip');
        header('Content-Length: ' . $size);
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');

        readfile($absolute);
    }

    // ─────────────────────────── أدوات ───────────────────────────

    /** @return array<string, mixed>|null */
    private function ownedEvent(array $params): ?array
    {
        $id = (int) ($params['id'] ?? 0);
        $event = $id > 0 ? Event::findOwned($id, (int) Auth::id()) : null;

        if ($event === null) {
            http_response_code(404);
            View::render('errors/404', ['pageTitle' => 'الفعالية غير موجودة'], null);
            return null;
        }

        return $event;
    }

    private function notFound(): void
    {
        http_response_code(404);
        View::render('errors/404', ['pageTitle' => 'الرابط غير صالح أو منتهي'], null);
    }

    private function expired(): void
    {
        http_response_code(410);
        View::render('errors/404', [
            'pageTitle' => 'انتهت صلاحية الرابط',
            'message'   => 'انتهت صلاحية رابط التحميل — اطلب أرشيفًا جديدًا من صفحة الفعالية.',
        ], null);
    }
}
