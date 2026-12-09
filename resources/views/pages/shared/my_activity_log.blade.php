@extends('layouts.app')

@section('content')
@php
    $resolveToneClass = static function (string $tone): string {
        return match ($tone) {
            'success' => 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400',
            'warning' => 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-300',
            'blue' => 'bg-blue-light-50 text-blue-light-700 dark:bg-blue-light-500/15 dark:text-blue-light-300',
            'brand' => 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300',
            default => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
        };
    };

    $hasActiveFilters = (bool) (
        !empty($selectedCategory)
        || !empty($selectedDevice)
        || !empty($selectedDate)
        || !empty($keyword)
    );
@endphp

<div class="space-y-5" x-data="{ detailModal: null }" @keydown.escape.window="detailModal = null">
    <!-- Personal Profile & Privacy Banner -->
    <div class="rounded-2xl border border-gray-200 bg-white p-4 sm:p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3.5 min-w-0">
                <img src="{{ $user->avatar_url }}" alt="{{ $user->full_name }}"
                     class="size-12 rounded-2xl border border-gray-200 object-cover dark:border-gray-700 shrink-0">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-lg sm:text-xl font-bold text-gray-900 dark:text-white truncate">{{ $title }}</h2>
                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $portalType === 'siswa' ? 'bg-blue-light-50 text-blue-light-700 dark:bg-blue-light-500/15 dark:text-blue-light-300' : 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300' }}">
                            {{ $activeRoleLabel }}
                        </span>
                    </div>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400 truncate">
                        {{ $user->full_name }} &bull; {{ $user->email ?: '-' }}
                    </p>
                </div>
            </div>

            <div class="inline-flex items-center gap-1.5 self-start sm:self-auto rounded-xl border border-success-200 bg-success-50/70 px-3 py-1.5 text-[11px] font-semibold text-success-700 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">
                <x-svg.shield class="size-3.5 shrink-0" />
                <span>Khusus aktivitas akun Anda (Web &amp; APK)</span>
            </div>
        </div>
    </div>

    <!-- Personal KPI Cards (Clickable Quick Filters) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <a href="{{ request()->fullUrlWithQuery(['device' => null, 'date' => null, 'page' => null]) }}"
           class="block rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs transition hover:border-gray-300 dark:border-gray-800 dark:bg-white/[0.03] dark:hover:border-gray-700">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-400">Total Aktivitas</p>
            <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['total_all'] ?? 0) }}</p>
            <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">Semua riwayat akun Anda</p>
        </a>
        <a href="{{ request()->fullUrlWithQuery(['date' => now()->toDateString(), 'page' => null]) }}"
           class="block rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs transition hover:border-brand-300 dark:border-gray-800 dark:bg-white/[0.03] dark:hover:border-brand-500/40">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-600 dark:text-brand-400">Hari Ini</p>
            <p class="mt-1 text-2xl font-bold text-brand-700 dark:text-brand-300">{{ number_format($stats['today_total'] ?? 0) }}</p>
            <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">{{ now()->format('d M Y') }}</p>
        </a>
        <a href="{{ request()->fullUrlWithQuery(['device' => 'apk', 'page' => null]) }}"
           class="block rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs transition hover:border-success-300 dark:border-gray-800 dark:bg-white/[0.03] dark:hover:border-success-500/40">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-success-600 dark:text-success-400">APK Android</p>
            <p class="mt-1 text-2xl font-bold text-success-700 dark:text-success-300">{{ number_format($stats['apk_total'] ?? 0) }}</p>
            <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">Aktivitas via aplikasi HP</p>
        </a>
        <a href="{{ request()->fullUrlWithQuery(['device' => 'web', 'page' => null]) }}"
           class="block rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs transition hover:border-blue-light-300 dark:border-gray-800 dark:bg-white/[0.03] dark:hover:border-blue-light-500/40">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-blue-light-600 dark:text-blue-light-400">Web Browser</p>
            <p class="mt-1 text-2xl font-bold text-blue-light-700 dark:text-blue-light-300">{{ number_format($stats['web_total'] ?? 0) }}</p>
            <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">Aktivitas via komputer/web</p>
        </a>
    </div>

    <!-- Activity List Card -->
    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <!-- Quick Device Filter Pills -->
        <div class="flex flex-wrap items-center justify-between gap-2.5 border-b border-gray-100 bg-gray-50/50 px-4 sm:px-5 py-3 dark:border-gray-800 dark:bg-white/[0.015]">
            <div class="flex flex-wrap items-center gap-1.5">
                @php
                    $deviceTabs = [
                        ['value' => '', 'label' => 'Semua Perangkat'],
                        ['value' => 'apk', 'label' => 'APK Android'],
                        ['value' => 'web', 'label' => 'Web Browser'],
                    ];
                @endphp
                @foreach($deviceTabs as $tab)
                    @php $isDevActive = ($selectedDevice ?? '') === $tab['value']; @endphp
                    <a href="{{ request()->fullUrlWithQuery(['device' => $tab['value'] !== '' ? $tab['value'] : null, 'page' => null]) }}"
                       class="inline-flex min-h-10 items-center rounded-xl px-3.5 py-1.5 text-xs font-semibold transition {{ $isDevActive ? 'bg-brand-500 text-white shadow-theme-xs' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800' }}">
                        {{ $tab['label'] }}
                    </a>
                @endforeach
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400">
                <span class="font-semibold text-gray-700 dark:text-gray-200">{{ number_format($logs->total()) }}</span> catatan ditemukan
            </p>
        </div>

        <!-- Detailed Filters -->
        <div class="px-4 sm:px-5 py-3.5 border-b border-gray-100 dark:border-gray-800">
            <form method="GET" class="flex flex-wrap items-center gap-2">
                @if(!empty($selectedDevice))
                    <input type="hidden" name="device" value="{{ $selectedDevice }}">
                @endif

                <select name="category" onchange="this.form.submit()" class="h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-white cursor-pointer">
                    <option value="">Semua Kategori</option>
                    <option value="auth" {{ ($selectedCategory ?? '') === 'auth' ? 'selected' : '' }}>Login &amp; Logout</option>
                    <option value="absensi" {{ ($selectedCategory ?? '') === 'absensi' ? 'selected' : '' }}>Absensi</option>
                    <option value="profil" {{ ($selectedCategory ?? '') === 'profil' ? 'selected' : '' }}>Profil, Foto, Wajah &amp; Sandi</option>
                    <option value="pembelajaran" {{ ($selectedCategory ?? '') === 'pembelajaran' ? 'selected' : '' }}>
                        {{ $portalType === 'siswa' ? 'Materi, Jadwal, Nilai & Bimbingan' : 'Materi, Jurnal, e-Rapor & Guru Wali' }}
                    </option>
                    <option value="chat" {{ ($selectedCategory ?? '') === 'chat' ? 'selected' : '' }}>Chat &amp; Notifikasi</option>
                    <option value="halaman" {{ ($selectedCategory ?? '') === 'halaman' ? 'selected' : '' }}>Kunjungan Menu</option>
                </select>

                <input type="date" name="date" value="{{ $selectedDate ?? '' }}" onchange="this.form.submit()"
                    class="h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />

                <select name="per_page" onchange="this.form.submit()" class="h-10 rounded-xl border border-gray-200 bg-white px-2.5 text-xs font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-white cursor-pointer">
                    @foreach([15, 25, 50] as $pp)
                        <option value="{{ $pp }}" {{ ($perPage ?? 25) == $pp ? 'selected' : '' }}>{{ $pp }} / hal</option>
                    @endforeach
                </select>

                <input type="text" name="keyword" value="{{ $keyword }}" placeholder="Cari aktivitas, aksi, IP..."
                    class="h-10 w-full sm:w-56 rounded-xl border border-gray-200 bg-transparent px-3 text-xs text-gray-800 dark:border-gray-700 dark:text-white" />

                <button type="submit" class="h-10 px-4 rounded-xl bg-brand-500 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer transition">Filter</button>

                @if($hasActiveFilters)
                    <a href="{{ $resetUrl }}"
                       class="h-10 inline-flex items-center px-3 rounded-xl border border-gray-200 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800">Reset</a>
                @endif
            </form>
        </div>

        {{-- Desktop Table --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800/20 dark:text-gray-400">
                        <th class="py-3.5 px-4 text-start">Waktu</th>
                        <th class="py-3.5 px-4 text-start">Perangkat</th>
                        <th class="py-3.5 px-4 text-start">Kategori Aksi</th>
                        <th class="py-3.5 px-4 text-start">Rincian Aktivitas</th>
                        <th class="py-3.5 px-4 text-start">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($logs as $log)
                        @php
                            $meta = $log->meta ?? [];
                            $badge = $log->action_badge ?? ['label' => 'Aktivitas', 'tone' => 'gray'];
                            $toneCls = $resolveToneClass($badge['tone'] ?? 'gray');
                            $urlPath = $meta['url'] ?? null;
                            $httpMethod = $meta['method'] ?? null;
                            $hasExtraDetail = !empty($meta);
                        @endphp
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] align-top">
                            <td class="py-3.5 px-4 text-xs text-gray-600 dark:text-gray-300 whitespace-nowrap">
                                <div class="font-medium">{{ $log->created_at ? \Carbon\Carbon::parse($log->created_at)->format('d M Y') : '-' }}</div>
                                <div class="font-mono text-[11px] text-gray-400">{{ $log->created_at ? \Carbon\Carbon::parse($log->created_at)->format('H:i:s') . ' WITA' : '' }}</div>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="inline-flex px-2.5 py-0.5 rounded-md text-[10px] font-semibold {{ !empty($log->is_apk) ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400' : 'bg-blue-light-50 text-blue-light-700 dark:bg-blue-light-500/15 dark:text-blue-light-300' }}">
                                    {{ $log->device_label }}
                                </span>
                                @if(!empty($meta['active_role']))
                                    <div class="mt-1 text-[10px] font-medium uppercase text-gray-400">{{ $meta['active_role'] }}</div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $toneCls }}">
                                    {{ $badge['label'] }}
                                </span>
                                <div class="mt-1 font-mono text-[10px] text-gray-400">{{ $log->action }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-xs text-gray-700 dark:text-gray-300 max-w-md">
                                <p class="leading-relaxed">{{ $log->clean_description ?? $log->description }}</p>
                                @if($urlPath || $hasExtraDetail)
                                    <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                        @if($urlPath)
                                            <span class="inline-flex items-center rounded bg-gray-100 px-1.5 py-0.5 font-mono text-[10px] text-gray-600 dark:bg-gray-800 dark:text-gray-400">
                                                {{ $httpMethod ? $httpMethod . ' ' : '' }}{{ $urlPath }}
                                            </span>
                                        @endif
                                        @if($hasExtraDetail)
                                            <button type="button"
                                                @click="detailModal = @js([
                                                    'time' => $log->created_at ? \Carbon\Carbon::parse($log->created_at)->format('d M Y H:i:s') . ' WITA' : '-',
                                                    'badge' => $badge['label'],
                                                    'action' => $log->action,
                                                    'device' => $log->device_label,
                                                    'description' => $log->clean_description ?? $log->description,
                                                    'ip' => $log->ip_address ?: '-',
                                                    'meta' => $meta,
                                                ])"
                                                class="inline-flex items-center rounded bg-brand-50 px-2 py-0.5 text-[10px] font-semibold text-brand-700 hover:bg-brand-100 dark:bg-brand-500/15 dark:text-brand-300 cursor-pointer">
                                                Detail Teknis
                                            </button>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 font-mono text-xs text-gray-400 whitespace-nowrap">{{ $log->ip_address ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12">
                                <x-common.empty-state title="Belum Ada Riwayat Aktivitas" description="Belum ada catatan aktivitas akun Anda yang sesuai dengan filter saat ini." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile & Android APK Native-Friendly Cards (Zero Horizontal Scroll) --}}
        <div class="md:hidden divide-y divide-gray-100 dark:divide-gray-800">
            @forelse($logs as $log)
                @php
                    $meta = $log->meta ?? [];
                    $badge = $log->action_badge ?? ['label' => 'Aktivitas', 'tone' => 'gray'];
                    $toneCls = $resolveToneClass($badge['tone'] ?? 'gray');
                    $hasExtraDetail = !empty($meta);
                @endphp
                <div class="p-4 space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $toneCls }}">
                                {{ $badge['label'] }}
                            </span>
                            <span class="inline-flex rounded-md px-2 py-0.5 text-[10px] font-semibold {{ !empty($log->is_apk) ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400' : 'bg-blue-light-50 text-blue-light-700 dark:bg-blue-light-500/15 dark:text-blue-light-300' }}">
                                {{ $log->device_label }}
                            </span>
                        </div>
                        <span class="font-mono text-[11px] text-gray-400 shrink-0">
                            {{ $log->created_at ? \Carbon\Carbon::parse($log->created_at)->format('d M, H:i') : '-' }}
                        </span>
                    </div>

                    <p class="text-xs leading-relaxed text-gray-700 dark:text-gray-200">{{ $log->clean_description ?? $log->description }}</p>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                        <span class="font-mono text-[10px] text-gray-400">
                            IP {{ $log->ip_address ?: '-' }}
                            @if(!empty($meta['active_role']))
                                &bull; {{ strtoupper((string) $meta['active_role']) }}
                            @endif
                        </span>
                        @if($hasExtraDetail)
                            <button type="button"
                                @click="detailModal = @js([
                                    'time' => $log->created_at ? \Carbon\Carbon::parse($log->created_at)->format('d M Y H:i:s') . ' WITA' : '-',
                                    'badge' => $badge['label'],
                                    'action' => $log->action,
                                    'device' => $log->device_label,
                                    'description' => $log->clean_description ?? $log->description,
                                    'ip' => $log->ip_address ?: '-',
                                    'meta' => $meta,
                                ])"
                                class="inline-flex min-h-9 items-center rounded-lg bg-brand-50 px-2.5 py-1 text-[11px] font-semibold text-brand-700 hover:bg-brand-100 dark:bg-brand-500/15 dark:text-brand-300 cursor-pointer">
                                Detail
                            </button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="py-12 px-4">
                    <x-common.empty-state title="Belum Ada Riwayat Aktivitas" description="Belum ada catatan aktivitas akun Anda yang sesuai dengan filter saat ini." />
                </div>
            @endforelse
        </div>

        @if($logs->hasPages())
            <div class="px-4 sm:px-5 py-4 border-t border-gray-100 dark:border-gray-800">{{ $logs->links() }}</div>
        @endif
    </div>

    <!-- Modal Detail Aktivitas Pribadi -->
    <div x-show="detailModal" x-cloak class="fixed inset-0 z-99999 flex items-center justify-center bg-gray-900/60 p-4 backdrop-blur-xs">
        <div @click.outside="detailModal = null" class="w-full max-w-md rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900 overflow-hidden">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4 dark:border-gray-800">
                <div>
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white" x-text="detailModal?.badge || 'Detail Aktivitas'"></h3>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400" x-text="detailModal?.time || '-'"></p>
                </div>
                <button type="button" @click="detailModal = null" class="min-h-10 min-w-10 inline-flex items-center justify-center rounded-lg text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 cursor-pointer">
                    <x-svg.x class="size-5" />
                </button>
            </div>
            <div class="p-5 space-y-3 text-xs max-h-[70vh] overflow-y-auto">
                <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-800/60">
                    <p class="font-semibold text-gray-500 dark:text-gray-400 mb-1">Rincian</p>
                    <p class="text-gray-800 dark:text-white leading-relaxed" x-text="detailModal?.description"></p>
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div class="rounded-xl border border-gray-100 p-2.5 dark:border-gray-800">
                        <span class="block text-[10px] uppercase text-gray-400">Perangkat</span>
                        <span class="font-semibold text-gray-800 dark:text-white" x-text="detailModal?.device || '-'"></span>
                    </div>
                    <div class="rounded-xl border border-gray-100 p-2.5 dark:border-gray-800">
                        <span class="block text-[10px] uppercase text-gray-400">IP Address</span>
                        <span class="font-mono text-gray-800 dark:text-white" x-text="detailModal?.ip || '-'"></span>
                    </div>
                    <div class="col-span-2 rounded-xl border border-gray-100 p-2.5 dark:border-gray-800">
                        <span class="block text-[10px] uppercase text-gray-400">Halaman / Endpoint</span>
                        <span class="font-mono text-gray-800 dark:text-white break-all" x-text="(detailModal?.meta?.method ? detailModal.meta.method + ' ' : '') + (detailModal?.meta?.url || '-')"></span>
                    </div>
                </div>
                <template x-if="detailModal?.meta?.files && Object.keys(detailModal.meta.files).length > 0">
                    <div class="rounded-xl border border-gray-100 p-3 dark:border-gray-800">
                        <p class="text-[10px] font-bold uppercase text-gray-400 mb-1.5">Berkas Diunggah</p>
                        <pre class="whitespace-pre-wrap break-all font-mono text-[11px] text-gray-700 dark:text-gray-300" x-text="JSON.stringify(detailModal.meta.files, null, 2)"></pre>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>
@endsection
