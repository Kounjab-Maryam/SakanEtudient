<?php

namespace App\Http\Controllers;

use App\Support\OwnerNotifications;

class OwnerNotificationController extends Controller
{
    public function index()
    {
        $me = auth()->id();
        $seen = OwnerNotifications::seenAt($me);

        $events = OwnerNotifications::feed($me)->map(function ($e) use ($seen) {
            $e['unread'] = ! $seen || strtotime((string) $e['at']) > strtotime((string) $seen);
            return $e;
        });

        return view('owner.notifications', [
            'events' => $events,
            'unread' => $events->where('unread', true)->count(),
        ]);
    }

    public function markRead()
    {
        OwnerNotifications::markAllRead(auth()->id());

        return back()->with('success', 'Toutes les notifications sont marquées comme lues.');
    }
}
