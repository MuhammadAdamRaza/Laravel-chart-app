<?php

namespace App\Http\Controllers;

use App\Models\Story;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class StoryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'caption' => ['nullable', 'required_without:media', 'string', 'max:255'],
            'media' => [
                'nullable',
                'file',
                'max:10240',
                'mimes:jpg,jpeg,png,gif,webp,mp4,webm',
                'mimetypes:image/jpeg,image/png,image/gif,image/webp,video/mp4,video/webm',
            ],
        ]);

        $mediaPath = null;
        $mediaMime = null;
        if ($request->hasFile('media')) {
            $file = $request->file('media');
            $mediaPath = $file->store('stories/'.$request->user()->id, 'public');
            $mediaMime = $file->getMimeType();
        }

        Story::create([
            'user_id' => $request->user()->id,
            'caption' => isset($validated['caption']) ? trim($validated['caption']) : null,
            'media_path' => $mediaPath,
            'media_mime' => $mediaMime,
            'expires_at' => now()->addHours(24),
        ]);

        return back()->with('status', 'Story posted for 24 hours.');
    }

    public function view(Request $request, Story $story): JsonResponse
    {
        $user = $request->user();

        if ($story->user_id !== $user->id) {
            $story->views()->syncWithoutDetaching([
                $user->id => ['viewed_at' => now()],
            ]);
        }

        return response()->json([
            'views_count' => $story->views()->count(),
        ]);
    }

    public function destroy(Request $request, Story $story): RedirectResponse
    {
        if ($story->user_id !== $request->user()->id) {
            abort(403);
        }

        if ($story->media_path) {
            Storage::disk('public')->delete($story->media_path);
        }

        $story->delete();

        return back()->with('status', 'Story removed.');
    }
}
