<?php

declare(strict_types=1);

namespace Lahdha\Controllers;

use Lahdha\Core\Database;
use Lahdha\Core\View;
use Throwable;

final class HomeController
{
    public function index(array $params = []): void
    {
        public_cache_headers(120);
        View::render('home', [
            'pageTitle' => 'لحظة — اجمع صور ضيوفك في لحظة واحدة',
            'metaDescription' => 'اجمع صور ضيوف فعاليتك عبر رابط واحد أو QR Code بجودة أصلية — جدار حي، سجل ضيوف، وأرشيف ZIP. تصريح فعالية واحد بـ 49 ر.س.',
            'plans'     => $this->getPlans(),
            'active'    => 'home',
        ]);
    }

    /**
     * فحص صحّة الموقع — لمراقبة خارجية (UptimeRobot).
     * لا يكشف أي بيانات حساسة، وغير قابل للتخزين المؤقت.
     */
    public function health(array $params = []): void
    {
        $db = false;
        $storage = is_writable(BASE_PATH . '/storage');

        try {
            Database::connection()->query('SELECT 1');
            $db = true;
        } catch (Throwable) {
            $db = false;
        }

        $ok = $db && $storage;

        json_response([
            'ok'      => $ok,
            'db'      => $db,
            'storage' => $storage,
            'time'    => date(DATE_ATOM),
        ], $ok ? 200 : 503);
    }

    public function retention(array $params = []): void
    {
        public_cache_headers(120);
        View::render('retention', [
            'pageTitle' => 'سياسة الاحتفاظ بالصور — لحظة',
            'metaDescription' => 'مدة الاحتفاظ بصور فعاليتك في لحظة: فترة رفع، فترة تحميل 30 يومًا، ثم حذف نهائي.',
            'active'    => 'retention',
            'passDays'  => \Lahdha\Services\EventLifecycle::passDays(),
            'graceDays' => \Lahdha\Services\EventLifecycle::graceDays(),
        ]);
    }

    public function terms(array $params = []): void
    {
        public_cache_headers(120);
        View::render('terms', [
            'pageTitle' => 'الشروط وإخلاء المسؤولية — لحظة',
            'metaDescription' => 'شروط استخدام منصة لحظة وإخلاء المسؤولية وحدودها والقانون الواجب التطبيق.',
            'active'    => 'terms',
            'version'   => (string) config('app.terms_version', '1.0'),
            'seller'    => [
                'name'  => \Lahdha\Services\Settings::get('site_name', 'لحظة'),
                'email' => \Lahdha\Services\Settings::get('support_email', (string) config('app.support_email', '')),
                'phone' => \Lahdha\Services\Settings::get('whatsapp', ''),
            ],
            'retentionDays' => \Lahdha\Services\EventLifecycle::graceDays(),
        ]);
    }

    public function about(array $params = []): void
    {
        public_cache_headers(120);
        View::render('about', [
            'pageTitle' => 'من نحن — لحظة',
            'metaDescription' => 'تعرّف على منصة لحظة: نجمع صور ضيوف الفعاليات بجودة أصلية مع خصوصية أولًا وشفافية كاملة في مدة الاحتفاظ.',
            'active'    => 'about',
            'seller'    => $this->sellerInfo(),
        ]);
    }

    public function privacy(array $params = []): void
    {
        public_cache_headers(120);
        View::render('privacy', [
            'pageTitle'     => 'سياسة الخصوصية — لحظة',
            'metaDescription' => 'كيف نجمع بياناتك ونستخدمها ونحميها في منصة لحظة، ومدة الاحتفاظ وحقوقك.',
            'active'        => 'privacy',
            'seller'        => $this->sellerInfo(),
            'retentionDays' => \Lahdha\Services\EventLifecycle::graceDays(),
        ]);
    }

    public function refund(array $params = []): void
    {
        public_cache_headers(120);
        View::render('refund', [
            'pageTitle' => 'سياسة الاسترجاع — لحظة',
            'metaDescription' => 'شروط استرجاع مبلغ تصريح الفعالية قبل التفعيل وبعده والحالات الاستثنائية.',
            'active'    => 'refund',
            'seller'    => $this->sellerInfo(),
        ]);
    }

    /** @return array{name: string, email: string, phone: string} */
    private function sellerInfo(): array
    {
        return [
            'name'  => \Lahdha\Services\Settings::get('site_name', 'لحظة'),
            'email' => \Lahdha\Services\Settings::get('support_email', (string) config('app.support_email', '')),
            'phone' => \Lahdha\Services\Settings::get('whatsapp', ''),
        ];
    }

    public function plans(array $params = []): void
    {
        public_cache_headers(120);
        View::render('plans', [
            'pageTitle' => 'الباقات والأسعار — لحظة',
            'metaDescription' => 'تصريح فعالية واحد بـ 49 ر.س: 1000 صورة بجودة أصلية، جدار حي، سجل ضيوف، وأرشيف ZIP مع فترة تحميل 30 يومًا.',
            'plans'     => $this->getPlans(),
            'active'    => 'plans',
        ]);
    }

    /** @return array<int, array<string, mixed>> */
    private function getPlans(): array
    {
        $cached = \Lahdha\Services\FileCache::get('plans', 60);
        if (is_array($cached) && $cached !== []) {
            return $cached;
        }

        try {
            $plans = \Lahdha\Models\Plan::all();
            if ($plans !== []) {
                \Lahdha\Services\FileCache::put('plans', $plans);

                return $plans;
            }
        } catch (Throwable) {
            // قاعدة البيانات غير جاهزة بعد — نعرض الباقات الافتراضية
        }
        return \Lahdha\Models\Plan::defaults();
    }
}
