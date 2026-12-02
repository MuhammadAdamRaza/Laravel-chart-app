<?php

namespace App\Services;

use App\Events\MessageSent;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Notifications\NewMessageNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class ChatService
{
    /**
     * Persist a message (with optional reply, attachment, schedule, and disappearing timer).
     */
    public function sendMessage(
        Conversation $conversation,
        User $sender,
        ?string $body = null,
        ?int $replyToId = null,
        ?UploadedFile $attachment = null,
        ?Carbon $scheduledAt = null
    ): Message {
        $validReplyId = null;
        if ($replyToId !== null) {
            $validReplyId = $conversation->messages()
                ->where('id', $replyToId)
                ->value('id');
        }

        $attachmentData = [
            'attachment_path' => null,
            'attachment_name' => null,
            'attachment_mime' => null,
            'attachment_size' => null,
        ];

        if ($attachment !== null) {
            $attachmentData = [
                'attachment_path' => $attachment->store('chat-attachments/'.$conversation->id, 'public'),
                'attachment_name' => $attachment->getClientOriginalName(),
                'attachment_mime' => $attachment->getMimeType(),
                'attachment_size' => $attachment->getSize(),
            ];
        }

        $isScheduled = $scheduledAt !== null && $scheduledAt->isFuture();
        $expiresAt = $conversation->disappearing_after_seconds
            ? ($isScheduled ? $scheduledAt->copy() : now())->addSeconds($conversation->disappearing_after_seconds)
            : null;

        $message = $conversation->messages()->create([
            'user_id' => $sender->id,
            'reply_to_id' => $validReplyId,
            'body' => $body !== null && trim($body) !== '' ? trim($body) : null,
            'scheduled_at' => $isScheduled ? $scheduledAt : null,
            'is_published' => ! $isScheduled,
            'expires_at' => $expiresAt,
            ...$attachmentData,
        ]);

        if ($isScheduled) {
            return $message;
        }

        $conversation->touch();
        $this->markAsRead($conversation, $sender);

        $message->load(['user:id,name,email,avatar_path', 'replyTo.user:id,name', 'forwardedFrom.user:id,name', 'reactions']);

        broadcast(new MessageSent($message))->toOthers();

        $mentionedNames = [];
        if ($message->body) {
            preg_match_all('/@([\p{L}0-9_]+)/u', $message->body, $matches);
            $mentionedNames = collect($matches[1] ?? [])->map(fn ($n) => mb_strtolower($n))->all();
        }

        $recipients = $conversation->users()
            ->where('users.id', '!=', $sender->id)
            ->get()
            ->filter(function (User $recipient) use ($mentionedNames): bool {
                $isMentioned = in_array(mb_strtolower(str_replace(' ', '', $recipient->name)), $mentionedNames, true)
                    || in_array(mb_strtolower(explode(' ', $recipient->name)[0]), $mentionedNames, true);

                return $isMentioned || ! ($recipient->pivot?->is_muted ?? false);
            });

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new NewMessageNotification($message));
        }

        return $message;
    }

    /**
     * Forward an existing message into another conversation.
     */
    public function forwardMessage(Message $source, Conversation $targetConversation, User $sender): Message
    {
        $message = $targetConversation->messages()->create([
            'user_id' => $sender->id,
            'forwarded_from_id' => $source->id,
            'body' => $source->body,
            'attachment_path' => $source->attachment_path,
            'attachment_name' => $source->attachment_name,
            'attachment_mime' => $source->attachment_mime,
            'attachment_size' => $source->attachment_size,
        ]);

        $targetConversation->touch();
        $this->markAsRead($targetConversation, $sender);

        $message->load(['user:id,name,email,avatar_path', 'replyTo.user:id,name', 'forwardedFrom.user:id,name', 'reactions']);
        broadcast(new MessageSent($message))->toOthers();

        return $message;
    }

    /**
     * Find an existing 1-to-1 conversation between two users or create one.
     */
    public function findOrCreateDirectConversation(User $authUser, User $recipient): Conversation
    {
        $existing = Conversation::query()
            ->where('is_group', false)
            ->whereHas('users', fn ($q) => $q->where('users.id', $authUser->id))
            ->whereHas('users', fn ($q) => $q->where('users.id', $recipient->id))
            ->has('users', '=', 2)
            ->first();

        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($authUser, $recipient): Conversation {
            $conversation = Conversation::create(['is_group' => false]);
            $conversation->users()->attach([$authUser->id, $recipient->id]);

            return $conversation;
        });
    }

    /**
     * Create a named group conversation with the given member IDs.
     *
     * @param  array<int, int>  $memberIds
     */
    public function createGroupConversation(User $creator, string $name, array $memberIds, bool $isBroadcast = false): Conversation
    {
        $uniqueIds = collect($memberIds)
            ->push($creator->id)
            ->unique()
            ->values()
            ->all();

        return DB::transaction(function () use ($creator, $name, $uniqueIds, $isBroadcast): Conversation {
            $conversation = Conversation::create([
                'name' => trim($name),
                'is_group' => true,
                'is_broadcast' => $isBroadcast,
                'created_by' => $creator->id,
            ]);

            $conversation->users()->attach($uniqueIds);

            return $conversation;
        });
    }

    /**
     * Update the authenticated user's last_read_at pivot timestamp.
     */
    public function markAsRead(Conversation $conversation, User $user): void
    {
        $conversation->users()->updateExistingPivot($user->id, [
            'last_read_at' => now(),
        ]);
    }

    /**
     * Publish any scheduled messages whose scheduled_at has arrived.
     */
    public function publishDueScheduledMessages(): void
    {
        Message::query()
            ->where('is_published', false)
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            ->update(['is_published' => true]);
    }
}
