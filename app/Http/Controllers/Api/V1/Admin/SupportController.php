<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportConversation;
use App\Models\SupportEvent;
use App\Models\SupportMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SupportController extends Controller
{
    public function overview(): JsonResponse
    {
        $conversations = SupportConversation::with(['messages'])
            ->orderByDesc('unread_by_admin')
            ->orderByDesc('last_message_at')
            ->limit(100)
            ->get();

        $formattedConversations = $conversations->map(function (SupportConversation $c) {
            $lastMsg = $c->messages->last();
            return [
                'id' => $c->id,
                'title' => $c->title,
                'category' => $c->category,
                'channel' => $c->channel,
                'status' => $c->status,
                'visibility' => $c->visibility,
                'customer_name' => $c->customer_name,
                'customer_email' => $c->customer_email,
                'unread_by_admin' => (bool) $c->unread_by_admin,
                'last_message' => $lastMsg?->content ?? '',
                'last_sender_type' => $lastMsg?->sender_type,
                'last_message_at' => ($c->last_message_at ?? $c->created_at)?->toIso8601String(),
                'created_at' => $c->created_at?->toIso8601String(),
                'message_count' => $c->messages->count(),
                'messages' => $c->messages->map(fn (SupportMessage $m) => [
                    'id' => $m->id,
                    'conversation_id' => $m->conversation_id,
                    'role' => $m->role,
                    'sender_type' => $m->sender_type,
                    'sender_name' => $m->sender_name,
                    'sender_email' => $m->sender_email,
                    'content' => $m->content,
                    'parts' => $m->parts,
                    'is_internal_note' => (bool) $m->is_internal_note,
                    'created_at' => $m->created_at?->toIso8601String(),
                ])->values()->all(),
            ];
        })->values()->all();

        $total = SupportConversation::count();
        $active = SupportConversation::whereIn('status', ['open', 'waiting_agent', 'replied'])->count();
        $waitingAgent = SupportConversation::where('status', 'waiting_agent')->count();
        $aiHandled = SupportConversation::where('channel', 'ai_support')->count();
        $resolved = SupportConversation::where('status', 'resolved')->count();
        $unread = SupportConversation::where('unread_by_admin', true)->count();

        $aiSuccess = SupportEvent::where('event_type', 'ai_reply_generated')->count();
        $aiFailure = SupportEvent::where('event_type', 'ai_reply_failed')->count();
        $avgLatency = SupportEvent::where('event_type', 'ai_reply_generated')
            ->whereNotNull('latency_ms')
            ->avg('latency_ms');

        $totalAiAttempts = $aiSuccess + $aiFailure;
        $aiSuccessRate = $totalAiAttempts > 0 ? (int) round(($aiSuccess / $totalAiAttempts) * 100) : 100;

        $events = SupportEvent::query()
            ->leftJoin('support_conversations', 'support_conversations.id', '=', 'support_events.conversation_id')
            ->select([
                'support_events.*',
                'support_conversations.title as conversation_title',
                'support_conversations.customer_name',
                'support_conversations.customer_email',
            ])
            ->orderByDesc('support_events.id')
            ->limit(60)
            ->get()
            ->map(function ($ev) {
                return [
                    'id' => $ev->id,
                    'conversation_id' => $ev->conversation_id,
                    'conversation_title' => $ev->conversation_title,
                    'event_type' => $ev->event_type,
                    'actor' => $ev->actor,
                    'latency_ms' => $ev->latency_ms,
                    'detail' => $ev->detail,
                    'created_at' => $ev->created_at?->toIso8601String() ?? (string) $ev->created_at,
                ];
            });

        return response()->json([
            'metrics' => [
                'totalConversations' => $total,
                'activeConversations' => $active,
                'waitingAgentCount' => $waitingAgent,
                'aiHandledCount' => $aiHandled,
                'resolvedCount' => $resolved,
                'unreadCount' => $unread,
                'avgAiLatencyMs' => $avgLatency ? (int) round((float) $avgLatency) : 0,
                'aiSuccessCount' => $aiSuccess,
                'aiFailureCount' => $aiFailure,
                'aiSuccessRate' => $aiSuccessRate,
            ],
            'conversations' => $formattedConversations,
            'events' => $events,
        ]);
    }

    public function notifications(): JsonResponse
    {
        $latest = SupportConversation::orderByDesc('last_message_at')
            ->limit(15)
            ->get()
            ->map(function (SupportConversation $c) {
                $lastMsg = $c->messages()->latest()->first();
                return [
                    'id' => $c->id,
                    'unread' => (bool) $c->unread_by_admin,
                    'sender' => [
                        'name' => $c->customer_name ?: 'Website Visitor',
                    ],
                    'body' => $lastMsg?->content ?: ($c->title ?: 'New support conversation'),
                    'date' => ($c->last_message_at ?? $c->created_at)?->toIso8601String(),
                    'status' => $c->status,
                    'channel' => $c->channel,
                ];
            })
            ->values();

        return response()->json($latest);
    }

    public function reply(Request $request, string $id): JsonResponse
    {
        $conv = SupportConversation::findOrFail($id);
        $validated = $request->validate([
            'content' => 'nullable|required_without:message|string',
            'message' => 'nullable|required_without:content|string',
            'status' => 'sometimes|in:open,waiting_agent,replied,resolved',
            'isInternalNote' => 'sometimes|boolean',
        ]);

        $replyText = trim((string) ($validated['content'] ?? $validated['message'] ?? ''));
        $admin = $request->user();
        $isInternal = (bool) ($validated['isInternalNote'] ?? false);
        $now = now();

        $message = SupportMessage::create([
            'id' => (string) Str::uuid(),
            'conversation_id' => $conv->id,
            'sender_type' => $isInternal ? 'system' : 'support_agent',
            'sender_name' => $admin?->name ?? 'Support Specialist',
            'sender_email' => $admin?->email,
            'role' => 'assistant',
            'content' => $replyText,
            'parts' => [['type' => 'text', 'text' => $replyText]],
            'is_internal_note' => $isInternal,
        ]);

        if (!$isInternal) {
            $conv->update([
                'status' => $validated['status'] ?? 'replied',
                'unread_by_admin' => false,
                'last_message_at' => $now,
            ]);
        } else {
            $conv->update(['unread_by_admin' => false]);
        }

        SupportEvent::record(
            $isInternal ? 'internal_note_added' : 'agent_replied',
            $admin?->name ?? 'Support Specialist',
            $conv->id,
            null,
            Str::limit($replyText, 180)
        );

        return response()->json([
            'status' => 'success',
            'message' => $message,
        ], 201);
    }

    public function updateStatus(Request $request, string $id): JsonResponse
    {
        $conv = SupportConversation::findOrFail($id);
        $validated = $request->validate([
            'status' => 'sometimes|in:open,waiting_agent,replied,resolved',
            'markRead' => 'sometimes|boolean',
        ]);

        $updates = [];
        if (isset($validated['status'])) {
            $updates['status'] = $validated['status'];
        }
        if (array_key_exists('markRead', $validated)) {
            $updates['unread_by_admin'] = !$validated['markRead'];
        }

        if (!empty($updates)) {
            $conv->update($updates);
        }

        return response()->json([
            'status' => 'success',
            'conversation' => $conv->fresh(),
        ]);
    }
}
