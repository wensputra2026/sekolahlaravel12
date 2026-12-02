@props([
    'icon' => 'box',
    'title' => 'Belum Ada Data',
    'description' => 'Data untuk tampilan ini belum tersedia atau belum ditambahkan ke dalam sistem.',
    'actionText' => null,
    'actionUrl' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center p-8 text-center sm:p-12']) }}>
    <div class="flex size-14 items-center justify-center rounded-2xl bg-gray-100 text-gray-400 dark:bg-gray-800 dark:text-gray-500 mb-3.5 shadow-inner">
        @if($icon === 'history')
            <x-svg.history class="size-7" />
        @elseif($icon === 'users')
            <x-svg.users class="size-7" />
        @elseif($icon === 'calendar')
            <x-svg.calendar class="size-7" />
        @elseif($icon === 'book')
            <x-svg.book class="size-7" />
        @elseif($icon === 'download')
            <x-svg.download class="size-7" />
        @else
            <x-svg.box class="size-7" />
        @endif
    </div>
    <h4 class="text-sm sm:text-base font-bold text-gray-800 dark:text-white">
        {{ $title }}
    </h4>
    <p class="mt-1 max-w-sm text-xs sm:text-sm text-gray-500 dark:text-gray-400">
        {{ $description }}
    </p>

    @if($actionText && $actionUrl)
        <div class="mt-5">
            <a href="{{ $actionUrl }}" class="inline-flex h-9 items-center justify-center gap-2 rounded-xl bg-brand-500 px-4 text-xs font-semibold text-white shadow-theme-xs hover:bg-brand-600 transition-all no-underline">
                <x-svg.plus class="size-3.5" />
                <span>{{ $actionText }}</span>
            </a>
        </div>
    @endif
</div>
