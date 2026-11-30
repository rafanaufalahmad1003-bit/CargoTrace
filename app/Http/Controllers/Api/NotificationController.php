<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Support\Presenter;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $query = AppNotification::where('user_id', $request->user()->id)
            ->with('shipment')
            ->latest();

        if ($request->query('filter') === 'unread') {
            $query->whereNull('read_at');
        }

        $perPage = min(max((int) $request->input('per_page', 15), 1), 50);
        $paginator = $query->paginate($perPage)->withQueryString();

        $items = $paginator->getCollection()
            ->map(fn (AppNotification $notification) => Presenter::notification($notification))
            ->values();

        return response()->json(Presenter::paginated($paginator, $items));
    }

    public function unreadCount(Request $request)
    {
        return response()->json([
            'data' => [
                'unread' => AppNotification::where('user_id', $request->user()->id)->whereNull('read_at')->count(),
            ],
        ]);
    }

    public function markRead(Request $request, AppNotification $notification)
    {
        if ($notification->user_id !== $request->user()->id) {
            abort(403, 'This notification belongs to another account.');
        }

        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        return response()->json([
            'message' => 'Notification marked as read.',
            'data' => Presenter::notification($notification->fresh()->load('shipment')),
        ]);
    }

    public function markAllRead(Request $request)
    {
        AppNotification::where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json([
            'message' => 'All notifications marked as read.',
            'data' => ['unread' => 0],
        ]);
    }
}
