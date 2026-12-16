<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'filter' => ['nullable', 'in:all,unread'],
            'focus' => ['nullable', 'uuid'],
        ]);

        $query = $request->user()->notifications()->latest();
        if (($filters['filter'] ?? 'all') === 'unread') {
            $query->whereNull('read_at');
        }

        $notifications = $query->paginate(20)->withQueryString();
        $unreadCount = $request->user()->unreadNotifications()->count();
        $focusId = $filters['focus'] ?? null;

        return view('notifications.index', compact('notifications', 'unreadCount', 'focusId', 'filters'));
    }

    public function markRead(Request $request, string $notification)
    {
        $item = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        if ($item->read_at === null) {
            $item->markAsRead();
        }

        return back()->with('success', 'Уведомление отмечено прочитанным.');
    }

    public function open(Request $request, string $notification)
    {
        $item = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        if ($item->read_at === null) {
            $item->markAsRead();
        }

        $target = data_get($item->data, 'url');
        $targetHost = is_string($target) ? parse_url($target, PHP_URL_HOST) : null;
        $targetScheme = is_string($target) ? parse_url($target, PHP_URL_SCHEME) : null;
        $sameHost = $targetHost === null || strcasecmp($targetHost, $request->getHost()) === 0;
        $sameScheme = $targetScheme === null || strcasecmp($targetScheme, $request->getScheme()) === 0;
        $localTarget = is_string($target) && ($targetHost !== null || str_starts_with($target, '/'));

        if (!$localTarget || !$sameHost || !$sameScheme) {
            $target = $request->user()->isAdmin() ? route('admin.bookings') : route('account');
        }

        return redirect()->to($target);
    }

    public function markAllRead(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);
        return back()->with('success', 'Все уведомления отмечены прочитанными.');
    }

    public function unreadCount(Request $request)
    {
        return response()->json([
            'count' => $request->user()->unreadNotifications()->count(),
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }
}
