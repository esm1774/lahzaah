<?php

declare(strict_types=1);

namespace Lahdha\Controllers;

use Lahdha\Core\View;
use Lahdha\Models\Album;
use Lahdha\Models\Event;
use Lahdha\Models\GuestMessage;
use Lahdha\Models\Media;
use Lahdha\Services\ActivityLogger;
use Lahdha\Services\RateLimiter;

/**
 * المعرض العام للفعالية (/gallery/{slug}).
 *
 * يعرض الصور المقبولة (approved) فقط — الصور المعلّقة أو المرفوضة أو المحذوفة
 * لا تظهر للعامة إطلاقًا، والملفات تُقدَّم عبر /media/{id} (لا يُكشف مسار التخزين).
 */
final class GalleryController
{
    /** نافذة تحديد المحاولات (بالثواني). */
    private const WINDOW = 60;

    public function show(array $params = []): void
    {
        $slug = (string) ($params['slug'] ?? '');
        $event = $slug === '' ? null : Event::findBySlug($slug);

        if ($event === null || (string) $event['status'] === 'deleted') {
            http_response_code(404);
            View::render('errors/404', ['pageTitle' => 'المعرض غير موجود'], null);
            return;
        }

        if (!\Lahdha\Services\EventLifecycle::isViewable($event)) {
            http_response_code(410);
            View::render('errors/410', [
                'pageTitle' => 'انتهت مدة الاحتفاظ — لحظة',
                'message'   => 'انتهت فترة احتفاظ المضيف بصور هذه الفعالية وتم حذفها.',
            ], null);
            return;
        }

        $eventId = (int) $event['id'];
        public_cache_headers(60);
        $ip = ActivityLogger::ip();

        // حدّ المحاولات على صفحات العرض العام
        $maxViews = (int) config('app.public.gallery_rate_limit', 120);
        if (RateLimiter::tooManyAttempts('gallery.view', $ip, $maxViews, self::WINDOW, $eventId)) {
            ActivityLogger::log('gallery.view', null, $eventId, ['result' => 'rate_limited']);

            http_response_code(429);
            View::render('errors/429', [
                'pageTitle' => 'محاولات كثيرة — لحظة',
            ], null);
            return;
        }

        ActivityLogger::logThrottled('gallery.view', $eventId, 30, ['result' => 'ok']);

        // الألبوم المختار — يجب أن يكون تابعًا للفعالية نفسها
        $albums = Album::forEvent($eventId);
        $albumId = $this->resolveAlbumId($albums, $_GET['album'] ?? null);

        $pageSize = max(6, (int) config('app.public.gallery_page_size', 48));
        $total = Media::approvedCount($eventId, $albumId);
        $pages = max(1, (int) ceil($total / $pageSize));
        $page = (int) ($_GET['page'] ?? 1);
        $page = $page < 1 ? 1 : min($page, $pages);

        $media = Media::approvedList($eventId, $pageSize, ($page - 1) * $pageSize, $albumId);

        $guestbookEnabled = (int) $event['guestbook_enabled'] === 1;
        $messages = $guestbookEnabled ? GuestMessage::approvedForEvent($eventId, 12) : [];

        View::render('gallery/index', [
            'pageTitle'  => (string) $event['title'] . ' — معرض لحظة',
            'active'     => '',
            'event'      => $event,
            'albums'     => $albums,
            'albumId'    => $albumId,
            'media'      => $media,
            'total'      => $total,
            'page'       => $page,
            'pages'      => $pages,
            'pageSize'   => $pageSize,
            'wallUrl'    => (int) $event['live_wall_enabled'] === 1
                ? url('/wall/' . $event['slug'])
                : null,
            'uploadUrl'  => url('/e/' . $event['slug']),
            'messages'   => $messages,
            'guestbookEnabled' => $guestbookEnabled,
            'scripts'    => ['gallery.js'],
        ]);
    }

    /**
     * يتحقق أن الألبوم المطلوب موجود فعلًا ضمن ألبومات الفعالية.
     *
     * @param array<int, array<string, mixed>> $albums
     */
    private function resolveAlbumId(array $albums, mixed $raw): ?int
    {
        if ($raw === null || $raw === '' || !is_numeric($raw)) {
            return null;
        }

        $albumId = (int) $raw;
        if ($albumId <= 0) {
            return null;
        }

        foreach ($albums as $album) {
            if ((int) $album['id'] === $albumId) {
                return $albumId;
            }
        }

        return null;
    }
}
