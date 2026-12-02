@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{
    addModal: false,
    editModal: false,
    editId: null,
    editPath: '',
    editMajor: '',
    editQuota: 36,
    editYear: '{{ date('Y') }}',
    startEdit(q) {
        this.editId = q.id;
        this.editPath = q.path_id || '';
        this.editMajor = q.major_id || '';
        this.editQuota = q.quota || 36;
        this.editYear = q.year || '{{ date('Y') }}';
        this.editModal = true;
    }
}" @keydown.escape.window="addModal = false; editModal = false">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Kuota Penerimaan PPDB</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Alokasi daya tampung per jalur pendaftaran dan peminatan/jurusan.</p>
        </div>
        <button type="button" @click="addModal = true" class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2 text-xs sm:text-sm font-semibold text-white hover:bg-brand-600 transition cursor-pointer">
            <x-svg.plus class="size-4" />
            <span>Tambah Kuota</span>
        </button>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif

    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/70 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-900/50 dark:text-gray-400">
                        <th class="py-3.5 px-4 text-center w-12">No</th>
                        <th class="py-3.5 px-4 text-start">Jalur Pendaftaran</th>
                        <th class="py-3.5 px-4 text-start">Jurusan / Peminatan</th>
                        <th class="py-3.5 px-4 text-center">Kuota</th>
                        <th class="py-3.5 px-4 text-center">Tahun</th>
                        <th class="py-3.5 px-4 text-center w-32">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($quotas as $idx => $q)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                            <td class="py-3 px-4 text-center text-gray-400">{{ $idx + 1 }}</td>
                            <td class="py-3 px-4 font-semibold text-gray-800 dark:text-white">{{ $q->path_name ?: 'Umum' }}</td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-300">{{ $q->major_name ?: 'Semua Peminatan' }}</td>
                            <td class="py-3 px-4 text-center font-bold text-brand-600">{{ $q->quota }} Siswa</td>
                            <td class="py-3 px-4 text-center font-mono">{{ $q->year }}</td>
                            <td class="py-3 px-4 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" @click="startEdit(@js(['id' => $q->id, 'path_id' => $q->path_id, 'major_id' => $q->major_id, 'quota' => $q->quota, 'year' => $q->year]))"
                                        title="Edit" class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-warning-600 hover:bg-warning-50 dark:border-gray-700 dark:bg-gray-800 cursor-pointer"><x-svg.pencil class="size-4" /></button>
                                    <form action="{{ route('admin.ppdb.quotas.delete', $q->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus kuota ini?')">
                                        @csrf
                                        <button type="submit" title="Hapus" class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-error-600 hover:bg-error-50 dark:border-gray-700 dark:bg-gray-800 cursor-pointer"><x-svg.trash class="size-4" /></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-12"><x-common.empty-state title="Belum Ada Kuota" description="Tetapkan alokasi kuota daya tampung PPDB." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Tambah --}}
    <div x-cloak x-show="addModal" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="addModal = false"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-white shadow-2xl dark:bg-gray-900 p-6 z-10">
            <h3 class="text-base font-bold text-gray-800 dark:text-white mb-4">Tambah Kuota PPDB</h3>
            <form action="{{ route('admin.ppdb.quotas.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Jalur Pendaftaran</label>
                    <select name="path_id" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <option value="">-- Umum --</option>
                        @foreach($paths ?? [] as $p)
                            <option value="{{ $p->id }}">{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Jurusan / Peminatan</label>
                    <select name="major_id" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <option value="">-- Semua --</option>
                        @foreach($majors ?? [] as $m)
                            <option value="{{ $m->id }}">{{ $m->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Kuota *</label>
                        <input type="number" name="quota" min="1" required value="36" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Tahun</label>
                        <input type="text" name="year" value="{{ date('Y') }}" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="addModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold border border-gray-200 dark:border-gray-700 cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-brand-500 text-white hover:bg-brand-600 cursor-pointer">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit --}}
    <div x-cloak x-show="editModal" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="editModal = false"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-white shadow-2xl dark:bg-gray-900 p-6 z-10">
            <h3 class="text-base font-bold text-gray-800 dark:text-white mb-4">Edit Kuota PPDB</h3>
            <form :action="'{{ url('/admin/ppdb/quotas/update') }}/' + editId" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Jalur Pendaftaran</label>
                    <select name="path_id" x-model="editPath" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <option value="">-- Umum --</option>
                        @foreach($paths ?? [] as $p)
                            <option value="{{ $p->id }}">{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Jurusan / Peminatan</label>
                    <select name="major_id" x-model="editMajor" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <option value="">-- Semua --</option>
                        @foreach($majors ?? [] as $m)
                            <option value="{{ $m->id }}">{{ $m->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Kuota *</label>
                        <input type="number" name="quota" min="1" x-model="editQuota" required class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Tahun</label>
                        <input type="text" name="year" x-model="editYear" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="editModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold border border-gray-200 dark:border-gray-700 cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-brand-500 text-white hover:bg-brand-600 cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
