@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Bimbingan Guru Wali &amp; BK</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Pantauan resmi pendampingan Guru Wali, catatan tata tertib/poin, layanan konseling, dan kunjungan rumah untuk Siswa &amp; Orang Tua.
            </p>
        </div>
        <a href="{{ url('/chat') }}"
           class="inline-flex h-10 items-center gap-2 rounded-xl bg-brand-600 px-4 text-xs font-bold text-white hover:bg-brand-700 shadow-theme-xs transition">
            <x-svg.chat class="size-4" />
            <span>Chat Guru Wali</span>
        </a>
    </div>

    <!-- 4 Ringkasan KPI -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ route('siswa.bimbingan', ['tab' => 'guru_wali']) }}" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs hover:border-brand-400 dark:border-gray-800 dark:bg-white/[0.03] transition">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-600 dark:text-brand-400">Catatan Guru Wali</p>
            <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ $catatanWali->count() }}</p>
            <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400 truncate">{{ $guruWali->nama ?? 'Belum ditetapkan' }}</p>
        </a>
        <a href="{{ route('siswa.bimbingan', ['tab' => 'bk']) }}" class="rounded-2xl border {{ $totalPoin > 0 ? 'border-warning-200 bg-warning-50/40 dark:border-warning-500/25 dark:bg-warning-500/10' : 'border-success-200 bg-success-50/40 dark:border-success-500/25 dark:bg-success-500/10' }} p-4 shadow-theme-xs transition">
            <p class="text-[11px] font-semibold uppercase tracking-wider {{ $totalPoin > 0 ? 'text-warning-700 dark:text-warning-300' : 'text-success-700 dark:text-success-300' }}">Total Poin Pelanggaran</p>
            <p class="mt-1 text-2xl font-bold {{ $totalPoin > 0 ? 'text-warning-700 dark:text-warning-300' : 'text-success-700 dark:text-success-300' }}">{{ $totalPoin }}</p>
            <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">{{ $pelanggaran->count() }} catatan tata tertib</p>
        </a>
        <a href="{{ route('siswa.bimbingan', ['tab' => 'bk']) }}" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs hover:border-brand-400 dark:border-gray-800 dark:bg-white/[0.03] transition">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-blue-light-600 dark:text-blue-light-400">Layanan Konseling BK</p>
            <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ $konseling->count() }}</p>
            <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">Sesi bimbingan tercatat</p>
        </a>
        <a href="{{ route('siswa.bimbingan', ['tab' => 'bk']) }}" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs hover:border-brand-400 dark:border-gray-800 dark:bg-white/[0.03] transition">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Home Visit (BK)</p>
            <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ $homeVisits->count() }}</p>
            <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">Kunjungan rumah</p>
        </a>
    </div>

    <!-- Switcher Tab -->
    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="flex flex-wrap items-center gap-2 border-b border-gray-100 px-5 py-3.5 dark:border-gray-800">
            <a href="{{ route('siswa.bimbingan', ['tab' => 'guru_wali']) }}"
               class="px-4 py-2 rounded-xl text-xs font-bold transition {{ $tab === 'guru_wali' ? 'bg-brand-600 text-white shadow-theme-xs' : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300' }}">
                Pendampingan Guru Wali ({{ $catatanWali->count() }})
            </a>
            <a href="{{ route('siswa.bimbingan', ['tab' => 'bk']) }}"
               class="px-4 py-2 rounded-xl text-xs font-bold transition {{ $tab === 'bk' ? 'bg-brand-600 text-white shadow-theme-xs' : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300' }}">
                BK: Pelanggaran &amp; Konseling ({{ $pelanggaran->count() + $konseling->count() }})
            </a>
        </div>

        @if($tab === 'guru_wali')
            <div class="p-5 space-y-5">
                <!-- Kartu Guru Wali -->
                <div class="rounded-2xl border border-brand-200 bg-brand-50/40 p-4 dark:border-brand-500/20 dark:bg-brand-500/10 flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-3.5">
                        @php
                            $gwFoto = $guruWali && !empty($guruWali->foto) ? upload_url($guruWali->foto, 'gtk') : person_avatar(null, null, 'gtk');
                        @endphp
                        <img src="{{ $gwFoto }}" alt="{{ $guruWali->nama ?? 'Guru Wali' }}"
                             class="size-14 rounded-2xl object-cover border-2 border-white dark:border-gray-800 shadow-theme-xs shrink-0">
                        <div>
                            <span class="inline-flex rounded-full bg-brand-600 px-2.5 py-0.5 text-[10px] font-bold uppercase text-white">Guru Wali Pendamping Anda</span>
                            <h3 class="mt-1 text-base font-bold text-gray-900 dark:text-white">{{ $guruWali->nama ?? 'Belum ditetapkan' }}</h3>
                            <p class="text-xs text-gray-600 dark:text-gray-300">
                                NIP/NUPTK: {{ ($guruWali->nip ?? null) ?: (($guruWali->nuptk ?? null) ?: '-') }}
                                @if(!empty($guruWali->no_hp))
                                    &bull; HP/WA: {{ $guruWali->no_hp }}
                                @endif
                            </p>
                        </div>
                    </div>
                    <a href="{{ url('/chat') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-white px-3.5 py-2 text-xs font-bold text-brand-700 border border-brand-200 hover:bg-brand-50 dark:bg-gray-900 dark:text-brand-300 dark:border-brand-500/30">
                        <x-svg.chat class="size-4" />
                        <span>Buka Grup / Chat Guru Wali</span>
                    </a>
                </div>

                <!-- Daftar Catatan Pendampingan -->
                <div>
                    <h4 class="text-sm font-bold text-gray-800 dark:text-white mb-3">Riwayat Catatan &amp; Arahan Guru Wali</h4>
                    @forelse($catatanWali as $c)
                        <div class="mb-3 rounded-2xl border border-gray-200 bg-white p-4 shadow-2xs dark:border-gray-800 dark:bg-gray-900/50 space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-2 dark:border-gray-800">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-bold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">Tugas #{{ $c->tugas_ke ?? 1 }}</span>
                                    @if(!empty($c->nama_program_prioritas))
                                        <span class="rounded-full bg-success-50 px-2 py-0.5 text-[10px] font-semibold text-success-700 dark:bg-success-500/15 dark:text-success-300">{{ $c->nama_program_prioritas }}</span>
                                    @endif
                                    <div class="font-bold text-sm text-gray-900 dark:text-white">{{ $c->topik }}</div>
                                </div>
                                <div class="flex items-center gap-2 text-[11px] text-gray-500 dark:text-gray-400">
                                    <span class="rounded-lg bg-brand-50 px-2 py-0.5 font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">{{ format_tanggal_indo($c->tanggal) }}</span>
                                    @if(!empty($c->nama_guru_wali))
                                        <span>oleh {{ $c->nama_guru_wali }}</span>
                                    @endif
                                </div>
                            </div>
                            @if(!empty($c->permasalahan))
                                <div class="text-xs">
                                    <span class="font-bold text-gray-700 dark:text-gray-200">Pembahasan / Kondisi:</span>
                                    <div class="mt-0.5 text-gray-600 dark:text-gray-300 leading-relaxed">{!! render_rich_note($c->permasalahan) !!}</div>
                                </div>
                            @endif
                            @if(!empty($c->solusi_tindakan))
                                <div class="rounded-xl border border-success-200 bg-success-50/60 p-3 text-xs dark:border-success-500/20 dark:bg-success-500/10">
                                    <span class="font-bold text-success-800 dark:text-success-300">Arahan / Solusi Tindak Lanjut:</span>
                                    <div class="mt-0.5 text-success-900 dark:text-success-200 leading-relaxed">{!! render_rich_note($c->solusi_tindakan) !!}</div>
                                </div>
                            @endif
                            @if(!empty($c->catatan))
                                <div class="text-xs text-gray-600 dark:text-gray-400">
                                    <span class="font-semibold">Catatan Tambahan:</span> {!! render_rich_note($c->catatan) !!}
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="rounded-2xl border border-dashed border-gray-200 p-8 text-center text-xs text-gray-500 dark:border-gray-800 dark:text-gray-400">
                            Belum ada catatan pendampingan tertulis dari Guru Wali. Anda dapat menghubungi Guru Wali kapan saja melalui menu <strong>Pesan / Chat</strong>.
                        </div>
                    @endforelse
                </div>
            </div>
        @else
            <div class="p-5 space-y-6">
                <!-- 1. Catatan Pelanggaran & Poin Tata Tertib -->
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                        <h4 class="text-sm font-bold text-gray-800 dark:text-white">Catatan Pelanggaran &amp; Poin Tata Tertib</h4>
                        <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold {{ $totalPoin > 0 ? 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-300' : 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-300' }}">
                            Total Poin: {{ $totalPoin }}
                        </span>
                    </div>
                    @if($pelanggaran->isEmpty())
                        <div class="rounded-2xl border border-success-200 bg-success-50/60 p-5 text-center text-xs text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">
                            Bagus! Tidak ada catatan pelanggaran tata tertib. Pertahankan kedisiplinan Anda!
                        </div>
                    @else
                        <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-800">
                            <table class="w-full text-start text-xs">
                                <thead class="bg-gray-50 text-[11px] font-bold uppercase text-gray-500 dark:bg-gray-900/50 dark:text-gray-400 border-b border-gray-100 dark:border-gray-800">
                                    <tr>
                                        <th class="px-4 py-2.5 text-start">Tanggal</th>
                                        <th class="px-4 py-2.5 text-start">Jenis Pelanggaran &amp; Keterangan</th>
                                        <th class="px-3 py-2.5 text-center">Poin</th>
                                        <th class="px-4 py-2.5 text-start">Tindakan / Pembinaan</th>
                                        <th class="px-3 py-2.5 text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                    @foreach($pelanggaran as $p)
                                        <tr>
                                            <td class="px-4 py-2.5 whitespace-nowrap font-medium text-gray-700 dark:text-gray-300">{{ format_tanggal_indo($p->tanggal) }}</td>
                                            <td class="px-4 py-2.5">
                                                <div class="font-bold text-gray-900 dark:text-white">{{ $p->jenis_pelanggaran }}</div>
                                                @if(!empty($p->keterangan))
                                                    <div class="text-[11px] text-gray-500 dark:text-gray-400">{{ $p->keterangan }}</div>
                                                @endif
                                            </td>
                                            <td class="px-3 py-2.5 text-center">
                                                <span class="inline-flex rounded-full bg-error-50 px-2.5 py-0.5 text-[11px] font-bold text-error-700 dark:bg-error-500/15 dark:text-error-300">+{{ (int) $p->poin }}</span>
                                            </td>
                                            <td class="px-4 py-2.5 text-gray-600 dark:text-gray-300">{{ $p->penanganan ?: '-' }}</td>
                                            <td class="px-3 py-2.5 text-center">
                                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ ($p->status ?? '') === 'Selesai' ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-300' : 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-300' }}">
                                                    {{ $p->status ?: 'Proses' }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                <!-- 2. Riwayat Layanan Konseling BK -->
                <div>
                    <h4 class="text-sm font-bold text-gray-800 dark:text-white mb-3">Riwayat Layanan Konseling BK</h4>
                    @forelse($konseling as $k)
                        <div class="mb-3 rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900/50 space-y-1.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="inline-flex rounded-full bg-blue-light-50 px-2.5 py-0.5 text-[11px] font-bold text-blue-light-700 dark:bg-blue-light-500/15 dark:text-blue-light-300">{{ $k->jenis_layanan ?: 'Konseling' }}</span>
                                <span class="text-[11px] text-gray-500 dark:text-gray-400">{{ format_tanggal_indo($k->tanggal) }} {{ !empty($k->nama_konselor) ? '• Konselor: ' . $k->nama_konselor : '' }}</span>
                            </div>
                            <p class="text-xs text-gray-800 dark:text-white/90"><strong>Topik / Pembahasan:</strong> {{ $k->permasalahan }}</p>
                            @if(!empty($k->hasil))
                                <p class="text-xs text-success-700 dark:text-success-300"><strong>Hasil / Solusi:</strong> {{ $k->hasil }}</p>
                            @endif
                        </div>
                    @empty
                        <div class="rounded-2xl border border-dashed border-gray-200 p-6 text-center text-xs text-gray-400 dark:border-gray-800">
                            Belum ada riwayat layanan konseling BK.
                        </div>
                    @endforelse
                </div>

                <!-- 3. Riwayat Home Visit (jika ada) -->
                @if($homeVisits->isNotEmpty())
                    <div>
                        <h4 class="text-sm font-bold text-gray-800 dark:text-white mb-3">Riwayat Kunjungan Rumah (Home Visit)</h4>
                        @foreach($homeVisits as $hv)
                            <div class="mb-2.5 rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900/50 text-xs space-y-1">
                                <div class="flex justify-between gap-2">
                                    <strong class="text-gray-900 dark:text-white">{{ format_tanggal_indo($hv->tanggal) }}</strong>
                                    <span class="text-gray-500">Petugas: {{ $hv->petugas ?: '-' }}</span>
                                </div>
                                <p class="text-gray-700 dark:text-gray-300"><strong>Tujuan:</strong> {{ $hv->alasan ?: '-' }}</p>
                                @if(!empty($hv->hasil))
                                    <p class="text-success-700 dark:text-success-300"><strong>Hasil:</strong> {{ $hv->hasil }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection
