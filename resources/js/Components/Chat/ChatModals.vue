<template>
    <!-- Profile Settings Modal -->
    <div v-if="activeModal === 'profile'" @click.self="$emit('close')"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-xs px-4 py-6 overflow-y-auto">
        <div class="modal-card w-full max-w-md bg-white dark:bg-slate-900 rounded-3xl shadow-2xl border border-slate-200/80 dark:border-slate-800 p-6 max-h-[90dvh] overflow-y-auto chat-scroll">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Settings & Profile</h3>
                <button type="button" @click="$emit('close')" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
            </div>

            <form @submit.prevent="submitProfile" class="space-y-4">
                <div>
                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">Profile Picture</label>
                    <div class="flex items-center gap-3">
                        <img v-if="avatarPreview || authUser.avatar_url" :src="avatarPreview || authUser.avatar_url" alt=""
                            class="w-12 h-12 rounded-full object-cover border border-slate-200 dark:border-slate-700 shrink-0">
                        <input type="file" accept="image/jpeg,image/png,image/gif,image/webp" @change="onAvatarSelect"
                            class="w-full text-xs text-slate-600 dark:text-slate-300">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1">Display Name</label>
                    <input v-model="profileForm.name" type="text" required maxlength="100"
                        class="w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1">Status</label>
                    <input v-model="profileForm.status_text" type="text" placeholder="e.g. Available, At work..." maxlength="120"
                        class="w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1">Bio</label>
                    <textarea v-model="profileForm.bio" rows="2" maxlength="255" placeholder="A short bio..."
                        class="w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 px-3 py-2 text-sm"></textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="$emit('close')" class="rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800">Cancel</button>
                    <button type="submit" :disabled="profileForm.processing" class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700">
                        {{ profileForm.processing ? 'Saving...' : 'Save Profile' }}
                    </button>
                </div>
            </form>

            <div class="mt-4 pt-4 border-t border-slate-200 dark:border-slate-700 flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-800 dark:text-slate-200">Browser Push Alerts</p>
                    <p class="text-[11px] text-slate-500">Desktop notifications for new messages</p>
                </div>
                <button type="button" @click="requestPush" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-sky-50 text-sky-700 hover:bg-sky-100">
                    Enable Alerts
                </button>
            </div>

            <div class="mt-4 pt-4 border-t border-slate-200 dark:border-slate-700 flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-800 dark:text-slate-200">Two-Factor Authentication</p>
                    <p class="text-[11px] text-slate-500">{{ authUser.two_factor_enabled ? 'Enabled on sign-in' : 'Disabled' }}</p>
                </div>
                <button type="button" @click="router.post('/profile/two-factor')"
                    :class="authUser.two_factor_enabled ? 'bg-red-50 text-red-600 hover:bg-red-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100'"
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold">
                    {{ authUser.two_factor_enabled ? 'Disable 2FA' : 'Enable 2FA' }}
                </button>
            </div>

            <div class="mt-4 pt-4 border-t border-slate-200 dark:border-slate-700">
                <p class="text-xs font-semibold text-slate-800 dark:text-slate-200 mb-2">Change Password</p>
                <form @submit.prevent="passwordForm.put('/profile/password', { onSuccess: () => passwordForm.reset() })" class="space-y-2.5">
                    <input v-model="passwordForm.current_password" type="password" placeholder="Current password" required
                        class="w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 px-3 py-2 text-xs">
                    <input v-model="passwordForm.password" type="password" placeholder="New password (8+ chars, letters & numbers)" required
                        class="w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 px-3 py-2 text-xs">
                    <input v-model="passwordForm.password_confirmation" type="password" placeholder="Confirm new password" required
                        class="w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 px-3 py-2 text-xs">
                    <button type="submit" class="w-full rounded-xl bg-slate-800 dark:bg-slate-700 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-900 transition">
                        Update Password
                    </button>
                </form>
            </div>

            <div class="mt-4 pt-4 border-t border-slate-200 dark:border-slate-700">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-xs font-semibold text-slate-800 dark:text-slate-200">Signed-in Accounts</p>
                    <a href="/accounts/add" class="text-xs font-semibold text-emerald-600 hover:underline">+ Add Account</a>
                </div>
                <div class="space-y-1.5">
                    <div v-for="acc in loggedAccounts" :key="acc.id"
                        class="flex items-center justify-between rounded-xl px-3 py-2 bg-slate-50 dark:bg-slate-800 text-xs">
                        <div class="min-w-0">
                            <p class="font-semibold text-slate-800 dark:text-slate-200 truncate">{{ acc.name }}</p>
                            <p class="text-[11px] text-slate-500 truncate">{{ acc.email }}</p>
                        </div>
                        <span v-if="acc.id === authUser.id" class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-semibold">Active</span>
                        <div v-else class="flex items-center gap-1.5">
                            <a :href="`/conversations?as=${acc.id}`" target="_blank"
                                class="px-2 py-1 rounded-lg bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200 text-[11px] font-semibold hover:bg-slate-300">
                                New Tab
                            </a>
                            <button type="button" @click="router.post(`/accounts/switch/${acc.id}`)"
                                class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-[11px] font-semibold hover:bg-emerald-700">Switch</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Create Poll Modal -->
    <div v-if="activeModal === 'poll' && activeConversation" @click.self="$emit('close')"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-xs px-4">
        <div class="modal-card w-full max-w-md bg-white dark:bg-slate-900 rounded-2xl shadow-xl border border-slate-200 dark:border-slate-700 p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Create Poll</h3>
                <button type="button" @click="$emit('close')" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
            </div>
            <form @submit.prevent="submitPoll" class="space-y-3">
                <input v-model="pollForm.question" type="text" placeholder="Ask a question..." required maxlength="255"
                    class="w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 px-3 py-2 text-sm">
                <div class="space-y-2">
                    <input v-model="pollForm.options[0]" type="text" placeholder="Option 1" required maxlength="120" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 px-3 py-2 text-xs">
                    <input v-model="pollForm.options[1]" type="text" placeholder="Option 2" required maxlength="120" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 px-3 py-2 text-xs">
                    <input v-model="pollForm.options[2]" type="text" placeholder="Option 3 (optional)" maxlength="120" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 px-3 py-2 text-xs">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="$emit('close')" class="rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300">Cancel</button>
                    <button type="submit" class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700">Create Poll</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Forward Message Modal -->
    <div v-if="activeModal === 'forward'" @click.self="$emit('close')"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-xs px-4">
        <div class="modal-card w-full max-w-sm bg-white dark:bg-slate-900 rounded-2xl shadow-xl border border-slate-200 dark:border-slate-700 p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Forward Message</h3>
                <button type="button" @click="$emit('close')" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
            </div>
            <select v-model="forwardTargetId" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2.5 text-sm mb-4">
                <option v-for="conv in allUserConversations" :key="conv.id" :value="conv.id">{{ conv.title }}</option>
            </select>
            <div class="flex justify-end gap-2">
                <button type="button" @click="$emit('close')" class="rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100">Cancel</button>
                <button type="button" @click="$emit('submit-forward', forwardTargetId)" class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700">Forward</button>
            </div>
        </div>
    </div>

    <!-- New Chat Modal -->
    <div v-if="activeModal === 'direct-chat'" @click.self="$emit('close')"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-xs px-4">
        <div class="modal-card w-full max-w-md bg-white dark:bg-slate-900 rounded-3xl shadow-2xl border border-slate-200/80 dark:border-slate-800 overflow-hidden flex flex-col max-h-[85dvh]">
            <div class="px-5 py-4 bg-gradient-to-r from-emerald-600 to-teal-600 text-white flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold">New Chat</h3>
                    <p class="text-[11px] text-emerald-100">{{ directContacts.length }} contacts available</p>
                </div>
                <button type="button" @click="$emit('close')" class="w-8 h-8 rounded-full hover:bg-white/15 text-white/90 hover:text-white text-xl flex items-center justify-center transition">&times;</button>
            </div>

            <div class="p-3 border-b border-slate-100 dark:border-slate-800">
                <input v-model="newChatSearch" type="text" placeholder="Search name or email..."
                    class="w-full rounded-xl bg-slate-100 dark:bg-slate-800 px-3.5 py-2 text-xs text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30">
            </div>

            <div class="flex-1 overflow-y-auto chat-scroll divide-y divide-slate-100 dark:divide-slate-800">
                <button type="button" @click="$emit('switch-modal', 'group-chat')"
                    class="w-full px-4 py-3 flex items-center gap-3 hover:bg-slate-50 dark:hover:bg-slate-800/60 transition text-left">
                    <div class="w-10 h-10 rounded-full bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">New Group or Channel</p>
                        <p class="text-[11px] text-slate-500">Create a group chat or broadcast channel</p>
                    </div>
                </button>

                <button type="button" @click="$emit('switch-modal', 'contacts')"
                    class="w-full px-4 py-3 flex items-center gap-3 hover:bg-slate-50 dark:hover:bg-slate-800/60 transition text-left">
                    <div class="w-10 h-10 rounded-full bg-sky-100 dark:bg-sky-900/40 text-sky-700 dark:text-sky-300 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">New Contact</p>
                        <p class="text-[11px] text-slate-500">Add a person by their email address</p>
                    </div>
                </button>

                <div class="px-4 py-2 bg-slate-50 dark:bg-slate-800/40 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                    Contacts on PulseChat
                </div>

                <button v-for="contact in filteredDirectContacts" :key="contact.id" type="button"
                    @click="startDirectChat(contact.id)"
                    class="w-full px-4 py-3 flex items-center justify-between gap-3 hover:bg-slate-50 dark:hover:bg-slate-800/60 transition text-left">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="relative shrink-0">
                            <img v-if="contact.avatar_url" :src="contact.avatar_url" class="w-10 h-10 rounded-full object-cover">
                            <div v-else class="w-10 h-10 rounded-full bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200 font-semibold text-xs flex items-center justify-center">
                                {{ initials(contact.name) }}
                            </div>
                            <span v-if="contact.is_online" class="absolute bottom-0 right-0 w-2.5 h-2.5 rounded-full bg-emerald-400 ring-2 ring-white dark:ring-slate-900"></span>
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-900 dark:text-slate-100 truncate">{{ contact.name }}</p>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ contact.status_text || contact.email }}</p>
                        </div>
                    </div>
                    <span class="text-xs font-semibold text-emerald-600 shrink-0">Chat</span>
                </button>

                <div v-if="filteredDirectContacts.length === 0" class="p-6 text-center">
                    <p class="text-xs text-slate-500">No recent chats or saved contacts yet. Tap <strong>New Contact</strong> above to add someone.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- New Group Chat Modal -->
    <div v-if="activeModal === 'group-chat'" @click.self="$emit('close')"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-xs px-4">
        <div class="modal-card w-full max-w-sm bg-white dark:bg-slate-900 rounded-3xl shadow-2xl border border-slate-200/80 dark:border-slate-800 p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Create Group Chat</h3>
                <button type="button" @click="$emit('close')" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
            </div>
            <form @submit.prevent="submitGroup" class="space-y-4">
                <div>
                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">Group name</label>
                    <input v-model="groupForm.name" type="text" placeholder="e.g. Project Team" required maxlength="100"
                        class="w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">Add members</label>
                    <div class="max-h-40 overflow-y-auto space-y-1.5 rounded-xl border border-slate-200 dark:border-slate-700 p-2.5 bg-slate-50 dark:bg-slate-800">
                        <label v-for="other in directContacts" :key="other.id" class="flex items-center gap-2.5 text-sm text-slate-700 dark:text-slate-200 cursor-pointer">
                            <input v-model="groupForm.user_ids" type="checkbox" :value="other.id" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span>{{ other.name }}</span>
                        </label>
                        <p v-if="directContacts.length === 0" class="text-xs text-slate-400">No saved contacts yet. Add contacts first.</p>
                    </div>
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-300 cursor-pointer">
                    <input v-model="groupForm.is_broadcast" type="checkbox" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    <span>Broadcast Channel (only you can post)</span>
                </label>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="$emit('close')" class="rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100">Cancel</button>
                    <button type="submit" class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700">Create Group</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Group Info Modal -->
    <div v-if="activeModal === 'group-info' && activeConversation?.is_group" @click.self="$emit('close')"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-xs px-4">
        <div class="modal-card w-full max-w-md bg-white dark:bg-slate-900 rounded-2xl shadow-xl border border-slate-200 dark:border-slate-700 p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">{{ activeConversation.name }} — Members</h3>
                <button type="button" @click="$emit('close')" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
            </div>
            <div class="max-h-48 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800 mb-4">
                <div v-for="member in activeConversation.members" :key="member.id" class="py-2 flex items-center justify-between text-sm">
                    <span class="font-medium text-slate-800 dark:text-slate-200">{{ member.name }} {{ member.id === authUser.id ? '(You)' : '' }}</span>
                    <button v-if="activeConversation.members.length > 2" type="button"
                        @click="router.delete(`/conversations/${activeConversation.id}/members/${member.id}`)"
                        class="text-xs text-red-600 hover:underline">
                        {{ member.id === authUser.id ? 'Leave' : 'Remove' }}
                    </button>
                </div>
            </div>

            <form v-if="nonMembers.length > 0" @submit.prevent="addGroupMember" class="flex gap-2 pt-3 border-t border-slate-200 dark:border-slate-700">
                <select v-model="addMemberId" required class="flex-1 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 px-3 py-2 text-xs">
                    <option value="">Add member...</option>
                    <option v-for="c in nonMembers" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
                <button type="submit" class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700">Add</button>
            </form>

            <div class="mt-4 pt-3 border-t border-slate-200 dark:border-slate-700">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">Group Invite Link</span>
                    <button type="button" @click="router.post(`/conversations/${activeConversation.id}/invite`)"
                        class="text-xs font-medium text-emerald-600 hover:underline">
                        {{ activeConversation.invite_url ? 'Regenerate' : 'Generate Link' }}
                    </button>
                </div>
                <input v-if="activeConversation.invite_url" type="text" readonly :value="activeConversation.invite_url" @click="$event.target.select()"
                    class="w-full rounded-lg bg-slate-100 dark:bg-slate-800 px-2.5 py-1.5 text-[11px] text-slate-600 dark:text-slate-300">
            </div>
        </div>
    </div>

    <!-- Edit Message Modal -->
    <div v-if="activeModal === 'edit'" @click.self="$emit('close')"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-xs px-4">
        <div class="modal-card w-full max-w-md bg-white dark:bg-slate-900 rounded-2xl shadow-xl border border-slate-200 dark:border-slate-700 p-6">
            <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 mb-3">Edit Message</h3>
            <textarea v-model="editBody" rows="3" maxlength="2000"
                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none"></textarea>
            <div class="mt-4 flex justify-end gap-2">
                <button type="button" @click="$emit('close')" class="rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100">Cancel</button>
                <button type="button" @click="$emit('submit-edit', editBody)" class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700">Save Changes</button>
            </div>
        </div>
    </div>

    <!-- Delete Message Modal -->
    <div v-if="activeModal === 'delete'" @click.self="$emit('close')"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-xs px-4">
        <div class="modal-card w-full max-w-sm bg-white dark:bg-slate-900 rounded-2xl shadow-xl border border-slate-200 dark:border-slate-700 p-6">
            <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Delete Message?</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">This message will be permanently removed for everyone in this chat.</p>
            <div class="mt-5 flex justify-end gap-2">
                <button type="button" @click="$emit('close')" class="rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100">Cancel</button>
                <button type="button" @click="$emit('submit-delete')" class="rounded-xl bg-red-600 px-4 py-2 text-xs font-semibold text-white hover:bg-red-700">Delete</button>
            </div>
        </div>
    </div>

    <!-- Contacts Modal -->
    <div v-if="activeModal === 'contacts'" @click.self="$emit('close')"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-xs px-4">
        <div class="modal-card w-full max-w-md bg-white dark:bg-slate-900 rounded-2xl shadow-xl border border-slate-200 dark:border-slate-700 p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Contacts</h3>
                <button type="button" @click="$emit('close')" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
            </div>
            <form @submit.prevent="addContact" class="flex gap-2 mb-4">
                <input v-model="contactEmail" type="email" placeholder="Add contact by email..." required
                    class="flex-1 rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 px-3 py-2 text-xs">
                <button type="submit" class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700">Add</button>
            </form>
            <div class="max-h-56 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800">
                <div v-for="c in contacts" :key="c.id" class="py-2.5 flex items-center justify-between text-sm">
                    <div class="min-w-0">
                        <p class="font-medium text-slate-800 dark:text-slate-200 truncate">{{ c.name }}</p>
                        <p class="text-[11px] text-slate-500 truncate">{{ c.email }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="startDirectChat(c.id)" class="text-xs font-semibold text-emerald-600 hover:underline">Chat</button>
                        <button type="button" @click="router.delete(`/contacts/${c.id}`)" class="text-xs text-red-500 hover:underline">Remove</button>
                    </div>
                </div>
                <p v-if="contacts.length === 0" class="py-4 text-xs text-slate-400 text-center">No saved contacts yet.</p>
            </div>
        </div>
    </div>

    <!-- Create Story Modal -->
    <div v-if="activeModal === 'story-create'" @click.self="$emit('close')"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-xs px-4">
        <div class="modal-card w-full max-w-sm bg-white dark:bg-slate-900 rounded-2xl shadow-xl border border-slate-200 dark:border-slate-700 p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Post 24h Story</h3>
                <button type="button" @click="$emit('close')" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
            </div>
            <form @submit.prevent="submitStory" class="space-y-3">
                <input type="file" accept="image/*,video/mp4,video/webm" @change="storyMedia = $event.target.files[0]"
                    class="w-full text-xs text-slate-600 dark:text-slate-300">
                <input v-model="storyCaption" type="text" placeholder="Add a caption..." maxlength="255"
                    class="w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 px-3 py-2 text-sm">
                <div class="flex justify-end gap-2">
                    <button type="button" @click="$emit('close')" class="rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300">Cancel</button>
                    <button type="submit" class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700">Post Story</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Story Viewer Modal -->
    <div v-if="activeModal === 'story-viewer' && viewingStory" @click.self="$emit('close')"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/90 px-4">
        <div class="modal-card w-full max-w-md bg-slate-900 rounded-2xl border border-slate-800 overflow-hidden text-white">
            <div class="px-4 py-3 flex items-center justify-between border-b border-slate-800">
                <span class="text-sm font-bold">{{ viewingStory.user_name }}</span>
                <div class="flex items-center gap-3">
                    <button v-if="viewingStory.is_own" type="button" @click="router.delete(`/stories/${viewingStory.id}`, { onSuccess: () => $emit('close') })"
                        class="text-xs text-red-400 hover:underline">Delete</button>
                    <button type="button" @click="$emit('close')" class="text-slate-400 hover:text-white text-lg">&times;</button>
                </div>
            </div>
            <div class="bg-black flex items-center justify-center max-h-[65vh]">
                <video v-if="viewingStory.media_url && viewingStory.media_mime?.startsWith('video/')" :src="viewingStory.media_url" controls autoplay class="max-h-[60vh] w-full"></video>
                <img v-else-if="viewingStory.media_url" :src="viewingStory.media_url" class="max-h-[60vh] object-contain">
            </div>
            <p v-if="viewingStory.caption" class="p-4 text-sm text-slate-200 text-center">{{ viewingStory.caption }}</p>

            <!-- WhatsApp-style Story Viewers (Owner Only) -->
            <div v-if="viewingStory.is_own" class="border-t border-slate-800 bg-slate-900/95">
                <button type="button" @click="showStoryViewers = !showStoryViewers"
                    class="w-full px-4 py-3 flex items-center justify-between text-xs font-semibold text-slate-300 hover:bg-slate-800/70 transition">
                    <span class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                        <span>Viewed by {{ viewingStory.views_count || 0 }}</span>
                    </span>
                    <svg :class="showStoryViewers ? 'rotate-180' : ''" class="w-4 h-4 text-slate-400 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7"/>
                    </svg>
                </button>
                <div v-if="showStoryViewers" class="max-h-44 overflow-y-auto chat-scroll divide-y divide-slate-800 px-4 pb-3">
                    <div v-for="v in (viewingStory.viewers || [])" :key="v.id" class="py-2 flex items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <img v-if="v.avatar_url" :src="v.avatar_url" class="w-7 h-7 rounded-full object-cover shrink-0">
                            <div v-else class="w-7 h-7 rounded-full bg-emerald-600/30 text-emerald-300 font-semibold text-[11px] flex items-center justify-center shrink-0">
                                {{ initials(v.name) }}
                            </div>
                            <span class="font-medium text-slate-200 truncate">{{ v.name }}</span>
                        </div>
                        <span class="text-[11px] text-slate-400 shrink-0">{{ v.viewed_at }}</span>
                    </div>
                    <p v-if="!viewingStory.viewers || viewingStory.viewers.length === 0" class="py-3 text-center text-xs text-slate-500">
                        No views yet.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Contact DP & Info Modal -->
    <div v-if="activeModal === 'contact-profile' && contactProfile" @click.self="$emit('close')"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/65 backdrop-blur-xs px-4">
        <div class="modal-card w-full max-w-sm bg-white dark:bg-slate-900 rounded-3xl shadow-2xl border border-slate-200/80 dark:border-slate-800 overflow-hidden">
            <div class="relative bg-gradient-to-br from-emerald-600 to-slate-800 px-6 pt-8 pb-6 text-center text-white">
                <button type="button" @click="$emit('close')" class="absolute top-3 right-4 text-white/80 hover:text-white text-xl">&times;</button>
                <img v-if="contactProfile.avatar_url" :src="contactProfile.avatar_url" alt=""
                    @click="$emit('open-lightbox', contactProfile.avatar_url)"
                    class="w-28 h-28 rounded-full object-cover mx-auto ring-4 ring-white/30 shadow-lg cursor-pointer hover:scale-105 transition">
                <div v-else class="w-24 h-24 rounded-full bg-white/20 text-white text-2xl font-bold flex items-center justify-center mx-auto ring-4 ring-white/20">
                    {{ initials(contactProfile.name) }}
                </div>
                <h3 class="mt-3 text-lg font-bold">{{ contactProfile.name }}</h3>
                <p class="text-xs text-emerald-100 mt-0.5">{{ contactProfile.last_seen }}</p>
            </div>
            <div class="p-5 space-y-3 text-xs">
                <div class="rounded-xl bg-slate-50 dark:bg-slate-800/70 px-3.5 py-2.5">
                    <p class="text-[10px] uppercase tracking-wider text-slate-400 font-semibold">About / Status</p>
                    <p class="text-slate-800 dark:text-slate-200 mt-0.5">{{ contactProfile.status_text || 'Hey there! I am using PulseChat.' }}</p>
                </div>
                <div v-if="contactProfile.bio" class="rounded-xl bg-slate-50 dark:bg-slate-800/70 px-3.5 py-2.5">
                    <p class="text-[10px] uppercase tracking-wider text-slate-400 font-semibold">Bio</p>
                    <p class="text-slate-800 dark:text-slate-200 mt-0.5">{{ contactProfile.bio }}</p>
                </div>
                <div class="rounded-xl bg-slate-50 dark:bg-slate-800/70 px-3.5 py-2.5">
                    <p class="text-[10px] uppercase tracking-wider text-slate-400 font-semibold">Email</p>
                    <p class="text-slate-800 dark:text-slate-200 mt-0.5">{{ contactProfile.email }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Fullscreen Image / DP Lightbox Modal -->
    <div v-if="lightboxSrc" @click.self="$emit('close-lightbox')"
        class="fixed inset-0 z-[60] flex items-center justify-center bg-black/90 backdrop-blur-xs p-4">
        <button type="button" @click="$emit('close-lightbox')" aria-label="Close image"
            class="absolute top-4 right-4 w-10 h-10 rounded-full bg-white/15 hover:bg-white/25 text-white text-2xl flex items-center justify-center transition">
            &times;
        </button>
        <img :src="lightboxSrc" alt="Preview" class="max-h-[85vh] max-w-[92vw] rounded-2xl object-contain shadow-2xl">
    </div>

    <!-- Report Modal -->
    <div v-if="activeModal === 'report'" @click.self="$emit('close')"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-xs px-4">
        <div class="modal-card w-full max-w-sm bg-white dark:bg-slate-900 rounded-2xl shadow-xl border border-slate-200 dark:border-slate-700 p-6">
            <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 mb-2">Report</h3>
            <form @submit.prevent="submitReport" class="space-y-3">
                <textarea v-model="reportReason" rows="3" required maxlength="255" placeholder="Describe the issue..."
                    class="w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none"></textarea>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="$emit('close')" class="rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100">Cancel</button>
                    <button type="submit" class="rounded-xl bg-amber-600 px-4 py-2 text-xs font-semibold text-white hover:bg-amber-700">Submit Report</button>
                </div>
            </form>
        </div>
    </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';

const props = defineProps({
    activeModal: { type: String, default: null },
    authUser: { type: Object, required: true },
    loggedAccounts: { type: Array, default: () => [] },
    activeConversation: { type: Object, default: null },
    allUserConversations: { type: Array, default: () => [] },
    directContacts: { type: Array, default: () => [] },
    contacts: { type: Array, default: () => [] },
    viewingStory: { type: Object, default: null },
    contactProfile: { type: Object, default: null },
    lightboxSrc: { type: String, default: null },
    initialEditBody: { type: String, default: '' },
    reportTarget: { type: Object, default: () => ({ userId: null, messageId: null }) },
});

const emit = defineEmits(['close', 'switch-modal', 'open-lightbox', 'close-lightbox', 'submit-forward', 'submit-edit', 'submit-delete']);

function initials(name) {
    return (name || '?').trim().split(/\s+/).filter(Boolean).slice(0, 2).map(w => w[0].toUpperCase()).join('') || '?';
}

const avatarPreview = ref(null);
const profileForm = useForm({
    name: props.authUser.name,
    status_text: props.authUser.status_text || '',
    bio: props.authUser.bio || '',
    avatar: null,
});

function onAvatarSelect(e) {
    const file = e.target.files[0];
    if (!file) return;
    profileForm.avatar = file;
    avatarPreview.value = URL.createObjectURL(file);
}

function submitProfile() {
    profileForm.transform((data) => ({ ...data, _method: 'PATCH' })).post('/profile', {
        forceFormData: true,
        onSuccess: () => emit('close'),
    });
}

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

function requestPush() {
    if ('Notification' in window) Notification.requestPermission();
}

const pollForm = useForm({ question: '', options: ['', '', ''] });
function submitPoll() {
    if (!props.activeConversation) return;
    pollForm.post(`/conversations/${props.activeConversation.id}/polls`, {
        onSuccess: () => {
            pollForm.reset();
            emit('close');
        },
    });
}

const forwardTargetId = ref(props.allUserConversations[0]?.id || null);
const newChatSearch = ref('');
const filteredDirectContacts = computed(() => {
    const q = newChatSearch.value.trim().toLowerCase();
    if (!q) return props.directContacts;
    return props.directContacts.filter(c => `${c.name} ${c.email}`.toLowerCase().includes(q));
});

function startDirectChat(userId) {
    router.post('/conversations/direct', { user_id: userId }, { onSuccess: () => emit('close') });
}

const groupForm = useForm({ name: '', user_ids: [], is_broadcast: false });
function submitGroup() {
    groupForm.post('/conversations/group', {
        onSuccess: () => {
            groupForm.reset();
            emit('close');
        },
    });
}

const addMemberId = ref('');
const nonMembers = computed(() => {
    if (!props.activeConversation) return [];
    const memberIds = new Set((props.activeConversation.members || []).map(m => m.id));
    return props.directContacts.filter(c => !memberIds.has(c.id));
});
function addGroupMember() {
    if (!addMemberId.value || !props.activeConversation) return;
    router.post(`/conversations/${props.activeConversation.id}/members`, { user_id: addMemberId.value }, {
        onSuccess: () => { addMemberId.value = ''; },
    });
}

const editBody = ref('');
watch(() => props.initialEditBody, (v) => { editBody.value = v || ''; }, { immediate: true });

const contactEmail = ref('');
function addContact() {
    router.post('/contacts', { email: contactEmail.value }, {
        onSuccess: () => { contactEmail.value = ''; },
    });
}

const storyMedia = ref(null);
const storyCaption = ref('');
const showStoryViewers = ref(false);
watch(() => props.viewingStory, () => { showStoryViewers.value = false; });
function submitStory() {
    router.post('/stories', { media: storyMedia.value, caption: storyCaption.value }, {
        forceFormData: true,
        onSuccess: () => {
            storyMedia.value = null;
            storyCaption.value = '';
            emit('close');
        },
    });
}

const reportReason = ref('');
function submitReport() {
    router.post('/reports', {
        reported_user_id: props.reportTarget.userId,
        message_id: props.reportTarget.messageId,
        reason: reportReason.value,
    }, {
        onSuccess: () => {
            reportReason.value = '';
            emit('close');
        },
    });
}
</script>
