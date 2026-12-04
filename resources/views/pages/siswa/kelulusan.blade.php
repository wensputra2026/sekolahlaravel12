@extends('layouts.app')

@section('content')
@php
    $rawStatus = strtoupper(trim((string) ($kelulusanRecord->status_kelulusan ?? '')));
    if (! in_array($rawStatus, ['LULUS', 'TIDAK LULUS', 'DITUNDA'], true)) {
        $rawStatus = in_array(strtolower((string) ($siswa->status ?? '')), ['tidak lulus', 'ditunda'], true)
            ? strtoupper((string) $siswa->status)
            : 'LULUS';
    }
    $statusKelulusan = $rawStatus;
    $isLulus = $statusKelulusan === 'LULUS';
    $isDitunda = $statusKelulusan === 'DITUNDA';
    $catatanPersonal = trim((string) ($kelulusanRecord->catatan ?? ''));
    $alreadyCheckedAt = ! empty($kelulusanRecord->checked_at)
        ? format_tanggal_indo($kelulusanRecord->checked_at, true)
        : null;
    $avatarUrl = person_avatar($siswa->foto ?? null, $siswa->jk ?? $siswa->jenis_kelamin ?? null, 'siswa');
    $activeYearObj = \Illuminate\Support\Facades\DB::table('school_years')->where('status', 'Active')->first();
    $taLabel = $activeYearObj->year ?? date('Y') . '/' . (date('Y') + 1);
@endphp

<div class="space-y-6" x-data="{
    opened: false,
    logged: false,
    checkedAtLabel: @js($alreadyCheckedAt),
    locked: {{ !empty($isCountdownLocked) ? 'true' : 'false' }},
    targetIso: @js($openAtIso ?? null),
    serverNowIso: @js($serverNowIso ?? null),
    clockOffsetMs: 0,
    days: '00',
    hours: '00',
    minutes: '00',
    seconds: '00',
    timer: null,
    init() {
        if (this.serverNowIso) {
            this.clockOffsetMs = new Date(this.serverNowIso).getTime() - Date.now();
        }
        if (this.locked && this.targetIso) {
            this.tick();
            this.timer = setInterval(() => this.tick(), 1000);
        }
    },
    tick() {
        const nowServer = Date.now() + this.clockOffsetMs;
        const diff = new Date(this.targetIso).getTime() - nowServer;
        if (diff <= 0) {
            this.locked = false;
            this.days = '00';
            this.hours = '00';
            this.minutes = '00';
            this.seconds = '00';
            if (this.timer) clearInterval(this.timer);
            return;
        }
        const pad = (n) => String(Math.floor(n)).padStart(2, '0');
        this.days = pad(diff / 86400000);
        this.hours = pad((diff % 86400000) / 3600000);
        this.minutes = pad((diff % 3600000) / 60000);
        this.seconds = pad((diff % 60000) / 1000);
    },
    openEnvelope() {
        if (this.locked) return;
        this.opened = true;
        if (!this.logged) {
            this.logged = true;
            fetch('{{ route('siswa.kelulusan.cek') }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(r => r.ok ? r.json() : null)
            .then(d => {
                if (d && d.ok && d.checked_at) {
                    this.checkedAtLabel = d.checked_at;
                }
            })
            .catch(() => {});
        }
        if ({{ $isLulus ? 'true' : 'false' }}) {
            this.fireConfetti();
        }
    },
    fireConfetti() {
        const launch = () => {
            if (typeof window.confetti === 'function') {
                window.confetti({
                    particleCount: 140,
                    spread: 75,
                    origin: { y: 0.6 },
                    colors: ['#465fff', '#10b981', '#f59e0b', '#ec4899', '#8b5cf6']
                });
            }
        };
        if (typeof window.confetti === 'function') {
            launch();
        } else {
            const s = document.createElement('script');
            s.src = 'https://cdn.jsdelivr.net/npm/canvas-confetti@1.5.1/dist/confetti.browser.min.js';
            s.onload = launch;
            document.head.appendChild(s);
        }
    }
}">
    <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                Pengumuman resmi kelulusan peserta didik Kelas XII {{ $school->nama_sekolah ?? 'SMA Negeri Benlutu' }}.
            </p>
        </div>
        <div x-show="opened && !locked" x-cloak class="flex flex-wrap items-center gap-2">
            <button type="button" @click="opened = false"
                class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 cursor-pointer">
                Tutup Amplop
            </button>
            <button type="button" onclick="window.print()"
                class="inline-flex min-h-11 items-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 transition cursor-pointer">
                Cetak Pengumuman
            </button>
        </div>
    </div>

    @if(session('error'))
        <div class="rounded-xl border border-warning-200 bg-warning-50/80 p-4 text-xs sm:text-sm font-medium text-warning-900 dark:border-warning-500/30 dark:bg-warning-500/10 dark:text-warning-200 print:hidden">
            {{ session('error') }}
        </div>
    @endif

    {{-- Tahap 0: Countdown jika sebelum jadwal buka --}}
    <div x-show="locked" x-cloak class="flex flex-col items-center justify-center rounded-2xl border border-gray-200 bg-white px-6 py-12 text-center shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] print:hidden">
        <span class="inline-flex items-center rounded-full bg-brand-50 px-3.5 py-1 text-[11px] font-bold uppercase tracking-widest text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
            Menuju Pengumuman Resmi
        </span>
        <h3 class="mt-3 text-2xl font-extrabold text-gray-900 dark:text-white">Pengumuman Kelulusan Belum Dibuka</h3>
        <p class="mt-1.5 max-w-md text-xs sm:text-sm text-gray-500 dark:text-gray-400">
            Amplop kelulusan Kelas XII TP {{ $taLabel }} akan terbuka otomatis pada
            <strong class="text-gray-800 dark:text-white">{{ $openAtFormatted ?? '-' }} WITA</strong>.
        </p>

        <div class="mt-7 grid grid-cols-4 gap-3 sm:gap-4 w-full max-w-md">
            <div class="rounded-2xl border border-gray-200 bg-gray-50/80 py-4 dark:border-gray-700 dark:bg-gray-800">
                <div class="text-2xl sm:text-3xl font-black text-brand-600 dark:text-brand-400 font-mono" x-text="days">00</div>
                <div class="mt-1 text-[10px] font-bold uppercase tracking-wider text-gray-500">Hari</div>
            </div>
            <div class="rounded-2xl border border-gray-200 bg-gray-50/80 py-4 dark:border-gray-700 dark:bg-gray-800">
                <div class="text-2xl sm:text-3xl font-black text-brand-600 dark:text-brand-400 font-mono" x-text="hours">00</div>
                <div class="mt-1 text-[10px] font-bold uppercase tracking-wider text-gray-500">Jam</div>
            </div>
            <div class="rounded-2xl border border-gray-200 bg-gray-50/80 py-4 dark:border-gray-700 dark:bg-gray-800">
                <div class="text-2xl sm:text-3xl font-black text-brand-600 dark:text-brand-400 font-mono" x-text="minutes">00</div>
                <div class="mt-1 text-[10px] font-bold uppercase tracking-wider text-gray-500">Menit</div>
            </div>
            <div class="rounded-2xl border border-gray-200 bg-gray-50/80 py-4 dark:border-gray-700 dark:bg-gray-800">
                <div class="text-2xl sm:text-3xl font-black text-brand-600 dark:text-brand-400 font-mono" x-text="seconds">00</div>
                <div class="mt-1 text-[10px] font-bold uppercase tracking-wider text-gray-500">Detik</div>
            </div>
        </div>
    </div>

    {{-- Tahap 1: Amplop Tersegel --}}
    <div x-show="!locked && !opened" class="flex flex-col items-center justify-center rounded-2xl border border-gray-200 bg-white px-6 py-12 text-center shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] print:hidden">
        <span class="inline-flex items-center rounded-full bg-warning-50 px-3.5 py-1 text-[11px] font-bold uppercase tracking-widest text-warning-700 dark:bg-warning-500/15 dark:text-warning-300">
            Hasil Tersegel
        </span>
        <h3 class="mt-3 text-2xl font-extrabold text-gray-900 dark:text-white">Pengumuman Kelulusan Kelas XII</h3>
        <p class="mt-1.5 max-w-md text-xs sm:text-sm text-gray-500 dark:text-gray-400">
            Ketuk amplop atau tombol di bawah untuk membuka hasil kelulusan Anda secara resmi.
        </p>

        <div @click="openEnvelope()"
             class="mt-8 w-full max-w-sm cursor-pointer overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-lg transition hover:-translate-y-1 hover:shadow-xl dark:border-gray-700 dark:bg-gray-900">
            <div class="flex flex-col items-center justify-center bg-gradient-to-br from-brand-500 to-brand-700 px-6 py-10 text-white">
                <svg class="size-16 opacity-90" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 9v.906a2.25 2.25 0 0 1-1.183 1.981l-6.478 3.488M2.25 9v.906a2.25 2.25 0 0 0 1.183 1.981l6.478 3.488m8.839 2.51-4.66-2.51m0 0-1.023-.55a2.25 2.25 0 0 0-2.134 0l-1.022.55m0 0-4.661 2.51m16.5 1.615a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V8.844a2.25 2.25 0 0 1 1.183-1.981l7.5-4.039a2.25 2.25 0 0 1 2.134 0l7.5 4.039a2.25 2.25 0 0 1 1.183 1.98V19.5Z" />
                </svg>
                <span class="mt-3 text-xs font-bold uppercase tracking-widest text-white/90">Dokumen Rahasia</span>
            </div>
            <div class="p-5">
                <p class="text-sm font-bold text-gray-900 dark:text-white">{{ $siswa->nama ?? '-' }}</p>
                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                    {{ $kelas->nama ?? $siswa->rombel_saat_ini ?? 'Kelas XII' }} &bull; TP {{ $taLabel }}
                </p>
            </div>
        </div>

        <button type="button" @click="openEnvelope()"
            class="mt-7 inline-flex min-h-11 items-center gap-2 rounded-full bg-brand-500 px-8 py-3 text-sm font-bold text-white shadow-theme-md transition hover:bg-brand-600 cursor-pointer">
            <span>BUKA AMPLOP</span>
            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5V6.75a4.5 4.5 0 1 1 9 0v3.75M3.75 21.75h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H3.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
            </svg>
        </button>

        <p x-show="checkedAtLabel" x-cloak class="mt-4 text-[11px] text-gray-400">
            Tercatat pertama kali dibuka pada <span class="font-semibold text-gray-600 dark:text-gray-300" x-text="checkedAtLabel"></span>
        </p>
    </div>

    {{-- Tahap 2: Hasil Kelulusan --}}
    <div x-show="!locked && opened" x-cloak
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         class="w-full overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">

        {{-- Banner Status --}}
        <div class="px-6 py-8 text-center {{ $isLulus ? 'bg-success-50/80 dark:bg-success-500/10' : ($isDitunda ? 'bg-warning-50/80 dark:bg-warning-500/10' : 'bg-error-50/80 dark:bg-error-500/10') }}">
            <p class="text-[11px] font-bold uppercase tracking-widest text-gray-500 dark:text-gray-400">
                Pengumuman Resmi &bull; {{ $school->nama_sekolah ?? 'SMA Negeri Benlutu' }}
            </p>
            <h3 class="mt-2 text-4xl sm:text-5xl font-black tracking-wider {{ $isLulus ? 'text-success-600 dark:text-success-400' : ($isDitunda ? 'text-warning-600 dark:text-warning-400' : 'text-error-600 dark:text-error-400') }}">
                {{ $statusKelulusan }}
            </h3>
            @if(!empty($nomorSk))
                <p class="mt-2 text-xs font-semibold text-gray-600 dark:text-gray-300">SK No: {{ $nomorSk }}</p>
            @endif
            <p class="mx-auto mt-3 max-w-2xl text-sm text-gray-700 dark:text-gray-200">
                @if($catatanPersonal !== '')
                    {{ $catatanPersonal }}
                @elseif($isLulus)
                    {{ $pesanKelulusan }}
                @elseif($isDitunda)
                    Penetapan kelulusan Anda masih ditunda. Silakan menghubungi Wali Kelas atau Tata Usaha sekolah untuk informasi lebih lanjut.
                @else
                    Berdasarkan hasil rapat dewan guru, Anda dinyatakan belum memenuhi kriteria kelulusan. Silakan berkoordinasi dengan pihak sekolah.
                @endif
            </p>
        </div>

        <div class="p-6 sm:p-8 space-y-6">
            {{-- Biodata --}}
            <div class="flex flex-col sm:flex-row items-center sm:items-start gap-6">
                <img src="{{ $avatarUrl }}" alt="{{ $siswa->nama ?? 'Siswa' }}"
                     class="size-24 rounded-2xl border-2 border-gray-100 object-cover shadow-theme-xs dark:border-gray-700 shrink-0">
                <div class="grid flex-1 w-full grid-cols-1 sm:grid-cols-2 gap-4 text-xs sm:text-sm">
                    <div class="border-b border-gray-100 pb-2 dark:border-gray-800">
                        <span class="text-[11px] font-semibold uppercase text-gray-400">Nama Lengkap</span>
                        <strong class="mt-0.5 block font-bold text-gray-900 dark:text-white">{{ $siswa->nama ?? '-' }}</strong>
                    </div>
                    <div class="border-b border-gray-100 pb-2 dark:border-gray-800">
                        <span class="text-[11px] font-semibold uppercase text-gray-400">NISN / NIPD</span>
                        <strong class="mt-0.5 block font-mono text-gray-900 dark:text-white">{{ $siswa->nisn ?? '-' }} / {{ $siswa->nipd ?? '-' }}</strong>
                    </div>
                    <div class="border-b border-gray-100 pb-2 dark:border-gray-800">
                        <span class="text-[11px] font-semibold uppercase text-gray-400">Kelas / Rombel</span>
                        <strong class="mt-0.5 block text-brand-600 dark:text-brand-400">{{ $kelas->nama ?? $siswa->rombel_saat_ini ?? 'Kelas XII' }}</strong>
                    </div>
                    <div class="border-b border-gray-100 pb-2 dark:border-gray-800">
                        <span class="text-[11px] font-semibold uppercase text-gray-400">Tempat, Tanggal Lahir</span>
                        <strong class="mt-0.5 block text-gray-900 dark:text-white">
                            {{ ($siswa->tempat_lahir ?? '') ? $siswa->tempat_lahir . ', ' : '' }}{{ !empty($siswa->tanggal_lahir) ? format_tanggal_indo($siswa->tanggal_lahir) : '-' }}
                        </strong>
                    </div>
                </div>
            </div>

            {{-- Info Dokumen --}}
            <div class="rounded-xl border-s-4 border-warning-500 bg-warning-50/60 p-4 text-xs text-gray-700 dark:bg-warning-500/10 dark:text-gray-200">
                <p class="font-bold text-gray-900 dark:text-white">Keterangan Dokumen</p>
                <p class="mt-1">Surat Keterangan Lulus (SKL) dan ijazah fisik mengikuti jadwal pengambilan resmi di Tata Usaha {{ $school->nama_sekolah ?? 'sekolah' }}.</p>
                <p x-show="checkedAtLabel" x-cloak class="mt-1.5 text-[11px] text-gray-500 dark:text-gray-400">
                    Status pengecekan Anda telah tercatat oleh sistem pada <strong x-text="checkedAtLabel"></strong>.
                </p>
            </div>

            {{-- Tombol Aksi --}}
            <div class="flex flex-wrap items-center justify-center gap-3 pt-2 print:hidden">
                @if($isLulus && !empty($sklEnabled))
                    <a href="{{ route('siswa.skl') }}" class="inline-flex min-h-11 items-center gap-2 rounded-full bg-brand-500 px-6 py-2.5 text-xs font-bold text-white shadow-theme-xs hover:bg-brand-600 transition no-underline">
                        <x-svg.file class="size-4" />
                        <span>{{ !empty($hasSklPdf) ? 'Lihat SKL PDF (e-Rapor)' : 'Lihat SKL Digital' }}</span>
                    </a>
                    @if(!empty($hasSklPdf) && !empty($sklDownloadUrl))
                        <a href="{{ $sklDownloadUrl }}" class="inline-flex min-h-11 items-center gap-2 rounded-full bg-success-600 px-6 py-2.5 text-xs font-bold text-white shadow-theme-xs hover:bg-success-700 transition no-underline">
                            <x-svg.download class="size-4" />
                            <span>Unduh SKL PDF</span>
                        </a>
                    @endif
                @endif
                @if($isLulus && !empty($eIjazahEnabled))
                    <a href="{{ route('siswa.e_ijazah') }}" class="inline-flex min-h-11 items-center gap-2 rounded-full bg-success-600 px-6 py-2.5 text-xs font-bold text-white shadow-theme-xs hover:bg-success-700 transition no-underline">
                        <x-svg.graduation-cap class="size-4" />
                        <span>Lihat E-Ijazah</span>
                    </a>
                @endif
                <button type="button" onclick="window.print()" class="inline-flex min-h-11 items-center gap-2 rounded-full border border-gray-200 bg-white px-6 py-2.5 text-xs font-bold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 cursor-pointer">
                    <span>Cetak Bukti Pengumuman</span>
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
