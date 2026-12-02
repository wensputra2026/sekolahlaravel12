@extends('layouts.mobile-app')

@section('mobile_content')
    {{-- Royal Blue Back App Bar --}}
    <header class="mobile-school-header sticky top-0 z-20 px-4 sm:px-6 py-4 text-white shadow-theme-xs">
        <div class="mx-auto max-w-4xl flex items-center gap-3">
            <a href="{{ route('mobile.home') }}"
               aria-label="Kembali"
               class="flex size-9 items-center justify-center rounded-xl bg-white/15 hover:bg-white/25 transition">
                <svg class="size-5 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
            </a>
            <h1 class="text-base sm:text-lg font-extrabold tracking-tight">{{ $menuTitle }}</h1>
        </div>
    </header>

    <main class="mx-auto max-w-4xl px-4 sm:px-6 py-5 space-y-6">
        @foreach($menuSections as $section)
            <section class="space-y-3">
                <h2 class="px-1 text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    {{ $section['heading'] }}
                </h2>
                <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-5 gap-3 sm:gap-4">
                    @foreach($section['items'] as $item)
                        <a href="{{ $item['href'] }}"
                           class="group flex flex-col items-center justify-center gap-2 rounded-2xl border border-gray-100 bg-white px-2 py-4 text-center shadow-theme-xs hover:shadow-theme-sm transition active:scale-95 dark:border-gray-800 dark:bg-gray-900">
                            <x-mobile.menu-icon :icon="$item['icon']" :tone="$item['tone']" />
                            <span class="text-[11.5px] font-bold text-gray-800 dark:text-gray-100 leading-tight line-clamp-2">
                                {{ $item['label'] }}
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endforeach
    </main>
@endsection
