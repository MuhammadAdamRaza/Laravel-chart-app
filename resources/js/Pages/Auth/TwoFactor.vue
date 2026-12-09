<template>
    <Head title="Two-Factor Verification" />
    <AuthLayout subtitle="Two-Factor Security">
        <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">Two-Factor Authentication</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1 mb-6">Enter the 6-digit verification code sent to your email to complete sign in.</p>

        <div v-if="firstError" class="mb-5 rounded-xl bg-red-50 dark:bg-red-950/50 border border-red-200 dark:border-red-900/60 px-4 py-3 text-sm text-red-700 dark:text-red-300">
            {{ firstError }}
        </div>

        <form @submit.prevent="form.post('/two-factor')" class="space-y-4">
            <div>
                <label for="code" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5 text-center">Verification code</label>
                <input id="code" v-model="form.code" type="text" inputmode="numeric" maxlength="6" required autofocus
                    placeholder="000000"
                    class="w-full text-center tracking-[0.5em] font-mono text-xl font-semibold rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/80 px-3.5 py-3 text-slate-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15 transition">
            </div>

            <button type="submit" :disabled="form.processing"
                class="w-full rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 disabled:opacity-60 px-4 py-2.5 text-sm font-semibold text-white active:scale-[0.99] shadow-lg shadow-emerald-600/25 transition">
                {{ form.processing ? 'Verifying...' : 'Verify & Sign In' }}
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-500 dark:text-slate-400">
            <Link href="/login" class="text-emerald-600 hover:text-emerald-700 dark:text-emerald-400 font-semibold">Back to sign in</Link>
        </p>
    </AuthLayout>
</template>

<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthLayout from '../../Components/AuthLayout.vue';

const form = useForm({ code: '' });
const firstError = computed(() => Object.values(form.errors)[0] || null);
</script>
