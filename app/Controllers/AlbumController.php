<?php

declare(strict_types=1);

namespace Lahdha\Controllers;

use Lahdha\Core\Auth;
use Lahdha\Core\Session;
use Lahdha\Core\View;
use Lahdha\Models\Album;
use Lahdha\Models\Event;
use Lahdha\Services\ActivityLogger;

/**
 * إدارة ألبومات الفعالية: الإنشاء، تعديل الاسم، الحذف، وإعادة الترتيب.
 */
final class AlbumController
{
    public function store(array $params = []): void
    {
        $event = $this->ownedEvent($params);
        if ($event === null) {
            return;
        }

        $ownerId = (int) Auth::id();
        $title = trim((string) ($_POST['title'] ?? ''));

        if ($title === '') {
            Session::flash('error', 'اكتب اسم الألبوم أولًا.');
            redirect('/events/' . $event['id']);
        }

        if (mb_strlen($title) > 255) {
            Session::flash('error', 'اسم الألبوم لا يتجاوز 255 حرفًا.');
            redirect('/events/' . $event['id']);
        }

        Album::create((int) $event['id'], $title);

        ActivityLogger::log('album.created', $ownerId, (int) $event['id'], [
            'title' => $title,
        ]);

        Session::flash('success', 'تمت إضافة الألبوم «' . $title . '».');
        redirect('/events/' . $event['id']);
    }

    public function update(array $params = []): void
    {
        $album = $this->ownedAlbum($params);
        if ($album === null) {
            return;
        }

        $ownerId = (int) Auth::id();
        $title = trim((string) ($_POST['title'] ?? ''));

        if ($title === '' || mb_strlen($title) > 255) {
            Session::flash('error', 'اسم الألبوم غير صالح.');
            redirect('/events/' . $album['event_id']);
        }

        Album::update((int) $album['id'], $title);

        ActivityLogger::log('album.updated', $ownerId, (int) $album['event_id'], [
            'album_id' => (int) $album['id'],
            'title'    => $title,
        ]);

        Session::flash('success', 'تم تعديل اسم الألبوم.');
        redirect('/events/' . $album['event_id']);
    }

    public function destroy(array $params = []): void
    {
        $album = $this->ownedAlbum($params);
        if ($album === null) {
            return;
        }

        $ownerId = (int) Auth::id();
        $eventId = (int) $album['event_id'];

        Album::delete((int) $album['id']);

        ActivityLogger::log('album.deleted', $ownerId, $eventId, [
            'album_id' => (int) $album['id'],
            'title'    => (string) $album['title'],
        ]);

        Session::flash('success', 'تم حذف الألبوم.');
        redirect('/events/' . $eventId);
    }

    public function move(array $params = []): void
    {
        $album = $this->ownedAlbum($params);
        if ($album === null) {
            return;
        }

        $ownerId = (int) Auth::id();
        $eventId = (int) $album['event_id'];

        $direction = (string) ($_POST['direction'] ?? '');
        $direction = $direction === 'up' ? 'up' : 'down';

        if (Album::move((int) $album['id'], $direction)) {
            ActivityLogger::log('album.reordered', $ownerId, $eventId, [
                'album_id'  => (int) $album['id'],
                'direction' => $direction,
            ]);
        }

        redirect('/events/' . $eventId);
    }

    // ─────────────────────────── أدوات داخلية ───────────────────────────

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

    /** @return array<string, mixed>|null */
    private function ownedAlbum(array $params): ?array
    {
        $id = (int) ($params['id'] ?? 0);
        $ownerId = (int) Auth::id();

        if ($id <= 0) {
            $this->deny();
            return null;
        }

        $album = Album::findOwned($id, $ownerId);
        if ($album === null) {
            $this->deny();
            return null;
        }

        return $album;
    }

    private function deny(): void
    {
        http_response_code(403);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><title>غير مسموح</title></head>'
            . '<body style="font-family: system-ui, sans-serif; text-align: center; padding: 4rem;">'
            . '<h1>غير مسموح (403)</h1><p>لا تملك صلاحية الوصول إلى هذا الألبوم.</p>'
            . '<p><a href="' . e(url('/events')) . '">العودة إلى فعالياتي</a></p>'
            . '</body></html>';
        exit;
    }
}
