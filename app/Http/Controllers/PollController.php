<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Poll;
use App\Models\PollVote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PollController extends Controller
{
    public function store(Request $request, Conversation $conversation): RedirectResponse
    {
        $filteredOptions = collect($request->input('options', []))
            ->map(fn ($opt) => is_string($opt) ? trim($opt) : '')
            ->filter(fn (string $opt) => $opt !== '')
            ->values()
            ->all();

        $request->merge(['options' => $filteredOptions]);

        $validated = $request->validate([
            'question' => ['required', 'string', 'max:255'],
            'options' => ['required', 'array', 'min:2', 'max:6'],
            'options.*' => ['required', 'string', 'max:120'],
        ]);

        DB::transaction(function () use ($request, $conversation, $validated): void {
            $poll = $conversation->polls()->create([
                'user_id' => $request->user()->id,
                'question' => trim($validated['question']),
            ]);

            foreach ($validated['options'] as $label) {
                $poll->options()->create(['label' => $label]);
            }
        });

        return back();
    }

    public function vote(Request $request, Poll $poll): RedirectResponse
    {
        $user = $request->user();

        if (! $poll->conversation->users()->where('users.id', $user->id)->exists()) {
            abort(403);
        }

        $validated = $request->validate([
            'poll_option_id' => ['required', 'integer', 'exists:poll_options,id'],
        ]);

        if (! $poll->options()->where('id', $validated['poll_option_id'])->exists()) {
            abort(422, 'Option does not belong to this poll.');
        }

        PollVote::updateOrCreate(
            ['poll_id' => $poll->id, 'user_id' => $user->id],
            ['poll_option_id' => $validated['poll_option_id']]
        );

        return back();
    }
}
