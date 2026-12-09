<template>
    <Head title="Set New Password" />
    <AuthLayout subtitle="Security Update">
        <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">Choose a new password</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1 mb-6">Use at least 8 characters with letters and numbers.</p>

        <div v-if="firstError" class="mb-5 rounded-xl bg-red-50 dark:bg-red-950/50 border border-red-200 dark:border-red-900/60 px-4 py-3 text-sm text-red-700 dark:text-red-300">
            {{ firstError }}
        </div>

        <form @submit.prevent="form.post('/reset-password')" class="space-y-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">Email address</label>
                <input v-model="form.email" type="email" required
                    class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/80 px-3.5 py-2.5 text-sm text-slate-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15 transition">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">New password</label>
                <input v-model="form.password" type="password" required
                    class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/80 px-3.5 py-2.5 text-sm text-slate-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15 transition">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">Confirm password</label>
                <input v-model="form.password_confirmation" type="password" required
                    class="w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/80 px-3.5 py-2.5 text-sm text-slate-900 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15 transition">
            </div>

            <button type="submit" :disabled="form.processing"
                class="w-full rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 disabled:opacity-60 px-4 py-2.5 text-sm font-semibold text-white active:scale-[0.99] shadow-lg shadow-emerald-600/25 transition">
                {{ form.processing ? 'Updating...' : 'Update Password' }}
            </button>
        </form>
    </AuthLayout>
</template>

<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AuthLayout from '../../Components/AuthLayout.vue';

const props = defineProps({
    token: { type: String, required: true },
    email: { type: String, default: '' },
});

const form = useForm({
    token: props.token,
    email: props.email || '',
    password: '',
    password_confirmation: '',
});

const firstError = computed(() => Object.values(form.errors)[0] || null);
</script>
