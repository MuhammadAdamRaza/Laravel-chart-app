@extends('layouts.app', ['title' => 'Two-Factor Verification — PulseChat'])

@section('content')
<div class="min-h-screen flex flex-col justify-center items-center px-4 py-12 bg-gradient-to-br from-slate-900 via-slate-800 to-emerald-950">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-200/80 p-8">
        <h1 class="text-xl font-bold text-slate-900">Two-Factor Authentication</h1>
        <p class="text-sm text-slate-500 mt-1 mb-6">Enter the 6-digit verification code to complete sign in.</p>

        @if ($errors->any())
            <div class="mb-5 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('two-factor.verify') }}" class="space-y-4">
            @csrf
            <div>
                <label for="code" class="block text-sm font-medium text-slate-700 mb-1.5">Verification code</label>
                <input id="code" type="text" name="code" inputmode="numeric" maxlength="6" required autofocus
                    placeholder="123456"
                    class="w-full text-center tracking-[0.4em] font-mono text-lg rounded-xl border border-slate-300 px-3.5 py-2.5 text-slate-900 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20">
            </div>

            <button type="submit"
                class="w-full rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 transition">
                Verify & Sign In
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-500">
            <a href="{{ route('login') }}" class="text-emerald-600 hover:text-emerald-700 font-semibold">Back to sign in</a>
        </p>
    </div>
</div>
@endsection
