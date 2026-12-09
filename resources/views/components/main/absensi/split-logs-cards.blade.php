@props(['logs'])

@php
    $collection = $logs instanceof \Illuminate\Pagination\AbstractPaginator ? $logs->getCollection() : collect($logs);
    $gtkLogs = $collection->filter(fn ($l) => !empty(data_get($l, 'id_gtk')));
    $siswaLogs = $collection->filter(fn ($l) => empty(data_get($l, 'id_gtk')));

    $resolveMediaUrl = function (?string $file) {
        $file = trim((string) $file);
        if ($file === '' || $file === '-') {
            return null;
        }
        if (str_starts_with($file, 'data:image/') || str_starts_with($file, 'http://') || str_starts_with($file, 'https://')) {
            return $file;
        }
        $clean = ltrim($file, '/');
        if (str_starts_with($clean, 'uploads/')) {
            return asset($clean);
        }
        return asset('uploads/absensi/' . $clean);
    };

    $panels = [
        [
            'key' => 'gtk',
            'title' => 'Log Absensi GTK',
            'headerClass' => 'bg-brand-600',
            'nameCol' => 'Nama GTK',
            'fallbackName' => 'GTK',
            'items' => $gtkLogs,
            'emptyText' => 'Tidak ada data log absensi GTK pada periode ini.',
        ],
        [
            'key' => 'siswa',
            'title' => 'Log Absensi Siswa',
            'headerClass' => 'bg-success-600',
            'nameCol' => 'Nama Siswa',
            'fallbackName' => 'Siswa',
            'items' => $siswaLogs,
            'emptyText' => 'Tidak ada data log absensi Siswa pada periode ini.',
        ],
    ];
@endphp

<div x-data="{
    photoModal: false,
    photoSrc: '',
    photoName: '',
    photoMeta: '',
    openPhoto(src, name, meta) {
        if (!src) return;
        this.photoSrc = src;
        this.photoName = name || 'Foto Absensi';
        this.photoMeta = meta || '';
        this.photoModal = true;
    }
}" x-effect="window.__absensiPhotoModalOpen = photoModal">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        @foreach($panels as $panel)
            <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
                <div class="flex items-center justify-between px-5 py-3.5 {{ $panel['headerClass'] }} text-white">
                    <h4 class="text-xs sm:text-sm font-bold flex items-center gap-2">
                        @if($panel['key'] === 'gtk')
                            <x-svg.user-circle class="size-4" />
                        @else
                            <x-svg.users class="size-4" />
                        @endif
                        <span>{{ $panel['title'] }} ({{ $panel['items']->count() }})</span>
                    </h4>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-start text-xs">
                        <thead>
                            <tr class="border-b border-gray-100 bg-gray-50/70 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800/30">
                                <th class="py-3 px-4 text-start">{{ $panel['nameCol'] }}</th>
                                <th class="py-3 px-3 text-start">Waktu / Status</th>
                                <th class="py-3 px-3 text-center">Verifikasi</th>
                                <th class="py-3 px-4 text-end">Aksi / Foto</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse($panel['items'] as $log)
                                @php
                                    $id = data_get($log, 'id');
                                    $nama = ($panel['key'] === 'gtk'
                                        ? (data_get($log, 'nama_gtk') ?: data_get($log, 'nama_lengkap'))
                                        : (data_get($log, 'nama_siswa') ?: data_get($log, 'nama_lengkap'))) ?: $panel['fallbackName'];
                                    $tgl = data_get($log, 'tanggal');
                                    $jam = substr((string) data_get($log, 'jam'), 0, 5);
                                    $st = data_get($log, 'status', 'Hadir');
                                    $jenis = data_get($log, 'jenis', 'Masuk');
                                    $konf = data_get($log, 'status_konfirmasi', 'Disetujui');
                                    $fotoUrl = $resolveMediaUrl(data_get($log, 'foto'));
                                    $lampiranUrl = $resolveMediaUrl(data_get($log, 'lampiran'));
                                    $ket = data_get($log, 'keterangan') ?: data_get($log, 'device_info');
                                    $photoMetaText = trim(format_tanggal_indo($tgl) . ' • ' . $jam . ' • ' . $st . ' (' . $jenis . ')');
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
                                        <span class="inline-block mt-1 px-2 py-0.5 rounded text-[10px] font-bold {{ $badgeClass }}">{{ $st }} ({{ $jenis }})</span>
                                    </td>
                                    <td class="py-3 px-3 text-center">
                                        @if($konf === 'Pending' || $konf === 'Menunggu')
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-300">Menunggu</span>
                                        @elseif($konf === 'Disetujui')
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-300">Disetujui</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-300">Ditolak</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-end">
                                        <div class="inline-flex items-center justify-end gap-1.5">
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
                                                <button type="button"
                                                    @click="openPhoto({{ Js::from($fotoUrl) }}, {{ Js::from($nama) }}, {{ Js::from($photoMetaText) }})"
                                                    class="group relative inline-flex size-10 shrink-0 overflow-hidden rounded-xl border border-gray-200 bg-gray-100 shadow-theme-xs transition hover:border-brand-500 hover:ring-2 hover:ring-brand-500/25 dark:border-gray-700 dark:bg-gray-800 cursor-pointer"
                                                    title="Klik untuk perbesar foto absensi">
                                                    <img src="{{ $fotoUrl }}"
                                                         alt="Foto {{ $nama }}"
                                                         loading="lazy"
                                                         class="size-full object-cover"
                                                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';" />
                                                    <span style="display:none" class="size-full items-center justify-center text-gray-400">
                                                        <x-svg.camera class="size-4" />
                                                    </span>
                                                </button>
                                            @else
                                                <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl border border-dashed border-gray-200 bg-gray-50 text-gray-300 dark:border-gray-700 dark:bg-gray-800/60 dark:text-gray-600" title="Tidak ada foto">
                                                    <x-svg.camera class="size-4" />
                                                </span>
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
                                    <td colspan="4" class="py-8 text-center text-xs text-gray-400">{{ $panel['emptyText'] }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Modal Preview Foto Absensi -->
    <div x-cloak x-show="photoModal" @keydown.escape.window="photoModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-gray-900/75 backdrop-blur-xs" @click="photoModal = false"></div>
        <div class="relative w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-gray-900 z-10">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-3.5 dark:border-gray-800">
                <div class="min-w-0">
                    <h4 class="text-sm font-bold text-gray-800 dark:text-white truncate" x-text="photoName"></h4>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 truncate" x-text="photoMeta"></p>
                </div>
                <button type="button" @click="photoModal = false" class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-800 cursor-pointer">
                    <x-svg.x class="size-5" />
                </button>
            </div>
            <div class="bg-gray-950/5 p-4 dark:bg-gray-950/60 flex items-center justify-center">
                <img :src="photoSrc" :alt="photoName" class="max-h-[65vh] w-auto rounded-xl object-contain shadow-theme-sm" />
            </div>
            <div class="flex items-center justify-end gap-2 border-t border-gray-100 px-5 py-3 dark:border-gray-800">
                <a :href="photoSrc" target="_blank" rel="noopener noreferrer" class="rounded-xl border border-gray-200 px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">
                    Buka di Tab Baru
                </a>
                <button type="button" @click="photoModal = false" class="rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>
