<?php

namespace App\Http\Controllers;

use App\Models\CallLog;
use App\Models\Conversation;
use App\Models\Story;
use App\Models\User;
use App\Services\ChatService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ConversationController extends Controller
{
    public function __construct(private readonly ChatService $chatService) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $allConversations = $user->conversations()
            ->with(['users:id,name,email,avatar_path,status_text,bio,last_seen_at', 'latestMessage.user:id,name'])
            ->orderByDesc('conversation_user.is_pinned')
            ->orderByDesc('updated_at')
            ->get();

        $conversations = $allConversations->filter(fn ($c) => ! ($c->pivot->is_archived ?? false));
        $archivedConversations = $allConversations->filter(fn ($c) => (bool) ($c->pivot->is_archived ?? false));

        $otherUsers = User::query()
            ->where('id', '!=', $user->id)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'avatar_path', 'status_text', 'bio']);

        $stories = Story::with('user:id,name,avatar_path')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->get();

        $contacts = $user->contacts()->orderBy('name')->get(['users.id', 'users.name', 'users.email', 'users.avatar_path', 'users.status_text']);
        $directContacts = $this->resolveDirectContacts($user, $allConversations, $contacts);
        $accountIds = collect($request->session()->get('auth_accounts', [$user->id]))->push($user->id)->unique()->all();
        $loggedAccounts = User::whereIn('id', $accountIds)->orderBy('name')->get(['id', 'name', 'email', 'avatar_path']);
        $callLogs = CallLog::with(['caller:id,name,avatar_path', 'callee:id,name,avatar_path'])
            ->where(fn ($q) => $q->where('caller_id', $user->id)->orWhere('callee_id', $user->id))
            ->latest('id')
            ->take(25)
            ->get();

        return view('chat.index', [
            'conversations' => $conversations,
            'archivedConversations' => $archivedConversations,
            'activeConversation' => null,
            'messages' => collect(),
            'polls' => collect(),
            'pinnedMessages' => collect(),
            'starredIds' => collect(),
            'hasOlderMessages' => false,
            'otherLastReadAt' => null,
            'otherUsers' => $otherUsers,
            'directContacts' => $directContacts,
            'loggedAccounts' => $loggedAccounts,
            'callLogs' => $callLogs,
            'stories' => $stories,
            'contacts' => $contacts,
            'directPeer' => null,
            'isBlockedByMe' => false,
            'isBlockedWithPeer' => false,
            'notifications' => $user->unreadNotifications()->latest()->take(10)->get(),
        ]);
    }

    public function show(Request $request, Conversation $conversation): View
    {
        $user = $request->user();

        $this->chatService->publishDueScheduledMessages();
        $this->chatService->markAsRead($conversation, $user);

        $conversation->messages()
            ->where('user_id', '!=', $user->id)
            ->whereNull('delivered_at')
            ->update(['delivered_at' => now()]);

        $allConversations = $user->conversations()
            ->with(['users:id,name,email,avatar_path,status_text,bio,last_seen_at', 'latestMessage.user:id,name'])
            ->orderByDesc('conversation_user.is_pinned')
            ->orderByDesc('updated_at')
            ->get();

        $conversations = $allConversations->filter(fn ($c) => ! ($c->pivot->is_archived ?? false));
        $archivedConversations = $allConversations->filter(fn ($c) => (bool) ($c->pivot->is_archived ?? false));

        $conversation->load(['users:id,name,email,avatar_path,status_text,bio,last_seen_at']);
        $activePivot = $allConversations->firstWhere('id', $conversation->id)?->pivot;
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

        $otherUsers = User::query()
            ->where('id', '!=', $user->id)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'avatar_path', 'status_text', 'bio']);

        $stories = Story::with('user:id,name,avatar_path')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->get();

        $contacts = $user->contacts()->orderBy('name')->get(['users.id', 'users.name', 'users.email', 'users.avatar_path', 'users.status_text']);
        $directContacts = $this->resolveDirectContacts($user, $allConversations, $contacts);
        $accountIds = collect($request->session()->get('auth_accounts', [$user->id]))->push($user->id)->unique()->all();
        $loggedAccounts = User::whereIn('id', $accountIds)->orderBy('name')->get(['id', 'name', 'email', 'avatar_path']);
        $callLogs = CallLog::with(['caller:id,name,avatar_path', 'callee:id,name,avatar_path'])
            ->where(fn ($q) => $q->where('caller_id', $user->id)->orWhere('callee_id', $user->id))
            ->latest('id')
            ->take(25)
            ->get();

        return view('chat.index', [
            'conversations' => $conversations,
            'archivedConversations' => $archivedConversations,
            'activeConversation' => $conversation,
            'messages' => $messages,
            'polls' => $polls,
            'pinnedMessages' => $pinnedMessages,
            'starredIds' => $starredIds,
            'hasOlderMessages' => $totalMessages > $messages->count(),
            'otherLastReadAt' => $otherLastReadAt,
            'otherUsers' => $otherUsers,
            'directContacts' => $directContacts,
            'loggedAccounts' => $loggedAccounts,
            'callLogs' => $callLogs,
            'stories' => $stories,
            'contacts' => $contacts,
            'directPeer' => $directPeer,
            'isBlockedByMe' => $directPeer ? $user->hasBlocked($directPeer) : false,
            'isBlockedWithPeer' => $directPeer ? $user->isBlockedWith($directPeer) : false,
            'notifications' => $user->unreadNotifications()->latest()->take(10)->get(),
        ]);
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
}
