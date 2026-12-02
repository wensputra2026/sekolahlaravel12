@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <!-- Welcome Card -->
    <div class="relative overflow-hidden rounded-2xl border border-warning-200 bg-gradient-to-r from-amber-500/10 via-amber-500/5 to-transparent p-5 sm:p-6 shadow-theme-xs dark:border-warning-500/20 dark:from-amber-500/10 dark:via-transparent">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-4">
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-warning-500 text-white shadow-md shadow-warning-500/20 shrink-0">
                    <x-svg.sparkles class="size-6" />
                </span>
                <div>
                    <h1 class="text-lg sm:text-xl font-bold text-gray-900 dark:text-white">
                        Selamat Datang, {{ $user->name ?? 'Wens Putra' }}!
                    </h1>
                    <p class="mt-0.5 text-xs sm:text-sm text-gray-500 dark:text-gray-400">
                        Anda login sebagai <strong class="text-brand-600 dark:text-brand-400">Administrator</strong>
                        <span class="mx-1.5 text-gray-300 dark:text-gray-600">•</span>
                        Tahun Ajaran Aktif: <span class="font-semibold text-gray-700 dark:text-gray-300">{{ $tahun_ajaran_text }}</span>
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white/80 px-3 py-1.5 text-xs font-medium text-gray-700 shadow-theme-xs backdrop-blur-sm dark:border-gray-800 dark:bg-gray-900/80 dark:text-gray-300">
                    <x-svg.calendar class="size-4 text-brand-500" />
                    <span>{{ formatTanggalIndonesia() }}</span>
                </span>
            </div>
        </div>
    </div>

    <!-- Real-time Attendance Recap (Absensi GTK & Siswa) -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

        <!-- Real-time Absensi GTK -->
        <div class="flex flex-col justify-between rounded-2xl border border-gray-200 bg-white p-5 sm:p-6 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
            <div>
                <!-- Card Header -->
                <div class="flex items-center justify-between border-b border-gray-100 pb-4 dark:border-gray-800">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-success-50 text-success-600 dark:bg-success-500/10 dark:text-success-400">
                            <x-svg.shield class="size-5" />
                        </span>
                        <div>
                            <h2 class="text-sm sm:text-base font-bold text-gray-900 dark:text-white">Real-time Absensi GTK</h2>
                            <p class="text-[11px] text-gray-400">Monitoring kehadiran Guru & Tenaga Kependidikan</p>
                        </div>
                    </div>
                    <span class="rounded-full bg-success-50 px-3 py-1 text-xs font-semibold text-success-700 dark:bg-success-500/15 dark:text-success-400">
                        {{ format_tanggal_indo($attendanceDate) }}
                    </span>
                </div>

                <!-- 3 Top Stats -->
                <div class="grid grid-cols-3 gap-2 border-b border-gray-100 py-4 text-center dark:border-gray-800">
                    <div class="border-r border-gray-100 dark:border-gray-800">
                        <span id="gtk_hadir_total" class="block text-xl sm:text-2xl font-bold text-success-600 dark:text-success-400">
                            {{ $gtk_stats['hadir'] }}
                        </span>
                        <span class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400">Tepat Waktu</span>
                    </div>
                    <div class="border-r border-gray-100 dark:border-gray-800">
                        <span id="gtk_terlambat_total" class="block text-xl sm:text-2xl font-bold text-error-600 dark:text-error-400">
                            {{ $gtk_stats['terlambat'] }}
                        </span>
                        <span class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400">Terlambat</span>
                    </div>
                    <div>
                        <span id="gtk_izin_total" class="block text-xl sm:text-2xl font-bold text-warning-600 dark:text-warning-400">
                            {{ $gtk_stats['lainnya'] }}
                        </span>
                        <span class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400">Izin/Sakit/DL</span>
                    </div>
                </div>

                <!-- 4 Progress Bars -->
                <div class="space-y-3.5 pt-4">
                    <!-- Tepat Waktu -->
                    <div>
                        <div class="flex items-center justify-between text-xs font-medium text-gray-700 dark:text-gray-300 mb-1.5">
                            <span>Tepat Waktu</span>
                            <span><b id="gtk_tepat_waktu_val">{{ $gtk_stats['hadir'] }}</b>/<span class="total_guru_display">{{ $total_guru }}</span></span>
                        </div>
                        <div class="h-2.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                            <div id="gtk_tepat_waktu_bar" class="h-full rounded-full bg-success-500 transition-all duration-500" style="width: {{ $gtk_stats['tepat_waktu_perc'] }}%"></div>
                        </div>
                    </div>

                    <!-- Terlambat -->
                    <div>
                        <div class="flex items-center justify-between text-xs font-medium text-gray-700 dark:text-gray-300 mb-1.5">
                            <span>Terlambat</span>
                            <span><b id="gtk_terlambat_val">{{ $gtk_stats['terlambat'] }}</b>/<span class="total_guru_display">{{ $total_guru }}</span></span>
                        </div>
                        <div class="h-2.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                            <div id="gtk_terlambat_bar" class="h-full rounded-full bg-error-500 transition-all duration-500" style="width: {{ $gtk_stats['terlambat_perc'] }}%"></div>
                        </div>
                    </div>

                    <!-- Izin/Sakit/Lainnya -->
                    <div>
                        <div class="flex items-center justify-between text-xs font-medium text-gray-700 dark:text-gray-300 mb-1.5">
                            <span>Izin/Sakit/Lainnya</span>
                            <span><b id="gtk_izin_val">{{ $gtk_stats['lainnya'] }}</b>/<span class="total_guru_display">{{ $total_guru }}</span></span>
                        </div>
                        <div class="h-2.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                            <div id="gtk_izin_bar" class="h-full rounded-full bg-warning-500 transition-all duration-500" style="width: {{ $gtk_stats['izin_perc'] }}%"></div>
                        </div>
                    </div>

                    <!-- Belum Absen -->
                    <div>
                        <div class="flex items-center justify-between text-xs font-medium text-gray-700 dark:text-gray-300 mb-1.5">
                            <span>Belum Absen</span>
                            <span><b id="gtk_belum_absen_val">{{ $gtk_stats['belum_absen'] }}</b>/<span class="total_guru_display">{{ $total_guru }}</span></span>
                        </div>
                        <div class="h-2.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                            <div id="gtk_belum_absen_bar" class="h-full rounded-full bg-gray-400 dark:bg-gray-600 transition-all duration-500" style="width: {{ $gtk_stats['belum_absen_perc'] }}%"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card Footer -->
            <div class="mt-6 border-t border-gray-100 pt-3.5 text-center dark:border-gray-800">
                <a href="{{ url('admin/absensi/logs') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-400 no-underline">
                    <span>Lihat Log Aktivitas GTK</span>
                    <x-svg.chevron-right class="size-3.5" />
                </a>
            </div>
        </div>

        <!-- Real-time Absensi Siswa -->
        <div class="flex flex-col justify-between rounded-2xl border border-gray-200 bg-white p-5 sm:p-6 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
            <div>
                <!-- Card Header -->
                <div class="flex items-center justify-between border-b border-gray-100 pb-4 dark:border-gray-800">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400">
                            <x-svg.users class="size-5" />
                        </span>
                        <div>
                            <h2 class="text-sm sm:text-base font-bold text-gray-900 dark:text-white">Real-time Absensi Siswa</h2>
                            <p class="text-[11px] text-gray-400">Monitoring kehadiran Peserta Didik hari ini</p>
                        </div>
                    </div>
                    <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-400">
                        {{ format_tanggal_indo($attendanceDate) }}
                    </span>
                </div>

                <!-- 3 Top Stats -->
                <div class="grid grid-cols-3 gap-2 border-b border-gray-100 py-4 text-center dark:border-gray-800">
                    <div class="border-r border-gray-100 dark:border-gray-800">
                        <span id="siswa_hadir_total" class="block text-xl sm:text-2xl font-bold text-brand-600 dark:text-brand-400">
                            {{ $siswa_stats['hadir'] }}
                        </span>
                        <span class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400">Hadir Tepat</span>
                    </div>
                    <div class="border-r border-gray-100 dark:border-gray-800">
                        <span id="siswa_terlambat_total" class="block text-xl sm:text-2xl font-bold text-warning-600 dark:text-warning-400">
                            {{ $siswa_stats['terlambat'] + $siswa_stats['pulang_cepat'] }}
                        </span>
                        <span class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400">Terlambat/Cepat</span>
                    </div>
                    <div>
                        <span id="siswa_izin_total" class="block text-xl sm:text-2xl font-bold text-gray-600 dark:text-gray-300">
                            {{ $siswa_stats['lainnya'] }}
                        </span>
                        <span class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400">Izin/Sakit</span>
                    </div>
                </div>

                <!-- 4 Progress Bars -->
                <div class="space-y-3.5 pt-4">
                    <!-- Hadir -->
                    <div>
                        <div class="flex items-center justify-between text-xs font-medium text-gray-700 dark:text-gray-300 mb-1.5">
                            <span>Hadir</span>
                            <span><b id="siswa_hadir_val">{{ $siswa_stats['hadir'] }}</b>/<span class="total_siswa_display">{{ $total_siswa }}</span></span>
                        </div>
                        <div class="h-2.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                            <div id="siswa_hadir_bar" class="h-full rounded-full bg-brand-500 transition-all duration-500" style="width: {{ $siswa_stats['hadir_perc'] }}%"></div>
                        </div>
                    </div>

                    <!-- Terlambat -->
                    <div>
                        <div class="flex items-center justify-between text-xs font-medium text-gray-700 dark:text-gray-300 mb-1.5">
                            <span>Terlambat</span>
                            <span><b id="siswa_terlambat_val">{{ $siswa_stats['terlambat'] }}</b>/<span class="total_siswa_display">{{ $total_siswa }}</span></span>
                        </div>
                        <div class="h-2.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                            <div id="siswa_terlambat_bar" class="h-full rounded-full bg-warning-500 transition-all duration-500" style="width: {{ $siswa_stats['terlambat_perc'] }}%"></div>
                        </div>
                    </div>

                    <!-- Izin/Sakit -->
                    <div>
                        <div class="flex items-center justify-between text-xs font-medium text-gray-700 dark:text-gray-300 mb-1.5">
                            <span>Izin/Sakit</span>
                            <span><b id="siswa_izin_val">{{ $siswa_stats['lainnya'] }}</b>/<span class="total_siswa_display">{{ $total_siswa }}</span></span>
                        </div>
                        <div class="h-2.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                            <div id="siswa_izin_bar" class="h-full rounded-full bg-gray-400 dark:bg-gray-600 transition-all duration-500" style="width: {{ $siswa_stats['izin_perc'] }}%"></div>
                        </div>
                    </div>

                    <!-- Belum Absen -->
                    <div>
                        <div class="flex items-center justify-between text-xs font-medium text-gray-700 dark:text-gray-300 mb-1.5">
                            <span>Belum Absen</span>
                            <span><b id="siswa_belum_absen_val">{{ $siswa_stats['belum_absen'] }}</b>/<span class="total_siswa_display">{{ $total_siswa }}</span></span>
                        </div>
                        <div class="h-2.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                            <div id="siswa_belum_absen_bar" class="h-full rounded-full bg-gray-300 dark:bg-gray-700 transition-all duration-500" style="width: {{ $siswa_stats['belum_absen_perc'] }}%"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card Footer -->
            <div class="mt-6 border-t border-gray-100 pt-3.5 text-center dark:border-gray-800">
                <a href="{{ url('admin/absensi/logs') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-400 no-underline">
                    <span>Lihat Detail Siswa</span>
                    <x-svg.chevron-right class="size-3.5" />
                </a>
            </div>
        </div>

    </div>

    <!-- Log Absensi Terbaru -->
    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-gray-900 overflow-hidden">
        <div class="flex items-center justify-between border-b border-gray-100 p-5 dark:border-gray-800">
            <div class="flex items-center gap-3">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400 shrink-0">
                    <x-svg.history class="size-5" />
                </span>
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Log Absensi Terbaru</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Aktivitas presensi GTK dan Siswa terkini</p>
                </div>
            </div>
            <a href="{{ url('admin/absensi/logs') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-brand-600 shadow-theme-xs hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-800 dark:text-brand-400 no-underline">
                <span>Semua Log</span>
                <x-svg.chevron-right class="size-3.5" />
            </a>
        </div>

        <div class="max-w-full overflow-x-auto custom-scrollbar">
            <table class="w-full text-start border-collapse">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/75 dark:border-gray-800 dark:bg-gray-800/40">
                        <th class="px-5 py-3.5 text-start text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">JAM & TANGGAL</th>
                        <th class="px-5 py-3.5 text-start text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">NAMA LENGKAP</th>
                        <th class="px-4 py-3.5 text-center text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">PERAN</th>
                        <th class="px-4 py-3.5 text-center text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">STATUS</th>
                        <th class="w-20 px-5 py-3.5 text-end text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($latest_attendance as $log)
                        <tr class="transition-colors hover:bg-gray-50/60 dark:hover:bg-white/2">
                            <!-- Jam & Tanggal -->
                            <td class="px-5 py-3.5 text-start">
                                <span class="font-bold text-sm text-gray-900 dark:text-white">{{ $log->jam }}</span>
                                <div class="text-[11px] text-gray-400">{{ format_tanggal_indo($log->tanggal) }}</div>
                            </td>

                            <!-- Nama Lengkap & Avatar -->
                            <td class="px-5 py-3.5 text-start">
                                @php
                                    $initials = collect(explode(' ', trim($log->person_name ?? 'U')))->filter()->map(fn($part) => mb_substr($part, 0, 1))->take(2)->implode('');
                                    $photoUrl = !empty($log->person_photo) ? upload_url($log->person_photo) : null;
                                    $statusDotColor = match($log->status) {
                                        'Hadir' => 'bg-success-500',
                                        'Terlambat' => 'bg-error-500',
                                        'Dinas Luar' => 'bg-brand-500',
                                        default => 'bg-warning-500'
                                    };
                                @endphp
                                <div class="flex items-center gap-3">
                                    <div class="relative flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-600 font-bold text-xs uppercase ring-2 ring-gray-100 dark:bg-brand-500/15 dark:text-brand-400 dark:ring-gray-800 overflow-visible">
                                        @if($photoUrl)
                                            <img src="{{ $photoUrl }}" alt="{{ $log->person_name }}" class="size-full rounded-full object-cover">
                                        @else
                                            <span>{{ $initials ?: 'U' }}</span>
                                        @endif
                                        <!-- Live Status Dot Indicator (TailAdmin Avatar Component) -->
                                        <span class="absolute -bottom-0.5 -end-0.5 size-3 rounded-full ring-2 ring-white dark:ring-gray-900 {{ $statusDotColor }}"></span>
                                    </div>
                                    <div class="min-w-0">
                                        <span class="font-semibold text-sm text-gray-800 dark:text-white truncate block">
                                            {{ $log->person_name }}
                                        </span>
                                        <span class="text-[11px] text-gray-400 truncate block">
                                            {{ $log->id_gtk ? 'NIP/NUPTK: ' : 'NISN: ' }}{{ $log->person_identifier ?? '-' }}
                                        </span>
                                    </div>
                                </div>
                            </td>

                            <!-- Peran -->
                            <td class="px-4 py-3.5 text-center">
                                @if($log->id_gtk)
                                    <span class="inline-flex items-center rounded-lg bg-blue-50 px-2.5 py-1 text-xs font-bold text-blue-600 dark:bg-blue-500/15 dark:text-blue-400">
                                        GTK
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-lg bg-success-50 px-2.5 py-1 text-xs font-bold text-success-600 dark:bg-success-500/15 dark:text-success-400">
                                        SISWA
                                    </span>
                                @endif
                            </td>

                            <!-- Status -->
                            <td class="px-4 py-3.5 text-center">
                                @php
                                    $s = $log->status;
                                    $chipClass = 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400';
                                    if ($s === 'Terlambat') {
                                        $chipClass = 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400';
                                    } elseif (in_array($s, ['Izin', 'Sakit', 'Pulang Cepat', 'Pulang Duluan'], true)) {
                                        $chipClass = 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400';
                                    } elseif ($s === 'Dinas Luar') {
                                        $chipClass = 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-400';
                                    }
                                @endphp
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-bold uppercase tracking-wider {{ $chipClass }}">
                                    {{ $s }}
                                </span>
                            </td>

                            <!-- Aksi -->
                            <td class="px-5 py-3.5 text-end">
                                <a href="{{ url('admin/absensi/logs') }}" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-brand-500 hover:text-brand-600 dark:border-gray-800 dark:bg-gray-800 dark:text-gray-400 dark:hover:text-brand-400 transition-all shadow-theme-xs">
                                    <x-svg.eye class="size-4" />
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-common.empty-state
                                    icon="history"
                                    title="Belum Ada Presensi Hari Ini"
                                    description="Belum ada aktivitas kehadiran Guru, Pegawai, atau Siswa yang tercatat pada tanggal hari ini."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- 14 Statistics Boxes -->
    <div>
        <h3 class="mb-4 text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
            <x-svg.pie-chart class="size-5 text-brand-500" />
            <span>Statistik Data Pokok & Informasi Sekolah</span>
        </h3>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">

            <!-- 1. Total GTK -->
            <div class="flex items-center justify-between rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
                <div>
                    <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Total GTK</span>
                    <h4 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ $total_guru }}</h4>
                    <span class="text-[11px] text-brand-600 dark:text-brand-400 font-medium">Guru & Tenaga Kependidikan</span>
                </div>
                <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400 shrink-0">
                    <x-svg.graduation-cap class="size-6" />
                </span>
            </div>

            <!-- 2. Total Siswa -->
            <div class="flex items-center justify-between rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
                <div>
                    <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Siswa</span>
                    <h4 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($total_siswa) }}</h4>
                    <span class="text-[11px] text-warning-600 dark:text-warning-400 font-medium">Peserta Didik Terdaftar</span>
                </div>
                <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-warning-50 text-warning-600 dark:bg-warning-500/10 dark:text-warning-400 shrink-0">
                    <x-svg.users class="size-6" />
                </span>
            </div>

            <!-- 3. Total Kelas -->
            <div class="flex items-center justify-between rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
                <div>
                    <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Kelas</span>
                    <h4 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ $total_kelas }}</h4>
                    <span class="text-[11px] text-success-600 dark:text-success-400 font-medium">Rombongan Belajar</span>
                </div>
                <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-success-50 text-success-600 dark:bg-success-500/10 dark:text-success-400 shrink-0">
                    <x-svg.building class="size-6" />
                </span>
            </div>

            <!-- 4. Pengguna Sistem -->
            <div class="flex items-center justify-between rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
                <div>
                    <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Pengguna Sistem</span>
                    <h4 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($total_users) }}</h4>
                    <span class="text-[11px] text-blue-600 dark:text-blue-400 font-medium">Akun User Aktif</span>
                </div>
                <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400 shrink-0">
                    <x-svg.user-circle class="size-6" />
                </span>
            </div>

            <!-- 5. Berita / Artikel -->
            <div class="flex items-center justify-between rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
                <div>
                    <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Berita/Artikel</span>
                    <h4 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ $total_berita }}</h4>
                    <span class="text-[11px] text-error-600 dark:text-error-400 font-medium">Publikasi Konten</span>
                </div>
                <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-error-50 text-error-600 dark:bg-error-500/10 dark:text-error-400 shrink-0">
                    <x-svg.file class="size-6" />
                </span>
            </div>

            <!-- 6. Agenda -->
            <div class="flex items-center justify-between rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
                <div>
                    <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Agenda</span>
                    <h4 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ $total_agenda }}</h4>
                    <span class="text-[11px] text-gray-500 dark:text-gray-400 font-medium">Kegiatan Sekolah</span>
                </div>
                <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400 shrink-0">
                    <x-svg.calendar class="size-6" />
                </span>
            </div>

            <!-- 7. Prestasi -->
            <div class="flex items-center justify-between rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
                <div>
                    <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Prestasi</span>
                    <h4 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ $total_prestasi }}</h4>
                    <span class="text-[11px] text-brand-600 dark:text-brand-400 font-medium">Pencapaian Siswa/GTK</span>
                </div>
                <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400 shrink-0">
                    <x-svg.award class="size-6" />
                </span>
            </div>

            <!-- 8. Fasilitas -->
            <div class="flex items-center justify-between rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
                <div>
                    <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Fasilitas</span>
                    <h4 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ $total_fasilitas }}</h4>
                    <span class="text-[11px] text-warning-600 dark:text-warning-400 font-medium">Sarana & Prasarana</span>
                </div>
                <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-warning-50 text-warning-600 dark:bg-warning-500/10 dark:text-warning-400 shrink-0">
                    <x-svg.box class="size-6" />
                </span>
            </div>

            <!-- 9. Ekstrakurikuler -->
            <div class="flex items-center justify-between rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
                <div>
                    <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Ekstrakurikuler</span>
                    <h4 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ $total_ekskul }}</h4>
                    <span class="text-[11px] text-success-600 dark:text-success-400 font-medium">Klub & Kegiatan Bakat</span>
                </div>
                <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-success-50 text-success-600 dark:bg-success-500/10 dark:text-success-400 shrink-0">
                    <x-svg.star class="size-6" />
                </span>
            </div>

            <!-- 10. File Download -->
            <div class="flex items-center justify-between rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
                <div>
                    <span class="text-xs font-medium text-gray-500 dark:text-gray-400">File Download</span>
                    <h4 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ $total_download }}</h4>
                    <span class="text-[11px] text-blue-600 dark:text-blue-400 font-medium">Dokumen Publik</span>
                </div>
                <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400 shrink-0">
                    <x-svg.download class="size-6" />
                </span>
            </div>

            <!-- 11. Album Galeri -->
            <div class="flex items-center justify-between rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
                <div>
                    <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Album Galeri</span>
                    <h4 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ $total_galeri }}</h4>
                    <span class="text-[11px] text-error-600 dark:text-error-400 font-medium">Dokumentasi Foto</span>
                </div>
                <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-error-50 text-error-600 dark:bg-error-500/10 dark:text-error-400 shrink-0">
                    <x-svg.image class="size-6" />
                </span>
            </div>

            <!-- 12. Alumni -->
            <div class="flex items-center justify-between rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
                <div>
                    <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Alumni</span>
                    <h4 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($total_alumni) }}</h4>
                    <span class="text-[11px] text-gray-500 dark:text-gray-400 font-medium">Lulusan Terdata</span>
                </div>
                <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300 shrink-0">
                    <x-svg.graduation-cap class="size-6" />
                </span>
            </div>

            <!-- 13. Pesan Masuk -->
            <div class="flex items-center justify-between rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
                <div>
                    <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Pesan Masuk</span>
                    <h4 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ $total_pesan }}</h4>
                    <span class="text-[11px] text-warning-600 dark:text-warning-400 font-medium">Kontak & Saran</span>
                </div>
                <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-warning-50 text-warning-600 dark:bg-warning-500/10 dark:text-warning-400 shrink-0">
                    <x-svg.envelope class="size-6" />
                </span>
            </div>

            <!-- 14. Total Pengunjung -->
            <div class="flex items-center justify-between rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
                <div>
                    <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Pengunjung</span>
                    <h4 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($total_visitor) }}</h4>
                    <span class="text-[11px] text-brand-600 dark:text-brand-400 font-medium">Kunjungan Website</span>
                </div>
                <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400 shrink-0">
                    <x-svg.eye class="size-6" />
                </span>
            </div>

        </div>
    </div>

    <!-- Quick Info -->
    <div class="rounded-2xl border border-gray-200 bg-white p-5 sm:p-6 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
        <div class="flex items-center gap-2.5 mb-4">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-error-50 text-error-600 dark:bg-error-500/10 dark:text-error-400">
                <x-svg.alert class="size-4" />
            </span>
            <h3 class="text-sm sm:text-base font-bold text-gray-900 dark:text-white">Info Cepat Website</h3>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="rounded-xl border border-gray-100 bg-gray-50/60 p-4 dark:border-gray-800 dark:bg-white/2">
                <span class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Pengunjung Web</span>
                <span class="mt-1 block text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($total_visitor) }}</span>
            </div>
            <div class="rounded-xl border border-gray-100 bg-gray-50/60 p-4 dark:border-gray-800 dark:bg-white/2">
                <span class="block text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Pesan Belum Dibaca</span>
                <span class="mt-1 block text-2xl font-bold text-error-600 dark:text-error-400">{{ $total_pesan }}</span>
            </div>
        </div>
    </div>

</div>

<!-- Real-time Polling Script -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        function updateStats() {
            fetch('{{ url("admin/get_attendance_stats") }}')
                .then(response => response.json())
                .then(data => {
                    if (data.status && data.status === 'error') return;

                    // GTK Updates
                    if (data.gtk) {
                        const elHadir = document.getElementById('gtk_hadir_total');
                        if (elHadir) elHadir.innerText = data.gtk.hadir_total;
                        const elTerlambat = document.getElementById('gtk_terlambat_total');
                        if (elTerlambat) elTerlambat.innerText = data.gtk.terlambat;
                        const elIzin = document.getElementById('gtk_izin_total');
                        if (elIzin) elIzin.innerText = data.gtk.izin_val;

                        const elTepatVal = document.getElementById('gtk_tepat_waktu_val');
                        if (elTepatVal) elTepatVal.innerText = data.gtk.tepat_waktu_val;
                        const elTepatBar = document.getElementById('gtk_tepat_waktu_bar');
                        if (elTepatBar) elTepatBar.style.width = data.gtk.tepat_waktu_perc + '%';

                        const elTerlambatVal = document.getElementById('gtk_terlambat_val');
                        if (elTerlambatVal) elTerlambatVal.innerText = data.gtk.terlambat_val;
                        const elTerlambatBar = document.getElementById('gtk_terlambat_bar');
                        if (elTerlambatBar) elTerlambatBar.style.width = data.gtk.terlambat_perc + '%';

                        const elIzinVal = document.getElementById('gtk_izin_val');
                        if (elIzinVal) elIzinVal.innerText = data.gtk.izin_val;
                        const elIzinBar = document.getElementById('gtk_izin_bar');
                        if (elIzinBar) elIzinBar.style.width = data.gtk.izin_perc + '%';

                        const elBelumVal = document.getElementById('gtk_belum_absen_val');
                        if (elBelumVal) elBelumVal.innerText = data.gtk.belum_absen_val;
                        const elBelumBar = document.getElementById('gtk_belum_absen_bar');
                        if (elBelumBar) elBelumBar.style.width = data.gtk.belum_absen_perc + '%';

                        document.querySelectorAll('.total_guru_display').forEach(el => {
                            if (data.gtk.tepat_waktu_text) {
                                el.innerText = data.gtk.tepat_waktu_text.split('/')[1];
                            }
                        });
                    }

                    // Siswa Updates
                    if (data.siswa) {
                        const elSiswaHadir = document.getElementById('siswa_hadir_total');
                        if (elSiswaHadir) elSiswaHadir.innerText = data.siswa.hadir_total;
                        const elSiswaTerlambat = document.getElementById('siswa_terlambat_total');
                        if (elSiswaTerlambat) elSiswaTerlambat.innerText = data.siswa.terlambat_total;
                        const elSiswaIzin = document.getElementById('siswa_izin_total');
                        if (elSiswaIzin) elSiswaIzin.innerText = data.siswa.izin_val;

                        const elSiswaHadirVal = document.getElementById('siswa_hadir_val');
                        if (elSiswaHadirVal) elSiswaHadirVal.innerText = data.siswa.hadir_val;
                        const elSiswaHadirBar = document.getElementById('siswa_hadir_bar');
                        if (elSiswaHadirBar) elSiswaHadirBar.style.width = data.siswa.hadir_perc + '%';

                        const elSiswaTerlambatVal = document.getElementById('siswa_terlambat_val');
                        if (elSiswaTerlambatVal) elSiswaTerlambatVal.innerText = data.siswa.terlambat_val;
                        const elSiswaTerlambatBar = document.getElementById('siswa_terlambat_bar');
                        if (elSiswaTerlambatBar) elSiswaTerlambatBar.style.width = data.siswa.terlambat_perc + '%';

                        const elSiswaIzinVal = document.getElementById('siswa_izin_val');
                        if (elSiswaIzinVal) elSiswaIzinVal.innerText = data.siswa.izin_val;
                        const elSiswaIzinBar = document.getElementById('siswa_izin_bar');
                        if (elSiswaIzinBar) elSiswaIzinBar.style.width = data.siswa.izin_perc + '%';

                        const elSiswaBelumVal = document.getElementById('siswa_belum_absen_val');
                        if (elSiswaBelumVal) elSiswaBelumVal.innerText = data.siswa.belum_absen_val;
                        const elSiswaBelumBar = document.getElementById('siswa_belum_absen_bar');
                        if (elSiswaBelumBar) elSiswaBelumBar.style.width = data.siswa.belum_absen_perc + '%';

                        document.querySelectorAll('.total_siswa_display').forEach(el => {
                            if (data.siswa.hadir_text) {
                                el.innerText = data.siswa.hadir_text.split('/')[1];
                            }
                        });
                    }
                })
                .catch(err => console.error('Error fetching attendance stats:', err));
        }

        // Poll every 5 seconds
        setInterval(updateStats, 5000);
    });
</script>
@endsection
