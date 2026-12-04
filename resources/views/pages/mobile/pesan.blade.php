@extends('layouts.mobile-app')

@section('mobile_content')
@php $isChatOn = ($chatEnabled ?? is_chat_enabled()); @endphp
<div x-data="{ subTab: '{{ $isChatOn && (($chatUnread ?? 0) > 0 || !empty($chatConversations)) ? 'chat' : 'notif' }}' }">
    <header class="mobile-school-header sticky top-0 z-20 px-4 sm:px-6 pt-4 pb-3.5 text-white shadow-theme-xs">
        <div class="mx-auto max-w-3xl">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-extrabold tracking-tight">{{ $isChatOn ? 'Pesan & Chat' : 'Notifikasi Sekolah' }}</h1>
                    <p class="mt-0.5 text-xs text-warning-200/90">{{ $isChatOn ? 'Chat internal sekolah & pengingat notifikasi' : 'Pengingat & pemberitahuan resmi sekolah' }}</p>
                </div>
                @if($isChatOn)
                <a href="{{ route('chat.index') }}" data-no-spa
                   class="inline-flex items-center gap-1.5 rounded-xl bg-warning-400 px-3 py-1.5 text-xs font-extrabold text-[#071b4d] shadow-xs active:scale-95 transition">
                    <span>+ Chat Baru</span>
                </a>
                @endif
            </div>

            @if($isChatOn)
            <div class="mt-3 grid grid-cols-2 gap-1.5 rounded-xl bg-white/10 p-1">
                <button type="button" @click="subTab = 'chat'"
                    :class="subTab === 'chat' ? 'bg-white text-[#071b4d] shadow-xs' : 'text-white/85 hover:bg-white/10'"
                    class="flex items-center justify-center gap-1.5 rounded-lg py-1.5 text-xs font-extrabold transition cursor-pointer">
                    <span>Chat Sekolah</span>
                    @if(($chatUnread ?? 0) > 0)
                        <span class="rounded-full bg-error-500 px-1.5 py-0.5 text-[10px] font-bold text-white">{{ $chatUnread }}</span>
                    @endif
                </button>
                <button type="button" @click="subTab = 'notif'"
                    :class="subTab === 'notif' ? 'bg-white text-[#071b4d] shadow-xs' : 'text-white/85 hover:bg-white/10'"
                    class="flex items-center justify-center gap-1.5 rounded-lg py-1.5 text-xs font-extrabold transition cursor-pointer">
                    <span>Notifikasi</span>
                    @if(!empty($notifications))
                        <span class="rounded-full bg-warning-400 px-1.5 py-0.5 text-[10px] font-extrabold text-[#071b4d]">{{ count($notifications) }}</span>
                    @endif
                </button>
            </div>
            @endif
        </div>
    </header>

    <main class="mx-auto max-w-3xl px-4 sm:px-6 py-4 space-y-3 mobile-fade-up">
        {{-- Sub-tab 1: TailAdmin Chat List --}}
        <div x-show="subTab === 'chat'" class="space-y-2.5">
            {{-- Real-Time Online Accounts Strip --}}
            <div class="mobile-surface-card rounded-2xl p-3.5">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-1.5">
                        <span class="relative flex size-2">
                            @if(!empty($onlineUsers))
                                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-success-400 opacity-75"></span>
                            @endif
                            <span class="relative inline-flex size-2 rounded-full {{ !empty($onlineUsers) ? 'bg-success-500' : 'bg-gray-300 dark:bg-gray-600' }}"></span>
                        </span>
                        <span class="text-[11px] font-extrabold uppercase tracking-wider text-brand-900 dark:text-warning-300">
                            Sedang Online ({{ count($onlineUsers ?? []) }})
                        </span>
                    </div>
                    <a href="{{ route('chat.index') }}" data-no-spa class="text-[11px] font-bold text-brand-700 dark:text-warning-300 no-underline">Ruang Chat &rarr;</a>
                </div>
                @if(!empty($onlineUsers))
                    <div class="mt-2.5 flex items-start gap-3 overflow-x-auto no-scrollbar pb-0.5">
                        @foreach($onlineUsers as $ou)
                            @if((int) ($ou['id'] ?? 0) === (int) auth()->id()) @continue @endif
                            <a href="{{ route('chat.index', ['u' => $ou['id']]) }}" data-no-spa
                               class="flex w-14 shrink-0 flex-col items-center text-center no-underline active:scale-95 transition">
                                <div class="relative">
                                    <img src="{{ $ou['avatar'] }}" alt="{{ $ou['name'] }}"
                                         class="size-11 rounded-full object-cover ring-2 ring-success-500/80 bg-gray-100 dark:bg-gray-800">
                                    <span class="absolute bottom-0 end-0 size-2.5 rounded-full bg-success-500 ring-2 ring-white dark:ring-gray-900"></span>
                                </div>
                                <span class="mt-1 w-full truncate text-[10px] font-bold text-gray-800 dark:text-gray-200">{{ explode(' ', trim($ou['name']))[0] }}</span>
                            </a>
                        @endforeach
                    </div>
                @else
                    <p class="mt-1.5 text-[11px] text-gray-400 dark:text-gray-500">Belum ada pengguna lain yang online saat ini.</p>
                @endif
            </div>

            @forelse(($chatConversations ?? []) as $conv)
                <a href="{{ route('chat.index', ['c' => $conv['id']]) }}" data-no-spa
                   class="mobile-surface-card flex items-center gap-3 rounded-2xl p-3.5 hover:shadow-theme-sm transition active:scale-[0.99] no-underline">
                    <div class="relative shrink-0">
                        <img src="{{ $conv['avatar'] }}" alt="{{ $conv['name'] }}"
                             class="size-12 rounded-full object-cover border border-gray-200 dark:border-gray-700">
                        <span class="absolute bottom-0 end-0 size-3 rounded-full ring-2 ring-white dark:ring-gray-900 {{ !empty($conv['is_online']) ? 'bg-success-500' : 'bg-gray-300 dark:bg-gray-600' }}"></span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="truncate text-sm font-extrabold text-gray-900 dark:text-white">{{ $conv['name'] }}</h3>
                            <span class="shrink-0 text-[10px] font-semibold text-gray-400">{{ $conv['last_time'] }}</span>
                        </div>
                        <p class="text-[11px] font-medium text-brand-700 dark:text-warning-300 truncate">{{ $conv['subtitle'] }}</p>
                        <div class="mt-0.5 flex items-center justify-between gap-2">
                            <p class="truncate text-xs text-gray-500 dark:text-gray-400">{{ $conv['last_message'] }}</p>
                            @if(($conv['unread_count'] ?? 0) > 0)
                                <span class="shrink-0 inline-flex min-w-5 h-5 items-center justify-center rounded-full bg-brand-600 px-1.5 text-[10px] font-extrabold text-white">
                                    {{ $conv['unread_count'] > 99 ? '99+' : $conv['unread_count'] }}
                                </span>
                            @endif
                        </div>
                    </div>
                </a>
            @empty
                <x-mobile.empty-state
                    icon="bell"
                    title="Belum Ada Percakapan"
                    description="Mulai chat dengan Wali Kelas, Guru, BK, Admin, atau Grup Kelas Anda."
                    ctaLabel="Buka Ruang Chat"
                    :ctaHref="route('chat.index')" />
            @endforelse

            <div class="pt-1">
                <a href="{{ route('chat.index') }}" data-no-spa
                   class="flex w-full items-center justify-center gap-2 rounded-2xl border border-brand-200 bg-brand-50/70 py-3 text-xs font-extrabold text-brand-800 hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-300 transition no-underline">
                    <span>Buka Ruang Chat Penuh &amp; Cari Kontak &rarr;</span>
                </a>
            </div>
        </div>

        {{-- Sub-tab 2: System Notifications --}}
        <div x-show="subTab === 'notif'" x-cloak class="space-y-3">
            @forelse($notifications as $item)
                @php
                    $badgeTone = match ($item['tone'] ?? 'blue') {
                        'rose' => 'bg-error-100 text-error-700 dark:bg-error-500/15 dark:text-error-300',
                        'amber' => 'mobile-gold-badge',
                        default => 'bg-brand-100 text-brand-800 dark:bg-brand-500/15 dark:text-brand-300',
                    };
                    $borderAccent = match ($item['tone'] ?? 'blue') {
                        'rose' => 'bg-error-500',
                        'amber' => 'bg-warning-500',
                        default => 'bg-brand-800',
                    };
                @endphp
                <a href="{{ $item['url'] }}"
                   class="mobile-surface-card relative block overflow-hidden rounded-2xl p-4 ps-5 hover:shadow-theme-sm transition active:scale-[0.99]">
                    <span class="absolute inset-y-0 start-0 w-1 {{ $borderAccent }}"></span>
                    <div class="flex items-center justify-between gap-2">
                        <span class="rounded-full px-2.5 py-0.5 text-[10px] font-extrabold {{ $badgeTone }}">
                            {{ $item['category'] }}
                        </span>
                        <span class="text-[11px] font-semibold text-gray-400">{{ $item['time'] }}</span>
                    </div>
                    <h3 class="mt-2 text-sm font-extrabold text-gray-900 dark:text-white leading-snug">{{ $item['title'] }}</h3>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400 leading-relaxed">{{ $item['body'] }}</p>
                </a>
            @empty
                <x-mobile.empty-state
                    icon="bell"
                    title="Semua Sudah Terbaca"
                    description="Belum ada pengingat jadwal, absensi, atau pengumuman baru saat ini."
                    ctaLabel="Lihat Informasi Sekolah"
                    :ctaHref="route('mobile.informasi')" />
            @endforelse
        </div>
    </main>
</div>
@endsection
