<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
        ]);

        $contact = User::where('email', $validated['email'])->firstOrFail();

        if ($contact->id === $request->user()->id) {
            return back()->withErrors(['email' => 'Cannot add yourself as a contact.']);
        }

        $request->user()->contacts()->syncWithoutDetaching([$contact->id]);

        return back()->with('status', "{$contact->name} added to contacts.");
    }

    public function destroy(Request $request, User $contact): RedirectResponse
    {
        $request->user()->contacts()->detach($contact->id);

        return back()->with('status', "{$contact->name} removed from contacts.");
    }
}
