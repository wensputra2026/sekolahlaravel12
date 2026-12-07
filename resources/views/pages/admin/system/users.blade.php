@extends('layouts.app')

@section('content')
@php
    $groupLabel = match ($group) {
        'gtk' => 'GTK',
        'siswa' => 'Siswa',
        default => 'Admin',
    };
    $refreshUrl = match ($group) {
        'gtk' => route('admin.users.gtk'),
        'siswa' => route('admin.users.siswa'),
        default => route('admin.users.admin'),
    };
    $defaultRoleVal = match ($group) {
        'gtk' => 'GTK',
        'siswa' => 'Siswa',
        default => 'Admin',
    };
@endphp

<script>
window.__adminUsersPage = function () {
    return {
        addModal: false,
        editModal: false,
        genModal: false,
        addRole: '{{ $defaultRoleVal }}',
        addName: '',
        addEmail: '',
        addGtkId: '',
        editAction: '',
        editName: '',
        editEmail: '',
        editRole: 'Admin',
        editGtkId: '',
        editTaskIds: [],

        openEdit(btn) {
            const d = btn.dataset;
            this.editAction = d.action || '';
            this.editName = d.name || '';
            this.editEmail = d.email || '';
            this.editRole = d.role || 'Admin';
            this.editGtkId = d.gtkId || '';
            try {
                this.editTaskIds = JSON.parse(d.taskIds || '[]').map(String);
            } catch (_) {
                this.editTaskIds = [];
            }
            this.editModal = true;
        },

        onSelectGtk(sel) {
            const opt = sel.options[sel.selectedIndex];
            if (opt && opt.value) {
                this.addName = opt.dataset.nama || this.addName;
                this.addEmail = opt.dataset.email || this.addEmail;
            }
        }
    };
};
</script>

<div class="space-y-6" x-data="window.__adminUsersPage()">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Kelola akun login, edit data pengguna, reset kata sandi, dan aktivasi akses.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($group === 'siswa')
                <button type="button" @click="genModal = true" class="inline-flex min-h-11 items-center gap-1.5 rounded-xl bg-success-500 px-3.5 text-xs font-semibold text-white hover:bg-success-600 shadow-theme-xs transition cursor-pointer">
                    <x-svg.users class="size-4" />
                    <span>Generate Akun</span>
                </button>
            @elseif($group === 'gtk')
                <form action="{{ route('admin.users.sync_sso_gtk') }}" method="POST" onsubmit="return confirm('Tarik & sinkronkan username dan password SSO / User Login GTK dari BENLUTU DATA CENTER?')">
                    @csrf
                    <button type="submit" class="inline-flex min-h-11 items-center gap-1.5 rounded-xl bg-blue-600 px-3.5 text-xs font-semibold text-white hover:bg-blue-700 shadow-theme-xs transition cursor-pointer">
                        <x-svg.key class="size-4" />
                        <span>Tarik SSO GTK</span>
                    </button>
                </form>
                <form action="{{ route('admin.users.generate_gtk') }}" method="POST" onsubmit="return confirm('Generate akun otomatis untuk semua GTK yang belum memiliki akun?')">
                    @csrf
                    <button type="submit" class="inline-flex min-h-11 items-center gap-1.5 rounded-xl bg-success-500 px-3.5 text-xs font-semibold text-white hover:bg-success-600 shadow-theme-xs transition cursor-pointer">
                        <x-svg.users class="size-4" />
                        <span>Generate Akun GTK</span>
                    </button>
                </form>
            @endif
            <a href="{{ $refreshUrl }}" class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 shadow-theme-xs transition">
                <span>Refresh</span>
            </a>
            <button type="button" @click="addModal = true" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-brand-500 px-4 text-xs sm:text-sm font-semibold text-white hover:bg-brand-600 shadow-theme-xs transition cursor-pointer">
                <x-svg.plus class="size-4" />
                <span>Tambah User</span>
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-xs sm:text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">
            <ul class="list-disc ps-5 space-y-1">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Card Daftar Pengguna (tanpa tab duplikat, navigasi dari sidebar) -->
    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <!-- Toolbar -->
        <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 border-b border-gray-100 dark:border-gray-800">
            <div class="flex items-center gap-2">
                <span class="flex size-8 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                    <x-svg.user-circle class="size-4" />
                </span>
                <h3 class="text-sm font-bold text-gray-800 dark:text-white">Daftar Pengguna ({{ $groupLabel }})</h3>
            </div>

            <form method="GET" class="flex flex-wrap items-center gap-2">
                <select name="per_page" onchange="this.form.submit()" class="h-11 rounded-xl border border-gray-200 bg-white px-3 text-xs font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    @foreach([10, 15, 20, 30, 60, 100] as $pp)
                        <option value="{{ $pp }}" {{ ($perPage ?? 20) == $pp ? 'selected' : '' }}>{{ $pp }}</option>
                    @endforeach
                </select>
                <div class="flex items-center gap-1.5">
                    <input type="text" name="keyword" value="{{ $keyword }}" placeholder="Cari user..."
                        class="h-11 w-48 sm:w-56 rounded-xl border border-gray-200 bg-transparent px-3 text-xs text-gray-800 dark:border-gray-700 dark:text-white" />
                    <button type="submit" class="inline-flex h-11 min-w-11 items-center justify-center rounded-xl bg-brand-500 px-3.5 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">
                        <x-svg.search class="size-4" />
                    </button>
                </div>
            </form>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/60 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800/30 dark:text-gray-400">
                        <th class="py-3.5 px-4 text-center w-12">No</th>
                        <th class="py-3.5 px-4 text-start">Nama &amp; Email</th>
                        <th class="py-3.5 px-4 text-center">Role</th>
                        @if($group === 'siswa')
                            <th class="py-3.5 px-4 text-center">Kelas</th>
                        @endif
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-center">Dibuat Pada</th>
                        <th class="py-3.5 px-4 text-center w-48">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($users as $idx => $u)
                        @php
                            $isActive = strtolower($u->status ?? 'active') === 'active';
                            $isSelf = auth()->id() == $u->id;
                            $tasksForUser = !empty($u->id_gtk) ? ($userTasks[$u->id_gtk] ?? []) : [];
                            $taskIdsForUser = !empty($u->id_gtk) ? ($userTaskIds[$u->id_gtk] ?? []) : [];
                        @endphp
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                            <td class="py-3 px-4 text-center text-gray-400">{{ $users->firstItem() + $idx }}</td>
                            <td class="py-3 px-4">
                                <div class="font-semibold text-gray-800 dark:text-white">{{ $u->name }}</div>
                                <div class="text-xs text-gray-500 dark:text-gray-400 font-mono">{{ $u->email }}</div>
                                @if($u->gtk_nip || $u->siswa_nisn)
                                    <div class="text-[11px] text-gray-400 font-mono">{{ $u->gtk_nip ? 'NIP: ' . $u->gtk_nip : 'NISN: ' . $u->siswa_nisn }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex items-center rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                                    {{ $u->role }}
                                </span>
                                @if(!empty($tasksForUser))
                                    <div class="mt-1 flex flex-wrap items-center justify-center gap-1">
                                        @foreach($tasksForUser as $tName)
                                            <span class="rounded-full border border-gray-200 bg-gray-50 px-2 py-0.5 text-[10px] font-medium text-gray-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ $tName }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            @if($group === 'siswa')
                                <td class="py-3 px-4 text-center">
                                    <span class="inline-flex items-center rounded-full bg-sky-50 px-2.5 py-0.5 text-[11px] font-semibold text-sky-700 dark:bg-sky-500/15 dark:text-sky-300">{{ $u->nama_kelas ?: '-' }}</span>
                                </td>
                            @endif
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $isActive ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400' }}">
                                    {{ $isActive ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center text-xs text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                {{ $u->created_at ? format_tanggal_indo($u->created_at) : '-' }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                <div class="inline-flex items-center justify-center gap-1">
                                    <!-- Edit User -->
                                    <button type="button"
                                        data-action="{{ route('admin.users.update', $u->id) }}"
                                        data-name="{{ $u->name }}"
                                        data-email="{{ $u->email }}"
                                        data-role="{{ $u->role }}"
                                        data-gtk-id="{{ $u->id_gtk ?? '' }}"
                                        data-task-ids='@json($taskIdsForUser)'
                                        @click="openEdit($el)"
                                        title="Edit Pengguna"
                                        class="inline-flex size-9 items-center justify-center rounded-lg border border-warning-200 bg-warning-50 text-warning-700 hover:bg-warning-100 dark:border-warning-500/30 dark:bg-warning-500/15 dark:text-warning-300 cursor-pointer">
                                        <x-svg.pencil class="size-4" />
                                    </button>

                                    <!-- Reset Password -->
                                    <form action="{{ route('admin.users.reset_password', $u->id) }}" method="POST" onsubmit="return confirm('Reset kata sandi akun {{ addslashes($u->name) }} ke {{ $group === 'siswa' ? 'NISN default (wajib ganti sandi saat login)' : '123456' }}?')">
                                        @csrf
                                        <button type="submit" title="Reset Password"
                                            class="inline-flex size-9 items-center justify-center rounded-lg border border-brand-200 bg-brand-50 text-brand-600 hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-300 cursor-pointer">
                                            <svg class="size-4 stroke-current" fill="none" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1 1 21.75 8.25Z" /></svg>
                                        </button>
                                    </form>

                                    <!-- Aktifkan / Nonaktifkan -->
                                    @if(!$isSelf)
                                        <form action="{{ route('admin.users.toggle_status', $u->id) }}" method="POST" onsubmit="return confirm('{{ $isActive ? 'Nonaktifkan akun ini?' : 'Aktifkan kembali akun ini?' }}')">
                                            @csrf
                                            <button type="submit" title="{{ $isActive ? 'Nonaktifkan User' : 'Aktifkan User' }}"
                                                class="inline-flex size-9 items-center justify-center rounded-lg border {{ $isActive ? 'border-gray-200 bg-gray-50 text-gray-600 hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300' : 'border-success-200 bg-success-50 text-success-600 hover:bg-success-100 dark:border-success-500/30 dark:bg-success-500/15 dark:text-success-300' }} cursor-pointer">
                                                @if($isActive)
                                                    <x-svg.octagon-alert class="size-4" />
                                                @else
                                                    <x-svg.check-circle class="size-4" />
                                                @endif
                                            </button>
                                        </form>

                                        <!-- Hapus -->
                                        <form action="{{ route('admin.users.delete', $u->id) }}" method="POST" onsubmit="return confirm('Hapus permanen akun {{ addslashes($u->name) }}?')">
                                            @csrf
                                            <button type="submit" title="Hapus User"
                                                class="inline-flex size-9 items-center justify-center rounded-lg border border-error-200 bg-error-50 text-error-600 hover:bg-error-100 dark:border-error-500/30 dark:bg-error-500/15 dark:text-error-400 cursor-pointer">
                                                <x-svg.trash class="size-4" />
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $group === 'siswa' ? 7 : 6 }}" class="py-12">
                                <x-common.empty-state title="Tidak Ada Pengguna" description="Data pengguna belum tersedia pada kategori ini." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Footer Info & Pagination -->
        <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 border-t border-gray-100 dark:border-gray-800 text-xs text-gray-500 dark:text-gray-400">
            <div>
                Menampilkan <strong class="text-gray-800 dark:text-white">{{ $users->count() }}</strong> data dari <strong class="text-gray-800 dark:text-white">{{ $users->total() }}</strong> total data.
            </div>
            @if($users->hasPages())
                <div>{{ $users->links() }}</div>
            @endif
        </div>
    </div>

    <!-- Modal Tambah Pengguna -->
    <div x-cloak x-show="addModal" @keydown.escape.window="addModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="addModal = false"></div>
        <div class="relative w-full max-w-md rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900 p-6 z-10 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-gray-800 dark:text-white">Tambah User Baru</h3>
                <button type="button" @click="addModal = false" class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer"><x-svg.x class="size-5" /></button>
            </div>
            <form action="{{ route('admin.users.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Role *</label>
                    <select name="role" x-model="addRole" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <option value="Admin">Admin</option>
                        <option value="Operator">Operator</option>
                        <option value="GTK">GTK</option>
                        <option value="Siswa">Siswa</option>
                    </select>
                </div>

                <div x-show="addRole === 'GTK'" x-cloak>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Hubungkan Data GTK (Opsional)</label>
                    <select name="id_gtk" x-model="addGtkId" @change="onSelectGtk($el)" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <option value="">-- Pilih GTK Belum Punya Akun --</option>
                        @foreach($availableGtk as $g)
                            <option value="{{ $g->id }}" data-nama="{{ $g->nama }}" data-email="{{ $g->email }}">{{ $g->nama }} {{ $g->email ? '(' . $g->email . ')' : '' }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Nama Lengkap *</label>
                    <input type="text" name="name" x-model="addName" required class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Email / Login ID *</label>
                    <input type="text" name="email" x-model="addEmail" required class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Kata Sandi *</label>
                    <input type="password" name="password" required minlength="5" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addModal = false" class="min-h-11 px-4 rounded-xl text-xs font-semibold border border-gray-200 text-gray-700 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Batal</button>
                    <button type="submit" class="min-h-11 px-4 rounded-xl text-xs font-semibold bg-brand-500 text-white hover:bg-brand-600 cursor-pointer">Simpan User</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Pengguna -->
    <div x-cloak x-show="editModal" @keydown.escape.window="editModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="editModal = false"></div>
        <div class="relative w-full max-w-md rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900 p-6 z-10 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-gray-800 dark:text-white">Edit Pengguna</h3>
                <button type="button" @click="editModal = false" class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer"><x-svg.x class="size-5" /></button>
            </div>
            <form :action="editAction" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Nama Lengkap *</label>
                    <input type="text" name="name" x-model="editName" required class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Email / Login ID *</label>
                    <input type="text" name="email" x-model="editEmail" required class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Role *</label>
                    <select name="role" x-model="editRole" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <option value="Admin">Admin</option>
                        <option value="Operator">Operator</option>
                        <option value="GTK">GTK</option>
                        <option value="Siswa">Siswa</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Password Baru (Kosongkan jika tidak diubah)</label>
                    <input type="password" name="password" minlength="5" placeholder="Minimal 5 karakter..." class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>

                @if($group === 'gtk' && $tugasTambahanList->isNotEmpty())
                    <template x-if="editGtkId">
                        <div class="rounded-xl border border-gray-200 bg-gray-50/70 p-3.5 dark:border-gray-800 dark:bg-white/[0.02]">
                            <input type="hidden" name="sync_tugas_tambahan" value="1">
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-200 mb-2">Tugas Tambahan GTK</label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-44 overflow-y-auto">
                                @foreach($tugasTambahanList as $tt)
                                    <label class="flex items-center gap-2 text-xs text-gray-700 dark:text-gray-300 cursor-pointer">
                                        <input type="checkbox" name="tugas_tambahan_ids[]" value="{{ $tt->id }}" x-model="editTaskIds" class="size-4 rounded border-gray-300 text-brand-500">
                                        <span>{{ $tt->nama_tugas }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </template>
                @endif

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editModal = false" class="min-h-11 px-4 rounded-xl text-xs font-semibold border border-gray-200 text-gray-700 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Batal</button>
                    <button type="submit" class="min-h-11 px-4 rounded-xl text-xs font-semibold bg-brand-500 text-white hover:bg-brand-600 cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Generate Akun Siswa -->
    <div x-cloak x-show="genModal" @keydown.escape.window="genModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="genModal = false"></div>
        <div class="relative w-full max-w-md rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900 p-6 z-10">
            <h3 class="text-base font-bold text-gray-800 dark:text-white mb-4">Generate Akun Siswa Per Kelas</h3>
            <form action="{{ route('admin.users.generate_siswa') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Pilih Kelas (atau Semua Kelas Aktif)</label>
                    <select name="kelas_id" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <option value="">-- Semua Siswa Aktif --</option>
                        @foreach($kelasList as $k)
                            <option value="{{ $k->id }}">{{ $k->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400">Username &amp; password awal Siswa menggunakan <strong>NISN</strong> (atau <code>nisn@smanben.sch.id</code>). Saat login pertama kali, Siswa wajib mengganti kata sandi.</p>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="genModal = false" class="min-h-11 px-4 rounded-xl text-xs font-semibold border border-gray-200 text-gray-700 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Batal</button>
                    <button type="submit" class="min-h-11 px-4 rounded-xl text-xs font-semibold bg-success-500 text-white hover:bg-success-600 cursor-pointer">Generate Akun</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
