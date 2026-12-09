<template>
    <Head :title="activeConversation ? activeConversation.title : 'PulseChat'" />

    <div class="h-[100dvh] w-full flex overflow-hidden bg-slate-100 dark:bg-slate-950">
        <ChatSidebar
            :auth-user="authUser"
            :conversations="conversations"
            :archived-conversations="archivedConversations"
            :active-conversation="activeConversation"
            :notifications="localNotifications"
            :stories="stories"
            :call-logs="callLogs"
            :is-dark="isDark"
            @open-modal="activeModal = $event"
            @toggle-theme="toggleTheme"
            @logout="router.post('/logout')"
            @view-story="openStoryViewer"
            @notifications-cleared="localNotifications = []"
        />

        <!-- Main Chat Pane -->
        <main :class="activeConversation ? 'flex' : 'hidden md:flex'" class="relative flex-1 flex-col min-w-0 chat-wallpaper">
            <template v-if="activeConversation">
                <!-- Chat Header -->
                <header class="bg-white/90 dark:bg-slate-900/90 backdrop-blur-md border-b border-slate-200/80 dark:border-slate-800 px-4 md:px-6 py-3 flex items-center justify-between shrink-0 shadow-2xs z-20">
                    <div class="flex items-center gap-3 min-w-0">
                        <Link href="/conversations" class="md:hidden p-1.5 -ml-1 rounded-xl text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                            </svg>
                        </Link>

                        <button type="button" @click="openHeaderProfile" class="flex items-center gap-3 min-w-0 text-left group">
                            <span class="shrink-0">
                                <img v-if="peerProfile?.avatar_url" :src="peerProfile.avatar_url" :alt="activeConversation.title"
                                    class="w-10 h-10 rounded-full object-cover shrink-0 ring-2 ring-transparent group-hover:ring-emerald-400 transition">
                                <div v-else :class="activeConversation.is_group ? 'bg-sky-100 text-sky-700 dark:bg-sky-900/50 dark:text-sky-300' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300'"
                                    class="w-10 h-10 rounded-full shrink-0 flex items-center justify-center font-semibold text-sm">
                                    {{ initials(activeConversation.title) }}
                                </div>
                            </span>
                            <div class="min-w-0">
                                <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100 truncate group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition">
                                    {{ activeConversation.title }}
                                </h2>
                                <p :class="subtitleHighlight ? 'text-emerald-600 dark:text-emerald-400 font-medium' : 'text-slate-500 dark:text-slate-400'"
                                    class="text-xs truncate">
                                    {{ subtitleText }}
                                </p>
                            </div>
                        </button>
                    </div>

                    <div class="flex items-center gap-1 shrink-0 relative">
                        <button type="button" @click="showMsgSearch = !showMsgSearch; if (!showMsgSearch) msgSearchQuery = ''" title="Search in conversation"
                            class="p-2 rounded-xl text-slate-500 dark:text-slate-300 hover:text-emerald-600 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </button>

                        <button v-if="activeConversation.is_group" type="button" @click="activeModal = 'group-info'" title="Group Members"
                            class="p-2 rounded-xl text-slate-500 dark:text-slate-300 hover:text-emerald-600 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                            </svg>
                        </button>
                        <template v-else-if="peerProfile">
                            <button type="button" @click="startCall(false)" title="Voice Call"
                                class="p-2 rounded-xl text-slate-500 dark:text-slate-300 hover:bg-emerald-50 hover:text-emerald-600 dark:hover:bg-slate-800 transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                </svg>
                            </button>
                            <button type="button" @click="startCall(true)" title="Video Call"
                                class="p-2 rounded-xl text-slate-500 dark:text-slate-300 hover:bg-emerald-50 hover:text-emerald-600 dark:hover:bg-slate-800 transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                                </svg>
                            </button>
                        </template>

                        <!-- More Options Dropdown -->
                        <button type="button" @click.stop="showMoreMenu = !showMoreMenu" title="More options"
                            class="p-2 rounded-xl text-slate-500 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v.01M12 12v.01M12 19v.01"/>
                            </svg>
                        </button>

                        <Transition name="pop">
                        <div v-if="showMoreMenu" @click.stop
                            class="absolute right-0 top-12 w-60 bg-white/95 dark:bg-slate-900/95 backdrop-blur-xl rounded-2xl shadow-2xl border border-slate-200/80 dark:border-slate-700/80 py-1.5 z-30 text-xs font-medium text-slate-700 dark:text-slate-200">
                            <button type="button" @click="showMoreMenu = false; activeModal = 'poll'"
                                class="w-full text-left px-3.5 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/80 flex items-center gap-2.5 transition">
                                <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                                <span>Create Poll</span>
                            </button>
                            <a :href="`/conversations/${activeConversation.id}/export`"
                                class="w-full text-left px-3.5 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/80 flex items-center gap-2.5 transition">
                                <svg class="w-4 h-4 text-sky-600 dark:text-sky-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                <span>Export Chat (.txt)</span>
                            </a>
                            <div class="px-3.5 py-2.5 border-y border-slate-100 dark:border-slate-800">
                                <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Disappearing Timer</label>
                                <select :value="activeConversation.disappearing_after_seconds || 0"
                                    @change="router.post(`/conversations/${activeConversation.id}/disappearing`, { disappearing_after_seconds: $event.target.value })"
                                    class="w-full rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs text-slate-700 dark:text-slate-200 px-2.5 py-1.5 focus:outline-none focus:border-emerald-500">
                                    <option value="0">Off</option>
                                    <option value="3600">1 hour</option>
                                    <option value="86400">24 hours</option>
                                    <option value="604800">7 days</option>
                                </select>
                            </div>
                            <button type="button" @click="showMoreMenu = false; router.post(`/conversations/${activeConversation.id}/pin`)"
                                class="w-full text-left px-3.5 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/80 flex items-center gap-2.5 transition">
                                <svg class="w-4 h-4 text-amber-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"/></svg>
                                <span>{{ activeConversation.is_pinned ? 'Unpin chat' : 'Pin chat' }}</span>
                            </button>
                            <button type="button" @click="showMoreMenu = false; router.post(`/conversations/${activeConversation.id}/mute`)"
                                class="w-full text-left px-3.5 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/80 flex items-center gap-2.5 transition">
                                <svg class="w-4 h-4 text-slate-500 dark:text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                                <span>{{ activeConversation.is_muted ? 'Unmute notifications' : 'Mute notifications' }}</span>
                            </button>
                            <button type="button" @click="showMoreMenu = false; router.post(`/conversations/${activeConversation.id}/archive`)"
                                class="w-full text-left px-3.5 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/80 flex items-center gap-2.5 transition">
                                <svg class="w-4 h-4 text-slate-500 dark:text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                                <span>{{ activeConversation.is_archived ? 'Unarchive chat' : 'Archive chat' }}</span>
                            </button>
                            <div v-if="peerProfile" class="border-t border-slate-100 dark:border-slate-800 mt-1 pt-1">
                                <button v-if="isBlockedByMe" type="button" @click="showMoreMenu = false; router.delete(`/users/${peerProfile.id}/block`)"
                                    class="w-full text-left px-3.5 py-2 text-amber-600 hover:bg-amber-50 dark:hover:bg-slate-800 transition">
                                    Unblock {{ peerProfile.name }}
                                </button>
                                <button v-else type="button" @click="showMoreMenu = false; router.post(`/users/${peerProfile.id}/block`)"
                                    class="w-full text-left px-3.5 py-2 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/40 transition">
                                    Block {{ peerProfile.name }}
                                </button>
                                <button type="button" @click="showMoreMenu = false; openReportModal(peerProfile.id, null)"
                                    class="w-full text-left px-3.5 py-2 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                                    Report user
                                </button>
                            </div>
                        </div>
                        </Transition>
                    </div>
                </header>

                <!-- Flash Status -->
                <div v-if="$page.props.flash?.status" class="bg-emerald-50 dark:bg-emerald-950/60 border-b border-emerald-200 dark:border-emerald-800 px-6 py-2 text-xs text-emerald-800 dark:text-emerald-200">
                    {{ $page.props.flash.status }}
                </div>

                <!-- Pinned Message Banner -->
                <div v-if="pinnedMessages.length > 0" class="bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border-b border-slate-200 dark:border-slate-800 px-4 md:px-6 py-2 flex items-center justify-between gap-3 text-xs">
                    <div class="flex items-center gap-2 min-w-0">
                        <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"/></svg>
                        <span class="font-semibold text-slate-800 dark:text-slate-200 shrink-0">{{ pinnedMessages[0].user_name }}:</span>
                        <span class="text-slate-600 dark:text-slate-400 truncate">{{ pinnedMessages[0].preview }}</span>
                    </div>
                    <button type="button" @click="togglePin(pinnedMessages[0].id)" class="text-[11px] font-medium text-slate-400 hover:text-emerald-600 shrink-0">Unpin</button>
                </div>

                <!-- In-Chat Search -->
                <div v-if="showMsgSearch" class="bg-white/95 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 px-4 md:px-6 py-2">
                    <div class="flex items-center gap-2 max-w-3xl mx-auto">
                        <input v-model="msgSearchQuery" type="text" placeholder="Filter messages in this chat..."
                            class="flex-1 rounded-lg bg-slate-100 dark:bg-slate-800 px-3 py-1.5 text-xs text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/20">
                        <button type="button" @click="showMsgSearch = false; msgSearchQuery = ''" class="text-xs text-slate-500 hover:text-slate-700 px-2">Close</button>
                    </div>
                </div>

                <!-- Messages Feed -->
                <div ref="messagesContainer" @scroll="onScrollFeed" @dragover.prevent @drop.prevent="onDropFile"
                    class="flex-1 overflow-y-auto chat-scroll px-4 md:px-8 py-6 space-y-3.5">
                    <!-- Polls -->
                    <div v-for="poll in polls" :key="poll.id"
                        class="max-w-md mx-auto my-3 bg-white/95 dark:bg-slate-800/95 backdrop-blur-sm rounded-2xl border border-slate-200/80 dark:border-slate-700 p-4 shadow-sm">
                        <div class="flex items-center justify-between mb-1.5">
                            <p class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                                <span>Poll by {{ poll.user_name }}</span>
                            </p>
                            <span class="text-[10px] text-slate-400">{{ poll.total_votes }} {{ poll.total_votes === 1 ? 'vote' : 'votes' }}</span>
                        </div>
                        <p class="text-sm font-bold text-slate-900 dark:text-slate-100 mb-3">{{ poll.question }}</p>
                        <div class="space-y-2">
                            <button v-for="opt in poll.options" :key="opt.id" type="button"
                                @click="router.post(`/polls/${poll.id}/vote`, { poll_option_id: opt.id })"
                                :class="opt.is_my_choice ? 'border-emerald-500 bg-emerald-50/40 dark:bg-emerald-950/30 font-semibold text-emerald-950 dark:text-emerald-100' : 'border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700/50 text-slate-800 dark:text-slate-200'"
                                class="w-full text-left relative overflow-hidden rounded-xl border px-3 py-2 text-xs transition">
                                <span class="pointer-events-none absolute inset-y-0 left-0 transition-all duration-300"
                                    :class="opt.is_my_choice ? 'bg-emerald-500/20 dark:bg-emerald-500/25' : 'bg-slate-200/70 dark:bg-slate-700/60'"
                                    :style="{ width: `${opt.pct}%` }"></span>
                                <div class="flex justify-between relative z-10">
                                    <span>{{ opt.is_my_choice ? '✓ ' : '' }}{{ opt.label }}</span>
                                    <span class="text-slate-500 dark:text-slate-400 font-medium">{{ opt.pct }}% ({{ opt.count }})</span>
                                </div>
                            </button>
                        </div>
                    </div>

                    <div v-if="localHasOlder" class="flex justify-center mb-3">
                        <button type="button" @click="loadOlderMessages"
                            class="px-3.5 py-1.5 rounded-full bg-white dark:bg-slate-800 text-xs font-medium text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-slate-700 shadow-xs hover:bg-emerald-50 transition">
                            Load older messages
                        </button>
                    </div>

                    <template v-for="(msg, idx) in visibleMessages" :key="msg.id">
                        <div v-if="idx === 0 || msg.date_label !== visibleMessages[idx - 1].date_label"
                            class="flex justify-center my-3">
                            <span class="px-3 py-1 rounded-full bg-white/90 dark:bg-slate-800 text-[11px] font-medium text-slate-500 dark:text-slate-400 shadow-xs border border-slate-200/70 dark:border-slate-700">
                                {{ msg.date_label }}
                            </span>
                        </div>

                        <MessageBubble
                            :message="msg"
                            :auth-user-id="authUser.id"
                            :is-group="activeConversation.is_group"
                            :other-last-read-at="localOtherLastReadAt"
                            :delivered-ids="localDeliveredIds"
                            @react="toggleReaction"
                            @reply="startReply"
                            @forward="openForwardModal"
                            @pin="togglePin"
                            @star="toggleStar"
                            @report="openReportModal"
                            @edit="openEditModal"
                            @delete="openDeleteModal"
                            @open-lightbox="lightboxSrc = $event"
                        />
                    </template>

                    <!-- Animated Typing Indicator Bubble -->
                    <Transition name="slide-up">
                        <div v-if="typingUsers.length > 0" class="flex items-start gap-2 pt-1">
                            <div class="inline-flex items-center gap-2 rounded-2xl rounded-tl-sm bg-white dark:bg-slate-800/95 border border-slate-200/80 dark:border-slate-700/80 px-3.5 py-2.5 shadow-sm">
                                <div class="flex items-center gap-1">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-bounce [animation-delay:-0.3s]"></span>
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-bounce [animation-delay:-0.15s]"></span>
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-bounce"></span>
                                </div>
                                <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400">
                                    {{ typingUsers.join(', ') }} {{ typingUsers.length === 1 ? 'is' : 'are' }} typing...
                                </span>
                            </div>
                        </div>
                    </Transition>
                </div>

                <!-- Scroll to Bottom Button -->
                <Transition name="slide-up">
                <button v-if="showScrollBtn" type="button" @click="scrollToBottom(true)"
                    class="flex absolute bottom-20 right-6 w-9 h-9 rounded-full bg-white dark:bg-slate-800 shadow-md border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:text-emerald-600 items-center justify-center transition z-10">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                </Transition>

                <!-- Message Composer Area -->
                <footer class="bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border-t border-slate-200/80 dark:border-slate-800 px-4 py-2.5 shrink-0 relative">
                    <div v-if="activeConversation.is_broadcast && !activeConversation.can_post_broadcast"
                        class="text-center py-2 text-xs text-slate-500 dark:text-slate-400">
                        Broadcast channel — only channel admins can send messages.
                    </div>
                    <div v-else-if="isBlockedWithPeer" class="text-center py-2 text-xs text-slate-500">
                        Messaging is disabled because one of you has blocked the other.
                    </div>
                    <template v-else>
                        <!-- Reply Preview -->
                        <div v-if="replyTo" class="max-w-5xl mx-auto mb-2 rounded-xl bg-slate-100 dark:bg-slate-800 border-l-4 border-emerald-500 px-3 py-2 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400">Replying to {{ replyTo.user_name }}</p>
                                <p class="text-xs text-slate-600 dark:text-slate-300 truncate">{{ replyTo.body || replyTo.attachment_name || 'Attachment' }}</p>
                            </div>
                            <button type="button" @click="replyTo = null" class="text-slate-400 hover:text-slate-600 text-base px-1">&times;</button>
                        </div>

                        <!-- Attachment Preview -->
                        <div v-if="attachmentFile" class="max-w-5xl mx-auto mb-2 rounded-xl bg-sky-50 dark:bg-sky-950/50 border border-sky-200 dark:border-sky-800 px-3 py-2 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <img v-if="attachmentThumb" :src="attachmentThumb" alt="" class="w-10 h-10 rounded-lg object-cover border border-sky-200 shrink-0">
                                <div class="min-w-0">
                                    <p class="text-xs font-medium text-sky-900 dark:text-sky-200 truncate">{{ attachmentFile.name }}</p>
                                    <p class="text-[11px] text-sky-600 dark:text-sky-400">{{ attachmentSizeLabel }}</p>
                                </div>
                            </div>
                            <button type="button" @click="clearAttachment" class="text-sky-500 hover:text-sky-700 text-base px-1">&times;</button>
                        </div>

                        <!-- Voice Recording Bar -->
                        <div v-if="isRecordingVoice" class="max-w-5xl mx-auto mb-2 rounded-xl bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800 px-4 py-2 flex items-center justify-between">
                            <div class="flex items-center gap-2 text-xs font-semibold text-red-600">
                                <span class="w-2.5 h-2.5 rounded-full bg-red-500 animate-pulse"></span>
                                <span>Recording voice note: {{ voiceTimerFormatted }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="cancelVoiceRecording" class="text-xs text-slate-500 hover:text-slate-700">Cancel</button>
                                <button type="button" @click="stopAndSendVoice" class="px-3 py-1 rounded-lg bg-red-600 text-white text-xs font-semibold hover:bg-red-700">Send Voice</button>
                            </div>
                        </div>

                        <!-- Emoji Picker -->
                        <Transition name="slide-up">
                        <div v-if="showEmojiPicker" @click.stop
                            class="absolute bottom-16 left-4 bg-white dark:bg-slate-800 rounded-2xl shadow-xl border border-slate-200 dark:border-slate-700 p-3 w-64 max-w-[calc(100vw-2rem)] z-20">
                            <div class="grid grid-cols-6 gap-1.5 text-lg">
                                <button v-for="emoji in quickEmojis" :key="emoji" type="button" @click="composerBody += emoji; showEmojiPicker = false"
                                    class="p-1.5 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-700 transition text-center">{{ emoji }}</button>
                            </div>
                        </div>
                        </Transition>

                        <!-- Schedule Popover -->
                        <div v-if="showSchedulePicker" class="max-w-5xl mx-auto mb-2 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 px-3 py-2 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2 text-xs text-amber-800 dark:text-amber-200">
                                <svg class="w-4 h-4 text-amber-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>Schedule send:</span>
                                <input v-model="scheduledAt" type="datetime-local" class="rounded-lg border border-amber-300 dark:border-amber-700 dark:bg-slate-800 px-2 py-1 text-xs">
                            </div>
                            <button type="button" @click="scheduledAt = ''; showSchedulePicker = false" class="text-xs font-medium text-amber-600 hover:underline">Clear</button>
                        </div>

                        <form @submit.prevent="sendMessage" class="flex items-end gap-1.5 max-w-5xl mx-auto">
                            <input ref="fileInput" type="file" class="hidden" @change="onFileSelect"
                                accept="image/*,video/*,audio/*,.pdf,.txt,.csv,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.rar">

                            <button type="button" @click.stop="showEmojiPicker = !showEmojiPicker" title="Emoji"
                                class="w-10 h-10 rounded-xl text-slate-500 dark:text-slate-400 hover:text-emerald-600 hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center transition shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </button>

                            <button type="button" @click="$refs.fileInput.click()" title="Attach file or image"
                                class="w-10 h-10 rounded-xl text-slate-500 dark:text-slate-400 hover:text-emerald-600 hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center transition shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                                </svg>
                            </button>

                            <button type="button" @click="startVoiceRecording" title="Record voice message"
                                class="w-10 h-10 rounded-xl text-slate-500 dark:text-slate-400 hover:text-emerald-600 hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center transition shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z"/>
                                </svg>
                            </button>

                            <textarea v-model="composerBody" rows="1" maxlength="2000"
                                placeholder="Write a message... (use @name to mention)"
                                @input="onTyping"
                                @keydown.enter.exact.prevent="sendMessage"
                                @paste="onPasteFile"
                                class="flex-1 resize-none max-h-32 rounded-2xl bg-slate-100 dark:bg-slate-800 border border-slate-200/70 dark:border-slate-700/70 px-4 py-2.5 text-sm text-slate-900 dark:text-slate-100 placeholder:text-slate-400 focus:bg-white dark:focus:bg-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15 transition"></textarea>

                            <button type="button" @click="showSchedulePicker = !showSchedulePicker" title="Schedule message"
                                class="w-10 h-10 rounded-xl text-slate-500 dark:text-slate-400 hover:text-emerald-600 hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center transition shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </button>

                            <button type="submit" aria-label="Send message"
                                class="w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white flex items-center justify-center active:scale-95 shadow-md shadow-emerald-600/25 transition shrink-0">
                                <svg class="w-4 h-4 translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                                </svg>
                            </button>
                        </form>
                        <p v-if="formFeedback" :class="formFeedbackIsSuccess ? 'text-emerald-600' : 'text-red-600'" class="text-xs mt-1.5 text-center">{{ formFeedback }}</p>
                    </template>
                </footer>
            </template>

            <!-- Empty Welcome State -->
            <template v-else>
                <div v-if="$page.props.flash?.status" class="bg-emerald-50 dark:bg-emerald-950/60 border-b border-emerald-200 dark:border-emerald-800 px-6 py-2 text-xs text-emerald-800 dark:text-emerald-200">
                    {{ $page.props.flash.status }}
                </div>
                <div class="flex-1 flex flex-col items-center justify-center text-center p-8">
                    <div class="w-20 h-20 rounded-3xl bg-gradient-to-br from-emerald-500/15 to-teal-500/15 dark:from-emerald-500/20 dark:to-teal-500/10 ring-1 ring-emerald-500/20 text-emerald-600 dark:text-emerald-400 flex items-center justify-center mb-5 shadow-sm">
                        <svg class="w-9 h-9" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                        </svg>
                    </div>
                    <h2 class="text-xl font-bold text-slate-800 dark:text-slate-100 tracking-tight">PulseChat Messaging</h2>
                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-1.5 max-w-sm leading-relaxed">
                        Select a conversation from the sidebar or start a new direct or group chat.
                    </p>
                    <div class="mt-6 flex items-center gap-3">
                        <button type="button" @click="activeModal = 'direct-chat'"
                            class="rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 px-5 py-2.5 text-xs font-semibold text-white shadow-md shadow-emerald-600/20 transition">
                            New Chat
                        </button>
                        <button type="button" @click="activeModal = 'group-chat'"
                            class="rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-5 py-2.5 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                            New Group
                        </button>
                    </div>
                </div>
            </template>
        </main>
    </div>

    <!-- WebRTC Call Modal -->
    <div v-if="showCallModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/90 px-4">
        <div class="modal-card w-full max-w-lg bg-slate-900 rounded-2xl border border-slate-800 p-5 text-white text-center space-y-4">
            <p class="text-sm font-semibold text-emerald-400">{{ callStatus }}</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <video ref="localVideo" autoplay muted playsinline class="w-full h-40 sm:h-44 bg-black rounded-xl object-cover"></video>
                <video ref="remoteVideo" autoplay playsinline class="w-full h-40 sm:h-44 bg-black rounded-xl object-cover"></video>
            </div>
            <div v-if="incomingOffer" class="flex justify-center gap-3">
                <button type="button" @click="acceptIncomingCall" class="px-5 py-2 rounded-full bg-emerald-600 text-xs font-semibold hover:bg-emerald-700">Accept</button>
                <button type="button" @click="rejectIncomingCall" class="px-5 py-2 rounded-full bg-red-600 text-xs font-semibold hover:bg-red-700">Decline</button>
            </div>
            <div v-else class="flex justify-center gap-3">
                <button type="button" @click="endCall" class="px-5 py-2 rounded-full bg-red-600 text-xs font-semibold hover:bg-red-700">End Call</button>
            </div>
        </div>
    </div>

    <ChatModals
        :active-modal="activeModal"
        :auth-user="authUser"
        :logged-accounts="loggedAccounts"
        :active-conversation="activeConversation"
        :all-user-conversations="allUserConversations"
        :direct-contacts="directContacts"
        :contacts="contacts"
        :viewing-story="viewingStory"
        :contact-profile="contactProfile"
        :lightbox-src="lightboxSrc"
        :initial-edit-body="editingMessage?.body || ''"
        :report-target="reportTarget"
        @close="activeModal = null"
        @switch-modal="activeModal = $event"
        @open-lightbox="lightboxSrc = $event"
        @close-lightbox="lightboxSrc = null"
        @submit-forward="submitForward"
        @submit-edit="submitEdit"
        @submit-delete="submitDelete"
    />
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import ChatSidebar from '../../Components/Chat/ChatSidebar.vue';
import MessageBubble from '../../Components/Chat/MessageBubble.vue';
import ChatModals from '../../Components/Chat/ChatModals.vue';

const props = defineProps({
    authUser: { type: Object, required: true },
    conversations: { type: Array, default: () => [] },
    archivedConversations: { type: Array, default: () => [] },
    activeConversation: { type: Object, default: null },
    directPeer: { type: Object, default: null },
    messages: { type: Array, default: () => [] },
    hasOlderMessages: { type: Boolean, default: false },
    otherLastReadAt: { type: String, default: null },
    pinnedMessages: { type: Array, default: () => [] },
    polls: { type: Array, default: () => [] },
    notifications: { type: Array, default: () => [] },
    stories: { type: Array, default: () => [] },
    contacts: { type: Array, default: () => [] },
    directContacts: { type: Array, default: () => [] },
    callLogs: { type: Array, default: () => [] },
    loggedAccounts: { type: Array, default: () => [] },
    isBlockedByMe: { type: Boolean, default: false },
    isBlockedWithPeer: { type: Boolean, default: false },
});

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
const isDark = ref(document.documentElement.classList.contains('dark'));
function toggleTheme() {
    isDark.value = document.documentElement.classList.toggle('dark');
    localStorage.setItem('pulsechat_theme', isDark.value ? 'dark' : 'light');
}

function initials(name) {
    return (name || '?').trim().split(/\s+/).filter(Boolean).slice(0, 2).map(w => w[0].toUpperCase()).join('') || '?';
}

const activeModal = ref(null);
const lightboxSrc = ref(null);
const viewingStory = ref(null);
const contactProfile = ref(null);
const showMoreMenu = ref(false);
const showMsgSearch = ref(false);
const msgSearchQuery = ref('');
const localNotifications = ref([...props.notifications]);
watch(() => props.notifications, (v) => { localNotifications.value = [...v]; });

const allUserConversations = computed(() => [...props.conversations, ...props.archivedConversations]);

// Peer & Subtitle state
const peerProfile = ref(props.directPeer);
watch(() => props.directPeer, (v) => { peerProfile.value = v; });
const typingUsers = ref([]);
const subtitleText = computed(() => {
    if (typingUsers.value.length > 0) return `${typingUsers.value.join(', ')} is typing...`;
    if (peerProfile.value?.last_seen) return peerProfile.value.last_seen;
    return props.activeConversation?.subtitle || '';
});
const subtitleHighlight = computed(() => typingUsers.value.length > 0 || peerProfile.value?.last_seen === 'Online');

function openHeaderProfile() {
    if (peerProfile.value) {
        contactProfile.value = peerProfile.value;
        activeModal.value = 'contact-profile';
    } else if (props.activeConversation?.is_group) {
        activeModal.value = 'group-info';
    }
}

function openStoryViewer(story) {
    viewingStory.value = story;
    activeModal.value = 'story-viewer';
    if (!story.is_own) {
        fetch(`/stories/${story.id}/view`, {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
        }).catch(() => {});
    }
}

// Messages state
const localMessages = ref([...props.messages]);
const localHasOlder = ref(props.hasOlderMessages);
const localOtherLastReadAt = ref(props.otherLastReadAt);
const localDeliveredIds = ref([]);
watch(() => props.messages, (v) => {
    localMessages.value = [...v];
    nextTick(() => scrollToBottom(false));
});
watch(() => props.hasOlderMessages, (v) => { localHasOlder.value = v; });
watch(() => props.otherLastReadAt, (v) => { localOtherLastReadAt.value = v; });

const visibleMessages = computed(() => {
    const q = msgSearchQuery.value.trim().toLowerCase();
    if (!q) return localMessages.value;
    return localMessages.value.filter(m => (m.body || '').toLowerCase().includes(q));
});

const messagesContainer = ref(null);
const showScrollBtn = ref(false);
function scrollToBottom(smooth = false) {
    const el = messagesContainer.value;
    if (!el) return;
    el.scrollTo({ top: el.scrollHeight, behavior: smooth ? 'smooth' : 'auto' });
}
function onScrollFeed() {
    const el = messagesContainer.value;
    if (!el) return;
    showScrollBtn.value = (el.scrollHeight - el.scrollTop - el.clientHeight) > 180;
}

async function loadOlderMessages() {
    const oldest = localMessages.value[0]?.id;
    if (!oldest || !props.activeConversation) return;
    const res = await fetch(`/conversations/${props.activeConversation.id}/messages?before_id=${oldest}`, {
        headers: { Accept: 'application/json' },
    });
    if (!res.ok) return;
    const data = await res.json();
    const existingIds = new Set(localMessages.value.map(m => m.id));
    const older = (data.messages || []).filter(m => !existingIds.has(m.id));
    localMessages.value = [...older, ...localMessages.value];
    localHasOlder.value = Boolean(data.has_more);
}

// Composer
const composerBody = ref('');
const replyTo = ref(null);
const attachmentFile = ref(null);
const attachmentThumb = ref(null);
const showEmojiPicker = ref(false);
const showSchedulePicker = ref(false);
const scheduledAt = ref('');
const formFeedback = ref('');
const formFeedbackIsSuccess = ref(false);
const quickEmojis = ['😀','😂','😍','🥰','😎','🤔','😭','🙏','👍','👏','🔥','❤️','🎉','✨','💯','🚀','👀','🙌'];
let lastTypingPing = 0;

const attachmentSizeLabel = computed(() => {
    if (!attachmentFile.value) return '';
    const s = attachmentFile.value.size;
    return s < 1048576 ? `${Math.max(1, Math.round(s / 1024))} KB` : `${(s / 1048576).toFixed(1)} MB`;
});

function setAttachment(file) {
    if (!file) return;
    attachmentFile.value = file;
    attachmentThumb.value = file.type.startsWith('image/') ? URL.createObjectURL(file) : null;
}
function onFileSelect(e) { setAttachment(e.target.files[0]); }
function onDropFile(e) { setAttachment(e.dataTransfer?.files?.[0]); }
function onPasteFile(e) {
    for (const item of (e.clipboardData?.items || [])) {
        if (item.kind === 'file') {
            setAttachment(item.getAsFile());
            break;
        }
    }
}
function clearAttachment() {
    attachmentFile.value = null;
    attachmentThumb.value = null;
}

function onTyping() {
    const now = Date.now();
    if (props.activeConversation && now - lastTypingPing > 2500 && composerBody.value.trim().length > 0) {
        lastTypingPing = now;
        fetch(`/conversations/${props.activeConversation.id}/typing`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf() },
        }).catch(() => {});
    }
}

async function sendMessage() {
    if (!props.activeConversation) return;
    const body = composerBody.value.trim();
    if (!body && !attachmentFile.value) return;
    formFeedback.value = '';

    const fd = new FormData();
    if (body) fd.append('body', body);
    if (replyTo.value) fd.append('reply_to_id', replyTo.value.id);
    if (scheduledAt.value) fd.append('scheduled_at', scheduledAt.value);
    if (attachmentFile.value) fd.append('attachment', attachmentFile.value);

    try {
        const res = await fetch(`/conversations/${props.activeConversation.id}/messages`, {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
            body: fd,
        });
        const data = await res.json();
        if (!res.ok) {
            formFeedbackIsSuccess.value = false;
            formFeedback.value = data.message || 'Unable to send message.';
            return;
        }
        composerBody.value = '';
        replyTo.value = null;
        clearAttachment();
        scheduledAt.value = '';
        showSchedulePicker.value = false;
        if (data.scheduled) {
            formFeedbackIsSuccess.value = true;
            formFeedback.value = 'Message scheduled!';
        } else if (data.message && !localMessages.value.some(m => m.id === data.message.id)) {
            localMessages.value.push(data.message);
            nextTick(() => scrollToBottom(true));
        }
    } catch (_) {
        formFeedbackIsSuccess.value = false;
        formFeedback.value = 'Connection error. Please try again.';
    }
}

// Voice Recording
const isRecordingVoice = ref(false);
const voiceSeconds = ref(0);
let mediaRecorder = null;
let voiceChunks = [];
let voiceTimer = null;
const voiceTimerFormatted = computed(() => {
    const m = String(Math.floor(voiceSeconds.value / 60)).padStart(2, '0');
    const s = String(voiceSeconds.value % 60).padStart(2, '0');
    return `${m}:${s}`;
});
async function startVoiceRecording() {
    if (!navigator.mediaDevices?.getUserMedia) return;
    try {
        const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
        voiceChunks = [];
        voiceSeconds.value = 0;
        mediaRecorder = new MediaRecorder(stream);
        mediaRecorder.ondataavailable = (e) => { if (e.data.size > 0) voiceChunks.push(e.data); };
        mediaRecorder.start();
        isRecordingVoice.value = true;
        voiceTimer = setInterval(() => { voiceSeconds.value++; }, 1000);
    } catch (_) {}
}
function cancelVoiceRecording() {
    clearInterval(voiceTimer);
    if (mediaRecorder && mediaRecorder.state !== 'inactive') {
        mediaRecorder.stream.getTracks().forEach(t => t.stop());
        mediaRecorder.stop();
    }
    mediaRecorder = null;
    isRecordingVoice.value = false;
}
function stopAndSendVoice() {
    clearInterval(voiceTimer);
    if (!mediaRecorder || !props.activeConversation) return;
    mediaRecorder.onstop = async () => {
        const blob = new Blob(voiceChunks, { type: 'audio/webm' });
        const fd = new FormData();
        fd.append('attachment', blob, `voice-note-${Date.now()}.webm`);
        const res = await fetch(`/conversations/${props.activeConversation.id}/messages`, {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
            body: fd,
        });
        if (res.ok) {
            const data = await res.json();
            if (data.message) {
                localMessages.value.push(data.message);
                nextTick(() => scrollToBottom(true));
            }
        }
        isRecordingVoice.value = false;
    };
    mediaRecorder.stream.getTracks().forEach(t => t.stop());
    mediaRecorder.stop();
    mediaRecorder = null;
}

// Message Actions
async function toggleReaction(messageId, emoji) {
    const res = await fetch(`/messages/${messageId}/reactions`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
        body: JSON.stringify({ emoji }),
    });
    if (!res.ok) return;
    const data = await res.json();
    const msg = localMessages.value.find(m => m.id === messageId);
    if (msg) msg.reactions = data.reactions || [];
}

function startReply(msg) { replyTo.value = msg; }

const forwardingMessageId = ref(null);
function openForwardModal(id) { forwardingMessageId.value = id; activeModal.value = 'forward'; }
async function submitForward(targetId) {
    if (!forwardingMessageId.value || !targetId) return;
    const res = await fetch(`/messages/${forwardingMessageId.value}/forward`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
        body: JSON.stringify({ conversation_id: Number(targetId) }),
    });
    if (res.ok) activeModal.value = null;
}

async function togglePin(id) {
    const res = await fetch(`/messages/${id}/pin`, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf() } });
    if (res.ok) router.reload({ preserveScroll: true });
}

async function toggleStar(id) {
    const res = await fetch(`/messages/${id}/star`, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf() } });
    if (!res.ok) return;
    const data = await res.json();
    const msg = localMessages.value.find(m => m.id === id);
    if (msg) msg.is_starred = Boolean(data.is_starred);
}

const editingMessage = ref(null);
function openEditModal(msg) { editingMessage.value = msg; activeModal.value = 'edit'; }
async function submitEdit(body) {
    if (!editingMessage.value || !body.trim()) return;
    const res = await fetch(`/messages/${editingMessage.value.id}`, {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
        body: JSON.stringify({ body: body.trim() }),
    });
    if (res.ok) {
        const data = await res.json();
        const msg = localMessages.value.find(m => m.id === editingMessage.value.id);
        if (msg) {
            msg.body = data.message.body;
            msg.edited_at = data.message.edited_at || 'edited';
        }
        activeModal.value = null;
    }
}

const deletingMessageId = ref(null);
function openDeleteModal(id) { deletingMessageId.value = id; activeModal.value = 'delete'; }
async function submitDelete() {
    if (!deletingMessageId.value) return;
    const res = await fetch(`/messages/${deletingMessageId.value}`, {
        method: 'DELETE',
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
    });
    if (res.ok) {
        localMessages.value = localMessages.value.filter(m => m.id !== deletingMessageId.value);
        activeModal.value = null;
    }
}

const reportTarget = ref({ userId: null, messageId: null });
function openReportModal(userId, messageId) {
    reportTarget.value = { userId, messageId };
    activeModal.value = 'report';
}

// WebRTC Calls
const showCallModal = ref(false);
const callStatus = ref('Connecting...');
const localVideo = ref(null);
const remoteVideo = ref(null);
const incomingOffer = ref(null);
let peerConn = null;
let localStream = null;

async function sendCallSignal(type, payload = null, isVideo = false) {
    if (!props.activeConversation) return;
    await fetch(`/conversations/${props.activeConversation.id}/call-signal`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
        body: JSON.stringify({ type, payload, is_video: isVideo }),
    });
}
function createPeerConnection(isVideo) {
    const pc = new RTCPeerConnection({ iceServers: [{ urls: 'stun:stun.l.google.com:19302' }] });
    pc.onicecandidate = (e) => { if (e.candidate) sendCallSignal('ice', e.candidate.toJSON(), isVideo); };
    pc.ontrack = (e) => { if (remoteVideo.value) remoteVideo.value.srcObject = e.streams[0]; };
    return pc;
}
async function startCall(isVideo) {
    if (!navigator.mediaDevices?.getUserMedia) return;
    try {
        showCallModal.value = true;
        callStatus.value = isVideo ? 'Calling (Video)...' : 'Calling (Audio)...';
        localStream = await navigator.mediaDevices.getUserMedia({ audio: true, video: isVideo });
        await nextTick();
        if (localVideo.value) localVideo.value.srcObject = localStream;
        peerConn = createPeerConnection(isVideo);
        localStream.getTracks().forEach(t => peerConn.addTrack(t, localStream));
        const offer = await peerConn.createOffer();
        await peerConn.setLocalDescription(offer);
        await sendCallSignal('offer', offer, isVideo);
    } catch (_) {
        cleanupCall();
    }
}
async function acceptIncomingCall() {
    if (!incomingOffer.value) return;
    const { payload, is_video } = incomingOffer.value;
    incomingOffer.value = null;
    callStatus.value = 'Connected';
    localStream = await navigator.mediaDevices.getUserMedia({ audio: true, video: is_video });
    if (localVideo.value) localVideo.value.srcObject = localStream;
    peerConn = createPeerConnection(is_video);
    localStream.getTracks().forEach(t => peerConn.addTrack(t, localStream));
    await peerConn.setRemoteDescription(new RTCSessionDescription(payload));
    const answer = await peerConn.createAnswer();
    await peerConn.setLocalDescription(answer);
    await sendCallSignal('answer', answer, is_video);
}
async function rejectIncomingCall() { incomingOffer.value = null; await sendCallSignal('reject'); cleanupCall(); }
async function endCall() { await sendCallSignal('hangup'); cleanupCall(); }
function cleanupCall() {
    if (peerConn) { peerConn.close(); peerConn = null; }
    if (localStream) { localStream.getTracks().forEach(t => t.stop()); localStream = null; }
    showCallModal.value = false;
}
async function handleCallSignal(sig) {
    if (sig.type === 'offer') {
        incomingOffer.value = sig;
        showCallModal.value = true;
        callStatus.value = `Incoming ${sig.is_video ? 'Video' : 'Voice'} Call from ${sig.from_name}`;
    } else if (sig.type === 'answer' && peerConn) {
        await peerConn.setRemoteDescription(new RTCSessionDescription(sig.payload));
        callStatus.value = 'Connected';
    } else if (sig.type === 'ice' && peerConn && sig.payload) {
        await peerConn.addIceCandidate(new RTCIceCandidate(sig.payload));
    } else if (sig.type === 'hangup' || sig.type === 'reject') {
        cleanupCall();
    }
}

// Polling & Global Listeners
let pollInterval = null;
function closeMenus() {
    showMoreMenu.value = false;
    showEmojiPicker.value = false;
}
function onKeydown(e) {
    if (e.key === 'Escape') {
        closeMenus();
        activeModal.value = null;
        lightboxSrc.value = null;
    }
}

onMounted(() => {
    scrollToBottom(false);
    document.addEventListener('click', closeMenus);
    document.addEventListener('keydown', onKeydown);

    if (props.activeConversation) {
        pollInterval = setInterval(async () => {
            try {
                const afterId = localMessages.value[localMessages.value.length - 1]?.id || 0;
                const res = await fetch(`/conversations/${props.activeConversation.id}/messages?after_id=${afterId}`, {
                    headers: { Accept: 'application/json' },
                });
                if (!res.ok) return;
                const data = await res.json();
                for (const m of (data.messages || [])) {
                    if (!localMessages.value.some(x => x.id === m.id)) {
                        localMessages.value.push(m);
                        nextTick(() => scrollToBottom(true));
                        if (Number(m.user_id) !== Number(props.authUser.id) && document.hidden && 'Notification' in window && Notification.permission === 'granted') {
                            new Notification(m.user_name, { body: m.body || 'Sent an attachment' });
                        }
                    }
                }
                localOtherLastReadAt.value = data.other_last_read_at;
                localDeliveredIds.value = data.delivered_ids || [];
                typingUsers.value = data.typing_users || [];
                if (peerProfile.value && data.peer_avatar_url !== undefined) {
                    peerProfile.value = {
                        ...peerProfile.value,
                        avatar_url: data.peer_avatar_url,
                        name: data.peer_name || peerProfile.value.name,
                        last_seen: data.peer_last_seen || peerProfile.value.last_seen,
                        status_text: data.peer_status ?? peerProfile.value.status_text,
                        bio: data.peer_bio ?? peerProfile.value.bio,
                    };
                }
                for (const sig of (data.call_signals || [])) {
                    handleCallSignal(sig);
                }
            } catch (_) {}
        }, 3500);
    }
});

onBeforeUnmount(() => {
    clearInterval(pollInterval);
    document.removeEventListener('click', closeMenus);
    document.removeEventListener('keydown', onKeydown);
});
</script>
