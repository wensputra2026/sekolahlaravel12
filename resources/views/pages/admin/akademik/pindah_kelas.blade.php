@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{
    checkAll: false,
    selectedSiswa: [],
    toggleAll() {
        if (this.checkAll) {
            this.selectedSiswa = Array.from(document.querySelectorAll('.check-item')).map(el => el.value);
        } else {
            this.selectedSiswa = [];
        }
    }
}">

    <!-- Page Header & Breadcrumb -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">
                Pindah Rombongan Belajar (Kelas)
            </h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Pindahkan satu atau beberapa siswa ke kelas lain dalam tahun ajaran aktif saat ini.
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
            <div class="flex items-center gap-3">
                <span class="flex size-8 items-center justify-center rounded-lg bg-error-500 text-white shrink-0">
                    <x-svg.x class="size-4" />
                </span>
                <span class="font-medium">{{ session('error') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-error-600 hover:text-error-800 dark:text-error-400 cursor-pointer">
                <x-svg.x class="size-5" />
            </button>
        </div>
    @endif

    <!-- Step 1: Filter Kelas Asal -->
    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="border-b border-gray-100 pb-4 mb-4 dark:border-gray-800">
            <h3 class="text-sm font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 flex items-center gap-2">
                <span class="flex size-6 items-center justify-center rounded-full bg-brand-500 text-xs text-white font-bold">1</span>
                Pilih Kelas Asal
            </h3>
        </div>
        <form action="{{ url('admin/akademik/pindah_kelas') }}" method="GET" class="flex flex-col sm:flex-row items-end gap-4">
            <div class="w-full sm:w-80">
                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1.5">
                    Kelas Asal Siswa
                </label>
                <select name="id_kelas_asal" required class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-800 transition focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    <option value="">-- Pilih Kelas Asal --</option>
                    @foreach($kelas as $k)
                        <option value="{{ $k->id }}" {{ $id_kelas_asal == $k->id ? 'selected' : '' }}>
                            {{ $k->nama }}
                        </option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="inline-flex items-center gap-2 h-10 rounded-xl bg-brand-500 px-5 text-xs sm:text-sm font-semibold text-white shadow-theme-xs hover:bg-brand-600 transition cursor-pointer">
                <x-svg.search class="size-4" />
                <span>Tampilkan Siswa</span>
            </button>
        </form>
    </div>

    <!-- Step 2: Proses Pindah Kelas -->
    @if(!empty($id_kelas_asal))
        <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs overflow-hidden dark:border-gray-800 dark:bg-white/[0.03]">
            <form action="{{ url('admin/akademik/process_pindah_kelas') }}" method="POST">
                @csrf
                <div class="p-5 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/20">
                    <h3 class="text-sm font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 flex items-center gap-2 mb-4">
                        <span class="flex size-6 items-center justify-center rounded-full bg-brand-500 text-xs text-white font-bold">2</span>
                        Pilih Kelas Tujuan & Eksekusi Pindah
                    </h3>
                    <div class="flex flex-col sm:flex-row items-end gap-4">
                        <div class="w-full sm:w-80">
                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1.5">
                                Pindah ke Kelas Tujuan: <span class="text-error-500">*</span>
                            </label>
                            <select name="id_kelas_tujuan" required class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-800 transition focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                <option value="">-- Pilih Kelas Tujuan --</option>
                                @foreach($kelas as $k)
                                    <option value="{{ $k->id }}" {{ $id_kelas_asal == $k->id ? 'disabled' : '' }}>
                                        {{ $k->nama }} {{ $id_kelas_asal == $k->id ? '(Kelas Asal)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit"
                            :disabled="selectedSiswa.length === 0"
                            class="inline-flex items-center gap-2 h-10 rounded-xl bg-warning-500 px-5 text-xs sm:text-sm font-semibold text-white shadow-theme-xs hover:bg-warning-600 transition disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
                            onclick="return confirm('Apakah Anda yakin ingin memindahkan siswa yang dipilih ke kelas tujuan?')">
                            <x-svg.arrow-right class="size-4" />
                            <span>Pindahkan (<span x-text="selectedSiswa.length"></span> Siswa)</span>
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-start text-xs sm:text-sm">
                        <thead>
                            <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:border-gray-800 dark:bg-gray-800/20 dark:text-gray-400">
                                <th class="py-3.5 px-4 text-center w-12">
                                    <input type="checkbox" x-model="checkAll" @change="toggleAll()" class="size-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500 cursor-pointer">
                                </th>
                                <th class="py-3.5 px-4 text-center w-12">No</th>
                                <th class="py-3.5 px-4 text-start">NIPD / NISN</th>
                                <th class="py-3.5 px-4 text-start">Nama Siswa</th>
                                <th class="py-3.5 px-4 text-center">JK</th>
                                <th class="py-3.5 px-4 text-start">Rombel Saat Ini</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse($siswa as $idx => $s)
                                <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition">
                                    <td class="py-3 px-4 text-center">
                                        <input type="checkbox" name="siswa_ids[]" value="{{ $s->id }}" x-model="selectedSiswa" class="check-item size-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500 cursor-pointer">
                                    </td>
                                    <td class="py-3 px-4 text-center text-gray-400 font-medium">
                                        {{ $idx + 1 }}
                                    </td>
                                    <td class="py-3 px-4 font-mono text-gray-600 dark:text-gray-400">
                                        {{ $s->nipd ?: '-' }} / {{ $s->nisn ?: '-' }}
                                    </td>
                                    <td class="py-3 px-4 font-semibold text-gray-800 dark:text-white">
                                        {{ $s->nama }}
                                    </td>
                                    <td class="py-3 px-4 text-center text-gray-600 dark:text-gray-400">
                                        {{ $s->jk }}
                                    </td>
                                    <td class="py-3 px-4 text-gray-600 dark:text-gray-400">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300">
                                            {{ $s->rombel_saat_ini ?: '-' }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-10">
                                        <x-common.empty-state
                                            title="Tidak Ada Siswa Aktif"
                                            description="Tidak ditemukan siswa berstatus aktif di kelas yang dipilih."
                                            icon="users"
                                        />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if(count($siswa) > 0)
                    <div class="px-5 py-3 border-t border-gray-100 dark:border-gray-800 text-xs text-gray-500 dark:text-gray-400 flex items-center justify-between">
                        <span>Total Siswa: <strong>{{ count($siswa) }}</strong> orang</span>
                        <span class="text-brand-600 dark:text-brand-400 font-medium"><span x-text="selectedSiswa.length"></span> siswa terpilih</span>
                    </div>
                @endif
            </form>
        </div>
    @else
        <div class="rounded-2xl border border-dashed border-gray-300 dark:border-gray-700 p-8 text-center bg-gray-50/50 dark:bg-gray-800/10">
            <x-svg.info class="size-8 mx-auto text-gray-400 mb-2" />
            <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300">Pilih Kelas Terlebih Dahulu</h4>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 max-w-sm mx-auto">
                Silakan pilih kelas asal siswa di atas kemudian klik <strong>Tampilkan Siswa</strong> untuk memuat daftar siswa.
            </p>
        </div>
    @endif

</div>
@endsection
