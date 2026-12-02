@props(['logs'])

@php
    $collection = $logs instanceof \Illuminate\Pagination\AbstractPaginator ? $logs->getCollection() : collect($logs);
    $gtkLogs = $collection->filter(fn ($l) => !empty(data_get($l, 'id_gtk')));
    $siswaLogs = $collection->filter(fn ($l) => empty(data_get($l, 'id_gtk')));

    $resolveMediaUrl = function (?string $file) {
        if (!$file || $file === '-') return null;
        if (str_starts_with($file, 'http') || str_starts_with($file, 'uploads/')) {
            return asset($file);
        }
        return asset('uploads/absensi/' . $file);
    };
@endphp

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- KOLOM 1: LOG ABSENSI GTK -->
    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 bg-brand-600 text-white">
            <h4 class="text-xs sm:text-sm font-bold flex items-center gap-2">
                <x-svg.user-circle class="size-4" />
                <span>Log Absensi GTK ({{ $gtkLogs->count() }})</span>
            </h4>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/70 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800/30">
                        <th class="py-3 px-4 text-start">Nama GTK</th>
                        <th class="py-3 px-3 text-start">Waktu / Status</th>
                        <th class="py-3 px-3 text-center">Verifikasi</th>
                        <th class="py-3 px-4 text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($gtkLogs as $log)
                        @php
                            $id = data_get($log, 'id');
                            $nama = data_get($log, 'nama_gtk') ?: data_get($log, 'nama_lengkap') ?: 'GTK';
                            $tgl = data_get($log, 'tanggal');
                            $jam = substr((string) data_get($log, 'jam'), 0, 5);
                            $st = data_get($log, 'status', 'Hadir');
                            $konf = data_get($log, 'status_konfirmasi', 'Disetujui');
                            $fotoUrl = $resolveMediaUrl(data_get($log, 'foto'));
                            $lampiranUrl = $resolveMediaUrl(data_get($log, 'lampiran'));
                            $ket = data_get($log, 'keterangan') ?: data_get($log, 'device_info');
                            $badgeClass = match($st) {
                                'Terlambat' => 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-300',
                                'Pulang Cepat', 'Sakit' => 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-300',
                                'Izin' => 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300',
                                'Dinas Luar' => 'bg-gray-800 text-white dark:bg-gray-700',
                                default => 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-300',
                            };
                        @endphp
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                            <td class="py-3 px-4">
                                <div class="font-bold text-gray-800 dark:text-white">{{ $nama }}</div>
                                @if($ket)
                                    <div class="text-[11px] text-gray-400 truncate max-w-[180px]" title="{{ $ket }}">{{ $ket }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-3">
                                <div class="font-mono text-[11px] text-gray-600 dark:text-gray-300">{{ format_tanggal_indo($tgl) }} &bull; {{ $jam }}</div>
                                <span class="inline-block mt-1 px-2 py-0.5 rounded text-[10px] font-bold {{ $badgeClass }}">{{ $st }} ({{ data_get($log, 'jenis', 'Masuk') }})</span>
                            </td>
                            <td class="py-3 px-3 text-center">
                                @if($konf === 'Pending' || $konf === 'Menunggu')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-300">Pending</span>
                                @elseif($konf === 'Disetujui')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-300">Disetujui</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-300">Ditolak</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-end">
                                <div class="inline-flex items-center justify-end gap-1">
                                    @if(($konf === 'Pending' || $konf === 'Menunggu') && $id)
                                        <form action="{{ route('admin.absensi.logs.confirm', $id) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="rounded-lg bg-success-500 p-1.5 text-white hover:bg-success-600 cursor-pointer" title="Setujui">
                                                <x-svg.check class="size-3.5" />
                                            </button>
                                        </form>
                                        <form action="{{ route('admin.absensi.logs.reject', $id) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="rounded-lg bg-error-500 p-1.5 text-white hover:bg-error-600 cursor-pointer" title="Tolak">
                                                <x-svg.x class="size-3.5" />
                                            </button>
                                        </form>
                                    @endif
                                    @if($fotoUrl)
                                        <a href="{{ $fotoUrl }}" target="_blank" class="rounded-lg border border-gray-200 p-1.5 text-gray-600 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-300" title="Lihat Foto Selfie">
                                            <x-svg.camera class="size-3.5" />
                                        </a>
                                    @endif
                                    @if($lampiranUrl)
                                        <a href="{{ $lampiranUrl }}" target="_blank" class="rounded-lg border border-brand-200 bg-brand-50 p-1.5 text-brand-600 hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-300" title="Lihat Surat / Lampiran">
                                            <x-svg.file class="size-3.5" />
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-8 text-center text-xs text-gray-400">Tidak ada data log absensi GTK pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- KOLOM 2: LOG ABSENSI SISWA -->
    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 bg-success-600 text-white">
            <h4 class="text-xs sm:text-sm font-bold flex items-center gap-2">
                <x-svg.users class="size-4" />
                <span>Log Absensi Siswa ({{ $siswaLogs->count() }})</span>
            </h4>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/70 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800/30">
                        <th class="py-3 px-4 text-start">Nama Siswa</th>
                        <th class="py-3 px-3 text-start">Waktu / Status</th>
                        <th class="py-3 px-3 text-center">Verifikasi</th>
                        <th class="py-3 px-4 text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($siswaLogs as $log)
                        @php
                            $id = data_get($log, 'id');
                            $nama = data_get($log, 'nama_siswa') ?: data_get($log, 'nama_lengkap') ?: 'Siswa';
                            $tgl = data_get($log, 'tanggal');
                            $jam = substr((string) data_get($log, 'jam'), 0, 5);
                            $st = data_get($log, 'status', 'Hadir');
                            $konf = data_get($log, 'status_konfirmasi', 'Disetujui');
                            $fotoUrl = $resolveMediaUrl(data_get($log, 'foto'));
                            $lampiranUrl = $resolveMediaUrl(data_get($log, 'lampiran'));
                            $ket = data_get($log, 'keterangan') ?: data_get($log, 'device_info');
                            $badgeClass = match($st) {
                                'Terlambat' => 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-300',
                                'Pulang Cepat', 'Sakit' => 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-300',
                                'Izin' => 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300',
                                default => 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-300',
                            };
                        @endphp
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                            <td class="py-3 px-4">
                                <div class="font-bold text-gray-800 dark:text-white">{{ $nama }}</div>
                                @if($ket)
                                    <div class="text-[11px] text-gray-400 truncate max-w-[180px]" title="{{ $ket }}">{{ $ket }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-3">
                                <div class="font-mono text-[11px] text-gray-600 dark:text-gray-300">{{ format_tanggal_indo($tgl) }} &bull; {{ $jam }}</div>
                                <span class="inline-block mt-1 px-2 py-0.5 rounded text-[10px] font-bold {{ $badgeClass }}">{{ $st }} ({{ data_get($log, 'jenis', 'Masuk') }})</span>
                            </td>
                            <td class="py-3 px-3 text-center">
                                @if($konf === 'Pending' || $konf === 'Menunggu')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-300">Pending</span>
                                @elseif($konf === 'Disetujui')
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-300">Disetujui</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-300">Ditolak</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-end">
                                <div class="inline-flex items-center justify-end gap-1">
                                    @if(($konf === 'Pending' || $konf === 'Menunggu') && $id)
                                        <form action="{{ route('admin.absensi.logs.confirm', $id) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="rounded-lg bg-success-500 p-1.5 text-white hover:bg-success-600 cursor-pointer" title="Setujui">
                                                <x-svg.check class="size-3.5" />
                                            </button>
                                        </form>
                                        <form action="{{ route('admin.absensi.logs.reject', $id) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="rounded-lg bg-error-500 p-1.5 text-white hover:bg-error-600 cursor-pointer" title="Tolak">
                                                <x-svg.x class="size-3.5" />
                                            </button>
                                        </form>
                                    @endif
                                    @if($fotoUrl)
                                        <a href="{{ $fotoUrl }}" target="_blank" class="rounded-lg border border-gray-200 p-1.5 text-gray-600 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-300" title="Lihat Foto Selfie">
                                            <x-svg.camera class="size-3.5" />
                                        </a>
                                    @endif
                                    @if($lampiranUrl)
                                        <a href="{{ $lampiranUrl }}" target="_blank" class="rounded-lg border border-brand-200 bg-brand-50 p-1.5 text-brand-600 hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-300" title="Lihat Surat / Lampiran">
                                            <x-svg.file class="size-3.5" />
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-8 text-center text-xs text-gray-400">Tidak ada data log absensi Siswa pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
