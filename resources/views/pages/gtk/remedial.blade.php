@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{
    addModal: false,
    editModal: false,
    editAction: '',
    editSiswa: '',
    editMapel: '',
    editJenis: 'Remedial',
    editBentuk: '',
    editNilaiAwal: '-',
    editNilaiHasil: '',
    editTanggal: '{{ now()->toDateString() }}',
    openEdit(btn) {
        const d = btn.dataset;
        this.editAction = d.action || '';
        this.editSiswa = d.siswa || '-';
        this.editMapel = d.mapel || '-';
        this.editJenis = d.jenis || 'Remedial';
        this.editBentuk = d.bentuk || '';
        this.editNilaiAwal = d.nilaiAwal || '-';
        this.editNilaiHasil = d.nilaiHasil || '';
        this.editTanggal = d.tanggal || '{{ now()->toDateString() }}';
        this.editModal = true;
    }
}">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Catat tindak lanjut remedial &amp; pengayaan sebagai bukti proses. Hasil Remedial otomatis menyinkronkan Nilai Akhir di <strong>Penilaian &amp; Ekspor e-Rapor</strong>.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('gtk.erapor.index', array_filter(['guru_mapel_id' => $filterGmId ?: null, 'tab' => 'olah'])) }}"
               class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                <span>Lihat Nilai &amp; e-Rapor</span>
            </a>
            <button type="button" @click="addModal = true" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-brand-500 px-4 text-xs sm:text-sm font-semibold text-white hover:bg-brand-600 shadow-theme-xs cursor-pointer">
                <x-svg.plus class="size-4" />
                <span>Tambah Remedial/Pengayaan</span>
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">{{ session('error') }}</div>
    @endif

    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800/20">
                        <th class="py-3.5 px-4 text-start">Tanggal</th>
                        <th class="py-3.5 px-4 text-start">Siswa &amp; Mapel</th>
                        <th class="py-3.5 px-4 text-center">Jenis</th>
                        <th class="py-3.5 px-4 text-start">Bentuk Kegiatan</th>
                        <th class="py-3.5 px-4 text-center">Awal / Hasil</th>
                        <th class="py-3.5 px-4 text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($remedial as $r)
                        @php $tglPelaksanaan = $r->tanggal_pelaksanaan ?? (!empty($r->created_at) ? substr((string) $r->created_at, 0, 10) : '-'); @endphp
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                            <td class="py-3 px-4 whitespace-nowrap text-xs font-mono text-gray-600 dark:text-gray-300">{{ $tglPelaksanaan }}</td>
                            <td class="py-3 px-4">
                                <div class="font-semibold text-gray-800 dark:text-white">{{ $r->nama_siswa ?: '-' }}</div>
                                <div class="text-xs text-gray-400">{{ $r->nama_kelas ?: '' }} {{ $r->nama_mapel ? '• ' . $r->nama_mapel : '' }}</div>
                                <div class="text-[11px] text-gray-500 dark:text-gray-400">{{ $r->judul_asesmen ?: ($r->jenis_nilai ?? '-') }}</div>
                            </td>
                            <td class="py-3 px-4 text-center"><span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ strtolower($r->jenis ?? '') === 'pengayaan' ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400' : 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300' }}">{{ $r->jenis }}</span></td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-300">{{ $r->bentuk_kegiatan }}</td>
                            <td class="py-3 px-4 text-center font-mono">{{ $r->nilai_awal ?? '-' }} &rarr; <strong class="text-brand-600 dark:text-brand-400">{{ $r->nilai_hasil ?? '-' }}</strong></td>
                            <td class="py-3 px-4 text-center">
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    <button type="button"
                                        data-action="{{ route('gtk.remedial.update', $r->id) }}"
                                        data-siswa="{{ $r->nama_siswa ?: '-' }}"
                                        data-mapel="{{ $r->nama_mapel ?: '-' }}"
                                        data-jenis="{{ $r->jenis ?: 'Remedial' }}"
                                        data-bentuk="{{ $r->bentuk_kegiatan ?? '' }}"
                                        data-nilai-awal="{{ $r->nilai_awal ?? '-' }}"
                                        data-nilai-hasil="{{ $r->nilai_hasil ?? '' }}"
                                        data-tanggal="{{ $tglPelaksanaan !== '-' ? $tglPelaksanaan : now()->toDateString() }}"
                                        @click="openEdit($el)"
                                        title="Edit Remedial/Pengayaan"
                                        class="inline-flex size-9 items-center justify-center rounded-lg border border-warning-200 bg-warning-50 text-warning-700 hover:bg-warning-100 dark:border-warning-500/30 dark:bg-warning-500/15 dark:text-warning-300 cursor-pointer">
                                        <x-svg.pencil class="size-4" />
                                    </button>
                                    <form action="{{ route('gtk.remedial.delete', $r->id) }}" method="POST" onsubmit="return confirm('Hapus data ini?')" class="inline">
                                        @csrf
                                        <button type="submit" title="Hapus Data" class="inline-flex size-9 items-center justify-center rounded-lg border border-error-200 bg-error-50 text-error-600 hover:bg-error-100 dark:border-error-500/30 dark:bg-error-500/15 dark:text-error-400 cursor-pointer">
                                            <x-svg.trash class="size-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-12"><x-common.empty-state title="Belum Ada Data Remedial" description="Tambahkan catatan remedial atau pengayaan siswa." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Tambah Remedial -->
    <div x-cloak x-show="addModal" @keydown.escape.window="addModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="addModal = false"></div>
        <div class="relative w-full max-w-md rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900 p-6 z-10">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-gray-800 dark:text-white">Tambah Remedial / Pengayaan</h3>
                <button type="button" @click="addModal = false" class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer"><x-svg.x class="size-5" /></button>
            </div>
            <form action="{{ route('gtk.remedial.store') }}" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Data Penilaian Siswa *</label>
                    <x-ui.searchable-select name="penilaian_siswa_id" :options="$penilaianList->mapWithKeys(fn ($pl) => [$pl->id => ($pl->nama_siswa . ' — ' . ($pl->nama_kelas ?? '') . ' (' . ($pl->judul_asesmen ?: $pl->jenis_nilai) . ': ' . $pl->nilai . ')')])->toArray()" placeholder="-- Pilih Penilaian Siswa --" :required="true" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Tanggal Pelaksanaan *</label>
                    <input type="date" name="tanggal_pelaksanaan" value="{{ now()->toDateString() }}" required class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Jenis *</label>
                        <select name="jenis" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="Remedial">Remedial</option>
                            <option value="Pengayaan">Pengayaan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Nilai Hasil</label>
                        <input type="number" name="nilai_hasil" min="0" max="100" step="0.1" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Tanggal Pelaksanaan</label>
                    <input type="date" name="tanggal_pelaksanaan" x-model="editTanggal" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Bentuk Kegiatan *</label>
                    <input type="text" name="bentuk_kegiatan" required placeholder="Tes ulang / tugas terstruktur" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addModal = false" class="min-h-11 px-4 rounded-xl text-xs font-semibold border border-gray-200 dark:border-gray-700 cursor-pointer">Batal</button>
                    <button type="submit" class="min-h-11 px-4 rounded-xl text-xs font-semibold bg-brand-500 text-white hover:bg-brand-600 cursor-pointer">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Remedial -->
    <div x-cloak x-show="editModal" @keydown.escape.window="editModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="editModal = false"></div>
        <div class="relative w-full max-w-md rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900 p-6 z-10">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-gray-800 dark:text-white">Edit Remedial / Pengayaan</h3>
                <button type="button" @click="editModal = false" class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer"><x-svg.x class="size-5" /></button>
            </div>
            <form :action="editAction" method="POST" class="space-y-3">
                @csrf
                <div class="rounded-xl border border-gray-100 bg-gray-50/80 p-3 text-xs dark:border-gray-800 dark:bg-white/[0.02]">
                    <div class="font-bold text-gray-800 dark:text-white" x-text="editSiswa"></div>
                    <div class="text-gray-500 dark:text-gray-400 mt-0.5"><span x-text="editMapel"></span> &bull; Nilai Awal: <strong x-text="editNilaiAwal"></strong></div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Jenis *</label>
                        <select name="jenis" x-model="editJenis" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="Remedial">Remedial</option>
                            <option value="Pengayaan">Pengayaan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Nilai Hasil (0-100)</label>
                        <input type="number" name="nilai_hasil" x-model="editNilaiHasil" min="0" max="100" step="0.1" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Tanggal Pelaksanaan</label>
                    <input type="date" name="tanggal_pelaksanaan" x-model="editTanggal" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Bentuk Kegiatan *</label>
                    <input type="text" name="bentuk_kegiatan" x-model="editBentuk" required class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editModal = false" class="min-h-11 px-4 rounded-xl text-xs font-semibold border border-gray-200 dark:border-gray-700 cursor-pointer">Batal</button>
                    <button type="submit" class="min-h-11 px-4 rounded-xl text-xs font-semibold bg-brand-500 text-white hover:bg-brand-600 cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
