@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{
    addModal: false,
    editModal: false,
    deleteModal: false,
    deleteId: null,
    deleteName: '',
    editItem: { id: null, nama: '', kode: '', keterangan: '', status: 'aktif' },
    openEdit(item) {
        this.editItem = {
            id: item.id,
            nama: item.nama || '',
            kode: item.kode || '',
            keterangan: item.keterangan || '',
            status: item.status || 'aktif'
        };
        this.editModal = true;
    },
    openDelete(id, name) {
        this.deleteId = id;
        this.deleteName = name;
        this.deleteModal = true;
    }
}">

    <!-- Page Header & Breadcrumb -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">
                {{ $title }}
            </h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Kelola data referensi master sistem informasi sekolah
            </p>
        </div>
    </div>

    <!-- Quick Reference Switcher (Navigation Pills — preserves scroll & keeps active tab in view) -->
    <div id="ref-tabs-strip"
        onscroll="sessionStorage.setItem('refTabsScrollLeft', String(this.scrollLeft))"
        class="flex items-center gap-2 overflow-x-auto pb-1 custom-scrollbar">
        @foreach($allTables as $tblKey => $tblTitle)
            @php
                $targetUrl = ($tblKey === 'agama') ? url('admin/master/agama') : url('admin/master/ref/' . $tblKey);
                $isActive = ($table === $tblKey);
            @endphp
            <a href="{{ $targetUrl }}"
               @if($isActive) data-ref-tab-active="1" aria-current="page" @endif
               onclick="var p = document.getElementById('ref-tabs-strip'); if (p) sessionStorage.setItem('refTabsScrollLeft', String(p.scrollLeft));"
               class="shrink-0 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ $isActive ? 'bg-brand-500 text-white shadow-theme-xs' : 'bg-white text-gray-600 hover:bg-gray-100 hover:text-gray-900 border border-gray-200 dark:bg-gray-800/80 dark:text-gray-300 dark:border-gray-700/60 dark:hover:bg-gray-700' }}">
                {{ $tblTitle }}
            </a>
        @endforeach
    </div>
    <script>
        (function () {
            var strip = document.getElementById('ref-tabs-strip');
            if (!strip) return;
            var saved = sessionStorage.getItem('refTabsScrollLeft');
            if (saved !== null) {
                strip.scrollLeft = parseInt(saved, 10) || 0;
            }
            var activeTab = strip.querySelector('[data-ref-tab-active="1"]');
            if (activeTab) {
                var sRect = strip.getBoundingClientRect();
                var aRect = activeTab.getBoundingClientRect();
                if (aRect.left < sRect.left + 8 || aRect.right > sRect.right - 8) {
                    var targetLeft = strip.scrollLeft + (aRect.left - sRect.left) - (strip.clientWidth / 2) + (aRect.width / 2);
                    strip.scrollLeft = Math.max(0, targetLeft);
                    sessionStorage.setItem('refTabsScrollLeft', String(strip.scrollLeft));
                }
            }
        })();
    </script>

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

    @if($errors->any())
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">
            <ul class="list-disc list-inside space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Data Table Container -->
    <div class="w-full max-w-full overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">

        <!-- Top Table Controls -->
        <div class="flex flex-col gap-4 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 border-b border-gray-100 dark:border-gray-800">
            <form action="{{ $baseUrl }}" method="GET" class="flex flex-1 max-w-md items-center gap-3">
                <div class="relative w-full">
                    <input type="text" name="keyword" value="{{ $keyword }}" placeholder="Cari {{ strtolower($title) }}..."
                        class="h-10 w-full rounded-xl border border-gray-200 bg-gray-50/50 ps-10 pe-4 text-xs sm:text-sm text-gray-800 placeholder-gray-400 transition focus:border-brand-500 focus:bg-white focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:placeholder-gray-500 dark:focus:border-brand-500" />
                    <span class="absolute inset-y-0 start-0 flex items-center ps-3 text-gray-400">
                        <x-svg.search class="size-4" />
                    </span>
                </div>
                @if($keyword)
                    <a href="{{ $baseUrl }}" class="px-3 py-2 text-xs font-semibold text-gray-500 hover:text-gray-700 dark:text-gray-400">
                        Reset
                    </a>
                @endif
            </form>

            <div class="flex items-center gap-2">
                <button type="button" @click="addModal = true" class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-theme-xs hover:bg-brand-600 transition cursor-pointer">
                    <x-svg.plus class="size-4" />
                    <span>Tambah Data</span>
                </button>
            </div>
        </div>

        <!-- Table View -->
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:border-gray-800 dark:bg-gray-800/20 dark:text-gray-400">
                        <th class="py-3.5 px-4 text-center w-12">#</th>
                        <th class="py-3.5 px-4 text-start">Nama / Deskripsi</th>
                        @if($hasKode)
                            <th class="py-3.5 px-4 text-start">Kode / Slug</th>
                        @endif
                        @if($hasStatus)
                            <th class="py-3.5 px-4 text-center w-28">Status</th>
                        @endif
                        @if($hasKeterangan)
                            <th class="py-3.5 px-4 text-start">Keterangan</th>
                        @endif
                        <th class="py-3.5 px-4 text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($data as $idx => $row)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition">
                            <td class="py-3 px-4 text-center text-gray-400 font-medium">
                                {{ $idx + 1 }}
                            </td>
                            <td class="py-3 px-4">
                                <span class="font-semibold text-gray-800 dark:text-white">
                                    {{ $row->nama }}
                                </span>
                            </td>
                            @if($hasKode)
                                <td class="py-3 px-4">
                                    @if($row->kode)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded font-mono text-[11px] font-medium bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                            {{ $row->kode }}
                                        </span>
                                    @else
                                        <span class="text-gray-400">-</span>
                                    @endif
                                </td>
                            @endif
                            @if($hasStatus)
                                <td class="py-3 px-4 text-center">
                                    @if(strtolower($row->status) === 'aktif' || strtolower($row->status) === 'active' || empty($row->status))
                                        <span class="inline-flex items-center gap-1 rounded-full bg-success-50 px-2 py-0.5 text-[11px] font-semibold text-success-700 dark:bg-success-500/10 dark:text-success-400">
                                            <span class="size-1.5 rounded-full bg-success-500"></span>
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-semibold text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                                            <span class="size-1.5 rounded-full bg-gray-400"></span>
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>
                            @endif
                            @if($hasKeterangan)
                                <td class="py-3 px-4 text-gray-500 dark:text-gray-400">
                                    {{ $row->keterangan ?: '-' }}
                                </td>
                            @endif
                            <td class="py-3 px-4 text-center">
                                <div class="flex items-center justify-center gap-1">
                                    <button type="button"
                                        @click="openEdit({
                                            id: {{ $row->id }},
                                            nama: '{{ addslashes($row->nama) }}',
                                            kode: '{{ addslashes($row->kode ?? '') }}',
                                            keterangan: '{{ addslashes($row->keterangan ?? '') }}',
                                            status: '{{ addslashes($row->status ?? 'aktif') }}'
                                        })"
                                        class="flex size-7 items-center justify-center rounded-lg text-brand-600 hover:bg-brand-50 dark:text-brand-400 dark:hover:bg-brand-500/10 transition cursor-pointer"
                                        title="Edit Data">
                                        <x-svg.edit class="size-4" />
                                    </button>
                                    <button type="button"
                                        @click="openDelete({{ $row->id }}, '{{ addslashes($row->nama) }}')"
                                        class="flex size-7 items-center justify-center rounded-lg text-error-600 hover:bg-error-50 dark:text-error-400 dark:hover:bg-error-500/10 transition cursor-pointer"
                                        title="Hapus Data">
                                        <x-svg.trash class="size-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12">
                                <x-common.empty-state
                                    title="Belum Ada Data Referensi"
                                    description="Belum ada data {{ strtolower($title) }} yang tersimpan pada tabel ini."
                                    icon="list"
                                    action-label="Tambah Data Sekarang"
                                    action-click="addModal = true"
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Table Footer / Count -->
        <div class="px-4 py-3 sm:px-6 border-t border-gray-100 dark:border-gray-800 text-xs text-gray-500 dark:text-gray-400 flex items-center justify-between">
            <span>Total: <strong>{{ count($data) }}</strong> data referensi</span>
            <span class="text-gray-400 text-[11px]">Tabel: <code class="font-mono text-gray-600 dark:text-gray-300">{{ $table }}</code></span>
        </div>
    </div>

    <!-- Modal Tambah Data (TailAdmin Modal) -->
    <div x-cloak x-show="addModal" class="fixed inset-0 z-99999 flex items-center justify-center p-4" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs transition-opacity" @click="addModal = false"></div>
        <div class="relative w-full max-w-lg rounded-2xl bg-white shadow-2xl dark:bg-gray-900 overflow-hidden z-10">
            <div class="flex items-center justify-between p-5 border-b border-gray-100 dark:border-gray-800">
                <div>
                    <h3 class="text-base font-bold text-gray-800 dark:text-white">Tambah {{ $table_title }}</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Masukkan nilai referensi baru untuk disimpan ke sistem.</p>
                </div>
                <button type="button" @click="addModal = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-white cursor-pointer">
                    <x-svg.x class="size-5" />
                </button>
            </div>
            <form action="{{ $baseUrl }}/store" method="POST">
                @csrf
                <div class="p-5 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-1.5">
                            Nama / Nilai <span class="text-error-500">*</span>
                        </label>
                        <input type="text" name="nama" required placeholder="Contoh: {{ $table === 'agama' ? 'Kristen Protestan' : 'Nama data...' }}"
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 placeholder-gray-400 transition focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>

                    @if($hasKode && $table !== 'tugas_tambahan')
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-1.5">
                                Kode / Singkatan <span class="text-gray-400 text-[11px] font-normal">(Opsional)</span>
                            </label>
                            <input type="text" name="kode" placeholder="Otomatis jika dikosongkan"
                                class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 placeholder-gray-400 transition focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                        </div>
                    @endif

                    @if($hasKeterangan)
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-1.5">
                                Keterangan <span class="text-gray-400 text-[11px] font-normal">(Opsional)</span>
                            </label>
                            <textarea name="keterangan" rows="2" placeholder="Catatan tambahan..."
                                class="w-full rounded-xl border border-gray-200 bg-white p-3 text-xs sm:text-sm text-gray-800 placeholder-gray-400 transition focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                        </div>
                    @endif

                    @if($hasStatus)
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-1.5">
                                Status
                            </label>
                            <select name="status" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-800 transition focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                <option value="aktif">Aktif</option>
                                <option value="nonaktif">Nonaktif</option>
                            </select>
                        </div>
                    @endif
                </div>

                <div class="flex items-center justify-end gap-2.5 p-4 border-t border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/20">
                    <button type="button" @click="addModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold bg-gray-200 text-gray-700 hover:bg-gray-300 dark:bg-gray-700 dark:text-gray-300 transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold bg-brand-500 text-white hover:bg-brand-600 transition shadow-theme-xs cursor-pointer">
                        <x-svg.check class="size-3.5" />
                        <span>Simpan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Data (TailAdmin Modal) -->
    <div x-cloak x-show="editModal" class="fixed inset-0 z-99999 flex items-center justify-center p-4" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs transition-opacity" @click="editModal = false"></div>
        <div class="relative w-full max-w-lg rounded-2xl bg-white shadow-2xl dark:bg-gray-900 overflow-hidden z-10">
            <div class="flex items-center justify-between p-5 border-b border-gray-100 dark:border-gray-800">
                <div>
                    <h3 class="text-base font-bold text-gray-800 dark:text-white">Edit {{ $table_title }}</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Perbarui nilai data referensi.</p>
                </div>
                <button type="button" @click="editModal = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-white cursor-pointer">
                    <x-svg.x class="size-5" />
                </button>
            </div>
            <form :action="'{{ $baseUrl }}/update/' + editItem.id" method="POST">
                @csrf
                <div class="p-5 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-1.5">
                            Nama / Nilai <span class="text-error-500">*</span>
                        </label>
                        <input type="text" name="nama" required x-model="editItem.nama"
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 placeholder-gray-400 transition focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>

                    @if($hasKode && $table !== 'tugas_tambahan')
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-1.5">
                                Kode / Singkatan
                            </label>
                            <input type="text" name="kode" x-model="editItem.kode"
                                class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 placeholder-gray-400 transition focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                        </div>
                    @endif

                    @if($hasKeterangan)
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-1.5">
                                Keterangan
                            </label>
                            <textarea name="keterangan" rows="2" x-model="editItem.keterangan"
                                class="w-full rounded-xl border border-gray-200 bg-white p-3 text-xs sm:text-sm text-gray-800 placeholder-gray-400 transition focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                        </div>
                    @endif

                    @if($hasStatus)
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-gray-600 dark:text-gray-300 mb-1.5">
                                Status
                            </label>
                            <select name="status" x-model="editItem.status" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-800 transition focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                <option value="aktif">Aktif</option>
                                <option value="nonaktif">Nonaktif</option>
                            </select>
                        </div>
                    @endif
                </div>

                <div class="flex items-center justify-end gap-2.5 p-4 border-t border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/20">
                    <button type="button" @click="editModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold bg-gray-200 text-gray-700 hover:bg-gray-300 dark:bg-gray-700 dark:text-gray-300 transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold bg-brand-500 text-white hover:bg-brand-600 transition shadow-theme-xs cursor-pointer">
                        <x-svg.check class="size-3.5" />
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Konfirmasi Hapus Data (TailAdmin Modal) -->
    <div x-cloak x-show="deleteModal" class="fixed inset-0 z-99999 flex items-center justify-center p-4" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs transition-opacity" @click="deleteModal = false"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-white shadow-2xl dark:bg-gray-900 overflow-hidden z-10 p-6 text-center">
            <div class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-error-50 text-error-600 dark:bg-error-500/10 dark:text-error-400 mb-4">
                <x-svg.trash class="size-7" />
            </div>
            <h3 class="text-base font-bold text-gray-800 dark:text-white mb-2">Hapus Data Referensi?</h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-6">
                Apakah Anda yakin ingin menghapus <strong class="text-gray-800 dark:text-white" x-text="deleteName"></strong>? Data yang dihapus tidak dapat dipulihkan kembali.
            </p>
            <div class="flex items-center justify-center gap-3">
                <button type="button" @click="deleteModal = false" class="px-4 py-2.5 rounded-xl text-xs font-semibold bg-gray-200 text-gray-700 hover:bg-gray-300 dark:bg-gray-700 dark:text-gray-300 transition cursor-pointer">
                    Batal
                </button>
                <form :action="'{{ $baseUrl }}/delete/' + deleteId" method="POST">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-xs font-semibold bg-error-500 text-white hover:bg-error-600 transition shadow-theme-xs cursor-pointer">
                        <x-svg.trash class="size-3.5" />
                        <span>Ya, Hapus</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

</div>
@endsection
