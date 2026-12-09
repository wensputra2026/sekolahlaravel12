@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="window.__jurusanPage()">

    <!-- Page Header & Breadcrumb -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">
            Data Jurusan
        </h2>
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

    @if(session('error'))
        <div class="flex items-center justify-between rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300" role="alert">
            <div class="flex items-center gap-3">
                <span class="flex size-8 items-center justify-center rounded-lg bg-error-500 text-white shrink-0">
                    <x-svg.alert class="size-4" />
                </span>
                <span class="font-medium">{{ session('error') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-error-600 hover:text-error-800 dark:text-error-400 cursor-pointer">
                <x-svg.x class="size-5" />
            </button>
        </div>
    @endif

    <!-- Data Table Container (TailAdmin Data-Tables layout) -->
    <div class="w-full max-w-full overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">

        <!-- Top Table Controls -->
        <div class="flex flex-col gap-4 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 border-b border-gray-100 dark:border-gray-800">
            
            <!-- Left: Entries & Status Filter Form -->
            <form action="{{ url('admin/master/jurusan') }}" method="GET" class="flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
                    <span>Tampilkan</span>
                    <select name="per_page" onchange="this.form.submit()"
                        class="h-9 rounded-lg border border-gray-300 bg-transparent px-2.5 text-sm font-medium text-gray-700 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 cursor-pointer">
                        <option value="10" {{ $perPage == 10 ? 'selected' : '' }}>10</option>
                        <option value="25" {{ $perPage == 25 ? 'selected' : '' }}>25</option>
                        <option value="50" {{ $perPage == 50 ? 'selected' : '' }}>50</option>
                        <option value="100" {{ $perPage == 100 ? 'selected' : '' }}>100</option>
                        <option value="all" {{ $perPage === 'all' ? 'selected' : '' }}>Semua</option>
                    </select>
                    <span>data</span>
                </div>

                <div class="flex items-center">
                    <select name="status" onchange="this.form.submit()"
                        class="h-9 rounded-lg border border-gray-300 bg-transparent px-3 text-sm font-medium text-gray-700 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 cursor-pointer">
                        <option value="">Semua Status</option>
                        <option value="aktif" {{ $status === 'aktif' ? 'selected' : '' }}>Aktif</option>
                        <option value="nonaktif" {{ $status === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>
            </form>

            <!-- Right: Search Box + Action Buttons -->
            <div class="flex flex-wrap items-center gap-3">
                <!-- Search Box -->
                <form action="{{ url('admin/master/jurusan') }}" method="GET" class="flex items-center gap-2">
                    @if($status) <input type="hidden" name="status" value="{{ $status }}"> @endif
                    @if($perPage) <input type="hidden" name="per_page" value="{{ $perPage }}"> @endif
                    
                    <div class="relative w-full sm:w-64">
                        <span class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-3 text-gray-400">
                            <x-svg.search class="size-4.5" />
                        </span>
                        <input type="text" name="search" value="{{ $search }}" placeholder="Search..."
                            class="h-9 w-full rounded-lg border border-gray-300 bg-white ps-9 pe-3 text-sm font-medium text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white dark:placeholder:text-gray-500">
                    </div>

                    @if(!empty($search) || !empty($status))
                        <a href="{{ url('admin/master/jurusan') }}"
                            class="inline-flex h-9 items-center justify-center rounded-lg border border-gray-300 bg-gray-50 px-2.5 text-xs font-medium text-gray-600 hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700" title="Reset Filter">
                            <x-svg.x class="size-4" />
                        </a>
                    @endif
                </form>

                <!-- Import Excel -->
                <a href="{{ url('admin/master/jurusan/import_view') }}"
                    class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg border border-emerald-300 bg-emerald-50 px-3 text-sm font-medium text-emerald-700 hover:bg-emerald-100 dark:border-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400 dark:hover:bg-emerald-500/20 shadow-theme-xs transition-colors no-underline">
                    <x-svg.file class="size-4" />
                    <span>Import Excel</span>
                </a>

                <!-- Tambah Jurusan -->
                <button type="button" @click="openCreate()"
                    class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg bg-brand-500 px-3.5 text-sm font-medium text-white shadow-theme-xs hover:bg-brand-600 transition-colors cursor-pointer">
                    <x-svg.plus class="size-4" />
                    <span>Tambah Jurusan</span>
                </button>
            </div>

        </div>

        <!-- Table Container -->
        <div class="max-w-full overflow-x-auto">
            <table class="min-w-full">
                <!-- Table Header with Sort Indicators -->
                <thead class="border-y border-gray-100 bg-gray-50/75 dark:border-gray-800 dark:bg-gray-900/50">
                    <tr>
                        <th scope="col" class="w-16 px-4 py-3.5 sm:px-6 text-center text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            NO
                        </th>
                        <th scope="col" class="w-36 px-4 py-3.5 sm:px-6 text-start text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            <div class="flex items-center gap-1.5">
                                <span>KODE</span>
                                <svg class="size-3 text-gray-400 shrink-0" viewBox="0 0 12 12" fill="none"><path d="M6 2.5L9 5.5H3L6 2.5ZM6 9.5L3 6.5H9L6 9.5Z" fill="currentColor"/></svg>
                            </div>
                        </th>
                        <th scope="col" class="px-4 py-3.5 sm:px-6 text-start text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            <div class="flex items-center gap-1.5">
                                <span>NAMA JURUSAN</span>
                                <svg class="size-3 text-gray-400 shrink-0" viewBox="0 0 12 12" fill="none"><path d="M6 2.5L9 5.5H3L6 2.5ZM6 9.5L3 6.5H9L6 9.5Z" fill="currentColor"/></svg>
                            </div>
                        </th>
                        <th scope="col" class="px-4 py-3.5 sm:px-6 text-start text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            <div class="flex items-center gap-1.5">
                                <span>KETERANGAN</span>
                                <svg class="size-3 text-gray-400 shrink-0" viewBox="0 0 12 12" fill="none"><path d="M6 2.5L9 5.5H3L6 2.5ZM6 9.5L3 6.5H9L6 9.5Z" fill="currentColor"/></svg>
                            </div>
                        </th>
                        <th scope="col" class="w-28 px-4 py-3.5 sm:px-6 text-center text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            <div class="flex items-center justify-center gap-1.5">
                                <span>STATUS</span>
                                <svg class="size-3 text-gray-400 shrink-0" viewBox="0 0 12 12" fill="none"><path d="M6 2.5L9 5.5H3L6 2.5ZM6 9.5L3 6.5H9L6 9.5Z" fill="currentColor"/></svg>
                            </div>
                        </th>
                        <th scope="col" class="w-28 px-4 py-3.5 sm:px-6 text-center text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            AKSI
                        </th>
                    </tr>
                </thead>

                <!-- Table Body -->
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($jurusan as $index => $row)
                        <tr class="transition hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                            <td class="px-4 py-4 sm:px-6 text-center text-sm font-medium text-gray-500 dark:text-gray-400">
                                {{ $jurusan->firstItem() ? ($jurusan->firstItem() + $index) : ($index + 1) }}
                            </td>
                            <td class="px-4 py-4 sm:px-6">
                                <span class="inline-flex items-center rounded-lg bg-gray-100 px-2.5 py-1 font-mono text-xs font-semibold text-gray-800 dark:bg-gray-800 dark:text-gray-200">
                                    {{ $row->kode ?: '-' }}
                                </span>
                            </td>
                            <td class="px-4 py-4 sm:px-6 text-sm font-medium text-gray-800 dark:text-white/90">
                                {{ $row->nama }}
                            </td>
                            <td class="px-4 py-4 sm:px-6 text-sm text-gray-600 dark:text-gray-400">
                                {{ $row->keterangan ?: '-' }}
                            </td>
                            <td class="px-4 py-4 sm:px-6 text-center">
                                @if(strtolower($row->status) === 'aktif')
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-success-50 px-2.5 py-1 text-xs font-medium text-success-700 dark:bg-success-500/10 dark:text-success-400">
                                        <span class="size-1.5 rounded-full bg-success-500"></span>
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-400">
                                        <span class="size-1.5 rounded-full bg-gray-400"></span>
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-4 sm:px-6 text-center">
                                <div class="inline-flex items-center justify-center gap-2">
                                    <!-- Edit Button -->
                                    <button type="button"
                                        data-id="{{ $row->id }}"
                                        data-kode="{{ $row->kode ?? '' }}"
                                        data-nama="{{ $row->nama }}"
                                        data-status="{{ strtolower($row->status ?: 'aktif') }}"
                                        data-keterangan="{{ $row->keterangan ?? '' }}"
                                        @click="openEdit($el.dataset)"
                                        class="flex size-8 items-center justify-center rounded-lg border border-gray-200 text-gray-600 hover:border-brand-500 hover:bg-brand-50 hover:text-brand-600 dark:border-gray-800 dark:text-gray-400 dark:hover:border-brand-500/30 dark:hover:bg-brand-500/10 dark:hover:text-brand-400 transition-colors cursor-pointer"
                                        title="Edit Jurusan">
                                        <x-svg.pencil class="size-4" />
                                    </button>

                                    <!-- Delete Button Form -->
                                    <form action="{{ url('admin/master/jurusan/delete/' . $row->id) }}" method="POST"
                                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus data jurusan {{ addslashes($row->nama) }}?');"
                                        class="inline">
                                        @csrf
                                        <button type="submit"
                                            class="flex size-8 items-center justify-center rounded-lg border border-gray-200 text-gray-600 hover:border-error-500 hover:bg-error-50 hover:text-error-600 dark:border-gray-800 dark:text-gray-400 dark:hover:border-error-500/30 dark:hover:bg-error-500/10 dark:hover:text-error-400 transition-colors cursor-pointer"
                                            title="Hapus Jurusan">
                                            <x-svg.trash-bin class="size-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-sm text-gray-500 dark:text-gray-400">
                                <div class="flex flex-col items-center justify-center">
                                    <div class="mb-3 flex size-12 items-center justify-center rounded-full bg-gray-100 dark:bg-gray-800">
                                        <x-svg.box class="size-6 text-gray-800 dark:text-white/90" />
                                    </div>
                                    <h4 class="text-base font-semibold text-gray-800 dark:text-white/90">Tidak ada data jurusan ditemukan</h4>
                                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Silakan sesuaikan kata kunci pencarian atau tambahkan data jurusan baru.</p>
                                    <a href="{{ url('admin/master/jurusan/create') }}"
                                        class="mt-4 inline-flex items-center gap-1.5 rounded-lg bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 transition-colors no-underline">
                                        <x-svg.plus class="size-4" />
                                        <span>Tambah Data Sekarang</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Table Footer / Pagination Controls (TailAdmin Data-Tables style) -->
        <div class="flex flex-col sm:flex-row items-center justify-between gap-4 border-t border-gray-100 px-5 py-4 sm:px-6 dark:border-gray-800">
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Showing <span class="font-medium text-gray-800 dark:text-white">{{ $jurusan->firstItem() ?? 0 }}</span> to
                <span class="font-medium text-gray-800 dark:text-white">{{ $jurusan->lastItem() ?? 0 }}</span> of
                <span class="font-medium text-gray-800 dark:text-white">{{ $jurusan->total() }}</span> entries
            </p>
            <div>
                {{ $jurusan->links() }}
            </div>
        </div>

    </div>

    @include('pages.admin.master.jurusan.partials._modal-form')
</div>

<script>
window.__jurusanPage = function () {
    const storeUrl = @js(url('admin/master/jurusan/store'));
    const updateBase = @js(url('admin/master/jurusan/update'));
    return {
        formModal: false,
        editId: null,
        formAction: storeUrl,
        form: { kode: '', nama: '', status: 'aktif', keterangan: '' },
        openCreate() {
            this.editId = null;
            this.formAction = storeUrl;
            this.form = { kode: '', nama: '', status: 'aktif', keterangan: '' };
            this.formModal = true;
        },
        openEdit(ds) {
            this.editId = ds.id;
            this.formAction = updateBase + '/' + ds.id;
            this.form = { kode: ds.kode || '', nama: ds.nama || '', status: ds.status || 'aktif', keterangan: ds.keterangan || '' };
            this.formModal = true;
        }
    };
};
</script>
@endsection
