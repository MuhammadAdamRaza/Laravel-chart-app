<template>
    <aside :class="activeConversation ? 'hidden md:flex' : 'flex'"
        class="w-full md:w-[340px] lg:w-[380px] bg-white dark:bg-slate-900 border-r border-slate-200 dark:border-slate-800 flex-col shrink-0 relative">
        <!-- Profile & Actions Header -->
        <div class="px-4 py-3 bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border-b border-slate-200/80 dark:border-slate-800 flex items-center justify-between gap-2 relative z-30">
            <button type="button" @click="$emit('open-modal', 'profile')" class="flex-1 flex items-center gap-3 min-w-0 text-left group">
                <div class="relative shrink-0">
                    <img v-if="authUser.avatar_url" :src="authUser.avatar_url" :alt="authUser.name"
                        class="w-10 h-10 rounded-full object-cover shadow-sm ring-2 ring-transparent group-hover:ring-emerald-500/40 transition">
                    <div v-else
                        class="w-10 h-10 rounded-full bg-gradient-to-br from-emerald-500 to-teal-600 text-white font-semibold text-sm flex items-center justify-center shadow-sm ring-2 ring-transparent group-hover:ring-emerald-500/40 transition">
                        {{ initials(authUser.name) }}
                    </div>
                    <span class="absolute bottom-0 right-0 w-2.5 h-2.5 rounded-full bg-emerald-400 ring-2 ring-white dark:ring-slate-900"></span>
                </div>
                <div class="min-w-0">
                    <p class="font-semibold text-slate-900 dark:text-slate-100 text-sm truncate group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition">{{ authUser.name }}</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ authUser.status_text || 'Online' }}</p>
                </div>
            </button>

            <div class="flex items-center gap-0.5 shrink-0">
                <button type="button" @click.stop="showNotifications = !showNotifications; showMenu = false" title="Notifications"
                    class="relative p-2 rounded-xl text-slate-500 dark:text-slate-300 hover:text-emerald-600 hover:bg-emerald-50 dark:hover:bg-slate-800 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                    <span v-if="notifications.length > 0" class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-red-500 ring-2 ring-white dark:ring-slate-900"></span>
                </button>
                <button type="button" @click="$emit('open-modal', 'direct-chat')" title="New Chat"
                    class="p-2 rounded-xl text-slate-500 dark:text-slate-300 hover:text-emerald-600 hover:bg-emerald-50 dark:hover:bg-slate-800 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                </button>
                <button type="button" @click.stop="showMenu = !showMenu; showNotifications = false" title="Menu"
                    class="p-2 rounded-xl text-slate-500 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v.01M12 12v.01M12 19v.01"/>
                    </svg>
                </button>
            </div>

            <!-- Sidebar Overflow Menu -->
            <Transition name="pop">
            <div v-if="showMenu" @click.stop
                class="absolute right-3 top-14 w-56 bg-white/95 dark:bg-slate-900/95 backdrop-blur-xl rounded-2xl shadow-2xl border border-slate-200/80 dark:border-slate-700/80 py-1.5 z-40 text-xs font-medium text-slate-700 dark:text-slate-200">
                <button type="button" @click="showMenu = false; $emit('open-modal', 'group-chat')"
                    class="w-full text-left px-3.5 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/80 flex items-center gap-2.5 transition">
                    <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>New Group / Channel</span>
                </button>
                <button type="button" @click="showMenu = false; $emit('open-modal', 'contacts')"
                    class="w-full text-left px-3.5 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/80 flex items-center gap-2.5 transition">
                    <svg class="w-4 h-4 text-sky-600 dark:text-sky-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Contacts</span>
                </button>
                <button type="button" @click="showMenu = false; $emit('open-modal', 'profile')"
                    class="w-full text-left px-3.5 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/80 flex items-center gap-2.5 transition">
                    <svg class="w-4 h-4 text-slate-500 dark:text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>Settings & Accounts</span>
                </button>
                <button type="button" @click="$emit('toggle-theme'); showMenu = false"
                    class="w-full text-left px-3.5 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/80 flex items-center gap-2.5 transition">
                    <svg v-if="isDark" class="w-4 h-4 text-amber-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    <svg v-else class="w-4 h-4 text-amber-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                    <span>Toggle Dark Mode</span>
                </button>
                <div class="border-t border-slate-100 dark:border-slate-800 my-1"></div>
                <button type="button" @click="$emit('logout')"
                    class="w-full text-left px-3.5 py-2.5 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/40 flex items-center gap-2.5 transition">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    <span>Sign Out</span>
                </button>
            </div>
            </Transition>
        </div>

        <!-- Notifications Popover -->
        <Transition name="pop">
        <div v-if="showNotifications" @click.stop
            class="absolute top-16 left-3 right-3 z-30 bg-white dark:bg-slate-800 rounded-2xl shadow-xl border border-slate-200 dark:border-slate-700 overflow-hidden">
            <div class="px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between">
                <span class="text-xs font-bold text-slate-800 dark:text-slate-100">Notifications</span>
                <button type="button" @click="markNotificationsRead" class="text-[11px] font-medium text-emerald-600 hover:underline">Mark all read</button>
            </div>
            <div class="max-h-64 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-700">
                <Link v-for="notif in notifications" :key="notif.id" :href="`/conversations/${notif.conversation_id}`"
                    class="block px-4 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-700/50">
                    <p class="text-xs font-semibold text-slate-800 dark:text-slate-100">{{ notif.sender_name || 'New message' }}</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 truncate">{{ notif.preview || '' }}</p>
                </Link>
                <p v-if="notifications.length === 0" class="px-4 py-4 text-xs text-slate-400 text-center">No unread notifications.</p>
            </div>
        </div>
        </Transition>

        <!-- Sidebar Tabs: Chats | Calls -->
        <div class="grid grid-cols-2 border-b border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-semibold">
            <button type="button" @click="activeTab = 'chats'"
                :class="activeTab === 'chats' ? 'border-emerald-600 text-emerald-600 dark:text-emerald-400' : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200'"
                class="py-2.5 flex items-center justify-center gap-1.5 border-b-2 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                <span>Chats</span>
            </button>
            <button type="button" @click="activeTab = 'calls'"
                :class="activeTab === 'calls' ? 'border-emerald-600 text-emerald-600 dark:text-emerald-400' : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200'"
                class="py-2.5 flex items-center justify-center gap-1.5 border-b-2 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                <span>Calls</span>
            </button>
        </div>

        <!-- Chats Panel -->
        <div v-show="activeTab === 'chats'" class="flex-1 flex flex-col min-h-0">
            <!-- 24-Hour Stories Strip -->
            <div class="px-3 py-2.5 border-b border-slate-100 dark:border-slate-800 flex items-center gap-2.5 overflow-x-auto chat-scroll">
                <button type="button" @click="$emit('open-modal', 'story-create')" class="flex flex-col items-center gap-1 shrink-0 group">
                    <div class="w-11 h-11 rounded-full border-2 border-dashed border-emerald-500 flex items-center justify-center text-emerald-600 font-bold text-lg group-hover:bg-emerald-50 dark:group-hover:bg-emerald-950/30 transition">
                        +
                    </div>
                    <span class="text-[10px] text-slate-500 dark:text-slate-400">Your Story</span>
                </button>
                <button v-for="story in stories" :key="story.id" type="button" @click="$emit('view-story', story)"
                    class="flex flex-col items-center gap-1 shrink-0">
                    <div class="w-11 h-11 rounded-full p-0.5 bg-gradient-to-tr from-emerald-500 to-sky-500">
                        <div class="w-full h-full rounded-full bg-white dark:bg-slate-900 flex items-center justify-center text-xs font-bold text-slate-700 dark:text-slate-200 overflow-hidden">
                            <img v-if="story.user_avatar" :src="story.user_avatar" class="w-full h-full object-cover">
                            <span v-else>{{ initials(story.user_name) }}</span>
                        </div>
                    </div>
                    <span class="text-[10px] text-slate-600 dark:text-slate-300 truncate max-w-[52px]">{{ story.user_name.split(' ')[0] }}</span>
                </button>
            </div>

            <!-- Sidebar Search -->
            <div class="px-3 py-2.5 border-b border-slate-100 dark:border-slate-800">
                <div class="relative">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input v-model="searchQuery" type="text" placeholder="Search chats or messages..."
                        class="w-full rounded-xl bg-slate-100 dark:bg-slate-800 pl-9 pr-3 py-2 text-xs text-slate-800 dark:text-slate-100 placeholder:text-slate-400 focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 border border-transparent focus:border-emerald-400 transition">
                </div>
                <div v-if="globalResults !== null" class="mt-2 max-h-48 overflow-y-auto rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 divide-y divide-slate-200/70 dark:divide-slate-700">
                    <p v-if="globalResults.length === 0" class="px-3 py-2 text-[11px] text-slate-400">No matching messages.</p>
                    <Link v-for="r in globalResults" :key="r.id" :href="`/conversations/${r.conversation_id}`"
                        class="block px-3 py-2 hover:bg-white dark:hover:bg-slate-700 transition">
                        <div class="flex justify-between text-[11px]">
                            <span class="font-semibold text-emerald-700 dark:text-emerald-400">{{ r.conversation_title }}</span>
                            <span class="text-slate-400">{{ r.time_formatted || '' }}</span>
                        </div>
                        <p class="text-xs text-slate-600 dark:text-slate-300 truncate">{{ r.sender_name }}: {{ r.body }}</p>
                    </Link>
                </div>
            </div>

            <!-- Conversations List -->
            <div class="flex-1 overflow-y-auto chat-scroll divide-y divide-slate-100 dark:divide-slate-800">
                <details v-if="archivedConversations.length > 0" class="bg-slate-50/70 dark:bg-slate-800/40">
                    <summary class="px-4 py-2.5 text-xs font-semibold text-slate-600 dark:text-slate-300 cursor-pointer select-none flex items-center justify-between">
                        <span class="inline-flex items-center gap-2">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                            <span>Archived Chats</span>
                        </span>
                        <span class="px-1.5 py-0.5 rounded-full bg-slate-200 dark:bg-slate-700 text-[10px]">{{ archivedConversations.length }}</span>
                    </summary>
                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        <Link v-for="conv in archivedConversations" :key="conv.id" :href="`/conversations/${conv.id}`"
                            :class="activeConversation?.id === conv.id ? 'bg-emerald-50 dark:bg-emerald-900/30' : ''"
                            class="flex items-center gap-3 px-4 py-2.5 hover:bg-slate-100 dark:hover:bg-slate-800">
                            <div class="w-9 h-9 rounded-full bg-slate-200 dark:bg-slate-700 flex items-center justify-center text-xs font-semibold">
                                {{ initials(conv.title) }}
                            </div>
                            <p class="text-xs font-semibold text-slate-800 dark:text-slate-200 truncate">{{ conv.title }}</p>
                        </Link>
                    </div>
                </details>

                <Link v-for="conv in filteredConversations" :key="conv.id" :href="`/conversations/${conv.id}`"
                    :class="activeConversation?.id === conv.id ? 'bg-emerald-50/90 dark:bg-emerald-950/50 before:content-[\'\'] before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1 before:rounded-r-full before:bg-emerald-500' : ''"
                    class="conversation-item relative flex items-center gap-3 px-4 py-3 hover:bg-slate-50 dark:hover:bg-slate-800/70 transition">
                    <div class="relative shrink-0">
                        <img v-if="conv.peer_avatar_url" :src="conv.peer_avatar_url" :alt="conv.title" class="w-11 h-11 rounded-full object-cover shadow-2xs">
                        <div v-else :class="conv.is_group ? 'bg-sky-100 text-sky-700 dark:bg-sky-900/60 dark:text-sky-300' : 'bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200'"
                            class="w-11 h-11 rounded-full flex items-center justify-center font-semibold text-sm shadow-2xs">
                            <svg v-if="conv.is_group" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            <span v-else>{{ initials(conv.title) }}</span>
                        </div>
                        <span v-if="conv.peer_online" class="absolute bottom-0 right-0 w-2.5 h-2.5 rounded-full bg-emerald-400 ring-2 ring-white dark:ring-slate-900"></span>
                    </div>

                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm font-semibold text-slate-900 dark:text-slate-100 truncate flex items-center gap-1.5">
                                <svg v-if="conv.is_broadcast" class="w-3.5 h-3.5 text-amber-500 shrink-0" title="Broadcast Channel" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                                <span class="truncate">{{ conv.title }}</span>
                                <svg v-if="conv.is_muted" class="w-3.5 h-3.5 text-slate-400 shrink-0" title="Muted" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z"/><path stroke-linecap="round" stroke-linejoin="round" d="M17 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2"/></svg>
                            </p>
                            <span v-if="conv.latest_time" :class="conv.unread_count > 0 ? 'text-emerald-600 dark:text-emerald-400 font-semibold' : 'text-slate-400'" class="text-[11px] shrink-0">
                                {{ conv.latest_time }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between gap-2 mt-0.5">
                            <p class="text-xs text-slate-500 dark:text-slate-400 truncate">
                                <template v-if="conv.latest_preview">
                                    <span class="font-medium text-slate-600 dark:text-slate-300">{{ conv.latest_sender }}:</span>
                                    {{ conv.latest_preview }}
                                </template>
                                <span v-else class="italic text-slate-400">Start the conversation</span>
                            </p>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <svg v-if="conv.is_pinned" class="w-3.5 h-3.5 text-slate-400 rotate-45" title="Pinned" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                <span v-if="conv.unread_count > 0" class="min-w-[20px] h-5 px-1.5 rounded-full bg-emerald-500 text-white text-[10px] font-bold flex items-center justify-center shadow-xs">
                                    {{ conv.unread_count > 99 ? '99+' : conv.unread_count }}
                                </span>
                            </div>
                        </div>
                    </div>
                </Link>

                <div v-if="filteredConversations.length === 0" class="p-8 text-center">
                    <p class="text-sm font-medium text-slate-600 dark:text-slate-300">No conversations yet</p>
                    <p class="text-xs text-slate-400 mt-1">Click the new chat icon above to message someone.</p>
                </div>
            </div>
        </div>

        <!-- Calls History Panel -->
        <div v-show="activeTab === 'calls'" class="flex-1 overflow-y-auto chat-scroll divide-y divide-slate-100 dark:divide-slate-800">
            <div class="px-4 py-2.5 bg-slate-50/70 dark:bg-slate-800/40 flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Recent Calls</span>
                <button type="button" @click="$emit('open-modal', 'direct-chat')" class="text-xs font-semibold text-emerald-600 hover:underline">+ New Call</button>
            </div>
            <div v-for="call in callLogs" :key="call.id" class="px-4 py-3 flex items-center justify-between gap-3 hover:bg-slate-50 dark:hover:bg-slate-800/60 transition">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-full bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300 font-semibold text-xs flex items-center justify-center shrink-0">
                        {{ initials(call.peer_name) }}
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-slate-900 dark:text-slate-100 truncate">{{ call.peer_name }}</p>
                        <p :class="call.status === 'missed' ? 'text-red-500' : 'text-slate-500 dark:text-slate-400'" class="text-[11px]">
                            {{ call.is_outgoing ? '↗ Outgoing' : '↙ Incoming' }}
                            &bull; {{ call.is_video ? 'Video' : 'Voice' }}
                            &bull; {{ call.time_ago }}
                        </p>
                    </div>
                </div>
                <Link :href="`/conversations/${call.conversation_id}`" title="Open chat to call"
                    class="p-2 rounded-xl text-emerald-600 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-slate-800 transition">
                    <svg v-if="call.is_video" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                    <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                </Link>
            </div>
            <div v-if="callLogs.length === 0" class="p-8 text-center">
                <p class="text-sm font-medium text-slate-600 dark:text-slate-300">No recent calls</p>
                <p class="text-xs text-slate-400 mt-1">Open any direct chat and tap the voice or video call icon.</p>
            </div>
        </div>

        <!-- Floating New Chat Button -->
        <button type="button" @click="$emit('open-modal', 'direct-chat')" title="New Chat"
            class="absolute bottom-5 right-5 w-12 h-12 rounded-2xl bg-emerald-600 text-white shadow-lg shadow-emerald-600/30 hover:bg-emerald-700 active:scale-95 flex items-center justify-center transition z-20">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
            </svg>
        </button>
    </aside>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    authUser: { type: Object, required: true },
    conversations: { type: Array, default: () => [] },
    archivedConversations: { type: Array, default: () => [] },
    activeConversation: { type: Object, default: null },
    notifications: { type: Array, default: () => [] },
    stories: { type: Array, default: () => [] },
    callLogs: { type: Array, default: () => [] },
    isDark: { type: Boolean, default: false },
});

const emit = defineEmits(['open-modal', 'toggle-theme', 'logout', 'view-story', 'notifications-cleared']);

const activeTab = ref('chats');
const showMenu = ref(false);
const showNotifications = ref(false);
const searchQuery = ref('');
const globalResults = ref(null);
let searchTimer = null;

function initials(name) {
    return (name || '?').trim().split(/\s+/).filter(Boolean).slice(0, 2).map(w => w[0].toUpperCase()).join('') || '?';
}

const filteredConversations = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return props.conversations;
    return props.conversations.filter(c => (c.title || '').toLowerCase().includes(q));
});

watch(searchQuery, (val) => {
    const q = val.trim();
    clearTimeout(searchTimer);
    if (q.length < 2) {
        globalResults.value = null;
        return;
    }
    searchTimer = setTimeout(async () => {
        try {
            const res = await fetch(`/messages/search?q=${encodeURIComponent(q)}`, {
                headers: { Accept: 'application/json' },
            });
            if (!res.ok) return;
            const data = await res.json();
            globalResults.value = data.results || [];
        } catch (_) {}
    }, 300);
});

async function markNotificationsRead() {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    await fetch('/notifications/read', { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf } });
    showNotifications.value = false;
    emit('notifications-cleared');
}

function closePopovers() {
    showMenu.value = false;
    showNotifications.value = false;
}

onMounted(() => document.addEventListener('click', closePopovers));
onBeforeUnmount(() => document.removeEventListener('click', closePopovers));
</script>
