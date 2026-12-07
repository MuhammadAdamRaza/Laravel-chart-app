@extends('layouts.app', ['title' => $activeConversation ? $activeConversation->displayNameFor(auth()->user()) . ' — PulseChat' : 'PulseChat'])

@section('content')
@php
    $authUser = auth()->user();
    $initials = fn (string $name) => collect(explode(' ', trim($name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->join('') ?: '?';
    $allUserConversations = $conversations->concat($archivedConversations);
@endphp

<div class="h-[100dvh] w-full flex overflow-hidden bg-slate-100 dark:bg-slate-950">
    <!-- Left Sidebar -->
    <aside class="{{ $activeConversation ? 'hidden md:flex' : 'flex' }} w-full md:w-[340px] lg:w-[380px] bg-white dark:bg-slate-900 border-r border-slate-200 dark:border-slate-800 flex-col shrink-0 relative">
        <!-- Profile & Actions Header -->
        <div class="px-4 py-3 bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border-b border-slate-200/80 dark:border-slate-800 flex items-center justify-between gap-2 relative z-30">
            <button type="button" onclick="openModal('profile-modal')" class="flex-1 flex items-center gap-3 min-w-0 text-left group">
                <div class="relative shrink-0">
                    @if ($authUser->avatarUrl())
                        <img src="{{ $authUser->avatarUrl() }}" alt="{{ $authUser->name }}" class="w-10 h-10 rounded-full object-cover shadow-sm ring-2 ring-transparent group-hover:ring-emerald-500/40 transition">
                    @else
                        <div class="w-10 h-10 rounded-full bg-gradient-to-br from-emerald-500 to-teal-600 text-white font-semibold text-sm flex items-center justify-center shadow-sm ring-2 ring-transparent group-hover:ring-emerald-500/40 transition">
                            {{ $initials($authUser->name) }}
                        </div>
                    @endif
                    <span class="absolute bottom-0 right-0 w-2.5 h-2.5 rounded-full bg-emerald-400 ring-2 ring-white dark:ring-slate-900"></span>
                </div>
                <div class="min-w-0">
                    <p class="font-semibold text-slate-900 dark:text-slate-100 text-sm truncate group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition">{{ $authUser->name }}</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ $authUser->status_text ?: 'Online' }}</p>
                </div>
            </button>

            <div class="flex items-center gap-0.5 shrink-0">
                <button type="button" data-popover-trigger="notifications-panel" onclick="toggleNotifications()" title="Notifications"
                    class="relative p-2 rounded-xl text-slate-500 dark:text-slate-300 hover:text-emerald-600 hover:bg-emerald-50 dark:hover:bg-slate-800 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                    @if ($notifications->count() > 0)
                        <span id="notif-badge" class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-red-500 ring-2 ring-white dark:ring-slate-900"></span>
                    @endif
                </button>
                <button type="button" onclick="openModal('direct-chat-modal')" title="New Chat"
                    class="p-2 rounded-xl text-slate-500 dark:text-slate-300 hover:text-emerald-600 hover:bg-emerald-50 dark:hover:bg-slate-800 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                </button>
                <button type="button" data-popover-trigger="sidebar-menu" onclick="document.getElementById('sidebar-menu').classList.toggle('hidden')" title="Menu"
                    class="p-2 rounded-xl text-slate-500 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v.01M12 12v.01M12 19v.01"/>
                    </svg>
                </button>
            </div>

            <!-- Sidebar Overflow Menu -->
            <div id="sidebar-menu" class="hidden absolute right-3 top-14 w-56 bg-white/95 dark:bg-slate-900/95 backdrop-blur-xl rounded-2xl shadow-2xl border border-slate-200/80 dark:border-slate-700/80 py-1.5 z-40 text-xs font-medium text-slate-700 dark:text-slate-200">
                <button type="button" onclick="document.getElementById('sidebar-menu').classList.add('hidden'); openModal('group-chat-modal')"
                    class="w-full text-left px-3.5 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/80 flex items-center gap-2.5 transition">
                    <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>New Group / Channel</span>
                </button>
                <button type="button" onclick="document.getElementById('sidebar-menu').classList.add('hidden'); openModal('contacts-modal')"
                    class="w-full text-left px-3.5 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/80 flex items-center gap-2.5 transition">
                    <svg class="w-4 h-4 text-sky-600 dark:text-sky-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Contacts</span>
                </button>
                <button type="button" onclick="document.getElementById('sidebar-menu').classList.add('hidden'); openModal('profile-modal')"
                    class="w-full text-left px-3.5 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/80 flex items-center gap-2.5 transition">
                    <svg class="w-4 h-4 text-slate-500 dark:text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>Settings & Accounts</span>
                </button>
                <button type="button" onclick="toggleTheme(); document.getElementById('sidebar-menu').classList.add('hidden')"
                    class="w-full text-left px-3.5 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/80 flex items-center gap-2.5 transition">
                    <span id="theme-icon" class="w-4 h-4 flex items-center justify-center text-amber-500 shrink-0"></span>
                    <span>Toggle Dark Mode</span>
                </button>
                <div class="border-t border-slate-100 dark:border-slate-800 my-1"></div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full text-left px-3.5 py-2.5 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/40 flex items-center gap-2.5 transition">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        <span>Sign Out</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Notifications Popover -->
        <div id="notifications-panel" class="hidden absolute top-16 left-3 right-3 z-30 bg-white dark:bg-slate-800 rounded-2xl shadow-xl border border-slate-200 dark:border-slate-700 overflow-hidden">
            <div class="px-4 py-2.5 bg-slate-50 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between">
                <span class="text-xs font-bold text-slate-800 dark:text-slate-100">Notifications</span>
                <button type="button" onclick="markNotificationsRead()" class="text-[11px] font-medium text-emerald-600 hover:underline">Mark all read</button>
            </div>
            <div class="max-h-64 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-700">
                @forelse ($notifications as $notif)
                    <a href="{{ route('conversations.show', $notif->data['conversation_id']) }}" class="block px-4 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-700/50">
                        <p class="text-xs font-semibold text-slate-800 dark:text-slate-100">{{ $notif->data['sender_name'] ?? 'New message' }}</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 truncate">{{ $notif->data['preview'] ?? '' }}</p>
                    </a>
                @empty
                    <p class="px-4 py-4 text-xs text-slate-400 text-center">No unread notifications.</p>
                @endforelse
            </div>
        </div>

        <!-- Sidebar Tabs: Chats | Calls -->
        <div class="grid grid-cols-2 border-b border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-xs font-semibold">
            <button type="button" id="tab-chats-btn" onclick="switchSidebarTab('chats')"
                class="py-2.5 flex items-center justify-center gap-1.5 border-b-2 border-emerald-600 text-emerald-600 dark:text-emerald-400 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                <span>Chats</span>
            </button>
            <button type="button" id="tab-calls-btn" onclick="switchSidebarTab('calls')"
                class="py-2.5 flex items-center justify-center gap-1.5 border-b-2 border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                <span>Calls</span>
            </button>
        </div>

        <div id="chats-panel" class="flex-1 flex flex-col min-h-0">
        <!-- 24-Hour Stories Strip -->
        <div class="px-3 py-2.5 border-b border-slate-100 dark:border-slate-800 flex items-center gap-2.5 overflow-x-auto chat-scroll">
            <button type="button" onclick="openModal('story-create-modal')" class="flex flex-col items-center gap-1 shrink-0 group">
                <div class="w-11 h-11 rounded-full border-2 border-dashed border-emerald-500 flex items-center justify-center text-emerald-600 font-bold text-lg group-hover:bg-emerald-50 dark:group-hover:bg-emerald-950/30 transition">
                    +
                </div>
                <span class="text-[10px] text-slate-500 dark:text-slate-400">Your Story</span>
            </button>
            @foreach ($stories as $story)
                <button type="button"
                    onclick="openStoryViewer({{ $story->id }}, @js($story->user->name), @js($story->caption), @js($story->mediaUrl()), @js($story->media_mime), {{ $story->user_id === $authUser->id ? 'true' : 'false' }})"
                    class="flex flex-col items-center gap-1 shrink-0">
                    <div class="w-11 h-11 rounded-full p-0.5 bg-gradient-to-tr from-emerald-500 to-sky-500">
                        <div class="w-full h-full rounded-full bg-white dark:bg-slate-900 flex items-center justify-center text-xs font-bold text-slate-700 dark:text-slate-200 overflow-hidden">
                            @if ($story->user->avatarUrl())
                                <img src="{{ $story->user->avatarUrl() }}" class="w-full h-full object-cover">
                            @else
                                {{ $initials($story->user->name) }}
                            @endif
                        </div>
                    </div>
                    <span class="text-[10px] text-slate-600 dark:text-slate-300 truncate max-w-[52px]">{{ explode(' ', $story->user->name)[0] }}</span>
                </button>
            @endforeach
        </div>

        <!-- Sidebar Search -->
        <div class="px-3 py-2.5 border-b border-slate-100 dark:border-slate-800">
            <div class="relative">
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" id="chat-search" placeholder="Search chats or messages..."
                    class="w-full rounded-xl bg-slate-100 dark:bg-slate-800 pl-9 pr-3 py-2 text-xs text-slate-800 dark:text-slate-100 placeholder:text-slate-400 focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 border border-transparent focus:border-emerald-400 transition">
            </div>
            <div id="global-search-results" class="hidden mt-2 max-h-48 overflow-y-auto rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 divide-y divide-slate-200/70 dark:divide-slate-700"></div>
        </div>

        <!-- Conversations List -->
        <div id="conversation-list" class="flex-1 overflow-y-auto chat-scroll divide-y divide-slate-100 dark:divide-slate-800">
            @if ($archivedConversations->isNotEmpty())
                <details class="bg-slate-50/70 dark:bg-slate-800/40">
                    <summary class="px-4 py-2.5 text-xs font-semibold text-slate-600 dark:text-slate-300 cursor-pointer select-none flex items-center justify-between">
                        <span class="inline-flex items-center gap-2">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                            <span>Archived Chats</span>
                        </span>
                        <span class="px-1.5 py-0.5 rounded-full bg-slate-200 dark:bg-slate-700 text-[10px]">{{ $archivedConversations->count() }}</span>
                    </summary>
                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach ($archivedConversations as $conversation)
                            @php
                                $isActive = $activeConversation && $activeConversation->id === $conversation->id;
                                $title = $conversation->displayNameFor($authUser);
                            @endphp
                            <a href="{{ route('conversations.show', $conversation) }}"
                               class="flex items-center gap-3 px-4 py-2.5 hover:bg-slate-100 dark:hover:bg-slate-800 {{ $isActive ? 'bg-emerald-50 dark:bg-emerald-900/30' : '' }}">
                                <div class="w-9 h-9 rounded-full bg-slate-200 dark:bg-slate-700 flex items-center justify-center text-xs font-semibold">
                                    {{ $initials($title) }}
                                </div>
                                <p class="text-xs font-semibold text-slate-800 dark:text-slate-200 truncate">{{ $title }}</p>
                            </a>
                        @endforeach
                    </div>
                </details>
            @endif

            @forelse ($conversations as $conversation)
                @php
                    $isActive = $activeConversation && $activeConversation->id === $conversation->id;
                    $title = $conversation->displayNameFor($authUser);
                    $latest = $conversation->latestMessage;
                    $unreadCount = $isActive ? 0 : ($unreadCounts[$conversation->id] ?? 0);
                    $isPinnedChat = (bool) ($conversation->pivot->is_pinned ?? false);
                    $isMutedChat = (bool) ($conversation->pivot->is_muted ?? false);
                    $peer = ! $conversation->is_group ? $conversation->users->firstWhere('id', '!=', $authUser->id) : null;
                @endphp
                <a href="{{ route('conversations.show', $conversation) }}"
                   data-conv-id="{{ $conversation->id }}"
                   data-chat-title="{{ mb_strtolower($title) }}"
                   class="conversation-item relative flex items-center gap-3 px-4 py-3 hover:bg-slate-50 dark:hover:bg-slate-800/70 transition {{ $isActive ? 'bg-emerald-50/90 dark:bg-emerald-950/50 before:content-[\'\'] before:absolute before:left-0 before:top-2 before:bottom-2 before:w-1 before:rounded-r-full before:bg-emerald-500' : '' }}">
                    <div class="conv-avatar-wrap relative shrink-0">
                        @if ($peer && $peer->avatarUrl())
                            <img src="{{ $peer->avatarUrl() }}" alt="{{ $title }}" class="w-11 h-11 rounded-full object-cover shadow-2xs">
                        @else
                            <div class="w-11 h-11 rounded-full flex items-center justify-center font-semibold text-sm shadow-2xs {{ $conversation->is_group ? 'bg-sky-100 text-sky-700 dark:bg-sky-900/60 dark:text-sky-300' : 'bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200' }}">
                                @if ($conversation->is_group)
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                @else
                                    {{ $initials($title) }}
                                @endif
                            </div>
                        @endif
                        @if ($peer && $peer->isOnline())
                            <span class="absolute bottom-0 right-0 w-2.5 h-2.5 rounded-full bg-emerald-400 ring-2 ring-white dark:ring-slate-900"></span>
                        @endif
                    </div>

                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm font-semibold text-slate-900 dark:text-slate-100 truncate flex items-center gap-1.5">
                                @if ($conversation->is_broadcast)
                                    <svg class="w-3.5 h-3.5 text-amber-500 shrink-0" title="Broadcast Channel" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                                @endif
                                <span class="truncate">{{ $title }}</span>
                                @if ($isMutedChat)
                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" title="Muted" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z"/><path stroke-linecap="round" stroke-linejoin="round" d="M17 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2"/></svg>
                                @endif
                            </p>
                            @if ($latest)
                                <span class="text-[11px] {{ $unreadCount > 0 ? 'text-emerald-600 dark:text-emerald-400 font-semibold' : 'text-slate-400' }} shrink-0">
                                    {{ $latest->created_at->format('H:i') }}
                                </span>
                            @endif
                        </div>
                        <div class="flex items-center justify-between gap-2 mt-0.5">
                            <p class="text-xs text-slate-500 dark:text-slate-400 truncate">
                                @if ($latest)
                                    <span class="font-medium text-slate-600 dark:text-slate-300">{{ $latest->user_id === $authUser->id ? 'You' : $latest->user->name }}:</span>
                                    {{ $latest->body ?? ($latest->attachment_name ? 'Attachment: ' . $latest->attachment_name : '') }}
                                @else
                                    <span class="italic text-slate-400">Start the conversation</span>
                                @endif
                            </p>
                            <div class="flex items-center gap-1.5 shrink-0">
                                @if ($isPinnedChat)
                                    <svg class="w-3.5 h-3.5 text-slate-400 rotate-45" title="Pinned" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                @endif
                                @if ($unreadCount > 0)
                                    <span class="min-w-[20px] h-5 px-1.5 rounded-full bg-emerald-500 text-white text-[10px] font-bold flex items-center justify-center shadow-xs">
                                        {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                </a>
            @empty
                <div class="p-8 text-center">
                    <p class="text-sm font-medium text-slate-600 dark:text-slate-300">No conversations yet</p>
                    <p class="text-xs text-slate-400 mt-1">Click the new chat icon above to message someone.</p>
                </div>
            @endforelse
        </div>
        </div>

        <!-- Calls History & Quick Call Panel -->
        <div id="calls-panel" class="hidden flex-1 overflow-y-auto chat-scroll divide-y divide-slate-100 dark:divide-slate-800">
            <div class="px-4 py-2.5 bg-slate-50/70 dark:bg-slate-800/40 flex items-center justify-between">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Recent Calls</span>
                <button type="button" onclick="openModal('direct-chat-modal')" class="text-xs font-semibold text-emerald-600 hover:underline">+ New Call</button>
            </div>
            @forelse ($callLogs as $call)
                @php
                    $isOutgoing = $call->caller_id === $authUser->id;
                    $peerUser = $isOutgoing ? $call->callee : $call->caller;
                @endphp
                <div class="px-4 py-3 flex items-center justify-between gap-3 hover:bg-slate-50 dark:hover:bg-slate-800/60 transition">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-full bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300 font-semibold text-xs flex items-center justify-center shrink-0">
                            {{ $initials($peerUser?->name ?? 'User') }}
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-900 dark:text-slate-100 truncate">{{ $peerUser?->name ?? 'Unknown' }}</p>
                            <p class="text-[11px] {{ $call->status === 'missed' ? 'text-red-500' : 'text-slate-500 dark:text-slate-400' }}">
                                {{ $isOutgoing ? '↗ Outgoing' : '↙ Incoming' }}
                                &bull; {{ $call->is_video ? 'Video' : 'Voice' }}
                                &bull; {{ $call->created_at?->diffForHumans() }}
                            </p>
                        </div>
                    </div>
                    <a href="{{ route('conversations.show', $call->conversation_id) }}" title="Open chat to call"
                        class="p-2 rounded-xl text-emerald-600 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-slate-800 transition">
                        @if ($call->is_video)
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                        @else
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                        @endif
                    </a>
                </div>
            @empty
                <div class="p-8 text-center">
                    <p class="text-sm font-medium text-slate-600 dark:text-slate-300">No recent calls</p>
                    <p class="text-xs text-slate-400 mt-1">Open any direct chat and tap the voice or video call icon.</p>
                </div>
            @endforelse
        </div>

        <!-- WhatsApp-style Floating New Chat Button -->
        <button type="button" onclick="openModal('direct-chat-modal')" title="New Chat"
            class="absolute bottom-5 right-5 w-12 h-12 rounded-2xl bg-emerald-600 text-white shadow-lg shadow-emerald-600/30 hover:bg-emerald-700 active:scale-95 flex items-center justify-center transition z-20">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
            </svg>
        </button>
    </aside>

    <!-- Main Chat Pane -->
    <main class="{{ $activeConversation ? 'flex' : 'hidden md:flex' }} relative flex-1 flex-col min-w-0 chat-wallpaper">
        @if ($activeConversation)
            @php
                $activeTitle = $activeConversation->displayNameFor($authUser);
                $lastDateLabel = null;
                $isChatPinned = (bool) ($activeConversation->pivot->is_pinned ?? false);
                $isChatMuted = (bool) ($activeConversation->pivot->is_muted ?? false);
                $isChatArchived = (bool) ($activeConversation->pivot->is_archived ?? false);
            @endphp
            <!-- Chat Header -->
            <header class="bg-white/90 dark:bg-slate-900/90 backdrop-blur-md border-b border-slate-200/80 dark:border-slate-800 px-4 md:px-6 py-3 flex items-center justify-between shrink-0 shadow-2xs z-20">
                <div class="flex items-center gap-3 min-w-0">
                    <a href="{{ route('conversations.index') }}" class="md:hidden p-1.5 -ml-1 rounded-xl text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                        </svg>
                    </a>
                    <button type="button" id="chat-header-profile-btn"
                        @if ($directPeer)
                            data-name="{{ $directPeer->name }}"
                            data-email="{{ $directPeer->email }}"
                            data-avatar="{{ $directPeer->avatarUrl() ?? '' }}"
                            data-last-seen="{{ $directPeer->lastSeenLabel() }}"
                            data-status="{{ $directPeer->status_text ?? '' }}"
                            data-bio="{{ $directPeer->bio ?? '' }}"
                            onclick="openContactProfileFromBtn(this)"
                        @elseif ($activeConversation->is_group)
                            onclick="openModal('group-info-modal')"
                        @endif
                        class="flex items-center gap-3 min-w-0 text-left group">
                        <span id="chat-header-avatar-wrap" class="shrink-0">
                        @if ($directPeer && $directPeer->avatarUrl())
                            <img src="{{ $directPeer->avatarUrl() }}" alt="{{ $activeTitle }}" class="w-10 h-10 rounded-full object-cover shrink-0 ring-2 ring-transparent group-hover:ring-emerald-400 transition">
                        @else
                            <div class="w-10 h-10 rounded-full shrink-0 flex items-center justify-center font-semibold text-sm {{ $activeConversation->is_group ? 'bg-sky-100 text-sky-700 dark:bg-sky-900/50 dark:text-sky-300' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300' }}">
                                {{ $initials($activeTitle) }}
                            </div>
                        @endif
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-sm font-bold text-slate-900 dark:text-slate-100 truncate group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition">{{ $activeTitle }}</h2>
                            @php
                                $defaultSub = $activeConversation->is_group
                                    ? $activeConversation->users->count() . ' members • ' . $activeConversation->users->pluck('name')->join(', ')
                                    : ($directPeer ? $directPeer->lastSeenLabel() . ($directPeer->status_text ? ' • ' . $directPeer->status_text : '') : 'Private conversation');
                            @endphp
                            <p id="chat-subtitle" class="text-xs {{ (!$activeConversation->is_group && $directPeer?->isOnline()) ? 'text-emerald-600 dark:text-emerald-400 font-medium' : 'text-slate-500 dark:text-slate-400' }} truncate"
                               data-default-subtitle="{{ $defaultSub }}">
                                {{ $defaultSub }}
                            </p>
                        </div>
                    </button>
                </div>

                <div class="flex items-center gap-1 shrink-0 relative">
                    <button type="button" onclick="toggleMessageSearch()" title="Search in conversation"
                        class="p-2 rounded-xl text-slate-500 dark:text-slate-300 hover:text-emerald-600 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </button>

                    @if ($activeConversation->is_group)
                        <button type="button" onclick="openModal('group-info-modal')" title="Group Members"
                            class="p-2 rounded-xl text-slate-500 dark:text-slate-300 hover:text-emerald-600 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                            </svg>
                        </button>
                    @elseif ($directPeer)
                        <button type="button" onclick="startCall(false)" title="Voice Call"
                            class="p-2 rounded-xl text-slate-500 dark:text-slate-300 hover:bg-emerald-50 hover:text-emerald-600 dark:hover:bg-slate-800 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                            </svg>
                        </button>
                        <button type="button" onclick="startCall(true)" title="Video Call"
                            class="p-2 rounded-xl text-slate-500 dark:text-slate-300 hover:bg-emerald-50 hover:text-emerald-600 dark:hover:bg-slate-800 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                            </svg>
                        </button>
                    @endif

                    <!-- More Options Dropdown -->
                    <button type="button" data-popover-trigger="chat-more-menu" onclick="document.getElementById('chat-more-menu').classList.toggle('hidden')" title="More options"
                        class="p-2 rounded-xl text-slate-500 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v.01M12 12v.01M12 19v.01"/>
                        </svg>
                    </button>

                    <div id="chat-more-menu" class="hidden absolute right-0 top-12 w-60 bg-white/95 dark:bg-slate-900/95 backdrop-blur-xl rounded-2xl shadow-2xl border border-slate-200/80 dark:border-slate-700/80 py-1.5 z-30 text-xs font-medium text-slate-700 dark:text-slate-200">
                        <button type="button" onclick="document.getElementById('chat-more-menu').classList.add('hidden'); openModal('poll-modal')"
                            class="w-full text-left px-3.5 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/80 flex items-center gap-2.5 transition">
                            <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                            <span>Create Poll</span>
                        </button>

                        <a href="{{ route('conversations.export', $activeConversation) }}"
                            class="w-full text-left px-3.5 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/80 flex items-center gap-2.5 transition">
                            <svg class="w-4 h-4 text-sky-600 dark:text-sky-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            <span>Export Chat (.txt)</span>
                        </a>

                        <div class="px-3.5 py-2.5 border-y border-slate-100 dark:border-slate-800">
                            <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Disappearing Timer</label>
                            <form method="POST" action="{{ route('conversations.disappearing', $activeConversation) }}">
                                @csrf
                                <select name="disappearing_after_seconds" onchange="this.form.submit()"
                                    class="w-full rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs text-slate-700 dark:text-slate-200 px-2.5 py-1.5 focus:outline-none focus:border-emerald-500">
                                    <option value="0" {{ !$activeConversation->disappearing_after_seconds ? 'selected' : '' }}>Off</option>
                                    <option value="3600" {{ $activeConversation->disappearing_after_seconds === 3600 ? 'selected' : '' }}>1 hour</option>
                                    <option value="86400" {{ $activeConversation->disappearing_after_seconds === 86400 ? 'selected' : '' }}>24 hours</option>
                                    <option value="604800" {{ $activeConversation->disappearing_after_seconds === 604800 ? 'selected' : '' }}>7 days</option>
                                </select>
                            </form>
                        </div>

                        <form method="POST" action="{{ route('conversations.pin', $activeConversation) }}">
                            @csrf
                            <button type="submit" class="w-full text-left px-3.5 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/80 flex items-center gap-2.5 transition">
                                <svg class="w-4 h-4 text-amber-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"/></svg>
                                <span>{{ $isChatPinned ? 'Unpin chat' : 'Pin chat' }}</span>
                            </button>
                        </form>

                        <form method="POST" action="{{ route('conversations.mute', $activeConversation) }}">
                            @csrf
                            <button type="submit" class="w-full text-left px-3.5 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/80 flex items-center gap-2.5 transition">
                                <svg class="w-4 h-4 text-slate-500 dark:text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                                <span>{{ $isChatMuted ? 'Unmute notifications' : 'Mute notifications' }}</span>
                            </button>
                        </form>

                        <form method="POST" action="{{ route('conversations.archive', $activeConversation) }}">
                            @csrf
                            <button type="submit" class="w-full text-left px-3.5 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/80 flex items-center gap-2.5 transition">
                                <svg class="w-4 h-4 text-slate-500 dark:text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                                <span>{{ $isChatArchived ? 'Unarchive chat' : 'Archive chat' }}</span>
                            </button>
                        </form>

                        @if ($directPeer)
                            <div class="border-t border-slate-100 dark:border-slate-800 mt-1 pt-1">
                                @if ($isBlockedByMe)
                                    <form method="POST" action="{{ route('users.unblock', $directPeer) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="w-full text-left px-3.5 py-2 text-amber-600 hover:bg-amber-50 dark:hover:bg-slate-800 transition">
                                            Unblock {{ $directPeer->name }}
                                        </button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('users.block', $directPeer) }}">
                                        @csrf
                                        <button type="submit" class="w-full text-left px-3.5 py-2 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/40 transition">
                                            Block {{ $directPeer->name }}
                                        </button>
                                    </form>
                                @endif
                                <button type="button" onclick="document.getElementById('chat-more-menu').classList.add('hidden'); openReportModal({{ $directPeer->id }}, null)"
                                    class="w-full text-left px-3.5 py-2 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                                    Report user
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            </header>

            @if (session('status'))
                <div class="bg-emerald-50 dark:bg-emerald-950/60 border-b border-emerald-200 dark:border-emerald-800 px-6 py-2 text-xs text-emerald-800 dark:text-emerald-200">
                    {{ session('status') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="bg-red-50 dark:bg-red-950/60 border-b border-red-200 dark:border-red-800 px-6 py-2 text-xs text-red-700 dark:text-red-200">
                    {{ $errors->first() }}
                </div>
            @endif

            <!-- Pinned Message Banner -->
            @if ($pinnedMessages->isNotEmpty())
                @php $topPin = $pinnedMessages->first(); @endphp
                <div id="pinned-banner" class="bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border-b border-slate-200 dark:border-slate-800 px-4 md:px-6 py-2 flex items-center justify-between gap-3 text-xs">
                    <div class="flex items-center gap-2 min-w-0">
                        <svg class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"/></svg>
                        <span class="font-semibold text-slate-800 dark:text-slate-200 shrink-0">{{ $topPin->user->name }}:</span>
                        <span class="text-slate-600 dark:text-slate-400 truncate">{{ $topPin->body ?? ($topPin->attachment_name ?: 'Attachment') }}</span>
                    </div>
                    <button type="button" onclick="togglePinMessage({{ $topPin->id }})" class="text-[11px] font-medium text-slate-400 hover:text-emerald-600 shrink-0">Unpin</button>
                </div>
            @endif

            <!-- Collapsible In-Chat Message Search -->
            <div id="message-search-bar" class="hidden bg-white/95 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 px-4 md:px-6 py-2">
                <div class="flex items-center gap-2 max-w-3xl mx-auto">
                    <input type="text" id="message-search-input" placeholder="Filter messages in this chat..."
                        class="flex-1 rounded-lg bg-slate-100 dark:bg-slate-800 px-3 py-1.5 text-xs text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/20">
                    <button type="button" onclick="toggleMessageSearch()" class="text-xs text-slate-500 hover:text-slate-700 px-2">Close</button>
                </div>
            </div>

            <!-- Messages Feed -->
            <div id="messages-container" class="flex-1 overflow-y-auto chat-scroll px-4 md:px-8 py-6 space-y-3.5">
                @foreach ($polls as $poll)
                    @php
                        $totalVotes = $poll->options->sum(fn ($o) => $o->votes->count());
                        $myVote = $poll->options->flatMap->votes->firstWhere('user_id', $authUser->id);
                    @endphp
                    <div class="max-w-md mx-auto my-3 bg-white/95 dark:bg-slate-800/95 backdrop-blur-sm rounded-2xl border border-slate-200/80 dark:border-slate-700 p-4 shadow-sm">
                        <div class="flex items-center justify-between mb-1.5">
                            <p class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                                <span>Poll by {{ $poll->user->name }}</span>
                            </p>
                            <span class="text-[10px] text-slate-400">{{ $totalVotes }} {{ $totalVotes === 1 ? 'vote' : 'votes' }}</span>
                        </div>
                        <p class="text-sm font-bold text-slate-900 dark:text-slate-100 mb-3">{{ $poll->question }}</p>
                        <div class="space-y-2">
                            @foreach ($poll->options as $option)
                                @php
                                    $count = $option->votes->count();
                                    $pct = $totalVotes > 0 ? round(($count / $totalVotes) * 100) : 0;
                                    $isMyChoice = $myVote && $myVote->poll_option_id === $option->id;
                                @endphp
                                <form method="POST" action="{{ route('polls.vote', $poll) }}">
                                    @csrf
                                    <input type="hidden" name="poll_option_id" value="{{ $option->id }}">
                                    <button type="submit" class="w-full text-left relative overflow-hidden rounded-xl border px-3 py-2 text-xs transition {{ $isMyChoice ? 'border-emerald-500 bg-emerald-50/40 dark:bg-emerald-950/30 font-semibold text-emerald-950 dark:text-emerald-100' : 'border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700/50 text-slate-800 dark:text-slate-200' }}">
                                        <span class="pointer-events-none absolute inset-y-0 left-0 {{ $isMyChoice ? 'bg-emerald-500/20 dark:bg-emerald-500/25' : 'bg-slate-200/70 dark:bg-slate-700/60' }} transition-all duration-300" style="width: {{ $pct }}%"></span>
                                        <div class="flex justify-between relative z-10">
                                            <span>{{ $isMyChoice ? '✓ ' : '' }}{{ $option->label }}</span>
                                            <span class="text-slate-500 dark:text-slate-400 font-medium">{{ $pct }}% ({{ $count }})</span>
                                        </div>
                                    </button>
                                </form>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                @if ($hasOlderMessages)
                    <div id="load-older-wrap" class="flex justify-center mb-3">
                        <button type="button" onclick="loadOlderMessages()"
                            class="px-3.5 py-1.5 rounded-full bg-white dark:bg-slate-800 text-xs font-medium text-emerald-700 dark:text-emerald-400 border border-emerald-200 dark:border-slate-700 shadow-xs hover:bg-emerald-50 transition">
                            Load older messages
                        </button>
                    </div>
                @endif

                @foreach ($messages as $message)
                    @php
                        $isOwn = $message->user_id === $authUser->id;
                        $createdAt = $message->created_at;
                        $dateLabel = match (true) {
                            $createdAt?->isToday() => 'Today',
                            $createdAt?->isYesterday() => 'Yesterday',
                            default => $createdAt?->format('M j, Y') ?? '',
                        };
                        $isRead = $isOwn && $otherLastReadAt && $createdAt && \Illuminate\Support\Carbon::parse($otherLastReadAt)->greaterThanOrEqualTo($createdAt);
                        $groupedReactions = $message->reactions->groupBy('emoji');
                        $isStarred = $starredIds->contains($message->id);
                    @endphp

                    @if ($dateLabel !== $lastDateLabel)
                        @php $lastDateLabel = $dateLabel; @endphp
                        <div class="date-separator flex justify-center my-3" data-date-label="{{ $dateLabel }}">
                            <span class="px-3 py-1 rounded-full bg-white/90 dark:bg-slate-800 text-[11px] font-medium text-slate-500 dark:text-slate-400 shadow-xs border border-slate-200/70 dark:border-slate-700">
                                {{ $dateLabel }}
                            </span>
                        </div>
                    @endif

                    <div class="message-row msg-animate group flex flex-col {{ $isOwn ? 'items-end' : 'items-start' }}"
                         data-message-id="{{ $message->id }}"
                         data-created-at="{{ $createdAt?->toIso8601String() }}"
                         data-sender-name="{{ $message->user->name }}"
                         onclick="toggleBubbleActions(this, event)">
                        <div class="relative max-w-[82%] md:max-w-lg rounded-2xl px-3.5 py-2 shadow-sm {{ $isOwn ? 'bg-gradient-to-br from-emerald-600 to-teal-600 text-white rounded-tr-sm shadow-emerald-900/10' : 'bg-white dark:bg-slate-800/95 text-slate-800 dark:text-slate-100 border border-slate-200/80 dark:border-slate-700/80 rounded-tl-sm' }}">
                            @if ($message->forwarded_from_id)
                                <p class="text-[10px] italic opacity-75 mb-0.5">↪ Forwarded</p>
                            @endif

                            @if (!$isOwn && $activeConversation->is_group)
                                <p class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400 mb-0.5">{{ $message->user->name }}</p>
                            @endif

                            @if ($message->replyTo)
                                <div class="mb-1.5 rounded-lg px-2.5 py-1.5 text-xs border-l-2 {{ $isOwn ? 'bg-emerald-700/60 border-emerald-200 text-emerald-50' : 'bg-slate-100 dark:bg-slate-700 border-emerald-500 text-slate-600 dark:text-slate-300' }}">
                                    <p class="font-semibold text-[11px]">{{ $message->replyTo->user->name }}</p>
                                    <p class="truncate opacity-90">{{ $message->replyTo->body ?? ($message->replyTo->attachment_name ?: 'Attachment') }}</p>
                                </div>
                            @endif

                            @if ($message->attachment_path)
                                @if ($message->isImageAttachment())
                                    <button type="button" onclick="event.stopPropagation(); openDpLightbox(@js($message->attachmentUrl()))" class="block mb-1.5 text-left group/img">
                                        <img src="{{ $message->attachmentUrl() }}" alt="{{ $message->attachment_name }}"
                                            class="max-h-60 rounded-xl object-cover border border-black/10 group-hover/img:brightness-95 transition">
                                    </button>
                                @elseif ($message->isAudioAttachment())
                                    <audio controls class="mb-1.5 max-w-full h-9">
                                        <source src="{{ $message->attachmentUrl() }}" type="{{ $message->attachment_mime }}">
                                    </audio>
                                @elseif ($message->isVideoAttachment())
                                    <video controls class="mb-1.5 max-h-60 rounded-xl">
                                        <source src="{{ $message->attachmentUrl() }}" type="{{ $message->attachment_mime }}">
                                    </video>
                                @else
                                    <a href="{{ $message->attachmentUrl() }}" download="{{ $message->attachment_name }}"
                                       class="mb-1.5 flex items-center gap-2 rounded-xl px-3 py-2 text-xs font-medium {{ $isOwn ? 'bg-emerald-700/70 text-white hover:bg-emerald-700' : 'bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-200' }} transition">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                                        <span class="truncate max-w-[200px]">{{ $message->attachment_name }}</span>
                                    </a>
                                @endif
                            @endif

                            @if ($message->body)
                                <p class="text-[13.5px] leading-relaxed whitespace-pre-wrap break-words message-body">{{ $message->body }}</p>
                            @else
                                <p class="message-body hidden"></p>
                            @endif

                            <!-- Floating Action Pill -->
                            <div class="bubble-actions hidden group-hover:flex items-center gap-1 absolute -top-4 {{ $isOwn ? 'right-2' : 'left-2' }} bg-white/95 dark:bg-slate-800/95 backdrop-blur-md border border-slate-200 dark:border-slate-700 rounded-full px-2.5 py-0.5 shadow-lg text-[11px] text-slate-600 dark:text-slate-300 z-10">
                                @foreach (['👍','❤️','😂'] as $quickEmoji)
                                    <button type="button" onclick="toggleReaction({{ $message->id }}, '{{ $quickEmoji }}')" class="hover:scale-125 transition px-0.5">{{ $quickEmoji }}</button>
                                @endforeach
                                <span class="w-px h-3 bg-slate-200 dark:bg-slate-700 mx-0.5"></span>
                                <button type="button" onclick="startReply({{ $message->id }})" class="hover:text-emerald-600 px-1 font-medium">Reply</button>
                                <button type="button" onclick="openForwardModal({{ $message->id }})" class="hover:text-emerald-600 px-1 font-medium">Forward</button>
                                <button type="button" onclick="togglePinMessage({{ $message->id }})" class="hover:text-emerald-600 px-1">{{ $message->is_pinned ? 'Unpin' : 'Pin' }}</button>
                                <button type="button" onclick="toggleStarMessage({{ $message->id }}, this)" class="hover:text-amber-500 px-1">{{ $isStarred ? '★' : '☆' }}</button>
                                @if (!$isOwn)
                                    <button type="button" onclick="openReportModal({{ $message->user_id }}, {{ $message->id }})" class="hover:text-amber-600 px-1">Report</button>
                                @endif
                                @can('update', $message)
                                    <button type="button" onclick="openEditModal({{ $message->id }})" class="hover:text-emerald-600 px-1">Edit</button>
                                @endcan
                                @can('delete', $message)
                                    <button type="button" onclick="openDeleteModal({{ $message->id }})" class="hover:text-red-600 px-1">Delete</button>
                                @endcan
                            </div>

                            <div class="mt-1 flex items-center justify-end gap-1.5 text-[10px] {{ $isOwn ? 'text-emerald-100/90' : 'text-slate-400' }}">
                                @if ($message->is_pinned)
                                    <span title="Pinned">📌</span>
                                @endif
                                @if ($isStarred)
                                    <span class="star-badge text-amber-300" title="Starred">★</span>
                                @endif
                                @if ($message->edited_at)
                                    <span class="edited-label italic">edited</span>
                                @endif
                                <span>{{ $createdAt?->format('H:i') }}</span>

                                @if ($isOwn)
                                    @php
                                        $isDelivered = $message->delivered_at !== null;
                                    @endphp
                                    <span class="read-receipt font-bold {{ $isRead ? 'text-sky-200' : 'text-emerald-200/80' }}"
                                          title="{{ $isRead ? 'Read' : ($isDelivered ? 'Delivered' : 'Sent') }}">
                                        {{ ($isRead || $isDelivered) ? '✓✓' : '✓' }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="reactions-bar flex flex-wrap gap-1 mt-1 {{ $groupedReactions->isEmpty() ? 'hidden' : '' }}">
                            @foreach ($groupedReactions as $emoji => $items)
                                @php $reactedByMe = $items->contains('user_id', $authUser->id); @endphp
                                <button type="button" onclick="toggleReaction({{ $message->id }}, '{{ $emoji }}')"
                                    class="px-2 py-0.5 rounded-full text-[11px] border shadow-2xs transition {{ $reactedByMe ? 'bg-emerald-100 border-emerald-400 text-emerald-800 font-semibold' : 'bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200' }}">
                                    {{ $emoji }} {{ $items->count() }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Scroll to Bottom Button -->
            <button type="button" id="scroll-bottom-btn" onclick="scrollToBottom(true)"
                class="hidden absolute bottom-20 right-6 w-9 h-9 rounded-full bg-white dark:bg-slate-800 shadow-md border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:text-emerald-600 items-center justify-center transition z-10">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>

            <!-- Message Composer Area -->
            <footer class="bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border-t border-slate-200/80 dark:border-slate-800 px-4 py-2.5 shrink-0 relative">
                @if ($activeConversation->is_broadcast && $activeConversation->created_by !== $authUser->id)
                    <div class="text-center py-2 text-xs text-slate-500 dark:text-slate-400">
                        Broadcast channel — only channel admins can send messages.
                    </div>
                @elseif ($isBlockedWithPeer)
                    <div class="text-center py-2 text-xs text-slate-500">
                        Messaging is disabled because one of you has blocked the other.
                    </div>
                @else
                    <!-- Reply Preview Banner -->
                    <div id="reply-banner" class="hidden max-w-5xl mx-auto mb-2 rounded-xl bg-slate-100 dark:bg-slate-800 border-l-4 border-emerald-500 px-3 py-2 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400" id="reply-banner-user"></p>
                            <p class="text-xs text-slate-600 dark:text-slate-300 truncate" id="reply-banner-body"></p>
                        </div>
                        <button type="button" onclick="cancelReply()" class="text-slate-400 hover:text-slate-600 text-base px-1">&times;</button>
                    </div>

                    <!-- Attachment Preview Chip -->
                    <div id="attachment-banner" class="hidden max-w-5xl mx-auto mb-2 rounded-xl bg-sky-50 dark:bg-sky-950/50 border border-sky-200 dark:border-sky-800 px-3 py-2 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <img id="attachment-banner-thumb" src="" alt="" class="hidden w-10 h-10 rounded-lg object-cover border border-sky-200 shrink-0">
                            <div class="min-w-0">
                                <p class="text-xs font-medium text-sky-900 dark:text-sky-200 truncate" id="attachment-banner-name"></p>
                                <p class="text-[11px] text-sky-600 dark:text-sky-400" id="attachment-banner-size"></p>
                            </div>
                        </div>
                        <button type="button" onclick="clearAttachment()" class="text-sky-500 hover:text-sky-700 text-base px-1">&times;</button>
                    </div>

                    <!-- Voice Recording Bar -->
                    <div id="voice-recording-bar" class="hidden max-w-5xl mx-auto mb-2 rounded-xl bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800 px-4 py-2 flex items-center justify-between">
                        <div class="flex items-center gap-2 text-xs font-semibold text-red-600">
                            <span class="w-2.5 h-2.5 rounded-full bg-red-500 animate-pulse"></span>
                            <span>Recording voice note: <span id="voice-timer">00:00</span></span>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="cancelVoiceRecording()" class="text-xs text-slate-500 hover:text-slate-700">Cancel</button>
                            <button type="button" onclick="stopAndSendVoice()" class="px-3 py-1 rounded-lg bg-red-600 text-white text-xs font-semibold hover:bg-red-700">Send Voice</button>
                        </div>
                    </div>

                    <!-- Emoji Picker Popover -->
                    <div id="emoji-picker" class="hidden absolute bottom-16 left-4 bg-white dark:bg-slate-800 rounded-2xl shadow-xl border border-slate-200 dark:border-slate-700 p-3 w-64 max-w-[calc(100vw-2rem)] z-20">
                        <div class="grid grid-cols-6 gap-1.5 text-lg">
                            @foreach (['😀','😂','😍','🥰','😎','🤔','😭','🙏','👍','👏','🔥','❤️','🎉','✨','💯','🚀','👀','🙌'] as $emoji)
                                <button type="button" onclick="insertEmoji('{{ $emoji }}')"
                                    class="p-1.5 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-700 transition text-center">{{ $emoji }}</button>
                            @endforeach
                        </div>
                    </div>

                    <!-- Schedule Popover -->
                    <div id="schedule-picker" class="hidden max-w-5xl mx-auto mb-2 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 px-3 py-2 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2 text-xs text-amber-800 dark:text-amber-200">
                            <svg class="w-4 h-4 text-amber-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Schedule send:</span>
                            <input type="datetime-local" id="scheduled-at-input" class="rounded-lg border border-amber-300 dark:border-amber-700 dark:bg-slate-800 px-2 py-1 text-xs">
                        </div>
                        <button type="button" onclick="clearSchedule()" class="text-xs font-medium text-amber-600 hover:underline">Clear</button>
                    </div>

                    <form id="message-form" class="flex items-end gap-1.5 max-w-5xl mx-auto">
                        <input type="hidden" id="reply-to-id" value="">
                        <input type="file" id="attachment-input" class="hidden" accept="image/*,video/*,audio/*,.pdf,.txt,.csv,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.rar">

                        <button type="button" data-popover-trigger="emoji-picker" onclick="toggleEmojiPicker()" title="Emoji"
                            class="w-10 h-10 rounded-xl text-slate-500 dark:text-slate-400 hover:text-emerald-600 hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center transition shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </button>

                        <button type="button" onclick="document.getElementById('attachment-input').click()" title="Attach file or image"
                            class="w-10 h-10 rounded-xl text-slate-500 dark:text-slate-400 hover:text-emerald-600 hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center transition shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                            </svg>
                        </button>

                        <button type="button" onclick="startVoiceRecording()" title="Record voice message"
                            class="w-10 h-10 rounded-xl text-slate-500 dark:text-slate-400 hover:text-emerald-600 hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center transition shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z"/>
                            </svg>
                        </button>

                        <textarea id="message-input" name="body" rows="1" placeholder="Write a message... (use @name to mention)"
                            maxlength="2000"
                            class="flex-1 resize-none max-h-32 rounded-2xl bg-slate-100 dark:bg-slate-800 border border-slate-200/70 dark:border-slate-700/70 px-4 py-2.5 text-sm text-slate-900 dark:text-slate-100 placeholder:text-slate-400 focus:bg-white dark:focus:bg-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15 transition"></textarea>

                        <button type="button" onclick="toggleSchedulePicker()" title="Schedule message"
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
                    <p id="form-error" class="text-xs text-red-600 mt-1.5 text-center hidden"></p>
                @endif
            </footer>
        @else
            @if (session('status'))
                <div class="bg-emerald-50 dark:bg-emerald-950/60 border-b border-emerald-200 dark:border-emerald-800 px-6 py-2 text-xs text-emerald-800 dark:text-emerald-200">
                    {{ session('status') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="bg-red-50 dark:bg-red-950/60 border-b border-red-200 dark:border-red-800 px-6 py-2 text-xs text-red-700 dark:text-red-200">
                    {{ $errors->first() }}
                </div>
            @endif
            <!-- Empty Welcome State -->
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
                    <button type="button" onclick="openModal('direct-chat-modal')"
                        class="rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 px-5 py-2.5 text-xs font-semibold text-white shadow-md shadow-emerald-600/20 transition">
                        New Chat
                    </button>
                    <button type="button" onclick="openModal('group-chat-modal')"
                        class="rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-5 py-2.5 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                        New Group
                    </button>
                </div>
            </div>
        @endif
    </main>
</div>

<!-- Profile Settings Modal -->
<div id="profile-modal" onclick="if(event.target === this) closeModal('profile-modal')" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-xs px-4 py-6 overflow-y-auto">
    <div class="modal-card w-full max-w-md bg-white dark:bg-slate-900 rounded-3xl shadow-2xl border border-slate-200/80 dark:border-slate-800 p-6 max-h-[90dvh] overflow-y-auto chat-scroll">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Settings & Profile</h3>
            <button type="button" onclick="closeModal('profile-modal')" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
        </div>
        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-4" onsubmit="const b=this.querySelector('button[type=submit]'); b.disabled=true; b.textContent='Saving...';">
            @csrf
            @method('PATCH')
            <div>
                <label class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">Profile Picture</label>
                <div class="flex items-center gap-3">
                    <img id="profile-avatar-preview" src="{{ $authUser->avatarUrl() ?: '' }}" alt=""
                        class="{{ $authUser->avatarUrl() ? '' : 'hidden' }} w-12 h-12 rounded-full object-cover border border-slate-200 dark:border-slate-700 shrink-0">
                    <input type="file" name="avatar" accept="image/jpeg,image/png,image/gif,image/webp"
                        onchange="if(this.files[0]){ const p=document.getElementById('profile-avatar-preview'); p.src=URL.createObjectURL(this.files[0]); p.classList.remove('hidden'); }"
                        class="w-full text-xs text-slate-600 dark:text-slate-300">
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1">Display Name</label>
                <input type="text" name="name" value="{{ $authUser->name }}" required maxlength="100"
                    class="w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1">Status</label>
                <input type="text" name="status_text" value="{{ $authUser->status_text }}" placeholder="e.g. Available, At work..." maxlength="120"
                    class="w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1">Bio</label>
                <textarea name="bio" rows="2" maxlength="255" placeholder="A short bio..."
                    class="w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 px-3 py-2 text-sm">{{ $authUser->bio }}</textarea>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeModal('profile-modal')" class="rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800">Cancel</button>
                <button type="submit" class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700">Save Profile</button>
            </div>
        </form>

        <div class="mt-4 pt-4 border-t border-slate-200 dark:border-slate-700 flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-800 dark:text-slate-200">Browser Push Alerts</p>
                <p class="text-[11px] text-slate-500">Desktop notifications for new messages</p>
            </div>
            <button type="button" onclick="requestPushPermission()" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-sky-50 text-sky-700 hover:bg-sky-100">
                Enable Alerts
            </button>
        </div>

        <div class="mt-4 pt-4 border-t border-slate-200 dark:border-slate-700 flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-800 dark:text-slate-200">Two-Factor Authentication</p>
                <p class="text-[11px] text-slate-500">{{ $authUser->two_factor_enabled ? 'Enabled on sign-in' : 'Disabled' }}</p>
            </div>
            <form method="POST" action="{{ route('profile.two-factor') }}">
                @csrf
                <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ $authUser->two_factor_enabled ? 'bg-red-50 text-red-600 hover:bg-red-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                    {{ $authUser->two_factor_enabled ? 'Disable 2FA' : 'Enable 2FA' }}
                </button>
            </form>
        </div>

        <!-- Change Password -->
        <div class="mt-4 pt-4 border-t border-slate-200 dark:border-slate-700">
            <p class="text-xs font-semibold text-slate-800 dark:text-slate-200 mb-2">Change Password</p>
            <form method="POST" action="{{ route('profile.password') }}" class="space-y-2.5">
                @csrf
                @method('PUT')
                <input type="password" name="current_password" placeholder="Current password" required
                    class="w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 px-3 py-2 text-xs">
                <input type="password" name="password" placeholder="New password (8+ chars, letters & numbers)" required
                    class="w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 px-3 py-2 text-xs">
                <input type="password" name="password_confirmation" placeholder="Confirm new password" required
                    class="w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 px-3 py-2 text-xs">
                <button type="submit" class="w-full rounded-xl bg-slate-800 dark:bg-slate-700 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-900 transition">
                    Update Password
                </button>
            </form>
        </div>

        <!-- Multi-Account Switcher (Same Chrome) -->
        <div class="mt-4 pt-4 border-t border-slate-200 dark:border-slate-700">
            <div class="flex items-center justify-between mb-2">
                <p class="text-xs font-semibold text-slate-800 dark:text-slate-200">Signed-in Accounts</p>
                <a href="{{ route('accounts.add') }}" class="text-xs font-semibold text-emerald-600 hover:underline">+ Add Account</a>
            </div>
            <div class="space-y-1.5">
                @foreach ($loggedAccounts as $acc)
                    <div class="flex items-center justify-between rounded-xl px-3 py-2 bg-slate-50 dark:bg-slate-800 text-xs">
                        <div class="min-w-0">
                            <p class="font-semibold text-slate-800 dark:text-slate-200 truncate">{{ $acc->name }}</p>
                            <p class="text-[11px] text-slate-500 truncate">{{ $acc->email }}</p>
                        </div>
                        @if ($acc->id === $authUser->id)
                            <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-semibold">Active</span>
                        @else
                            <div class="flex items-center gap-1.5">
                                <a href="{{ route('conversations.index', ['as' => $acc->id]) }}" target="_blank" data-no-tab-as
                                   class="px-2 py-1 rounded-lg bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200 text-[11px] font-semibold hover:bg-slate-300">
                                    New Tab
                                </a>
                                <form method="POST" action="{{ route('accounts.switch', $acc) }}">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-[11px] font-semibold hover:bg-emerald-700">Switch</button>
                                </form>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

@if ($activeConversation)
<!-- Create Poll Modal -->
<div id="poll-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs px-4">
    <div class="w-full max-w-md bg-white dark:bg-slate-900 rounded-2xl shadow-xl border border-slate-200 dark:border-slate-700 p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Create Poll</h3>
            <button type="button" onclick="closeModal('poll-modal')" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
        </div>
        <form method="POST" action="{{ route('polls.store', $activeConversation) }}" class="space-y-3">
            @csrf
            <input type="text" name="question" placeholder="Ask a question..." required maxlength="255"
                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 px-3 py-2 text-sm">
            <div class="space-y-2">
                <input type="text" name="options[]" placeholder="Option 1" required maxlength="120" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 px-3 py-2 text-xs">
                <input type="text" name="options[]" placeholder="Option 2" required maxlength="120" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 px-3 py-2 text-xs">
                <input type="text" name="options[]" placeholder="Option 3 (optional)" maxlength="120" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 px-3 py-2 text-xs">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('poll-modal')" class="rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300">Cancel</button>
                <button type="submit" class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700">Create Poll</button>
            </div>
        </form>
    </div>
</div>
@endif

<!-- Forward Message Modal -->
<div id="forward-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs px-4">
    <div class="w-full max-w-sm bg-white dark:bg-slate-900 rounded-2xl shadow-xl border border-slate-200 dark:border-slate-700 p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Forward Message</h3>
            <button type="button" onclick="closeModal('forward-modal')" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
        </div>
        <input type="hidden" id="forward-message-id">
        <select id="forward-target-id" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 px-3 py-2.5 text-sm mb-4">
            @foreach ($allUserConversations as $conv)
                <option value="{{ $conv->id }}">{{ $conv->displayNameFor($authUser) }}</option>
            @endforeach
        </select>
        <div class="flex justify-end gap-2">
            <button type="button" onclick="closeModal('forward-modal')" class="rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100">Cancel</button>
            <button type="button" onclick="submitForwardMessage()" class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700">Forward</button>
        </div>
    </div>
</div>

<!-- WhatsApp-Style New Chat Modal -->
<div id="direct-chat-modal" onclick="if(event.target === this) closeModal('direct-chat-modal')" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-xs px-4">
    <div class="modal-card w-full max-w-md bg-white dark:bg-slate-900 rounded-3xl shadow-2xl border border-slate-200/80 dark:border-slate-800 overflow-hidden flex flex-col max-h-[85dvh]">
        <div class="px-5 py-4 bg-gradient-to-r from-emerald-600 to-teal-600 text-white flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold">New Chat</h3>
                <p class="text-[11px] text-emerald-100">{{ $directContacts->count() }} contacts available</p>
            </div>
            <button type="button" onclick="closeModal('direct-chat-modal')" class="w-8 h-8 rounded-full hover:bg-white/15 text-white/90 hover:text-white text-xl flex items-center justify-center transition">&times;</button>
        </div>

        <div class="p-3 border-b border-slate-100 dark:border-slate-800">
            <input type="text" id="new-chat-search" placeholder="Search name or email..."
                class="w-full rounded-xl bg-slate-100 dark:bg-slate-800 px-3.5 py-2 text-xs text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30">
        </div>

        <div class="flex-1 overflow-y-auto chat-scroll divide-y divide-slate-100 dark:divide-slate-800">
            <button type="button" onclick="closeModal('direct-chat-modal'); openModal('group-chat-modal')"
                class="w-full px-4 py-3 flex items-center gap-3 hover:bg-slate-50 dark:hover:bg-slate-800/60 transition text-left">
                <div class="w-10 h-10 rounded-full bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </div>
                <div>
                    <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">New Group or Channel</p>
                    <p class="text-[11px] text-slate-500">Create a group chat or broadcast channel</p>
                </div>
            </button>

            <button type="button" onclick="closeModal('direct-chat-modal'); openModal('contacts-modal')"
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

            @forelse ($directContacts as $contact)
                <form method="POST" action="{{ route('conversations.direct') }}" class="new-chat-contact-row" data-search="{{ mb_strtolower($contact->name . ' ' . $contact->email) }}">
                    @csrf
                    <input type="hidden" name="user_id" value="{{ $contact->id }}">
                    <button type="submit" class="w-full px-4 py-3 flex items-center justify-between gap-3 hover:bg-slate-50 dark:hover:bg-slate-800/60 transition text-left">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="relative shrink-0">
                                @if ($contact->avatarUrl())
                                    <img src="{{ $contact->avatarUrl() }}" class="w-10 h-10 rounded-full object-cover">
                                @else
                                    <div class="w-10 h-10 rounded-full bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200 font-semibold text-xs flex items-center justify-center">
                                        {{ $initials($contact->name) }}
                                    </div>
                                @endif
                                @if ($contact->isOnline())
                                    <span class="absolute bottom-0 right-0 w-2.5 h-2.5 rounded-full bg-emerald-400 ring-2 ring-white dark:ring-slate-900"></span>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-slate-900 dark:text-slate-100 truncate">{{ $contact->name }}</p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ $contact->status_text ?: $contact->email }}</p>
                            </div>
                        </div>
                        <span class="text-xs font-semibold text-emerald-600 shrink-0">Chat</span>
                    </button>
                </form>
            @empty
                <div class="p-6 text-center">
                    <p class="text-xs text-slate-500">No recent chats or saved contacts yet. Tap <strong>New Contact</strong> above to add someone.</p>
                </div>
            @endforelse
        </div>
    </div>
</div>

<!-- New Group Chat Modal -->
<div id="group-chat-modal" onclick="if(event.target === this) closeModal('group-chat-modal')" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-xs px-4">
    <div class="modal-card w-full max-w-sm bg-white dark:bg-slate-900 rounded-3xl shadow-2xl border border-slate-200/80 dark:border-slate-800 p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Create Group Chat</h3>
            <button type="button" onclick="closeModal('group-chat-modal')" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
        </div>
        <form method="POST" action="{{ route('conversations.group') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">Group name</label>
                <input type="text" name="name" placeholder="e.g. Project Team" required maxlength="100"
                    class="w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">Add members</label>
                <div class="max-h-40 overflow-y-auto space-y-1.5 rounded-xl border border-slate-200 dark:border-slate-700 p-2.5 bg-slate-50 dark:bg-slate-800">
                    @forelse ($directContacts as $other)
                        <label class="flex items-center gap-2.5 text-sm text-slate-700 dark:text-slate-200 cursor-pointer">
                            <input type="checkbox" name="user_ids[]" value="{{ $other->id }}" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span>{{ $other->name }}</span>
                        </label>
                    @empty
                        <p class="text-xs text-slate-400">No saved contacts yet. Add contacts first.</p>
                    @endforelse
                </div>
            </div>
            <div class="flex items-center justify-between pt-1">
                <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 dark:text-slate-300 cursor-pointer">
                    <input type="checkbox" name="is_broadcast" value="1" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    <span>Broadcast Channel (only you can post)</span>
                </label>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeModal('group-chat-modal')" class="rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100">Cancel</button>
                <button type="submit" class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700">Create Group</button>
            </div>
        </form>
    </div>
</div>

@if ($activeConversation && $activeConversation->is_group)
<!-- Group Members Management Modal -->
<div id="group-info-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs px-4">
    <div class="w-full max-w-md bg-white dark:bg-slate-900 rounded-2xl shadow-xl border border-slate-200 dark:border-slate-700 p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">{{ $activeConversation->name }} — Members</h3>
            <button type="button" onclick="closeModal('group-info-modal')" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
        </div>

        <div class="max-h-48 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800 mb-4">
            @foreach ($activeConversation->users as $member)
                <div class="py-2 flex items-center justify-between text-sm">
                    <span class="font-medium text-slate-800 dark:text-slate-200">{{ $member->name }} {{ $member->id === $authUser->id ? '(You)' : '' }}</span>
                    @if ($activeConversation->users->count() > 2)
                        <form method="POST" action="{{ route('conversations.members.remove', [$activeConversation, $member]) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs text-red-600 hover:underline">
                                {{ $member->id === $authUser->id ? 'Leave' : 'Remove' }}
                            </button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>

        @php
            $nonMembers = $directContacts->whereNotIn('id', $activeConversation->users->pluck('id'));
        @endphp
        @if ($nonMembers->isNotEmpty())
            <form method="POST" action="{{ route('conversations.members.add', $activeConversation) }}" class="flex gap-2 pt-3 border-t border-slate-200 dark:border-slate-700">
                @csrf
                <select name="user_id" required class="flex-1 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 px-3 py-2 text-xs">
                    <option value="">Add member...</option>
                    @foreach ($nonMembers as $candidate)
                        <option value="{{ $candidate->id }}">{{ $candidate->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700">Add</button>
            </form>
        @endif

        <div class="mt-4 pt-3 border-t border-slate-200 dark:border-slate-700">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">Group Invite Link</span>
                <form method="POST" action="{{ route('conversations.invite', $activeConversation) }}">
                    @csrf
                    <button type="submit" class="text-xs font-medium text-emerald-600 hover:underline">
                        {{ $activeConversation->invite_token ? 'Regenerate' : 'Generate Link' }}
                    </button>
                </form>
            </div>
            @if ($activeConversation->invite_token)
                <input type="text" readonly value="{{ route('conversations.join', $activeConversation->invite_token) }}" onclick="this.select()"
                    class="w-full rounded-lg bg-slate-100 dark:bg-slate-800 px-2.5 py-1.5 text-[11px] text-slate-600 dark:text-slate-300">
            @endif
        </div>
    </div>
</div>
@endif

<!-- Edit Message Modal -->
<div id="edit-message-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs px-4">
    <div class="w-full max-w-md bg-white dark:bg-slate-900 rounded-2xl shadow-xl border border-slate-200 dark:border-slate-700 p-6">
        <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 mb-3">Edit Message</h3>
        <input type="hidden" id="edit-message-id">
        <textarea id="edit-message-body" rows="3" maxlength="2000"
            class="w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none"></textarea>
        <div class="mt-4 flex justify-end gap-2">
            <button type="button" onclick="closeModal('edit-message-modal')" class="rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100">Cancel</button>
            <button type="button" onclick="submitEditMessage()" class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700">Save Changes</button>
        </div>
    </div>
</div>

<!-- Delete Message Modal -->
<div id="delete-message-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs px-4">
    <div class="w-full max-w-sm bg-white dark:bg-slate-900 rounded-2xl shadow-xl border border-slate-200 dark:border-slate-700 p-6">
        <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Delete Message?</h3>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">This message will be permanently removed for everyone in this chat.</p>
        <input type="hidden" id="delete-message-id">
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" onclick="closeModal('delete-message-modal')" class="rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100">Cancel</button>
            <button type="button" onclick="submitDeleteMessage()" class="rounded-xl bg-red-600 px-4 py-2 text-xs font-semibold text-white hover:bg-red-700">Delete</button>
        </div>
    </div>
</div>

<!-- Contacts Modal -->
<div id="contacts-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs px-4">
    <div class="w-full max-w-md bg-white dark:bg-slate-900 rounded-2xl shadow-xl border border-slate-200 dark:border-slate-700 p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Contacts</h3>
            <button type="button" onclick="closeModal('contacts-modal')" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
        </div>
        <form method="POST" action="{{ route('contacts.store') }}" class="flex gap-2 mb-4">
            @csrf
            <input type="email" name="email" placeholder="Add contact by email..." required
                class="flex-1 rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 px-3 py-2 text-xs">
            <button type="submit" class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700">Add</button>
        </form>
        <div class="max-h-56 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800">
            @forelse ($contacts as $contact)
                <div class="py-2.5 flex items-center justify-between text-sm">
                    <div class="min-w-0">
                        <p class="font-medium text-slate-800 dark:text-slate-200 truncate">{{ $contact->name }}</p>
                        <p class="text-[11px] text-slate-500 truncate">{{ $contact->email }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <form method="POST" action="{{ route('conversations.direct') }}">
                            @csrf
                            <input type="hidden" name="user_id" value="{{ $contact->id }}">
                            <button type="submit" class="text-xs font-semibold text-emerald-600 hover:underline">Chat</button>
                        </form>
                        <form method="POST" action="{{ route('contacts.destroy', $contact) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs text-red-500 hover:underline">Remove</button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="py-4 text-xs text-slate-400 text-center">No saved contacts yet.</p>
            @endforelse
        </div>
    </div>
</div>

<!-- Create Story Modal -->
<div id="story-create-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs px-4">
    <div class="w-full max-w-sm bg-white dark:bg-slate-900 rounded-2xl shadow-xl border border-slate-200 dark:border-slate-700 p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">Post 24h Story</h3>
            <button type="button" onclick="closeModal('story-create-modal')" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
        </div>
        <form method="POST" action="{{ route('stories.store') }}" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <input type="file" name="media" accept="image/*,video/mp4,video/webm" class="w-full text-xs text-slate-600 dark:text-slate-300">
            <input type="text" name="caption" placeholder="Add a caption..." maxlength="255"
                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 px-3 py-2 text-sm">
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeModal('story-create-modal')" class="rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300">Cancel</button>
                <button type="submit" class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700">Post Story</button>
            </div>
        </form>
    </div>
</div>

<!-- Story Viewer Modal -->
<div id="story-viewer-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/90 px-4">
    <div class="w-full max-w-md bg-slate-900 rounded-2xl border border-slate-800 overflow-hidden text-white">
        <div class="px-4 py-3 flex items-center justify-between border-b border-slate-800">
            <span id="story-viewer-user" class="text-sm font-bold"></span>
            <div class="flex items-center gap-3">
                <form id="story-delete-form" method="POST" class="hidden">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-xs text-red-400 hover:underline">Delete</button>
                </form>
                <button type="button" onclick="closeModal('story-viewer-modal')" class="text-slate-400 hover:text-white text-lg">&times;</button>
            </div>
        </div>
        <div id="story-viewer-media" class="bg-black flex items-center justify-center max-h-[65vh]"></div>
        <p id="story-viewer-caption" class="p-4 text-sm text-slate-200 text-center"></p>
    </div>
</div>

<!-- WebRTC Call Modal -->
<div id="call-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/90 px-4">
    <div class="w-full max-w-lg bg-slate-900 rounded-2xl border border-slate-800 p-5 text-white text-center space-y-4">
        <p id="call-status" class="text-sm font-semibold text-emerald-400">Connecting...</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <video id="local-video" autoplay muted playsinline class="w-full h-40 sm:h-44 bg-black rounded-xl object-cover"></video>
            <video id="remote-video" autoplay playsinline class="w-full h-40 sm:h-44 bg-black rounded-xl object-cover"></video>
        </div>
        <div id="incoming-call-actions" class="hidden flex justify-center gap-3">
            <button type="button" onclick="acceptIncomingCall()" class="px-5 py-2 rounded-full bg-emerald-600 text-xs font-semibold hover:bg-emerald-700">Accept</button>
            <button type="button" onclick="rejectIncomingCall()" class="px-5 py-2 rounded-full bg-red-600 text-xs font-semibold hover:bg-red-700">Decline</button>
        </div>
        <div id="active-call-actions" class="flex justify-center gap-3">
            <button type="button" onclick="endCall()" class="px-5 py-2 rounded-full bg-red-600 text-xs font-semibold hover:bg-red-700">End Call</button>
        </div>
    </div>
</div>

<!-- WhatsApp-Style Contact DP & Info Modal -->
<div id="contact-profile-modal" onclick="if(event.target === this) closeModal('contact-profile-modal')" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/65 backdrop-blur-xs px-4">
    <div class="modal-card w-full max-w-sm bg-white dark:bg-slate-900 rounded-3xl shadow-2xl border border-slate-200/80 dark:border-slate-800 overflow-hidden">
        <div class="relative bg-gradient-to-br from-emerald-600 to-slate-800 px-6 pt-8 pb-6 text-center text-white">
            <button type="button" onclick="closeModal('contact-profile-modal')" class="absolute top-3 right-4 text-white/80 hover:text-white text-xl">&times;</button>
            <img id="cp-avatar-img" src="" alt="" class="hidden w-28 h-28 rounded-full object-cover mx-auto ring-4 ring-white/30 shadow-lg cursor-pointer hover:scale-105 transition" onclick="openDpLightbox(this.src)">
            <div id="cp-avatar-initials" class="w-24 h-24 rounded-full bg-white/20 text-white text-2xl font-bold flex items-center justify-center mx-auto ring-4 ring-white/20"></div>
            <h3 id="cp-name" class="mt-3 text-lg font-bold"></h3>
            <p id="cp-last-seen" class="text-xs text-emerald-100 mt-0.5"></p>
        </div>
        <div class="p-5 space-y-3 text-xs">
            <div class="rounded-xl bg-slate-50 dark:bg-slate-800/70 px-3.5 py-2.5">
                <p class="text-[10px] uppercase tracking-wider text-slate-400 font-semibold">About / Status</p>
                <p id="cp-status" class="text-slate-800 dark:text-slate-200 mt-0.5"></p>
            </div>
            <div id="cp-bio-box" class="rounded-xl bg-slate-50 dark:bg-slate-800/70 px-3.5 py-2.5">
                <p class="text-[10px] uppercase tracking-wider text-slate-400 font-semibold">Bio</p>
                <p id="cp-bio" class="text-slate-800 dark:text-slate-200 mt-0.5"></p>
            </div>
            <div class="rounded-xl bg-slate-50 dark:bg-slate-800/70 px-3.5 py-2.5">
                <p class="text-[10px] uppercase tracking-wider text-slate-400 font-semibold">Email</p>
                <p id="cp-email" class="text-slate-800 dark:text-slate-200 mt-0.5"></p>
            </div>
        </div>
    </div>
</div>

<!-- Fullscreen DP Lightbox Modal -->
<div id="dp-lightbox-modal" onclick="if(event.target === this) closeModal('dp-lightbox-modal')" class="fixed inset-0 z-[60] hidden items-center justify-center bg-black/90 backdrop-blur-xs p-4">
    <button type="button" onclick="closeModal('dp-lightbox-modal')" aria-label="Close image"
        class="absolute top-4 right-4 w-10 h-10 rounded-full bg-white/15 hover:bg-white/25 text-white text-2xl flex items-center justify-center transition">
        &times;
    </button>
    <img id="dp-lightbox-img" src="" alt="Profile Picture" class="max-h-[85vh] max-w-[92vw] rounded-2xl object-contain shadow-2xl">
</div>

<!-- Report Modal -->
<div id="report-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs px-4">
    <div class="w-full max-w-sm bg-white dark:bg-slate-900 rounded-2xl shadow-xl border border-slate-200 dark:border-slate-700 p-6">
        <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 mb-2">Report</h3>
        <form method="POST" action="{{ route('reports.store') }}" class="space-y-3">
            @csrf
            <input type="hidden" name="reported_user_id" id="report-user-id">
            <input type="hidden" name="message_id" id="report-message-id">
            <textarea name="reason" rows="3" required maxlength="255" placeholder="Describe the issue..."
                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 dark:bg-slate-800 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none"></textarea>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeModal('report-modal')" class="rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100">Cancel</button>
                <button type="submit" class="rounded-xl bg-amber-600 px-4 py-2 text-xs font-semibold text-white hover:bg-amber-700">Submit Report</button>
            </div>
        </form>
    </div>
</div>

<script>
const globalCsrf = document.querySelector('meta[name="csrf-token"]').content;

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text ?? '';
    return div.innerHTML;
}

function syncThemeIcon() {
    const isDark = document.documentElement.classList.contains('dark');
    const icon = document.getElementById('theme-icon');
    if (!icon) return;
    icon.innerHTML = isDark
        ? '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>'
        : '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>';
}
syncThemeIcon();

function toggleBubbleActions(row, e) {
    if (e.target.closest('button, a, audio, video, input, textarea')) return;
    const pill = row.querySelector('.bubble-actions');
    if (!pill) return;
    const wasOpen = pill.classList.contains('!flex');
    document.querySelectorAll('.bubble-actions.!flex').forEach((el) => el.classList.remove('!flex'));
    if (!wasOpen) pill.classList.add('!flex');
}

document.addEventListener('click', (e) => {
    ['sidebar-menu', 'chat-more-menu', 'notifications-panel', 'emoji-picker'].forEach((id) => {
        const panel = document.getElementById(id);
        if (!panel || panel.classList.contains('hidden')) return;
        if (panel.contains(e.target) || e.target.closest(`[data-popover-trigger="${id}"]`)) return;
        panel.classList.add('hidden');
    });
    if (!e.target.closest('.message-row')) {
        document.querySelectorAll('.bubble-actions.\\!flex').forEach((el) => el.classList.remove('!flex'));
    }
});

function switchSidebarTab(tab) {
    const chatsPanel = document.getElementById('chats-panel');
    const callsPanel = document.getElementById('calls-panel');
    const chatsBtn = document.getElementById('tab-chats-btn');
    const callsBtn = document.getElementById('tab-calls-btn');

    if (tab === 'calls') {
        chatsPanel.classList.add('hidden');
        callsPanel.classList.remove('hidden');
        callsBtn.classList.add('border-emerald-600', 'text-emerald-600');
        callsBtn.classList.remove('border-transparent', 'text-slate-500');
        chatsBtn.classList.remove('border-emerald-600', 'text-emerald-600');
        chatsBtn.classList.add('border-transparent', 'text-slate-500');
    } else {
        callsPanel.classList.add('hidden');
        chatsPanel.classList.remove('hidden');
        chatsBtn.classList.add('border-emerald-600', 'text-emerald-600');
        chatsBtn.classList.remove('border-transparent', 'text-slate-500');
        callsBtn.classList.remove('border-emerald-600', 'text-emerald-600');
        callsBtn.classList.add('border-transparent', 'text-slate-500');
    }
}

document.getElementById('new-chat-search')?.addEventListener('input', (e) => {
    const q = e.target.value.trim().toLowerCase();
    document.querySelectorAll('.new-chat-contact-row').forEach((row) => {
        row.style.display = (row.dataset.search || '').includes(q) ? 'block' : 'none';
    });
});

function openDpLightbox(src) {
    if (!src) return;
    document.getElementById('dp-lightbox-img').src = src;
    openModal('dp-lightbox-modal');
}

function openContactProfileFromBtn(btn) {
    openContactProfile(
        btn.dataset.name,
        btn.dataset.email,
        btn.dataset.avatar || null,
        btn.dataset.lastSeen,
        btn.dataset.status || null,
        btn.dataset.bio || null
    );
}

function openContactProfile(name, email, avatarUrl, lastSeen, statusText, bio) {
    document.getElementById('cp-name').textContent = name || '';
    document.getElementById('cp-email').textContent = email || '';
    document.getElementById('cp-last-seen').textContent = lastSeen || '';
    document.getElementById('cp-status').textContent = statusText || 'Hey there! I am using PulseChat.';
    const bioBox = document.getElementById('cp-bio-box');
    if (bio) {
        document.getElementById('cp-bio').textContent = bio;
        bioBox.classList.remove('hidden');
    } else {
        bioBox.classList.add('hidden');
    }
    const img = document.getElementById('cp-avatar-img');
    const init = document.getElementById('cp-avatar-initials');
    if (avatarUrl) {
        img.src = avatarUrl;
        img.classList.remove('hidden');
        init.classList.add('hidden');
    } else {
        img.classList.add('hidden');
        init.textContent = (name || '?').split(' ').filter(Boolean).slice(0, 2).map(w => w[0].toUpperCase()).join('');
        init.classList.remove('hidden');
    }
    openModal('contact-profile-modal');
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        ['sidebar-menu', 'chat-more-menu', 'notifications-panel', 'emoji-picker'].forEach((id) => {
            document.getElementById(id)?.classList.add('hidden');
        });
        ['profile-modal', 'contact-profile-modal', 'dp-lightbox-modal', 'direct-chat-modal', 'group-chat-modal', 'contacts-modal', 'poll-modal', 'forward-modal', 'edit-message-modal', 'delete-message-modal', 'report-modal', 'story-create-modal', 'story-viewer-modal', 'group-info-modal'].forEach(closeModal);
    }
});

function toggleTheme() {
    const isDark = document.documentElement.classList.toggle('dark');
    localStorage.setItem('pulsechat_theme', isDark ? 'dark' : 'light');
    syncThemeIcon();
}

function requestPushPermission() {
    if (!('Notification' in window)) return;
    Notification.requestPermission();
}

function openStoryViewer(id, userName, caption, mediaUrl, mediaMime, isOwn) {
    document.getElementById('story-viewer-user').textContent = userName;
    document.getElementById('story-viewer-caption').textContent = caption || '';
    const mediaBox = document.getElementById('story-viewer-media');
    mediaBox.innerHTML = '';
    if (mediaUrl) {
        if (mediaMime && mediaMime.startsWith('video/')) {
            mediaBox.innerHTML = `<video src="${mediaUrl}" controls autoplay class="max-h-[60vh] w-full"></video>`;
        } else {
            mediaBox.innerHTML = `<img src="${mediaUrl}" class="max-h-[60vh] object-contain">`;
        }
    }
    const delForm = document.getElementById('story-delete-form');
    if (isOwn) {
        delForm.action = `/stories/${id}`;
        delForm.classList.remove('hidden');
    } else {
        delForm.classList.add('hidden');
    }
    openModal('story-viewer-modal');
}

function openModal(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.classList.remove('hidden');
    el.classList.add('flex');
}
function closeModal(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.classList.add('hidden');
    el.classList.remove('flex');
}
function toggleNotifications() {
    document.getElementById('notifications-panel').classList.toggle('hidden');
}
async function markNotificationsRead() {
    await fetch('/notifications/read', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': globalCsrf },
    });
    document.getElementById('notif-badge')?.remove();
    document.getElementById('notifications-panel').classList.add('hidden');
}
function openReportModal(userId, messageId) {
    document.getElementById('report-user-id').value = userId || '';
    document.getElementById('report-message-id').value = messageId || '';
    openModal('report-modal');
}
function openForwardModal(messageId) {
    document.getElementById('forward-message-id').value = messageId;
    openModal('forward-modal');
}
async function submitForwardMessage() {
    const msgId = document.getElementById('forward-message-id').value;
    const targetId = document.getElementById('forward-target-id').value;
    if (!msgId || !targetId) return;

    const res = await fetch(`/messages/${msgId}/forward`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': globalCsrf,
        },
        body: JSON.stringify({ conversation_id: Number(targetId) }),
    });
    if (res.ok) {
        closeModal('forward-modal');
    }
}

let searchTimer = null;
document.getElementById('chat-search')?.addEventListener('input', (e) => {
    const query = e.target.value.trim().toLowerCase();
    document.querySelectorAll('.conversation-item').forEach((item) => {
        const title = item.dataset.chatTitle || '';
        item.style.display = title.includes(query) ? 'flex' : 'none';
    });

    const resultsBox = document.getElementById('global-search-results');
    clearTimeout(searchTimer);
    if (query.length < 2) {
        resultsBox.classList.add('hidden');
        resultsBox.innerHTML = '';
        return;
    }

    searchTimer = setTimeout(async () => {
        const res = await fetch(`/messages/search?q=${encodeURIComponent(query)}`, {
            headers: { 'Accept': 'application/json' },
        });
        if (!res.ok) return;
        const data = await res.json();
        if (!data.results || data.results.length === 0) {
            resultsBox.innerHTML = '<p class="px-3 py-2 text-[11px] text-slate-400">No matching messages.</p>';
        } else {
            resultsBox.innerHTML = data.results.map((r) => `
                <a href="/conversations/${Number(r.conversation_id)}" class="block px-3 py-2 hover:bg-white dark:hover:bg-slate-700 transition">
                    <div class="flex justify-between text-[11px]">
                        <span class="font-semibold text-emerald-700 dark:text-emerald-400">${escapeHtml(r.conversation_title)}</span>
                        <span class="text-slate-400">${escapeHtml(r.time_formatted || '')}</span>
                    </div>
                    <p class="text-xs text-slate-600 dark:text-slate-300 truncate">${escapeHtml(r.sender_name)}: ${escapeHtml(r.body)}</p>
                </a>
            `).join('');
        }
        resultsBox.classList.remove('hidden');
    }, 300);
});

// Global incoming call detector only when not inside an active conversation
@if (!$activeConversation)
setInterval(async () => {
    if (document.hidden) return;
    try {
        const res = await fetch('/calls/incoming', { headers: { 'Accept': 'application/json' } });
        if (!res.ok) return;
        const data = await res.json();
        const call = data.call;
        if (!call) return;

        const modal = document.getElementById('call-modal');
        if (modal && modal.classList.contains('hidden')) {
            openModal('call-modal');
            document.getElementById('call-status').textContent = `Incoming ${call.is_video ? 'Video' : 'Voice'} Call from ${call.from_name}`;
            document.getElementById('incoming-call-actions').innerHTML = `
                <a href="/conversations/${call.conversation_id}" class="px-5 py-2 rounded-full bg-emerald-600 text-xs font-semibold text-white hover:bg-emerald-700">Open Chat to Answer</a>
                <button type="button" onclick="closeModal('call-modal')" class="px-5 py-2 rounded-full bg-slate-700 text-xs font-semibold text-white hover:bg-slate-600">Dismiss</button>
            `;
            document.getElementById('incoming-call-actions').classList.remove('hidden');
            document.getElementById('active-call-actions').classList.add('hidden');
        }
    } catch (_) {}
}, 5000);
@endif
</script>

@if ($activeConversation)
<script>
    const conversationId = {{ $activeConversation->id }};
    const isGroupChat = {{ $activeConversation->is_group ? 'true' : 'false' }};
    const authUserId = {{ $authUser->id }};
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const container = document.getElementById('messages-container');
    const form = document.getElementById('message-form');
    const input = document.getElementById('message-input');
    const attachmentInput = document.getElementById('attachment-input');
    const errorEl = document.getElementById('form-error');
    const scrollBtn = document.getElementById('scroll-bottom-btn');
    const subtitleEl = document.getElementById('chat-subtitle');

    let lastMessageId = {{ $messages->last()?->id ?? 0 }};
    let oldestMessageId = {{ $messages->first()?->id ?? 0 }};
    let lastTypingPing = 0;

    function scrollToBottom(smooth = false) {
        container.scrollTo({
            top: container.scrollHeight,
            behavior: smooth ? 'smooth' : 'auto',
        });
    }
    scrollToBottom();

    container.addEventListener('scroll', () => {
        const distanceFromBottom = container.scrollHeight - container.scrollTop - container.clientHeight;
        if (distanceFromBottom > 180) {
            scrollBtn.classList.remove('hidden');
            scrollBtn.classList.add('flex');
        } else {
            scrollBtn.classList.add('hidden');
            scrollBtn.classList.remove('flex');
        }
    });

    function ensureDateSeparator(dateLabel) {
        if (!dateLabel) return;
        const existing = container.querySelectorAll('.date-separator');
        const last = existing[existing.length - 1];
        if (last && last.dataset.dateLabel === dateLabel) return;

        const sep = document.createElement('div');
        sep.className = 'date-separator flex justify-center my-3';
        sep.dataset.dateLabel = dateLabel;
        sep.innerHTML = `<span class="px-3 py-1 rounded-full bg-white/90 dark:bg-slate-800 text-[11px] font-medium text-slate-500 dark:text-slate-400 shadow-xs border border-slate-200/70 dark:border-slate-700">${escapeHtml(dateLabel)}</span>`;
        container.appendChild(sep);
    }

    function buildMessageElement(msg) {
        const isOwn = Number(msg.user_id) === Number(authUserId);
        const wrapper = document.createElement('div');
        wrapper.className = `message-row msg-animate group flex flex-col ${isOwn ? 'items-end' : 'items-start'}`;
        wrapper.dataset.messageId = msg.id;
        wrapper.dataset.createdAt = msg.created_at || '';
        wrapper.dataset.senderName = msg.user_name || '';
        wrapper.onclick = (e) => toggleBubbleActions(wrapper, e);

        const bubbleClass = isOwn
            ? 'bg-gradient-to-br from-emerald-600 to-teal-600 text-white rounded-tr-sm shadow-emerald-900/10'
            : 'bg-white dark:bg-slate-800/95 text-slate-800 dark:text-slate-100 border border-slate-200/80 dark:border-slate-700/80 rounded-tl-sm';
        const metaClass = isOwn ? 'text-emerald-100/90' : 'text-slate-400';

        const replyBlock = msg.reply_to ? `
            <div class="mb-1.5 rounded-lg px-2.5 py-1.5 text-xs border-l-2 ${isOwn ? 'bg-emerald-700/60 border-emerald-200 text-emerald-50' : 'bg-slate-100 dark:bg-slate-700 border-emerald-500 text-slate-600 dark:text-slate-300'}">
                <p class="font-semibold text-[11px]">${escapeHtml(msg.reply_to.user_name)}</p>
                <p class="truncate opacity-90">${escapeHtml(msg.reply_to.body)}</p>
            </div>
        ` : '';

        let attachmentBlock = '';
        if (msg.attachment_url) {
            if (msg.is_image) {
                attachmentBlock = `
                    <button type="button" data-lightbox-src="${escapeHtml(msg.attachment_url)}" onclick="event.stopPropagation(); openDpLightbox(this.dataset.lightboxSrc)" class="block mb-1.5 text-left group/img">
                        <img src="${escapeHtml(msg.attachment_url)}" alt="${escapeHtml(msg.attachment_name)}" class="max-h-60 rounded-xl object-cover border border-black/10 group-hover/img:brightness-95 transition">
                    </button>
                `;
            } else if (msg.is_audio) {
                attachmentBlock = `
                    <audio controls class="mb-1.5 max-w-full h-9">
                        <source src="${escapeHtml(msg.attachment_url)}" type="${escapeHtml(msg.attachment_mime)}">
                    </audio>
                `;
            } else if (msg.is_video) {
                attachmentBlock = `
                    <video controls class="mb-1.5 max-h-60 rounded-xl">
                        <source src="${escapeHtml(msg.attachment_url)}" type="${escapeHtml(msg.attachment_mime)}">
                    </video>
                `;
            } else {
                attachmentBlock = `
                    <a href="${escapeHtml(msg.attachment_url)}" download="${escapeHtml(msg.attachment_name)}"
                       class="mb-1.5 flex items-center gap-2 rounded-xl px-3 py-2 text-xs font-medium ${isOwn ? 'bg-emerald-700/70 text-white hover:bg-emerald-700' : 'bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-200'} transition">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                        <span class="truncate max-w-[200px]">${escapeHtml(msg.attachment_name)}</span>
                    </a>
                `;
            }
        }

        const reactionsHtml = (msg.reactions || []).map((r) => `
            <button type="button" onclick="toggleReaction(${msg.id}, '${escapeHtml(r.emoji)}')"
                class="px-2 py-0.5 rounded-full text-[11px] border shadow-2xs transition ${r.reacted_by_me ? 'bg-emerald-100 border-emerald-400 text-emerald-800 font-semibold' : 'bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200'}">
                ${escapeHtml(r.emoji)} ${r.count}
            </button>
        `).join('');

        wrapper.innerHTML = `
            <div class="relative max-w-[82%] md:max-w-lg rounded-2xl px-3.5 py-2 shadow-sm ${bubbleClass}">
                ${msg.is_forwarded ? '<p class="text-[10px] italic opacity-75 mb-0.5">↪ Forwarded</p>' : ''}
                ${(!isOwn && isGroupChat) ? `<p class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400 mb-0.5">${escapeHtml(msg.user_name)}</p>` : ''}
                ${replyBlock}
                ${attachmentBlock}
                ${msg.body ? `<p class="text-[13.5px] leading-relaxed whitespace-pre-wrap break-words message-body">${escapeHtml(msg.body)}</p>` : '<p class="message-body hidden"></p>'}
                <div class="bubble-actions hidden group-hover:flex items-center gap-1 absolute -top-4 ${isOwn ? 'right-2' : 'left-2'} bg-white/95 dark:bg-slate-800/95 backdrop-blur-md border border-slate-200 dark:border-slate-700 rounded-full px-2.5 py-0.5 shadow-lg text-[11px] text-slate-600 dark:text-slate-300 z-10">
                    <button type="button" onclick="toggleReaction(${msg.id}, '👍')" class="hover:scale-125 transition px-0.5">👍</button>
                    <button type="button" onclick="toggleReaction(${msg.id}, '❤️')" class="hover:scale-125 transition px-0.5">❤️</button>
                    <button type="button" onclick="toggleReaction(${msg.id}, '😂')" class="hover:scale-125 transition px-0.5">😂</button>
                    <span class="w-px h-3 bg-slate-200 dark:bg-slate-700 mx-0.5"></span>
                    <button type="button" onclick="startReply(${msg.id})" class="hover:text-emerald-600 px-1 font-medium">Reply</button>
                    <button type="button" onclick="openForwardModal(${msg.id})" class="hover:text-emerald-600 px-1 font-medium">Forward</button>
                    <button type="button" onclick="togglePinMessage(${msg.id})" class="hover:text-emerald-600 px-1">Pin</button>
                    <button type="button" onclick="toggleStarMessage(${msg.id}, this)" class="hover:text-amber-500 px-1">☆</button>
                    ${!isOwn ? `<button type="button" onclick="openReportModal(${msg.user_id}, ${msg.id})" class="hover:text-amber-600 px-1">Report</button>` : ''}
                    ${isOwn ? `
                        <button type="button" onclick="openEditModal(${msg.id})" class="hover:text-emerald-600 px-1">Edit</button>
                        <button type="button" onclick="openDeleteModal(${msg.id})" class="hover:text-red-600 px-1">Delete</button>
                    ` : ''}
                </div>
                <div class="mt-1 flex items-center justify-end gap-1.5 text-[10px] ${metaClass}">
                    ${msg.edited_at ? '<span class="edited-label italic">edited</span>' : ''}
                    <span>${escapeHtml(msg.time_formatted || '')}</span>
                    ${isOwn ? '<span class="read-receipt font-bold text-emerald-200/80" title="Sent">✓</span>' : ''}
                </div>
            </div>
            <div class="reactions-bar flex flex-wrap gap-1 mt-1 ${(msg.reactions || []).length === 0 ? 'hidden' : ''}">
                ${reactionsHtml}
            </div>
        `;

        return wrapper;
    }

    function appendMessage(msg) {
        if (document.querySelector(`[data-message-id="${msg.id}"]`)) {
            return;
        }
        ensureDateSeparator(msg.date_label);
        container.appendChild(buildMessageElement(msg));
        lastMessageId = Math.max(lastMessageId, Number(msg.id));
        scrollToBottom(true);
    }

    async function togglePinMessage(id) {
        const res = await fetch(`/messages/${id}/pin`, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
        });
        if (res.ok) {
            window.location.reload();
        }
    }

    async function toggleStarMessage(id, btn) {
        const res = await fetch(`/messages/${id}/star`, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
        });
        if (res.ok) {
            const data = await res.json();
            btn.textContent = data.is_starred ? '★' : '☆';
        }
    }

    async function loadOlderMessages() {
        if (!oldestMessageId) return;
        const res = await fetch(`/conversations/${conversationId}/messages?before_id=${oldestMessageId}`, {
            headers: { 'Accept': 'application/json' },
        });
        if (!res.ok) return;
        const data = await res.json();
        const wrap = document.getElementById('load-older-wrap');
        const prevHeight = container.scrollHeight;
        const anchor = wrap ? wrap.nextSibling : container.firstChild;

        (data.messages || []).forEach((msg) => {
            if (!document.querySelector(`[data-message-id="${msg.id}"]`)) {
                container.insertBefore(buildMessageElement(msg), anchor);
                oldestMessageId = Math.min(oldestMessageId, Number(msg.id));
            }
        });

        if (!data.has_more && wrap) {
            wrap.remove();
        }
        container.scrollTop = container.scrollHeight - prevHeight;
    }

    function showAttachmentPreview(file) {
        if (!file) return;
        document.getElementById('attachment-banner-name').textContent = file.name;
        const sizeKb = file.size < 1024 * 1024
            ? Math.max(1, Math.round(file.size / 1024)) + ' KB'
            : (file.size / (1024 * 1024)).toFixed(1) + ' MB';
        document.getElementById('attachment-banner-size').textContent = sizeKb;

        const thumb = document.getElementById('attachment-banner-thumb');
        if (file.type.startsWith('image/')) {
            thumb.src = URL.createObjectURL(file);
            thumb.classList.remove('hidden');
        } else {
            thumb.src = '';
            thumb.classList.add('hidden');
        }
        document.getElementById('attachment-banner').classList.remove('hidden');
    }

    attachmentInput?.addEventListener('change', () => {
        showAttachmentPreview(attachmentInput.files[0]);
    });

    function clearAttachment() {
        attachmentInput.value = '';
        const thumb = document.getElementById('attachment-banner-thumb');
        thumb.src = '';
        thumb.classList.add('hidden');
        document.getElementById('attachment-banner').classList.add('hidden');
    }

    input?.addEventListener('paste', (e) => {
        const items = e.clipboardData?.items || [];
        for (const item of items) {
            if (item.kind === 'file') {
                const file = item.getAsFile();
                if (file) {
                    const dt = new DataTransfer();
                    dt.items.add(file);
                    attachmentInput.files = dt.files;
                    showAttachmentPreview(file);
                    break;
                }
            }
        }
    });

    container?.addEventListener('dragover', (e) => e.preventDefault());
    container?.addEventListener('drop', (e) => {
        e.preventDefault();
        const file = e.dataTransfer?.files?.[0];
        if (file) {
            const dt = new DataTransfer();
            dt.items.add(file);
            attachmentInput.files = dt.files;
            showAttachmentPreview(file);
        }
    });

    // Voice Message Recorder
    let mediaRecorder = null;
    let voiceChunks = [];
    let voiceTimerInterval = null;
    let voiceSeconds = 0;

    async function startVoiceRecording() {
        if (!navigator.mediaDevices?.getUserMedia) {
            errorEl.textContent = 'Voice recording is not supported in this browser.';
            errorEl.classList.remove('hidden');
            return;
        }
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            voiceChunks = [];
            voiceSeconds = 0;
            mediaRecorder = new MediaRecorder(stream);
            mediaRecorder.ondataavailable = (e) => { if (e.data.size > 0) voiceChunks.push(e.data); };
            mediaRecorder.start();

            document.getElementById('voice-timer').textContent = '00:00';
            document.getElementById('voice-recording-bar').classList.remove('hidden');
            voiceTimerInterval = setInterval(() => {
                voiceSeconds++;
                const mins = String(Math.floor(voiceSeconds / 60)).padStart(2, '0');
                const secs = String(voiceSeconds % 60).padStart(2, '0');
                document.getElementById('voice-timer').textContent = `${mins}:${secs}`;
            }, 1000);
        } catch (err) {
            errorEl.textContent = 'Microphone permission denied.';
            errorEl.classList.remove('hidden');
        }
    }

    function cancelVoiceRecording() {
        clearInterval(voiceTimerInterval);
        if (mediaRecorder && mediaRecorder.state !== 'inactive') {
            mediaRecorder.stream.getTracks().forEach((t) => t.stop());
            mediaRecorder.stop();
        }
        mediaRecorder = null;
        voiceChunks = [];
        document.getElementById('voice-recording-bar').classList.add('hidden');
    }

    function stopAndSendVoice() {
        clearInterval(voiceTimerInterval);
        if (!mediaRecorder) return;
        mediaRecorder.onstop = async () => {
            const blob = new Blob(voiceChunks, { type: 'audio/webm' });
            const formData = new FormData();
            formData.append('attachment', blob, `voice-note-${Date.now()}.webm`);
            const res = await fetch(`/conversations/${conversationId}/messages`, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: formData,
            });
            if (res.ok) {
                const data = await res.json();
                appendMessage(data.message);
            }
            document.getElementById('voice-recording-bar').classList.add('hidden');
        };
        mediaRecorder.stream.getTracks().forEach((t) => t.stop());
        mediaRecorder.stop();
        mediaRecorder = null;
    }

    input?.addEventListener('input', () => {
        input.style.height = 'auto';
        input.style.height = Math.min(input.scrollHeight, 128) + 'px';

        const now = Date.now();
        if (now - lastTypingPing > 2500 && input.value.trim().length > 0) {
            lastTypingPing = now;
            fetch(`/conversations/${conversationId}/typing`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken },
            }).catch(() => {});
        }
    });

    input?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            form.requestSubmit();
        }
    });

    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        errorEl.classList.add('hidden');
        const body = input.value.trim();
        const file = attachmentInput.files[0];
        if (!body && !file) return;

        const formData = new FormData();
        if (body) formData.append('body', body);
        const replyToId = document.getElementById('reply-to-id').value;
        if (replyToId) formData.append('reply_to_id', replyToId);
        const scheduledAt = document.getElementById('scheduled-at-input')?.value;
        if (scheduledAt) formData.append('scheduled_at', scheduledAt);
        if (file) formData.append('attachment', file);

        try {
            const res = await fetch(`/conversations/${conversationId}/messages`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: formData,
            });

            const data = await res.json();
            if (!res.ok) {
                errorEl.textContent = data.message || 'Unable to send message.';
                errorEl.classList.remove('hidden');
                return;
            }

            input.value = '';
            input.style.height = 'auto';
            cancelReply();
            clearAttachment();
            clearSchedule();
            if (data.scheduled) {
                errorEl.textContent = 'Message scheduled!';
                errorEl.classList.remove('hidden', 'text-red-600');
                errorEl.classList.add('text-emerald-600');
            } else {
                appendMessage(data.message);
            }
        } catch (err) {
            errorEl.textContent = 'Connection error. Please try again.';
            errorEl.classList.remove('hidden');
        }
    });

    async function toggleReaction(messageId, emoji) {
        const res = await fetch(`/messages/${messageId}/reactions`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({ emoji }),
        });
        if (!res.ok) return;
        const data = await res.json();
        const row = document.querySelector(`[data-message-id="${messageId}"]`);
        const bar = row?.querySelector('.reactions-bar');
        if (!bar) return;

        if (!data.reactions || data.reactions.length === 0) {
            bar.innerHTML = '';
            bar.classList.add('hidden');
            return;
        }

        bar.innerHTML = data.reactions.map((r) => `
            <button type="button" onclick="toggleReaction(${messageId}, '${escapeHtml(r.emoji)}')"
                class="px-2 py-0.5 rounded-full text-[11px] border shadow-2xs transition ${r.reacted_by_me ? 'bg-emerald-100 border-emerald-400 text-emerald-800 font-semibold' : 'bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200'}">
                ${escapeHtml(r.emoji)} ${r.count}
            </button>
        `).join('');
        bar.classList.remove('hidden');
    }

    function startReply(id) {
        const row = document.querySelector(`[data-message-id="${id}"]`);
        if (!row) return;
        document.getElementById('reply-to-id').value = id;
        document.getElementById('reply-banner-user').textContent = 'Replying to ' + (row.dataset.senderName || 'Message');
        document.getElementById('reply-banner-body').textContent = row.querySelector('.message-body').textContent || 'Attachment';
        document.getElementById('reply-banner').classList.remove('hidden');
        input.focus();
    }

    function cancelReply() {
        document.getElementById('reply-to-id').value = '';
        document.getElementById('reply-banner').classList.add('hidden');
    }

    function toggleEmojiPicker() {
        document.getElementById('emoji-picker').classList.toggle('hidden');
    }

    function toggleSchedulePicker() {
        document.getElementById('schedule-picker').classList.toggle('hidden');
    }

    function clearSchedule() {
        const el = document.getElementById('scheduled-at-input');
        if (el) el.value = '';
        document.getElementById('schedule-picker')?.classList.add('hidden');
    }

    function insertEmoji(emoji) {
        input.value += emoji;
        input.focus();
        document.getElementById('emoji-picker').classList.add('hidden');
    }

    function toggleMessageSearch() {
        const bar = document.getElementById('message-search-bar');
        bar.classList.toggle('hidden');
        const searchInput = document.getElementById('message-search-input');
        if (!bar.classList.contains('hidden')) {
            searchInput.focus();
        } else {
            searchInput.value = '';
            document.querySelectorAll('.message-row').forEach((row) => row.style.display = 'flex');
        }
    }

    document.getElementById('message-search-input')?.addEventListener('input', (e) => {
        const q = e.target.value.trim().toLowerCase();
        document.querySelectorAll('.message-row').forEach((row) => {
            const text = row.querySelector('.message-body')?.textContent.toLowerCase() || '';
            row.style.display = text.includes(q) ? 'flex' : 'none';
        });
    });

    function openEditModal(id) {
        const el = document.querySelector(`[data-message-id="${id}"] .message-body`);
        if (!el) return;
        document.getElementById('edit-message-id').value = id;
        document.getElementById('edit-message-body').value = el.textContent;
        openModal('edit-message-modal');
    }

    async function submitEditMessage() {
        const id = document.getElementById('edit-message-id').value;
        const body = document.getElementById('edit-message-body').value.trim();
        if (!body) return;

        const res = await fetch(`/messages/${id}`, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({ body }),
        });

        if (res.ok) {
            const data = await res.json();
            const msgEl = document.querySelector(`[data-message-id="${id}"]`);
            if (msgEl) {
                const bodyEl = msgEl.querySelector('.message-body');
                bodyEl.textContent = data.message.body;
                bodyEl.classList.remove('hidden');
                if (!msgEl.querySelector('.edited-label')) {
                    const meta = bodyEl.nextElementSibling;
                    const tag = document.createElement('span');
                    tag.className = 'edited-label italic';
                    tag.textContent = 'edited';
                    const timeSpan = meta.querySelector('span:not(.edited-label):not(.read-receipt)');
                    meta.insertBefore(tag, timeSpan);
                }
            }
            closeModal('edit-message-modal');
        }
    }

    function openDeleteModal(id) {
        document.getElementById('delete-message-id').value = id;
        openModal('delete-message-modal');
    }

    async function submitDeleteMessage() {
        const id = document.getElementById('delete-message-id').value;
        const res = await fetch(`/messages/${id}`, {
            method: 'DELETE',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
        });

        if (res.ok) {
            document.querySelector(`[data-message-id="${id}"]`)?.remove();
            closeModal('delete-message-modal');
        }
    }

    function updateReadReceipts(otherLastReadAt, deliveredIds = []) {
        const readTime = otherLastReadAt ? new Date(otherLastReadAt).getTime() : NaN;
        const deliveredSet = new Set((deliveredIds || []).map(Number));

        document.querySelectorAll('.message-row').forEach((row) => {
            const receipt = row.querySelector('.read-receipt');
            const createdStr = row.dataset.createdAt;
            const msgId = Number(row.dataset.messageId);
            if (!receipt || !createdStr) return;

            if (!Number.isNaN(readTime) && new Date(createdStr).getTime() <= readTime) {
                receipt.textContent = '✓✓';
                receipt.title = 'Read';
                receipt.classList.remove('text-emerald-200/80');
                receipt.classList.add('text-sky-200');
            } else if (deliveredSet.has(msgId)) {
                receipt.textContent = '✓✓';
                receipt.title = 'Delivered';
            }
        });
    }

    setInterval(async () => {
        try {
            const res = await fetch(`/conversations/${conversationId}/messages?after_id=${lastMessageId}`, {
                headers: { 'Accept': 'application/json' },
            });
            if (!res.ok) return;
            const data = await res.json();
            (data.messages || []).forEach((m) => {
                const isNew = !document.querySelector(`[data-message-id="${m.id}"]`);
                appendMessage(m);
                if (isNew && Number(m.user_id) !== Number(authUserId) && document.hidden && 'Notification' in window && Notification.permission === 'granted') {
                    new Notification(m.user_name, { body: m.body || 'Sent an attachment' });
                }
            });
            updateReadReceipts(data.other_last_read_at, data.delivered_ids);

            // Live sync peer DP & profile details without page refresh
            if (!isGroupChat && data.peer_avatar_url !== undefined) {
                const profileBtn = document.getElementById('chat-header-profile-btn');
                const currentAvatar = profileBtn?.dataset.avatar || '';
                const newAvatar = data.peer_avatar_url || '';
                if (profileBtn) {
                    profileBtn.dataset.avatar = newAvatar;
                    if (data.peer_name) profileBtn.dataset.name = data.peer_name;
                    if (data.peer_last_seen) profileBtn.dataset.lastSeen = data.peer_last_seen;
                    if (data.peer_status !== undefined) profileBtn.dataset.status = data.peer_status || '';
                    if (data.peer_bio !== undefined) profileBtn.dataset.bio = data.peer_bio || '';
                }
                if (newAvatar && newAvatar !== currentAvatar) {
                    const headerWrap = document.getElementById('chat-header-avatar-wrap');
                    if (headerWrap) {
                        headerWrap.innerHTML = `<img src="${escapeHtml(newAvatar)}" alt="" class="w-10 h-10 rounded-full object-cover shrink-0 ring-2 ring-transparent group-hover:ring-emerald-400 transition">`;
                    }
                    const sideWrap = document.querySelector(`[data-conv-id="${conversationId}"] .conv-avatar-wrap`);
                    if (sideWrap) {
                        const dot = sideWrap.querySelector('span')?.outerHTML || '';
                        sideWrap.innerHTML = `<img src="${escapeHtml(newAvatar)}" alt="" class="w-11 h-11 rounded-full object-cover">${dot}`;
                    }
                }
            }

            if (data.typing_users && data.typing_users.length > 0) {
                subtitleEl.textContent = data.typing_users.join(', ') + ' is typing...';
                subtitleEl.classList.remove('text-slate-500');
                subtitleEl.classList.add('text-emerald-600', 'font-medium');
            } else if (data.peer_last_seen) {
                subtitleEl.textContent = data.peer_last_seen;
                if (data.peer_last_seen === 'Online') {
                    subtitleEl.classList.remove('text-slate-500');
                    subtitleEl.classList.add('text-emerald-600', 'font-medium');
                } else {
                    subtitleEl.classList.add('text-slate-500');
                    subtitleEl.classList.remove('text-emerald-600', 'font-medium');
                }
            } else {
                subtitleEl.textContent = subtitleEl.dataset.defaultSubtitle;
                subtitleEl.classList.add('text-slate-500');
                subtitleEl.classList.remove('text-emerald-600', 'font-medium');
            }

            for (const sig of (data.call_signals || [])) {
                handleCallSignal(sig);
            }
        } catch (_) {}
    }, 3500);

    // WebRTC Voice/Video Call Signaling
    let peerConn = null;
    let localStream = null;
    let pendingOffer = null;

    async function sendCallSignal(type, payload = null, isVideo = false) {
        await fetch(`/conversations/${conversationId}/call-signal`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({ type, payload, is_video: isVideo }),
        });
    }

    function createPeerConnection(isVideo) {
        const pc = new RTCPeerConnection({ iceServers: [{ urls: 'stun:stun.l.google.com:19302' }] });
        pc.onicecandidate = (e) => {
            if (e.candidate) sendCallSignal('ice', e.candidate.toJSON(), isVideo);
        };
        pc.ontrack = (e) => {
            document.getElementById('remote-video').srcObject = e.streams[0];
        };
        return pc;
    }

    async function startCall(isVideo) {
        if (!navigator.mediaDevices?.getUserMedia) {
            errorEl.textContent = 'Voice/video calls require HTTPS or localhost.';
            errorEl.classList.remove('hidden');
            return;
        }
        try {
            openModal('call-modal');
            document.getElementById('call-status').textContent = isVideo ? 'Calling (Video)...' : 'Calling (Audio)...';
            document.getElementById('incoming-call-actions').classList.add('hidden');
            document.getElementById('active-call-actions').classList.remove('hidden');

            localStream = await navigator.mediaDevices.getUserMedia({ audio: true, video: isVideo });
            document.getElementById('local-video').srcObject = localStream;
            peerConn = createPeerConnection(isVideo);
            localStream.getTracks().forEach((t) => peerConn.addTrack(t, localStream));

            const offer = await peerConn.createOffer();
            await peerConn.setLocalDescription(offer);
            await sendCallSignal('offer', offer, isVideo);
        } catch (err) {
            cleanupCall();
            errorEl.textContent = 'Camera/Microphone permission denied.';
            errorEl.classList.remove('hidden');
        }
    }

    async function acceptIncomingCall() {
        if (!pendingOffer) return;
        const { payload, is_video } = pendingOffer;
        document.getElementById('incoming-call-actions').classList.add('hidden');
        document.getElementById('active-call-actions').classList.remove('hidden');
        document.getElementById('call-status').textContent = 'Connected';

        localStream = await navigator.mediaDevices.getUserMedia({ audio: true, video: is_video });
        document.getElementById('local-video').srcObject = localStream;
        peerConn = createPeerConnection(is_video);
        localStream.getTracks().forEach((t) => peerConn.addTrack(t, localStream));

        await peerConn.setRemoteDescription(new RTCSessionDescription(payload));
        const answer = await peerConn.createAnswer();
        await peerConn.setLocalDescription(answer);
        await sendCallSignal('answer', answer, is_video);
        pendingOffer = null;
    }

    async function rejectIncomingCall() {
        pendingOffer = null;
        await sendCallSignal('reject');
        cleanupCall();
    }

    async function endCall() {
        await sendCallSignal('hangup');
        cleanupCall();
    }

    function cleanupCall() {
        if (peerConn) { peerConn.close(); peerConn = null; }
        if (localStream) { localStream.getTracks().forEach((t) => t.stop()); localStream = null; }
        document.getElementById('local-video').srcObject = null;
        document.getElementById('remote-video').srcObject = null;
        closeModal('call-modal');
    }

    async function handleCallSignal(sig) {
        if (sig.type === 'offer') {
            pendingOffer = sig;
            openModal('call-modal');
            document.getElementById('call-status').textContent = `Incoming ${sig.is_video ? 'Video' : 'Voice'} Call from ${sig.from_name}`;
            document.getElementById('incoming-call-actions').classList.remove('hidden');
            document.getElementById('active-call-actions').classList.add('hidden');
        } else if (sig.type === 'answer' && peerConn) {
            await peerConn.setRemoteDescription(new RTCSessionDescription(sig.payload));
            document.getElementById('call-status').textContent = 'Connected';
        } else if (sig.type === 'ice' && peerConn && sig.payload) {
            await peerConn.addIceCandidate(new RTCIceCandidate(sig.payload));
        } else if (sig.type === 'hangup' || sig.type === 'reject') {
            cleanupCall();
        }
    }
</script>
@endif
@endsection
