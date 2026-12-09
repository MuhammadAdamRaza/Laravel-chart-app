<?php

namespace App\Http\Controllers;

use App\Models\CallLog;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Story;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ConversationController extends Controller
{
    public function __construct(private readonly ChatService $chatService) {}

    public function index(Request $request): InertiaResponse
    {
        $user = $request->user();
        $sidebar = $this->buildSidebarData($request, $user);

        return Inertia::render('Chat/Index', $this->buildInertiaProps($user, $sidebar));
    }

    public function show(Request $request, Conversation $conversation): InertiaResponse
    {
        $user = $request->user();

        $this->chatService->publishDueScheduledMessages();
        $this->chatService->markAsRead($conversation, $user);

        $conversation->messages()
            ->where('user_id', '!=', $user->id)
            ->whereNull('delivered_at')
            ->update(['delivered_at' => now()]);

        $sidebar = $this->buildSidebarData($request, $user);

        $conversation->load(['users:id,name,email,avatar_path,status_text,bio,last_seen_at']);
        $activePivot = $sidebar['allConversations']->firstWhere('id', $conversation->id)?->pivot;
        if ($activePivot) {
            $conversation->setRelation('pivot', $activePivot);
        }

        $totalMessages = $conversation->messages()->count();
        $messages = $conversation->messages()
            ->with(['user:id,name,email,avatar_path', 'replyTo.user:id,name', 'forwardedFrom.user:id,name', 'reactions'])
            ->latest('id')
            ->take(50)
            ->get()
            ->reverse()
            ->values();

        $pinnedMessages = $conversation->pinnedMessages()->with('user:id,name')->get();
        $polls = $conversation->polls()->with(['user:id,name', 'options.votes'])->get();
        $starredIds = $user->starredMessages()->pluck('messages.id');

        $rawLastReadAt = $conversation->users
            ->where('id', '!=', $user->id)
            ->pluck('pivot.last_read_at')
            ->filter()
            ->max();

        $otherLastReadAt = $rawLastReadAt ? Carbon::parse($rawLastReadAt) : null;

        $directPeer = ! $conversation->is_group
            ? $conversation->users->firstWhere('id', '!=', $user->id)
            : null;

        return Inertia::render('Chat/Index', $this->buildInertiaProps(
            $user,
            $sidebar,
            $conversation,
            $messages,
            $polls,
            $pinnedMessages,
            $starredIds,
            $totalMessages > $messages->count(),
            $otherLastReadAt,
            $directPeer,
        ));
    }

    public function storeDirect(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $recipient = User::findOrFail($validated['user_id']);

        if ($recipient->id === $request->user()->id) {
            return back()->withErrors(['user_id' => 'Cannot start a direct chat with yourself.']);
        }

        $conversation = $this->chatService->findOrCreateDirectConversation(
            $request->user(),
            $recipient
        );

        return redirect()->route('conversations.show', $conversation);
    }

    public function storeGroup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['integer', 'exists:users,id'],
            'is_broadcast' => ['nullable', 'boolean'],
        ]);

        $conversation = $this->chatService->createGroupConversation(
            $request->user(),
            $validated['name'],
            $validated['user_ids'],
            $request->boolean('is_broadcast')
        );

        return redirect()->route('conversations.show', $conversation);
    }

    public function addMember(Request $request, Conversation $conversation): RedirectResponse
    {
        if (! $conversation->is_group) {
            abort(422, 'Cannot add members to a direct conversation.');
        }

        $this->ensureGroupAdmin($conversation, $request->user());

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $conversation->users()->syncWithoutDetaching([$validated['user_id']]);

        return back();
    }

    public function removeMember(Request $request, Conversation $conversation, User $member): RedirectResponse
    {
        if (! $conversation->is_group) {
            abort(422, 'Cannot remove members from a direct conversation.');
        }

        if ($member->id !== $request->user()->id) {
            $this->ensureGroupAdmin($conversation, $request->user());
        }

        if ($conversation->users()->count() <= 2) {
            return back()->withErrors(['member' => 'A group must have at least 2 members.']);
        }

        $conversation->users()->detach($member->id);

        if ($member->id === $request->user()->id) {
            return redirect()->route('conversations.index');
        }

        return back();
    }

    public function togglePin(Request $request, Conversation $conversation): RedirectResponse
    {
        $user = $request->user();
        $pivot = $user->conversations()->where('conversations.id', $conversation->id)->first()?->pivot;
        $user->conversations()->updateExistingPivot($conversation->id, [
            'is_pinned' => ! ($pivot?->is_pinned ?? false),
        ]);

        return back();
    }

    public function toggleMute(Request $request, Conversation $conversation): RedirectResponse
    {
        $user = $request->user();
        $pivot = $user->conversations()->where('conversations.id', $conversation->id)->first()?->pivot;
        $user->conversations()->updateExistingPivot($conversation->id, [
            'is_muted' => ! ($pivot?->is_muted ?? false),
        ]);

        return back();
    }

    public function toggleArchive(Request $request, Conversation $conversation): RedirectResponse
    {
        $user = $request->user();
        $pivot = $user->conversations()->where('conversations.id', $conversation->id)->first()?->pivot;
        $user->conversations()->updateExistingPivot($conversation->id, [
            'is_archived' => ! ($pivot?->is_archived ?? false),
        ]);

        return redirect()->route('conversations.index');
    }

    public function updateDisappearingTimer(Request $request, Conversation $conversation): RedirectResponse
    {
        if ($conversation->is_group) {
            $this->ensureGroupAdmin($conversation, $request->user());
        }

        $validated = $request->validate([
            'disappearing_after_seconds' => ['required', 'integer', 'in:0,3600,86400,604800'],
        ]);

        $seconds = (int) $validated['disappearing_after_seconds'];
        $conversation->update([
            'disappearing_after_seconds' => $seconds > 0 ? $seconds : null,
        ]);

        return back()->with('status', 'Disappearing messages timer updated.');
    }

    public function generateInviteLink(Request $request, Conversation $conversation): RedirectResponse
    {
        if (! $conversation->is_group) {
            abort(422, 'Invite links are only available for group chats.');
        }

        $this->ensureGroupAdmin($conversation, $request->user());

        $conversation->update([
            'invite_token' => Str::random(32),
        ]);

        return back()->with('status', 'Group invite link generated.');
    }

    public function joinByInvite(Request $request, string $token): RedirectResponse
    {
        $conversation = Conversation::where('invite_token', $token)
            ->where('is_group', true)
            ->firstOrFail();

        $conversation->users()->syncWithoutDetaching([$request->user()->id]);

        return redirect()->route('conversations.show', $conversation)
            ->with('status', 'Joined group via invite link.');
    }

    public function export(Request $request, Conversation $conversation): Response
    {
        $title = $conversation->displayNameFor($request->user());
        $lines = $conversation->messages()
            ->with('user:id,name')
            ->get()
            ->map(function ($m) {
                $time = $m->created_at?->format('Y-m-d H:i') ?? '';
                $text = $m->body ?? ($m->attachment_name ? '[Attachment: '.$m->attachment_name.']' : '');

                return "[{$time}] {$m->user->name}: {$text}";
            })
            ->implode("\n");

        $filename = Str::slug($title ?: 'chat').'-export.txt';

        return response($lines, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSidebarData(Request $request, User $user): array
    {
        $allConversations = $user->conversations()
            ->with(['users:id,name,email,avatar_path,status_text,bio,last_seen_at', 'latestMessage.user:id,name'])
            ->orderByDesc('conversation_user.is_pinned')
            ->orderByDesc('updated_at')
            ->get();

        $conversations = $allConversations->filter(fn ($c) => ! ($c->pivot->is_archived ?? false));
        $archivedConversations = $allConversations->filter(fn ($c) => (bool) ($c->pivot->is_archived ?? false));

        $unreadCounts = DB::table('messages')
            ->join('conversation_user', function ($join) use ($user) {
                $join->on('messages.conversation_id', '=', 'conversation_user.conversation_id')
                    ->where('conversation_user.user_id', '=', $user->id);
            })
            ->where('messages.user_id', '!=', $user->id)
            ->where('messages.is_published', true)
            ->where(fn ($q) => $q->whereNull('messages.expires_at')->orWhere('messages.expires_at', '>', now()))
            ->where(fn ($q) => $q->whereNull('conversation_user.last_read_at')->orWhereColumn('messages.created_at', '>', 'conversation_user.last_read_at'))
            ->groupBy('messages.conversation_id')
            ->selectRaw('messages.conversation_id, COUNT(*) as unread_count')
            ->pluck('unread_count', 'conversation_id')
            ->map(fn ($v) => (int) $v)
            ->all();

        $stories = Story::with(['user:id,name,avatar_path', 'views:id,name,avatar_path'])
            ->where('expires_at', '>', now())
            ->latest('id')
            ->get();

        $contacts = $user->contacts()->orderBy('name')->get(['users.id', 'users.name', 'users.email', 'users.avatar_path', 'users.status_text', 'users.last_seen_at']);
        $directContacts = $this->resolveDirectContacts($user, $allConversations, $contacts);

        $accountIds = collect($request->session()->get('auth_accounts', [$user->id]))->push($user->id)->unique()->all();
        $loggedAccounts = User::whereIn('id', $accountIds)->orderBy('name')->get(['id', 'name', 'email', 'avatar_path']);

        $callLogs = CallLog::with(['caller:id,name,avatar_path', 'callee:id,name,avatar_path'])
            ->where(fn ($q) => $q->where('caller_id', $user->id)->orWhere('callee_id', $user->id))
            ->latest('id')
            ->take(25)
            ->get();

        return [
            'allConversations' => $allConversations,
            'conversations' => $conversations,
            'archivedConversations' => $archivedConversations,
            'unreadCounts' => $unreadCounts,
            'directContacts' => $directContacts,
            'loggedAccounts' => $loggedAccounts,
            'callLogs' => $callLogs,
            'stories' => $stories,
            'contacts' => $contacts,
            'notifications' => $user->unreadNotifications()->latest()->take(10)->get(),
        ];
    }

    private function ensureGroupAdmin(Conversation $conversation, User $user): void
    {
        if ($conversation->created_by !== null && $conversation->created_by !== $user->id) {
            abort(403, 'Only the group admin can perform this action.');
        }
    }

    /**
     * Collect recent direct chat peers first, followed by saved contacts.
     */
    private function resolveDirectContacts(User $user, $allConversations, $contacts)
    {
        $recentPeers = $allConversations
            ->where('is_group', false)
            ->map(fn ($c) => $c->users->firstWhere('id', '!=', $user->id))
            ->filter();

        return $recentPeers
            ->concat($contacts)
            ->unique('id')
            ->values();
    }

    private function buildInertiaProps(
        User $user,
        array $sidebar,
        ?Conversation $activeConversation = null,
        $messages = null,
        $polls = null,
        $pinnedMessages = null,
        $starredIds = null,
        bool $hasOlderMessages = false,
        ?Carbon $otherLastReadAt = null,
        ?User $directPeer = null,
    ): array {
        $mapConv = function (Conversation $conv) use ($user, $sidebar, $activeConversation) {
            $peer = ! $conv->is_group ? $conv->users->firstWhere('id', '!=', $user->id) : null;
            $latest = $conv->latestMessage;
            $isActive = $activeConversation && $activeConversation->id === $conv->id;

            return [
                'id' => $conv->id,
                'title' => $conv->displayNameFor($user),
                'is_group' => (bool) $conv->is_group,
                'is_broadcast' => (bool) $conv->is_broadcast,
                'is_pinned' => (bool) ($conv->pivot->is_pinned ?? false),
                'is_muted' => (bool) ($conv->pivot->is_muted ?? false),
                'is_archived' => (bool) ($conv->pivot->is_archived ?? false),
                'peer_avatar_url' => $peer?->avatarUrl(),
                'peer_online' => (bool) ($peer?->isOnline()),
                'latest_sender' => $latest ? ($latest->user_id === $user->id ? 'You' : $latest->user?->name) : null,
                'latest_preview' => $latest ? ($latest->body ?? ($latest->attachment_name ? 'Attachment: ' . $latest->attachment_name : null)) : null,
                'latest_time' => $latest?->created_at?->format('H:i'),
                'unread_count' => $isActive ? 0 : ($sidebar['unreadCounts'][$conv->id] ?? 0),
            ];
        };

        $mapContact = fn (User $u) => [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'avatar_url' => $u->avatarUrl(),
            'status_text' => $u->status_text,
            'is_online' => $u->isOnline(),
        ];

        $starredSet = collect($starredIds ?? []);

        return [
            'authUser' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatar_url' => $user->avatarUrl(),
                'status_text' => $user->status_text,
                'bio' => $user->bio,
                'two_factor_enabled' => (bool) $user->two_factor_enabled,
            ],
            'conversations' => $sidebar['conversations']->map($mapConv)->values(),
            'archivedConversations' => $sidebar['archivedConversations']->map($mapConv)->values(),
            'activeConversation' => $activeConversation ? [
                'id' => $activeConversation->id,
                'name' => $activeConversation->name,
                'title' => $activeConversation->displayNameFor($user),
                'is_group' => (bool) $activeConversation->is_group,
                'is_broadcast' => (bool) $activeConversation->is_broadcast,
                'can_post_broadcast' => ! $activeConversation->is_broadcast || $activeConversation->created_by === $user->id,
                'is_pinned' => (bool) ($activeConversation->pivot->is_pinned ?? false),
                'is_muted' => (bool) ($activeConversation->pivot->is_muted ?? false),
                'is_archived' => (bool) ($activeConversation->pivot->is_archived ?? false),
                'disappearing_after_seconds' => $activeConversation->disappearing_after_seconds,
                'invite_url' => $activeConversation->invite_token ? route('conversations.join', $activeConversation->invite_token) : null,
                'subtitle' => $activeConversation->is_group
                    ? $activeConversation->users->count() . ' members • ' . $activeConversation->users->pluck('name')->join(', ')
                    : ($directPeer ? $directPeer->lastSeenLabel() . ($directPeer->status_text ? ' • ' . $directPeer->status_text : '') : 'Private conversation'),
                'members' => $activeConversation->users->map(fn ($m) => ['id' => $m->id, 'name' => $m->name])->values(),
            ] : null,
            'directPeer' => $directPeer ? [
                'id' => $directPeer->id,
                'name' => $directPeer->name,
                'email' => $directPeer->email,
                'avatar_url' => $directPeer->avatarUrl(),
                'last_seen' => $directPeer->lastSeenLabel(),
                'status_text' => $directPeer->status_text,
                'bio' => $directPeer->bio,
            ] : null,
            'messages' => collect($messages ?? [])->map(function (Message $m) use ($user, $starredSet) {
                $createdAt = $m->created_at;
                $dateLabel = match (true) {
                    $createdAt?->isToday() => 'Today',
                    $createdAt?->isYesterday() => 'Yesterday',
                    default => $createdAt?->format('M j, Y') ?? '',
                };

                return [
                    'id' => $m->id,
                    'conversation_id' => $m->conversation_id,
                    'user_id' => $m->user_id,
                    'user_name' => $m->user?->name ?? 'User',
                    'body' => $m->body,
                    'attachment_url' => $m->attachmentUrl(),
                    'attachment_name' => $m->attachment_name,
                    'attachment_mime' => $m->attachment_mime,
                    'is_image' => $m->isImageAttachment(),
                    'is_audio' => $m->isAudioAttachment(),
                    'is_video' => $m->isVideoAttachment(),
                    'is_pinned' => (bool) $m->is_pinned,
                    'is_forwarded' => $m->forwarded_from_id !== null,
                    'reply_to' => $m->replyTo ? [
                        'id' => $m->replyTo->id,
                        'user_name' => $m->replyTo->user?->name ?? 'User',
                        'body' => $m->replyTo->body ?? ($m->replyTo->attachment_name ?: 'Attachment'),
                    ] : null,
                    'reactions' => $m->reactions->groupBy('emoji')->map(fn ($items, $emoji) => [
                        'emoji' => $emoji,
                        'count' => $items->count(),
                        'reacted_by_me' => $items->contains('user_id', $user->id),
                    ])->values()->all(),
                    'edited_at' => $m->edited_at?->toIso8601String(),
                    'delivered_at' => $m->delivered_at?->toIso8601String(),
                    'created_at' => $createdAt?->toIso8601String(),
                    'time_formatted' => $createdAt?->format('H:i'),
                    'date_label' => $dateLabel,
                    'is_starred' => $starredSet->contains($m->id),
                ];
            })->values(),
            'hasOlderMessages' => $hasOlderMessages,
            'otherLastReadAt' => $otherLastReadAt?->toIso8601String(),
            'pinnedMessages' => collect($pinnedMessages ?? [])->map(fn ($p) => [
                'id' => $p->id,
                'user_name' => $p->user?->name,
                'preview' => $p->body ?? ($p->attachment_name ?: 'Attachment'),
            ])->values(),
            'polls' => collect($polls ?? [])->map(function ($poll) use ($user) {
                $totalVotes = $poll->options->sum(fn ($o) => $o->votes->count());
                $myVote = $poll->options->flatMap->votes->firstWhere('user_id', $user->id);

                return [
                    'id' => $poll->id,
                    'question' => $poll->question,
                    'user_name' => $poll->user?->name,
                    'total_votes' => $totalVotes,
                    'options' => $poll->options->map(function ($opt) use ($totalVotes, $myVote) {
                        $count = $opt->votes->count();

                        return [
                            'id' => $opt->id,
                            'label' => $opt->label,
                            'count' => $count,
                            'pct' => $totalVotes > 0 ? round(($count / $totalVotes) * 100) : 0,
                            'is_my_choice' => $myVote && $myVote->poll_option_id === $opt->id,
                        ];
                    })->values(),
                ];
            })->values(),
            'notifications' => $sidebar['notifications']->map(fn ($n) => [
                'id' => $n->id,
                'conversation_id' => $n->data['conversation_id'] ?? null,
                'sender_name' => $n->data['sender_name'] ?? 'New message',
                'preview' => $n->data['preview'] ?? '',
            ])->values(),
            'stories' => $sidebar['stories']->map(fn ($s) => [
                'id' => $s->id,
                'user_name' => $s->user?->name ?? 'User',
                'user_avatar' => $s->user?->avatarUrl(),
                'caption' => $s->caption,
                'media_url' => $s->mediaUrl(),
                'media_mime' => $s->media_mime,
                'is_own' => $s->user_id === $user->id,
                'views_count' => $s->user_id === $user->id ? $s->views->count() : 0,
                'viewers' => $s->user_id === $user->id
                    ? $s->views->map(fn ($v) => [
                        'id' => $v->id,
                        'name' => $v->name,
                        'avatar_url' => $v->avatarUrl(),
                        'viewed_at' => $v->pivot?->viewed_at ? Carbon::parse($v->pivot->viewed_at)->diffForHumans() : 'Just now',
                    ])->values()
                    : [],
            ])->values(),
            'contacts' => $sidebar['contacts']->map($mapContact)->values(),
            'directContacts' => $sidebar['directContacts']->map($mapContact)->values(),
            'callLogs' => $sidebar['callLogs']->map(function ($c) use ($user) {
                $isOutgoing = $c->caller_id === $user->id;
                $peerUser = $isOutgoing ? $c->callee : $c->caller;

                return [
                    'id' => $c->id,
                    'conversation_id' => $c->conversation_id,
                    'peer_name' => $peerUser?->name ?? 'Unknown',
                    'is_outgoing' => $isOutgoing,
                    'is_video' => (bool) $c->is_video,
                    'status' => $c->status,
                    'time_ago' => $c->created_at?->diffForHumans(),
                ];
            })->values(),
            'loggedAccounts' => $sidebar['loggedAccounts']->map(fn ($a) => [
                'id' => $a->id,
                'name' => $a->name,
                'email' => $a->email,
            ])->values(),
            'isBlockedByMe' => $directPeer ? $user->hasBlocked($directPeer) : false,
            'isBlockedWithPeer' => $directPeer ? $user->isBlockedWith($directPeer) : false,
        ];
    }
}
