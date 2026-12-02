<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'status_text' => ['nullable', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:255'],
            'avatar' => ['nullable', 'file', 'max:10240', 'mimes:jpg,jpeg,png,gif,webp', 'mimetypes:image/jpeg,image/png,image/gif,image/webp'],
        ]);

        if ($request->hasFile('avatar')) {
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $user->avatar_path = $request->file('avatar')->store('avatars', 'public');
        }

        $user->name = trim($validated['name']);
        $user->status_text = $validated['status_text'] ? trim($validated['status_text']) : null;
        $user->bio = $validated['bio'] ? trim($validated['bio']) : null;
        $user->save();

        return back()->with('status', 'Profile updated.');
    }

    public function toggleTwoFactor(Request $request): RedirectResponse
    {
        $user = $request->user();
        $user->two_factor_enabled = ! $user->two_factor_enabled;
        $user->two_factor_code = null;
        $user->two_factor_expires_at = null;
        $user->save();

        $label = $user->two_factor_enabled ? 'Two-factor authentication enabled.' : 'Two-factor authentication disabled.';

        return back()->with('status', $label);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', Password::min(8)->letters()->numbers(), 'confirmed'],
        ]);

        $request->user()->forceFill([
            'password' => Hash::make($validated['password']),
        ])->save();

        return back()->with('status', 'Password updated successfully.');
    }
}
