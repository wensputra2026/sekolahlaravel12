@extends('layouts.app')

@section('content')
<div class="w-full max-w-full min-w-0 space-y-6">

    <!-- Page Header & Breadcrumb -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-gray-900 sm:text-2xl dark:text-white">
                {{ $title }}
            </h1>
            <p class="mt-1 text-xs text-gray-500 sm:text-sm dark:text-gray-400">
                {{ isset($jadwal) ? 'Perbarui jadwal jam pelajaran dan pengampu' : 'Tambahkan jadwal kegiatan belajar mengajar ke dalam sistem (dengan deteksi bentrok otomatis)' }}
            </p>
        </div>
    </div>

    <!-- Conflict or Flash Error Alert -->
    @if(session('error'))
        <div class="flex items-start gap-3 rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300" role="alert">
            <x-svg.alert class="size-5 shrink-0 text-error-500 mt-0.5" />
            <div>
                <p class="font-semibold">Konflik / Validasi Jadwal Terdeteksi</p>
                <p class="text-xs mt-0.5">{{ session('error') }}</p>
            </div>
        </div>
    @endif

    @if(isset($errors) && $errors->any())
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">
            <div class="flex items-center gap-2 font-bold mb-1">
                <x-svg.alert class="size-4 text-error-500" />
                <span>Terjadi kesalahan pengisian formulir:</span>
            </div>
            <ul class="list-disc ps-5 space-y-1 text-xs">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Form Card (overflow-visible so searchable select dropdown never clips) -->
    <div class="w-full rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-gray-900 overflow-visible">

        <div class="p-6 border-b border-gray-100 dark:border-gray-800">
            <h3 class="text-base font-bold text-gray-900 dark:text-white">
                Formulir Jadwal Pelajaran
            </h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Pilih penugasan guru mata pelajaran, hari mengajar, dan alokasi waktu jam pelajaran.
            </p>
        </div>

        @php
            $guruMapelOptions = $guruMapel->map(fn ($gm) => [
                'value' => (string) $gm->id,
                'label' => ($gm->gtk?->nama ?? '-') . ' | ' . ($gm->mataPelajaran?->nama ?? '-') . ' | ' . ($gm->kelas?->nama ?? '-'),
            ])->values()->all();
        @endphp

        <form action="{{ isset($jadwal) ? route('admin.master.jadwal.update', $jadwal->id) : route('admin.master.jadwal.store') }}" method="POST" class="p-6 space-y-5">
            @csrf
            @if(isset($jadwal))
                @method('PUT')
            @endif

            <!-- Searchable Guru & Mata Pelajaran (guru_mapel) -->
            <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                    Guru Mapel &amp; Kelas <span class="text-error-500">*</span>
                </label>
                <x-ui.searchable-select
                    name="guru_mapel_id"
                    :options="$guruMapelOptions"
                    :selected="old('guru_mapel_id', $jadwal->guru_mapel_id ?? '')"
                    :required="true"
                    :clearable="false"
                    placeholder="-- Pilih Guru, Mapel & Kelas --"
                    searchPlaceholder="Ketik nama guru, mapel, atau kelas..." />
                <span class="text-[11px] text-gray-400 mt-1.5 block">
                    Pilihan ini berdasarkan Data Plotting Guru (Guru Mapel) Tahun Ajaran aktif. Ketik nama untuk menyaring cepat.
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <!-- Hari -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                        Hari <span class="text-error-500">*</span>
                    </label>
                    <select name="hari" required
                        class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white cursor-pointer">
                        <option value="">-- Pilih Hari --</option>
                        @foreach($hariList as $h)
                            <option value="{{ $h }}" {{ old('hari', $jadwal->hari ?? '') === $h ? 'selected' : '' }}>{{ $h }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Jam Mulai -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                        Jam Mulai <span class="text-error-500">*</span>
                    </label>
                    <input type="time" name="jam_mulai" value="{{ old('jam_mulai', isset($jadwal) ? date('H:i', strtotime($jadwal->jam_mulai)) : '07:30') }}" required
                        class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                </div>

                <!-- Jam Selesai -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                        Jam Selesai <span class="text-error-500">*</span>
                    </label>
                    <input type="time" name="jam_selesai" value="{{ old('jam_selesai', isset($jadwal) ? date('H:i', strtotime($jadwal->jam_selesai)) : '09:00') }}" required
                        class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                </div>

                <!-- Ruangan -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                        Ruangan (Opsional)
                    </label>
                    <input type="text" name="ruangan" value="{{ old('ruangan', $jadwal->ruangan ?? '') }}" placeholder="Kosongkan = auto nama kelas"
                        class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                </div>
            </div>

            <!-- Form Actions -->
            <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-gray-100 dark:border-gray-800">
                <a href="{{ route('admin.master.jadwal.index') }}"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-xs sm:text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 transition">
                    <x-svg.chevron-left class="size-4 rtl:rotate-180" />
                    <span>Batal</span>
                </a>
                <button type="submit"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-5 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-theme-xs hover:bg-brand-600 focus:outline-hidden transition cursor-pointer">
                    <x-svg.check class="size-4" />
                    <span>{{ isset($jadwal) ? 'Perbarui Jadwal' : 'Simpan Jadwal' }}</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
