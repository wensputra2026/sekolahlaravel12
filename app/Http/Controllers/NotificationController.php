<?php

namespace App\Http\Controllers;

use App\Services\PortalNotificationService;

class NotificationController extends Controller
{
    public function index(PortalNotificationService $service)
    {
        $notifications = $service->forCurrentUser();

        return view('pages.notifications.index', [
            'title' => 'Pusat Pemberitahuan',
            'notifications' => $notifications,
        ]);
    }
}
