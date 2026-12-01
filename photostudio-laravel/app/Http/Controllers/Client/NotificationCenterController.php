<?php

namespace App\Http\Controllers\Client;

use App\Models\ClientNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationCenterController
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->isClient(), 403);

        $notifications = $request->user()->clientNotifications()
            ->with('booking')
            ->latest()
            ->paginate(20);
        $unreadCount = $request->user()->clientNotifications()->where('is_read', false)->count();

        return view('client.alerts.index', compact('notifications', 'unreadCount'));
    }

    public function markRead(Request $request, ClientNotification $notification): RedirectResponse
    {
        $notification = $this->ownedNotification($request, $notification);
        $notification->update(['is_read' => true, 'read_at' => $notification->read_at ?? now()]);

        return back()->with('success', 'Notification marked as read.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isClient(), 403);

        $request->user()->clientNotifications()
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);

        return back()->with('success', 'All notifications marked as read.');
    }

    public function open(Request $request, ClientNotification $notification): RedirectResponse
    {
        $notification = $this->ownedNotification($request, $notification);
        $notification->update(['is_read' => true, 'read_at' => $notification->read_at ?? now()]);

        if ($notification->booking_id) {
            $booking = $request->user()->bookings()->findOrFail($notification->booking_id);

            return redirect()->route('client.bookings.show', $booking);
        }

        return redirect()->route('client.alerts.index');
    }

    private function ownedNotification(Request $request, ClientNotification $notification): ClientNotification
    {
        abort_unless($request->user()->isClient(), 403);

        return $request->user()->clientNotifications()->findOrFail($notification->id);
    }
}
