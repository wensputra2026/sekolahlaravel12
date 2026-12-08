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
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Profil &amp; Riwayat Pendampingan Berkelanjutan</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Rekam jejak lintas kelas untuk <strong>{{ $siswa->nama }}</strong> (8 Tugas Utama Guru Wali).</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('gtk.guru_wali.laporan.cetak', ['jenis' => 'siswa', 'siswa_id' => $siswa->id, 'format' => 'pdf']) }}" target="_blank"
               class="inline-flex items-center gap-1.5 rounded-xl bg-brand-600 px-3.5 py-2 text-xs font-bold text-white hover:bg-brand-700 transition">
                Cetak Riwayat PDF
            </a>
            <a href="{{ route('gtk.guru_wali.laporan.cetak', ['jenis' => 'siswa', 'siswa_id' => $siswa->id, 'format' => 'excel']) }}"
               class="inline-flex items-center gap-1.5 rounded-xl border border-success-300 bg-success-50 px-3.5 py-2 text-xs font-bold text-success-700 dark:border-success-500/30 dark:bg-success-500/15 dark:text-success-300 transition">
                Ekspor Excel
            </a>
            <a href="{{ route('gtk.guru_wali') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 shadow-theme-xs transition">
                <span class="rtl:rotate-180">&larr;</span>
                <span>Kembali</span>
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">{{ session('error') }}</div>
    @endif

    @if(!$canWrite)
        <div class="rounded-xl border border-warning-200 bg-warning-50 p-3.5 text-xs text-warning-800 dark:border-warning-500/30 dark:bg-warning-500/10 dark:text-warning-300">
            <strong>Mode Baca Historis:</strong> Saat ini siswa dibimbing oleh Guru Wali lain. Anda tetap dapat membaca catatan pendampingan yang pernah Anda tulis sebelumnya.
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left: Profile Siswa + Ringkasan Kehadiran/Tata Tertib + Sejarah Guru Wali -->
        <div class="lg:col-span-4 space-y-5">
            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="flex flex-col items-center text-center">
                    <img src="{{ $avatar }}" alt="{{ $siswa->nama }}" class="size-24 rounded-full object-cover object-top ring-4 ring-brand-50 dark:ring-brand-500/20 shadow-theme-sm mb-3">
                    <h3 class="text-base font-bold text-gray-800 dark:text-white">{{ $siswa->nama }}</h3>
                    <p class="text-xs font-mono text-gray-500 dark:text-gray-400 mt-0.5">{{ $siswa->nisn ?: '-' }} / {{ $siswa->nipd ?: '-' }}</p>
                </div>

                <div class="mt-4 divide-y divide-gray-100 dark:divide-gray-800 text-xs">
                    <div class="py-2 flex items-center justify-between gap-2">
                        <span class="text-gray-500 dark:text-gray-400">Kelas</span>
                        <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">{{ $siswa->nama_kelas ?: '-' }}</span>
                    </div>
                    <div class="py-2 flex items-center justify-between gap-2">
                        <span class="text-gray-500 dark:text-gray-400">Tahun Ajaran</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ $activeYear->year ?? '-' }} ({{ $activeYear->semester ?? '-' }})</span>
                    </div>
                    <div class="py-2 flex items-center justify-between gap-2">
                        <span class="text-gray-500 dark:text-gray-400">Poin Tata Tertib</span>
                        <span class="font-bold {{ $poinTataTertib > 0 ? 'text-warning-600' : 'text-success-600' }}">{{ $poinTataTertib }} Poin</span>
                    </div>
                    @if(!empty($siswa->no_wa_ortu))
                        <div class="py-2 flex items-center justify-between gap-2">
                            <span class="text-gray-500 dark:text-gray-400">WA Orang Tua</span>
                            <a href="https://wa.me/{{ $waOrtu }}" target="_blank" class="font-semibold text-success-600 dark:text-success-400 hover:underline">{{ $siswa->no_wa_ortu }}</a>
                        </div>
                    @endif
                </div>

                @if(!empty($absensiSummary))
                    <div class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-800">
                        <div class="text-[11px] font-bold uppercase text-gray-500 mb-2">Kehadiran 90 Hari Terakhir</div>
                        <div class="flex flex-wrap gap-1.5 text-[11px]">
                            @foreach($absensiSummary as $stLabel => $cnt)
                                <span class="rounded-lg bg-gray-100 px-2 py-1 font-semibold dark:bg-gray-800">{{ $stLabel }}: {{ $cnt }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <!-- Riwayat Guru Wali Lintas Tahun -->
            @if(!empty($assignments) && $assignments->isNotEmpty())
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] space-y-2.5 text-xs">
                    <h4 class="font-bold text-gray-800 dark:text-white">Jejak Guru Wali Berkelanjutan</h4>
                    @foreach($assignments as $asg)
                        <div class="rounded-xl border border-gray-100 p-2.5 dark:border-gray-800">
                            <div class="font-bold text-gray-800 dark:text-white">{{ $asg->nama_guru_wali ?? '-' }}</div>
                            <div class="text-[11px] text-gray-500">{{ $asg->tahun_pelajaran }} ({{ ucfirst($asg->periode_type) }}) &bull; <span class="uppercase font-semibold">{{ $asg->status }}</span></div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Right: Form + Timeline + Rujukan/Ortu -->
        <div class="lg:col-span-8 space-y-6">
            @if($canWrite)
                <div class="rounded-2xl border border-gray-200 bg-white p-5 sm:p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                    <h3 class="text-sm sm:text-base font-bold text-gray-800 dark:text-white mb-4 flex items-center gap-2">
                        <x-svg.pencil class="size-4 text-brand-500" />
                        <span>Tambah Catatan Pendampingan (8 Tugas Utama)</span>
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

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Tugas Utama (1–8)</label>
                                <select name="tugas_ke" class="h-10 w-full rounded-xl border border-gray-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                    @foreach($tugasList as $num => $meta)
                                        <option value="{{ $num }}">Tugas #{{ $num }}: {{ $meta['judul'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Program Prioritas Nasional</label>
                                <select name="program_prioritas_id" class="h-10 w-full rounded-xl border border-gray-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                    <option value="">-- Umum / Opsional --</option>
                                    @foreach($programs as $prog)
                                        <option value="{{ $prog->id }}">{{ $prog->nama_program }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Status Tindak Lanjut</label>
                                <select name="status_tindak_lanjut" class="h-10 w-full rounded-xl border border-gray-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                    <option value="selesai">Selesai</option>
                                    <option value="dipantau">Dipantau Berkala</option>
                                    <option value="terbuka">Perlu Tindak Lanjut</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Identifikasi Masalah / Kondisi</label>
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

                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <label class="inline-flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300 cursor-pointer">
                                <input type="checkbox" name="visibilitas_siswa" value="1" checked class="rounded border-gray-300 text-brand-600">
                                <span>Tampilkan di Portal Siswa &amp; kirim notifikasi</span>
                            </label>
                            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-5 py-2.5 text-xs sm:text-sm font-semibold text-white hover:bg-brand-600 shadow-theme-xs transition cursor-pointer">
                                <span>Simpan Catatan</span>
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            <!-- Timeline Riwayat Pendampingan Berkelanjutan -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 sm:p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm sm:text-base font-bold text-gray-800 dark:text-white">Riwayat Pendampingan Berkelanjutan</h3>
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
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="inline-flex items-center rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                                                {{ format_tanggal_indo($row->tanggal) }}
                                            </span>
                                            <span class="inline-flex items-center rounded-full bg-gray-200/80 px-2 py-0.5 text-[10px] font-bold text-gray-700 dark:bg-gray-800 dark:text-gray-200">
                                                Tugas #{{ $row->tugas_ke ?? 1 }}
                                            </span>
                                            @if(!empty($row->nama_program_prioritas))
                                                <span class="inline-flex items-center rounded-full bg-success-50 px-2 py-0.5 text-[10px] font-bold text-success-700 dark:bg-success-500/15 dark:text-success-300">
                                                    {{ $row->nama_program_prioritas }}
                                                </span>
                                            @endif
                                            @if(!empty($row->nama_guru_wali))
                                                <span class="text-[11px] text-gray-500">&bull; {{ $row->nama_guru_wali }}</span>
                                            @endif
                                        </div>
                                        <h4 class="text-sm font-bold text-gray-900 dark:text-white mt-2">{{ $row->topik }}</h4>
                                    </div>
                                    @if((int) ($row->guru_wali_id ?? 0) === (int) ($gtk->id ?? 0) || auth()->user()?->isAdmin())
                                        <form action="{{ route('gtk.guru_wali.catatan.delete', $row->id) }}" method="POST" onsubmit="return confirm('Arsipkan catatan ini?')">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-error-600 hover:bg-error-50 dark:hover:bg-error-500/10 cursor-pointer">
                                                <x-svg.trash class="size-3.5" />
                                                <span>Arsipkan</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>

                                <div class="mt-3 space-y-2 text-xs sm:text-sm text-gray-700 dark:text-gray-300">
                                    @if(!empty($row->permasalahan))
                                        <div><span class="font-semibold text-gray-900 dark:text-white">Masalah:</span> {!! render_rich_note($row->permasalahan) !!}</div>
                                    @endif
                                    @if(!empty($row->solusi_tindakan))
                                        <div><span class="font-semibold text-gray-900 dark:text-white">Solusi / Tindak Lanjut:</span> {!! render_rich_note($row->solusi_tindakan) !!}</div>
                                    @endif
                                    @if(!empty($row->catatan))
                                        <div class="rounded-lg bg-white/80 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-800 p-2.5 text-gray-500 dark:text-gray-400 italic">{!! render_rich_note($row->catatan) !!}</div>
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
