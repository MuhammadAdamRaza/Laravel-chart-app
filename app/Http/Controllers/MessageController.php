<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMessageRequest;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageReaction;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;

class MessageController extends Controller
{
    public function __construct(private readonly ChatService $chatService) {}

    public function index(Request $request, Conversation $conversation): JsonResponse
    {
        $user = $request->user();
        $afterId = $request->integer('after_id', 0);
        $beforeId = $request->integer('before_id', 0);

        $this->chatService->publishDueScheduledMessages();
        $this->chatService->markAsRead($conversation, $user);

        $conversation->messages()
            ->where('user_id', '!=', $user->id)
            ->whereNull('delivered_at')
            ->update(['delivered_at' => now()]);

        if ($beforeId > 0) {
            $batch = $conversation->messages()
                ->with(['user:id,name,email', 'replyTo.user:id,name', 'reactions'])
                ->where('id', '<', $beforeId)
                ->latest('id')
                ->take(30)
                ->get()
                ->reverse()
                ->values();

            $oldestId = $batch->first()?->id ?? $beforeId;
            $hasMore = $conversation->messages()->where('id', '<', $oldestId)->exists();

            return response()->json([
                'messages' => $batch->map(fn (Message $m) => $this->serializeMessage($m, $user->id)),
                'has_more' => $hasMore,
            ]);
        }

        $messages = $conversation->messages()
            ->with(['user:id,name,email', 'replyTo.user:id,name', 'reactions'])
            ->when($afterId > 0, fn ($q) => $q->where('id', '>', $afterId))
            ->get()
            ->map(fn (Message $message) => $this->serializeMessage($message, $user->id));

        $otherUsers = $conversation->users()
            ->where('users.id', '!=', $user->id)
            ->get(['users.id', 'users.name', 'users.email', 'users.avatar_path', 'users.last_seen_at', 'users.status_text', 'users.bio']);

        $otherLastReadAt = $otherUsers
            ->pluck('pivot.last_read_at')
            ->filter()
            ->max();

        $deliveredIds = $conversation->messages()
            ->where('user_id', $user->id)
            ->whereNotNull('delivered_at')
            ->latest('id')
            ->take(50)
            ->pluck('id')
            ->all();

        $peer = ! $conversation->is_group ? $otherUsers->first() : null;
        $peerLastSeen = $peer ? $peer->lastSeenLabel() : null;

        $typingUsers = $otherUsers
            ->map(fn ($member) => Cache::get("typing:{$conversation->id}:{$member->id}"))
            ->filter()
            ->values()
            ->all();

        $callSignals = Cache::pull("call_signals:{$conversation->id}:{$user->id}", []);

        return response()->json([
            'messages' => $messages,
            'other_last_read_at' => $otherLastReadAt ? Carbon::parse($otherLastReadAt)->toIso8601String() : null,
            'delivered_ids' => $deliveredIds,
            'peer_last_seen' => $peerLastSeen,
            'peer_avatar_url' => $peer?->avatarUrl(),
            'peer_name' => $peer?->name,
            'peer_status' => $peer?->status_text,
            'peer_bio' => $peer?->bio,
            'typing_users' => $typingUsers,
            'call_signals' => $callSignals,
        ]);
    }

    public function typing(Request $request, Conversation $conversation): Response
    {
        $user = $request->user();
        Cache::put("typing:{$conversation->id}:{$user->id}", $user->name, now()->addSeconds(4));

        return response()->noContent();
    }

    public function store(StoreMessageRequest $request, Conversation $conversation): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        if ($conversation->is_broadcast && $conversation->created_by !== $user->id) {
            return response()->json(['message' => 'Only channel admins can post in broadcast channels.'], 403);
        }

        if (! $conversation->is_group) {
            $peer = $conversation->users()->where('users.id', '!=', $user->id)->first();
            if ($peer && $user->isBlockedWith($peer)) {
                return response()->json(['message' => 'Messaging is disabled between blocked users.'], 403);
            }
        }

        Cache::forget("typing:{$conversation->id}:{$user->id}");

        $message = $this->chatService->sendMessage(
            $conversation,
            $user,
            $request->validated('body'),
            $request->validated('reply_to_id'),
            $request->file('attachment'),
            $request->date('scheduled_at')
        );

        if ($request->expectsJson()) {
            if (! $message->is_published) {
                return response()->json([
                    'scheduled' => true,
                    'scheduled_at' => $message->scheduled_at?->toIso8601String(),
                ], 202);
            }

            return response()->json([
                'message' => $this->serializeMessage($message, $user->id),
            ], 201);
        }

        return redirect()->route('conversations.show', $conversation);
    }

    public function update(StoreMessageRequest $request, Message $message): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $message);

        $message->update([
            'body' => trim((string) $request->validated('body')),
            'edited_at' => now(),
        ]);

        $message->load(['user:id,name,email', 'replyTo.user:id,name', 'reactions']);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $this->serializeMessage($message, $request->user()->id),
            ]);
        }

        return redirect()->route('conversations.show', $message->conversation_id);
    }

    public function destroy(Request $request, Message $message): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $message);

        $conversationId = $message->conversation_id;
        $attachmentPath = $message->attachment_path;
        $message->delete();

        if ($attachmentPath && ! Message::where('attachment_path', $attachmentPath)->exists()) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($attachmentPath);
        }

        if ($request->expectsJson()) {
            return response()->json(['deleted' => true]);
        }

        return redirect()->route('conversations.show', $conversationId);
    }

    public function toggleReaction(Request $request, Message $message): JsonResponse
    {
        $user = $request->user();

        if (! $message->conversation->users()->where('users.id', $user->id)->exists()) {
            abort(403);
        }

        $validated = $request->validate([
            'emoji' => ['required', 'string', 'max:16'],
        ]);

        $existing = MessageReaction::where('message_id', $message->id)
            ->where('user_id', $user->id)
            ->where('emoji', $validated['emoji'])
            ->first();

        if ($existing) {
            $existing->delete();
        } else {
            MessageReaction::create([
                'message_id' => $message->id,
                'user_id' => $user->id,
                'emoji' => $validated['emoji'],
            ]);
        }

        $message->load('reactions');

        return response()->json([
            'reactions' => $this->formatReactions($message, $user->id),
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $user = $request->user();
        $q = trim((string) $request->query('q', ''));

        if (mb_strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $conversationIds = $user->conversations()->pluck('conversations.id');

        $results = Message::query()
            ->whereIn('conversation_id', $conversationIds)
            ->where('body', 'like', '%'.$q.'%')
            ->with(['user:id,name', 'conversation.users:id,name'])
            ->latest('id')
            ->take(20)
            ->get()
            ->map(fn (Message $m) => [
                'id' => $m->id,
                'conversation_id' => $m->conversation_id,
                'conversation_title' => $m->conversation->displayNameFor($user),
                'sender_name' => $m->user->name,
                'body' => $m->body,
                'time_formatted' => $m->created_at?->format('M j, H:i'),
            ]);

        return response()->json(['results' => $results]);
    }

    public function markNotificationsRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json(['ok' => true]);
    }

    public function forward(Request $request, Message $message): JsonResponse
    {
        $user = $request->user();

        if (! $message->conversation->users()->where('users.id', $user->id)->exists()) {
            abort(403);
        }

        $validated = $request->validate([
            'conversation_id' => ['required', 'integer', 'exists:conversations,id'],
        ]);

        $target = Conversation::findOrFail($validated['conversation_id']);
        if (! $target->users()->where('users.id', $user->id)->exists()) {
            abort(403);
        }

        $forwarded = $this->chatService->forwardMessage($message, $target, $user);

        return response()->json([
            'message' => $this->serializeMessage($forwarded, $user->id),
        ], 201);
    }

    public function togglePin(Request $request, Message $message): JsonResponse
    {
        $user = $request->user();
        if (! $message->conversation->users()->where('users.id', $user->id)->exists()) {
            abort(403);
        }

        $message->update(['is_pinned' => ! $message->is_pinned]);

        return response()->json(['is_pinned' => $message->is_pinned]);
    }

    public function toggleStar(Request $request, Message $message): JsonResponse
    {
        $user = $request->user();
        if (! $message->conversation->users()->where('users.id', $user->id)->exists()) {
            abort(403);
        }

        $result = $user->starredMessages()->toggle($message->id);
        $isStarred = count($result['attached']) > 0;

        return response()->json(['is_starred' => $isStarred]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeMessage(Message $message, int $authUserId): array
    {
        $createdAt = $message->created_at;
        $dateLabel = match (true) {
            $createdAt?->isToday() => 'Today',
            $createdAt?->isYesterday() => 'Yesterday',
            default => $createdAt?->format('M j, Y') ?? '',
        };

        return [
            'id' => $message->id,
            'conversation_id' => $message->conversation_id,
            'user_id' => $message->user_id,
            'user_name' => $message->user->name,
            'body' => $message->body,
            'attachment_url' => $message->attachmentUrl(),
            'attachment_name' => $message->attachment_name,
            'attachment_mime' => $message->attachment_mime,
            'is_image' => $message->isImageAttachment(),
            'is_audio' => $message->isAudioAttachment(),
            'is_video' => $message->isVideoAttachment(),
            'is_pinned' => (bool) $message->is_pinned,
            'is_forwarded' => $message->forwarded_from_id !== null,
            'reply_to' => $message->replyTo ? [
                'id' => $message->replyTo->id,
                'user_name' => $message->replyTo->user->name,
                'body' => $message->replyTo->body ?? ($message->replyTo->attachment_name ?: 'Attachment'),
            ] : null,
            'reactions' => $this->formatReactions($message, $authUserId),
            'edited_at' => $message->edited_at?->toIso8601String(),
            'delivered_at' => $message->delivered_at?->toIso8601String(),
            'created_at' => $createdAt?->toIso8601String(),
            'time_formatted' => $createdAt?->format('H:i'),
            'date_label' => $dateLabel,
        ];
    }

    /**
     * @return array<int, array{emoji: string, count: int, reacted_by_me: bool}>
     */
    private function formatReactions(Message $message, int $authUserId): array
    {
        return $message->reactions
            ->groupBy('emoji')
            ->map(fn ($group, $emoji) => [
                'emoji' => $emoji,
                'count' => $group->count(),
                'reacted_by_me' => $group->contains('user_id', $authUserId),
            ])
            ->values()
            ->all();
    }
}
