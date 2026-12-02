@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="window.__tahunAjaranPage()">

    <!-- Page Header & Breadcrumb -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">
            Data Tahun Ajaran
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

    <!-- Data Table Container -->
    <div class="w-full max-w-full overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">

        <!-- Top Table Controls -->
        <div class="flex flex-col gap-4 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 border-b border-gray-100 dark:border-gray-800">
            <div>
                <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Daftar Tahun Ajaran</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Kelola periode tahun akademik dan semester aktif sekolah.</p>
            </div>
            <div class="flex items-center gap-3">
                <button type="button" @click="openCreate()"
                    class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2.5 text-xs sm:text-sm font-medium text-white shadow-theme-xs hover:bg-brand-600 focus:outline-hidden transition-all cursor-pointer">
                    <x-svg.plus class="size-4" />
                    <span>Tambah Tahun Ajaran</span>
                </button>
            </div>
        </div>

        <!-- Table View -->
        <div class="max-w-full overflow-x-auto">
            <table class="w-full text-start border-collapse">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/75 text-start text-xs font-semibold text-gray-500 uppercase tracking-wider dark:border-gray-800 dark:bg-gray-900/50 dark:text-gray-400">
                        <th class="px-5 py-3.5 text-start w-16">No</th>
                        <th class="px-5 py-3.5 text-start">Tahun Ajaran</th>
                        <th class="px-5 py-3.5 text-start">Semester</th>
                        <th class="px-5 py-3.5 text-start">Status</th>
                        <th class="px-5 py-3.5 text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-xs sm:text-sm dark:divide-gray-800">
                    @forelse($tahun_ajaran as $index => $row)
                        @php
                            $isActive = (string)$row->status === 'Active';
                            $isUnlocked = !$isActive && is_school_year_unlocked((int) $row->id);
                        @endphp
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition-colors {{ $isActive ? 'bg-brand-50/20 dark:bg-brand-500/5' : '' }}">
                            <td class="px-5 py-4 text-gray-500 dark:text-gray-400 font-medium">
                                {{ $index + 1 }}
                            </td>
                            <td class="px-5 py-4 font-semibold text-gray-800 dark:text-white/90">
                                {{ $row->year }}
                            </td>
                            <td class="px-5 py-4 text-gray-700 dark:text-gray-300 font-medium">
                                {{ $row->semester }}
                            </td>
                            <td class="px-5 py-4">
                                @if($isActive)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-success-50 px-2.5 py-1 text-xs font-semibold text-success-700 border border-success-200 dark:bg-success-500/10 dark:text-success-400 dark:border-success-500/20">
                                        <span class="size-1.5 rounded-full bg-success-500 animate-pulse"></span>
                                        Aktif
                                    </span>
                                @elseif($isUnlocked)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-warning-50 px-2.5 py-1 text-xs font-semibold text-warning-700 border border-warning-200 dark:bg-warning-500/15 dark:text-warning-300 dark:border-warning-500/30">
                                        Arsip (Kunci Dibuka)
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-400">
                                        Arsip (Terkunci)
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-end">
                                <div class="flex items-center justify-end gap-2">
                                    @if(!$isActive)
                                        <form action="{{ route('admin.master.tahun_ajaran.toggleLock', $row->id) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" title="{{ $isUnlocked ? 'Kunci kembali arsip (hanya baca)' : 'Buka kunci sementara untuk revisi data arsip' }}"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer {{ $isUnlocked ? 'bg-warning-100 text-warning-800 hover:bg-warning-200 dark:bg-warning-500/20 dark:text-warning-300' : 'border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300' }}">
                                                <span>{{ $isUnlocked ? 'Kunci Arsip' : 'Buka Kunci' }}</span>
                                            </button>
                                        </form>
                                        <form action="{{ route('admin.master.tahun_ajaran.setActive', $row->id) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" title="Jadikan Tahun Ajaran Aktif"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-brand-50 text-brand-600 hover:bg-brand-100 dark:bg-brand-500/10 dark:text-brand-400 dark:hover:bg-brand-500/20 transition cursor-pointer">
                                                <x-svg.check class="size-3.5" />
                                                <span>Aktifkan</span>
                                            </button>
                                        </form>
                                    @endif

                                    <button type="button"
                                        data-id="{{ $row->id }}"
                                        data-year="{{ $row->year }}"
                                        data-semester="{{ $row->semester }}"
                                        data-status="{{ $row->status }}"
                                        @click="openEdit($el.dataset)"
                                        title="Edit"
                                        class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 text-gray-600 hover:border-brand-500 hover:text-brand-500 dark:border-gray-700 dark:text-gray-400 dark:hover:border-brand-400 dark:hover:text-brand-400 transition cursor-pointer">
                                        <x-svg.edit class="size-4" />
                                    </button>

                                    <form action="{{ route('admin.master.tahun_ajaran.destroy', $row->id) }}" method="POST"
                                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus data tahun ajaran {{ $row->year }} ({{ $row->semester }})?');" class="inline">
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
                            <td colspan="5" class="py-12">
                                <x-common.empty-state
                                    title="Belum Ada Data Tahun Ajaran"
                                    description="Silakan tambahkan data tahun ajaran baru untuk mengaktifkan sistem akademik sekolah."
                                    action-label="Tambah Tahun Ajaran"
                                    :action-url="route('admin.master.tahun_ajaran.create')"
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @include('pages.admin.master.tahun_ajaran.partials._modal-form')
</div>

<script>
window.__tahunAjaranPage = function () {
    const storeUrl = @js(route('admin.master.tahun_ajaran.store'));
    const updateBase = @js(url('admin/master/tahun_ajaran/update'));
    return {
        formModal: false,
        editId: null,
        formAction: storeUrl,
        form: { year: '', semester: 'Ganjil', status: 'Active' },
        openCreate() {
            this.editId = null;
            this.formAction = storeUrl;
            this.form = { year: '', semester: 'Ganjil', status: 'Active' };
            this.formModal = true;
        },
        openEdit(ds) {
            this.editId = ds.id;
            this.formAction = updateBase + '/' + ds.id;
            this.form = { year: ds.year || '', semester: ds.semester || 'Ganjil', status: ds.status || 'Active' };
            this.formModal = true;
        }
    };
};
</script>
@endsection
