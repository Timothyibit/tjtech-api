<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminBroadcast;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NotificationBroadcastController extends Controller
{
    public function recipients(): JsonResponse
    {
        $users = User::with('roles')
            ->orderBy('name')
            ->limit(250)
            ->get(['id', 'name', 'email']);

        return response()->json($users->map(fn (User $u) => [
            'id' => $u->id,
            'name' => $u->name ?: ($u->email ?: "User #{$u->id}"),
            'email' => $u->email,
            'roles' => $u->roles->pluck('name')->values()->all(),
        ])->values());
    }

    public function index(): JsonResponse
    {
        $broadcasts = AdminBroadcast::with('creator:id,name,email')
            ->orderByDesc('created_at')
            ->limit(30)
            ->get();

        return response()->json($broadcasts->map(fn (AdminBroadcast $b) => [
            'id' => $b->id,
            'title' => $b->title,
            'message' => $b->message,
            'level' => $b->level,
            'audience' => $b->audience,
            'recipient_ids' => $b->recipient_ids ?? [],
            'action_label' => $b->action_label,
            'action_url' => $b->action_url,
            'sent_count' => $b->sent_count,
            'sender_name' => $b->creator?->name ?: 'Administrator',
            'created_at' => $b->created_at?->toIso8601String(),
        ])->values());
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'message' => 'required|string|max:4000',
            'level' => 'nullable|in:info,success,warning,error',
            'audience' => 'required|in:all,customers,admins,specific',
            'recipient_ids' => 'nullable|array|required_if:audience,specific',
            'recipient_ids.*' => 'integer|exists:users,id',
            'action_label' => 'nullable|string|max:80',
            'action_url' => 'nullable|string|max:255',
        ]);

        $admin = $request->user();
        $audience = $validated['audience'];
        $level = $validated['level'] ?? 'info';
        $actionLabel = !empty($validated['action_label']) ? trim((string) $validated['action_label']) : null;
        $actionUrl = !empty($validated['action_url']) ? trim((string) $validated['action_url']) : null;

        if ($audience === 'specific') {
            $targetUserIds = User::whereIn('id', $validated['recipient_ids'] ?? [])->pluck('id')->all();
        } elseif ($audience === 'admins') {
            $targetUserIds = User::whereHas('roles', fn ($q) => $q->where('name', 'admin'))->pluck('id')->all();
        } elseif ($audience === 'customers') {
            $targetUserIds = User::whereDoesntHave('roles', fn ($q) => $q->where('name', 'admin'))->pluck('id')->all();
        } else {
            $targetUserIds = User::pluck('id')->all();
        }

        if (empty($targetUserIds)) {
            return response()->json([
                'message' => 'No matching recipient accounts found for the selected audience.',
            ], 422);
        }

        $broadcast = DB::transaction(function () use ($admin, $validated, $audience, $level, $actionLabel, $actionUrl, $targetUserIds) {
            $now = now();
            $broadcast = AdminBroadcast::create([
                'id' => (string) Str::uuid(),
                'created_by' => $admin->id,
                'title' => trim($validated['title']),
                'message' => trim($validated['message']),
                'level' => $level,
                'audience' => $audience,
                'recipient_ids' => $audience === 'specific' ? array_values($targetUserIds) : null,
                'action_label' => $actionLabel,
                'action_url' => $actionUrl,
                'sent_count' => count($targetUserIds),
            ]);

            $senderName = $admin->name ?: 'T-J Tech Admin';
            $rows = [];
            foreach ($targetUserIds as $uid) {
                $rows[] = [
                    'id' => (string) Str::uuid(),
                    'broadcast_id' => $broadcast->id,
                    'user_id' => $uid,
                    'sender_name' => $senderName,
                    'title' => $broadcast->title,
                    'body' => $broadcast->message,
                    'level' => $level,
                    'action_label' => $actionLabel,
                    'action_url' => $actionUrl,
                    'read_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($rows, 200) as $chunk) {
                DB::table('user_notifications')->insert($chunk);
            }

            return $broadcast;
        });

        return response()->json([
            'status' => 'success',
            'sentCount' => $broadcast->sent_count,
            'broadcast' => [
                'id' => $broadcast->id,
                'title' => $broadcast->title,
                'message' => $broadcast->message,
                'level' => $broadcast->level,
                'audience' => $broadcast->audience,
                'sent_count' => $broadcast->sent_count,
                'sender_name' => $admin->name ?: 'Administrator',
                'created_at' => $broadcast->created_at?->toIso8601String(),
            ],
        ], 201);
    }
}
