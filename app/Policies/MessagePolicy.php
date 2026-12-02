<?php

namespace App\Policies;

use App\Models\Message;
use App\Models\User;

class MessagePolicy
{
    /**
     * Only the message author can edit their message.
     */
    public function update(User $user, Message $message): bool
    {
        return $message->user_id === $user->id;
    }

    /**
     * Only the message author can delete their message.
     */
    public function delete(User $user, Message $message): bool
    {
        return $message->user_id === $user->id;
    }
}
