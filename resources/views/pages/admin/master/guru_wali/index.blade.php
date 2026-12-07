@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="window.__masterGuruWaliPage()">

    <!-- Page Header & Breadcrumb -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">
                Manajemen Guru Wali
            </h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Pengelolaan dan penugasan siswa binaan (anak wali) kepada guru pendamping. Terpusat dari <strong>BENLUTU DATA CENTER</strong> (cukup tarik 1 klik tanpa input dobel).
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form action="{{ route('admin.master.guru_wali.sync_bdc') }}" method="POST" x-data="{ syncing: false }" @submit="if (syncing) { $event.preventDefault(); return; } syncing = true;">
                @csrf
                <button type="submit" :disabled="syncing" :class="syncing ? 'opacity-60 cursor-wait' : ''"
                    class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-brand-600 px-4 text-xs font-bold text-white hover:bg-brand-700 shadow-theme-xs transition cursor-pointer">
                    <svg class="size-4" :class="syncing ? 'animate-spin' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    <span x-text="syncing ? 'Menarik dari Data Center...' : 'Tarik Guru Wali dari Data Center'"></span>
                </button>
            </form>
            <a href="{{ route('admin.utility.dapodik') }}"
               class="inline-flex h-10 items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800 transition">
                <span>Pengaturan Data Center</span>
            </a>
        </div>
    </div>

    @if(session('error'))
        <div class="flex items-center justify-between rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300" role="alert">
            <span class="font-medium">{{ session('error') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-error-600 hover:text-error-800 dark:text-error-400 cursor-pointer"><x-svg.x class="size-5" /></button>
        </div>
    @endif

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
            <div>
                <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Daftar Guru Pembimbing Wali</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Total {{ count($gtk_list) }} Tenaga Pendidik (Guru).</p>
            </div>
            <form action="{{ route('admin.master.guru_wali.index') }}" method="GET" class="relative">
                <input type="text" name="keyword" value="{{ $keyword }}" placeholder="Cari nama / NIP guru..."
                    class="h-9 w-48 sm:w-64 rounded-lg border border-gray-300 bg-transparent ps-8 pe-3 text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:text-white">
                <span class="absolute inset-y-0 start-2.5 flex items-center text-gray-400">
                    <x-svg.search class="size-3.5" />
                </span>
            </form>
        </div>

        <!-- Table View -->
        <div class="max-w-full overflow-x-auto">
            <table class="w-full text-start border-collapse">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/75 text-start text-xs font-semibold text-gray-500 uppercase tracking-wider dark:border-gray-800 dark:bg-gray-900/50 dark:text-gray-400">
                        <th class="px-5 py-3.5 text-start w-16">No</th>
                        <th class="px-5 py-3.5 text-start">Guru Pembina</th>
                        <th class="px-5 py-3.5 text-start">NIP / NUPTK</th>
                        <th class="px-5 py-3.5 text-start">Jabatan</th>
                        <th class="px-5 py-3.5 text-center">Jumlah Anak Wali</th>
                        <th class="px-5 py-3.5 text-end">Aksi Penugasan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-xs sm:text-sm dark:divide-gray-800">
                    @forelse($gtk_list as $index => $row)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition-colors">
                            <td class="px-5 py-4 text-gray-500 dark:text-gray-400 font-medium">
                                {{ $index + 1 }}
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="size-9 rounded-full bg-brand-50 border border-brand-200 dark:bg-brand-500/10 dark:border-brand-500/20 text-brand-600 dark:text-brand-400 flex items-center justify-center font-bold text-xs shrink-0 overflow-hidden">
                                        @if($row->foto && file_exists(public_path('uploads/gtk/' . $row->foto)))
                                            <img src="{{ asset('uploads/gtk/' . $row->foto) }}" alt="{{ $row->nama }}" class="size-full object-cover">
                                        @else
                                            {{ strtoupper(substr($row->nama, 0, 2)) }}
                                        @endif
                                    </div>
                                    <div>
                                        <div class="font-bold text-gray-800 dark:text-white/90">{{ $row->nama }}</div>
                                        <div class="text-[11px] text-gray-400">{{ $row->jenis_ptk ?? 'Guru' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-gray-600 dark:text-gray-400">
                                {{ $row->nip ?: ($row->nuptk ?: '-') }}
                            </td>
                            <td class="px-5 py-4 text-gray-700 dark:text-gray-300">
                                {{ $row->jabatan ?? 'Guru Mata Pelajaran' }}
                            </td>
                            <td class="px-5 py-4 text-center">
                                @if($row->anak_wali_count > 0)
                                    <button type="button"
                                        data-id="{{ $row->id }}"
                                        data-nama="{{ $row->nama }}"
                                        data-nip="{{ $row->nip ?: ($row->nuptk ?: '-') }}"
                                        @click="openView($el.dataset.id, $el.dataset.nama, $el.dataset.nip)"
                                        title="Klik untuk melihat daftar siswa bimbingan"
                                        class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 text-xs font-bold text-brand-600 border border-brand-200 hover:bg-brand-100 hover:border-brand-300 dark:bg-brand-500/10 dark:text-brand-400 dark:border-brand-500/20 dark:hover:bg-brand-500/20 transition cursor-pointer">
                                        <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                                        {{ $row->anak_wali_count }} Siswa
                                    </button>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                                        0 Siswa
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-end">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <button type="button"
                                        data-id="{{ $row->id }}"
                                        data-nama="{{ $row->nama }}"
                                        data-nip="{{ $row->nip ?: ($row->nuptk ?: '-') }}"
                                        @click="openView($el.dataset.id, $el.dataset.nama, $el.dataset.nip)"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 hover:border-brand-300 hover:text-brand-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:border-brand-500/40 dark:hover:text-brand-300 shadow-theme-xs transition cursor-pointer">
                                        <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                        <span>Lihat Siswa</span>
                                    </button>
                                    <button type="button"
                                        data-id="{{ $row->id }}"
                                        data-nama="{{ $row->nama }}"
                                        @click="openAssign($el.dataset.id, $el.dataset.nama)"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-brand-500 hover:bg-brand-600 text-white shadow-theme-xs transition cursor-pointer">
                                        <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                                        <span>Atur Anak Wali</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12">
                                <x-common.empty-state
                                    title="Tidak Ada Data Guru"
                                    description="Tidak ditemukan data GTK dengan jenis PTK 'Guru' di sistem."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @include('pages.admin.master.guru_wali.partials._modal-view')
    @include('pages.admin.master.guru_wali.partials._modal-assign')
</div>

<script>
window.__masterGuruWaliPage = function () {
    const jsonBase = @js(url('admin/master/guru_wali/json'));
    const saveBase = @js(url('admin/master/guru_wali/save'));
    return {
        viewModal: false,
        viewLoading: false,
        viewSearch: '',
        assignedStudents: [],
        guruNip: '-',
        assignModal: false,
        loading: false,
        guruId: null,
        guruNama: '',
        saveAction: '#',
        students: [],
        selectedIds: [],
        searchText: '',
        onlyUnassigned: false,
        async openView(id, nama, nip) {
            this.guruId = Number(id);
            this.guruNama = nama || '';
            this.guruNip = nip || '-';
            this.viewSearch = '';
            this.assignedStudents = [];
            this.viewModal = true;
            this.viewLoading = true;
            try {
                const res = await fetch(jsonBase + '/' + id, { headers: { 'Accept': 'application/json' } });
                const d = await res.json();
                if (d.guru && d.guru.nip) this.guruNip = d.guru.nip;
                this.assignedStudents = d.assigned_students || (d.students || []).filter((s) => Number(s.guru_wali_id) === Number(id));
            } catch (_) {
                this.assignedStudents = [];
            }
            this.viewLoading = false;
        },
        filteredAssigned() {
            const q = this.viewSearch.trim().toLowerCase();
            if (!q) return this.assignedStudents;
            return this.assignedStudents.filter((st) => {
                return (st.nama || '').toLowerCase().includes(q)
                    || (st.nisn || '').toLowerCase().includes(q)
                    || (st.nipd || '').toLowerCase().includes(q)
                    || (st.kelas || '').toLowerCase().includes(q);
            });
        },
        async openAssign(id, nama) {
            this.guruId = Number(id);
            this.guruNama = nama;
            this.saveAction = saveBase + '/' + id;
            this.searchText = '';
            this.onlyUnassigned = false;
            this.assignModal = true;
            this.loading = true;
            try {
                const res = await fetch(jsonBase + '/' + id, { headers: { 'Accept': 'application/json' } });
                const d = await res.json();
                this.students = d.students || [];
                this.selectedIds = (d.selected_ids || []).map(Number);
            } catch (_) {
                this.students = [];
                this.selectedIds = [];
            }
            this.loading = false;
        },
        isSelected(id) { return this.selectedIds.includes(Number(id)); },
        toggleId(id) {
            const num = Number(id);
            if (this.isSelected(num)) this.selectedIds = this.selectedIds.filter(x => x !== num);
            else this.selectedIds.push(num);
        },
        filteredStudents() {
            const q = this.searchText.trim().toLowerCase();
            return this.students.filter((st) => {
                if (this.onlyUnassigned && st.guru_wali_id && st.guru_wali_id !== this.guruId && !this.isSelected(st.id)) return false;
                if (!q) return true;
                return (st.nama || '').toLowerCase().includes(q)
                    || (st.nisn || '').toLowerCase().includes(q)
                    || (st.kelas || '').toLowerCase().includes(q);
            });
        }
    };
};
</script>
@endsection
