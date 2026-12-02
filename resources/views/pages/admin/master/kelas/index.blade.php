@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="window.__kelasPage()">

    <!-- Page Header & Breadcrumb -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">
                Data Kelas
            </h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Tahun Ajaran Aktif: <strong class="text-brand-600 dark:text-brand-400">{{ $active_year ? $active_year->year . ' (' . $active_year->semester . ')' : 'Tidak Ada' }}</strong>
            </p>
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
            <form action="{{ route('admin.master.kelas.index') }}" method="GET" class="flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
                    <span>Show</span>
                    <select name="per_page" onchange="this.form.submit()"
                        class="h-9 rounded-lg border border-gray-300 bg-transparent px-2.5 text-sm font-medium text-gray-700 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 cursor-pointer">
                        <option value="10" {{ $perPage == 10 ? 'selected' : '' }}>10</option>
                        <option value="25" {{ $perPage == 25 ? 'selected' : '' }}>25</option>
                        <option value="50" {{ $perPage == 50 ? 'selected' : '' }}>50</option>
                        <option value="all" {{ $perPage === 'all' ? 'selected' : '' }}>All</option>
                    </select>
                </div>
                <div class="relative">
                    <input type="text" name="keyword" value="{{ $keyword }}" placeholder="Cari nama / tingkat kelas..."
                        class="h-9 w-48 sm:w-64 rounded-lg border border-gray-300 bg-transparent ps-8 pe-3 text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:text-white">
                    <span class="absolute inset-y-0 start-2.5 flex items-center text-gray-400">
                        <x-svg.search class="size-3.5" />
                    </span>
                </div>
            </form>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.master.kelas.import_view') }}"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 transition">
                    <x-svg.download class="size-3.5" />
                    <span>Import</span>
                </a>
                <button type="button" @click="openCreate()"
                    class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2 text-xs sm:text-sm font-medium text-white shadow-theme-xs hover:bg-brand-600 focus:outline-hidden transition-all cursor-pointer">
                    <x-svg.plus class="size-4" />
                    <span>Tambah Kelas</span>
                </button>
            </div>
        </div>

        <!-- Table View -->
        <div class="max-w-full overflow-x-auto">
            <table class="w-full text-start border-collapse">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/75 text-start text-xs font-semibold text-gray-500 uppercase tracking-wider dark:border-gray-800 dark:bg-gray-900/50 dark:text-gray-400">
                        <th class="px-5 py-3.5 text-start w-16">No</th>
                        <th class="px-5 py-3.5 text-start">Nama Kelas</th>
                        <th class="px-5 py-3.5 text-start">Tingkat</th>
                        <th class="px-5 py-3.5 text-start">Jurusan</th>
                        <th class="px-5 py-3.5 text-start">Wali Kelas</th>
                        <th class="px-5 py-3.5 text-center">Jumlah Siswa</th>
                        <th class="px-5 py-3.5 text-start">Status</th>
                        <th class="px-5 py-3.5 text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-xs sm:text-sm dark:divide-gray-800">
                    @forelse($kelas as $index => $row)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition-colors">
                            <td class="px-5 py-4 text-gray-500 dark:text-gray-400 font-medium">
                                {{ $kelas->firstItem() + $index }}
                            </td>
                            <td class="px-5 py-4 font-bold text-gray-800 dark:text-white/90">
                                {{ $row->nama }}
                                @if($row->kode)
                                    <span class="block text-[11px] font-normal text-gray-400">Kode: {{ $row->kode }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 font-semibold text-brand-600 dark:text-brand-400">
                                Tingkat {{ $row->tingkat }}
                            </td>
                            <td class="px-5 py-4 text-gray-700 dark:text-gray-300">
                                {{ $row->jurusan?->nama ?? '-' }}
                            </td>
                            <td class="px-5 py-4 text-gray-700 dark:text-gray-300">
                                {{ $row->waliKelas?->nama ?? '-' }}
                            </td>
                            <td class="px-5 py-4 text-center">
                                <button type="button"
                                    @click="
                                        selectedClass = '{{ $row->nama }}';
                                        loadingModal = true;
                                        studentModal = true;
                                        fetch('{{ url('admin/master/kelas/students/' . $row->id) }}')
                                            .then(res => res.json())
                                            .then(data => { studentsList = data; loadingModal = false; })
                                            .catch(() => { studentsList = []; loadingModal = false; });
                                    "
                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-brand-50 text-brand-600 hover:bg-brand-100 dark:bg-brand-500/10 dark:text-brand-400 dark:hover:bg-brand-500/20 transition cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                                    <span>{{ $row->siswa_count }} Siswa</span>
                                </button>
                            </td>
                            <td class="px-5 py-4">
                                @if((string)$row->status === 'Active')
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-success-50 px-2.5 py-1 text-xs font-semibold text-success-700 dark:bg-success-500/10 dark:text-success-400">
                                        <span class="size-1.5 rounded-full bg-success-500"></span>
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-400">
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-end">
                                <div class="flex items-center justify-end gap-2">
                                    <button type="button"
                                        data-id="{{ $row->id }}"
                                        data-nama="{{ $row->nama }}"
                                        data-tingkat="{{ $row->tingkat }}"
                                        data-kode="{{ $row->kode ?? '' }}"
                                        data-jurusan="{{ $row->jurusan_id ?? '' }}"
                                        data-wali="{{ $row->wali_kelas_id ?? '' }}"
                                        data-status="{{ $row->status ?: 'Active' }}"
                                        data-keterangan="{{ $row->keterangan ?? '' }}"
                                        @click="openEdit($el.dataset)"
                                        title="Edit"
                                        class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 text-gray-600 hover:border-brand-500 hover:text-brand-500 dark:border-gray-700 dark:text-gray-400 dark:hover:border-brand-400 dark:hover:text-brand-400 transition cursor-pointer">
                                        <x-svg.edit class="size-4" />
                                    </button>

                                    <form action="{{ route('admin.master.kelas.destroy', $row->id) }}" method="POST"
                                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus kelas {{ $row->nama }}?');" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Hapus"
                                            class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 text-gray-600 hover:border-error-500 hover:text-error-500 dark:border-gray-700 dark:text-gray-400 dark:hover:border-error-400 dark:hover:text-error-400 transition cursor-pointer">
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
                                    title="Belum Ada Data Kelas"
                                    description="Silakan tambahkan data kelas untuk tahun ajaran aktif saat ini."
                                    action-label="Tambah Kelas"
                                    :action-url="route('admin.master.kelas.create')"
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($kelas->hasPages())
            <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-800">
                {{ $kelas->links() }}
            </div>
        @endif
    </div>

    <!-- Student Quick View Modal (TailAdmin Modal) -->
    <div x-cloak x-show="studentModal" class="fixed inset-0 z-99999 flex items-center justify-center p-4" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs transition-opacity" @click="studentModal = false"></div>
        <div class="relative w-full max-w-2xl rounded-2xl bg-white shadow-2xl dark:bg-gray-900 overflow-hidden z-10">
            <div class="flex items-center justify-between p-5 border-b border-gray-100 dark:border-gray-800">
                <div>
                    <h3 class="text-base font-bold text-gray-800 dark:text-white" x-text="'Daftar Siswa Kelas ' + selectedClass"></h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Daftar siswa berstatus aktif pada rombongan belajar ini.</p>
                </div>
                <button type="button" @click="studentModal = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-white cursor-pointer">
                    <x-svg.x class="size-5" />
                </button>
            </div>
            <div class="p-5 max-h-[60vh] overflow-y-auto custom-scrollbar">
                <template x-if="loadingModal">
                    <div class="py-12 text-center text-sm text-gray-500">Memuat data siswa...</div>
                </template>
                <template x-if="!loadingModal && studentsList.length === 0">
                    <div class="py-10 text-center text-sm text-gray-500">Tidak ada siswa aktif di kelas ini.</div>
                </template>
                <template x-if="!loadingModal && studentsList.length > 0">
                    <table class="w-full text-start text-xs sm:text-sm">
                        <thead>
                            <tr class="border-b border-gray-100 dark:border-gray-800 text-gray-400 uppercase text-[11px]">
                                <th class="pb-2 text-start">No</th>
                                <th class="pb-2 text-start">NISN / NIPD</th>
                                <th class="pb-2 text-start">Nama Siswa</th>
                                <th class="pb-2 text-center">JK</th>
                                <th class="pb-2 text-start">Agama</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <template x-for="(s, idx) in studentsList" :key="s.id">
                                <tr>
                                    <td class="py-2.5 text-gray-400" x-text="idx + 1"></td>
                                    <td class="py-2.5 text-gray-600 dark:text-gray-400" x-text="(s.nisn || '-') + ' / ' + (s.nipd || '-')"></td>
                                    <td class="py-2.5 font-semibold text-gray-800 dark:text-white" x-text="s.nama"></td>
                                    <td class="py-2.5 text-center font-medium" x-text="s.jk"></td>
                                    <td class="py-2.5 text-gray-600 dark:text-gray-400" x-text="s.agama || '-'"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </template>
            </div>
            <div class="flex justify-end p-4 border-t border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/20">
                <button type="button" @click="studentModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold bg-gray-200 text-gray-700 hover:bg-gray-300 dark:bg-gray-700 dark:text-gray-300 transition cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    @include('pages.admin.master.kelas.partials._modal-form')
</div>

<script>
window.__kelasPage = function () {
    const storeUrl = @js(route('admin.master.kelas.store'));
    const updateBase = @js(url('admin/master/kelas/update'));
    return {
        studentModal: false,
        loadingModal: false,
        selectedClass: '',
        studentsList: [],
        formModal: false,
        editId: null,
        formAction: storeUrl,
        form: { nama: '', tingkat: 'X', kode: '', jurusan_id: '', wali_kelas_id: '', status: 'Active', keterangan: '' },
        openCreate() {
            this.editId = null;
            this.formAction = storeUrl;
            this.form = { nama: '', tingkat: 'X', kode: '', jurusan_id: '', wali_kelas_id: '', status: 'Active', keterangan: '' };
            this.formModal = true;
        },
        openEdit(ds) {
            this.editId = ds.id;
            this.formAction = updateBase + '/' + ds.id;
            this.form = {
                nama: ds.nama || '', tingkat: ds.tingkat || 'X', kode: ds.kode || '',
                jurusan_id: ds.jurusan || '', wali_kelas_id: ds.wali || '', status: ds.status || 'Active', keterangan: ds.keterangan || ''
            };
            this.formModal = true;
        }
    };
};
</script>
@endsection
