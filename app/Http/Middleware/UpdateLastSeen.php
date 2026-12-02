<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class UpdateLastSeen
{
    /**
     * Track authenticated user activity, throttled to once every 30 seconds.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            $cacheKey = 'user_last_seen:'.$user->id;
            if (! Cache::has($cacheKey)) {
                $user->forceFill(['last_seen_at' => now()])->saveQuietly();
                Cache::put($cacheKey, true, now()->addSeconds(30));
            }
        }

        return $next($request);
    }
}
