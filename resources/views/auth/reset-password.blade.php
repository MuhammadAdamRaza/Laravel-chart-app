@extends('layouts.app', ['title' => 'Set New Password — PulseChat'])

@section('content')
<div class="min-h-screen flex flex-col justify-center items-center px-4 py-12 bg-gradient-to-br from-slate-900 via-slate-800 to-emerald-950">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-200/80 p-8">
        <h1 class="text-xl font-bold text-slate-900">Choose a new password</h1>
        <p class="text-sm text-slate-500 mt-1 mb-6">Use at least 8 characters with letters and numbers.</p>

        @if ($errors->any())
            <div class="mb-5 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Email address</label>
                <input type="email" name="email" value="{{ old('email', $email) }}" required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:outline-none">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">New password</label>
                <input type="password" name="password" required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:outline-none">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1.5">Confirm password</label>
                <input type="password" name="password_confirmation" required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:outline-none">
            </div>

            <button type="submit"
                class="w-full rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 transition">
                Update Password
            </button>
        </form>
    </div>
</div>
@endsection
