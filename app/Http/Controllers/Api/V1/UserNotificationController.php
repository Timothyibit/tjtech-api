<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\UserNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserNotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $rows = UserNotification::where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->limit(40)
            ->get();

        $unreadCount = UserNotification::where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();

        return response()->json([
            'unreadCount' => $unreadCount,
            'notifications' => $rows->map(fn (UserNotification $n) => [
                'id' => $n->id,
                'sender_name' => $n->sender_name,
                'title' => $n->title,
                'body' => $n->body,
                'level' => $n->level,
                'action_label' => $n->action_label,
                'action_url' => $n->action_url,
                'unread' => $n->read_at === null,
                'read_at' => $n->read_at?->toIso8601String(),
                'date' => $n->created_at?->toIso8601String(),
            ])->values(),
        ]);
    }

    public function markRead(Request $request, string $id): JsonResponse
    {
        $notification = UserNotification::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        return response()->json(['status' => 'success']);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        UserNotification::where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['status' => 'success']);
    }
}
