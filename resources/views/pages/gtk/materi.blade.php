@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{
    addModal: false,
    editModal: false,
    selectedMapel: '',
    selectedKelas: '',
    selectedSemester: @js($defaultSemester ?? 'Ganjil'),
    editData: {
        id: '',
        judul: '',
        mata_pelajaran_id: '',
        kelas_id: '',
        semester: @js($defaultSemester ?? 'Ganjil'),
        link_url: '',
        deskripsi: ''
    },
    mapelKelasMap: @js($mapelKelasMap ?? []),
    allKelas: @js($allKelasOptions ?? []),
    get filteredKelas() {
        if (this.selectedMapel && this.mapelKelasMap[this.selectedMapel] && this.mapelKelasMap[this.selectedMapel].length) {
            return this.mapelKelasMap[this.selectedMapel];
        }
        return this.allKelas;
    },
    get filteredEditKelas() {
        if (this.editData.mata_pelajaran_id && this.mapelKelasMap[this.editData.mata_pelajaran_id] && this.mapelKelasMap[this.editData.mata_pelajaran_id].length) {
            return this.mapelKelasMap[this.editData.mata_pelajaran_id];
        }
        return this.allKelas;
    },
    groupKelasByTingkat(list) {
        const order = { X: 1, XI: 2, XII: 3 };
        const map = {};
        (list || []).forEach(kl => {
            const tg = (kl.tingkat || 'Lainnya').toUpperCase();
            if (!map[tg]) map[tg] = { tingkat: tg, kelas: [], siswa_count: 0 };
            map[tg].kelas.push(kl);
            map[tg].siswa_count += (kl.siswa_count || 0);
        });
        return Object.values(map).sort((a, b) => (order[a.tingkat] || 99) - (order[b.tingkat] || 99) || a.tingkat.localeCompare(b.tingkat));
    },
    get filteredTingkatGroups() {
        return this.groupKelasByTingkat(this.filteredKelas);
    },
    get filteredEditTingkatGroups() {
        return this.groupKelasByTingkat(this.filteredEditKelas);
    },
    get targetSiswaCount() {
        if (this.selectedKelas && String(this.selectedKelas).startsWith('tingkat:')) {
            const tg = String(this.selectedKelas).slice(8).toUpperCase();
            const grp = this.filteredTingkatGroups.find(g => g.tingkat === tg);
            return grp ? grp.siswa_count : 0;
        }
        if (this.selectedKelas) {
            const found = this.filteredKelas.find(k => String(k.id) === String(this.selectedKelas));
            return found ? found.siswa_count : 0;
        }
        return this.filteredKelas.reduce((sum, k) => sum + (k.siswa_count || 0), 0);
    },
    get targetKelasSummary() {
        if (this.selectedKelas && String(this.selectedKelas).startsWith('tingkat:')) {
            const tg = String(this.selectedKelas).slice(8).toUpperCase();
            const grp = this.filteredTingkatGroups.find(g => g.tingkat === tg);
            return grp ? (grp.kelas.length + ' Kelas Tingkat ' + tg) : '0 Kelas';
        }
        if (this.selectedKelas) {
            return '1 Kelas';
        }
        return this.filteredKelas.length + ' Kelas';
    },
    onMapelChange() {
        if (!this.selectedKelas) return;
        if (String(this.selectedKelas).startsWith('tingkat:')) {
            const tg = String(this.selectedKelas).slice(8).toUpperCase();
            if (!this.filteredTingkatGroups.some(g => g.tingkat === tg)) {
                this.selectedKelas = '';
            }
            return;
        }
        if (!this.filteredKelas.some(k => String(k.id) === String(this.selectedKelas))) {
            this.selectedKelas = '';
        }
    },
    onEditMapelChange() {
        if (this.editData.kelas_id && !this.filteredEditKelas.some(k => String(k.id) === String(this.editData.kelas_id))) {
            this.editData.kelas_id = '';
        }
    },
    openAdd() {
        this.addModal = true;
        this.$nextTick(() => {
            const $ = window.jQuery;
            if ($ && $.fn && $.fn.summernote && $('#gtk-materi-add-editor').next('.note-editor').length) {
                $('#gtk-materi-add-editor').summernote('code', '');
            }
        });
    },
    openEdit(item) {
        this.editData = {
            id: item.id,
            judul: item.judul || '',
            mata_pelajaran_id: item.mata_pelajaran_id ? String(item.mata_pelajaran_id) : '',
            kelas_id: item.kelas_id ? String(item.kelas_id) : '',
            semester: item.semester || @js($defaultSemester ?? 'Ganjil'),
            link_url: item.link_url || '',
            deskripsi: item.deskripsi || ''
        };
        this.editModal = true;
        this.$nextTick(() => {
            const $ = window.jQuery;
            if ($ && $.fn && $.fn.summernote && $('#gtk-materi-edit-editor').next('.note-editor').length) {
                $('#gtk-materi-edit-editor').summernote('code', item.deskripsi || '');
            }
        });
    },
    syncEditor(selector) {
        const $ = window.jQuery;
        if ($ && $.fn && $.fn.summernote && $(selector).next('.note-editor').length) {
            $(selector).val($(selector).summernote('code'));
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
        <button type="button" @click="openAdd()" class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2 text-xs sm:text-sm font-semibold text-white hover:bg-brand-600 transition cursor-pointer">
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
    @if($errors->any())
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-xs text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">
            <ul class="list-disc ps-4 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Filter Materi (Keyword, Mapel, Kelas, Semester) -->
    <form method="GET" action="{{ url('gtk/materi') }}" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
        <div class="lg:col-span-3">
            <input type="text" name="keyword" value="{{ request('keyword') }}" placeholder="Cari judul atau isi materi..."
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
        <div class="lg:col-span-2">
            @php
                $kelasByTingkat = collect($kelasList)->groupBy(function ($kl) {
                    $t = strtoupper(trim((string) ($kl->tingkat ?? '')));
                    if ($t === '10') return 'X';
                    if ($t === '11') return 'XI';
                    if ($t === '12') return 'XII';
                    if ($t !== '') return $t;
                    if (preg_match('/^(XII|XI|X)\b/i', (string) $kl->nama, $m)) return strtoupper($m[1]);
                    return 'Lainnya';
                })->sortBy(fn ($items, $k) => ['X' => 1, 'XI' => 2, 'XII' => 3][$k] ?? 99);
            @endphp
            <select name="kelas_id" onchange="this.form.submit()"
                class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                <option value="">Semua Kelas ({{ $kelasList->count() }})</option>
                @if($kelasByTingkat->count() > 1)
                    <optgroup label="Filter per Tingkat">
                        @foreach($kelasByTingkat as $tg => $grp)
                            <option value="tingkat:{{ $tg }}" {{ request('kelas_id') === 'tingkat:' . $tg ? 'selected' : '' }}>
                                Semua Kelas {{ $tg }} ({{ $grp->count() }} Kelas)
                            </option>
                        @endforeach
                    </optgroup>
                @endif
                @foreach($kelasByTingkat as $tg => $grp)
                    <optgroup label="Kelas Tingkat {{ $tg }}">
                        @foreach($grp as $kl)
                            <option value="{{ $kl->id }}" {{ (string) request('kelas_id') === (string) $kl->id ? 'selected' : '' }}>
                                {{ $kl->nama }} ({{ $siswaCountByKelas[$kl->id] ?? 0 }} Siswa)
                            </option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </div>
        <div class="lg:col-span-2">
            <select name="semester" onchange="this.form.submit()"
                class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                <option value="">Semua Semester</option>
                <option value="Ganjil" {{ request('semester') === 'Ganjil' ? 'selected' : '' }}>Semester Ganjil</option>
                <option value="Genap" {{ request('semester') === 'Genap' ? 'selected' : '' }}>Semester Genap</option>
            </select>
        </div>
        <div class="lg:col-span-2 flex items-center gap-2">
            <button type="submit" class="h-10 flex-1 rounded-xl bg-brand-500 px-3 text-xs font-semibold text-white hover:bg-brand-600 transition cursor-pointer">Filter</button>
            @if(request()->hasAny(['keyword', 'mata_pelajaran_id', 'kelas_id', 'semester']))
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
                        <th class="py-3.5 px-4 text-start">Mata Pelajaran &amp; Semester</th>
                        <th class="py-3.5 px-4 text-start">Kelas &amp; Target Siswa</th>
                        <th class="py-3.5 px-4 text-center">Lampiran</th>
                        <th class="py-3.5 px-4 text-center w-24">Aksi</th>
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
                                <div class="text-xs text-gray-400 line-clamp-1">{{ Str::limit(trim(strip_tags((string) ($m->deskripsi ?: '-'))), 90) }}</div>
                            </td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-300">
                                <div>{{ $m->nama_mapel ?: '-' }}</div>
                                @if(!empty($m->semester))
                                    <span class="mt-1 inline-flex items-center rounded-md px-2 py-0.5 text-[10px] font-bold {{ $m->semester === 'Genap' ? 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-300' : 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300' }}">
                                        Semester {{ $m->semester }}
                                    </span>
                                @endif
                            </td>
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
                                    <span class="inline-flex items-center rounded-md bg-gray-100 px-2 py-0.5 text-[11px] font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-300">Materi Teks</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <button type="button" @click="openEdit({{ Js::from($m) }})"
                                        class="p-1.5 rounded-lg text-brand-600 hover:bg-brand-50 dark:text-brand-400 dark:hover:bg-brand-500/10 cursor-pointer" title="Edit Materi">
                                        <x-svg.edit class="size-4" />
                                    </button>
                                    <form action="{{ route('gtk.materi.delete', $m->id) }}" method="POST" onsubmit="return confirm('Hapus materi ini?')">
                                        @csrf
                                        <button type="submit" class="p-1.5 rounded-lg text-error-600 hover:bg-error-50 dark:text-error-400 dark:hover:bg-error-500/10 cursor-pointer" title="Hapus Materi">
                                            <x-svg.trash class="size-4" />
                                        </button>
                                    </form>
                                </div>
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

    <!-- Modal Tambah Materi Belajar dengan Editor & Semester -->
    <div x-cloak x-show="addModal" @keydown.escape.window="addModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="addModal = false"></div>
        <div class="relative w-full max-w-3xl rounded-2xl bg-white shadow-2xl dark:bg-gray-900 p-6 z-10 max-h-[90vh] overflow-y-auto">
            <div class="flex items-start justify-between gap-3 mb-3">
                <div>
                    <h3 class="text-base font-bold text-gray-800 dark:text-white">Tambah Materi Belajar</h3>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                        Pilih Mata Pelajaran untuk memfilter otomatis Kelas &amp; jumlah Siswa aktif pada T.A. {{ $activeYear->year ?? '-' }} ({{ $activeYear->semester ?? '-' }}).
                    </p>
                </div>
                <button type="button" @click="addModal = false" class="text-gray-400 hover:text-gray-600 cursor-pointer"><x-svg.x class="size-5" /></button>
            </div>
            <form action="{{ route('gtk.materi.store') }}" method="POST" enctype="multipart/form-data" @submit="syncEditor('#gtk-materi-add-editor')" class="space-y-3.5">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Judul Materi *</label>
                    <input type="text" name="judul" required placeholder="Contoh: Bab 1 - Memahami Makna Teks Deskripsi" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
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
                            <option value="">Semua Tingkat &amp; Kelas Terkait</option>
                            <optgroup label="Semua Kelas per Tingkat" x-show="filteredTingkatGroups.length > 0">
                                <template x-for="tg in filteredTingkatGroups" :key="'add-tg-' + tg.tingkat">
                                    <option :value="'tingkat:' + tg.tingkat" x-text="'Semua Kelas ' + tg.tingkat + ' (' + tg.kelas.length + ' Kelas • ' + tg.siswa_count + ' Siswa)'"></option>
                                </template>
                            </optgroup>
                            <template x-for="tg in filteredTingkatGroups" :key="'add-grp-' + tg.tingkat">
                                <optgroup :label="'Kelas Tingkat ' + tg.tingkat">
                                    <template x-for="kl in tg.kelas" :key="kl.id">
                                        <option :value="String(kl.id)" x-text="kl.nama + ' (' + kl.siswa_count + ' Siswa)'"></option>
                                    </template>
                                </optgroup>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Semester *</label>
                        <select name="semester" x-model="selectedSemester" required
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="Ganjil">Semester Ganjil (1)</option>
                            <option value="Genap">Semester Genap (2)</option>
                        </select>
                    </div>
                </div>
                <div class="rounded-xl border border-brand-200/70 bg-brand-50/60 px-3.5 py-2 text-[11px] font-semibold text-brand-800 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-300 flex items-center justify-between gap-2">
                    <span>Cakupan Target Siswa Aktif:</span>
                    <span x-text="targetSiswaCount + ' Siswa (' + targetKelasSummary + ')'"></span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Tautan Video / Modul (Opsional)</label>
                        <input type="url" name="link_url" placeholder="https://..." class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Berkas (PDF/DOC/PPT, Maks 20MB)</label>
                        <input type="file" name="file_materi" class="w-full h-10 text-xs border border-gray-200 dark:border-gray-700 rounded-xl p-1.5 bg-white dark:bg-gray-800" />
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Isi / Deskripsi Materi (Rich Text Editor)</label>
                    <div class="rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
                        <textarea id="gtk-materi-add-editor" name="deskripsi" rows="6" class="w-full p-3 text-xs dark:bg-gray-800 dark:text-white"></textarea>
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold border border-gray-200 dark:border-gray-700 cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-brand-500 text-white hover:bg-brand-600 cursor-pointer">Simpan Materi</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Materi Belajar -->
    <div x-cloak x-show="editModal" @keydown.escape.window="editModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="editModal = false"></div>
        <div class="relative w-full max-w-3xl rounded-2xl bg-white shadow-2xl dark:bg-gray-900 p-6 z-10 max-h-[90vh] overflow-y-auto">
            <div class="flex items-start justify-between gap-3 mb-3">
                <div>
                    <h3 class="text-base font-bold text-gray-800 dark:text-white">Edit Materi Belajar</h3>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">Perbarui judul, semester, lampiran, atau isi materi untuk siswa.</p>
                </div>
                <button type="button" @click="editModal = false" class="text-gray-400 hover:text-gray-600 cursor-pointer"><x-svg.x class="size-5" /></button>
            </div>
            <form :action="'{{ url('gtk/materi/update') }}/' + editData.id" method="POST" enctype="multipart/form-data" @submit="syncEditor('#gtk-materi-edit-editor')" class="space-y-3.5">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Judul Materi *</label>
                    <input type="text" name="judul" x-model="editData.judul" required class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Mata Pelajaran *</label>
                        <select name="mata_pelajaran_id" x-model="editData.mata_pelajaran_id" @change="onEditMapelChange()" required
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="">-- Pilih Mapel --</option>
                            @foreach($mapelList as $mp)
                                <option value="{{ $mp->id }}">{{ $mp->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Kelas Target</label>
                        <select name="kelas_id" x-model="editData.kelas_id"
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="">Semua Kelas Terkait</option>
                            <template x-for="tg in filteredEditTingkatGroups" :key="'edit-grp-' + tg.tingkat">
                                <optgroup :label="'Kelas Tingkat ' + tg.tingkat">
                                    <template x-for="kl in tg.kelas" :key="kl.id">
                                        <option :value="String(kl.id)" x-text="kl.nama + ' (' + kl.siswa_count + ' Siswa)'"></option>
                                    </template>
                                </optgroup>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Semester *</label>
                        <select name="semester" x-model="editData.semester" required
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="Ganjil">Semester Ganjil (1)</option>
                            <option value="Genap">Semester Genap (2)</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Tautan Video / Modul (Opsional)</label>
                        <input type="url" name="link_url" x-model="editData.link_url" placeholder="https://..." class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Ganti Berkas (Kosongkan jika tetap)</label>
                        <input type="file" name="file_materi" class="w-full h-10 text-xs border border-gray-200 dark:border-gray-700 rounded-xl p-1.5 bg-white dark:bg-gray-800" />
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Isi / Deskripsi Materi (Rich Text Editor)</label>
                    <div class="rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
                        <textarea id="gtk-materi-edit-editor" name="deskripsi" rows="6" class="w-full p-3 text-xs dark:bg-gray-800 dark:text-white"></textarea>
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold border border-gray-200 dark:border-gray-700 cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-brand-500 text-white hover:bg-brand-600 cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<x-common.summernote-init
    selector="#gtk-materi-add-editor"
    :height="220"
    :uploadUrl="route('gtk.materi.upload_image')"
    placeholder="Tuliskan materi belajar, rangkuman, panduan tugas, atau sisipkan gambar dan tabel di sini..."
/>
<x-common.summernote-init
    selector="#gtk-materi-edit-editor"
    :height="220"
    :uploadUrl="route('gtk.materi.upload_image')"
    placeholder="Perbarui isi materi belajar di sini..."
/>
@endsection
