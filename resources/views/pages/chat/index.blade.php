@extends('layouts.app')

@section('content')
<div
    x-data="tailAdminChat({
        currentUserId: {{ (int) auth()->id() }},
        initialConversations: @js($conversations),
        initialContacts: @js($contacts),
        initialOnlineUsers: @js($onlineUsers ?? []),
        scopeMeta: @js($scopeMeta ?? []),
        initialActiveId: @js($activeConvId),
        initialMessages: @js($initialMessages),
        openedViaQuery: @js($openedViaQuery ?? false),
        csrfToken: '{{ csrf_token() }}',
        urls: {
            conversations: '{{ route('chat.conversations') }}',
            contacts: '{{ route('chat.contacts') }}',
            direct: '{{ route('chat.direct') }}',
            messagesBase: '{{ url('/chat') }}',
            sendBase: '{{ url('/chat') }}'
        }
    })"
    x-init="init()"
    class="w-full"
>
    <div class="flex flex-row items-center justify-between gap-3 {{ $isMobileView ? 'mb-2.5' : 'mb-4' }}">
        <div class="min-w-0">
            <h2 class="{{ $isMobileView ? 'text-base sm:text-xl' : 'text-xl' }} font-bold text-gray-800 dark:text-white/90 truncate">Pesan &amp; Chat Sekolah</h2>
            <p class="{{ $isMobileView ? 'hidden sm:block' : 'hidden sm:block' }} text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Komunikasi internal real-time antar Admin, GTK, Wali Kelas, Guru Wali, Guru BK, dan Siswa (tersinkronisasi otomatis dengan APK Mobile).
            </p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <button type="button" @click="openNewChatModal()"
                class="inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-3.5 py-2 text-xs sm:text-sm font-semibold text-white hover:bg-brand-600 shadow-theme-xs transition cursor-pointer">
                <x-svg.plus class="size-4" />
                <span>Chat Baru</span>
            </button>
        </div>
    </div>

    <!-- TailAdmin Chat Split Container (responsive height keeps composer cleanly ABOVE mobile/APK bottom nav) -->
    <div class="grid grid-cols-12 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] {{ $isMobileView ? 'h-[calc(100dvh-265px)] min-h-[360px] mb-16' : 'h-[calc(100dvh-245px)] min-h-[420px] mb-16 lg:mb-0 lg:h-[calc(100vh-210px)] lg:min-h-[540px]' }}">

        <!-- LEFT COLUMN: Chat List Sidebar -->
        <aside
            :class="mobileThreadOpen ? 'hidden lg:flex' : 'flex'"
            class="col-span-12 lg:col-span-4 xl:col-span-3 flex-col border-e border-gray-200 dark:border-gray-800 min-h-0"
        >
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 space-y-3 shrink-0">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <h3 class="text-base font-bold text-gray-800 dark:text-white">Chats</h3>
                        <span x-show="totalUnread > 0" x-cloak x-text="totalUnread"
                            class="inline-flex items-center justify-center rounded-full bg-brand-500 px-2 py-0.5 text-[10px] font-bold text-white"></span>
                    </div>
                    <button type="button" @click="openNewChatModal()" title="Mulai percakapan baru"
                        class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 text-gray-600 hover:bg-gray-50 hover:text-brand-600 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5 transition cursor-pointer">
                        <x-svg.plus class="size-4" />
                    </button>
                </div>
                <div class="relative">
                    <span class="pointer-events-none absolute start-3 top-1/2 -translate-y-1/2 text-gray-400">
                        <x-svg.search class="size-4" />
                    </span>
                    <input type="text" x-model="searchConv" placeholder="Cari nama, kelas, atau guru wali..."
                        class="h-10 w-full rounded-xl border border-gray-200 bg-gray-50/70 ps-9 pe-3 text-xs text-gray-800 placeholder:text-gray-400 focus:border-brand-500 focus:bg-white focus:outline-hidden dark:border-gray-800 dark:bg-gray-900/70 dark:text-white" />
                </div>
                <!-- Quick Conversation Tabs -->
                <div class="flex items-center gap-1.5">
                    <button type="button" @click="convTab = 'all'"
                        :class="convTab === 'all' ? 'bg-brand-500 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300'"
                        class="rounded-lg px-2.5 py-1 text-[11px] font-semibold transition cursor-pointer">Semua</button>
                    <button type="button" @click="convTab = 'group'"
                        :class="convTab === 'group' ? 'bg-brand-500 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300'"
                        class="rounded-lg px-2.5 py-1 text-[11px] font-semibold transition cursor-pointer">Grup Kelas &amp; Wali</button>
                    <button type="button" @click="convTab = 'direct'"
                        :class="convTab === 'direct' ? 'bg-brand-500 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300'"
                        class="rounded-lg px-2.5 py-1 text-[11px] font-semibold transition cursor-pointer">Pribadi</button>
                </div>
            </div>

            <!-- Real-Time Online Accounts Strip -->
            <div class="border-b border-gray-100 bg-gray-50/50 px-3.5 py-2.5 dark:border-gray-800 dark:bg-gray-900/40 shrink-0">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-1.5">
                        <span class="relative flex size-2">
                            <span x-show="onlineUsers.length > 0" class="absolute inline-flex h-full w-full animate-ping rounded-full bg-success-400 opacity-75"></span>
                            <span :class="onlineUsers.length > 0 ? 'bg-success-500' : 'bg-gray-300 dark:bg-gray-600'" class="relative inline-flex size-2 rounded-full"></span>
                        </span>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-gray-600 dark:text-gray-300">Sedang Online</span>
                        <span x-text="onlineUsers.length"
                            class="inline-flex min-w-5 h-4 items-center justify-center rounded-full bg-success-100 px-1.5 text-[10px] font-extrabold text-success-700 dark:bg-success-500/20 dark:text-success-300"></span>
                    </div>
                    <button type="button" x-show="onlineUsers.length > 0" @click="onlineModal = true"
                        class="text-[11px] font-semibold text-brand-600 hover:underline dark:text-brand-400 cursor-pointer">
                        Lihat Semua
                    </button>
                </div>

                <div x-show="onlineUsers.length > 0" class="mt-2 flex items-start gap-2.5 overflow-x-auto no-scrollbar pb-0.5">
                    <template x-for="ou in onlineUsers" :key="'ou-' + ou.id">
                        <button type="button" @click="startDirectChat(ou.id)" :title="ou.name + ' • ' + ou.subtitle"
                            class="group flex w-14 shrink-0 flex-col items-center text-center cursor-pointer">
                            <div class="relative">
                                <img :src="ou.avatar" :alt="ou.name"
                                    class="size-10 rounded-full object-cover ring-2 ring-success-500/75 bg-gray-100 dark:bg-gray-800 group-hover:scale-105 transition" />
                                <span class="absolute bottom-0 end-0 size-2.5 rounded-full bg-success-500 ring-2 ring-white dark:ring-gray-900"></span>
                            </div>
                            <span x-text="(ou.name || '').split(' ')[0]"
                                class="mt-1 w-full truncate text-[10px] font-semibold text-gray-700 group-hover:text-brand-600 dark:text-gray-200 dark:group-hover:text-brand-400"></span>
                        </button>
                    </template>
                </div>

                <p x-show="onlineUsers.length === 0" class="mt-1.5 text-[11px] text-gray-400 dark:text-gray-500">
                    Belum ada pengguna lain yang aktif saat ini.
                </p>
            </div>

            <div class="flex-1 overflow-y-auto custom-scrollbar divide-y divide-gray-100/80 dark:divide-gray-800/70 p-2 space-y-1">
                <template x-for="conv in filteredConversations" :key="conv.id">
                    <button type="button" @click="selectConversation(conv.id)"
                        :class="Number(activeId) === Number(conv.id)
                            ? 'bg-brand-50/90 dark:bg-brand-500/15 ring-1 ring-brand-200/70 dark:ring-brand-500/30'
                            : 'hover:bg-gray-50 dark:hover:bg-white/5'"
                        class="w-full flex items-center gap-3 rounded-xl p-2.5 text-start transition cursor-pointer">
                        <div class="relative shrink-0">
                            <img :src="conv.avatar" :alt="conv.name"
                                class="size-11 rounded-full object-cover border border-gray-200 bg-gray-100 dark:border-gray-700" />
                            <span :class="conv.is_online ? 'bg-success-500' : 'bg-gray-300 dark:bg-gray-600'"
                                class="absolute bottom-0 end-0 size-3 rounded-full ring-2 ring-white dark:ring-gray-900"></span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <h4 class="truncate text-xs sm:text-sm font-bold text-gray-800 dark:text-white" x-text="conv.name"></h4>
                                <span class="shrink-0 text-[10px] font-medium text-gray-400" x-text="conv.last_time"></span>
                            </div>
                            <div class="mt-0.5 flex items-center justify-between gap-2">
                                <p class="truncate text-xs text-gray-500 dark:text-gray-400" x-text="conv.last_message"></p>
                                <span x-show="conv.unread_count > 0" x-text="conv.unread_count > 99 ? '99+' : conv.unread_count"
                                    class="shrink-0 inline-flex min-w-5 h-5 items-center justify-center rounded-full bg-brand-500 px-1.5 text-[10px] font-bold text-white"></span>
                            </div>
                        </div>
                    </button>
                </template>

                <div x-show="filteredConversations.length === 0" class="py-12 px-4 text-center">
                    <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">Belum ada percakapan.</p>
                    <button type="button" @click="openNewChatModal()"
                        class="mt-3 inline-flex items-center gap-1.5 rounded-xl bg-brand-50 px-3.5 py-2 text-xs font-semibold text-brand-700 hover:bg-brand-100 dark:bg-brand-500/15 dark:text-brand-300 cursor-pointer">
                        <span>+ Mulai Chat Baru</span>
                    </button>
                </div>
            </div>
        </aside>

        <!-- RIGHT COLUMN: Active Chat Box -->
        <section
            :class="mobileThreadOpen ? 'flex' : 'hidden lg:flex'"
            class="col-span-12 lg:col-span-8 xl:col-span-9 flex-col min-h-0 bg-gray-50/40 dark:bg-gray-950/30"
        >
            <template x-if="activeConversation">
                <div class="flex flex-1 flex-col min-h-0">
                    <!-- Chat Header -->
                    <div class="flex items-center justify-between gap-3 border-b border-gray-200 bg-white px-4 py-3 sm:px-5 dark:border-gray-800 dark:bg-gray-900/70 shrink-0">
                        <div class="flex items-center gap-3 min-w-0">
                            <button type="button" @click="mobileThreadOpen = false"
                                class="lg:hidden inline-flex size-9 shrink-0 items-center justify-center rounded-xl border border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 cursor-pointer">
                                <svg class="size-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                            </button>
                            <div class="relative shrink-0">
                                <img :src="activeConversation.avatar" :alt="activeConversation.name"
                                    class="size-10 rounded-full object-cover border border-gray-200 dark:border-gray-700" />
                                <span :class="activeConversation.is_online ? 'bg-success-500' : 'bg-gray-300 dark:bg-gray-600'"
                                    class="absolute bottom-0 end-0 size-2.5 rounded-full ring-2 ring-white dark:ring-gray-900"></span>
                            </div>
                            <div class="min-w-0">
                                <h3 class="truncate text-sm font-bold text-gray-900 dark:text-white" x-text="activeConversation.name"></h3>
                                <p class="truncate text-[11px] text-gray-500 dark:text-gray-400">
                                    <span x-text="activeConversation.subtitle"></span>
                                    <span x-show="!activeConversation.is_group && activeConversation.is_online" class="text-success-600 dark:text-success-400 font-semibold"> &bull; Online</span>
                                </p>
                            </div>
                        </div>
                        <span class="hidden sm:inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-2.5 py-1 text-[10px] font-semibold text-gray-500 dark:bg-white/5 dark:text-gray-400">
                            <span class="size-1.5 rounded-full bg-success-500"></span>
                            <span>Sinkron Real-Time</span>
                        </span>
                    </div>

                    <!-- Message Stream -->
                    <div x-ref="messageBox" class="flex-1 overflow-y-auto custom-scrollbar px-4 py-4 sm:px-6 space-y-4">
                        <template x-if="loadingMessages">
                            <div class="py-12 text-center text-xs text-gray-400">Memuat percakapan...</div>
                        </template>

                        <template x-if="!loadingMessages && messages.length === 0">
                            <div class="py-14 text-center">
                                <div class="mx-auto mb-3 flex size-12 items-center justify-center rounded-2xl bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                                    <svg class="size-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                                </div>
                                <p class="text-sm font-bold text-gray-700 dark:text-gray-200">Mulai Percakapan</p>
                                <p class="mt-1 text-xs text-gray-400">Kirim pesan pertama atau lampiran foto/dokumen di bawah ini.</p>
                            </div>
                        </template>

                        <template x-for="(msg, idx) in messages" :key="msg.id">
                            <div>
                                <!-- Date Divider -->
                                <div x-show="idx === 0 || messages[idx - 1].date_label !== msg.date_label"
                                    class="my-3 flex items-center justify-center">
                                    <span x-text="msg.date_label"
                                        class="rounded-full bg-gray-200/80 px-3 py-0.5 text-[10px] font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-400"></span>
                                </div>

                                <!-- Bubble Row -->
                                <div :id="'chat-msg-' + msg.id"
                                    :class="[
                                        msg.is_mine ? 'justify-end' : 'justify-start',
                                        Number(highlightedMsgId) === Number(msg.id) ? 'rounded-2xl bg-warning-100/70 dark:bg-warning-500/15 ring-2 ring-warning-400/80 p-1.5 -mx-1.5 transition' : ''
                                    ]"
                                    class="group flex items-end gap-2">
                                    <img x-show="!msg.is_mine" :src="msg.sender_avatar" :alt="msg.sender_name"
                                        class="size-8 rounded-full object-cover border border-gray-200 shrink-0 dark:border-gray-700" />

                                    <button type="button" x-show="msg.is_mine" @click="startReply(msg)" title="Balas pesan ini"
                                        class="mb-6 inline-flex size-7 shrink-0 items-center justify-center rounded-full text-gray-400 opacity-75 sm:opacity-0 sm:group-hover:opacity-100 hover:bg-gray-200/70 hover:text-brand-600 dark:hover:bg-white/10 dark:hover:text-brand-400 transition cursor-pointer">
                                        <svg class="size-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a5 5 0 015 5v2M3 10l6 6m-6-6l6-6"/></svg>
                                    </button>

                                    <div :class="msg.is_mine ? 'items-end' : 'items-start'" class="flex flex-col max-w-[80%] sm:max-w-[68%]">
                                        <span x-show="!msg.is_mine && activeConversation.is_group" x-text="msg.sender_name"
                                            class="mb-1 ms-1 text-[11px] font-semibold text-gray-500 dark:text-gray-400"></span>

                                        <div :class="msg.is_mine
                                                ? 'bg-brand-500 text-white rounded-2xl rounded-ee-xs'
                                                : 'bg-white text-gray-800 border border-gray-200/80 dark:bg-gray-900 dark:border-gray-800 dark:text-white/90 rounded-2xl rounded-es-xs'"
                                            class="px-3.5 py-2.5 shadow-theme-xs space-y-2">

                                            <!-- Quoted Reply Block (click to jump to original message) -->
                                            <template x-if="msg.reply_to">
                                                <button type="button" @click="scrollToMessage(msg.reply_to.id)"
                                                    :class="msg.is_mine
                                                        ? 'bg-black/15 border-white/75 text-white/95 hover:bg-black/25'
                                                        : 'bg-gray-100 border-brand-500 text-gray-700 hover:bg-gray-200/80 dark:bg-white/10 dark:text-gray-200 dark:hover:bg-white/15'"
                                                    class="block w-full rounded-xl border-s-[3px] px-2.5 py-1.5 text-start transition cursor-pointer">
                                                    <div class="truncate text-[10px] font-extrabold"
                                                        :class="msg.is_mine ? 'text-warning-200' : 'text-brand-600 dark:text-brand-400'"
                                                        x-text="msg.reply_to.sender_name"></div>
                                                    <div class="mt-0.5 line-clamp-2 text-[11px] opacity-90"
                                                        x-text="msg.reply_to.body || (msg.reply_to.is_image ? '📷 Foto' : (msg.reply_to.attachment_name ? ('📎 ' + msg.reply_to.attachment_name) : 'Pesan'))"></div>
                                                </button>
                                            </template>

                                            <template x-if="msg.attachment_url && msg.is_image">
                                                <a :href="msg.attachment_url" target="_blank" class="block overflow-hidden rounded-xl">
                                                    <img :src="msg.attachment_url" :alt="msg.attachment_name || 'Lampiran'"
                                                        class="max-h-60 w-auto rounded-xl object-cover" loading="lazy" />
                                                </a>
                                            </template>

                                            <template x-if="msg.attachment_url && !msg.is_image">
                                                <a :href="msg.attachment_url" target="_blank"
                                                    :class="msg.is_mine ? 'bg-white/15 text-white hover:bg-white/25' : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-white/10 dark:text-gray-200'"
                                                    class="flex items-center gap-2 rounded-xl px-3 py-2 text-xs font-semibold transition no-underline">
                                                    <svg class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                                    <span class="truncate max-w-[200px]" x-text="msg.attachment_name || 'Unduh Dokumen'"></span>
                                                </a>
                                            </template>

                                            <p x-show="msg.body" x-text="msg.body"
                                                class="whitespace-pre-wrap break-words text-xs sm:text-sm leading-relaxed"></p>
                                        </div>

                                        <div class="mt-1 flex items-center gap-2 px-1">
                                            <span x-text="msg.time" class="text-[10px] text-gray-400"></span>
                                            <button type="button" @click="startReply(msg)"
                                                class="text-[10px] font-semibold text-gray-400 hover:text-brand-600 dark:hover:text-brand-400 cursor-pointer">
                                                Balas
                                            </button>
                                        </div>
                                    </div>

                                    <button type="button" x-show="!msg.is_mine" @click="startReply(msg)" title="Balas pesan ini"
                                        class="mb-6 inline-flex size-7 shrink-0 items-center justify-center rounded-full text-gray-400 opacity-75 sm:opacity-0 sm:group-hover:opacity-100 hover:bg-gray-200/70 hover:text-brand-600 dark:hover:bg-white/10 dark:hover:text-brand-400 transition cursor-pointer">
                                        <svg class="size-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a5 5 0 015 5v2M3 10l6 6m-6-6l6-6"/></svg>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Message Composer -->
                    <form @submit.prevent="sendMessage()" class="sticky bottom-0 z-10 border-t border-gray-200 bg-white p-2.5 sm:p-4 dark:border-gray-800 dark:bg-gray-900 shrink-0">
                        <!-- Reply Preview Bar -->
                        <div x-show="replyingTo" x-cloak
                            class="mb-2 flex items-center justify-between gap-2 rounded-xl border border-brand-200 border-s-[3px] border-s-brand-500 bg-brand-50/70 px-3 py-2 dark:border-brand-500/30 dark:border-s-brand-400 dark:bg-brand-500/10">
                            <div class="min-w-0 flex-1">
                                <div class="text-[11px] font-bold text-brand-700 dark:text-brand-300"
                                    x-text="replyingTo ? ('Membalas ' + (replyingTo.is_mine ? 'Anda' : replyingTo.sender_name)) : ''"></div>
                                <div class="truncate text-xs text-gray-600 dark:text-gray-300"
                                    x-text="replyingTo ? (replyingTo.body || (replyingTo.is_image ? '📷 Foto' : (replyingTo.attachment_name ? ('📎 ' + replyingTo.attachment_name) : 'Pesan'))) : ''"></div>
                            </div>
                            <button type="button" @click="cancelReply()" title="Batal balas"
                                class="inline-flex size-6 shrink-0 items-center justify-center rounded-full text-gray-500 hover:bg-gray-200/70 hover:text-error-600 dark:text-gray-300 dark:hover:bg-white/10 cursor-pointer">&times;</button>
                        </div>
                        <div x-show="selectedFileName" x-cloak
                            class="mb-2 flex items-center justify-between gap-2 rounded-xl border border-brand-200 bg-brand-50/70 px-3 py-1.5 text-xs text-brand-700 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-300">
                            <span class="truncate font-semibold" x-text="'Lampiran: ' + selectedFileName"></span>
                            <button type="button" @click="clearAttachment()" class="font-bold hover:text-error-600 cursor-pointer">&times;</button>
                        </div>
                        <div x-show="sendError" x-cloak x-text="sendError"
                            class="mb-2 rounded-xl bg-error-50 px-3 py-1.5 text-xs font-semibold text-error-700 dark:bg-error-500/15 dark:text-error-300"></div>

                        <div class="flex items-center gap-2 sm:gap-3">
                            <label title="Lampirkan Foto / PDF (maks 5 MB)"
                                class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl border border-gray-200 text-gray-500 hover:bg-gray-50 hover:text-brand-600 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-white/5 cursor-pointer transition">
                                <input type="file" x-ref="fileInput" @change="onFilePick($event)"
                                    accept="image/*,.pdf,.doc,.docx,.xls,.xlsx" class="hidden" />
                                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                                </svg>
                            </label>

                            <input type="text" x-ref="composerInput" x-model="draftBody" placeholder="Ketik pesan Anda..."
                                class="h-10 flex-1 rounded-xl border border-gray-200 bg-gray-50/70 px-3.5 text-xs sm:text-sm text-gray-800 placeholder:text-gray-400 focus:border-brand-500 focus:bg-white focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white" />

                            <button type="submit" :disabled="sending || (!draftBody.trim() && !selectedFile)"
                                class="inline-flex h-10 items-center justify-center gap-1.5 rounded-xl bg-brand-500 px-4 text-xs sm:text-sm font-semibold text-white hover:bg-brand-600 disabled:opacity-50 transition cursor-pointer shrink-0">
                                <span x-text="sending ? '...' : 'Kirim'"></span>
                                <svg class="size-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                                </svg>
                            </button>
                        </div>
                    </form>
                </div>
            </template>

            <template x-if="!activeConversation">
                <div class="flex flex-1 flex-col items-center justify-center p-8 text-center">
                    <div class="mb-4 flex size-16 items-center justify-center rounded-2xl bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                        <svg class="size-8" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                    </div>
                    <h3 class="text-base font-bold text-gray-800 dark:text-white">Pilih Percakapan atau Mulai Chat Baru</h3>
                    <p class="mt-1 max-w-sm text-xs text-gray-500 dark:text-gray-400">
                        Pilih grup kelas, grup GTK, atau tekan tombol <strong>Chat Baru</strong> untuk mengirim pesan pribadi.
                    </p>
                </div>
            </template>
        </section>
    </div>

    <!-- Modal: Mulai Chat Baru -->
    <div x-cloak x-show="newChatModal" @keydown.escape.window="newChatModal = false"
        class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="newChatModal = false"></div>
        <div class="relative z-10 w-full max-w-md rounded-2xl bg-white p-5 shadow-2xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-gray-800">
                <h3 class="text-sm font-bold text-gray-800 dark:text-white">Mulai Percakapan Baru</h3>
                <button type="button" @click="newChatModal = false" class="text-gray-400 hover:text-gray-700 dark:hover:text-white cursor-pointer">&times;</button>
            </div>
            <div class="mt-3 space-y-2.5">
                @if(!auth()->user()->isSiswa())
                <div class="flex flex-wrap items-center gap-1.5">
                    <button type="button" @click="setContactScope('all')"
                        :class="contactScope === 'all' ? 'bg-brand-500 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300'"
                        class="rounded-lg px-2.5 py-1 text-[11px] font-semibold transition cursor-pointer">Semua</button>
                    @if(!empty($scopeMeta['is_wali_kelas']))
                    <button type="button" @click="setContactScope('wali_kelas')"
                        :class="contactScope === 'wali_kelas' ? 'bg-brand-500 text-white' : 'bg-brand-50 text-brand-700 hover:bg-brand-100 dark:bg-brand-500/15 dark:text-brand-300'"
                        class="rounded-lg px-2.5 py-1 text-[11px] font-semibold transition cursor-pointer">
                        Siswa Kelas Saya ({{ $scopeMeta['wali_kelas_count'] ?? 0 }})
                    </button>
                    @endif
                    @if(!empty($scopeMeta['is_guru_wali']))
                    <button type="button" @click="setContactScope('guru_wali')"
                        :class="contactScope === 'guru_wali' ? 'bg-success-600 text-white' : 'bg-success-50 text-success-700 hover:bg-success-100 dark:bg-success-500/15 dark:text-success-300'"
                        class="rounded-lg px-2.5 py-1 text-[11px] font-semibold transition cursor-pointer">
                        Siswa Bimbingan Guru Wali ({{ $scopeMeta['guru_wali_count'] ?? 0 }})
                    </button>
                    @endif
                    <button type="button" @click="setContactScope('gtk')"
                        :class="contactScope === 'gtk' ? 'bg-brand-500 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300'"
                        class="rounded-lg px-2.5 py-1 text-[11px] font-semibold transition cursor-pointer">GTK &amp; Admin</button>
                </div>
                @endif
                <input type="text" x-model="contactQuery" @input.debounce.300ms="searchContacts()"
                    placeholder="Cari nama GTK, Wali Kelas, Guru Wali, Guru BK, atau Siswa..."
                    class="h-10 w-full rounded-xl border border-gray-200 bg-gray-50 px-3.5 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
            </div>
            <div class="mt-3 max-h-72 overflow-y-auto custom-scrollbar space-y-1">
                <template x-for="ct in contacts" :key="ct.id">
                    <button type="button" @click="startDirectChat(ct.id)"
                        class="w-full flex items-center gap-3 rounded-xl p-2.5 text-start hover:bg-brand-50/70 dark:hover:bg-white/5 transition cursor-pointer">
                        <div class="relative shrink-0">
                            <img :src="ct.avatar" :alt="ct.name" class="size-10 rounded-full object-cover border border-gray-200 dark:border-gray-700" />
                            <span :class="ct.is_online ? 'bg-success-500' : 'bg-gray-300 dark:bg-gray-600'"
                                class="absolute bottom-0 end-0 size-2.5 rounded-full ring-2 ring-white dark:ring-gray-900"></span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5">
                                <span class="truncate text-xs font-bold text-gray-800 dark:text-white" x-text="ct.name"></span>
                                <span x-show="ct.is_online" class="shrink-0 rounded-full bg-success-50 px-1.5 py-0.5 text-[9px] font-bold text-success-700 dark:bg-success-500/15 dark:text-success-400">Online</span>
                            </div>
                            <div class="truncate text-[11px] text-gray-500 dark:text-gray-400" x-text="ct.subtitle"></div>
                        </div>
                        <span class="rounded-lg bg-brand-50 px-2.5 py-1 text-[10px] font-bold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">Chat</span>
                    </button>
                </template>
                <div x-show="contacts.length === 0" class="py-8 text-center text-xs text-gray-400">
                    Kontak tidak ditemukan.
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Daftar Lengkap Akun Online -->
    <div x-cloak x-show="onlineModal" @keydown.escape.window="onlineModal = false"
        class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="onlineModal = false"></div>
        <div class="relative z-10 w-full max-w-md rounded-2xl bg-white p-5 shadow-2xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-gray-800">
                <div class="flex items-center gap-2">
                    <span class="size-2.5 rounded-full bg-success-500"></span>
                    <h3 class="text-sm font-bold text-gray-800 dark:text-white">
                        Akun Sedang Online (<span x-text="onlineUsers.length"></span>)
                    </h3>
                </div>
                <button type="button" @click="onlineModal = false" class="text-gray-400 hover:text-gray-700 dark:hover:text-white cursor-pointer">&times;</button>
            </div>
            <div class="mt-3 max-h-80 overflow-y-auto custom-scrollbar space-y-1">
                <template x-for="ou in onlineUsers" :key="'om-' + ou.id">
                    <button type="button" @click="onlineModal = false; startDirectChat(ou.id)"
                        class="w-full flex items-center gap-3 rounded-xl p-2.5 text-start hover:bg-brand-50/70 dark:hover:bg-white/5 transition cursor-pointer">
                        <div class="relative shrink-0">
                            <img :src="ou.avatar" :alt="ou.name" class="size-10 rounded-full object-cover border border-gray-200 dark:border-gray-700" />
                            <span class="absolute bottom-0 end-0 size-2.5 rounded-full bg-success-500 ring-2 ring-white dark:ring-gray-900"></span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-xs font-bold text-gray-800 dark:text-white" x-text="ou.name"></div>
                            <div class="truncate text-[11px] text-gray-500 dark:text-gray-400" x-text="ou.subtitle"></div>
                        </div>
                        <span class="rounded-lg bg-success-50 px-2.5 py-1 text-[10px] font-bold text-success-700 dark:bg-success-500/15 dark:text-success-400">Chat</span>
                    </button>
                </template>
                <div x-show="onlineUsers.length === 0" class="py-8 text-center text-xs text-gray-400">
                    Belum ada pengguna lain yang sedang online.
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function tailAdminChat(cfg) {
    const myId = Number(cfg.currentUserId || 0);
    const excludeSelf = (arr) => (arr || []).filter(u => Number(u.id || 0) !== myId);
    return {
        currentUserId: myId,
        conversations: cfg.initialConversations || [],
        contacts: excludeSelf(cfg.initialContacts),
        onlineUsers: excludeSelf(cfg.initialOnlineUsers),
        activeId: Number(cfg.initialActiveId || 0),
        messages: cfg.initialMessages || [],
        replyingTo: null,
        highlightedMsgId: null,
        searchConv: '',
        convTab: 'all',
        contactQuery: '',
        contactScope: 'all',
        newChatModal: false,
        onlineModal: false,
        mobileThreadOpen: Number(cfg.initialActiveId || 0) > 0 && (Boolean(cfg.openedViaQuery) || window.location.search.includes('c=') || window.location.search.includes('u=')),
        loadingMessages: false,
        draftBody: '',
        selectedFile: null,
        selectedFileName: '',
        sending: false,
        sendError: '',
        pollTimer: null,
        convTimer: null,

        get filteredConversations() {
            const q = this.searchConv.trim().toLowerCase();
            return this.conversations.filter(c => {
                if (this.convTab === 'group' && !c.is_group) return false;
                if (this.convTab === 'direct' && c.is_group) return false;
                if (!q) return true;
                return (c.name || '').toLowerCase().includes(q) || (c.subtitle || '').toLowerCase().includes(q);
            });
        },
        get activeConversation() {
            return this.conversations.find(c => Number(c.id) === Number(this.activeId)) || null;
        },
        get totalUnread() {
            return this.conversations.reduce((sum, c) => sum + Number(c.unread_count || 0), 0);
        },
        init() {
            this.scrollToBottom();
            this.pollTimer = setInterval(() => {
                if (document.visibilityState === 'visible' && this.activeId > 0) {
                    this.pollNewMessages();
                }
            }, 3500);
            this.convTimer = setInterval(() => {
                if (document.visibilityState === 'visible') {
                    this.refreshConversations();
                }
            }, 8000);
        },
        scrollToBottom() {
            this.$nextTick(() => {
                const box = this.$refs.messageBox;
                if (box) box.scrollTop = box.scrollHeight;
            });
        },
        async selectConversation(id) {
            this.activeId = Number(id);
            this.mobileThreadOpen = true;
            this.loadingMessages = true;
            this.replyingTo = null;
            this.sendError = '';
            try {
                const r = await fetch(`${cfg.urls.messagesBase}/${id}/messages`, { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
                if (r.ok) {
                    const data = await r.json();
                    this.messages = data.messages || [];
                    const conv = this.conversations.find(c => Number(c.id) === Number(id));
                    if (conv) conv.unread_count = 0;
                    this.scrollToBottom();
                    this.refreshConversations();
                }
            } catch (_) {}
            this.loadingMessages = false;
        },
        async pollNewMessages() {
            const lastId = this.messages.length ? this.messages[this.messages.length - 1].id : 0;
            try {
                const r = await fetch(`${cfg.urls.messagesBase}/${this.activeId}/messages?after_id=${lastId}`, { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
                if (!r.ok) return;
                const data = await r.json();
                const incoming = data.messages || [];
                if (incoming.length > 0) {
                    const existingIds = new Set(this.messages.map(m => m.id));
                    incoming.forEach(m => { if (!existingIds.has(m.id)) this.messages.push(m); });
                    this.scrollToBottom();
                    this.refreshConversations();
                }
            } catch (_) {}
        },
        async refreshConversations() {
            try {
                const r = await fetch(cfg.urls.conversations, { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
                if (r.ok) {
                    const data = await r.json();
                    this.conversations = data.conversations || [];
                    if (Array.isArray(data.online_users)) {
                        this.onlineUsers = excludeSelf(data.online_users);
                    }
                }
            } catch (_) {}
        },
        openNewChatModal() {
            this.newChatModal = true;
            this.searchContacts();
        },
        setContactScope(scope) {
            this.contactScope = scope;
            this.searchContacts();
        },
        async searchContacts() {
            try {
                const r = await fetch(`${cfg.urls.contacts}?q=${encodeURIComponent(this.contactQuery)}&scope=${encodeURIComponent(this.contactScope)}`, { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
                if (r.ok) {
                    const data = await r.json();
                    this.contacts = excludeSelf(data.contacts);
                }
            } catch (_) {}
        },
        startReply(msg) {
            if (!msg || !msg.id) return;
            this.replyingTo = {
                id: msg.id,
                sender_name: msg.sender_name || 'Pengguna',
                is_mine: Boolean(msg.is_mine),
                body: msg.body || '',
                attachment_name: msg.attachment_name || '',
                is_image: Boolean(msg.is_image),
            };
            this.$nextTick(() => {
                if (this.$refs.composerInput) this.$refs.composerInput.focus();
            });
        },
        cancelReply() {
            this.replyingTo = null;
        },
        scrollToMessage(msgId) {
            const el = document.getElementById('chat-msg-' + msgId);
            if (!el) return;
            el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            this.highlightedMsgId = Number(msgId);
            setTimeout(() => {
                if (Number(this.highlightedMsgId) === Number(msgId)) {
                    this.highlightedMsgId = null;
                }
            }, 1800);
        },
        async startDirectChat(userId) {
            if (Number(userId) === Number(this.currentUserId)) return;
            try {
                const r = await fetch(cfg.urls.direct, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': cfg.csrfToken
                    },
                    body: JSON.stringify({ user_id: userId })
                });
                if (r.ok) {
                    const data = await r.json();
                    this.conversations = data.conversations || this.conversations;
                    this.activeId = Number(data.conversation_id);
                    this.messages = data.messages || [];
                    this.newChatModal = false;
                    this.mobileThreadOpen = true;
                    this.scrollToBottom();
                }
            } catch (_) {}
        },
        onFilePick(ev) {
            const f = ev.target.files && ev.target.files[0] ? ev.target.files[0] : null;
            this.selectedFile = f;
            this.selectedFileName = f ? f.name : '';
            this.sendError = '';
        },
        clearAttachment() {
            this.selectedFile = null;
            this.selectedFileName = '';
            if (this.$refs.fileInput) this.$refs.fileInput.value = '';
        },
        async sendMessage() {
            if (!this.activeId || this.sending) return;
            if (!this.draftBody.trim() && !this.selectedFile) return;

            this.sending = true;
            this.sendError = '';
            try {
                const fd = new FormData();
                if (this.draftBody.trim()) fd.append('body', this.draftBody.trim());
                if (this.selectedFile) fd.append('attachment', this.selectedFile);
                if (this.replyingTo && this.replyingTo.id) fd.append('reply_to_id', String(this.replyingTo.id));

                const r = await fetch(`${cfg.urls.sendBase}/${this.activeId}/send`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': cfg.csrfToken
                    },
                    body: fd
                });
                const data = await r.json();
                if (!r.ok) {
                    this.sendError = data.message || 'Gagal mengirim pesan.';
                } else {
                    if (data.message && !this.messages.some(m => m.id === data.message.id)) {
                        this.messages.push(data.message);
                    }
                    if (data.conversations) this.conversations = data.conversations;
                    this.draftBody = '';
                    this.replyingTo = null;
                    this.clearAttachment();
                    this.scrollToBottom();
                }
            } catch (_) {
                this.sendError = 'Koneksi gagal. Silakan coba lagi.';
            }
            this.sending = false;
        }
    };
}
</script>
@endpush
