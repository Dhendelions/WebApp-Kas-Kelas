<?php

namespace App\Http\Controllers;

use App\Models\GroupNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationsController extends Controller
{
    public function index(Request $request): View
    {
        $notifications = $request->user()
            ->groupNotifications()
            ->with('group:id,name')
            ->latest('id')
            ->limit(60)
            ->get()
            ->map(function (GroupNotification $notif) {
                $cat = match (true) {
                    str_contains($notif->type, 'poll') || str_contains($notif->type, 'voting') || str_contains($notif->type, 'suggestion') || $notif->category === 'voting' => 'voting',
                    str_contains($notif->type, 'message') || str_contains($notif->type, 'chat') || $notif->category === 'chat' => 'chat',
                    default => 'info',
                };
                $notif->resolved_category = $cat;
                return $notif;
            });

        $categoryCounts = [
            'all' => $notifications->count(),
            'chat' => $notifications->where('resolved_category', 'chat')->count(),
            'voting' => $notifications->where('resolved_category', 'voting')->count(),
            'info' => $notifications->where('resolved_category', 'info')->count(),
        ];

        return view('notifications.index', [
            'notifications' => $notifications,
            'categoryCounts' => $categoryCounts,
        ]);
    }

    public function markRead(Request $request, GroupNotification $notification): RedirectResponse
    {
        if ((int) $notification->user_id !== (int) $request->user()->id) {
            abort(403);
        }

        if ($notification->read_at === null) {
            $notification->forceFill(['read_at' => now()])->save();
        }

        if ($notification->action_url) {
            return redirect($notification->action_url);
        }

        return back()->with('status', __('kaskelas.flash.notif_read'));
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        GroupNotification::where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('status', __('kaskelas.flash.notif_all_read'));
    }
}
