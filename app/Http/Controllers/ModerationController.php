<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ModerationController extends Controller
{
    public function block(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $authUser = $request->user();

        if ($authUser->id === $user->id) {
            abort(422, 'Cannot block yourself.');
        }

        $authUser->blockedUsers()->syncWithoutDetaching([$user->id]);

        return $request->expectsJson()
            ? response()->json(['blocked' => true])
            : back()->with('status', "{$user->name} has been blocked.");
    }

    public function unblock(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $request->user()->blockedUsers()->detach($user->id);

        return $request->expectsJson()
            ? response()->json(['blocked' => false])
            : back()->with('status', "{$user->name} has been unblocked.");
    }

    public function report(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'reported_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'message_id' => ['nullable', 'integer', 'exists:messages,id'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $reportedUserId = $validated['reported_user_id'] ?? null;
        if (! $reportedUserId && ! empty($validated['message_id'])) {
            $reportedUserId = Message::where('id', $validated['message_id'])->value('user_id');
        }

        Report::create([
            'reporter_id' => $request->user()->id,
            'reported_user_id' => $reportedUserId,
            'message_id' => $validated['message_id'] ?? null,
            'reason' => trim($validated['reason']),
        ]);

        return $request->expectsJson()
            ? response()->json(['reported' => true], 201)
            : back()->with('status', 'Report submitted.');
    }
}
