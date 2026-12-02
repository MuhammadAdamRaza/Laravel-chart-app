<?php

namespace App\Http\Middleware;

use App\Models\Conversation;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureConversationMember
{
    /**
     * Ensure the authenticated user belongs to the target conversation.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $conversation = $request->route('conversation');

        if (! $conversation instanceof Conversation) {
            $conversation = Conversation::findOrFail($conversation);
        }

        $user = $request->user();

        if (! $user || ! $conversation->users()->where('users.id', $user->id)->exists()) {
            abort(403, 'You are not a member of this conversation.');
        }

        return $next($request);
    }
}
