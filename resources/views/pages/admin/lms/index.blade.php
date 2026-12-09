@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{
    addModal: false,
    editModal: false,
    editData: { id: '', judul: '', deskripsi: '', gtk_id: '', mata_pelajaran_id: '', kelas_id: '', semester: @js($defaultSemester ?? 'Ganjil'), tipe: 'file', link_url: '', is_active: true },
    openAdd() {
        this.addModal = true;
        this.$nextTick(() => {
            const $ = window.jQuery;
            if ($ && $.fn && $.fn.summernote && $('#admin-materi-add-editor').next('.note-editor').length) {
                $('#admin-materi-add-editor').summernote('code', '');
            }
        });
    },
    openEdit(item) {
        this.editData = {
            id: item.id,
            judul: item.judul || '',
            deskripsi: item.deskripsi || '',
            gtk_id: item.gtk_id || '',
            mata_pelajaran_id: item.mata_pelajaran_id || '',
            kelas_id: item.kelas_id || '',
            semester: item.semester || @js($defaultSemester ?? 'Ganjil'),
            tipe: item.tipe || 'file',
            link_url: item.link_url || '',
            is_active: Number(item.is_active ?? 1) === 1
        };
        this.editModal = true;
        this.$nextTick(() => {
            const $ = window.jQuery;
            if ($ && $.fn && $.fn.summernote && $('#admin-materi-edit-editor').next('.note-editor').length) {
                $('#admin-materi-edit-editor').summernote('code', item.deskripsi || '');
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

    <!-- Page Header & Breadcrumb -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">
                Materi Belajar (Learning Management System)
            </h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Monitoring bahan ajar, modul digital, video, interaksi siswa, dan tugas dari seluruh guru.
            </p>
        </div>
    </div>

    <!-- 3 KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-400">Total Materi LMS</span>
                <p class="mt-1 text-2xl font-extrabold text-gray-900 dark:text-white">{{ number_format($summary['total'] ?? $materi->total()) }}</p>
            </div>
            <span class="flex size-11 items-center justify-center rounded-2xl bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                <x-svg.book class="size-5" />
            </span>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-400">Materi Aktif</span>
                <p class="mt-1 text-2xl font-extrabold text-success-600 dark:text-success-400">{{ number_format($summary['aktif'] ?? 0) }}</p>
            </div>
            <span class="flex size-11 items-center justify-center rounded-2xl bg-success-50 text-success-600 dark:bg-success-500/15 dark:text-success-400">
                <x-svg.check class="size-5" />
            </span>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-400">Draft / Nonaktif</span>
                <p class="mt-1 text-2xl font-extrabold text-warning-600 dark:text-warning-400">{{ number_format($summary['draft'] ?? 0) }}</p>
            </div>
            <span class="flex size-11 items-center justify-center rounded-2xl bg-warning-50 text-warning-600 dark:bg-warning-500/15 dark:text-warning-400">
                <x-svg.file class="size-5" />
            </span>
        </div>
    </div>

    <!-- Alert Notifications -->
    @if(session('success'))
        <div class="flex items-center justify-between rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300" role="alert">
            <div class="flex items-center gap-3">
                <span class="flex size-8 items-center justify-center rounded-lg bg-success-500 text-white shrink-0">
                    <x-svg.check class="size-4" />
                </span>
                <span class="font-medium">{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-success-600 hover:text-success-800 dark:text-success-400 cursor-pointer">
                <x-svg.x class="size-5" />
            </button>
        </div>
    @endif

    <!-- Data Table Container -->
    <div class="w-full max-w-full overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">

        <!-- Top Table Controls -->
        <div class="flex flex-col gap-4 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 border-b border-gray-100 dark:border-gray-800">
            <form action="{{ url('admin/materi') }}" method="GET" class="flex flex-wrap items-center gap-3 w-full sm:w-auto">
                <div class="relative w-full sm:w-64">
                    <input type="text" name="keyword" value="{{ $keyword }}" placeholder="Cari judul / guru / mapel..."
                        class="h-10 w-full rounded-xl border border-gray-200 bg-gray-50/50 ps-10 pe-4 text-xs sm:text-sm text-gray-800 placeholder-gray-400 transition focus:border-brand-500 focus:bg-white focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    <span class="absolute inset-y-0 start-0 flex items-center ps-3 text-gray-400">
                        <x-svg.search class="size-4" />
                    </span>
                </div>

                <div class="w-full sm:w-44">
                    <select name="kelas_id" onchange="this.form.submit()"
                        class="h-10 w-full rounded-xl border border-gray-200 bg-gray-50/50 px-3 text-xs sm:text-sm text-gray-800 transition focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <option value="">Semua Kelas</option>
                        @foreach($kelasList as $k)
                            <option value="{{ $k->id }}" {{ (string) $kelas_id === (string) $k->id ? 'selected' : '' }}>{{ $k->nama }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="w-full sm:w-40">
                    <select name="semester" onchange="this.form.submit()"
                        class="h-10 w-full rounded-xl border border-gray-200 bg-gray-50/50 px-3 text-xs sm:text-sm text-gray-800 transition focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <option value="">Semua Semester</option>
                        <option value="Ganjil" {{ ($semester ?? '') === 'Ganjil' ? 'selected' : '' }}>Semester Ganjil</option>
                        <option value="Genap" {{ ($semester ?? '') === 'Genap' ? 'selected' : '' }}>Semester Genap</option>
                    </select>
                </div>

                @if($keyword || $kelas_id || !empty($semester))
                    <a href="{{ url('admin/materi') }}" class="px-3 py-2 text-xs font-semibold text-gray-500 hover:text-gray-700 dark:text-gray-400">
                        Reset
                    </a>
                @endif
            </form>

            <button type="button" @click="openAdd()"
                class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2 text-xs sm:text-sm font-medium text-white shadow-theme-xs hover:bg-brand-600 transition cursor-pointer shrink-0">
                <x-svg.plus class="size-4" />
                <span>Tambah Materi</span>
            </button>
        </div>

        <!-- Table View -->
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:border-gray-800 dark:bg-gray-800/20 dark:text-gray-400">
                        <th class="py-3.5 px-4 text-center w-12">No</th>
                        <th class="py-3.5 px-4 text-start">Judul Materi</th>
                        <th class="py-3.5 px-4 text-start">Guru & Mapel</th>
                        <th class="py-3.5 px-4 text-center">Kelas</th>
                        <th class="py-3.5 px-4 text-center">Tipe & Sumber</th>
                        <th class="py-3.5 px-4 text-center">Interaksi</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($materi as $idx => $m)
                        @php
                            $tipeLabel = strtoupper($m->tipe ?: ($m->file_path ? 'FILE' : ($m->link_url ? 'LINK' : 'TEKS')));
                        @endphp
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition">
                            <td class="py-3 px-4 text-center text-gray-400 font-medium">
                                {{ $materi->firstItem() + $idx }}
                            </td>
                            <td class="py-3 px-4">
                                <span class="font-semibold text-gray-800 dark:text-white block">
                                    {{ $m->judul }}
                                </span>
                                @if($m->deskripsi)
                                    <span class="text-xs text-gray-400 line-clamp-1 mt-0.5">
                                        {{ strip_tags($m->deskripsi) }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4">
                                <span class="font-semibold text-gray-800 dark:text-white block">{{ $m->nama_guru ?: '-' }}</span>
                                <span class="text-xs text-gray-500 dark:text-gray-400">{{ $m->nama_mapel ?: '-' }}</span>
                                @if(!empty($m->semester))
                                    <span class="ms-1 inline-flex items-center rounded bg-brand-50 px-1.5 py-0.5 text-[10px] font-bold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                                        Sem. {{ $m->semester }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-400">
                                    {{ $m->nama_kelas ?: 'Semua' }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <div class="flex flex-col items-center gap-1">
                                    <span class="inline-flex items-center rounded bg-gray-100 px-2 py-0.5 text-[10px] font-bold uppercase text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                        {{ $tipeLabel }}
                                    </span>
                                    @if(!empty($m->resource_url))
                                        <a href="{{ $m->resource_url }}" target="_blank" class="inline-flex items-center gap-1 text-xs font-semibold text-brand-600 dark:text-brand-400 hover:underline">
                                            @if($m->file_path)
                                                <x-svg.download class="size-3.5" />
                                                <span>Unduh Berkas</span>
                                            @else
                                                <x-svg.link class="size-3.5" />
                                                <span>Buka Tautan</span>
                                            @endif
                                        </a>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5 text-xs">
                                    <span class="rounded-lg bg-gray-100 px-2 py-0.5 font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-300" title="Total Akses Siswa">
                                        {{ $m->akses_count ?? 0 }} Akses
                                    </span>
                                    <span class="rounded-lg bg-brand-50 px-2 py-0.5 font-semibold text-brand-700 dark:bg-brand-500/10 dark:text-brand-400" title="Total Diskusi/Komentar">
                                        {{ $m->komentar_count ?? 0 }} Diskusi
                                    </span>
                                </div>
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if(!isset($m->is_active) || $m->is_active)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-success-50 px-2.5 py-0.5 text-[11px] font-semibold text-success-700 dark:bg-success-500/15 dark:text-success-400">
                                        <span class="size-1.5 rounded-full bg-success-500"></span>
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-gray-100 px-2.5 py-0.5 text-[11px] font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-400">
                                        Draft
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <button type="button" @click="openEdit({{ Js::from($m) }})"
                                        class="flex size-7 items-center justify-center rounded-lg text-brand-600 hover:bg-brand-50 dark:text-brand-400 dark:hover:bg-brand-500/10 transition cursor-pointer" title="Edit">
                                        <x-svg.edit class="size-4" />
                                    </button>
                                    <form action="{{ url('admin/materi/delete/' . $m->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus materi ini?')">
                                        @csrf
                                        <button type="submit" class="flex size-7 items-center justify-center rounded-lg text-error-600 hover:bg-error-50 dark:text-error-400 dark:hover:bg-error-500/10 transition cursor-pointer" title="Hapus">
                                            <x-svg.trash class="size-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12">
                                <x-common.empty-state
                                    title="Belum Ada Materi Belajar"
                                    description="Belum ada modul atau materi pembelajaran yang diunggah oleh guru."
                                    icon="book"
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($materi->hasPages())
            <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-800">
                {{ $materi->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Tambah Materi -->
    <div x-cloak x-show="addModal" @keydown.escape.window="addModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="addModal = false"></div>
        <div class="relative w-full max-w-3xl rounded-2xl bg-white shadow-2xl dark:bg-gray-900 max-h-[90vh] overflow-y-auto z-10">
            <div class="flex items-center justify-between p-5 border-b border-gray-100 dark:border-gray-800">
                <h3 class="text-base font-bold text-gray-800 dark:text-white">Tambah Materi Belajar</h3>
                <button type="button" @click="addModal = false" class="text-gray-400 hover:text-gray-600 cursor-pointer"><x-svg.x class="size-5" /></button>
            </div>
            <form action="{{ route('admin.materi.store') }}" method="POST" enctype="multipart/form-data" @submit="syncEditor('#admin-materi-add-editor')" class="p-5 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Judul Materi *</label>
                    <input type="text" name="judul" required class="w-full h-10 rounded-xl border border-gray-300 bg-transparent px-3 text-xs text-gray-800 dark:border-gray-700 dark:text-white">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Mata Pelajaran</label>
                        <select name="mata_pelajaran_id" class="w-full h-10 rounded-xl border border-gray-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            <option value="">-- Pilih Mapel --</option>
                            @foreach($mapelList ?? [] as $mp)
                                <option value="{{ $mp->id }}">{{ $mp->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Kelas Target</label>
                        @php
                            $adminKelasByTingkat = collect($kelasList)->groupBy(function ($k) {
                                $t = strtoupper(trim((string) ($k->tingkat ?? '')));
                                if ($t === '10') return 'X';
                                if ($t === '11') return 'XI';
                                if ($t === '12') return 'XII';
                                if ($t !== '') return $t;
                                if (preg_match('/^(XII|XI|X)\b/i', (string) $k->nama, $m)) return strtoupper($m[1]);
                                return 'Lainnya';
                            })->sortBy(fn ($items, $tg) => ['X' => 1, 'XI' => 2, 'XII' => 3][$tg] ?? 99);
                        @endphp
                        <select name="kelas_id" class="w-full h-10 rounded-xl border border-gray-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            <option value="">Semua Tingkat &amp; Kelas</option>
                            @if($adminKelasByTingkat->count() > 0)
                                <optgroup label="Semua Kelas per Tingkat">
                                    @foreach($adminKelasByTingkat as $tg => $grp)
                                        <option value="tingkat:{{ $tg }}">Semua Kelas {{ $tg }} ({{ $grp->count() }} Kelas)</option>
                                    @endforeach
                                </optgroup>
                            @endif
                            @foreach($adminKelasByTingkat as $tg => $grp)
                                <optgroup label="Kelas Tingkat {{ $tg }}">
                                    @foreach($grp as $k)
                                        <option value="{{ $k->id }}">{{ $k->nama }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Semester *</label>
                        <select name="semester" required class="w-full h-10 rounded-xl border border-gray-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            <option value="Ganjil" {{ ($defaultSemester ?? 'Ganjil') === 'Ganjil' ? 'selected' : '' }}>Semester Ganjil (1)</option>
                            <option value="Genap" {{ ($defaultSemester ?? 'Ganjil') === 'Genap' ? 'selected' : '' }}>Semester Genap (2)</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Guru Pengampu</label>
                        <select name="gtk_id" class="w-full h-10 rounded-xl border border-gray-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            <option value="">-- Pilih Guru --</option>
                            @foreach($gtkList ?? [] as $g)
                                <option value="{{ $g->id }}">{{ $g->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Tipe Materi</label>
                        <select name="tipe" class="w-full h-10 rounded-xl border border-gray-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            <option value="file">Dokumen / Berkas</option>
                            <option value="video">Video Pembelajaran</option>
                            <option value="link">Tautan Eksternal</option>
                            <option value="teks">Bacaan / Teks</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Tautan Video / Modul (Opsional)</label>
                        <input type="url" name="link_url" placeholder="https://..." class="w-full h-10 rounded-xl border border-gray-300 bg-transparent px-3 text-xs text-gray-800 dark:border-gray-700 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Unggah Berkas (PDF/DOC/PPT/ZIP, maks 10MB)</label>
                        <input type="file" name="file_materi" class="w-full h-10 text-xs text-gray-500 border border-gray-200 dark:border-gray-700 rounded-xl p-1.5">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Isi / Deskripsi Materi (Rich Text Editor)</label>
                    <div class="rounded-xl border border-gray-300 dark:border-gray-700 overflow-hidden">
                        <textarea id="admin-materi-add-editor" name="deskripsi" rows="6" class="w-full p-3 text-xs text-gray-800 dark:text-white"></textarea>
                    </div>
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-medium text-gray-700 dark:text-gray-300 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" checked class="rounded border-gray-300 text-brand-500">
                    <span>Aktifkan & Tampilkan ke Siswa</span>
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold border border-gray-200 text-gray-600 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-brand-500 text-white hover:bg-brand-600 cursor-pointer">Simpan Materi</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Materi -->
    <div x-cloak x-show="editModal" @keydown.escape.window="editModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="editModal = false"></div>
        <div class="relative w-full max-w-3xl rounded-2xl bg-white shadow-2xl dark:bg-gray-900 max-h-[90vh] overflow-y-auto z-10">
            <div class="flex items-center justify-between p-5 border-b border-gray-100 dark:border-gray-800">
                <h3 class="text-base font-bold text-gray-800 dark:text-white">Edit Materi Belajar</h3>
                <button type="button" @click="editModal = false" class="text-gray-400 hover:text-gray-600 cursor-pointer"><x-svg.x class="size-5" /></button>
            </div>
            <form :action="'{{ url('admin/materi/update') }}/' + editData.id" method="POST" enctype="multipart/form-data" @submit="syncEditor('#admin-materi-edit-editor')" class="p-5 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Judul Materi *</label>
                    <input type="text" name="judul" x-model="editData.judul" required class="w-full h-10 rounded-xl border border-gray-300 bg-transparent px-3 text-xs text-gray-800 dark:border-gray-700 dark:text-white">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Mata Pelajaran</label>
                        <select name="mata_pelajaran_id" x-model="editData.mata_pelajaran_id" class="w-full h-10 rounded-xl border border-gray-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            <option value="">-- Pilih Mapel --</option>
                            @foreach($mapelList ?? [] as $mp)
                                <option value="{{ $mp->id }}">{{ $mp->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Kelas Target</label>
                        <select name="kelas_id" x-model="editData.kelas_id" class="w-full h-10 rounded-xl border border-gray-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            <option value="">Semua Kelas</option>
                            @foreach($kelasList as $k)
                                <option value="{{ $k->id }}">{{ $k->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Semester *</label>
                        <select name="semester" x-model="editData.semester" required class="w-full h-10 rounded-xl border border-gray-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            <option value="Ganjil">Semester Ganjil (1)</option>
                            <option value="Genap">Semester Genap (2)</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Guru Pengampu</label>
                        <select name="gtk_id" x-model="editData.gtk_id" class="w-full h-10 rounded-xl border border-gray-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            <option value="">-- Pilih Guru --</option>
                            @foreach($gtkList ?? [] as $g)
                                <option value="{{ $g->id }}">{{ $g->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Tipe Materi</label>
                        <select name="tipe" x-model="editData.tipe" class="w-full h-10 rounded-xl border border-gray-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            <option value="file">Dokumen / Berkas</option>
                            <option value="video">Video Pembelajaran</option>
                            <option value="link">Tautan Eksternal</option>
                            <option value="teks">Bacaan / Teks</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Tautan Video / Modul (Opsional)</label>
                        <input type="url" name="link_url" x-model="editData.link_url" placeholder="https://..." class="w-full h-10 rounded-xl border border-gray-300 bg-transparent px-3 text-xs text-gray-800 dark:border-gray-700 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Ganti Berkas (Kosongkan jika tidak diubah)</label>
                        <input type="file" name="file_materi" class="w-full h-10 text-xs text-gray-500 border border-gray-200 dark:border-gray-700 rounded-xl p-1.5">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Isi / Deskripsi Materi (Rich Text Editor)</label>
                    <div class="rounded-xl border border-gray-300 dark:border-gray-700 overflow-hidden">
                        <textarea id="admin-materi-edit-editor" name="deskripsi" rows="6" class="w-full p-3 text-xs text-gray-800 dark:text-white"></textarea>
                    </div>
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-medium text-gray-700 dark:text-gray-300 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" x-model="editData.is_active" class="rounded border-gray-300 text-brand-500">
                    <span>Aktifkan & Tampilkan ke Siswa</span>
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold border border-gray-200 text-gray-600 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-brand-500 text-white hover:bg-brand-600 cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

</div>

<x-common.summernote-init
    selector="#admin-materi-add-editor"
    :height="220"
    placeholder="Tuliskan isi atau deskripsi materi pembelajaran di sini..."
/>
<x-common.summernote-init
    selector="#admin-materi-edit-editor"
    :height="220"
    placeholder="Perbarui isi atau deskripsi materi pembelajaran di sini..."
/>
@endsection
