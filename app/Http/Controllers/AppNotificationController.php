<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Services\NotificationService;

class AppNotificationController extends Controller
{
    // ── Get paginated notifications for current user ───────────────────────────
    public function index()
    {
        $notifications = AppNotification::where('user_id', auth()->id())
            ->orderByDesc('created_at')
            ->paginate(20);

        $unreadCount = NotificationService::unreadCount(auth()->id());

        return view('pages.notifications.index', compact('notifications', 'unreadCount'));
    }

    // ── Mark all as read ──────────────────────────────────────────────────────
    public function markAllRead()
    {
        NotificationService::markAllRead(auth()->id());

        return back()->with('success', 'All notifications marked as read.');
    }

    // ── Mark single as read + redirect to action_url ──────────────────────────
    public function markRead(AppNotification $notification)
    {
        if ($notification->user_id !== auth()->id()) {
            abort(403);
        }

        $notification->update(['is_read' => true]);

        return redirect($notification->action_url ?? '/');
    }

    // ── Unread count (JSON, for polling or header badge) ──────────────────────
    public function unreadCount()
    {
        return response()->json([
            'count' => NotificationService::unreadCount(auth()->id()),
        ]);
    }
}
