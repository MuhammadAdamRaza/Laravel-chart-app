@extends('layouts.app', ['title' => 'Two-Factor Verification — PulseChat'])

@section('content')
<div class="relative min-h-screen flex flex-col justify-center items-center px-4 py-12 overflow-hidden bg-slate-950">
    <div class="pointer-events-none absolute -top-32 -left-32 w-96 h-96 rounded-full bg-emerald-500/20 blur-3xl"></div>
    <div class="pointer-events-none absolute -bottom-32 -right-32 w-96 h-96 rounded-full bg-teal-500/15 blur-3xl"></div>

    <div class="relative w-full max-w-md">
        <!-- Brand Header -->
        <div class="flex items-center justify-center gap-3 mb-8">
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-emerald-400 to-emerald-600 flex items-center justify-center shadow-lg shadow-emerald-500/30 ring-1 ring-white/20">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
            </div>
            <div>
                <span class="text-2xl font-bold tracking-tight text-white block leading-none">PulseChat</span>
                <span class="text-[11px] font-medium text-emerald-400/90 tracking-wide">Two-Factor Security</span>
            </div>
        </div>

        <div class="bg-white/95 dark:bg-slate-900/95 backdrop-blur-xl rounded-3xl shadow-2xl border border-white/20 dark:border-slate-800 p-8">
            <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">Two-Factor Authentication</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1 mb-6">Enter the 6-digit verification code sent to your email to complete sign in.</p>

            @if ($errors->any())
                <div class="mb-5 rounded-xl bg-red-50 dark:bg-red-950/50 border border-red-200 dark:border-red-900/60 px-4 py-3 text-sm text-red-700 dark:text-red-300">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('two-factor.verify') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="code" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5 text-center">Verification code</label>
                    <input id="code" type="text" name="code" inputmode="numeric" maxlength="6" required autofocus
                        placeholder="000000"
                        class="w-full text-center tracking-[0.5em] font-mono text-xl font-semibold rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/80 px-3.5 py-3 text-slate-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15 transition">
                </div>

                <button type="submit"
                    class="w-full rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 px-4 py-2.5 text-sm font-semibold text-white active:scale-[0.99] shadow-lg shadow-emerald-600/25 transition">
                    Verify & Sign In
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-slate-500 dark:text-slate-400">
                <a href="{{ route('login') }}" class="text-emerald-600 hover:text-emerald-700 dark:text-emerald-400 font-semibold">Back to sign in</a>
            </p>
        </div>
    </div>
</div>
@endsection
