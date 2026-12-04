<?php

declare(strict_types=1);

namespace Lahdha\Controllers;

use Lahdha\Core\Auth;
use Lahdha\Core\View;
use Lahdha\Models\Event;

/** بطاقة QR قابلة للتصدير كصورة (معرض / برنامج / اجتماع). */
final class QrCardController
{
    public function show(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $event = $id > 0 ? Event::findOwned($id, (int) Auth::id()) : null;

        if ($event === null) {
            http_response_code(404);
            View::render('errors/404', ['pageTitle' => 'الفعالية غير موجودة'], null);
            return;
        }

        $templates = [
            'wedding'    => ['name' => 'زفاف', 'hint' => 'وردي وذهبي', 'class' => 'tpl-wedding'],
            'graduation' => ['name' => 'تخرج', 'hint' => 'كحلي وذهبي', 'class' => 'tpl-graduation'],
            'newborn'    => ['name' => 'مولود', 'hint' => 'نعناعي هادئ', 'class' => 'tpl-newborn'],
            'opening'    => ['name' => 'افتتاح', 'hint' => 'خمري وذهبي', 'class' => 'tpl-opening'],
            'exhibition' => ['name' => 'معرض', 'hint' => 'داكن وذهبي', 'class' => 'tpl-exhibition'],
            'program'    => ['name' => 'برنامج', 'hint' => 'أزرق حديث', 'class' => 'tpl-program'],
            'meeting'    => ['name' => 'اجتماع', 'hint' => 'أخضر أنيق', 'class' => 'tpl-meeting'],
        ];

        View::render('events/qr_card', [
            'pageTitle' => 'بطاقة QR — ' . $event['title'],
            'active'    => 'events',
            'event'     => $event,
            'templates' => $templates,
            'qrUrl'     => url('/events/' . (int) $event['id'] . '/qr?size=900'),
            'qrDownload' => url('/events/' . (int) $event['id'] . '/qr?size=1200&download=1'),
            'coverUrl'  => !empty($event['cover_image_path']) ? url('/events/' . (int) $event['id'] . '/cover') : '',
            'eventDate' => !empty($event['event_date']) ? date('Y-m-d', strtotime((string) $event['event_date'])) : '',
        ]);
    }
}
