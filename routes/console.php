<?php

use App\Events\MessageSent;
use App\Models\Message;
use App\Models\Story;
use App\Notifications\NewMessageNotification;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

Artisan::command('messages:publish-scheduled', function () {
    $due = Message::query()
        ->with(['conversation.users', 'user:id,name,email,avatar_path'])
        ->where('is_published', false)
        ->whereNotNull('scheduled_at')
        ->where('scheduled_at', '<=', now())
        ->get();

    foreach ($due as $message) {
        $message->update(['is_published' => true]);
        $message->conversation?->touch();
        broadcast(new MessageSent($message))->toOthers();

        $recipients = $message->conversation?->users
            ->where('id', '!=', $message->user_id)
            ->filter(fn ($u) => ! ($u->pivot?->is_muted ?? false));

        if ($recipients && $recipients->isNotEmpty()) {
            Notification::send($recipients, new NewMessageNotification($message));
        }
    }

    $this->info("Published {$due->count()} scheduled messages.");
})->purpose('Publish due scheduled messages and notify recipients');

Artisan::command('messages:prune-expired', function () {
    $expiredMessages = Message::whereNotNull('expires_at')
        ->where('expires_at', '<=', now())
        ->get();

    foreach ($expiredMessages as $message) {
        $path = $message->attachment_path;
        $message->delete();
        if ($path && ! Message::where('attachment_path', $path)->exists()) {
            Storage::disk('public')->delete($path);
        }
    }

    $expiredStories = Story::where('expires_at', '<=', now())->get();
    foreach ($expiredStories as $story) {
        if ($story->media_path) {
            Storage::disk('public')->delete($story->media_path);
        }
        $story->delete();
    }

    $this->info("Pruned {$expiredMessages->count()} messages and {$expiredStories->count()} stories.");
})->purpose('Delete expired disappearing messages and stories along with orphaned files');

Schedule::command('messages:publish-scheduled')->everyMinute();
Schedule::command('messages:prune-expired')->hourly();
