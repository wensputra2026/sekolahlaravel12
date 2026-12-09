@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <!-- Page Header -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">
                Data Peserta Didik (Siswa)
            </h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Kelola data induk kesiswaan, rombel kelas, dan profil peserta didik aktif.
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

    @if(session('error'))
        <div class="flex items-center justify-between rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300" role="alert">
            <span class="font-medium">{{ session('error') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-error-600 hover:text-error-800 dark:text-error-400 cursor-pointer">
                <x-svg.x class="size-5" />
            </button>
        </div>
    @endif

    @if(session('dapodik_result'))
        @php $dr = session('dapodik_result'); @endphp
        <div class="rounded-2xl border border-brand-200 bg-brand-50/50 p-4 dark:border-brand-500/25 dark:bg-brand-500/10">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <div class="text-xs font-bold uppercase tracking-wider text-brand-700 dark:text-brand-300">
                    Ringkasan {{ !empty($dr['dry_run']) ? 'Simulasi Preview' : 'Sinkronisasi' }} Dapodik — {{ $dr['label'] ?? 'Peserta Didik' }}
                </div>
                @if(!empty($dr['dry_run']))
                    <span class="rounded-full bg-warning-100 px-2.5 py-0.5 text-[11px] font-semibold text-warning-800 dark:bg-warning-500/20 dark:text-warning-300">Mode Preview (Belum Disimpan)</span>
                @else
                    <span class="rounded-full bg-success-100 px-2.5 py-0.5 text-[11px] font-semibold text-success-800 dark:bg-success-500/20 dark:text-success-300">Tersimpan ke Database</span>
                @endif
            </div>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div class="rounded-xl bg-white p-3 border border-gray-100 dark:bg-gray-900 dark:border-gray-800">
                    <div class="text-[11px] text-gray-500">Data Baru</div>
                    <div class="text-lg font-bold text-success-600">{{ $dr['created'] ?? 0 }}</div>
                </div>
                <div class="rounded-xl bg-white p-3 border border-gray-100 dark:bg-gray-900 dark:border-gray-800">
                    <div class="text-[11px] text-gray-500">Diperbarui</div>
                    <div class="text-lg font-bold text-brand-600">{{ $dr['updated'] ?? 0 }}</div>
                </div>
                <div class="rounded-xl bg-white p-3 border border-gray-100 dark:bg-gray-900 dark:border-gray-800">
                    <div class="text-[11px] text-gray-500">Tidak Berubah</div>
                    <div class="text-lg font-bold text-gray-600 dark:text-gray-300">{{ $dr['unchanged'] ?? 0 }}</div>
                </div>
                <div class="rounded-xl bg-white p-3 border border-gray-100 dark:bg-gray-900 dark:border-gray-800">
                    <div class="text-[11px] text-gray-500">Dilewati</div>
                    <div class="text-lg font-bold text-warning-600">{{ $dr['skipped'] ?? 0 }}</div>
                </div>
            </div>
        </div>
    @endif

    <!-- Data Table Container -->
    <div class="w-full max-w-full overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">

        <!-- Top Table Controls -->
        <div class="flex flex-col gap-4 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 border-b border-gray-100 dark:border-gray-800">
            <form action="{{ route('admin.master.siswa.index') }}" method="GET" class="flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
                    <span>Tampilkan</span>
                    <select name="per_page" onchange="this.form.submit()"
                        class="h-9 rounded-lg border border-gray-300 bg-transparent px-2.5 text-sm font-medium text-gray-700 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 cursor-pointer">
                        <option value="10" {{ $perPage == 10 ? 'selected' : '' }}>10</option>
                        <option value="25" {{ $perPage == 25 ? 'selected' : '' }}>25</option>
                        <option value="50" {{ $perPage == 50 ? 'selected' : '' }}>50</option>
                        <option value="all" {{ $perPage === 'all' ? 'selected' : '' }}>Semua</option>
                    </select>
                </div>

                <select name="status" onchange="this.form.submit()"
                    class="h-9 rounded-lg border border-gray-300 bg-transparent px-2.5 text-xs font-medium text-gray-700 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 cursor-pointer">
                    <option value="Aktif" {{ ($selected_status ?? 'Aktif') === 'Aktif' ? 'selected' : '' }}>Status: Aktif</option>
                    <option value="all" {{ ($selected_status ?? 'Aktif') === 'all' ? 'selected' : '' }}>Semua Status</option>
                    <option value="Lulus" {{ ($selected_status ?? 'Aktif') === 'Lulus' ? 'selected' : '' }}>Status: Lulus</option>
                    <option value="Nonaktif" {{ ($selected_status ?? 'Aktif') === 'Nonaktif' ? 'selected' : '' }}>Status: Nonaktif</option>
                </select>

                <select name="id_kelas" onchange="this.form.submit()"
                    class="h-9 rounded-lg border border-gray-300 bg-transparent px-2.5 text-xs font-medium text-gray-700 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 cursor-pointer">
                    <option value="">Semua Rombel / Kelas</option>
                    @foreach($kelasList as $k)
                        <option value="{{ $k->id }}" {{ $selected_kelas == $k->id ? 'selected' : '' }}>{{ $k->nama }}</option>
                    @endforeach
                </select>

                <div class="relative">
                    <input type="text" name="keyword" value="{{ $keyword }}" placeholder="Cari nama / NISN / NIPD..."
                        class="h-9 w-48 sm:w-64 rounded-lg border border-gray-300 bg-transparent ps-8 pe-3 text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:text-white">
                    <span class="absolute inset-y-0 start-2.5 flex items-center text-gray-400">
                        <x-svg.search class="size-3.5" />
                    </span>
                </div>
            </form>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.master.siswa.create') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2 text-xs sm:text-sm font-medium text-white shadow-theme-xs hover:bg-brand-600 focus:outline-hidden transition-all">
                    <x-svg.plus class="size-4" />
                    <span>Tambah Siswa</span>
                </a>
            </div>
        </div>

        <!-- Table View -->
        <div class="max-w-full overflow-x-auto">
            <table class="w-full text-start border-collapse">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/75 text-start text-xs font-semibold text-gray-500 uppercase tracking-wider dark:border-gray-800 dark:bg-gray-900/50 dark:text-gray-400">
                        <th class="px-5 py-3.5 text-start w-16">No</th>
                        <th class="px-5 py-3.5 text-start">Foto & Nama Siswa</th>
                        <th class="px-5 py-3.5 text-start">NISN / NIPD</th>
                        <th class="px-5 py-3.5 text-start">Kelas</th>
                        <th class="px-5 py-3.5 text-center">JK</th>
                        <th class="px-5 py-3.5 text-start">Agama</th>
                        <th class="px-5 py-3.5 text-start">Status</th>
                        <th class="px-5 py-3.5 text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-xs sm:text-sm dark:divide-gray-800">
                    @forelse($siswa as $index => $row)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition-colors">
                            <td class="px-5 py-4 text-gray-500 dark:text-gray-400 font-medium">
                                {{ $siswa->firstItem() + $index }}
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="size-10 rounded-full bg-slate-100 border border-gray-200 dark:bg-gray-800 dark:border-gray-700 flex items-center justify-center shrink-0 overflow-hidden">
                                        <img src="{{ person_avatar($row->effective_foto ?? $row->foto ?? null, $row->jk ?? $row->jenis_kelamin ?? null, 'siswa') }}" alt="{{ $row->nama }}" class="size-full object-cover" loading="lazy">
                                    </div>
                                    <div>
                                        <div class="font-bold text-gray-800 dark:text-white/90">{{ $row->nama }}</div>
                                        <div class="text-[11px] text-gray-400">{{ $row->tempat_lahir ? $row->tempat_lahir . ', ' : '' }}{{ $row->tanggal_lahir ? format_tanggal_indo($row->tanggal_lahir) : '' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-gray-600 dark:text-gray-400 font-mono text-xs">
                                <div>{{ $row->nisn ?: '-' }}</div>
                                @if($row->nipd)
                                    <div class="text-[11px] text-gray-400">NIPD: {{ $row->nipd }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-4 font-semibold text-brand-600 dark:text-brand-400">
                                {{ $row->kelas?->nama ?? '-' }}
                            </td>
                            <td class="px-5 py-4 text-center font-medium">
                                <span class="inline-flex size-6 items-center justify-center rounded-full text-xs font-bold {{ $row->jk === 'L' ? 'bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400' : 'bg-pink-50 text-pink-600 dark:bg-pink-500/10 dark:text-pink-400' }}">
                                    {{ $row->jk }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-gray-700 dark:text-gray-300">
                                {{ $row->agama ?? '-' }}
                            </td>
                            <td class="px-5 py-4">
                                @if((string)$row->status === 'Aktif')
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-success-50 px-2.5 py-1 text-xs font-semibold text-success-700 dark:bg-success-500/10 dark:text-success-400">
                                        <span class="size-1.5 rounded-full bg-success-500"></span>
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-400">
                                        {{ $row->status }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-end">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.master.siswa.edit', $row->id) }}" title="Edit"
                                        class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 text-gray-600 hover:border-brand-500 hover:text-brand-500 dark:border-gray-700 dark:text-gray-400 dark:hover:border-brand-400 dark:hover:text-brand-400 transition">
                                        <x-svg.edit class="size-4" />
                                    </a>

                                    <form action="{{ route('admin.master.siswa.destroy', $row->id) }}" method="POST"
                                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus data siswa {{ $row->nama }}?');" class="inline">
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
                                    title="Belum Ada Data Siswa"
                                    description="Silakan tambahkan data peserta didik baru ke sistem."
                                    action-label="Tambah Siswa"
                                    :action-url="route('admin.master.siswa.create')"
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($siswa->hasPages())
            <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-800">
                {{ $siswa->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
