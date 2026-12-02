@props([
    'todayLogs' => collect(),
    'settings' => null,
    'stats' => [],
    'rekapUrl' => null,
    'showDinasLuar' => true,
])

@php
    $rekapHref = $rekapUrl ?: route('gtk.absensi.rekap');
    $totalStats = array_sum(array_map('intval', $stats ?: []));
    $statItems = [
        ['label' => 'Hadir / Tepat Waktu', 'val' => (int) ($stats['hadir'] ?? $stats['Hadir'] ?? 0), 'color' => 'bg-emerald-500', 'text' => 'text-emerald-600'],
        ['label' => 'Terlambat', 'val' => (int) ($stats['terlambat'] ?? $stats['Terlambat'] ?? 0), 'color' => 'bg-amber-500', 'text' => 'text-amber-600'],
        ['label' => 'Izin', 'val' => (int) ($stats['izin'] ?? $stats['Izin'] ?? 0), 'color' => 'bg-sky-500', 'text' => 'text-sky-600'],
        ['label' => 'Sakit', 'val' => (int) ($stats['sakit'] ?? $stats['Sakit'] ?? 0), 'color' => 'bg-purple-500', 'text' => 'text-purple-600'],
    ];
    if ($showDinasLuar) {
        $statItems[] = ['label' => 'Dinas Luar', 'val' => (int) ($stats['dinas_luar'] ?? $stats['Dinas Luar'] ?? 0), 'color' => 'bg-indigo-500', 'text' => 'text-indigo-600'];
    }
@endphp

<div class="space-y-5">
    {{-- Riwayat Hari Ini --}}
    <div class="rounded-2xl border border-gray-200 bg-white overflow-hidden shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="flex items-center justify-between border-b border-gray-100 px-5 py-3.5 dark:border-gray-800">
            <h3 class="text-sm font-bold text-gray-800 dark:text-white flex items-center gap-2">
                <x-svg.history class="size-4 text-brand-500" />
                <span>Riwayat Hari Ini</span>
            </h3>
            <a href="{{ $rekapHref }}" class="text-xs font-semibold text-brand-600 hover:underline dark:text-brand-400">
                Lihat Rekap Lengkap →
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-xs">
                <thead class="bg-gray-50 text-gray-500 dark:bg-gray-900/50 dark:text-gray-400">
                    <tr>
                        <th class="px-4 py-2.5 text-start font-semibold">Waktu</th>
                        <th class="px-4 py-2.5 text-start font-semibold">Jenis / Status</th>
                        <th class="px-4 py-2.5 text-start font-semibold">Verifikasi</th>
                        <th class="px-4 py-2.5 text-end font-semibold">Bukti</th>
                    </tr>
                </thead>
                <tbody id="attendance-history" class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($todayLogs as $row)
                        @php
                            $konf = $row->status_konfirmasi ?? 'Disetujui';
                            $badgeCls = match($konf) {
                                'Disetujui' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
                                'Ditolak' => 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300',
                                default => 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
                            };
                        @endphp
                        <tr>
                            <td class="px-4 py-3 font-mono font-bold text-gray-800 dark:text-white whitespace-nowrap">{{ substr((string) $row->jam, 0, 5) }}</td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-gray-800 dark:text-white">{{ $row->jenis }} — {{ $row->status }}</div>
                                @if(!empty($row->keterangan))
                                    <div class="text-[11px] text-gray-500 dark:text-gray-400 line-clamp-1">{{ $row->keterangan }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $badgeCls }}">{{ $konf }}</span>
                            </td>
                            <td class="px-4 py-3 text-end whitespace-nowrap">
                                @if(!empty($row->foto))
                                    <a href="{{ asset('uploads/absensi/' . $row->foto) }}" target="_blank" class="text-brand-600 hover:underline font-semibold">Foto</a>
                                @elseif(!empty($row->lampiran))
                                    <a href="{{ asset('uploads/absensi/' . $row->lampiran) }}" target="_blank" class="text-brand-600 hover:underline font-semibold">Lampiran</a>
                                @else
                                    <span class="text-gray-400">{{ isset($row->jarak) && $row->jarak > 0 ? round($row->jarak) . ' m' : '-' }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-gray-400">Belum ada catatan presensi hari ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Titik Lokasi Sekolah & Jam Kerja --}}
    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <h4 class="text-sm font-bold text-gray-800 dark:text-white mb-3 flex items-center gap-2">
            <x-svg.map-pin class="size-4 text-brand-500" />
            <span>Titik Lokasi Sekolah & Jam Presensi</span>
        </h4>
        <div class="grid grid-cols-2 gap-3 text-xs">
            <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-900/60">
                <div class="text-gray-500 dark:text-gray-400">Koordinat Sekolah</div>
                <div class="font-mono font-semibold text-gray-800 dark:text-white mt-0.5">{{ $settings->latitude ?? '-9.8925' }}, {{ $settings->longitude ?? '124.2171' }}</div>
            </div>
            <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-900/60">
                <div class="text-gray-500 dark:text-gray-400">Radius Maksimal</div>
                <div class="font-bold text-brand-600 dark:text-brand-400 mt-0.5">{{ $settings->radius ?? 100 }} Meter</div>
            </div>
            <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-900/60">
                <div class="text-gray-500 dark:text-gray-400">Jam Masuk</div>
                <div class="font-semibold text-gray-800 dark:text-white mt-0.5">
                    {{ substr((string) ($settings->jam_masuk_mulai ?? '06:30'), 0, 5) }} - {{ substr((string) ($settings->jam_masuk_selesai ?? '07:30'), 0, 5) }}
                </div>
            </div>
            <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-900/60">
                <div class="text-gray-500 dark:text-gray-400">Jam Pulang / Jumat</div>
                <div class="font-semibold text-gray-800 dark:text-white mt-0.5">
                    {{ substr((string) ($settings->jam_pulang_mulai ?? '13:00'), 0, 5) }} / Jumat {{ substr((string) ($settings->jam_pulang_jumat_mulai ?? '11:00'), 0, 5) }}
                </div>
            </div>
        </div>
    </div>

    {{-- Statistik Bulan Ini --}}
    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="flex items-center justify-between mb-4">
            <h4 class="text-sm font-bold text-gray-800 dark:text-white flex items-center gap-2">
                <x-svg.bar-chart class="size-4 text-brand-500" />
                <span>Statistik Kehadiran Bulan Ini</span>
            </h4>
            <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-bold text-brand-600 dark:bg-brand-500/15 dark:text-brand-300">
                Total: {{ $totalStats }}
            </span>
        </div>
        <div class="space-y-2.5">
            @foreach($statItems as $item)
                @php $pct = $totalStats > 0 ? round(($item['val'] / $totalStats) * 100) : 0; @endphp
                <div>
                    <div class="flex items-center justify-between text-xs mb-1">
                        <span class="text-gray-600 dark:text-gray-300">{{ $item['label'] }}</span>
                        <span class="font-bold {{ $item['text'] }}">{{ $item['val'] }} ({{ $pct }}%)</span>
                    </div>
                    <div class="h-2 w-full rounded-full bg-gray-100 dark:bg-gray-800 overflow-hidden">
                        <div class="h-full rounded-full {{ $item['color'] }}" style="width: {{ $pct }}%"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
