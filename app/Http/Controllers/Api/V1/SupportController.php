<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SupportConversation;
use App\Models\SupportEvent;
use App\Models\SupportMessage;
use App\Models\SupportVote;
use App\Models\User;
use App\Services\SupportAiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SupportController extends Controller
{
    public function __construct(private readonly SupportAiService $aiService)
    {
    }

    public function health(): JsonResponse
    {
        $lastEvent = SupportEvent::orderByDesc('id')->first();
        $detail = $lastEvent?->detail ? preg_replace('/(AIza[0-9A-Za-z_-]{10,}|gsk_[0-9A-Za-z_-]{10,}|sk-[0-9A-Za-z_-]{10,})/', '[REDACTED]', (string) $lastEvent->detail) : null;

        return response()->json([
            'gemini_configured' => $this->aiService->resolveGeminiKey() !== '',
            'groq_configured' => $this->aiService->resolveGroqKey() !== '',
            'openai_configured' => $this->aiService->resolveOpenAiKey() !== '',
            'last_event_type' => $lastEvent?->event_type,
            'last_event_detail' => $detail,
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $user = $this->resolveSanctumUser();
        $visitorId = $this->resolveVisitorId($request);

        if (!$user && !$visitorId) {
            return response()->json([]);
        }

        // Auto-claim matching visitor or customer email conversations when signed in
        if ($user) {
            if ($visitorId) {
                SupportConversation::whereNull('user_id')
                    ->where('visitor_id', $visitorId)
                    ->update(['user_id' => $user->id]);
            }
            if (!empty($user->email)) {
                SupportConversation::whereNull('user_id')
                    ->whereRaw('LOWER(customer_email) = ?', [strtolower($user->email)])
                    ->update(['user_id' => $user->id]);
            }
        }

        $query = SupportConversation::query()->withCount('messages');

        if ($user) {
            $query->where(function ($q) use ($user, $visitorId) {
                $q->where('user_id', $user->id);
                if (!empty($user->email)) {
                    $q->orWhereRaw('LOWER(customer_email) = ?', [strtolower($user->email)]);
                }
                if ($visitorId) {
                    $q->orWhere('visitor_id', $visitorId);
                }
            });
        } else {
            $query->where('visitor_id', $visitorId);
        }

        $conversations = $query
            ->orderByDesc('last_message_at')
            ->orderByDesc('created_at')
            ->limit(100)
            ->get();

        return response()->json($conversations->map(fn (SupportConversation $c) => $this->formatConversationSummary($c)));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => 'nullable|string|max:120',
            'channel' => 'nullable|in:ai_support,in_app_message',
            'category' => 'nullable|string|max:100',
            'title' => 'nullable|string|max:255',
            'customerName' => 'nullable|string|max:255',
            'customerEmail' => 'nullable|email|max:255',
            'message' => 'nullable|array',
            'message.id' => 'nullable|string|max:120',
            'message.role' => 'nullable|in:user,assistant,system',
            'message.content' => 'nullable|string',
            'message.parts' => 'nullable|array',
        ]);

        $user = $this->resolveSanctumUser();
        $visitorId = $this->resolveVisitorId($request) ?: (string) Str::uuid();
        $convId = $validated['id'] ?? (string) Str::uuid();
        $channel = $validated['channel'] ?? 'ai_support';
        $customerName = $validated['customerName'] ?? ($user?->name ?? 'Website Visitor');
        $customerEmail = $validated['customerEmail'] ?? $user?->email;

        $msgText = '';
        $parts = [];
        if (!empty($validated['message'])) {
            $msgText = (string) ($validated['message']['content'] ?? '');
            $parts = $validated['message']['parts'] ?? [];
            if ($msgText === '' && is_array($parts)) {
                foreach ($parts as $pt) {
                    if (($pt['type'] ?? '') === 'text' && !empty($pt['text'])) {
                        $msgText = (string) $pt['text'];
                        break;
                    }
                }
            }
            if (empty($parts) && $msgText !== '') {
                $parts = [['type' => 'text', 'text' => $msgText]];
            }
        }

        $title = $validated['title'] ?? ($msgText !== '' ? Str::limit($msgText, 60) : 'Support Request');
        $status = $channel === 'in_app_message' ? 'waiting_agent' : 'open';
        $now = now();

        $existingCheck = SupportConversation::find($convId);
        if ($existingCheck && !$this->checkOwnership($existingCheck, $user, $visitorId)) {
            return response()->json(['message' => 'Unauthorized conversation access.'], 403);
        }

        $conv = DB::transaction(function () use ($convId, $user, $visitorId, $customerName, $customerEmail, $title, $validated, $channel, $status, $now, $msgText, $parts) {
            $existing = SupportConversation::find($convId);
            if (!$existing) {
                $existing = SupportConversation::create([
                    'id' => $convId,
                    'user_id' => $user?->id,
                    'visitor_id' => $visitorId,
                    'customer_name' => $customerName,
                    'customer_email' => $customerEmail,
                    'title' => $title,
                    'category' => $validated['category'] ?? 'general',
                    'channel' => $channel,
                    'status' => $status,
                    'visibility' => 'private',
                    'unread_by_admin' => true,
                    'ai_requested_count' => 0,
                    'last_message_at' => $now,
                ]);
            }

            if ($msgText !== '' || !empty($parts)) {
                SupportMessage::firstOrCreate(
                    ['id' => $validated['message']['id'] ?? (string) Str::uuid()],
                    [
                        'conversation_id' => $existing->id,
                        'sender_type' => 'customer',
                        'sender_name' => $customerName ?: 'Customer',
                        'sender_email' => $customerEmail,
                        'role' => 'user',
                        'content' => $msgText,
                        'parts' => $parts,
                        'is_internal_note' => false,
                    ]
                );
            }

            return $existing;
        });

        SupportEvent::record(
            $channel === 'in_app_message' ? 'in_app_message_sent' : 'ai_chat_started',
            $customerName,
            $conv->id,
            null,
            Str::limit($msgText ?: $title, 180)
        );

        return response()->json($this->formatConversationDetail($conv->fresh('messages'), true), 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $conv = SupportConversation::with('messages')->find($id);
        if (!$conv) {
            return response()->json(['message' => 'Support conversation not found.'], 404);
        }

        $user = $this->resolveSanctumUser();
        $visitorId = $this->resolveVisitorId($request);
        $isOwner = $this->checkOwnership($conv, $user, $visitorId);

        if ($conv->visibility === 'private' && !$isOwner) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        // Auto-link guest session if verified owner opens it logged-in
        if ($user && !$conv->user_id && $isOwner) {
            $conv->update(['user_id' => $user->id]);
        }

        $includeInternal = $user?->hasRole('admin') ?? false;
        return response()->json($this->formatConversationDetail($conv, $isOwner, $includeInternal));
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $conv = SupportConversation::find($id);
        if (!$conv) {
            return response()->json(['message' => 'Conversation not found.'], 404);
        }

        $user = $this->resolveSanctumUser();
        $visitorId = $this->resolveVisitorId($request);
        if (!$this->checkOwnership($conv, $user, $visitorId)) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'visibility' => 'sometimes|in:public,private',
            'channel' => 'sometimes|in:ai_support,in_app_message',
            'status' => 'sometimes|in:open,waiting_agent,replied,resolved',
        ]);

        if (($validated['channel'] ?? null) === 'in_app_message') {
            $validated['unread_by_admin'] = true;
            $validated['status'] = $validated['status'] ?? 'waiting_agent';
            SupportEvent::record(
                'escalated_to_human',
                $user?->name ?? $conv->customer_name,
                $conv->id,
                null,
                'Customer requested specialist follow-up.'
            );
        }

        $conv->update($validated);

        return response()->json($this->formatConversationSummary($conv->fresh()));
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $conv = SupportConversation::find($id);
        if (!$conv) {
            return response()->json(['message' => 'Conversation not found.'], 404);
        }

        $user = $this->resolveSanctumUser();
        $visitorId = $this->resolveVisitorId($request);
        if (!$this->checkOwnership($conv, $user, $visitorId)) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $conv->delete();
        return response()->json(['status' => 'success']);
    }

    public function storeMessage(Request $request, string $id): JsonResponse
    {
        $conv = SupportConversation::find($id);
        if (!$conv) {
            return response()->json(['message' => 'Conversation not found.'], 404);
        }

        $user = $this->resolveSanctumUser();
        $visitorId = $this->resolveVisitorId($request);
        if (!$this->checkOwnership($conv, $user, $visitorId)) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'content' => 'required|string',
            'parts' => 'nullable|array',
            'customerName' => 'nullable|string|max:255',
            'customerEmail' => 'nullable|email|max:255',
            'escalateToAgent' => 'nullable|boolean',
        ]);

        $senderName = $validated['customerName'] ?? ($user?->name ?? $conv->customer_name ?? 'Customer');
        $senderEmail = $validated['customerEmail'] ?? ($user?->email ?? $conv->customer_email);
        $parts = !empty($validated['parts']) ? $validated['parts'] : [['type' => 'text', 'text' => $validated['content']]];
        $now = now();

        $message = SupportMessage::create([
            'id' => (string) Str::uuid(),
            'conversation_id' => $conv->id,
            'sender_type' => 'customer',
            'sender_name' => $senderName,
            'sender_email' => $senderEmail,
            'role' => 'user',
            'content' => trim($validated['content']),
            'parts' => $parts,
            'is_internal_note' => false,
        ]);

        $escalate = (bool) ($validated['escalateToAgent'] ?? false);
        $conv->update([
            'channel' => $escalate ? 'in_app_message' : $conv->channel,
            'status' => $escalate ? 'waiting_agent' : $conv->status,
            'unread_by_admin' => true,
            'customer_name' => $senderName,
            'customer_email' => $senderEmail ?: $conv->customer_email,
            'last_message_at' => $now,
        ]);

        SupportEvent::record(
            $escalate ? 'in_app_message_sent' : 'customer_message',
            $senderName,
            $conv->id,
            null,
            Str::limit($validated['content'], 180)
        );

        return response()->json([
            'status' => 'success',
            'message' => $this->formatMessage($message),
        ], 201);
    }

    public function deleteMessages(Request $request, string $id): JsonResponse
    {
        $conv = SupportConversation::find($id);
        if (!$conv) {
            return response()->json(['message' => 'Conversation not found.'], 404);
        }

        $user = $this->resolveSanctumUser();
        $visitorId = $this->resolveVisitorId($request);
        if (!$this->checkOwnership($conv, $user, $visitorId)) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'messageId' => 'required|string',
        ]);

        $anchor = SupportMessage::where('conversation_id', $conv->id)
            ->where('id', $validated['messageId'])
            ->first();

        if ($anchor) {
            SupportMessage::where('conversation_id', $conv->id)
                ->where('created_at', '>=', $anchor->created_at)
                ->delete();
        }

        return response()->json(['status' => 'success']);
    }

    public function stream(Request $request, string $id)
    {
        $conv = SupportConversation::find($id);
        if (!$conv) {
            return response()->json(['message' => 'Conversation not found.'], 404);
        }

        $user = $this->resolveSanctumUser();
        $visitorId = $this->resolveVisitorId($request);
        if (!$this->checkOwnership($conv, $user, $visitorId)) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $incomingMessages = $request->input('messages', []);
        $latestIncoming = is_array($incomingMessages) && count($incomingMessages) > 0
            ? end($incomingMessages)
            : null;

        $latestText = '';
        if (is_array($latestIncoming)) {
            $latestText = trim((string) ($latestIncoming['content'] ?? ($latestIncoming['parts'][0]['text'] ?? '')));
        }

        if ($latestIncoming && ($latestIncoming['role'] ?? '') === 'user' && $latestText !== '') {
            $lastSaved = SupportMessage::where('conversation_id', $conv->id)
                ->orderByDesc('created_at')
                ->first();

            if (!$lastSaved || $lastSaved->role !== 'user' || trim($lastSaved->content) !== $latestText) {
                SupportMessage::create([
                    'id' => (string) Str::uuid(),
                    'conversation_id' => $conv->id,
                    'sender_type' => 'customer',
                    'sender_name' => $user?->name ?? $conv->customer_name ?? 'Customer',
                    'sender_email' => $user?->email ?? $conv->customer_email,
                    'role' => 'user',
                    'content' => $latestText,
                    'parts' => [['type' => 'text', 'text' => $latestText]],
                    'is_internal_note' => false,
                ]);
            }
        }

        $historyRows = SupportMessage::where('conversation_id', $conv->id)
            ->where('is_internal_note', false)
            ->orderBy('created_at', 'asc')
            ->get();

        $history = $historyRows->map(fn (SupportMessage $m) => [
            'role' => $m->role === 'assistant' ? 'assistant' : 'user',
            'text' => $m->content,
        ])->values()->all();

        if (empty($history) && $latestText !== '') {
            $history[] = ['role' => 'user', 'text' => $latestText];
        }

        return response()->stream(function () use ($conv, $history, $historyRows, $latestText) {
            if (function_exists('set_time_limit')) {
                @set_time_limit(0);
            }
            $startMs = (int) round(microtime(true) * 1000);

            try {
                $result = $this->aiService->streamReply($history, function (string $piece) {
                    echo '0:' . json_encode($piece) . "\n";
                    if (ob_get_level() > 0) {
                        ob_flush();
                    }
                    flush();
                });

                $latencyMs = max(1, (int) round(microtime(true) * 1000) - $startMs);
                $fullText = $result['full_text'];

                if (trim($fullText) !== '') {
                    SupportMessage::create([
                        'id' => (string) Str::uuid(),
                        'conversation_id' => $conv->id,
                        'sender_type' => 'support_assistant',
                        'sender_name' => 'T-J Tech Support',
                        'sender_email' => null,
                        'role' => 'assistant',
                        'content' => $fullText,
                        'parts' => [['type' => 'text', 'text' => $fullText]],
                        'is_internal_note' => false,
                    ]);
                }

                $firstUserMsg = collect($historyRows)->firstWhere('role', 'user')?->content ?? $latestText;
                $shouldTitle = empty($conv->title) || in_array($conv->title, ['Support Request', 'New Chat'], true);
                $nextTitle = $shouldTitle && $firstUserMsg ? Str::limit($firstUserMsg, 55) : $conv->title;

                $conv->update([
                    'title' => $nextTitle,
                    'ai_requested_count' => ($conv->ai_requested_count ?? 0) + 1,
                    'last_message_at' => now(),
                ]);

                SupportEvent::record(
                    'ai_reply_generated',
                    'T-J Tech Support',
                    $conv->id,
                    $latencyMs,
                    'Generated ' . strlen($fullText) . " chars ({$result['model']})"
                );
            } catch (\Throwable $e) {
                $latencyMs = max(1, (int) round(microtime(true) * 1000) - $startMs);
                SupportEvent::record(
                    'ai_reply_failed',
                    'T-J Tech Support',
                    $conv->id,
                    $latencyMs,
                    Str::limit($e->getMessage(), 200)
                );

                $fallback = $this->aiService->buildDeterministicFallbackReply($latestText);
                SupportMessage::create([
                    'id' => (string) Str::uuid(),
                    'conversation_id' => $conv->id,
                    'sender_type' => 'support_assistant',
                    'sender_name' => 'T-J Tech Support',
                    'sender_email' => null,
                    'role' => 'assistant',
                    'content' => $fallback,
                    'parts' => [['type' => 'text', 'text' => $fallback]],
                    'is_internal_note' => false,
                ]);
                $conv->update(['last_message_at' => now()]);
                echo '0:' . json_encode($fallback) . "\n";
                if (ob_get_level() > 0) {
                    @ob_flush();
                }
                flush();
            }
        }, 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    public function getVotes(Request $request, string $id): JsonResponse
    {
        $conv = SupportConversation::find($id);
        if (!$conv) {
            return response()->json([]);
        }

        $user = $this->resolveSanctumUser();
        $visitorId = $this->resolveVisitorId($request);
        if (!$this->checkOwnership($conv, $user, $visitorId)) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $votes = SupportVote::where('conversation_id', $conv->id)->get();
        return response()->json($votes->map(fn (SupportVote $v) => [
            'chatId' => $v->conversation_id,
            'messageId' => $v->message_id,
            'isUpvoted' => (bool) $v->is_upvoted,
        ]));
    }

    public function storeVote(Request $request, string $id): JsonResponse
    {
        $conv = SupportConversation::find($id);
        if (!$conv) {
            return response()->json(['message' => 'Conversation not found.'], 404);
        }

        $user = $this->resolveSanctumUser();
        $visitorId = $this->resolveVisitorId($request);
        if (!$this->checkOwnership($conv, $user, $visitorId)) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'messageId' => 'required|string',
            'isUpvoted' => 'sometimes|boolean',
        ]);

        $messageId = $validated['messageId'];
        if (!SupportMessage::where('conversation_id', $conv->id)->where('id', $messageId)->exists()) {
            return response()->json(['message' => 'Message not found.'], 404);
        }

        if (!$request->has('isUpvoted')) {
            SupportVote::where('conversation_id', $conv->id)
                ->where('message_id', $messageId)
                ->delete();

            return response()->json(['status' => 'vote_removed']);
        }

        DB::table('support_votes')->updateOrInsert(
            ['conversation_id' => $conv->id, 'message_id' => $messageId],
            ['is_upvoted' => (bool) $validated['isUpvoted'], 'updated_at' => now(), 'created_at' => now()]
        );

        return response()->json(['status' => 'vote_saved']);
    }

    public function claim(Request $request): JsonResponse
    {
        $user = $request->user();
        $visitorId = $this->resolveVisitorId($request);
        $claimed = 0;

        if ($user && $visitorId) {
            $claimed += SupportConversation::whereNull('user_id')
                ->where('visitor_id', $visitorId)
                ->update(['user_id' => $user->id]);
        }

        if ($user && !empty($user->email)) {
            $claimed += SupportConversation::whereNull('user_id')
                ->whereRaw('LOWER(customer_email) = ?', [strtolower($user->email)])
                ->update(['user_id' => $user->id]);
        }

        return response()->json([
            'status' => 'success',
            'claimed' => $claimed,
        ]);
    }

    private function resolveSanctumUser(): ?User
    {
        $user = Auth::guard('sanctum')->user();
        if ($user instanceof User) {
            $user->loadMissing('roles');
            return $user;
        }
        return null;
    }

    private function resolveVisitorId(Request $request): ?string
    {
        $header = trim((string) ($request->header('X-Support-Visitor') ?: $request->input('visitorId', '')));
        return $header !== '' ? Str::limit($header, 120, '') : null;
    }

    private function checkOwnership(SupportConversation $conv, ?User $user, ?string $visitorId): bool
    {
        if ($user) {
            if ($user->hasRole('admin')) {
                return true;
            }
            if ($conv->user_id && (string) $conv->user_id === (string) $user->id) {
                return true;
            }
            if (!empty($user->email) && !empty($conv->customer_email) && strtolower($user->email) === strtolower($conv->customer_email)) {
                return true;
            }
        }

        if ($visitorId && $conv->visitor_id && hash_equals($conv->visitor_id, $visitorId)) {
            return true;
        }

        return false;
    }

    private function formatConversationSummary(SupportConversation $c): array
    {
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
            'message_count' => $c->messages_count ?? $c->messages()->count(),
            'last_message_at' => $c->last_message_at?->toIso8601String(),
            'created_at' => $c->created_at?->toIso8601String(),
            'updated_at' => $c->updated_at?->toIso8601String(),
        ];
    }

    private function formatConversationDetail(SupportConversation $c, bool $isOwner, bool $includeInternal = false): array
    {
        $messages = $c->messages
            ->when(!$includeInternal, fn ($col) => $col->where('is_internal_note', false))
            ->values()
            ->map(fn (SupportMessage $m) => $this->formatMessage($m))
            ->all();

        return array_merge($this->formatConversationSummary($c), [
            'isOwner' => $isOwner,
            'messages' => $messages,
        ]);
    }

    private function formatMessage(SupportMessage $m): array
    {
        return [
            'id' => $m->id,
            'conversation_id' => $m->conversation_id,
            'role' => $m->role,
            'senderType' => $m->sender_type,
            'sender_type' => $m->sender_type,
            'senderName' => $m->sender_name,
            'sender_name' => $m->sender_name,
            'senderEmail' => $m->sender_email,
            'content' => $m->content,
            'parts' => $m->parts ?: [['type' => 'text', 'text' => $m->content]],
            'is_internal_note' => (bool) $m->is_internal_note,
            'createdAt' => $m->created_at?->toIso8601String(),
            'created_at' => $m->created_at?->toIso8601String(),
        ];
    }
}
