@extends('layouts.app')

@section('content')
@php
    $avatar = person_avatar($siswa->foto ?? null, $siswa->jk ?? null, 'siswa');
    $waOrtu = preg_replace('/[^0-9]/', '', (string) ($siswa->no_wa_ortu ?? ''));
    if (str_starts_with($waOrtu, '0')) {
        $waOrtu = '62' . substr($waOrtu, 1);
    }
@endphp
<div class="space-y-6">
    <!-- Top Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Catatan Pendampingan Siswa</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Rekam jejak bimbingan personal Guru Wali untuk <strong>{{ $siswa->nama }}</strong>.</p>
        </div>
        <a href="{{ route('gtk.guru_wali') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-white/5 shadow-theme-xs transition">
            <span>&larr; Kembali ke Daftar Siswa Bimbingan</span>
        </a>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">{{ session('error') }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left: Profile Siswa -->
        <div class="lg:col-span-4 rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex flex-col items-center text-center">
                <img src="{{ $avatar }}" alt="{{ $siswa->nama }}" class="size-28 rounded-full object-cover object-top ring-4 ring-brand-50 dark:ring-brand-500/20 shadow-theme-sm mb-3">
                <h3 class="text-base font-bold text-gray-800 dark:text-white">{{ $siswa->nama }}</h3>
                <p class="text-xs font-mono text-gray-500 dark:text-gray-400 mt-0.5">{{ $siswa->nisn ?: '-' }} / {{ $siswa->nipd ?: '-' }}</p>
            </div>

            <div class="mt-5 divide-y divide-gray-100 dark:divide-gray-800 text-xs sm:text-sm">
                <div class="py-2.5 flex items-center justify-between gap-2">
                    <span class="text-gray-500 dark:text-gray-400">Kelas</span>
                    <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">{{ $siswa->nama_kelas ?: '-' }}</span>
                </div>
                <div class="py-2.5 flex items-center justify-between gap-2">
                    <span class="text-gray-500 dark:text-gray-400">Jenis Kelamin</span>
                    <span class="font-medium text-gray-800 dark:text-white">{{ ($siswa->jk ?? '') === 'L' ? 'Laki-laki' : (($siswa->jk ?? '') === 'P' ? 'Perempuan' : '-') }}</span>
                </div>
                <div class="py-2.5 flex items-center justify-between gap-2">
                    <span class="text-gray-500 dark:text-gray-400">Tahun Ajaran</span>
                    <span class="font-medium text-gray-800 dark:text-white">{{ $activeYear->year ?? $activeYear->tahun ?? '-' }}</span>
                </div>
                @if(!empty($siswa->hp))
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <span class="text-gray-500 dark:text-gray-400">No. HP Siswa</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ $siswa->hp }}</span>
                    </div>
                @endif
                @if(!empty($siswa->no_wa_ortu))
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <span class="text-gray-500 dark:text-gray-400">WA Orang Tua</span>
                        <a href="https://wa.me/{{ $waOrtu }}" target="_blank" class="font-semibold text-success-600 dark:text-success-400 hover:underline">{{ $siswa->no_wa_ortu }}</a>
                    </div>
                @endif
            </div>
        </div>

        <!-- Right: Form + Timeline -->
        <div class="lg:col-span-8 space-y-6">
            <!-- Form Tambah Catatan -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 sm:p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                <h3 class="text-sm sm:text-base font-bold text-gray-800 dark:text-white mb-4 flex items-center gap-2">
                    <x-svg.pencil class="size-4 text-brand-500" />
                    <span>Tambah Catatan Pendampingan</span>
                </h3>
                <form action="{{ route('gtk.guru_wali.catatan.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="siswa_id" value="{{ $siswa->id }}">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Tanggal *</label>
                            <input type="date" name="tanggal" value="{{ old('tanggal', date('Y-m-d')) }}" required class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs sm:text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Topik Pembahasan *</label>
                            <input type="text" name="topik" value="{{ old('topik') }}" placeholder="Misal: Pemilihan Jurusan, Masalah Belajar..." required class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs sm:text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Identifikasi Masalah (Opsional)</label>
                        <x-ui.mini-editor name="permasalahan" :value="old('permasalahan', '')" minHeight="84px" placeholder="Uraikan kondisi atau hambatan yang dihadapi siswa..." />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Solusi / Tindak Lanjut</label>
                        <x-ui.mini-editor name="solusi_tindakan" :value="old('solusi_tindakan', '')" minHeight="84px" placeholder="Apa langkah yang disepakati bersama?" />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Catatan Tambahan</label>
                        <x-ui.mini-editor name="catatan" :value="old('catatan', '')" minHeight="78px" placeholder="Catatan khusus perkembangan siswa..." />
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-5 py-2.5 text-xs sm:text-sm font-semibold text-white hover:bg-brand-600 shadow-theme-xs transition cursor-pointer">
                            <span>Simpan Catatan</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Timeline Riwayat Pendampingan -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 sm:p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm sm:text-base font-bold text-gray-800 dark:text-white">Riwayat Pendampingan</h3>
                    <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-300">{{ count($catatan) }} catatan</span>
                </div>

                @if($catatan->isEmpty())
                    <div class="py-10 text-center text-xs sm:text-sm text-gray-400">
                        Belum ada catatan bimbingan untuk siswa ini.
                    </div>
                @else
                    <div class="space-y-4">
                        @foreach($catatan as $row)
                            <div class="relative rounded-xl border border-gray-200 bg-gray-50/50 p-4 dark:border-gray-800 dark:bg-white/[0.02]">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <span class="inline-flex items-center rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                                            {{ format_tanggal_indo($row->tanggal) }}
                                        </span>
                                        <h4 class="text-sm font-bold text-gray-900 dark:text-white mt-2">{{ $row->topik }}</h4>
                                    </div>
                                    <form action="{{ route('gtk.guru_wali.catatan.delete', $row->id) }}" method="POST" onsubmit="return confirm('Hapus catatan ini?')">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-error-600 hover:bg-error-50 dark:hover:bg-error-500/10 cursor-pointer">
                                            <x-svg.trash class="size-3.5" />
                                            <span>Hapus</span>
                                        </button>
                                    </form>
                                </div>

                                <div class="mt-3 space-y-2 text-xs sm:text-sm text-gray-700 dark:text-gray-300">
                                    @if(!empty($row->permasalahan))
                                        <div>
                                            <span class="font-semibold text-gray-900 dark:text-white">Masalah:</span>
                                            <div class="mt-0.5 [&_ul]:list-disc [&_ul]:ps-5 [&_ol]:list-decimal [&_ol]:ps-5">{!! render_rich_note($row->permasalahan) !!}</div>
                                        </div>
                                    @endif
                                    @if(!empty($row->solusi_tindakan))
                                        <div>
                                            <span class="font-semibold text-gray-900 dark:text-white">Solusi / Tindak Lanjut:</span>
                                            <div class="mt-0.5 [&_ul]:list-disc [&_ul]:ps-5 [&_ol]:list-decimal [&_ol]:ps-5">{!! render_rich_note($row->solusi_tindakan) !!}</div>
                                        </div>
                                    @endif
                                    @if(!empty($row->catatan))
                                        <div class="rounded-lg bg-white/80 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-800 p-2.5 text-gray-500 dark:text-gray-400 italic [&_ul]:list-disc [&_ul]:ps-5">
                                            {!! render_rich_note($row->catatan) !!}
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
