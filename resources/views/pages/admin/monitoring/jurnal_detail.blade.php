@extends('layouts.app')

@section('content')
@php
    $fotoUrl = null;
    if (!empty($item->foto_kegiatan)) {
        $cleanFoto = ltrim((string) $item->foto_kegiatan, '/');
        foreach (['uploads/jurnal/' . $cleanFoto, 'uploads/' . $cleanFoto, $cleanFoto] as $cand) {
            if (file_exists(public_path($cand))) {
                $fotoUrl = asset($cand);
                break;
            }
        }
        if (!$fotoUrl) {
            $fotoUrl = upload_url($cleanFoto);
        }
    }
@endphp

<div class="space-y-6">

    <!-- Page Header & Breadcrumb -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">
                Detail Jurnal Mengajar
            </h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Informasi rincian pelaksanaan kegiatan pembelajaran kelas dan daftar kehadiran peserta didik.
            </p>
        </div>
        <a href="{{ url('admin/jurnal') }}" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
            &larr; Kembali ke Daftar Jurnal
        </a>
    </div>

    <!-- Main Detail Card -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <span class="text-xs text-gray-400 uppercase tracking-wider font-semibold block mb-1">Guru Pengampu</span>
                    <span class="text-base font-bold text-gray-800 dark:text-white">{{ $item->nama_guru ?: '-' }}</span>
                    @if(!empty($item->nip_guru))
                        <span class="block text-xs text-gray-400 font-mono">NIP. {{ $item->nip_guru }}</span>
                    @endif
                </div>
                <div>
                    <span class="text-xs text-gray-400 uppercase tracking-wider font-semibold block mb-1">Mata Pelajaran & Kelas</span>
                    <span class="text-base font-bold text-brand-600 dark:text-brand-400">{{ $item->nama_mapel ?: '-' }} &mdash; {{ $item->nama_kelas ?: '-' }}</span>
                </div>
                <div>
                    <span class="text-xs text-gray-400 uppercase tracking-wider font-semibold block mb-1">Tanggal Pelaksanaan</span>
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ format_tanggal_indo($item->tanggal) }}</span>
                </div>
                <div>
                    <span class="text-xs text-gray-400 uppercase tracking-wider font-semibold block mb-1">Alokasi Waktu & Metode</span>
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">
                        {{ $item->jam_mulai ? substr($item->jam_mulai,0,5) : '-' }} - {{ $item->jam_selesai ? substr($item->jam_selesai,0,5) : '-' }}
                    </span>
                    @if(!empty($item->metode))
                        <span class="ms-2 inline-flex items-center rounded-lg bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                            {{ $item->metode }}
                        </span>
                    @endif
                </div>
            </div>

            <div>
                <span class="text-xs text-gray-400 uppercase tracking-wider font-semibold block mb-1.5">Materi Pembelajaran yang Disampaikan</span>
                <div class="rounded-xl border border-gray-100 bg-gray-50/50 p-4 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-800/40 dark:text-gray-200 whitespace-pre-line">
                    {{ $item->materi ?: '-' }}
                </div>
            </div>

            @if(!empty($item->catatan))
                <div>
                    <span class="text-xs text-gray-400 uppercase tracking-wider font-semibold block mb-1.5">Catatan Tambahan / Hambatan Belajar</span>
                    <div class="rounded-xl border border-gray-100 bg-gray-50/50 p-4 text-sm text-gray-600 dark:border-gray-700 dark:bg-gray-800/40 dark:text-gray-300 whitespace-pre-line">
                        {{ $item->catatan }}
                    </div>
                </div>
            @endif
        </div>

        <!-- Foto Kegiatan & Ringkasan Presensi -->
        <div class="space-y-6">
            <!-- Rekap Kehadiran Box -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                <h3 class="text-sm font-bold text-gray-800 dark:text-white mb-3">Ringkasan Kehadiran Siswa</h3>
                <div class="grid grid-cols-2 gap-3">
                    <div class="rounded-xl bg-success-50/80 dark:bg-success-500/10 p-3 text-center">
                        <span class="block text-xl font-extrabold text-success-700 dark:text-success-400">{{ $counts['H'] ?? 0 }}</span>
                        <span class="text-[11px] font-semibold text-success-600 dark:text-success-300">Hadir (H)</span>
                    </div>
                    <div class="rounded-xl bg-brand-50/80 dark:bg-brand-500/10 p-3 text-center">
                        <span class="block text-xl font-extrabold text-brand-700 dark:text-brand-400">{{ $counts['S'] ?? 0 }}</span>
                        <span class="text-[11px] font-semibold text-brand-600 dark:text-brand-300">Sakit (S)</span>
                    </div>
                    <div class="rounded-xl bg-warning-50/80 dark:bg-warning-500/10 p-3 text-center">
                        <span class="block text-xl font-extrabold text-warning-700 dark:text-warning-400">{{ $counts['I'] ?? 0 }}</span>
                        <span class="text-[11px] font-semibold text-warning-600 dark:text-warning-300">Izin (I)</span>
                    </div>
                    <div class="rounded-xl bg-error-50/80 dark:bg-error-500/10 p-3 text-center">
                        <span class="block text-xl font-extrabold text-error-700 dark:text-error-400">{{ $counts['A'] ?? 0 }}</span>
                        <span class="text-[11px] font-semibold text-error-600 dark:text-error-300">Alpa (A)</span>
                    </div>
                </div>
            </div>

            <!-- Foto Dokumentasi Kegiatan -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                <h3 class="text-sm font-bold text-gray-800 dark:text-white mb-3">Foto Dokumentasi Kegiatan</h3>
                @if($fotoUrl)
                    <a href="{{ $fotoUrl }}" target="_blank" class="block overflow-hidden rounded-xl border border-gray-100 dark:border-gray-800">
                        <img src="{{ $fotoUrl }}" alt="Foto Kegiatan Jurnal" class="w-full h-48 object-cover hover:scale-105 transition duration-300" />
                    </a>
                @else
                    <div class="rounded-xl border border-dashed border-gray-200 dark:border-gray-700 py-8 text-center text-xs text-gray-400">
                        Tidak ada foto kegiatan yang dilampirkan.
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Daftar Kehadiran Siswa -->
    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between">
            <h3 class="text-sm sm:text-base font-bold text-gray-800 dark:text-white">Daftar Kehadiran Siswa ({{ count($kehadiran) }} Tercatat)</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:border-gray-800 dark:bg-gray-800/20 dark:text-gray-400">
                        <th class="py-3 px-4 text-center w-12">No</th>
                        <th class="py-3 px-4 text-start">NISN / NIPD</th>
                        <th class="py-3 px-4 text-start">Nama Siswa</th>
                        <th class="py-3 px-4 text-center w-20">L/P</th>
                        <th class="py-3 px-4 text-center w-36">Status Kehadiran</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($siswaList as $idx => $s)
                        @php
                            $st = strtoupper((string) ($kehadiran[$s->id] ?? 'H'));
                            $badge = match ($st) {
                                'H' => ['label' => 'Hadir', 'cls' => 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400'],
                                'S' => ['label' => 'Sakit', 'cls' => 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-400'],
                                'I' => ['label' => 'Izin', 'cls' => 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400'],
                                'A' => ['label' => 'Alpa', 'cls' => 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400'],
                                default => ['label' => $st, 'cls' => 'bg-gray-100 text-gray-700'],
                            };
                        @endphp
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                            <td class="py-2.5 px-4 text-center text-gray-400">{{ $idx + 1 }}</td>
                            <td class="py-2.5 px-4 font-mono text-xs text-gray-500">{{ $s->nisn ?: ($s->nipd ?: '-') }}</td>
                            <td class="py-2.5 px-4 font-semibold text-gray-800 dark:text-white">{{ $s->nama }}</td>
                            <td class="py-2.5 px-4 text-center text-gray-500">{{ $s->jk ?? '-' }}</td>
                            <td class="py-2.5 px-4 text-center">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold {{ $badge['cls'] }}">
                                    {{ $badge['label'] }} ({{ $st }})
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-xs text-gray-400">
                                Belum ada rincian daftar kehadiran siswa pada jurnal ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
