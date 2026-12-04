<?php

declare(strict_types=1);

namespace Lahdha\Controllers;

use Lahdha\Core\Database;
use Lahdha\Core\Session;
use Lahdha\Core\View;
use Lahdha\Models\Event;
use Lahdha\Models\Plan;
use Lahdha\Models\User;
use Lahdha\Models\Payment;
use Lahdha\Services\AdminAudit;
use Lahdha\Services\MailService;

/** إدارة الباقات والمدفوعات (تفعيل يدوي + تسجيل دفعات). */
final class AdminBillingController
{
    public function plans(): void
    {
        View::render('admin/plans', [
            'pageTitle'   => 'الباقات — لوحة الإدارة',
            'adminActive' => 'plans',
            'plans'       => Plan::all(),
            'success'     => Session::pullFlash('success'),
            'error'       => Session::pullFlash('error'),
        ], 'layouts/admin');
    }

    public function savePlan(): void
    {
        $pdo = Database::connection();
        $id = (int) ($_POST['id'] ?? 0);

        $data = [
            'code'                => preg_replace('/[^a-z0-9_]/', '', strtolower(trim((string) ($_POST['code'] ?? '')))) ?: 'plan',
            'name_ar'             => mb_substr(trim((string) ($_POST['name_ar'] ?? '')), 0, 100),
            'price'               => number_format(max(0, (float) ($_POST['price'] ?? 0)), 2, '.', ''),
            'billing'             => ($_POST['billing'] ?? 'once') === 'monthly' ? 'monthly' : 'once',
            'max_events'          => max(1, (int) ($_POST['max_events'] ?? 1)),
            'max_media_per_event' => max(1, (int) ($_POST['max_media_per_event'] ?? 500)),
            'allow_video'         => isset($_POST['allow_video']) ? 1 : 0,
            'max_video_seconds'   => max(0, (int) ($_POST['max_video_seconds'] ?? 0)),
            'allow_guestbook'     => isset($_POST['allow_guestbook']) ? 1 : 0,
            'allow_live_wall'     => isset($_POST['allow_live_wall']) ? 1 : 0,
            'storage_quota_gb'    => max(1, (int) ($_POST['storage_quota_gb'] ?? 1)),
            'is_active'           => isset($_POST['is_active']) ? 1 : 0,
        ];

        if ($data['name_ar'] === '') {
            Session::flash('error', 'اسم الباقة مطلوب.');
            \Lahdha\Services\FileCache::forget('plans');

        redirect('/admin/plans');
        }

        if ($id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE plans SET code = :code, name_ar = :name, price = :price, billing = :billing,
                 max_events = :max_events, max_media_per_event = :max_media, allow_video = :video,
                 max_video_seconds = :vsec, allow_guestbook = :gb, allow_live_wall = :wall,
                 storage_quota_gb = :quota, is_active = :active, updated_at = NOW() WHERE id = :id'
            );
            $stmt->execute([
                'code' => $data['code'], 'name' => $data['name_ar'], 'price' => $data['price'],
                'billing' => $data['billing'], 'max_events' => $data['max_events'],
                'max_media' => $data['max_media_per_event'], 'video' => $data['allow_video'],
                'vsec' => $data['max_video_seconds'], 'gb' => $data['allow_guestbook'],
                'wall' => $data['allow_live_wall'], 'quota' => $data['storage_quota_gb'],
                'active' => $data['is_active'], 'id' => $id,
            ]);
            AdminAudit::log('admin.plan_updated', 'plan', $id, $data);
            Session::flash('success', 'تم تحديث الباقة.');
        } else {
            $exists = Plan::find($data['code']);
            if ($exists !== null) {
                Session::flash('error', 'رمز الباقة مستخدم مسبقًا.');
                redirect('/admin/plans');
            }

            $stmt = $pdo->prepare(
                'INSERT INTO plans (code, name_ar, price, billing, max_events, max_media_per_event,
                 allow_video, max_video_seconds, allow_guestbook, allow_live_wall, storage_quota_gb, is_active, created_at, updated_at)
                 VALUES (:code, :name, :price, :billing, :max_events, :max_media, :video, :vsec, :gb, :wall, :quota, :active, NOW(), NOW())'
            );
            $stmt->execute([
                'code' => $data['code'], 'name' => $data['name_ar'], 'price' => $data['price'],
                'billing' => $data['billing'], 'max_events' => $data['max_events'],
                'max_media' => $data['max_media_per_event'], 'video' => $data['allow_video'],
                'vsec' => $data['max_video_seconds'], 'gb' => $data['allow_guestbook'],
                'wall' => $data['allow_live_wall'], 'quota' => $data['storage_quota_gb'],
                'active' => $data['is_active'],
            ]);
            AdminAudit::log('admin.plan_created', 'plan', (int) $pdo->lastInsertId(), $data);
            Session::flash('success', 'تم إنشاء الباقة.');
        }

        redirect('/admin/plans');
    }

    public function payments(): void
    {
        $pdo = Database::connection();

        $rows = $pdo->query(
            "SELECT p.*, u.email, pl.name_ar AS plan_name, e.title AS event_title
             FROM payments p
             JOIN users u ON u.id = p.user_id
             LEFT JOIN plans pl ON pl.id = p.plan_id
             LEFT JOIN events e ON e.id = p.event_id
             ORDER BY p.id DESC LIMIT 100"
        )->fetchAll();

        $revenue = (float) $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'paid'")->fetchColumn();
        $pending = (int) $pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'pending'")->fetchColumn();
        $thisMonth = (float) $pdo->query(
            "SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'paid' AND created_at >= DATE_FORMAT(NOW(), '%Y-%m-01')"
        )->fetchColumn();

        View::render('admin/payments', [
            'pageTitle'   => 'المدفوعات — لوحة الإدارة',
            'adminActive' => 'payments',
            'rows'        => $rows,
            'plans'       => Plan::all(),
            'revenue'     => $revenue,
            'pending'     => $pending,
            'thisMonth'   => $thisMonth,
            'success'     => Session::pullFlash('success'),
            'error'       => Session::pullFlash('error'),
        ], 'layouts/admin');
    }

    public function addPayment(): void
    {
        $pdo = Database::connection();

        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $user = User::findByEmail($email);
        $plan = Plan::findById((int) ($_POST['plan_id'] ?? 0));
        $amount = max(0, (float) ($_POST['amount'] ?? 0));
        $status = in_array($_POST['status'] ?? '', ['pending', 'paid', 'failed', 'refunded'], true)
            ? (string) $_POST['status'] : 'pending';
        $eventSlug = trim((string) ($_POST['event_slug'] ?? ''));
        $provider = mb_substr(trim((string) ($_POST['provider'] ?? 'manual')), 0, 50) ?: 'manual';

        if ($user === null || $plan === null) {
            Session::flash('error', 'تحقق من بريد المستخدم والباقة.');
            redirect('/admin/payments');
        }

        $eventId = null;
        if ($eventSlug !== '') {
            $event = Event::findBySlug($eventSlug);
            if ($event === null || (int) $event['owner_id'] !== (int) $user['id']) {
                Session::flash('error', 'رابط الفعالية غير صحيح أو لا يملكها هذا المستخدم.');
                redirect('/admin/payments');
            }
            $eventId = (int) $event['id'];
        }

        $stmt = $pdo->prepare(
            "INSERT INTO payments (user_id, event_id, plan_id, amount, currency, provider, provider_ref, status, notes, paid_at, created_at)
             VALUES (:user, :event, :plan, :amount, 'SAR', :provider, :ref, :status, :notes, :paid_at, NOW())"
        );
        $stmt->execute([
            'user' => (int) $user['id'], 'event' => $eventId, 'plan' => (int) $plan['id'],
            'amount' => $amount, 'provider' => $provider,
            'ref' => mb_substr(trim((string) ($_POST['provider_ref'] ?? '')), 0, 255) ?: null,
            'status' => $status,
            'notes' => mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 255) ?: null,
            'paid_at' => $status === 'paid' ? date('Y-m-d H:i:s') : null,
        ]);

        $paymentId = (int) $pdo->lastInsertId();

        if ($status === 'paid') {
            $this->applyEntitlement($paymentId);
        }

        AdminAudit::log('admin.payment_added', 'payment', $paymentId, [
            'user' => $email, 'plan' => $plan['code'], 'amount' => $amount, 'status' => $status,
        ]);

        Session::flash('success', 'تم تسجيل الدفعة.');
        redirect('/admin/payments');
    }

    public function paymentStatus(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        $status = (string) ($_POST['status'] ?? '');

        if (!in_array($status, ['pending', 'paid', 'failed', 'refunded'], true)) {
            redirect('/admin/payments');
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE payments SET status = :status, paid_at = :paid WHERE id = :id');
        $stmt->execute([
            'status' => $status,
            'paid'   => $status === 'paid' ? date('Y-m-d H:i:s') : null,
            'id'     => $id,
        ]);

        if ($status === 'paid') {
            $this->applyEntitlement($id);
        }

        AdminAudit::log('admin.payment_' . $status, 'payment', $id);

        Session::flash('success', 'تم تحديث حالة الدفعة.');
        redirect('/admin/payments');
    }

    public function approve(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $payment = Payment::find($id);

        if ($payment === null || (string) $payment['status'] !== 'pending') {
            Session::flash('error', 'الدفعة غير قابلة للاعتماد.');
            redirect('/admin/payments');
        }

        Payment::markPaid($id, (int) Session::get('admin_id'));
        $this->applyEntitlement($id);

        AdminAudit::log('admin.payment_approved', 'payment', $id, ['user_id' => (int) $payment['user_id']]);

        $owner = \Lahdha\Models\User::find((int) $payment['user_id']);
        if ($owner !== null && !empty($owner['email'])) {
            $invoice = absolute_url('/payments/' . $id . '/invoice');
            $body = '<div dir="rtl" style="font-family:Tahoma,Arial,sans-serif;padding:20px">'
                . '<h2 style="color:#15803d">تم تفعيل تصريحك</h2>'
                . '<p>تم التحقق من تحويلك وتفعيل فعاليتك.</p>'
                . '<p><a href="' . e($invoice) . '" style="background:#bf3560;color:#fff;padding:12px 28px;border-radius:10px;text-decoration:none;font-weight:bold">عرض الفاتورة</a></p>'
                . '</div>';
            MailService::send((string) $owner['email'], 'تم تفعيل تصريح فعاليتك — لحظة', $body);
        }

        if (!empty($payment['customer_phone'])) {
            \Lahdha\Services\WhatsApp::send(
                (string) $payment['customer_phone'],
                'تم تفعيل تصريح فعاليتك في لحظة ✅'
                . '\nالفاتورة: ' . absolute_url('/payments/' . $id . '/invoice'),
                'customer'
            );
        }

        Session::flash('success', 'تم اعتماد الدفعة وتفعيل التصريح.');
        redirect('/admin/payments');
    }

    public function reject(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $payment = Payment::find($id);
        $note = trim((string) ($_POST['review_note'] ?? ''));

        if ($payment === null || (string) $payment['status'] !== 'pending') {
            Session::flash('error', 'الدفعة غير قابلة للرفض.');
            redirect('/admin/payments');
        }

        if ($note === '') {
            Session::flash('error', 'اكتب سبب الرفض ليظهر للعميل.');
            redirect('/admin/payments');
        }

        Payment::reject($id, (int) Session::get('admin_id'), $note);
        AdminAudit::log('admin.payment_rejected', 'payment', $id, ['note' => $note]);

        $owner = \Lahdha\Models\User::find((int) $payment['user_id']);
        if ($owner !== null && !empty($owner['email'])) {
            $body = '<div dir="rtl" style="font-family:Tahoma,Arial,sans-serif;padding:20px">'
                . '<h2 style="color:#b91c1c">تعذّر التحقق من التحويل</h2>'
                . '<p>السبب: ' . e($note) . '</p>'
                . '<p>يمكنك رفع إيصال جديد أو التواصل مع الدعم.</p></div>';
            MailService::send((string) $owner['email'], 'لم نتمكن من التحقق من التحويل — لحظة', $body);
        }

        if (!empty($payment['customer_phone'])) {
            \Lahdha\Services\WhatsApp::send(
                (string) $payment['customer_phone'],
                'تعذّر التحقق من التحويل: ' . $note . '\nيمكنك رفع إيصال جديد من صفحة الفعالية.',
                'customer'
            );
        }

        Session::flash('success', 'تم رفض الطلب وإبلاغ العميل.');
        redirect('/admin/payments');
    }

    public function receipt(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $payment = Payment::find($id);

        if ($payment === null || empty($payment['receipt_path'])) {
            http_response_code(404);
            return;
        }

        $absolute = \Lahdha\Services\UploadService::absolutePath((string) $payment['receipt_path']);

        if (!is_file($absolute)) {
            http_response_code(404);
            return;
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        header('Content-Type: ' . (string) $finfo->file($absolute));
        header('Content-Length: ' . (int) @filesize($absolute));
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');

        readfile($absolute);
    }

    /** منح المستخدم الباقة (والباقة اللحظية للفعالية إن وُجدت). */
    private function applyEntitlement(int $paymentId): void
    {
        $pdo = Database::connection();

        $stmt = $pdo->prepare('SELECT * FROM payments WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $paymentId]);
        $payment = $stmt->fetch();

        if ($payment === false) {
            return;
        }

        $plan = Plan::findById((int) $payment['plan_id']);

        if ($plan === null) {
            return;
        }

        $pdo->prepare('UPDATE users SET plan_id = :plan, updated_at = NOW() WHERE id = :id')
            ->execute(['plan' => (int) $plan['id'], 'id' => (int) $payment['user_id']]);

        if (!empty($payment['event_id'])) {
            $snapshot = Event::planSnapshot($plan);
            $pdo->prepare('UPDATE events SET plan_snapshot = :snap, max_uploads = :max, updated_at = NOW() WHERE id = :id')
                ->execute([
                    'snap' => json_encode($snapshot, JSON_UNESCAPED_UNICODE),
                    'max'  => (int) ($plan['max_media_per_event'] ?? 500),
                    'id'   => (int) $payment['event_id'],
                ]);

            if ((string) $plan['code'] === 'pass') {
                \Lahdha\Services\EventLifecycle::activate((int) $payment['event_id']);
            }
        }
    }
}
