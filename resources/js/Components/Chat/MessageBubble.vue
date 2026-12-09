<template>
    <div class="message-row msg-animate group flex flex-col" :class="isOwn ? 'items-end' : 'items-start'"
        @click="toggleActions">
        <div class="relative max-w-[82%] md:max-w-lg rounded-2xl px-3.5 py-2 shadow-sm"
            :class="isOwn
                ? 'bg-gradient-to-br from-emerald-600 to-teal-600 text-white rounded-tr-sm shadow-emerald-900/10'
                : 'bg-white dark:bg-slate-800/95 text-slate-800 dark:text-slate-100 border border-slate-200/80 dark:border-slate-700/80 rounded-tl-sm'">

            <p v-if="message.is_forwarded" class="text-[10px] italic opacity-75 mb-0.5">↪ Forwarded</p>
            <p v-if="!isOwn && isGroup" class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400 mb-0.5">
                {{ message.user_name }}
            </p>

            <!-- Reply Quote -->
            <div v-if="message.reply_to"
                class="mb-1.5 rounded-lg px-2.5 py-1.5 text-xs border-l-2"
                :class="isOwn ? 'bg-emerald-700/60 border-emerald-200 text-emerald-50' : 'bg-slate-100 dark:bg-slate-700 border-emerald-500 text-slate-600 dark:text-slate-300'">
                <p class="font-semibold text-[11px]">{{ message.reply_to.user_name }}</p>
                <p class="truncate opacity-90">{{ message.reply_to.body }}</p>
            </div>

            <!-- Attachments -->
            <template v-if="message.attachment_url">
                <button v-if="message.is_image" type="button"
                    @click.stop="$emit('open-lightbox', message.attachment_url)"
                    class="block mb-1.5 text-left group/img">
                    <img :src="message.attachment_url" :alt="message.attachment_name"
                        class="max-h-60 rounded-xl object-cover border border-black/10 group-hover/img:brightness-95 transition">
                </button>
                <audio v-else-if="message.is_audio" controls class="mb-1.5 max-w-full h-9">
                    <source :src="message.attachment_url" :type="message.attachment_mime">
                </audio>
                <video v-else-if="message.is_video" controls class="mb-1.5 max-h-60 rounded-xl">
                    <source :src="message.attachment_url" :type="message.attachment_mime">
                </video>
                <a v-else :href="message.attachment_url" :download="message.attachment_name"
                    class="mb-1.5 flex items-center gap-2 rounded-xl px-3 py-2 text-xs font-medium transition"
                    :class="isOwn ? 'bg-emerald-700/70 text-white hover:bg-emerald-700' : 'bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-200'">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                    <span class="truncate max-w-[200px]">{{ message.attachment_name }}</span>
                </a>
            </template>

            <!-- Body -->
            <p v-if="message.body" class="text-[13.5px] leading-relaxed whitespace-pre-wrap break-words">{{ message.body }}</p>

            <!-- Floating Action Pill -->
            <div @click.stop
                :class="[showActions ? '!flex' : 'hidden group-hover:flex', isOwn ? 'right-2' : 'left-2']"
                class="items-center gap-1 absolute -top-4 bg-white/95 dark:bg-slate-800/95 backdrop-blur-md border border-slate-200 dark:border-slate-700 rounded-full px-2.5 py-0.5 shadow-lg text-[11px] text-slate-600 dark:text-slate-300 z-10">
                <button v-for="emoji in ['👍','❤️','😂']" :key="emoji" type="button"
                    @click="$emit('react', message.id, emoji)" class="hover:scale-125 transition px-0.5">{{ emoji }}</button>
                <span class="w-px h-3 bg-slate-200 dark:bg-slate-700 mx-0.5"></span>
                <button type="button" @click="$emit('reply', message)" class="hover:text-emerald-600 px-1 font-medium">Reply</button>
                <button type="button" @click="$emit('forward', message.id)" class="hover:text-emerald-600 px-1 font-medium">Forward</button>
                <button type="button" @click="$emit('pin', message.id)" class="hover:text-emerald-600 px-1">{{ message.is_pinned ? 'Unpin' : 'Pin' }}</button>
                <button type="button" @click="$emit('star', message.id)" class="hover:text-amber-500 px-1">{{ message.is_starred ? '★' : '☆' }}</button>
                <button v-if="!isOwn" type="button" @click="$emit('report', message.user_id, message.id)" class="hover:text-amber-600 px-1">Report</button>
                <template v-if="isOwn">
                    <button type="button" @click="$emit('edit', message)" class="hover:text-emerald-600 px-1">Edit</button>
                    <button type="button" @click="$emit('delete', message.id)" class="hover:text-red-600 px-1">Delete</button>
                </template>
            </div>

            <!-- Meta & Read Receipts -->
            <div class="mt-1 flex items-center justify-end gap-1.5 text-[10px]" :class="isOwn ? 'text-emerald-100/90' : 'text-slate-400'">
                <span v-if="message.is_pinned" title="Pinned">📌</span>
                <span v-if="message.is_starred" class="text-amber-300" title="Starred">★</span>
                <span v-if="message.edited_at" class="italic">edited</span>
                <span>{{ message.time_formatted }}</span>
                <span v-if="isOwn" class="font-bold" :class="isRead ? 'text-sky-200' : 'text-emerald-200/80'"
                    :title="isRead ? 'Read' : (isDelivered ? 'Delivered' : 'Sent')">
                    {{ (isRead || isDelivered) ? '✓✓' : '✓' }}
                </span>
            </div>
        </div>

        <!-- Reactions Bar -->
        <div v-if="message.reactions && message.reactions.length > 0" class="flex flex-wrap gap-1 mt-1">
            <button v-for="r in message.reactions" :key="r.emoji" type="button"
                @click.stop="$emit('react', message.id, r.emoji)"
                :class="r.reacted_by_me ? 'bg-emerald-100 border-emerald-400 text-emerald-800 font-semibold' : 'bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200'"
                class="px-2 py-0.5 rounded-full text-[11px] border shadow-2xs transition">
                {{ r.emoji }} {{ r.count }}
            </button>
        </div>
    </div>
</template>

<script setup>
import { computed, ref } from 'vue';

const props = defineProps({
    message: { type: Object, required: true },
    authUserId: { type: Number, required: true },
    isGroup: { type: Boolean, default: false },
    otherLastReadAt: { type: String, default: null },
    deliveredIds: { type: Array, default: () => [] },
});

defineEmits(['react', 'reply', 'forward', 'pin', 'star', 'report', 'edit', 'delete', 'open-lightbox']);

const showActions = ref(false);
const isOwn = computed(() => Number(props.message.user_id) === Number(props.authUserId));

const isRead = computed(() => {
    if (!isOwn.value || !props.otherLastReadAt || !props.message.created_at) return false;
    return new Date(props.message.created_at).getTime() <= new Date(props.otherLastReadAt).getTime();
});

const isDelivered = computed(() => {
    if (!isOwn.value) return false;
    return Boolean(props.message.delivered_at) || props.deliveredIds.includes(Number(props.message.id));
});

function toggleActions(e) {
    if (e.target.closest('button, a, audio, video')) return;
    showActions.value = !showActions.value;
}
</script>
