@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="window.__mapelPage()">

    <!-- Page Breadcrumb & Header -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-gray-900 sm:text-2xl dark:text-white">
                Data Mata Pelajaran
            </h1>
            <p class="mt-1 text-xs text-gray-500 sm:text-sm dark:text-gray-400">
                Kelola daftar kurikulum, fase, dan mata pelajaran sekolah
            </p>
        </div>
    </div>

    <!-- Alert Notifications using TailAdmin UI Alert -->
    @if(session('success'))
        <x-ui.alert variant="success" class="p-4 shadow-theme-xs">
            <x-svg.check-circle class="size-5 text-success-500" />
            <x-ui.alert.title class="font-bold">Berhasil</x-ui.alert.title>
            <x-ui.alert.description>{{ session('success') }}</x-ui.alert.description>
        </x-ui.alert>
    @endif

    @if(session('error'))
        <x-ui.alert variant="destructive" class="p-4 shadow-theme-xs">
            <x-svg.octagon-alert class="size-5 text-error-500" />
            <x-ui.alert.title class="font-bold">Gagal</x-ui.alert.title>
            <x-ui.alert.description>{{ session('error') }}</x-ui.alert.description>
        </x-ui.alert>
    @endif

    @if(session('warning'))
        <x-ui.alert variant="warning" class="p-4 shadow-theme-xs">
            <x-svg.alert class="size-5 text-warning-500" />
            <x-ui.alert.title class="font-bold">Peringatan</x-ui.alert.title>
            <x-ui.alert.description>{{ session('warning') }}</x-ui.alert.description>
        </x-ui.alert>
    @endif

    <!-- Data Table Container (TailAdmin Data-Tables layout) -->
    <div class="w-full max-w-full overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">

        <!-- Top Table Controls -->
        <div class="flex flex-col gap-4 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 border-b border-gray-100 dark:border-gray-800">
            
            <!-- Left: Entries & Status Filter Form -->
            <form action="{{ url('admin/master/mata_pelajaran') }}" method="GET" class="flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
                    <span>Show</span>
                    <select name="per_page" onchange="this.form.submit()"
                        class="h-9 rounded-lg border border-gray-300 bg-transparent px-2.5 text-sm font-medium text-gray-700 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 cursor-pointer">
                        <option value="10" {{ $perPage == 10 ? 'selected' : '' }}>10</option>
                        <option value="25" {{ $perPage == 25 ? 'selected' : '' }}>25</option>
                        <option value="50" {{ $perPage == 50 ? 'selected' : '' }}>50</option>
                        <option value="100" {{ $perPage == 100 ? 'selected' : '' }}>100</option>
                        <option value="all" {{ $perPage === 'all' ? 'selected' : '' }}>All</option>
                    </select>
                    <span>entries</span>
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
                <form action="{{ url('admin/master/mata_pelajaran') }}" method="GET" class="flex items-center gap-2">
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
                        <a href="{{ url('admin/master/mata_pelajaran') }}"
                            class="inline-flex h-9 items-center justify-center rounded-lg border border-gray-300 bg-gray-50 px-2.5 text-xs font-medium text-gray-600 hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700" title="Reset Filter">
                            <x-svg.x class="size-4" />
                        </a>
                    @endif
                </form>

                <!-- Import Excel -->
                <a href="{{ url('admin/master/mata_pelajaran/import_view') }}"
                    class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg border border-emerald-300 bg-emerald-50 px-3 text-sm font-medium text-emerald-700 hover:bg-emerald-100 dark:border-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400 dark:hover:bg-emerald-500/20 shadow-theme-xs transition-colors no-underline">
                    <x-svg.file class="size-4" />
                    <span>Import Excel</span>
                </a>

                <!-- Tambah Mapel -->
                <button type="button" @click="openCreate()"
                    class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg bg-brand-500 px-3.5 text-sm font-medium text-white shadow-theme-xs hover:bg-brand-600 transition-colors cursor-pointer">
                    <x-svg.plus class="size-4" />
                    <span>Tambah Mapel</span>
                </button>
            </div>
        </div>

        <!-- Table Responsive Section -->
        <div class="max-w-full overflow-x-auto custom-scrollbar">
            <table class="w-full text-start border-collapse">
                <thead class="border-y border-gray-100 bg-gray-50/75 dark:border-gray-800 dark:bg-gray-900/50">
                    <tr>
                        <th class="w-14 px-4 py-3.5 sm:px-6 text-center text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            NO
                        </th>
                        <th class="w-28 px-4 py-3.5 sm:px-6 text-start">
                            <button type="button" class="group flex w-full items-center justify-between gap-1 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                <span>KODE</span>
                                <svg class="size-3 text-gray-400 shrink-0" viewBox="0 0 12 12" fill="none">
                                    <path d="M6 2.5L9 5.5H3L6 2.5ZM6 9.5L3 6.5H9L6 9.5Z" fill="currentColor"/>
                                </svg>
                            </button>
                        </th>
                        <th class="px-4 py-3.5 sm:px-6 text-start">
                            <button type="button" class="group flex w-full items-center justify-between gap-1 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                <span>NAMA MATA PELAJARAN</span>
                                <svg class="size-3 text-gray-400 shrink-0" viewBox="0 0 12 12" fill="none">
                                    <path d="M6 2.5L9 5.5H3L6 2.5ZM6 9.5L3 6.5H9L6 9.5Z" fill="currentColor"/>
                                </svg>
                            </button>
                        </th>
                        <th class="px-4 py-3.5 sm:px-6 text-start">
                            <button type="button" class="group flex w-full items-center justify-between gap-1 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                <span>KELOMPOK / FASE</span>
                                <svg class="size-3 text-gray-400 shrink-0" viewBox="0 0 12 12" fill="none">
                                    <path d="M6 2.5L9 5.5H3L6 2.5ZM6 9.5L3 6.5H9L6 9.5Z" fill="currentColor"/>
                                </svg>
                            </button>
                        </th>
                        <th class="px-4 py-3.5 sm:px-6 text-start">
                            <button type="button" class="group flex w-full items-center justify-between gap-1 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                <span>KETERANGAN</span>
                                <svg class="size-3 text-gray-400 shrink-0" viewBox="0 0 12 12" fill="none">
                                    <path d="M6 2.5L9 5.5H3L6 2.5ZM6 9.5L3 6.5H9L6 9.5Z" fill="currentColor"/>
                                </svg>
                            </button>
                        </th>
                        <th class="w-32 px-4 py-3.5 sm:px-6 text-center text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            STATUS
                        </th>
                        <th class="w-28 px-4 py-3.5 sm:px-6 text-center text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            AKSI
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($mata_pelajaran as $index => $row)
                        @php
                            $rowNum = $mata_pelajaran instanceof \Illuminate\Pagination\LengthAwarePaginator
                                ? ($mata_pelajaran->firstItem() + $index)
                                : ($index + 1);
                        @endphp
                        <tr class="transition hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                            <!-- No -->
                            <td class="px-4 py-4 sm:px-6 text-center text-xs font-semibold text-gray-400">
                                {{ $rowNum }}
                            </td>

                            <!-- Kode -->
                            <td class="px-4 py-4 sm:px-6 text-start">
                                <span class="inline-flex items-center rounded-md bg-gray-100 px-2.5 py-1 text-xs font-mono font-bold text-gray-800 dark:bg-gray-800 dark:text-gray-200">
                                    {{ $row->kode ?: '-' }}
                                </span>
                            </td>

                            <!-- Nama Mata Pelajaran -->
                            <td class="px-4 py-4 sm:px-6 text-start">
                                <div class="font-semibold text-sm text-gray-900 dark:text-white">
                                    {{ $row->nama }}
                                </div>
                                @if($row->urutan)
                                    <span class="text-[11px] text-gray-400">Urutan: #{{ $row->urutan }}</span>
                                @endif
                            </td>

                            <!-- Kelompok & Fase -->
                            <td class="px-4 py-4 sm:px-6 text-start">
                                <div class="flex flex-col gap-1">
                                    <span class="text-xs font-medium text-gray-700 dark:text-gray-300">
                                        {{ $row->kelompok ?: 'Umum' }}
                                    </span>
                                    @if($row->fase)
                                        <span class="inline-flex w-fit items-center rounded px-1.5 py-0.5 text-[10px] font-semibold bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400">
                                            Fase {{ $row->fase }}
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <!-- Keterangan -->
                            <td class="px-4 py-4 sm:px-6 text-start text-sm text-gray-500 dark:text-gray-400">
                                {{ $row->keterangan ?: '-' }}
                            </td>

                            <!-- Status -->
                            <td class="px-4 py-4 sm:px-6 text-center">
                                @if($row->status === 'aktif')
                                    <span class="inline-flex items-center justify-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400">
                                        <span class="size-1.5 rounded-full bg-emerald-500"></span>
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center justify-center gap-1.5 rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-400">
                                        <span class="size-1.5 rounded-full bg-gray-400"></span>
                                        Nonaktif
                                    </span>
                                @endif
                            </td>

                            <!-- Aksi -->
                            <td class="px-4 py-4 sm:px-6 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <!-- Edit Button -->
                                    <button type="button"
                                        data-id="{{ $row->id }}"
                                        data-kode="{{ $row->kode ?? '' }}"
                                        data-nama="{{ $row->nama }}"
                                        data-fase="{{ $row->fase ?: 'E/F' }}"
                                        data-kelompok="{{ $row->kelompok ?? '' }}"
                                        data-urutan="{{ $row->urutan ?? 99 }}"
                                        data-status="{{ $row->status ?: 'aktif' }}"
                                        data-keterangan="{{ $row->keterangan ?? '' }}"
                                        @click="openEdit($el.dataset)"
                                        title="Edit Data"
                                        class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-600 hover:border-brand-500 hover:text-brand-500 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:text-brand-400 shadow-theme-xs transition-colors cursor-pointer">
                                        <x-svg.pencil class="size-4" />
                                    </button>

                                    <!-- Delete Button using TailAdmin Modal -->
                                    <button type="button" title="Hapus Data"
                                        @click="$dispatch('open-confirm-modal', {
                                            action: '{{ url('admin/master/mata_pelajaran/delete/' . $row->id) }}',
                                            method: 'POST',
                                            title: 'Hapus Mata Pelajaran',
                                            message: 'Apakah Anda yakin ingin menghapus mata pelajaran {{ addslashes($row->nama) }}? Data yang dihapus tidak dapat dipulihkan kembali.',
                                            variant: 'destructive',
                                            confirmText: 'Ya, Hapus Data'
                                        })"
                                        class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-error-600 hover:border-error-500 hover:bg-error-50 dark:border-gray-800 dark:bg-gray-900 dark:text-error-400 dark:hover:bg-error-500/10 shadow-theme-xs transition-colors cursor-pointer">
                                        <x-svg.trash-bin class="size-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-gray-400 dark:text-gray-500">
                                <div class="flex flex-col items-center justify-center">
                                    <span class="flex size-14 items-center justify-center rounded-full bg-gray-100 text-gray-400 dark:bg-gray-800">
                                        <x-svg.book class="size-7" />
                                    </span>
                                    <h4 class="mt-3 text-sm font-semibold text-gray-800 dark:text-white">Data Mata Pelajaran Kosong</h4>
                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Belum ada data mata pelajaran yang cocok dengan filter pencarian.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Table Footer Pagination -->
        @if($mata_pelajaran instanceof \Illuminate\Pagination\LengthAwarePaginator && $mata_pelajaran->hasPages())
            <div class="flex flex-col sm:flex-row items-center justify-between gap-4 border-t border-gray-100 px-5 py-4 sm:px-6 dark:border-gray-800">
                <div class="text-sm text-gray-500 dark:text-gray-400">
                    Showing <span class="font-medium text-gray-800 dark:text-white">{{ $mata_pelajaran->firstItem() ?? 0 }}</span> to
                    <span class="font-medium text-gray-800 dark:text-white">{{ $mata_pelajaran->lastItem() ?? 0 }}</span> of
                    <span class="font-medium text-gray-800 dark:text-white">{{ $mata_pelajaran->total() }}</span> entries
                </div>
                <div>
                    {{ $mata_pelajaran->links() }}
                </div>
            </div>
        @endif

    </div>

    @include('pages.admin.master.mata_pelajaran.partials._modal-form')
</div>

<script>
window.__mapelPage = function () {
    const storeUrl = @js(url('admin/master/mata_pelajaran/store'));
    const updateBase = @js(url('admin/master/mata_pelajaran/update'));
    return {
        formModal: false,
        editId: null,
        formAction: storeUrl,
        form: { kode: '', nama: '', fase: 'E/F', kelompok: 'A. Umum/Wajib', urutan: 99, status: 'aktif', keterangan: '' },
        openCreate() {
            this.editId = null;
            this.formAction = storeUrl;
            this.form = { kode: '', nama: '', fase: 'E/F', kelompok: 'A. Umum/Wajib', urutan: 99, status: 'aktif', keterangan: '' };
            this.formModal = true;
        },
        openEdit(ds) {
            this.editId = ds.id;
            this.formAction = updateBase + '/' + ds.id;
            this.form = {
                kode: ds.kode || '', nama: ds.nama || '', fase: ds.fase || 'E/F',
                kelompok: ds.kelompok || '', urutan: ds.urutan || 99, status: ds.status || 'aktif', keterangan: ds.keterangan || ''
            };
            this.formModal = true;
        }
    };
};
</script>
@endsection
