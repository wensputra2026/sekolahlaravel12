@extends('layouts.app')

@section('content')
<x-common.page-breadcrumb pageTitle="Sinkronisasi & Update Dapodik" />

<div class="space-y-6">
    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
            {{ session('error') }}
        </div>
    @endif

    {{-- Live Summary Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Data GTK</span>
            <div class="mt-2 flex items-baseline justify-between">
                <h4 class="text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['gtk']) }}</h4>
                <a href="{{ route('admin.master.gtk.index') }}" class="text-xs font-medium text-brand-500 hover:underline">Lihat GTK</a>
            </div>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Siswa TA {{ $activeYear?->year ?? '-' }}</span>
            <div class="mt-2 flex items-baseline justify-between">
                <h4 class="text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['siswa']) }}</h4>
                <a href="{{ route('admin.master.siswa.index') }}" class="text-xs font-medium text-brand-500 hover:underline">Lihat Siswa</a>
            </div>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Rombel Kelas Aktif</span>
            <div class="mt-2 flex items-baseline justify-between">
                <h4 class="text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['kelas']) }}</h4>
                <a href="{{ route('admin.master.kelas.index') }}" class="text-xs font-medium text-brand-500 hover:underline">Lihat Kelas</a>
            </div>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]">
            <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Arsip Alumni / Keluar</span>
            <div class="mt-2 flex items-baseline justify-between">
                <h4 class="text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['alumni']) }}</h4>
                <a href="{{ route('admin.alumni.index') }}" class="text-xs font-medium text-brand-500 hover:underline">Lihat Alumni</a>
            </div>
        </div>
    </div>

    <x-main.utility.dapodik-result-summary :result="session('dapodik_result')" />

    <x-main.utility.dapodik-import-card :actionUrl="route('admin.utility.dapodik.sync')" :years="$years" :activeYear="$activeYear" />

    {{-- Secondary Utilities: Auto-Link Rombel + Mapping Guide --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Sinkronisasi Otomatis Kelas / Rombel</h3>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                Memindai kolom <code>rombel_saat_ini</code> pada data siswa aktif ({{ $stats['unlinked_siswa'] }} siswa belum tertaut kelas/tahun ajaran), membuatkan master Kelas jika belum ada, dan menautkan relasi <code>id_kelas</code> & <code>school_year_id</code>.
            </p>
            <form action="{{ route('admin.utility.sync_classes') }}" method="POST" class="mt-4 flex flex-wrap items-center gap-3">
                @csrf
                <select name="school_year_id" class="h-10 rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                    @foreach($years as $y)
                        <option value="{{ $y->id }}" @selected(($activeYear?->id ?? null) == $y->id)>{{ $y->year }} ({{ $y->semester }})</option>
                    @endforeach
                </select>
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                    <x-svg.check-circle class="size-4" />
                    <span>Sinkronkan Rombel & Siswa</span>
                </button>
            </form>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Aturan Pencocokan (Update / Upsert)</h3>
            <ul class="mt-2 space-y-1.5 text-xs text-gray-600 dark:text-gray-400">
                <li><strong>GTK / PTK (<code>daftar-guru-*.xlsx</code>):</strong> Mencocokkan NIP → NUPTK → NIK → Nama persis. Memperbarui 50+ atribut Dapodik tanpa menghapus foto, dokumen PDF, atau password akun.</li>
                <li><strong>Formulir PTK (<code>formulir_ptk_*.xlsx</code>):</strong> Mengimpor biodata individu F-PTK beserta 14 tabel riwayat Dapodik (Pendidikan, Sertifikasi, Kepangkatan, Diklat, Gaji Berkala, Anak, Karir, dll.).</li>
                <li><strong>Peserta Didik (<code>daftar_pd-*.xlsx</code>):</strong> Mencocokkan NISN → NIPD → NIK → Nama dalam Tahun Ajaran target. Mendukung header 2 baris (<code>Data Ayah</code>, <code>Data Ibu</code>, <code>Data Wali</code>) dan pemetaan otomatis <code>Rombel Saat Ini</code>.</li>
                <li><strong>Profil Sekolah (<code>profil-*.xlsx</code>):</strong> Memperkaya kualifikasi PTK, memperbarui Wali Kelas pada sheet <code>Rombongan Belajar</code>, dan menyinkronkan ruang dari sheet <code>Prasarana</code>.</li>
                <li><strong>Peserta Didik Keluar (<code>*.xls</code> / <code>.xlsx</code>):</strong> Membaca SpreadsheetML 2003 XML maupun XLSX, menandai siswa sebagai <em>Alumni/Keluar</em> dan melakukan upsert ke tabel Alumni.</li>
            </ul>
        </div>
    </div>
</div>
@endsection
