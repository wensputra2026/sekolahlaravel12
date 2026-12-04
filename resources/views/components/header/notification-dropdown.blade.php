@php
    $notifications = auth()->check()
        ? app(\App\Services\PortalNotificationService::class)->forCurrentUser()
        : [];
    $unreadCount = collect($notifications)->where('is_read', false)->count();
    $viewAllUrl = route('notifications.index');
@endphp

<div class="contents" x-data="{ notifying: {{ $unreadCount > 0 ? 'true' : 'false' }} }">
    <x-ui.dropdown-menu>
        <x-ui.dropdown-menu.trigger as-child>
            <x-ui.button variant="outline" size="icon" class="relative size-9 sm:size-10 cursor-pointer shrink-0" aria-label="Notifikasi" x-on:click.capture="notifying = false">
                @if($unreadCount > 0)
                    <span x-bind:class="notifying ? 'flex' : 'hidden'" class="absolute end-0 -top-0.5 z-10 h-2.5 w-2.5 translate-x-1/2 rounded-full bg-orange-400 rtl:-translate-x-1/2">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-orange-400 opacity-75"></span>
                    </span>
                @endif
                <x-svg.bell class="size-auto!" />
            </x-ui.button>
        </x-ui.dropdown-menu.trigger>

        <x-ui.dropdown-menu.content align="end" :side-offset="12" class="w-87.5 overflow-hidden p-3 sm:w-96 dark:bg-[#1E2635]">
            <div class="flex items-center justify-between pb-3">
                <div class="flex items-center gap-2">
                    <h5 class="text-sm font-bold text-gray-800 dark:text-gray-200">Pemberitahuan</h5>
                    @if($unreadCount > 0)
                        <span class="rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-bold text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">{{ $unreadCount }} Baru</span>
                    @endif
                </div>
                <div class="flex items-center gap-1">
                    @if($unreadCount > 0)
                        <form action="{{ route('notifications.mark_all_read') }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="rounded-lg px-2 py-1 text-[10px] font-semibold text-brand-600 hover:bg-brand-50 dark:text-brand-400 dark:hover:bg-brand-500/15 cursor-pointer">
                                Tandai dibaca
                            </button>
                        </form>
                    @endif
                    <x-ui.button variant="ghost" size="icon-xs" aria-label="Tutup notifikasi" x-on:click="close()">
                        <x-svg.x class="size-4" />
                    </x-ui.button>
                </div>
            </div>

            <x-ui.dropdown-menu.separator class="my-0" />

            <div class="max-h-88 overflow-y-auto overflow-x-hidden custom-scrollbar py-1">
                <div class="flex flex-col gap-1 pe-1">
                    @forelse ($notifications as $item)
                        <a href="{{ $item['url'] }}" class="flex items-start gap-3 rounded-xl p-2.5 hover:bg-gray-100 dark:hover:bg-white/5 transition no-underline {{ !empty($item['is_read']) ? 'opacity-65' : 'bg-brand-50/30 dark:bg-brand-500/5' }}">
                            <span class="mt-0.5 inline-flex shrink-0 items-center rounded-lg px-2 py-1 text-[10px] font-bold {{ $item['badge'] }}">
                                {{ $item['tag'] }}
                            </span>
                            <span class="block flex-1 text-start min-w-0">
                                <span class="flex items-center gap-1.5 text-xs font-bold text-gray-800 dark:text-white/90">
                                    @if(empty($item['is_read']))
                                        <span class="size-1.5 rounded-full bg-brand-500 shrink-0"></span>
                                    @endif
                                    <span class="truncate">{{ $item['title'] }}</span>
                                </span>
                                <span class="mt-0.5 block text-[11px] text-gray-500 dark:text-gray-400 line-clamp-2">{{ $item['desc'] }}</span>
                            </span>
                        </a>
                    @empty
                        <div class="py-10 text-center text-xs text-gray-400">
                            Semua sudah tertangani. Tidak ada pemberitahuan tertunda.
                        </div>
                    @endforelse
                </div>
            </div>

            <x-ui.button as="a" href="{{ $viewAllUrl }}" variant="outline" size="default" class="mt-2.5 w-full text-xs" x-on:click="close()">
                Lihat Semua Pemberitahuan
            </x-ui.button>
        </x-ui.dropdown-menu.content>
    </x-ui.dropdown-menu>
</div>
