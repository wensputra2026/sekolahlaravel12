@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{
    addModal: false,
    selectedMapel: '',
    selectedKelas: '',
    mapelKelasMap: @js($mapelKelasMap ?? []),
    allKelas: @js($allKelasOptions ?? []),
    get filteredKelas() {
        if (this.selectedMapel && this.mapelKelasMap[this.selectedMapel] && this.mapelKelasMap[this.selectedMapel].length) {
            return this.mapelKelasMap[this.selectedMapel];
        }
        return this.allKelas;
    },
    get targetSiswaCount() {
        if (this.selectedKelas) {
            const found = this.filteredKelas.find(k => String(k.id) === String(this.selectedKelas));
            return found ? found.siswa_count : 0;
        }
        return this.filteredKelas.reduce((sum, k) => sum + (k.siswa_count || 0), 0);
    },
    onMapelChange() {
        if (this.selectedKelas && !this.filteredKelas.some(k => String(k.id) === String(this.selectedKelas))) {
            this.selectedKelas = '';
        }
    }
}">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Bagikan modul ajar, video pembelajaran, dan bahan bacaan untuk siswa
                @if(!empty($activeYear))
                    &bull; T.A. <strong>{{ $activeYear->year }} ({{ $activeYear->semester }})</strong>
                @endif
                &bull; <strong>{{ number_format($totalSiswaTarget ?? 0) }}</strong> siswa aktif pada {{ count($allKelasOptions ?? []) }} kelas {{ !empty($hasGuruAssignments) ? 'ampu Anda' : 'aktif' }}.
            </p>
        </div>
        <button type="button" @click="addModal = true" class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2 text-xs sm:text-sm font-semibold text-white hover:bg-brand-600 transition cursor-pointer">
            <x-svg.plus class="size-4" />
            <span>Tambah Materi</span>
        </button>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">{{ session('error') }}</div>
    @endif

    <!-- Filter Materi (Keyword, Mapel, Kelas) -->
    <form method="GET" action="{{ url('gtk/materi') }}" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
        <div class="lg:col-span-4">
            <input type="text" name="keyword" value="{{ request('keyword') }}" placeholder="Cari judul atau deskripsi materi..."
                class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
        </div>
        <div class="lg:col-span-3">
            <select name="mata_pelajaran_id" onchange="this.form.submit()"
                class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                <option value="">Semua Mata Pelajaran ({{ $mapelList->count() }})</option>
                @foreach($mapelList as $mp)
                    <option value="{{ $mp->id }}" {{ (string) request('mata_pelajaran_id') === (string) $mp->id ? 'selected' : '' }}>{{ $mp->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="lg:col-span-3">
            <select name="kelas_id" onchange="this.form.submit()"
                class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                <option value="">Semua Kelas ({{ $kelasList->count() }})</option>
                @foreach($kelasList as $kl)
                    <option value="{{ $kl->id }}" {{ (string) request('kelas_id') === (string) $kl->id ? 'selected' : '' }}>
                        {{ $kl->nama }} ({{ $siswaCountByKelas[$kl->id] ?? 0 }} Siswa)
                    </option>
                @endforeach
            </select>
        </div>
        <div class="lg:col-span-2 flex items-center gap-2">
            <button type="submit" class="h-10 flex-1 rounded-xl bg-brand-500 px-3 text-xs font-semibold text-white hover:bg-brand-600 transition cursor-pointer">Filter</button>
            @if(request()->hasAny(['keyword', 'mata_pelajaran_id', 'kelas_id']))
                <a href="{{ url('gtk/materi') }}" class="h-10 inline-flex items-center justify-center rounded-xl border border-gray-200 px-3 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Reset</a>
            @endif
        </div>
    </form>

    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800/20">
                        <th class="py-3.5 px-4 text-start">Judul Materi</th>
                        <th class="py-3.5 px-4 text-start">Mata Pelajaran</th>
                        <th class="py-3.5 px-4 text-start">Kelas &amp; Target Siswa</th>
                        <th class="py-3.5 px-4 text-center">Lampiran</th>
                        <th class="py-3.5 px-4 text-center w-20">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($materi as $m)
                        @php
                            $targetCnt = $m->kelas_id ? ($siswaCountByKelas[$m->kelas_id] ?? 0) : ($totalSiswaTarget ?? 0);
                            $accessedCnt = $accessCounts[$m->id] ?? 0;
                        @endphp
                        <tr>
                            <td class="py-3 px-4">
                                <div class="font-semibold text-gray-800 dark:text-white">{{ $m->judul }}</div>
                                <div class="text-xs text-gray-400 line-clamp-1">{{ strip_tags($m->deskripsi ?: '-') }}</div>
                            </td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-300">{{ $m->nama_mapel ?: '-' }}</td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-300">
                                <div class="font-medium text-gray-800 dark:text-white/90">{{ $m->nama_kelas ?: 'Semua Kelas' }}</div>
                                <div class="text-[11px] text-gray-400">{{ $targetCnt }} siswa target &bull; {{ $accessedCnt }} mengakses</div>
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if($m->file_path)
                                    <a href="{{ asset($m->file_path) }}" target="_blank" class="text-xs font-semibold text-brand-600 hover:underline">Unduh File</a>
                                @elseif($m->link_url)
                                    <a href="{{ $m->link_url }}" target="_blank" class="text-xs font-semibold text-brand-600 hover:underline">Buka Tautan</a>
                                @else
                                    <span class="text-gray-400 text-xs">Teks</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                <form action="{{ route('gtk.materi.delete', $m->id) }}" method="POST" onsubmit="return confirm('Hapus materi ini?')">
                                    @csrf
                                    <button type="submit" class="p-1 text-error-600 cursor-pointer"><x-svg.trash class="size-4" /></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-12"><x-common.empty-state title="Belum Ada Materi" description="Unggah bahan ajar atau tautan modul pembelajaran untuk kelas Anda." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($materi->hasPages())
        <div>{{ $materi->links() }}</div>
    @endif

    <!-- Modal Tambah Materi Belajar dengan Cascading Filter Mapel -> Kelas -> Jumlah Siswa Aktif -->
    <div x-cloak x-show="addModal" @keydown.escape.window="addModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="addModal = false"></div>
        <div class="relative w-full max-w-lg rounded-2xl bg-white shadow-2xl dark:bg-gray-900 p-6 z-10 max-h-[90vh] overflow-y-auto">
            <h3 class="text-base font-bold text-gray-800 dark:text-white mb-1">Tambah Materi Belajar</h3>
            <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-4">
                Pilih Mata Pelajaran untuk memfilter otomatis Kelas &amp; jumlah Siswa aktif pada T.A. {{ $activeYear->year ?? '-' }} ({{ $activeYear->semester ?? '-' }}).
            </p>
            <form action="{{ route('gtk.materi.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Judul Materi *</label>
                    <input type="text" name="judul" required class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Mata Pelajaran *</label>
                        <select name="mata_pelajaran_id" x-model="selectedMapel" @change="onMapelChange()" required
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="">-- Pilih Mapel --</option>
                            @foreach($mapelList as $mp)
                                <option value="{{ $mp->id }}">{{ $mp->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Kelas Target</label>
                        <select name="kelas_id" x-model="selectedKelas"
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="">Semua Kelas Terkait</option>
                            <template x-for="kl in filteredKelas" :key="kl.id">
                                <option :value="kl.id" x-text="kl.nama + ' (' + kl.siswa_count + ' Siswa)'"></option>
                            </template>
                        </select>
                    </div>
                </div>
                <div class="rounded-xl border border-brand-200/70 bg-brand-50/60 px-3.5 py-2 text-[11px] font-semibold text-brand-800 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-300 flex items-center justify-between gap-2">
                    <span>Cakupan Target Siswa Aktif:</span>
                    <span x-text="targetSiswaCount + ' Siswa (' + (selectedKelas ? '1 Kelas' : filteredKelas.length + ' Kelas') + ')'"></span>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Tautan Video / Modul (Opsional)</label>
                    <input type="url" name="link_url" placeholder="https://..." class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Berkas (PDF/DOC/PPT)</label>
                    <input type="file" name="file_materi" class="w-full text-xs border border-gray-200 dark:border-gray-700 rounded-xl p-1.5" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Deskripsi</label>
                    <textarea name="deskripsi" rows="3" class="w-full rounded-xl border border-gray-200 bg-white p-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold border border-gray-200 dark:border-gray-700 cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-brand-500 text-white hover:bg-brand-600 cursor-pointer">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
