<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\TwoFactorCodeNotification;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): InertiaResponse
    {
        return Inertia::render('Auth/Login', ['addingAccount' => false]);
    }

    public function showAddAccount(): InertiaResponse
    {
        return Inertia::render('Auth/Login', ['addingAccount' => true]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $accounts = $request->session()->get('auth_accounts', []);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Invalid email or password.'])
                ->onlyInput('email');
        }

        $user = Auth::user();

        if ($user->two_factor_enabled) {
            $remember = $request->boolean('remember');
            Auth::logout();

            $code = (string) random_int(100000, 999999);
            $user->forceFill([
                'two_factor_code' => Hash::make($code),
                'two_factor_expires_at' => now()->addMinutes(10),
            ])->save();

            $user->notify(new TwoFactorCodeNotification($code));

            $request->session()->put('2fa:user_id', $user->id);
            $request->session()->put('2fa:remember', $remember);
            $request->session()->put('auth_accounts', $accounts);

            return redirect()->route('two-factor.show');
        }

        $request->session()->regenerate();
        $this->rememberAccountInSession($request, $user->id, $accounts);

        return redirect()->route('conversations.index', ['as' => $user->id]);
    }

    public function addAccountLogin(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $currentId = $request->user()?->id;
        $accounts = collect($request->session()->get('auth_accounts', []))
            ->when($currentId, fn ($c) => $c->push($currentId))
            ->unique()
            ->values()
            ->all();

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            if ($currentId) {
                Auth::loginUsingId($currentId);
            }

            return back()
                ->withErrors(['email' => 'Invalid email or password.'])
                ->onlyInput('email');
        }

        $newUser = Auth::user();
        $request->session()->regenerate();
        $this->rememberAccountInSession($request, $newUser->id, $accounts);

        return redirect()->route('conversations.index', ['as' => $newUser->id])->with('status', "Switched to {$newUser->name}.");
    }

    public function switchAccount(Request $request, User $user): RedirectResponse
    {
        $accounts = $request->session()->get('auth_accounts', []);

        if (! in_array($user->id, $accounts, true)) {
            abort(403, 'Account is not signed in on this browser.');
        }

        Auth::login($user);
        $request->session()->regenerateToken();

        return redirect()->route('conversations.index', ['as' => $user->id])->with('status', "Switched to {$user->name}.");
    }

    public function showTwoFactor(Request $request): InertiaResponse|RedirectResponse
    {
        if (! $request->session()->has('2fa:user_id')) {
            return redirect()->route('login');
        }

        return Inertia::render('Auth/TwoFactor');
    }

    public function verifyTwoFactor(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $userId = $request->session()->get('2fa:user_id');
        $user = $userId ? User::find($userId) : null;

        if (! $user || ! $user->two_factor_code || $user->two_factor_expires_at?->isPast() || ! Hash::check($request->input('code'), $user->two_factor_code)) {
            return back()->withErrors(['code' => 'Invalid or expired verification code.']);
        }

        $user->forceFill([
            'two_factor_code' => null,
            'two_factor_expires_at' => null,
        ])->save();

        $accounts = $request->session()->get('auth_accounts', []);
        Auth::login($user, (bool) $request->session()->pull('2fa:remember', false));
        $request->session()->forget('2fa:user_id');
        $request->session()->regenerate();
        $this->rememberAccountInSession($request, $user->id, $accounts);

        return redirect()->route('conversations.index', ['as' => $user->id]);
    }

    public function showRegister(): InertiaResponse
    {
        return Inertia::render('Auth/Register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(8)->letters()->numbers(), 'confirmed'],
        ]);

        $accounts = $request->session()->get('auth_accounts', []);
        $user = User::create($validated);

        Auth::login($user);
        $request->session()->regenerate();
        $this->rememberAccountInSession($request, $user->id, $accounts);

        return redirect()->route('conversations.index', ['as' => $user->id]);
    }

    public function logout(Request $request): RedirectResponse
    {
        $currentId = $request->user()?->id;
        $remaining = collect($request->session()->get('auth_accounts', []))
            ->reject(fn ($id) => (int) $id === (int) $currentId)
            ->values()
            ->all();

        Auth::logout();

        if (! empty($remaining)) {
            $nextUser = User::find($remaining[0]);
            if ($nextUser) {
                Auth::login($nextUser);
                $request->session()->put('auth_accounts', $remaining);
                $request->session()->regenerateToken();

                return redirect()->route('conversations.index')->with('status', "Switched to {$nextUser->name}.");
            }
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * @param  array<int, int>  $existing
     */
    private function rememberAccountInSession(Request $request, int $userId, array $existing = []): void
    {
        $accounts = collect($existing)
            ->push($userId)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $request->session()->put('auth_accounts', $accounts);
    }
}
