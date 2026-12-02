@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{
    addModal: false,
    editModal: false,
    editAction: '',
    editSiswa: '',
    editMapel: '',
    editJenis: 'Formatif',
    editNilai: '',
    editKet: '',
    openEdit(btn) {
        const d = btn.dataset;
        this.editAction = d.action || '';
        this.editSiswa = d.siswa || '-';
        this.editMapel = d.mapel || '-';
        this.editJenis = d.jenis || 'Formatif';
        this.editNilai = d.nilai || '';
        this.editKet = d.ket || '';
        this.editModal = true;
    }
}">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Input dan pantau nilai formatif, sumatif, UTS, dan UAS siswa.</p>
        </div>
        <button type="button" @click="addModal = true" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-brand-500 px-4 text-xs sm:text-sm font-semibold text-white hover:bg-brand-600 shadow-theme-xs cursor-pointer">
            <x-svg.plus class="size-4" />
            <span>Input Nilai</span>
        </button>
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
                        <th class="py-3.5 px-4 text-start">Siswa</th>
                        <th class="py-3.5 px-4 text-start">Mapel &amp; Kelas</th>
                        <th class="py-3.5 px-4 text-center">Jenis Nilai</th>
                        <th class="py-3.5 px-4 text-center">Nilai</th>
                        <th class="py-3.5 px-4 text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($asesmen as $a)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                            <td class="py-3 px-4">
                                <div class="font-semibold text-gray-800 dark:text-white">{{ $a->nama_siswa ?: '-' }}</div>
                                @if(!empty($a->keterangan))
                                    <div class="text-[11px] text-gray-400">{{ $a->keterangan }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-300">{{ $a->nama_mapel ?: '-' }} ({{ $a->nama_kelas ?: '-' }})</td>
                            <td class="py-3 px-4 text-center">{{ $a->jenis_nilai }}</td>
                            <td class="py-3 px-4 text-center font-mono font-bold text-brand-600 dark:text-brand-400">{{ $a->nilai }}</td>
                            <td class="py-3 px-4 text-center">
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    <button type="button"
                                        data-action="{{ route('gtk.asesmen.update', $a->id) }}"
                                        data-siswa="{{ $a->nama_siswa ?: '-' }}"
                                        data-mapel="{{ ($a->nama_mapel ?: '-') . ' (' . ($a->nama_kelas ?: '-') . ')' }}"
                                        data-jenis="{{ $a->jenis_nilai }}"
                                        data-nilai="{{ $a->nilai }}"
                                        data-ket="{{ $a->keterangan ?? '' }}"
                                        @click="openEdit($el)"
                                        title="Edit Nilai"
                                        class="inline-flex size-9 items-center justify-center rounded-lg border border-warning-200 bg-warning-50 text-warning-700 hover:bg-warning-100 dark:border-warning-500/30 dark:bg-warning-500/15 dark:text-warning-300 cursor-pointer">
                                        <x-svg.pencil class="size-4" />
                                    </button>
                                    <form action="{{ route('gtk.asesmen.delete', $a->id) }}" method="POST" onsubmit="return confirm('Hapus nilai ini?')" class="inline">
                                        @csrf
                                        <button type="submit" title="Hapus Nilai" class="inline-flex size-9 items-center justify-center rounded-lg border border-error-200 bg-error-50 text-error-600 hover:bg-error-100 dark:border-error-500/30 dark:bg-error-500/15 dark:text-error-400 cursor-pointer">
                                            <x-svg.trash class="size-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-12"><x-common.empty-state title="Belum Ada Nilai Asesmen" description="Klik Input Nilai untuk menambahkan penilaian siswa." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($asesmen->hasPages())
            <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-800">{{ $asesmen->links() }}</div>
        @endif
    </div>

    <!-- Modal Input Nilai -->
    <div x-cloak x-show="addModal" @keydown.escape.window="addModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="addModal = false"></div>
        <div class="relative w-full max-w-md rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900 p-6 z-10">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-gray-800 dark:text-white">Input Nilai Asesmen</h3>
                <button type="button" @click="addModal = false" class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer"><x-svg.x class="size-5" /></button>
            </div>
            <form action="{{ route('gtk.asesmen.store') }}" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Siswa *</label>
                    <x-ui.searchable-select name="siswa_id" :options="$students->pluck('nama', 'id')->toArray()" placeholder="-- Pilih Siswa --" :required="true" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Mapel &amp; Kelas *</label>
                    <x-ui.searchable-select name="guru_mapel_id" :options="$guruMapel->mapWithKeys(fn ($gm) => [$gm->id => ($gm->nama_mapel . ' — ' . $gm->nama_kelas)])->toArray()" placeholder="-- Pilih Mapel & Kelas --" :required="true" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Jenis Nilai *</label>
                        <select name="jenis_nilai" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="Formatif">Formatif</option>
                            <option value="Sumatif">Sumatif</option>
                            <option value="UTS">UTS</option>
                            <option value="UAS">UAS</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Nilai (0-100) *</label>
                        <input type="number" name="nilai" min="0" max="100" step="0.1" required class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Keterangan</label>
                    <input type="text" name="keterangan" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addModal = false" class="min-h-11 px-4 rounded-xl text-xs font-semibold border border-gray-200 dark:border-gray-700 cursor-pointer">Batal</button>
                    <button type="submit" class="min-h-11 px-4 rounded-xl text-xs font-semibold bg-brand-500 text-white hover:bg-brand-600 cursor-pointer">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Nilai -->
    <div x-cloak x-show="editModal" @keydown.escape.window="editModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="editModal = false"></div>
        <div class="relative w-full max-w-md rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900 p-6 z-10">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-gray-800 dark:text-white">Edit Nilai Asesmen</h3>
                <button type="button" @click="editModal = false" class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer"><x-svg.x class="size-5" /></button>
            </div>
            <form :action="editAction" method="POST" class="space-y-3">
                @csrf
                <div class="rounded-xl border border-gray-100 bg-gray-50/80 p-3 text-xs dark:border-gray-800 dark:bg-white/[0.02]">
                    <div class="font-bold text-gray-800 dark:text-white" x-text="editSiswa"></div>
                    <div class="text-gray-500 dark:text-gray-400 mt-0.5" x-text="editMapel"></div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Jenis Nilai *</label>
                        <select name="jenis_nilai" x-model="editJenis" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="Formatif">Formatif</option>
                            <option value="Sumatif">Sumatif</option>
                            <option value="UTS">UTS</option>
                            <option value="UAS">UAS</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Nilai (0-100) *</label>
                        <input type="number" name="nilai" x-model="editNilai" min="0" max="100" step="0.1" required class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Keterangan</label>
                    <input type="text" name="keterangan" x-model="editKet" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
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
