<?php

declare(strict_types=1);

use Lahdha\Controllers\AlbumController;
use Lahdha\Controllers\AdminAuthController;
use Lahdha\Controllers\AdminBillingController;
use Lahdha\Controllers\AdminDmarcController;
use Lahdha\Controllers\AdminDashboardController;
use Lahdha\Controllers\AdminEventsController;
use Lahdha\Controllers\AdminModerationController;
use Lahdha\Controllers\AdminUsersController;
use Lahdha\Controllers\AuthController;
use Lahdha\Controllers\DashboardController;
use Lahdha\Controllers\EventController;
use Lahdha\Controllers\GalleryController;
use Lahdha\Controllers\GuestAuthController;
use Lahdha\Controllers\GuestMessageController;
use Lahdha\Controllers\GuestMessageReviewController;
use Lahdha\Controllers\GuestUploadController;
use Lahdha\Controllers\GuestUploadsController;
use Lahdha\Controllers\HomeController;
use Lahdha\Controllers\LiveWallController;
use Lahdha\Controllers\MediaController;
use Lahdha\Controllers\MediaReviewController;
use Lahdha\Controllers\PublicEventController;
use Lahdha\Controllers\QrCardController;
use Lahdha\Controllers\CheckoutController;
use Lahdha\Controllers\CronController;
use Lahdha\Controllers\ZipController;
use Lahdha\Core\Router;
use Lahdha\Middleware\AdminMiddleware;
use Lahdha\Middleware\AuthMiddleware;
use Lahdha\Middleware\CsrfMiddleware;

// الرئيسية
Router::get('/health', [HomeController::class, 'health']);
Router::get('/retention', [HomeController::class, 'retention']);
Router::get('/terms', [HomeController::class, 'terms']);
Router::get('/about', [HomeController::class, 'about']);
Router::get('/privacy', [HomeController::class, 'privacy']);
Router::get('/refund', [HomeController::class, 'refund']);
// مشغّل المهام الخلفية عبر مفتاح سري (بديل Cron)
Router::get('/cron-zip', [CronController::class, 'zip']);
Router::get('/cron-lifecycle', [CronController::class, 'lifecycle']);
Router::get('/cron-dmarc', [CronController::class, 'dmarc']);
Router::get('/cron-backup', [CronController::class, 'backup']);
Router::get('/', [HomeController::class, 'index']);

// صفحة الباقات
Router::get('/plans', [HomeController::class, 'plans']);
Router::get('/pricing', [HomeController::class, 'plans']);

// المصادقة
Router::get('/register', [AuthController::class, 'showRegister']);
Router::post('/register', [AuthController::class, 'register'], [CsrfMiddleware::class]);

Router::get('/login', [AuthController::class, 'showLogin']);
Router::post('/login', [AuthController::class, 'login'], [CsrfMiddleware::class]);

Router::post('/logout', [AuthController::class, 'logout'], [CsrfMiddleware::class, AuthMiddleware::class]);

Router::get('/forgot-password', [AuthController::class, 'showForgot']);
Router::post('/forgot-password', [AuthController::class, 'forgot'], [CsrfMiddleware::class]);

Router::get('/reset-password', [AuthController::class, 'showReset']);
Router::post('/reset-password', [AuthController::class, 'reset'], [CsrfMiddleware::class]);

Router::get('/verify-email', [AuthController::class, 'verifyEmail']);
Router::post('/resend-verification', [AuthController::class, 'resendVerification'], [CsrfMiddleware::class, AuthMiddleware::class]);

// لوحة التحكم (محمية)
Router::get('/dashboard', [DashboardController::class, 'index'], [AuthMiddleware::class]);

// ─────────────────────── الفعاليات (محمية بالكامل) ───────────────────────
Router::get('/events', [EventController::class, 'index'], [AuthMiddleware::class]);
Router::get('/events/create', [EventController::class, 'create'], [AuthMiddleware::class]);
Router::post('/events', [EventController::class, 'store'], [CsrfMiddleware::class, AuthMiddleware::class]);

Router::get('/events/{id}', [EventController::class, 'show'], [AuthMiddleware::class]);
Router::get('/events/{id}/edit', [EventController::class, 'edit'], [AuthMiddleware::class]);
Router::post('/events/{id}/update', [EventController::class, 'update'], [CsrfMiddleware::class, AuthMiddleware::class]);
Router::post('/events/{id}/settings', [EventController::class, 'settings'], [CsrfMiddleware::class, AuthMiddleware::class]);
Router::post('/events/{id}/delete', [EventController::class, 'destroy'], [CsrfMiddleware::class, AuthMiddleware::class]);
Router::get('/events/{id}/delete', [EventController::class, 'deleteConfirm'], [AuthMiddleware::class]);
Router::post('/events/{id}/purge', [EventController::class, 'purge'], [CsrfMiddleware::class, AuthMiddleware::class]);
Router::get('/events/{id}/qr', [EventController::class, 'qr'], [AuthMiddleware::class]);
Router::get('/events/{id}/cover', [EventController::class, 'cover'], [AuthMiddleware::class]);

// التحميل الجماعي ZIP
Router::get('/events/{id}/zips', [ZipController::class, 'index'], [AuthMiddleware::class]);
Router::get('/events/{id}/qr-card', [QrCardController::class, 'show'], [AuthMiddleware::class]);

// تفعيل التصريح بالتحويل البنكي
Router::get('/events/{id}/checkout', [CheckoutController::class, 'show'], [AuthMiddleware::class]);
Router::post('/events/{id}/checkout', [CheckoutController::class, 'submit'], [CsrfMiddleware::class, AuthMiddleware::class]);
Router::get('/events/{id}/checkout/status', [CheckoutController::class, 'status'], [AuthMiddleware::class]);
Router::get('/payments/{id}/invoice', [CheckoutController::class, 'invoice'], [AuthMiddleware::class]);
Router::get('/payments/{id}/receipt', [CheckoutController::class, 'receipt'], [AuthMiddleware::class]);
Router::post('/events/{id}/zip', [ZipController::class, 'request'], [CsrfMiddleware::class, AuthMiddleware::class]);
Router::get('/downloads/{token}', [ZipController::class, 'download'], [AuthMiddleware::class]);

// ─────────────────────── ألبومات الفعالية ───────────────────────
Router::post('/events/{id}/albums', [AlbumController::class, 'store'], [CsrfMiddleware::class, AuthMiddleware::class]);
Router::post('/albums/{id}/update', [AlbumController::class, 'update'], [CsrfMiddleware::class, AuthMiddleware::class]);
Router::post('/albums/{id}/delete', [AlbumController::class, 'destroy'], [CsrfMiddleware::class, AuthMiddleware::class]);
Router::post('/albums/{id}/move', [AlbumController::class, 'move'], [CsrfMiddleware::class, AuthMiddleware::class]);

// ─────────────────────── مراجعة صور الضيوف (مالك الفعالية) ───────────────────────
Router::get('/events/{id}/media', [MediaReviewController::class, 'index'], [AuthMiddleware::class]);
Router::get('/events/{id}/media/{mediaId}/file', [MediaReviewController::class, 'file'], [AuthMiddleware::class]);
Router::post('/events/{id}/media/approve', [MediaReviewController::class, 'approve'], [CsrfMiddleware::class, AuthMiddleware::class]);
Router::post('/events/{id}/media/reject', [MediaReviewController::class, 'reject'], [CsrfMiddleware::class, AuthMiddleware::class]);
Router::post('/events/{id}/media/requeue', [MediaReviewController::class, 'requeue'], [CsrfMiddleware::class, AuthMiddleware::class]);
Router::post('/events/{id}/media/delete', [MediaReviewController::class, 'delete'], [CsrfMiddleware::class, AuthMiddleware::class]);
Router::post('/events/{id}/media/bulk', [MediaReviewController::class, 'bulk'], [CsrfMiddleware::class, AuthMiddleware::class]);
Router::post('/events/{id}/media/guest', [MediaReviewController::class, 'guest'], [CsrfMiddleware::class, AuthMiddleware::class]);
Router::post('/events/{id}/media/album', [MediaReviewController::class, 'album'], [CsrfMiddleware::class, AuthMiddleware::class]);

// ─────────────────────── مراجعة رسائل سجل الضيوف (مالك الفعالية) ───────────────────────
Router::get('/events/{id}/messages', [GuestMessageReviewController::class, 'index'], [AuthMiddleware::class]);
Router::get('/events/{id}/messages/{messageId}/audio', [GuestMessageReviewController::class, 'audio'], [AuthMiddleware::class]);
Router::post('/events/{id}/messages/approve', [GuestMessageReviewController::class, 'approve'], [CsrfMiddleware::class, AuthMiddleware::class]);
Router::post('/events/{id}/messages/reject', [GuestMessageReviewController::class, 'reject'], [CsrfMiddleware::class, AuthMiddleware::class]);
Router::post('/events/{id}/messages/requeue', [GuestMessageReviewController::class, 'requeue'], [CsrfMiddleware::class, AuthMiddleware::class]);
Router::post('/events/{id}/messages/delete', [GuestMessageReviewController::class, 'delete'], [CsrfMiddleware::class, AuthMiddleware::class]);
Router::post('/events/{id}/messages/bulk', [GuestMessageReviewController::class, 'bulk'], [CsrfMiddleware::class, AuthMiddleware::class]);
Router::post('/events/{id}/messages/guest', [GuestMessageReviewController::class, 'guest'], [CsrfMiddleware::class, AuthMiddleware::class]);

// ─────────────────────── صفحة الضيف العامة (رابط الـ QR) ───────────────────────
Router::get('/e/{slug}', [PublicEventController::class, 'show']);
Router::post('/e/{slug}/verify', [GuestUploadController::class, 'verify'], [CsrfMiddleware::class]);
Router::post('/e/{slug}/upload', [GuestUploadController::class, 'upload'], [CsrfMiddleware::class]);
Router::post('/e/{slug}/message', [GuestMessageController::class, 'store'], [CsrfMiddleware::class]);

// قائمة «صوري» للضيف — صوره هو فقط، عبر جلسته
// بوابة هوية الضيف قبل الرفع (اسم + رمز سري)
Router::post('/e/{slug}/start', [GuestAuthController::class, 'login'], [CsrfMiddleware::class]);
Router::post('/e/{slug}/switch', [GuestAuthController::class, 'logout'], [CsrfMiddleware::class]);

Router::get('/e/{slug}/my-uploads', [GuestUploadsController::class, 'index']);
Router::get('/e/{slug}/media/{mediaId}/file', [GuestUploadsController::class, 'file']);
Router::get('/e/{slug}/media/{mediaId}/{width}.jpg', [GuestUploadsController::class, 'display']);
Router::post('/e/{slug}/media/{mediaId}/delete', [GuestUploadsController::class, 'destroy'], [CsrfMiddleware::class]);

// تقديم الوسائط المقبولة (لا يُكشف مسار التخزين الحقيقي)
Router::get('/media/{id}', [MediaController::class, 'show']);
Router::get('/media/{id}/{width}.jpg', [MediaController::class, 'display']);

// ─────────────────────── المعرض العام (عام) ───────────────────────
Router::get('/gallery/{slug}', [GalleryController::class, 'show']);

// ─────────────────────── الجدار الحي (عام + رمز دخول) ───────────────────────
Router::get('/wall/{slug}', [LiveWallController::class, 'show']);
Router::post('/wall/{slug}/verify', [LiveWallController::class, 'verify'], [CsrfMiddleware::class]);
Router::get('/wall/{slug}/stream', [LiveWallController::class, 'stream']);
Router::get('/wall/{slug}/feed', [LiveWallController::class, 'feed']);

// ─────────────────────────── لوحة السوبر أدمن ───────────────────────────
Router::get('/admin/login', [AdminAuthController::class, 'loginForm']);
Router::post('/admin/login', [AdminAuthController::class, 'login'], [CsrfMiddleware::class]);
Router::get('/admin/2fa', [AdminAuthController::class, 'twoFactorForm']);
Router::post('/admin/2fa', [AdminAuthController::class, 'twoFactorVerify'], [CsrfMiddleware::class]);
Router::post('/admin/logout', [AdminAuthController::class, 'logout'], [CsrfMiddleware::class]);

Router::get('/admin', [AdminDashboardController::class, 'dashboard'], [AdminMiddleware::class]);
Router::get('/admin/audit', [AdminDashboardController::class, 'audit'], [AdminMiddleware::class]);
Router::get('/admin/dmarc', [AdminDmarcController::class, 'index'], [AdminMiddleware::class]);
Router::post('/admin/dmarc/fetch', [AdminDmarcController::class, 'fetch'], [CsrfMiddleware::class, AdminMiddleware::class]);
Router::post('/admin/dmarc/upload', [AdminDmarcController::class, 'upload'], [CsrfMiddleware::class, AdminMiddleware::class]);
Router::get('/admin/dmarc/{id}', [AdminDmarcController::class, 'show'], [AdminMiddleware::class]);
Router::get('/admin/settings', [AdminDashboardController::class, 'settings'], [AdminMiddleware::class]);
Router::post('/admin/settings', [AdminDashboardController::class, 'saveSettings'], [CsrfMiddleware::class, AdminMiddleware::class]);
Router::post('/admin/mail-test', [AdminDashboardController::class, 'testMail'], [CsrfMiddleware::class, AdminMiddleware::class]);
Router::post('/admin/whatsapp-test', [AdminDashboardController::class, 'testWhatsApp'], [CsrfMiddleware::class, AdminMiddleware::class]);
Router::get('/admin/password', [AdminAuthController::class, 'passwordForm'], [AdminMiddleware::class]);
Router::post('/admin/password', [AdminAuthController::class, 'password'], [CsrfMiddleware::class, AdminMiddleware::class]);

Router::get('/admin/users', [AdminUsersController::class, 'index'], [AdminMiddleware::class]);
Router::get('/admin/users/{id}', [AdminUsersController::class, 'show'], [AdminMiddleware::class]);
Router::post('/admin/users/{id}/action', [AdminUsersController::class, 'action'], [CsrfMiddleware::class, AdminMiddleware::class]);
Router::post('/admin/users/{id}/impersonate', [AdminUsersController::class, 'impersonate'], [CsrfMiddleware::class, AdminMiddleware::class]);
Router::post('/admin/impersonate/stop', [AdminUsersController::class, 'stopImpersonate'], [CsrfMiddleware::class, AdminMiddleware::class]);

Router::get('/admin/events', [AdminEventsController::class, 'index'], [AdminMiddleware::class]);
Router::get('/admin/events/{id}', [AdminEventsController::class, 'show'], [AdminMiddleware::class]);
Router::post('/admin/events/{id}/action', [AdminEventsController::class, 'action'], [CsrfMiddleware::class, AdminMiddleware::class]);

Router::get('/admin/moderation', [AdminModerationController::class, 'index'], [AdminMiddleware::class]);
Router::post('/admin/moderation/media', [AdminModerationController::class, 'mediaAction'], [CsrfMiddleware::class, AdminMiddleware::class]);
Router::post('/admin/moderation/messages', [AdminModerationController::class, 'messageAction'], [CsrfMiddleware::class, AdminMiddleware::class]);
Router::get('/admin/media/{id}/file', [AdminModerationController::class, 'mediaFile'], [AdminMiddleware::class]);
Router::get('/admin/messages/{id}/audio', [AdminModerationController::class, 'messageAudio'], [AdminMiddleware::class]);

Router::get('/admin/plans', [AdminBillingController::class, 'plans'], [AdminMiddleware::class]);
Router::post('/admin/plans/save', [AdminBillingController::class, 'savePlan'], [CsrfMiddleware::class, AdminMiddleware::class]);
Router::get('/admin/payments', [AdminBillingController::class, 'payments'], [AdminMiddleware::class]);
Router::post('/admin/payments/add', [AdminBillingController::class, 'addPayment'], [CsrfMiddleware::class, AdminMiddleware::class]);
Router::post('/admin/payments/status', [AdminBillingController::class, 'paymentStatus'], [CsrfMiddleware::class, AdminMiddleware::class]);
Router::post('/admin/payments/{id}/approve', [AdminBillingController::class, 'approve'], [CsrfMiddleware::class, AdminMiddleware::class]);
Router::post('/admin/payments/{id}/reject', [AdminBillingController::class, 'reject'], [CsrfMiddleware::class, AdminMiddleware::class]);
Router::get('/admin/payments/{id}/receipt', [AdminBillingController::class, 'receipt'], [AdminMiddleware::class]);
