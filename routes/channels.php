<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('conversation.{conversationId}', function (User $user, int $conversationId): bool {
    return $user->conversations()
        ->where('conversations.id', $conversationId)
        ->exists();
});

Broadcast::channel('chat.online', function (User $user): array {
    return [
        'id' => $user->id,
        'name' => $user->name,
    ];
});
