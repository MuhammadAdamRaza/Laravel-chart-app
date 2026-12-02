<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ResolveTabAccount
{
    /**
     * Allow each browser tab to operate as a distinct signed-in account via ?as=<id> or X-Tab-User.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $asId = $request->query('as') ?? $request->input('as') ?? $request->header('X-Tab-User');

        if ($asId !== null && ctype_digit((string) $asId)) {
            $targetId = (int) $asId;
            $allowedAccounts = array_map('intval', $request->session()->get('auth_accounts', []));

            if (in_array($targetId, $allowedAccounts, true) && Auth::id() !== $targetId) {
                $user = User::find($targetId);
                if ($user) {
                    Auth::onceUsingId($user->id);
                }
            } elseif ($request->isMethod('GET') && ! $request->expectsJson() && Auth::check() && ! in_array($targetId, $allowedAccounts, true)) {
                return redirect()->route('accounts.add');
            }
        }

        $response = $next($request);

        if ($asId !== null && ctype_digit((string) $asId) && $response instanceof RedirectResponse) {
            $targetUrl = $response->getTargetUrl();
            $appHost = parse_url(config('app.url'), PHP_URL_HOST);
            $targetHost = parse_url($targetUrl, PHP_URL_HOST);

            if (($targetHost === null || $targetHost === $appHost || $targetHost === $request->getHost()) && ! str_contains($targetUrl, 'as=')) {
                $separator = str_contains($targetUrl, '?') ? '&' : '?';
                $response->setTargetUrl($targetUrl.$separator.'as='.$asId);
            }
        }

        return $response;
    }
}
