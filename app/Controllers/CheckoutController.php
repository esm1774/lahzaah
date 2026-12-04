<?php

declare(strict_types=1);

namespace Lahdha\Controllers;

use Lahdha\Core\Auth;
use Lahdha\Core\Session;
use Lahdha\Core\View;
use Lahdha\Models\Event;
use Lahdha\Models\Payment;
use Lahdha\Models\Plan;
use Lahdha\Services\ActivityLogger;
use Lahdha\Services\EventLifecycle;
use Lahdha\Services\MailService;
use Lahdha\Services\RateLimiter;
use Lahdha\Services\Settings;
use Lahdha\Services\UploadService;

/**
 * الدفع بالتحويل البنكي: إنشاء طلب، رفع إيصال، حالة الطلب، وفاتورة بسيطة.
 */
final class CheckoutController
{
    public function show(array $params = []): void
    {
        $event = $this->ownedEvent($params);
        if ($event === null) {
            return;
        }

        $plan = Plan::find('pass');

        if ($plan === null) {
            $this->renderError('باقة التصريح غير متاحة حاليًا.', 503);
            return;
        }

        $state = EventLifecycle::state($event);

        if ($state === 'active' || $state === 'grace') {
            Session::flash('success', 'التصريح مفعّل بالفعل لهذه الفعالية.');
            redirect('/events/' . (int) $event['id']);
        }

        $payment = Payment::pendingForEvent((int) $event['id'], (int) Auth::id())
            ?? Payment::createPending((int) $event['id'], (int) Auth::id(), (int) $plan['id'], (float) $plan['price']);

        $this->renderCheckout($event, $plan, $payment);
    }

    public function submit(array $params = []): void
    {
        $event = $this->ownedEvent($params);
        if ($event === null) {
            return;
        }

        $eventId = (int) $event['id'];
        $userId = (int) Auth::id();
        $ip = ActivityLogger::ip();

        if (RateLimiter::tooManyAttempts('checkout.submit', $ip, 6, 3600, $eventId)) {
            Session::flash('error', 'محاولات كثيرة — انتظر قليلًا.');
            redirect('/events/' . $eventId . '/checkout');
        }

        $plan = Plan::find('pass');
        $payment = Payment::pendingForEvent($eventId, $userId);

        if ($plan === null || $payment === null) {
            Session::flash('error', 'انتهت مهلة الطلب — ابدأ طلبًا جديدًا.');
            redirect('/events/' . $eventId . '/checkout');
        }

        if (!isset($_POST['terms_accepted'])) {
            Session::flash('error', 'يجب الموافقة على الشروط وإخلاء المسؤولية قبل إرسال الطلب.');
            redirect('/events/' . $eventId . '/checkout');
        }

        $customerPhone = preg_replace('/[^0-9+]/', '', (string) ($_POST['whatsapp_phone'] ?? '')) ?? '';
        if ($customerPhone !== '' && (strlen($customerPhone) < 9 || strlen($customerPhone) > 16)) {
            Session::flash('error', 'رقم واتساب غير صالح.');
            redirect('/events/' . $eventId . '/checkout');
        }

        $transactionRef = trim((string) ($_POST['transaction_ref'] ?? ''));

        if (mb_strlen($transactionRef) < 3 || mb_strlen($transactionRef) > 120) {
            Session::flash('error', 'أدخل رقم عملية التحويل (3–120 حرفًا).');
            redirect('/events/' . $eventId . '/checkout');
        }

        if (!isset($_FILES['receipt']) || (int) ($_FILES['receipt']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            Session::flash('error', 'رفع صورة الإيصال إلزامي.');
            redirect('/events/' . $eventId . '/checkout');
        }

        $maxMb = (int) config('upload.max_receipt_mb', 5);
        $folder = trim((string) config('upload.receipts', 'receipts'), '/') . '/' . $eventId;
        $stored = UploadService::storeReceipt($_FILES['receipt'], $folder, $maxMb);

        if (!$stored['ok']) {
            Session::flash('error', (string) $stored['error']);
            redirect('/events/' . $eventId . '/checkout');
        }

        // منع تكرار نفس الإيصال
        $hash = (string) ($stored['hash'] ?? '');
        if ($hash !== '') {
            $check = \Lahdha\Core\Database::connection()->prepare(
                'SELECT 1 FROM payments WHERE receipt_hash = :h AND id <> :id LIMIT 1'
            );
            $check->execute(['h' => $hash, 'id' => (int) $payment['id']]);

            if ($check->fetchColumn() !== false) {
                UploadService::delete((string) $stored['path']);
                Session::flash('error', 'هذا الإيصال مستخدم في طلب آخر — ارفع إيصال التحويل الخاص بهذه الفعالية.');
                redirect('/events/' . $eventId . '/checkout');
            }
        }

        try {
            Payment::attachReceipt(
                (int) $payment['id'],
                (string) $stored['path'],
                $hash,
                $transactionRef,
                (string) config('app.terms_version', '1.0'),
                $ip,
                $customerPhone !== '' ? $customerPhone : null
            );
        } catch (\Throwable $e) {
            UploadService::delete((string) $stored['path']);
            error_log('checkout attach: ' . $e->getMessage());
            Session::flash('error', 'تعذّر حفظ الطلب — حاول مجددًا.');
            redirect('/events/' . $eventId . '/checkout');
        }

        ActivityLogger::log('checkout.submitted', $userId, $eventId, [
            'payment_id' => (int) $payment['id'],
            'reference'  => (string) $payment['reference_code'],
        ]);

        $body = '<div dir="rtl" style="font-family:Tahoma,Arial,sans-serif;padding:20px">'
            . '<h2 style="color:#9f264b">استلمنا طلب تفعيل التصريح</h2>'
            . '<p>فعالية: <strong>' . e((string) $event['title']) . '</strong></p>'
            . '<p>الرمز المرجعي: <strong>' . e((string) $payment['reference_code']) . '</strong></p>'
            . '<p>سيتم التحقق من التحويل وتفعيل التصريح خلال ساعات العمل. ستصلك رسالة عند التفعيل.</p></div>';

        MailService::send((string) (Auth::user()['email'] ?? ''), 'استلمنا طلبك — بانتظار التحقق', $body);

        // إشعار الإدارة بطلب جديد للمراجعة (settings ثم القيمة الافتراضية من .env)
        $notify = Settings::get('notify_email', (string) config('app.notify_email', ''));

        if ($notify !== '') {
            $adminBody = '<div dir="rtl" style="font-family:Tahoma,Arial,sans-serif;padding:20px">'
                . '<h2 style="color:#bf3560">طلب تفعيل جديد بانتظار المراجعة</h2>'
                . '<p>الفعالية: <strong>' . e((string) $event['title']) . '</strong></p>'
                . '<p>المستخدم: <span dir="ltr">' . e((string) (Auth::user()['email'] ?? '')) . '</span></p>'
                . '<p>المبلغ: <strong>' . e((string) $payment['amount']) . ' ر.س</strong> — المرجع: <strong>' . e((string) $payment['reference_code']) . '</strong></p>'
                . '<p>رقم العملية: <span dir="ltr">' . e($transactionRef) . '</span></p>'
                . '<p style="margin:24px 0"><a href="' . e(absolute_url('/admin/payments')) . '" style="background:#bf3560;color:#fff;padding:12px 28px;border-radius:10px;text-decoration:none;font-weight:bold">مراجعة الطلب</a></p>'
                . '</div>';

            MailService::send($notify, 'طلب تفعيل جديد — ' . (string) $event['title'], $adminBody);
        }

        // إشعار واتساب للإدارة
        $waAdmin = \Lahdha\Services\WhatsApp::adminNumber();
        if ($waAdmin !== '') {
            \Lahdha\Services\WhatsApp::send(
                $waAdmin,
                'طلب تفعيل جديد — ' . (string) $event['title']
                . '\nالمبلغ: ' . (string) $payment['amount'] . ' ر.س'
                . '\nالمرجع: ' . (string) $payment['reference_code']
                . '\nرقم العملية: ' . $transactionRef
                . '\nالمراجعة: ' . absolute_url('/admin/payments'),
                'admin'
            );
        }

        Session::flash('success', 'تم استلام طلبك — سيُفعَّل التصريح بعد التحقق من التحويل.');
        redirect('/events/' . $eventId . '/checkout/status');
    }

    public function status(array $params = []): void
    {
        $event = $this->ownedEvent($params);
        if ($event === null) {
            return;
        }

        $eventId = (int) $event['id'];
        $payments = Payment::forEvent($eventId, 5);
        $latest = $payments[0] ?? null;

        View::render('events/checkout_status', [
            'pageTitle' => 'حالة التفعيل — ' . $event['title'],
            'active'    => 'events',
            'event'     => $event,
            'payments'  => $payments,
            'latest'    => $latest,
            'success'   => Session::pullFlash('success'),
            'error'     => Session::pullFlash('error'),
        ]);
    }

    public function invoice(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $payment = Payment::findForOwner($id, (int) Auth::id());

        if ($payment === null) {
            http_response_code(404);
            View::render('errors/404', ['pageTitle' => 'الفاتورة غير موجودة'], null);
            return;
        }

        if ((string) $payment['status'] !== 'paid') {
            http_response_code(403);
            View::render('errors/403', ['pageTitle' => 'الفاتورة غير متاحة', 'message' => 'الفاتورة تُصدر بعد تأكيد الدفع.'], null);
            return;
        }

        $event = Event::find((int) $payment['event_id']);
        $plan = Plan::findById((int) $payment['plan_id']);

        View::render('payments/invoice', [
            'pageTitle' => 'فاتورة ' . (string) $payment['invoice_number'],
            'payment'   => $payment,
            'event'     => $event,
            'plan'      => $plan,
            'seller'    => [
                'name'    => Settings::get('site_name', 'لحظة'),
                'email'   => Settings::get('support_email', (string) config('app.support_email', '')),
                'phone'   => Settings::get('support_phone', ''),
            ],
            'buyer'     => Auth::user(),
        ], null);
    }

    public function receipt(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $payment = Payment::findForOwner($id, (int) Auth::id());

        if ($payment === null || empty($payment['receipt_path'])) {
            http_response_code(404);
            return;
        }

        $absolute = UploadService::absolutePath((string) $payment['receipt_path']);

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

    // ─────────────────────────── أدوات ───────────────────────────

    private function renderCheckout(array $event, array $plan, array $payment): void
    {
        View::render('events/checkout', [
            'pageTitle' => 'تفعيل التصريح — ' . $event['title'],
            'active'    => 'events',
            'event'     => $event,
            'plan'      => $plan,
            'payment'   => $payment,
            'bank'      => [
                'name'        => Settings::get('bank_name', 'STC Bank'),
                'beneficiary' => Settings::get('bank_beneficiary', ''),
                'iban'        => Settings::get('bank_iban', ''),
                'stc_phone'   => Settings::get('stc_phone', '0507949591'),
                'whatsapp'    => Settings::get('whatsapp', '0507949591'),
                'support'     => Settings::get('support_phone', ''),
            ],
            'maxMb'     => (int) config('upload.max_receipt_mb', 5),
            'success'   => Session::pullFlash('success'),
            'error'     => Session::pullFlash('error'),
        ]);
    }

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

        if (EventLifecycle::state($event) === 'purged') {
            $this->renderError('انتهت مدة الاحتفاظ بهذه الفعالية.', 410);
            return null;
        }

        return $event;
    }

    private function renderError(string $message, int $status): void
    {
        http_response_code($status);
        View::render('errors/404', ['pageTitle' => 'غير متاح', 'message' => $message], null);
    }
}
