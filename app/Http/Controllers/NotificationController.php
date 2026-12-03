<?php

namespace App\Http\Controllers;

use App\Services\PortalNotificationService;
use Illuminate\Http\Request;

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

    public function markRead(Request $request, PortalNotificationService $service)
    {
        $user = $request->user();
        $key = trim((string) ($request->input('notif_key') ?: $request->input('id', '')));

        if ($user && $key !== '') {
            $service->markAsRead((int) $user->id, $key);
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['status' => 'ok', 'notif_key' => $key]);
        }

        return redirect()->back()->with('success', 'Pemberitahuan ditandai sudah dibaca.');
    }

    public function markAllRead(Request $request, PortalNotificationService $service)
    {
        $user = $request->user();
        if ($user) {
            $service->markAllAsRead((int) $user->id);
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['status' => 'ok']);
        }

        return redirect()->back()->with('success', 'Semua pemberitahuan ditandai sudah dibaca.');
    }
}
