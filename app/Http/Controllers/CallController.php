<?php

namespace App\Http\Controllers;

use App\Models\CallLog;
use App\Models\Conversation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CallController extends Controller
{
    public function signal(Request $request, Conversation $conversation): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'type' => ['required', 'string', 'in:offer,answer,ice,hangup,reject'],
            'payload' => ['nullable', 'array'],
            'is_video' => ['nullable', 'boolean'],
        ]);

        $recipients = $conversation->users()
            ->where('users.id', '!=', $user->id)
            ->pluck('users.id');

        $event = [
            'conversation_id' => $conversation->id,
            'type' => $validated['type'],
            'payload' => $validated['payload'] ?? null,
            'is_video' => (bool) ($validated['is_video'] ?? false),
            'from_id' => $user->id,
            'from_name' => $user->name,
        ];

        foreach ($recipients as $recipientId) {
            $key = "call_signals:{$conversation->id}:{$recipientId}";
            $queue = Cache::get($key, []);
            $queue[] = $event;
            Cache::put($key, $queue, now()->addSeconds(60));

            if ($validated['type'] === 'offer') {
                Cache::put("incoming_call:{$recipientId}", $event, now()->addSeconds(45));
                CallLog::create([
                    'conversation_id' => $conversation->id,
                    'caller_id' => $user->id,
                    'callee_id' => $recipientId,
                    'is_video' => (bool) ($validated['is_video'] ?? false),
                    'status' => 'ringing',
                ]);
            } elseif ($validated['type'] === 'answer') {
                CallLog::where('conversation_id', $conversation->id)
                    ->where('callee_id', $user->id)
                    ->latest('id')
                    ->limit(1)
                    ->update(['status' => 'answered']);
            } elseif (in_array($validated['type'], ['hangup', 'reject'], true)) {
                Cache::forget("incoming_call:{$recipientId}");
                CallLog::where('conversation_id', $conversation->id)
                    ->where('status', 'ringing')
                    ->latest('id')
                    ->limit(1)
                    ->update(['status' => $validated['type'] === 'reject' ? 'missed' : 'ended']);
            }
        }

        return response()->json(['ok' => true]);
    }

    public function poll(Request $request, Conversation $conversation): JsonResponse
    {
        $key = "call_signals:{$conversation->id}:{$request->user()->id}";
        $signals = Cache::pull($key, []);

        return response()->json(['signals' => $signals]);
    }

    public function incoming(Request $request): JsonResponse
    {
        $call = Cache::get("incoming_call:{$request->user()->id}");

        return response()->json(['call' => $call]);
    }
}
