@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <!-- Page Header & Breadcrumb -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">
                Data Alumni
            </h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Pangkalan data penelusuran lulusan (tracer study) SMA Negeri Benlutu.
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
            <form action="{{ route('admin.alumni.index') }}" method="GET" class="flex flex-wrap items-center gap-2.5">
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

                <select name="tahun_lulus" onchange="this.form.submit()"
                    class="h-9 rounded-lg border border-gray-300 bg-transparent px-2.5 text-xs font-medium text-gray-700 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 cursor-pointer">
                    <option value="">Semua Tahun Ajaran / Angkatan</option>
                    @foreach($tahunLulusList as $th)
                        @php $taStr = is_numeric($th) ? (((int) $th - 1) . '/' . $th) : null; @endphp
                        <option value="{{ $th }}" {{ (string) $selected_tahun === (string) $th ? 'selected' : '' }}>
                            {{ $taStr ? "TA {$taStr} — Lulus {$th}" : "Tahun {$th}" }}
                        </option>
                    @endforeach
                </select>

                <div class="relative">
                    <input type="text" name="keyword" value="{{ $keyword }}" placeholder="Cari nama / NISN / NIPD / PT..."
                        class="h-9 w-48 sm:w-60 rounded-lg border border-gray-300 bg-transparent ps-8 pe-3 text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:text-white">
                    <span class="absolute inset-y-0 start-2.5 flex items-center text-gray-400">
                        <x-svg.search class="size-3.5" />
                    </span>
                </div>

                <button type="submit"
                    class="h-9 rounded-lg border border-brand-200 bg-brand-50 px-3 text-xs font-semibold text-brand-600 hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-400 transition cursor-pointer">
                    Filter
                </button>
                @if(!empty($selected_tahun) || !empty($keyword))
                    <a href="{{ route('admin.alumni.index') }}"
                        class="inline-flex h-9 items-center rounded-lg border border-gray-200 px-3 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
                        Reset
                    </a>
                @endif
            </form>

            @php $exportQuery = array_filter(['tahun_lulus' => $selected_tahun, 'keyword' => $keyword], fn ($v) => $v !== null && $v !== ''); @endphp
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.alumni.export_excel', $exportQuery) }}"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-success-200 bg-success-50 px-3.5 py-2 text-xs font-semibold text-success-700 hover:bg-success-100 dark:border-success-500/30 dark:bg-success-500/15 dark:text-success-400 transition">
                    <x-svg.download class="size-3.5" />
                    <span>Export Excel</span>
                </a>
                <a href="{{ route('admin.alumni.export_pdf', $exportQuery) }}" target="_blank" rel="noopener"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-error-200 bg-error-50 px-3.5 py-2 text-xs font-semibold text-error-700 hover:bg-error-100 dark:border-error-500/30 dark:bg-error-500/15 dark:text-error-400 transition">
                    <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Export PDF (Kop)</span>
                </a>
                <a href="{{ route('admin.alumni.import_view') }}"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 transition">
                    <x-svg.download class="size-3.5" />
                    <span>Import</span>
                </a>
                <a href="{{ route('admin.alumni.create') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2 text-xs sm:text-sm font-medium text-white shadow-theme-xs hover:bg-brand-600 focus:outline-hidden transition-all">
                    <x-svg.plus class="size-4" />
                    <span>Tambah Alumni</span>
                </a>
            </div>
        </div>

        @if(isset($stats))
        <div class="flex flex-wrap items-center gap-3 px-4 py-2.5 sm:px-6 bg-gray-50/60 dark:bg-gray-900/30 border-b border-gray-100 dark:border-gray-800 text-xs text-gray-600 dark:text-gray-400">
            <span class="font-semibold text-gray-800 dark:text-white">
                {{ !empty($selected_tahun) && is_numeric($selected_tahun) ? ('TA ' . ((int) $selected_tahun - 1) . '/' . $selected_tahun . ' (Lulus ' . $selected_tahun . ')') : 'Semua Angkatan' }}:
            </span>
            <span class="inline-flex items-center gap-1 rounded-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 px-2.5 py-0.5 font-semibold text-gray-800 dark:text-gray-200">
                Total: {{ number_format($stats['total']) }}
            </span>
            <span class="inline-flex items-center gap-1 rounded-full bg-blue-50 dark:bg-blue-500/10 px-2.5 py-0.5 font-medium text-blue-700 dark:text-blue-400">
                L: {{ number_format($stats['laki']) }}
            </span>
            <span class="inline-flex items-center gap-1 rounded-full bg-pink-50 dark:bg-pink-500/10 px-2.5 py-0.5 font-medium text-pink-700 dark:text-pink-400">
                P: {{ number_format($stats['perempuan']) }}
            </span>
            <span class="inline-flex items-center gap-1 rounded-full bg-brand-50 dark:bg-brand-500/10 px-2.5 py-0.5 font-medium text-brand-700 dark:text-brand-400">
                Kuliah: {{ number_format($stats['kuliah']) }}
            </span>
            <span class="inline-flex items-center gap-1 rounded-full bg-success-50 dark:bg-success-500/10 px-2.5 py-0.5 font-medium text-success-700 dark:text-success-400">
                Bekerja: {{ number_format($stats['bekerja']) }}
            </span>
        </div>
        @endif

        <!-- Table View -->
        <div class="max-w-full overflow-x-auto">
            <table class="w-full text-start border-collapse">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/75 text-start text-xs font-semibold text-gray-500 uppercase tracking-wider dark:border-gray-800 dark:bg-gray-900/50 dark:text-gray-400">
                        <th class="px-5 py-3.5 text-start w-16">No</th>
                        <th class="px-5 py-3.5 text-start">Nama Lengkap</th>
                        <th class="px-5 py-3.5 text-start">NIPD / NISN</th>
                        <th class="px-5 py-3.5 text-center">JK</th>
                        <th class="px-5 py-3.5 text-start">Tahun Lulus</th>
                        <th class="px-5 py-3.5 text-start">Aktivitas Terkini (Kerja / Kuliah)</th>
                        <th class="px-5 py-3.5 text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-xs sm:text-sm dark:divide-gray-800">
                    @forelse($alumni as $index => $row)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition-colors">
                            <td class="px-5 py-4 text-gray-500 dark:text-gray-400 font-medium">
                                {{ $alumni->firstItem() + $index }}
                            </td>
                            <td class="px-5 py-4">
                                <div class="font-bold text-gray-800 dark:text-white/90">{{ $row->nama }}</div>
                                <div class="text-[11px] text-gray-400">{{ $row->tempat_lahir ? $row->tempat_lahir . ', ' : '' }}{{ $row->tanggal_lahir ? format_tanggal_indo($row->tanggal_lahir) : '' }}</div>
                            </td>
                            <td class="px-5 py-4 text-gray-600 dark:text-gray-400 font-mono text-xs">
                                <div>{{ $row->nipd ?: '-' }}</div>
                                @if($row->nisn)
                                    <div class="text-[11px] text-gray-400">NISN: {{ $row->nisn }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-center font-medium">
                                <span class="inline-flex size-6 items-center justify-center rounded-full text-xs font-bold {{ $row->jk === 'L' ? 'bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400' : 'bg-pink-50 text-pink-600 dark:bg-pink-500/10 dark:text-pink-400' }}">
                                    {{ $row->jk }}
                                </span>
                            </td>
                            <td class="px-5 py-4 font-bold text-brand-600 dark:text-brand-400">
                                {{ $row->tahun_lulus ?: ($row->tanggal_keluar ? date('Y', strtotime($row->tanggal_keluar)) : '-') }}
                            </td>
                            <td class="px-5 py-4 text-gray-700 dark:text-gray-300">
                                @if($row->bekerja_nama_perusahaan)
                                    <div class="font-medium text-gray-800 dark:text-white">Bekerja di {{ $row->bekerja_nama_perusahaan }}</div>
                                    <div class="text-[11px] text-gray-400">{{ $row->bekerja_pekerjaan ?: 'Karyawan' }}</div>
                                @elseif($row->kuliah_nama_perguruan_tinggi)
                                    <div class="font-medium text-brand-600 dark:text-brand-400">Kuliah di {{ $row->kuliah_nama_perguruan_tinggi }}</div>
                                    <div class="text-[11px] text-gray-400">{{ $row->kuliah_program_studi ?: 'Mahasiswa' }}</div>
                                @else
                                    <span class="text-gray-400 italic">Belum terlacak</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-end">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.alumni.edit', $row->id) }}" title="Edit"
                                        class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 text-gray-600 hover:border-brand-500 hover:text-brand-500 dark:border-gray-700 dark:text-gray-400 dark:hover:border-brand-400 dark:hover:text-brand-400 transition">
                                        <x-svg.edit class="size-4" />
                                    </a>

                                    <form action="{{ route('admin.alumni.destroy', $row->id) }}" method="POST"
                                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus data alumni {{ $row->nama }}?');" class="inline">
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
                            <td colspan="7" class="py-12">
                                <x-common.empty-state
                                    title="Belum Ada Data Alumni"
                                    description="Silakan tambahkan data penelusuran lulusan baru ke sistem."
                                    action-label="Tambah Alumni"
                                    :action-url="route('admin.alumni.create')"
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($alumni->hasPages())
            <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-800">
                {{ $alumni->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
