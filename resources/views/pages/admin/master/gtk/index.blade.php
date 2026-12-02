@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ copyModalOpen: false, dapodikModalOpen: false }" @keydown.escape.window="copyModalOpen = false; dapodikModalOpen = false">

    <!-- Page Header & Breadcrumb -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">
                Data GTK
            </h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Daftar Guru &amp; Tenaga Kependidikan beserta identitas, kepegawaian, tugas tambahan &amp; jam mengajar
                @if($active_year) &bull; TA {{ $active_year->year }} ({{ $active_year->semester }}) @endif
            </p>
        </div>
    </div>

    <!-- Flash Alerts -->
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

    <!-- Main Card -->
    <div class="w-full max-w-full rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">

        <!-- Top Controls (Filters + Action Buttons matching CI4) -->
        <div class="flex flex-col gap-4 px-4 py-4 sm:px-6 border-b border-gray-100 dark:border-gray-800">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <span class="flex size-8 items-center justify-center rounded-lg bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                        <x-svg.users class="size-4" />
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white">Daftar GTK</h3>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">
                            Halaman {{ $gtk->currentPage() }} dari {{ $gtk->lastPage() }} (Total: {{ $gtk->total() }} data)
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.master.gtk.import_view') }}"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-success-200 bg-success-50 px-3 py-2 text-xs font-semibold text-success-700 hover:bg-success-100 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300 transition">
                        <x-svg.upload class="size-3.5" />
                        <span>Import Excel</span>
                    </a>
                    <button type="button" @click="copyModalOpen = true"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-blue-light-200 bg-blue-light-50 px-3 py-2 text-xs font-semibold text-blue-light-700 hover:bg-blue-light-100 dark:border-blue-light-500/20 dark:bg-blue-light-500/10 dark:text-blue-light-300 transition cursor-pointer">
                        <x-svg.copy class="size-3.5" />
                        <span>Salin Data</span>
                    </button>
                    <button type="button" @click="dapodikModalOpen = true"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-success-600 px-3 py-2 text-xs font-semibold text-white hover:bg-success-700 transition cursor-pointer">
                        <x-svg.history class="size-3.5" />
                        <span>Sinkron Dapodik</span>
                    </button>
                    <a href="{{ route('admin.master.gtk.create', ['page_gtk' => $gtk->currentPage()]) }}"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white shadow-theme-xs hover:bg-brand-600 focus:outline-hidden transition-all">
                        <x-svg.plus class="size-4" />
                        <span>Tambah GTK</span>
                    </a>
                </div>
            </div>

            <!-- Filter Bar -->
            @php
                $taOptions = collect([['value' => 'all', 'label' => 'Semua Data GTK']])->merge(
                    $tahun_ajaran_all->map(fn ($ta) => [
                        'value' => (string) $ta->id,
                        'label' => $ta->year . ' - ' . $ta->semester . (($active_year && $active_year->id == $ta->id) ? ' (Aktif)' : ''),
                    ])
                )->all();
            @endphp
            <form action="{{ route('admin.master.gtk.index') }}" method="GET" class="grid grid-cols-1 gap-3 sm:grid-cols-12 items-center">
                <div class="sm:col-span-4">
                    <x-ui.searchable-select
                        name="tahun_ajaran_id"
                        size="sm"
                        :options="$taOptions"
                        :selected="$filter_tahun_ajaran"
                        :autoSubmit="true"
                        placeholder="-- Filter Tahun Ajaran --"
                        searchPlaceholder="Cari tahun ajaran..." />
                </div>

                <div class="sm:col-span-2">
                    <select name="per_page" onchange="this.form.submit()"
                        class="h-9 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs font-medium text-gray-700 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 cursor-pointer">
                        <option value="10" {{ ($perPage == 10 || $perPage == '') ? 'selected' : '' }}>10 / hal</option>
                        <option value="25" {{ ($perPage == 25) ? 'selected' : '' }}>25 / hal</option>
                        <option value="50" {{ ($perPage == 50) ? 'selected' : '' }}>50 / hal</option>
                        <option value="100" {{ ($perPage == 100) ? 'selected' : '' }}>100 / hal</option>
                        <option value="all" {{ ($perPage == 'all') ? 'selected' : '' }}>Semua (All)</option>
                    </select>
                </div>

                <div class="sm:col-span-6 flex items-center gap-2">
                    <div class="relative flex-1">
                        <span class="pointer-events-none absolute inset-y-0 start-3 flex items-center text-gray-400">
                            <x-svg.search class="size-4" />
                        </span>
                        <input type="text" name="keyword" value="{{ $keyword }}"
                            placeholder="Cari nama, NIP, NIK, atau NUPTK..."
                            class="h-9 w-full rounded-xl border border-gray-200 bg-white ps-9 pe-3 text-xs text-gray-800 placeholder:text-gray-400 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    </div>
                    <button type="submit"
                        class="inline-flex h-9 items-center gap-1.5 rounded-xl bg-brand-500 px-3.5 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">
                        Cari
                    </button>
                    @if($keyword || ($filter_tahun_ajaran && $filter_tahun_ajaran !== 'all'))
                        <a href="{{ route('admin.master.gtk.index') }}"
                           class="inline-flex h-9 items-center rounded-xl border border-gray-200 bg-white px-3 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Table View (Matching CI4 Columns 100%) -->
        <div class="max-w-full overflow-x-auto max-h-[75vh] overflow-y-auto custom-scrollbar">
            <table class="w-full text-start border-collapse whitespace-nowrap">
                <thead class="sticky top-0 z-10">
                    <tr class="border-b border-gray-200 bg-gray-50 text-start text-[11px] font-bold text-gray-600 uppercase tracking-wider dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
                        <th class="px-4 py-3.5 text-center w-24">AKSI</th>
                        <th class="px-3 py-3.5 text-center w-12">NO</th>
                        <th class="px-3 py-3.5 text-center w-14">FOTO</th>
                        <th class="px-4 py-3.5 text-start min-w-[200px]">NAMA LENGKAP</th>
                        <th class="px-4 py-3.5 text-start min-w-[170px]">IDENTITAS (NIP/NIK/NUPTK)</th>
                        <th class="px-3 py-3.5 text-center">L/P</th>
                        <th class="px-4 py-3.5 text-center">JENIS GTK</th>
                        <th class="px-4 py-3.5 text-start">KEPEGAWAIAN</th>
                        <th class="px-4 py-3.5 text-start">TMT &amp; MASA KERJA</th>
                        <th class="px-4 py-3.5 text-start min-w-[220px]">TUGAS &amp; JABATAN</th>
                        <th class="px-4 py-3.5 text-start">LISENSI</th>
                        <th class="px-4 py-3.5 text-center">STATUS</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-xs dark:divide-gray-800">
                    @php $no = ($gtk->currentPage() - 1) * $gtk->perPage() + 1; @endphp
                    @forelse($gtk as $person)
                        @php
                            $defaultFile = ($person->jk === 'P') ? 'assets/images/avatars/female.svg' : 'assets/images/avatars/male.svg';
                            $fotoUrl = person_avatar($person->foto ?? null, $person->jk ?? $person->jenis_kelamin ?? null, 'gtk');
                            $statusLabel = $person->status_kepegawaian ?: '-';
                            $isAsn = in_array(strtoupper($statusLabel), ['PNS', 'PPPK'], true);
                            $tugasList = $tugas_tambahan_map[$person->id] ?? [];
                            $waliList = $kelas_map[$person->id] ?? [];
                            $mapelList = $mapel_map[$person->id] ?? [];
                        @endphp
                        <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02] transition-colors">
                            <td class="px-4 py-3 text-center">
                                <div class="inline-flex items-center gap-1">
                                    <a href="{{ route('admin.master.gtk.edit', ['id' => $person->id, 'page_gtk' => $gtk->currentPage()]) }}"
                                       title="Edit Data GTK"
                                       class="rounded-lg border border-warning-200 bg-warning-50 p-1.5 text-warning-700 hover:bg-warning-100 dark:border-warning-500/20 dark:bg-warning-500/10 dark:text-warning-300 transition">
                                        <x-svg.edit class="size-3.5" />
                                    </a>
                                    <form action="{{ route('admin.master.gtk.destroy', $person->id) }}" method="POST"
                                          onsubmit="return confirm('Apakah Anda yakin ingin menghapus GTK {{ addslashes($person->nama) }}?');" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="page_gtk" value="{{ $gtk->currentPage() }}">
                                        <button type="submit" title="Hapus"
                                            class="rounded-lg border border-error-200 bg-error-50 p-1.5 text-error-600 hover:bg-error-100 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-400 transition cursor-pointer">
                                            <x-svg.trash class="size-3.5" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                            <td class="px-3 py-3 text-center font-semibold text-gray-500 dark:text-gray-400">{{ $no++ }}</td>
                            <td class="px-3 py-3 text-center">
                                <img src="{{ $fotoUrl }}"
                                     onerror="this.src='{{ asset($defaultFile) }}'"
                                     alt="{{ $person->nama }}"
                                     loading="lazy"
                                     class="mx-auto size-10 rounded-full object-cover border border-gray-200 dark:border-gray-700">
                            </td>
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.master.gtk.edit', ['id' => $person->id, 'page_gtk' => $gtk->currentPage()]) }}"
                                   class="font-bold text-gray-900 hover:text-brand-600 dark:text-white dark:hover:text-brand-400">
                                    {{ $person->nama ?: '-' }}
                                </a>
                                <div class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">
                                    {{ $person->tempat_lahir ?: '-' }}, {{ ($person->tanggal_lahir && $person->tanggal_lahir !== '0000-00-00') ? $person->tanggal_lahir : '-' }}
                                </div>
                            </td>
                            <td class="px-4 py-3 text-[11px] space-y-0.5 text-gray-600 dark:text-gray-300">
                                @if($person->nip)<div><span class="font-semibold">NIP:</span> {{ $person->nip }}</div>@endif
                                @if($person->nik)<div><span class="font-semibold">NIK:</span> {{ $person->nik }}</div>@endif
                                @if($person->nuptk)<div><span class="font-semibold">NUPTK:</span> {{ $person->nuptk }}</div>@endif
                                @if(!$person->nip && !$person->nik && !$person->nuptk)<span class="text-gray-400">-</span>@endif
                            </td>
                            <td class="px-3 py-3 text-center font-bold text-gray-800 dark:text-white">{{ $person->jk ?: '-' }}</td>
                            <td class="px-4 py-3 text-center">
                                <x-ui.badge variant="light" color="info" size="sm">{{ $person->jenis_ptk ?: '-' }}</x-ui.badge>
                            </td>
                            <td class="px-4 py-3">
                                <div class="mb-1">
                                    <x-ui.badge variant="light" :color="$isAsn ? 'success' : 'gray'" size="sm">{{ $statusLabel }}</x-ui.badge>
                                </div>
                                <div class="text-[11px] text-gray-500 dark:text-gray-400">Gol: {{ $person->pangkat_golongan ?: '-' }}</div>
                            </td>
                            <td class="px-4 py-3 text-[11px] text-gray-500 dark:text-gray-400">
                                @if($person->tmt_pengangkatan && $person->tmt_pengangkatan !== '0000-00-00')
                                    <div>TMT: {{ $person->tmt_pengangkatan }}</div>
                                @endif
                                @if($person->sk_pengangkatan)
                                    <div class="max-w-[150px] truncate" title="{{ $person->sk_pengangkatan }}">SK: {{ $person->sk_pengangkatan }}</div>
                                @endif
                                @if((!$person->tmt_pengangkatan || $person->tmt_pengangkatan === '0000-00-00') && !$person->sk_pengangkatan)
                                    -
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-normal min-w-[220px]">
                                @if(!empty($tugasList))
                                    <div class="flex flex-wrap gap-1 mb-1">
                                        @foreach($tugasList as $tugas)
                                            <x-ui.badge variant="light" color="brand" size="sm">{{ $tugas }}</x-ui.badge>
                                        @endforeach
                                    </div>
                                @endif
                                @if(!empty($waliList))
                                    <div class="text-[11px] text-gray-600 dark:text-gray-300">
                                        <span class="font-semibold">Wali Kelas:</span> {{ implode(', ', $waliList) }}
                                    </div>
                                @endif
                                @if(!empty($mapelList))
                                    <div class="mt-1 text-[11px] text-gray-500 dark:text-gray-400 space-y-0.5">
                                        <div class="font-semibold text-gray-700 dark:text-gray-300">Mengajar:</div>
                                        @foreach(array_slice($mapelList, 0, 3) as $mp)
                                            <div>&rsaquo; {{ $mp }}</div>
                                        @endforeach
                                        @if(count($mapelList) > 3)
                                            <div class="text-[10px] text-brand-500">+{{ count($mapelList) - 3 }} mapel lainnya</div>
                                        @endif
                                    </div>
                                @endif
                                @if(empty($tugasList) && empty($waliList) && empty($mapelList))
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-[11px]">
                                @if(in_array($person->sudah_lisensi_kepala_sekolah, ['Ya', '1', 1], true))
                                    <span class="inline-flex items-center gap-1 font-semibold text-success-600 dark:text-success-400">
                                        <x-svg.check class="size-3.5" /> Lisensi KS
                                    </span>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if(empty($person->keluar_karena))
                                    <x-ui.badge variant="light" color="success" size="sm">Aktif</x-ui.badge>
                                @else
                                    <x-ui.badge variant="light" color="error" size="sm" title="{{ $person->keluar_karena }}">{{ $person->keluar_karena }}</x-ui.badge>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="px-5 py-12 text-center text-sm text-gray-500 dark:text-gray-400">
                                Data GTK belum tersedia.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($gtk->hasPages())
            <div class="border-t border-gray-100 px-5 py-3.5 dark:border-gray-800">
                {{ $gtk->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Salin Data GTK (CI4 Parity) -->
    <div x-show="copyModalOpen" x-cloak
         class="fixed inset-0 z-99999 flex items-center justify-center bg-gray-900/60 p-4 backdrop-blur-xs">
        <div @click.outside="copyModalOpen = false"
             class="w-full max-w-md rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900 overflow-visible">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4 dark:border-gray-800">
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Salin Data GTK ke Tahun Aktif</h3>
                <button type="button" @click="copyModalOpen = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 cursor-pointer">
                    <x-svg.x class="size-5" />
                </button>
            </div>
            <form action="{{ route('admin.master.gtk.copy_data') }}" method="POST" class="p-5 space-y-4">
                @csrf
                <div class="rounded-xl border border-blue-light-200 bg-blue-light-50 p-3 text-xs text-blue-light-800 dark:border-blue-light-500/20 dark:bg-blue-light-500/10 dark:text-blue-light-300">
                    Fitur ini menyinkronkan data GTK dari Tahun Ajaran sumber ke Tahun Ajaran Aktif saat ini
                    <strong>({{ $active_year?->year }} {{ $active_year?->semester }})</strong>.
                </div>

                @php
                    $sourceYears = $tahun_ajaran_all
                        ->filter(fn ($ta) => !$active_year || (int) $ta->id !== (int) $active_year->id)
                        ->map(fn ($ta) => ['value' => (string) $ta->id, 'label' => $ta->year . ' - ' . $ta->semester])
                        ->values()
                        ->all();
                @endphp
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Pilih Tahun Ajaran Sumber</label>
                    <x-ui.searchable-select
                        name="source_year_id"
                        :options="$sourceYears"
                        placeholder="-- Pilih Tahun Ajaran Sumber --"
                        searchPlaceholder="Cari tahun ajaran..." />
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                    <button type="button" @click="copyModalOpen = false"
                            class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">
                        Salin Data
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Sinkronisasi Dapodik GTK -->
    <div x-show="dapodikModalOpen" x-cloak class="fixed inset-0 z-99999 flex items-center justify-center bg-gray-900/55 p-4 backdrop-blur-xs">
        <div @click.outside="dapodikModalOpen = false" class="w-full max-w-lg rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900 overflow-hidden">
            <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4 dark:border-gray-800">
                <div>
                    <h3 class="text-base font-bold text-gray-800 dark:text-white/90">Sinkronisasi Data GTK dari Dapodik</h3>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Mendukung <code>daftar-guru-*.xlsx</code> dan <code>formulir_ptk_*.xlsx</code> (upsert by NIP/NUPTK/NIK).</p>
                </div>
                <button type="button" @click="dapodikModalOpen = false" class="text-gray-400 hover:text-gray-600 cursor-pointer"><x-svg.x class="size-5" /></button>
            </div>
            <form action="{{ route('admin.master.gtk.sync_dapodik') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                @csrf
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">File Excel Export Dapodik *</label>
                    <input type="file" name="file_excel" accept=".xlsx,.xls,.csv" required
                        class="block w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs text-gray-700 file:me-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-brand-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300" />
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Jenis File</label>
                    <select name="mode" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs font-medium text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <option value="auto">Otomatis Deteksi (Direkomendasikan)</option>
                        <option value="gtk">Daftar Guru / PTK (daftar-guru)</option>
                        <option value="formulir_ptk">Formulir PTK Individu (formulir_ptk)</option>
                    </select>
                </div>
                <label class="flex items-center gap-2.5 text-xs text-gray-700 dark:text-gray-300 cursor-pointer">
                    <input type="checkbox" name="create_users" value="1" class="size-4 rounded border-gray-300 text-brand-600" />
                    <span>Otomatis buat akun login portal GTK bagi PTK baru</span>
                </label>
                <div class="flex flex-wrap items-center justify-end gap-2 border-t border-gray-100 pt-4 dark:border-gray-800">
                    <button type="button" @click="dapodikModalOpen = false" class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-600 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Batal</button>
                    <button type="submit" name="action_mode" value="preview" class="rounded-xl border border-brand-200 bg-brand-50 px-4 py-2 text-xs font-semibold text-brand-700 hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-300 cursor-pointer">Simulasi Preview</button>
                    <button type="submit" name="action_mode" value="commit" class="rounded-xl bg-success-600 px-5 py-2 text-xs font-semibold text-white hover:bg-success-700 cursor-pointer">Sinkronkan Sekarang</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
