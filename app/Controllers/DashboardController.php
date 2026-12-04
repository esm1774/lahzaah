<?php

declare(strict_types=1);

namespace Lahdha\Controllers;

use Lahdha\Core\Auth;
use Lahdha\Core\View;
use Lahdha\Models\Event;
use Lahdha\Models\Plan;

/**
 * لوحة تحكم المستخدم — صفحة محمية.
 */
final class DashboardController
{
    public function index(array $params = []): void
    {
        $user = Auth::user();
        $userId = (int) $user['id'];

        $events = Event::forOwner($userId);

        $mediaTotal = 0;
        $mediaApproved = 0;
        foreach ($events as $event) {
            $mediaTotal += (int) $event['media_count'];
            $mediaApproved += (int) $event['approved_count'];
        }

        $plan = null;
        if (!empty($user['plan_id'])) {
            $plan = Plan::findById((int) $user['plan_id']);
        }
        $plan ??= Plan::find('free') ?? Plan::defaults()[0];

        View::render('dashboard/index', [
            'pageTitle'     => 'لوحة التحكم — لحظة',
            'active'        => 'dashboard',
            'user'          => $user,
            'plan'          => $plan,
            'events'        => $events,
            'eventsCount'   => count($events),
            'mediaTotal'    => $mediaTotal,
            'mediaApproved' => $mediaApproved,
            'maxEvents'     => $plan['max_events'] ?? null,
            'maxMedia'      => $plan['max_media_per_event'] ?? null,
        ]);
    }
}
