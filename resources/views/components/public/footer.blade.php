@php
    $publicSite = $publicSite ?? app(\App\Services\PublicSiteData::class)->globalData();
    $schoolName = data_get($publicSite, 'school.nama_sekolah', data_get($publicSite, 'settings.site_name', 'SMA Negeri Benlutu'));
    $schoolAddress = data_get($publicSite, 'school.alamat', data_get($publicSite, 'settings.contact_address', data_get($publicSite, 'settings.school_address')));
    $schoolEmail = data_get($publicSite, 'school.email', data_get($publicSite, 'settings.contact_email', data_get($publicSite, 'settings.school_email')));
    $schoolPhone = data_get($publicSite, 'school.telepon', data_get($publicSite, 'settings.contact_phone', data_get($publicSite, 'settings.school_phone')));
    $settings = data_get($publicSite, 'settings', []);
    $visitorStats = data_get($publicSite, 'visitor_stats', ['total' => 0, 'today' => 0, 'week' => 0, 'month' => 0]);
@endphp
<footer class="public-footer relative">
    <div class="public-gold-bar h-1.5 w-full"></div>
    {{-- Modern Visitor Statistics Strip (positioned prominently above footer links, clear of back-to-top button) --}}
    <div class="public-container pt-8 pb-2">
        <div class="rounded-2xl border border-white/10 bg-gradient-to-r from-white/[0.06] via-brand-500/[0.08] to-white/[0.05] p-4 sm:p-5 backdrop-blur-xs">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-500/20 text-brand-300 ring-1 ring-brand-400/30">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />
                        </svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="relative flex size-2">
                                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                                <span class="relative inline-flex size-2 rounded-full bg-emerald-400"></span>
                            </span>
                            <h3 class="text-sm font-bold text-white tracking-tight">Statistik Pengunjung</h3>
                        </div>
                        <p class="text-[11px] text-white/60 mt-0.5">Rekap kunjungan portal resmi {{ $schoolName }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 sm:gap-3 lg:min-w-[520px]">
                    <div class="rounded-xl border border-white/10 bg-white/[0.05] px-3.5 py-2.5">
                        <div class="text-[10px] font-semibold uppercase tracking-wider text-sky-300/90">Hari Ini</div>
                        <div class="mt-0.5 text-lg font-extrabold tabular-nums text-white">{{ number_format($visitorStats['today'] ?? 0, 0, ',', '.') }}</div>
                    </div>
                    <div class="rounded-xl border border-white/10 bg-white/[0.05] px-3.5 py-2.5">
                        <div class="text-[10px] font-semibold uppercase tracking-wider text-indigo-300/90">Minggu Ini</div>
                        <div class="mt-0.5 text-lg font-extrabold tabular-nums text-white">{{ number_format($visitorStats['week'] ?? 0, 0, ',', '.') }}</div>
                    </div>
                    <div class="rounded-xl border border-white/10 bg-white/[0.05] px-3.5 py-2.5">
                        <div class="text-[10px] font-semibold uppercase tracking-wider text-violet-300/90">Bulan Ini</div>
                        <div class="mt-0.5 text-lg font-extrabold tabular-nums text-white">{{ number_format($visitorStats['month'] ?? 0, 0, ',', '.') }}</div>
                    </div>
                    <div class="rounded-xl border border-brand-400/35 bg-brand-500/20 px-3.5 py-2.5">
                        <div class="text-[10px] font-semibold uppercase tracking-wider text-amber-300">Total Kunjungan</div>
                        <div class="mt-0.5 text-lg font-extrabold tabular-nums text-white">{{ number_format($visitorStats['total'] ?? 0, 0, ',', '.') }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="public-container public-footer-grid">
        <div class="public-footer-about">
            <a class="public-brand public-footer-brand inline-flex items-center gap-3 shrink-0" href="{{ url('/') }}" style="max-height: 52px; text-decoration: none;">
                <img class="public-brand-logo h-11 w-11 max-h-11 max-w-11 shrink-0 object-contain" width="44" height="44" style="width: 44px !important; height: 44px !important; max-width: 44px !important; max-height: 44px !important; object-fit: contain !important;" src="{{ function_exists('school_logo') ? school_logo() : asset('uploads/images/logo.png') }}" alt="Logo {{ $schoolName }}" onerror="this.onerror=null; this.src='{{ asset('assets/images/logo/logo-icon.svg') }}'">
                <div class="public-brand-copy flex flex-col justify-center min-w-0" style="line-height: 1.2;">
                    <strong class="!text-white text-sm font-extrabold truncate" style="max-width: 220px;">{{ $schoolName }}</strong>
                    <small class="!text-warning-300 text-xs italic font-semibold truncate" style="max-width: 220px;">{{ data_get($publicSite, 'school.motto', 'Ilmu Untuk Masa Depanku') }}</small>
                </div>
            </a>
            <p>{{ data_get($settings, 'footer_text', data_get($settings, 'site_description', 'Mewujudkan generasi yang cerdas, berkarakter, dan berdaya saing global.')) }}</p>
            <div class="flex items-center gap-3 mt-4">
                @if(data_get($settings, 'facebook_url'))
                    <a href="{{ data_get($settings, 'facebook_url') }}" target="_blank" rel="noopener noreferrer" class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition-colors" aria-label="Facebook">
                        <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                    </a>
                @endif
                @if(data_get($settings, 'instagram_url'))
                    <a href="{{ data_get($settings, 'instagram_url') }}" target="_blank" rel="noopener noreferrer" class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition-colors" aria-label="Instagram">
                        <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                    </a>
                @endif
                @if(data_get($settings, 'youtube_url'))
                    <a href="{{ data_get($settings, 'youtube_url') }}" target="_blank" rel="noopener noreferrer" class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition-colors" aria-label="YouTube">
                        <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
                    </a>
                @endif
            </div>
        </div>
        <div>
            <h2 class="public-footer-title">Navigasi Utama</h2>
            <a href="{{ url('/') }}">Beranda</a>
            <a href="{{ route('public.profile') }}">Profil Sekolah</a>
            <a href="{{ route('public.mission') }}">Visi &amp; Misi</a>
            <a href="{{ route('public.news') }}">Berita &amp; Artikel</a>
            <a href="{{ route('public.gallery') }}">Galeri Kegiatan</a>
            <a href="{{ route('public.contact') }}">Kontak Kami</a>
        </div>
        <div>
            <h2 class="public-footer-title">Layanan &amp; Akademik</h2>
            <a href="{{ route('public.staff') }}">Guru &amp; Tenaga Kependidikan</a>
            <a href="{{ route('public.extracurricular') }}">Ekstrakurikuler</a>
            <a href="{{ route('public.facilities') }}">Fasilitas Sekolah</a>
            <a href="{{ route('public.achievements') }}">Prestasi Sekolah</a>
            <a href="{{ route('public.ppdb') }}">PPDB Online</a>
            <a href="{{ route('public.downloads') }}">Unduhan Dokumen</a>
        </div>
        <div>
            <h2 class="public-footer-title">Hubungi Kami</h2>
            <div class="mt-2 space-y-2.5">
                @if($schoolAddress)
                    <p class="!flex items-start gap-2.5 text-sm leading-relaxed text-white/75 m-0">
                        <svg class="w-4 h-4 shrink-0 mt-1 text-white/60" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                        <span>{{ $schoolAddress }}</span>
                    </p>
                @endif
                @if($schoolPhone)
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $schoolPhone) }}" class="!flex items-center gap-2.5 !mt-0 text-sm text-white/75 hover:text-white transition-colors">
                        <svg class="w-4 h-4 shrink-0 text-white/60" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path></svg>
                        <span>{{ $schoolPhone }}</span>
                    </a>
                @endif
                @if($schoolEmail)
                    <a href="mailto:{{ $schoolEmail }}" class="!flex items-center gap-2.5 !mt-0 text-sm text-white/75 hover:text-white transition-colors">
                        <svg class="w-4 h-4 shrink-0 text-white/60" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                        <span class="break-all">{{ $schoolEmail }}</span>
                    </a>
                @endif
                <div class="flex flex-wrap items-center gap-2 pt-2">
                    <a href="{{ route('public.download_apk') }}"
                       class="!inline-flex items-center gap-1.5 !mt-0 rounded-lg bg-white/12 hover:bg-white/20 px-3 py-1.5 text-xs font-bold !text-white ring-1 ring-white/15 transition">
                        <svg class="size-3.5 text-warning-300 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                        <span>Portal Mobile</span>
                    </a>
                    <a href="{{ route('public.ppdb') }}"
                       class="!inline-flex items-center gap-1.5 !mt-0 rounded-lg bg-warning-400 hover:bg-warning-300 px-3 py-1.5 text-xs font-extrabold !text-gray-950 shadow-xs transition">
                        <span>PPDB Online</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
    <div class="public-footer-bottom">
        <div class="public-container flex flex-col sm:flex-row items-center justify-between gap-2 text-center sm:text-start">
            <div>
                &copy; {{ date('Y') }} {{ $schoolName }}. All Rights Reserved.
            </div>
        </div>
    </div>
</footer>
