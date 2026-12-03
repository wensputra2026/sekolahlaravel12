@php
    $publicSite = $publicSite ?? app(\App\Services\PublicSiteData::class)->globalData();
    $settings = data_get($publicSite, 'settings', []);
    $school = data_get($publicSite, 'school', []);
    $schoolName = data_get($school, 'nama_sekolah', data_get($settings, 'site_name', 'SMA Negeri Benlutu'));
    $schoolMotto = trim((string) (data_get($school, 'motto') ?: data_get($school, 'tagline') ?: 'Ilmu Untuk Masa Depanku'));
    $schoolAddress = data_get($school, 'alamat', data_get($settings, 'contact_address', data_get($settings, 'school_address')));
    $schoolPhone = data_get($school, 'telepon', data_get($settings, 'contact_phone', data_get($settings, 'school_phone')));
    $schoolEmail = data_get($school, 'email', data_get($settings, 'contact_email', data_get($settings, 'school_email')));
    $schoolLogo = function_exists('school_logo') ? school_logo() : data_get($school, 'logo', asset('uploads/images/logo.png'));
    $currentPath = trim(request()->path(), '/');

    $menuUrl = function ($path) {
        $raw = trim((string) $path);
        if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://') || str_starts_with($raw, '#')) {
            return $raw;
        }
        $clean = trim(preg_replace('#/+#', '/', $raw), '/');
        return $clean === '' ? url('/') : url($clean);
    };

    $formatMenuName = function ($name) {
        $trimmed = trim((string) $name);
        if (strcasecmp($trimmed, 'APPS') === 0) return 'Apps';
        if (strcasecmp($trimmed, 'PPDB') === 0) return 'PPDB';
        if (strcasecmp($trimmed, 'GTK') === 0) return 'GTK';
        if (strcasecmp($trimmed, 'CBT') === 0) return 'CBT';
        if (strcasecmp($trimmed, 'OSIS') === 0) return 'OSIS';
        if (strcasecmp($trimmed, 'LMS') === 0) return 'LMS';
        if (mb_strtoupper($trimmed, 'UTF-8') === $trimmed && mb_strlen($trimmed) > 3) {
            return mb_convert_case(mb_strtolower($trimmed, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
        }
        return $trimmed;
    };
@endphp

<header class="public-header" x-data="{ menuOpen: false, dropdown: null }" @keydown.escape.window="menuOpen = false; dropdown = null">
    {{-- Deep Navy Top Utility Info Bar (Desktop & Tablet) --}}
    <div class="public-topbar hidden lg:block">
        <div class="public-container flex items-center justify-between gap-4 py-2 text-[11.5px]">
            <div class="flex items-center gap-5 min-w-0 text-white/85">
                @if($schoolAddress)
                    <span class="inline-flex items-center gap-1.5 truncate max-w-md">
                        <svg class="size-3.5 text-warning-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span class="truncate">{{ $schoolAddress }}</span>
                    </span>
                @endif
                @if($schoolPhone)
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $schoolPhone) }}" class="inline-flex items-center gap-1.5 text-white/85 hover:text-warning-300 transition shrink-0">
                        <svg class="size-3.5 text-warning-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                        <span>{{ $schoolPhone }}</span>
                    </a>
                @endif
                @if($schoolEmail)
                    <a href="mailto:{{ $schoolEmail }}" class="inline-flex items-center gap-1.5 text-white/85 hover:text-warning-300 transition shrink-0">
                        <svg class="size-3.5 text-warning-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        <span>{{ $schoolEmail }}</span>
                    </a>
                @endif
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('public.download_apk') }}"
                   class="inline-flex items-center gap-1.5 rounded-lg bg-white/12 hover:bg-white/20 px-2.5 py-1 text-[11px] font-bold text-white ring-1 ring-white/15 transition">
                    <svg class="size-3.5 text-warning-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    <span>Portal Mobile</span>
                </a>
                <a href="{{ route('public.ppdb') }}"
                   class="inline-flex items-center gap-1.5 rounded-lg bg-warning-400 hover:bg-warning-300 px-3 py-1 text-[11px] font-extrabold text-[#071b4d] shadow-xs transition">
                    <span>PPDB Online</span>
                </a>
            </div>
        </div>
    </div>

    {{-- Main Sticky Navigation Bar --}}
    <nav class="public-nav" aria-label="Navigasi utama">
        <div class="public-container public-nav-inner">
            <a class="public-brand inline-flex items-center gap-3 shrink-0" href="{{ url('/') }}" aria-label="{{ $schoolName }}, beranda">
                <img class="public-brand-logo h-11 w-11 shrink-0 object-contain" width="44" height="44" src="{{ $schoolLogo }}" alt="Logo {{ $schoolName }}" onerror="this.onerror=null; this.src='{{ asset('assets/images/logo/logo-icon.svg') }}'">
                <div class="public-brand-copy flex flex-col justify-center min-w-0">
                    <strong class="truncate text-sm sm:text-[15px] font-extrabold text-[#071b4d]" style="max-width: 220px;">{{ $schoolName }}</strong>
                    <small class="truncate text-[11px] italic font-semibold text-[#0b3d91]" style="max-width: 220px;">{{ $schoolMotto }}</small>
                </div>
            </a>

            {{-- Mobile Menu Toggle Button (Morphs cleanly between Hamburger & Close X) --}}
            <button class="public-menu-toggle" type="button" @click="menuOpen = !menuOpen" :aria-expanded="menuOpen.toString()" aria-controls="public-navigation" aria-label="Buka navigasi">
                <svg x-show="!menuOpen" class="size-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
                <svg x-show="menuOpen" x-cloak class="size-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>

            {{-- Mobile Backdrop Overlay --}}
            <div x-show="menuOpen" x-cloak x-transition.opacity
                 @click="menuOpen = false"
                 class="fixed inset-0 top-[64px] z-[110] bg-slate-950/45 backdrop-blur-[2px] lg:hidden"></div>

            {{-- Navigation Menu (Desktop Horizontal + Sleek Navy/Gold Mobile Drawer) --}}
            <div id="public-navigation" class="public-navigation" :class="menuOpen ? 'is-open' : ''">
                {{-- Mobile Quick-Access Top Strip inside Drawer --}}
                <div class="mb-2.5 grid grid-cols-2 gap-2 border-b border-slate-100 pb-3 lg:hidden">
                    <a href="{{ route('public.download_apk') }}" @click="menuOpen = false"
                       class="flex items-center justify-center gap-1.5 rounded-xl bg-[#eff4ff] px-3 py-2 text-xs font-bold text-[#071b4d] ring-1 ring-[#0b3d91]/15">
                        <svg class="size-4 text-[#0b3d91]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                        <span>Portal Mobile</span>
                    </a>
                    <a href="{{ route('public.ppdb') }}" @click="menuOpen = false"
                       class="flex items-center justify-center gap-1.5 rounded-xl bg-warning-400 px-3 py-2 text-xs font-extrabold text-[#071b4d] shadow-xs">
                        <span>PPDB Online</span>
                    </a>
                </div>

                @foreach($publicSite['menus'] as $menu)
                    @php
                        $path = (string) $menu->url;
                        $cleanPath = trim($path, '/');
                        $active = $path !== '#' && (
                            ($cleanPath === '' && $currentPath === '')
                            || ($cleanPath !== '' && ($currentPath === $cleanPath || str_starts_with($currentPath, $cleanPath . '/')))
                        );
                        $children = collect($menu->submenus ?? []);
                        $groupKey = 'menu-' . $menu->id;
                        $displayName = $formatMenuName($menu->name);
                    @endphp
                    @if($children->isEmpty())
                        <a class="public-nav-link {{ $active ? 'is-active' : '' }}" href="{{ $menuUrl($path) }}" @click="menuOpen = false" target="{{ $menu->target ?? '_self' }}" @if(($menu->target ?? '') === '_blank') rel="noopener noreferrer" @endif>
                            <span>{{ $displayName }}</span>
                        </a>
                    @else
                        <div class="public-nav-group" @click.outside="dropdown === '{{ $groupKey }}' && (dropdown = null)">
                            <button class="public-nav-link public-nav-trigger {{ $active ? 'is-active' : '' }}" type="button" @click="dropdown = dropdown === '{{ $groupKey }}' ? null : '{{ $groupKey }}'" :aria-expanded="(dropdown === '{{ $groupKey }}').toString()">
                                <span>{{ $displayName }}</span>
                                <span class="public-chevron" aria-hidden="true"></span>
                            </button>
                            <div class="public-dropdown" x-cloak x-show="dropdown === '{{ $groupKey }}'" x-transition>
                                @foreach($children as $submenu)
                                    <a href="{{ $menuUrl($submenu->url) }}" @click="menuOpen = false; dropdown = null" target="{{ $submenu->target ?? '_self' }}" @if(($submenu->target ?? '') === '_blank') rel="noopener noreferrer" @endif>{{ $formatMenuName($submenu->name) }}</a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach

                {{-- Action Login / Dashboard Button --}}
                @if(auth()->check())
                    @php
                        $dashRole = strtolower(session('current_role', auth()->user()->role ?? 'admin'));
                        $dashUrl = match($dashRole) {
                            'admin', 'superadmin', 'operator' => url('admin/dashboard'),
                            'siswa' => url('siswa/dashboard'),
                            'gtk', 'guru' => url('gtk/dashboard'),
                            default => url('gtk/' . str_replace('_', '-', $dashRole)),
                        };
                    @endphp
                    <a class="public-nav-cta" href="{{ $dashUrl }}" @click="menuOpen = false">
                        <svg class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        <span>Dashboard</span>
                    </a>
                @else
                    <a class="public-nav-cta" href="{{ url('signin') }}" @click="menuOpen = false">
                        <svg class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/></svg>
                        <span>Login</span>
                    </a>
                @endif
            </div>
        </div>
    </nav>
</header>
