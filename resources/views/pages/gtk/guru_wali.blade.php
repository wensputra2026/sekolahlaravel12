@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="window.__guruWaliPage()">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Guru Wali — Pendampingan Peserta Didik (8 Tugas Utama)</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Permendikdasmen No. 11/2025 Pasal 9 &amp; Kepmendikdasmen No. 221/P/2025 Lampiran C
                @if(!empty($activeYear))
                    &bull; T.A. <strong class="text-brand-600 dark:text-brand-400">{{ $activeYear->year ?? '-' }} ({{ $activeYear->semester ?? '-' }})</strong>
                @endif
                &bull; Mode: <strong class="uppercase">{{ $policy['assignment_mode'] ?? 'tahunan' }}</strong>
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center rounded-xl bg-brand-50 px-3 py-2 text-xs font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                {{ count($students) }} Siswa Dampingan &bull; {{ $policy['default_jtm'] ?? 2 }} JTM
            </span>
            @if(!empty($skActive))
                <span class="inline-flex items-center rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs font-medium text-gray-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                    SK: {{ $skActive->nomor_sk }}
                </span>
            @endif
            @if(count($students) > 0)
                <button type="button"
                        data-id="{{ $students->first()->id }}"
                        data-nama="{{ $students->first()->nama }}"
                        data-kelas="{{ $students->first()->nama_kelas ?: '' }}"
                        @click="openModal($el.dataset.id, $el.dataset.nama, $el.dataset.kelas)"
                        class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2 text-xs sm:text-sm font-semibold text-white hover:bg-brand-600 shadow-theme-xs transition cursor-pointer">
                    <x-svg.plus class="size-4" />
                    <span>Tambah Catatan Cepat</span>
                </button>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">{{ session('error') }}</div>
    @endif

    <!-- Navigation Tabs -->
    <div class="flex flex-wrap gap-2 rounded-2xl border border-gray-200 bg-white p-2 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <button type="button" @click="activeTab = 'bimbingan'" :class="activeTab === 'bimbingan' ? 'bg-brand-600 text-white shadow-theme-xs' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800'" class="rounded-xl px-3.5 py-2 text-xs font-bold transition cursor-pointer">
            1. Siswa &amp; Catatan ({{ count($students) }})
        </button>
        <button type="button" @click="activeTab = 'rencana'" :class="activeTab === 'rencana' ? 'bg-brand-600 text-white shadow-theme-xs' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800'" class="rounded-xl px-3.5 py-2 text-xs font-bold transition cursor-pointer">
            2. Rencana Kerja ({{ count($rencanaList) }})
        </button>
        <button type="button" @click="activeTab = 'kolaborasi'" :class="activeTab === 'kolaborasi' ? 'bg-brand-600 text-white shadow-theme-xs' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800'" class="rounded-xl px-3.5 py-2 text-xs font-bold transition cursor-pointer">
            3. Kolaborasi Tim ({{ count($kolaborasiKeluar) + count($kolaborasiMasuk) }})
        </button>
        <button type="button" @click="activeTab = 'ortu'" :class="activeTab === 'ortu' ? 'bg-brand-600 text-white shadow-theme-xs' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800'" class="rounded-xl px-3.5 py-2 text-xs font-bold transition cursor-pointer">
            4. Komunikasi Ortu ({{ count($komunikasiList) }})
        </button>
        <button type="button" @click="activeTab = 'laporan'" :class="activeTab === 'laporan' ? 'bg-brand-600 text-white shadow-theme-xs' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800'" class="rounded-xl px-3.5 py-2 text-xs font-bold transition cursor-pointer">
            5. Laporan (4 Kategori)
        </button>
    </div>

    <!-- TAB 1: SISWA BIMBINGAN, 8 TUGAS, & CATATAN -->
    <div x-show="activeTab === 'bimbingan'" class="space-y-6">
        <!-- Ringkasan 8 Tugas Utama Guru Wali -->
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">Cakupan 8 Tugas Utama Guru Wali</h3>
                <span class="text-[11px] text-gray-400">Klik badge untuk memfilter riwayat catatan</span>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                @foreach($tugasRecap as $t)
                    <a href="{{ route('gtk.guru_wali', ['tugas_ke' => ($filterTugas == $t['num'] ? null : $t['num'])]) }}"
                       class="rounded-xl border p-2.5 transition {{ (string) $filterTugas === (string) $t['num'] ? 'border-brand-500 bg-brand-50/70 dark:border-brand-400 dark:bg-brand-500/15' : 'border-gray-100 bg-gray-50/50 hover:border-brand-300 dark:border-gray-800 dark:bg-white/[0.02]' }}">
                        <div class="flex items-center justify-between gap-1">
                            <span class="text-[10px] font-bold uppercase text-brand-600 dark:text-brand-400">Tugas #{{ $t['num'] }}</span>
                            <span class="rounded-full bg-white px-2 py-0.5 text-[10px] font-bold text-gray-700 shadow-2xs dark:bg-gray-800 dark:text-gray-200">{{ $t['count'] }}</span>
                        </div>
                        <div class="mt-1 text-[11px] font-semibold text-gray-800 dark:text-white line-clamp-2">{{ $t['judul'] }}</div>
                    </a>
                @endforeach
            </div>
        </div>

        <!-- Daftar Siswa Bimbingan -->
        <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-800 flex flex-wrap items-center justify-between gap-3">
                <h3 class="text-sm font-bold text-gray-800 dark:text-white flex items-center gap-2">
                    <x-svg.users class="size-4 text-brand-500" />
                    <span>Siswa Dampingan Berkelanjutan</span>
                </h3>
                <span class="text-xs text-gray-500 dark:text-gray-400">Early Warning otomatis aktif untuk Alpa/Terlambat/Poin/Remedial</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-start text-xs sm:text-sm">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/60 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800/30">
                            <th class="py-3.5 px-4 text-center w-12">No</th>
                            <th class="py-3.5 px-4 text-start">Siswa &amp; Indikator Dini</th>
                            <th class="py-3.5 px-4 text-start">NISN / NIPD</th>
                            <th class="py-3.5 px-4 text-start">Kelas</th>
                            <th class="py-3.5 px-4 text-center">Catatan</th>
                            <th class="py-3.5 px-4 text-start">Kontak</th>
                            <th class="py-3.5 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($students as $index => $s)
                            @php
                                $avatar = person_avatar($s->foto ?? null, $s->jk ?? null, 'siswa');
                                $waOrtu = preg_replace('/[^0-9]/', '', (string) ($s->no_wa_ortu ?? ''));
                                if (str_starts_with($waOrtu, '0')) {
                                    $waOrtu = '62' . substr($waOrtu, 1);
                                }
                            @endphp
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                                <td class="py-3 px-4 text-center text-gray-400 font-medium">{{ $index + 1 }}</td>
                                <td class="py-3 px-4">
                                    <div class="flex items-start gap-3">
                                        <img src="{{ $avatar }}" alt="{{ $s->nama }}" class="size-10 rounded-full object-cover object-top ring-2 ring-gray-100 dark:ring-gray-800 shrink-0" loading="lazy">
                                        <div class="min-w-0">
                                            <div class="font-semibold text-gray-800 dark:text-white">{{ $s->nama }}</div>
                                            <div class="text-[11px] text-gray-500 dark:text-gray-400">{{ ($s->jk ?? '') === 'L' ? 'Laki-laki' : (($s->jk ?? '') === 'P' ? 'Perempuan' : '-') }}</div>
                                            @if(!empty($s->early_warning_flags))
                                                <div class="mt-1 flex flex-wrap gap-1">
                                                    @foreach($s->early_warning_flags as $flag)
                                                        <span class="inline-flex rounded-md bg-warning-50 px-1.5 py-0.5 text-[10px] font-bold text-warning-700 dark:bg-warning-500/15 dark:text-warning-300">{{ $flag }}</span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 px-4 font-mono text-xs">
                                    <div class="font-semibold text-brand-600 dark:text-brand-400">{{ $s->nisn ?: '-' }}</div>
                                    <div class="text-gray-400">{{ $s->nipd ?: '-' }}</div>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="inline-flex items-center rounded-full border border-brand-200 bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-700 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-300">
                                        {{ $s->nama_kelas ?: '-' }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-bold text-gray-700 dark:bg-gray-800 dark:text-gray-200">
                                        {{ $s->catatan_count ?? 0 }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-xs">
                                    @if(!empty($s->hp))
                                        <div class="text-gray-700 dark:text-gray-300">HP: {{ $s->hp }}</div>
                                    @endif
                                    @if(!empty($s->no_wa_ortu))
                                        <div>
                                            <a href="https://wa.me/{{ $waOrtu }}" target="_blank" class="text-success-600 dark:text-success-400 font-medium hover:underline">
                                                WA Ortu: {{ $s->no_wa_ortu }}
                                            </a>
                                        </div>
                                    @endif
                                    @if(empty($s->hp) && empty($s->no_wa_ortu))
                                        <span class="text-gray-400">-</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <div class="inline-flex items-center justify-center gap-1.5">
                                        <button type="button"
                                                data-id="{{ $s->id }}"
                                                data-nama="{{ $s->nama }}"
                                                data-kelas="{{ $s->nama_kelas ?: '' }}"
                                                @click="openModal($el.dataset.id, $el.dataset.nama, $el.dataset.kelas)"
                                                class="inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-brand-600 shadow-theme-xs transition cursor-pointer">
                                            <x-svg.pencil class="size-3.5" />
                                            <span>Bimbing</span>
                                        </button>
                                        <a href="{{ route('gtk.guru_wali.catatan', $s->id) }}" title="Profil &amp; Riwayat Berkelanjutan"
                                           class="inline-flex items-center rounded-xl border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                            Detail
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 px-4 text-center">
                                    <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Belum ada siswa yang ditugaskan sebagai bimbingan personal Anda.</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Penetapan Guru Wali dilakukan oleh Admin di menu Master Data &rarr; Guru Wali.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Riwayat Catatan Pendampingan Terbaru -->
        <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-800 flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-sm font-bold text-gray-800 dark:text-white">Riwayat Catatan Pendampingan Aktif</h3>
                <span class="text-xs text-gray-500 dark:text-gray-400">Menampilkan {{ $catatan->count() }} dari {{ $catatan->total() }} catatan</span>
            </div>
            <div class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse($catatan as $c)
                    <div class="p-4 sm:p-5 flex items-start justify-between gap-4 hover:bg-gray-50/40 dark:hover:bg-white/[0.01]">
                        <div class="space-y-1.5 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('gtk.guru_wali.catatan', $c->siswa_id) }}" class="font-bold text-sm text-brand-600 dark:text-brand-400 hover:underline">
                                    {{ $c->nama_siswa ?: '-' }}
                                </a>
                                @if(!empty($c->nama_kelas))
                                    <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">{{ $c->nama_kelas }}</span>
                                @endif
                                <span class="rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-bold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                                    Tugas #{{ $c->tugas_ke ?? 1 }}
                                </span>
                                @if(!empty($c->nama_program_prioritas))
                                    <span class="rounded-full bg-success-50 px-2 py-0.5 text-[10px] font-semibold text-success-700 dark:bg-success-500/15 dark:text-success-300">{{ $c->nama_program_prioritas }}</span>
                                @endif
                                <span class="text-xs text-gray-400">&bull; {{ format_tanggal_indo($c->tanggal) }}</span>
                            </div>
                            <div class="text-xs sm:text-sm font-semibold text-gray-800 dark:text-white">{{ $c->topik }}</div>
                            @if(!empty($c->permasalahan))
                                <div class="text-xs text-gray-600 dark:text-gray-300"><strong>Masalah:</strong> {!! render_rich_note($c->permasalahan) !!}</div>
                            @endif
                            @if(!empty($c->solusi_tindakan))
                                <div class="text-xs text-gray-600 dark:text-gray-300"><strong>Solusi / Tindak Lanjut:</strong> {!! render_rich_note($c->solusi_tindakan) !!}</div>
                            @endif
                        </div>
                        <form action="{{ route('gtk.guru_wali.catatan.delete', $c->id) }}" method="POST" onsubmit="return confirm('Arsipkan catatan pendampingan ini? Data tetap aman di riwayat audit.')" class="shrink-0">
                            @csrf
                            <button type="submit" class="rounded-lg p-2 text-error-600 hover:bg-error-50 dark:hover:bg-error-500/10 cursor-pointer" title="Arsipkan Catatan">
                                <x-svg.trash class="size-4" />
                            </button>
                        </form>
                    </div>
                @empty
                    <div class="p-8 text-center text-xs text-gray-400">Belum ada catatan pendampingan yang tercatat.</div>
                @endforelse
            </div>
            @if($catatan->hasPages())
                <div class="px-5 py-3 border-t border-gray-100 dark:border-gray-800">{{ $catatan->links() }}</div>
            @endif
        </div>
    </div>

    <!-- TAB 2: RENCANA PENDAMPINGAN -->
    <div x-show="activeTab === 'rencana'" x-cloak class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-5 rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="text-sm font-bold text-gray-800 dark:text-white mb-4">Buat Rencana Pendampingan</h3>
            <form action="{{ route('gtk.guru_wali.rencana.store') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <input type="text" name="judul" required placeholder="Judul Rencana (Misal: Rencana Pendampingan Semester Ganjil)" class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                <select name="periode_type" class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    <option value="tahunan">Tahunan (1 Tahun Pelajaran)</option>
                    <option value="semester">Semester Aktif</option>
                </select>
                <textarea name="target_akademik" rows="2" placeholder="Target pendampingan akademik..." class="w-full rounded-xl border border-gray-300 bg-white p-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white"></textarea>
                <textarea name="target_karakter" rows="2" placeholder="Target pembinaan karakter, sosial, &amp; psikologis..." class="w-full rounded-xl border border-gray-300 bg-white p-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white"></textarea>
                <textarea name="target_prioritas_nasional" rows="2" placeholder="Fokus Program Prioritas Nasional (7 Kebiasaan, Anti-Bullying, dll.)..." class="w-full rounded-xl border border-gray-300 bg-white p-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white"></textarea>
                <input type="text" name="jadwal_pertemuan_berkala" placeholder="Jadwal pertemuan berkala (Misal: Setiap Jumat jam ke-8)" class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                <button type="submit" class="w-full h-10 rounded-xl bg-brand-600 text-xs font-bold text-white hover:bg-brand-700 transition cursor-pointer">Simpan Rencana Kerja</button>
            </form>
        </div>
        <div class="lg:col-span-7 rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] space-y-3">
            <h3 class="text-sm font-bold text-gray-800 dark:text-white">Daftar Rencana Pendampingan</h3>
            @forelse($rencanaList as $r)
                <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-800 space-y-1.5 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <strong class="text-sm text-gray-900 dark:text-white">{{ $r->judul }}</strong>
                        <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-[10px] font-bold uppercase text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">{{ $r->tahun_pelajaran }} &bull; {{ $r->periode_type }}</span>
                    </div>
                    @if($r->target_akademik)<p class="text-gray-600 dark:text-gray-300"><strong>Akademik:</strong> {{ $r->target_akademik }}</p>@endif
                    @if($r->target_karakter)<p class="text-gray-600 dark:text-gray-300"><strong>Karakter:</strong> {{ $r->target_karakter }}</p>@endif
                    @if($r->target_prioritas_nasional)<p class="text-gray-600 dark:text-gray-300"><strong>Prioritas Nasional:</strong> {{ $r->target_prioritas_nasional }}</p>@endif
                    @if($r->jadwal_pertemuan_berkala)<p class="text-gray-500 dark:text-gray-400"><strong>Jadwal:</strong> {{ $r->jadwal_pertemuan_berkala }}</p>@endif
                </div>
            @empty
                <div class="py-10 text-center text-xs text-gray-400">Belum ada rencana kerja pendampingan dibuat.</div>
            @endforelse
        </div>
    </div>

    <!-- TAB 3: KOLABORASI TIM (Wali Kelas, Mapel, Guru BK — Kerahasiaan BK Tetap Aman) -->
    <div x-show="activeTab === 'kolaborasi'" x-cloak class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-5 rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="text-sm font-bold text-gray-800 dark:text-white mb-1">Kirim Koordinasi / Rujukan Tim</h3>
            <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-3">Untuk rujukan ke Guru BK, hanya status dan rekomendasi pembinaan umum yang dibagikan (catatan konseling privat BK tetap rahasia).</p>
            <form action="{{ route('gtk.guru_wali.kolaborasi.store') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <select name="siswa_id" required class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    @foreach($students as $st)
                        <option value="{{ $st->id }}">{{ $st->nama }} ({{ $st->nama_kelas ?: '-' }})</option>
                    @endforeach
                </select>
                <select name="pihak_tujuan" required class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    <option value="wali_kelas">Wali Kelas</option>
                    <option value="guru_mapel">Guru Mata Pelajaran</option>
                    <option value="guru_bk">Guru BK (Rujukan Konseling)</option>
                    <option value="kepala_sekolah">Kepala Sekolah</option>
                    <option value="kesiswaan">Wakasek Kesiswaan</option>
                </select>
                <input type="text" name="topik" required placeholder="Topik koordinasi / rujukan..." class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                <textarea name="ringkasan_koordinasi" required rows="3" placeholder="Uraikan kebutuhan koordinasi atau observasi awal..." class="w-full rounded-xl border border-gray-300 bg-white p-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white"></textarea>
                <button type="submit" class="w-full h-10 rounded-xl bg-brand-600 text-xs font-bold text-white hover:bg-brand-700 transition cursor-pointer">Kirim Koordinasi</button>
            </form>
        </div>
        <div class="lg:col-span-7 space-y-5">
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] space-y-3">
                <h3 class="text-sm font-bold text-gray-800 dark:text-white">Koordinasi / Rujukan Terkirim ({{ count($kolaborasiKeluar) }})</h3>
                @forelse($kolaborasiKeluar as $k)
                    <div class="rounded-xl border border-gray-200 p-3.5 text-xs dark:border-gray-800 space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-gray-900 dark:text-white">{{ $k->nama_siswa }} &rarr; {{ strtoupper(str_replace('_', ' ', $k->pihak_tujuan)) }}</span>
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $k->status_rujukan === 'selesai' ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-300' : 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-300' }}">{{ $k->status_rujukan }}</span>
                        </div>
                        <div class="font-semibold text-brand-700 dark:text-brand-300">{{ $k->topik }}</div>
                        <p class="text-gray-600 dark:text-gray-300">{{ $k->ringkasan_koordinasi }}</p>
                        @if(!empty($k->catatan_balasan))
                            <div class="mt-2 rounded-lg bg-success-50/70 p-2.5 text-success-900 dark:bg-success-500/10 dark:text-success-200">
                                <strong>Tindak Lanjut Non-Konfidensial:</strong> {{ $k->catatan_balasan }}
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="py-6 text-center text-xs text-gray-400">Belum ada koordinasi terkirim.</div>
                @endforelse
            </div>

            @if($kolaborasiMasuk->isNotEmpty())
                <div class="rounded-2xl border border-brand-200 bg-white p-5 shadow-theme-xs dark:border-brand-500/30 dark:bg-white/[0.03] space-y-3">
                    <h3 class="text-sm font-bold text-gray-800 dark:text-white">Rujukan Masuk untuk Peran Anda ({{ count($kolaborasiMasuk) }})</h3>
                    @foreach($kolaborasiMasuk as $km)
                        <div class="rounded-xl border border-gray-200 p-3.5 text-xs dark:border-gray-800 space-y-2">
                            <div class="font-bold text-gray-900 dark:text-white">{{ $km->nama_siswa }} (dari Guru Wali: {{ $km->nama_guru_wali }})</div>
                            <p class="text-gray-600 dark:text-gray-300">{{ $km->topik }} — {{ $km->ringkasan_koordinasi }}</p>
                            <form action="{{ route('gtk.guru_wali.kolaborasi.reply', $km->id) }}" method="POST" class="flex flex-wrap gap-2">
                                @csrf
                                <select name="status_rujukan" class="h-8 rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                    <option value="diproses" {{ $km->status_rujukan === 'diproses' ? 'selected' : '' }}>Diproses</option>
                                    <option value="selesai" {{ $km->status_rujukan === 'selesai' ? 'selected' : '' }}>Selesai</option>
                                </select>
                                <input type="text" name="catatan_balasan" required value="{{ $km->catatan_balasan }}" placeholder="Balasan tindak lanjut umum (non-konfidensial)..." class="h-8 flex-1 rounded-lg border border-gray-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                <button type="submit" class="h-8 rounded-lg bg-brand-600 px-3 text-xs font-bold text-white cursor-pointer">Kirim</button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <!-- TAB 4: KOMUNIKASI ORANG TUA / WALI -->
    <div x-show="activeTab === 'ortu'" x-cloak class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-5 rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="text-sm font-bold text-gray-800 dark:text-white mb-3">Catat Komunikasi Berkala Orang Tua (Tugas #8)</h3>
            <form action="{{ route('gtk.guru_wali.komunikasi_ortu.store') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <select name="siswa_id" required class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    @foreach($students as $st)
                        <option value="{{ $st->id }}">{{ $st->nama }} ({{ $st->nama_kelas ?: '-' }})</option>
                    @endforeach
                </select>
                <div class="grid grid-cols-2 gap-2">
                    <input type="date" name="tanggal" required value="{{ date('Y-m-d') }}" class="h-10 rounded-xl border border-gray-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    <select name="kanal" class="h-10 rounded-xl border border-gray-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        <option value="whatsapp">WhatsApp</option>
                        <option value="telepon">Telepon</option>
                        <option value="tatap_muka_sekolah">Tatap Muka di Sekolah</option>
                        <option value="home_visit">Kunjungan Rumah</option>
                        <option value="surat">Surat Resmi</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="nama_orang_tua_wali" placeholder="Nama Orang Tua/Wali..." class="h-10 rounded-xl border border-gray-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    <input type="text" name="hubungan" placeholder="Hubungan (Ayah/Ibu/Wali)..." class="h-10 rounded-xl border border-gray-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                </div>
                <textarea name="ringkasan_pembicaraan" required rows="3" placeholder="Ringkasan komunikasi dengan orang tua..." class="w-full rounded-xl border border-gray-300 bg-white p-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white"></textarea>
                <textarea name="kesepakatan_bersama" rows="2" placeholder="Kesepakatan / dukungan orang tua di rumah..." class="w-full rounded-xl border border-gray-300 bg-white p-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white"></textarea>
                <button type="submit" class="w-full h-10 rounded-xl bg-success-600 text-xs font-bold text-white hover:bg-success-700 transition cursor-pointer">Simpan Log Komunikasi</button>
            </form>
        </div>
        <div class="lg:col-span-7 rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] space-y-3">
            <h3 class="text-sm font-bold text-gray-800 dark:text-white">Riwayat Komunikasi Orang Tua/Wali</h3>
            @forelse($komunikasiList as $ko)
                <div class="rounded-xl border border-gray-200 p-3.5 text-xs dark:border-gray-800 space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <strong class="text-gray-900 dark:text-white">{{ $ko->nama_siswa }} &bull; {{ $ko->nama_orang_tua_wali ?: 'Orang Tua/Wali' }}</strong>
                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-bold uppercase dark:bg-gray-800">{{ format_tanggal_indo($ko->tanggal) }} ({{ $ko->kanal }})</span>
                    </div>
                    <p class="text-gray-600 dark:text-gray-300">{{ $ko->ringkasan_pembicaraan }}</p>
                    @if(!empty($ko->kesepakatan_bersama))
                        <p class="text-success-700 dark:text-success-300"><strong>Kesepakatan:</strong> {{ $ko->kesepakatan_bersama }}</p>
                    @endif
                </div>
            @empty
                <div class="py-10 text-center text-xs text-gray-400">Belum ada log komunikasi orang tua tercatat.</div>
            @endforelse
        </div>
    </div>

    <!-- TAB 5: LAPORAN 4 KATEGORI -->
    <div x-show="activeTab === 'laporan'" x-cloak class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] space-y-3">
                <div class="text-xs font-bold text-brand-600 dark:text-brand-400">1. Laporan Bulanan</div>
                <p class="text-[11px] text-gray-500 dark:text-gray-400">Rekap kegiatan pendampingan &amp; komunikasi bulan berjalan.</p>
                <div class="flex gap-2">
                    <a href="{{ route('gtk.guru_wali.laporan.cetak', ['jenis' => 'bulanan', 'bulan' => now()->month, 'format' => 'pdf']) }}" target="_blank" class="flex-1 text-center rounded-xl bg-brand-600 py-2 text-xs font-bold text-white">PDF Kop</a>
                    <a href="{{ route('gtk.guru_wali.laporan.cetak', ['jenis' => 'bulanan', 'bulan' => now()->month, 'format' => 'excel']) }}" class="flex-1 text-center rounded-xl border border-success-500 py-2 text-xs font-bold text-success-700 dark:text-success-300">Excel</a>
                </div>
            </div>
            <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] space-y-3">
                <div class="text-xs font-bold text-brand-600 dark:text-brand-400">2. Laporan Semester</div>
                <p class="text-[11px] text-gray-500 dark:text-gray-400">Rekap capaian 8 Tugas Guru Wali semester {{ $activeYear?->semester ?? '-' }}.</p>
                <div class="flex gap-2">
                    <a href="{{ route('gtk.guru_wali.laporan.cetak', ['jenis' => 'semester', 'format' => 'pdf']) }}" target="_blank" class="flex-1 text-center rounded-xl bg-brand-600 py-2 text-xs font-bold text-white">PDF Kop</a>
                    <a href="{{ route('gtk.guru_wali.laporan.cetak', ['jenis' => 'semester', 'format' => 'excel']) }}" class="flex-1 text-center rounded-xl border border-success-500 py-2 text-xs font-bold text-success-700 dark:text-success-300">Excel</a>
                </div>
            </div>
            <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] space-y-3">
                <div class="text-xs font-bold text-brand-600 dark:text-brand-400">3. Laporan Tahunan</div>
                <p class="text-[11px] text-gray-500 dark:text-gray-400">Akumulasi T.A. {{ $activeYear?->year ?? '-' }} beserta ekuivalensi 2 JTM.</p>
                <div class="flex gap-2">
                    <a href="{{ route('gtk.guru_wali.laporan.cetak', ['jenis' => 'tahunan', 'format' => 'pdf']) }}" target="_blank" class="flex-1 text-center rounded-xl bg-brand-600 py-2 text-xs font-bold text-white">PDF Kop</a>
                    <a href="{{ route('gtk.guru_wali.laporan.cetak', ['jenis' => 'tahunan', 'format' => 'excel']) }}" class="flex-1 text-center rounded-xl border border-success-500 py-2 text-xs font-bold text-success-700 dark:text-success-300">Excel</a>
                </div>
            </div>
            <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] space-y-2">
                <div class="text-xs font-bold text-brand-600 dark:text-brand-400">4. Riwayat Per Siswa</div>
                <form action="{{ route('gtk.guru_wali.laporan.cetak') }}" method="GET" target="_blank" class="space-y-2">
                    <input type="hidden" name="jenis" value="siswa">
                    <select name="siswa_id" required class="h-8 w-full rounded-lg border border-gray-300 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        @foreach($students as $st)
                            <option value="{{ $st->id }}">{{ $st->nama }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="w-full rounded-xl bg-gray-800 py-2 text-xs font-bold text-white dark:bg-white/10 cursor-pointer">Cetak Riwayat Siswa</button>
                </form>
            </div>
        </div>

        <!-- Pengajuan / Simpan Narasi Laporan ke Kepala Sekolah -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-5 rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                <h3 class="text-sm font-bold text-gray-800 dark:text-white mb-3">Ajukan Narasi Laporan ke Kepala Sekolah</h3>
                <form action="{{ route('gtk.guru_wali.laporan.store') }}" method="POST" class="space-y-3 text-xs">
                    @csrf
                    <div class="grid grid-cols-2 gap-2">
                        <select name="jenis_laporan" class="h-9 rounded-xl border border-gray-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            <option value="bulanan">Bulanan</option>
                            <option value="semester" selected>Semester</option>
                            <option value="tahunan">Tahunan</option>
                        </select>
                        <input type="number" name="bulan" min="1" max="12" value="{{ now()->month }}" class="h-9 rounded-xl border border-gray-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white" placeholder="Bulan (1-12)">
                    </div>
                    <textarea name="ringkasan_capaian" required rows="3" placeholder="Ringkasan capaian pendampingan 8 Tugas..." class="w-full rounded-xl border border-gray-300 bg-white p-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white"></textarea>
                    <textarea name="kendala_umum" rows="2" placeholder="Kendala umum yang ditemui..." class="w-full rounded-xl border border-gray-300 bg-white p-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white"></textarea>
                    <textarea name="rekomendasi" rows="2" placeholder="Rekomendasi perbaikan..." class="w-full rounded-xl border border-gray-300 bg-white p-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white"></textarea>
                    <button type="submit" name="submit_action" value="dikirim" class="w-full h-10 rounded-xl bg-brand-600 text-xs font-bold text-white hover:bg-brand-700 transition cursor-pointer">Kirim Laporan untuk Validasi</button>
                </form>
            </div>
            <div class="lg:col-span-7 rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] space-y-3">
                <h3 class="text-sm font-bold text-gray-800 dark:text-white">Arsip Pengajuan Laporan</h3>
                @forelse($laporanList as $lap)
                    <div class="rounded-xl border border-gray-200 p-3.5 text-xs dark:border-gray-800 space-y-1">
                        <div class="flex items-center justify-between">
                            <strong class="uppercase">{{ $lap->jenis_laporan }} {{ $lap->bulan ? 'Bulan ' . $lap->bulan : '' }} ({{ $lap->tahun_pelajaran }})</strong>
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $lap->status === 'divalidasi_kepsek' ? 'bg-success-50 text-success-700' : 'bg-brand-50 text-brand-700' }}">{{ $lap->status }}</span>
                        </div>
                        <p class="text-gray-600 dark:text-gray-300">{{ $lap->ringkasan_capaian }}</p>
                    </div>
                @empty
                    <div class="py-10 text-center text-xs text-gray-400">Belum ada laporan diajukan.</div>
                @endforelse
            </div>
        </div>
    </div>

    @include('pages.gtk.partials._modal-guru-wali-catatan')
</div>

<script>
window.__guruWaliPage = function () {
    const baseUrl = @js(url('gtk/guru-wali/catatan'));
    const storeUrl = @js(route('gtk.guru_wali.catatan.store'));
    const todayStr = @js(date('Y-m-d'));
    const studentMap = @js($students->mapWithKeys(fn ($s) => [(string) $s->id => ['nama' => $s->nama, 'kelas' => $s->nama_kelas ?: '']])->all());

    return {
        activeTab: 'bimbingan',
        modalOpen: false,
        siswaId: '',
        siswaNama: '',
        siswaKelas: '',
        fullPageUrl: '#',
        tanggal: todayStr,
        tugasKe: '1',
        programPrioritasId: '',
        metode: 'tatap_muka',
        statusTindakLanjut: 'selesai',
        visibilitasSiswa: true,
        topik: '',
        items: [],
        loading: false,
        saving: false,
        flashMsg: '',
        flashType: 'success',
        templates: [
            { tugasKe: '1', label: 'Motivasi Belajar', topik: 'Pendampingan Motivasi & Kebiasaan Belajar', masalah: '<p>Konsentrasi belajar siswa sempat menurun pada beberapa mata pelajaran.</p>', solusi: '<ul><li>Menyusun jadwal belajar rutin di rumah</li><li>Evaluasi mingguan bersama Guru Wali</li></ul>' },
            { tugasKe: '2', label: 'Minat/Karier', topik: 'Konsultasi Minat Bakat & Pilihan Lanjutan', masalah: '<p>Siswa masih mempertimbangkan pilihan jurusan/program studi lanjutan.</p>', solusi: '<p>Pemetaan nilai rapor, minat bakat, dan diskusi bersama orang tua.</p>' },
            { tugasKe: '5', label: 'Kehadiran/Disiplin', topik: 'Pembinaan Kehadiran & Kedisiplinan', masalah: '<p>Tercatat keterlambatan/ketidakhadiran beberapa kali bulan ini.</p>', solusi: '<p>Komitmen datang tepat waktu dan koordinasi berkala dengan orang tua.</p>' },
            { tugasKe: '3', label: '7 Kebiasaan Hebat', topik: 'Pendampingan 7 Kebiasaan Anak Indonesia Hebat', masalah: '<p>Pemantauan rutinitas bangun pagi, beribadah, olahraga, &amp; gemar belajar.</p>', solusi: '<p>Target harian disepakati dan dipantau orang tua di rumah.</p>' },
        ],
        csrf() {
            const m = document.querySelector('meta[name=csrf-token]');
            return m ? m.getAttribute('content') : '';
        },
        openModal(id, nama, kelas) {
            this.siswaId = String(id || '');
            this.siswaNama = nama || (studentMap[this.siswaId]?.nama ?? '');
            this.siswaKelas = kelas || (studentMap[this.siswaId]?.kelas ?? '');
            this.fullPageUrl = baseUrl + '/' + this.siswaId;
            this.tanggal = todayStr;
            this.tugasKe = '1';
            this.programPrioritasId = '';
            this.metode = 'tatap_muka';
            this.statusTindakLanjut = 'selesai';
            this.visibilitasSiswa = true;
            this.topik = '';
            this.flashMsg = '';
            this.modalOpen = true;
            this.$nextTick(() => {
                ['edMasalah', 'edSolusi', 'edCatatan'].forEach((r) => { if (this.$refs[r]) this.$refs[r].innerHTML = ''; });
            });
            this.fetchHistory();
        },
        onSelectStudentChange() {
            const info = studentMap[String(this.siswaId)] || {};
            this.siswaNama = info.nama || '';
            this.siswaKelas = info.kelas || '';
            this.fullPageUrl = baseUrl + '/' + this.siswaId;
            this.fetchHistory();
        },
        async fetchHistory() {
            if (!this.siswaId) return;
            this.loading = true;
            this.items = [];
            try {
                const res = await fetch(baseUrl + '/' + this.siswaId + '/json', {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                const d = await res.json();
                if (d && d.status === 'ok') this.items = d.items || [];
            } catch (_) {}
            this.loading = false;
        },
        fmt(refName, cmd) {
            const el = this.$refs[refName];
            if (!el) return;
            el.focus();
            document.execCommand(cmd, false, null);
        },
        applyTemplate(tpl) {
            if (tpl.tugasKe) this.tugasKe = tpl.tugasKe;
            this.topik = tpl.topik;
            if (this.$refs.edMasalah) this.$refs.edMasalah.innerHTML = tpl.masalah;
            if (this.$refs.edSolusi) this.$refs.edSolusi.innerHTML = tpl.solusi;
        },
        async submitCatatan() {
            if (!this.topik.trim()) {
                this.flashType = 'error';
                this.flashMsg = 'Topik pembahasan wajib diisi.';
                return;
            }
            this.saving = true;
            this.flashMsg = '';
            try {
                const body = new FormData();
                body.append('_token', this.csrf());
                body.append('siswa_id', this.siswaId);
                body.append('tanggal', this.$refs.dateInput ? this.$refs.dateInput.value : this.tanggal);
                body.append('tugas_ke', this.tugasKe);
                body.append('program_prioritas_id', this.programPrioritasId || '');
                body.append('metode', this.metode);
                body.append('status_tindak_lanjut', this.statusTindakLanjut);
                body.append('visibilitas_siswa', this.visibilitasSiswa ? '1' : '0');
                body.append('topik', this.topik.trim());
                body.append('permasalahan', this.$refs.edMasalah ? this.$refs.edMasalah.innerHTML.trim() : '');
                body.append('solusi_tindakan', this.$refs.edSolusi ? this.$refs.edSolusi.innerHTML.trim() : '');
                body.append('catatan', this.$refs.edCatatan ? this.$refs.edCatatan.innerHTML.trim() : '');
                const res = await fetch(storeUrl, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': this.csrf() },
                    body
                });
                const d = await res.json();
                if (!res.ok || d.status !== 'ok') {
                    this.flashType = 'error';
                    this.flashMsg = d.message || 'Gagal menyimpan catatan.';
                } else {
                    if (d.item) this.items.unshift(d.item);
                    this.topik = '';
                    ['edMasalah', 'edSolusi', 'edCatatan'].forEach((r) => { if (this.$refs[r]) this.$refs[r].innerHTML = ''; });
                    this.flashType = 'success';
                    this.flashMsg = d.message || 'Catatan pendampingan berhasil disimpan.';
                }
            } catch (_) {
                this.flashType = 'error';
                this.flashMsg = 'Terjadi kesalahan jaringan.';
            }
            this.saving = false;
        },
        async deleteItem(row) {
            if (!confirm('Arsipkan catatan pendampingan ini?')) return;
            try {
                const body = new FormData();
                body.append('_token', this.csrf());
                const res = await fetch(row.delete_url, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': this.csrf() },
                    body
                });
                if (res.ok) {
                    this.items = this.items.filter(x => x.id !== row.id);
                    this.flashType = 'success';
                    this.flashMsg = 'Catatan pendampingan berhasil diarsipkan.';
                }
            } catch (_) {}
        }
    };
};
</script>
@endsection
