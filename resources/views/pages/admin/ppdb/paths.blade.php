@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{
    addModal: false,
    editModal: false,
    editId: null,
    editName: '',
    editCode: '',
    editDesc: '',
    startEdit(p) {
        this.editId = p.id;
        this.editName = p.name || '';
        this.editCode = p.code || '';
        this.editDesc = p.description || '';
        this.editModal = true;
    }
}" @keydown.escape.window="addModal = false; editModal = false">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Jalur Pendaftaran PPDB</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Kelola jalur zonasi, afirmasi, prestasi, dan perpindahan tugas orang tua.</p>
        </div>
        <button type="button" @click="addModal = true" class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2 text-xs sm:text-sm font-semibold text-white hover:bg-brand-600 transition cursor-pointer">
            <x-svg.plus class="size-4" />
            <span>Tambah Jalur</span>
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
                        <th class="py-3.5 px-4 text-start">Kode</th>
                        <th class="py-3.5 px-4 text-start">Nama Jalur</th>
                        <th class="py-3.5 px-4 text-start">Deskripsi</th>
                        <th class="py-3.5 px-4 text-center w-32">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($paths as $idx => $p)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                            <td class="py-3 px-4 text-center text-gray-400">{{ $idx + 1 }}</td>
                            <td class="py-3 px-4 font-mono text-xs font-bold text-brand-600">{{ $p->code ?: '-' }}</td>
                            <td class="py-3 px-4 font-semibold text-gray-800 dark:text-white">{{ $p->name }}</td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-300">{{ $p->description ?: '-' }}</td>
                            <td class="py-3 px-4 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" @click="startEdit(@js(['id' => $p->id, 'name' => $p->name, 'code' => $p->code, 'description' => $p->description]))"
                                        title="Edit" class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-warning-600 hover:bg-warning-50 dark:border-gray-700 dark:bg-gray-800 cursor-pointer"><x-svg.pencil class="size-4" /></button>
                                    <form action="{{ route('admin.ppdb.paths.delete', $p->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus jalur ini?')">
                                        @csrf
                                        <button type="submit" title="Hapus" class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-error-600 hover:bg-error-50 dark:border-gray-700 dark:bg-gray-800 cursor-pointer"><x-svg.trash class="size-4" /></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-12"><x-common.empty-state title="Belum Ada Jalur PPDB" description="Tambahkan jalur pendaftaran seperti Zonasi, Prestasi, atau Afirmasi." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Tambah --}}
    <div x-cloak x-show="addModal" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="addModal = false"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-white shadow-2xl dark:bg-gray-900 p-6 z-10">
            <h3 class="text-base font-bold text-gray-800 dark:text-white mb-4">Tambah Jalur Pendaftaran</h3>
            <form action="{{ route('admin.ppdb.paths.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Nama Jalur *</label>
                    <input type="text" name="name" required placeholder="Zonasi / Prestasi / Afirmasi" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Kode Singkat</label>
                    <input type="text" name="code" placeholder="ZON" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Keterangan</label>
                    <textarea name="description" rows="2" class="w-full rounded-xl border border-gray-200 bg-white p-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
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
            <h3 class="text-base font-bold text-gray-800 dark:text-white mb-4">Edit Jalur Pendaftaran</h3>
            <form :action="'{{ url('/admin/ppdb/paths/update') }}/' + editId" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Nama Jalur *</label>
                    <input type="text" name="name" x-model="editName" required class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Kode Singkat</label>
                    <input type="text" name="code" x-model="editCode" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Keterangan</label>
                    <textarea name="description" x-model="editDesc" rows="2" class="w-full rounded-xl border border-gray-200 bg-white p-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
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
