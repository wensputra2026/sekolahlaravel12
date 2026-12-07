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

    {{-- REST API Pull Panel: BENLUTU DATA CENTER (?mode=full) --}}
    <div class="rounded-2xl border border-blue-200 bg-white p-6 dark:border-blue-500/30 dark:bg-white/[0.03]">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-gray-100 pb-4 dark:border-gray-800">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-white">Tarik Data Otomatis dari BENLUTU DATA CENTER (REST API v1)</h3>
                    <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">Mode Lengkap (?mode=full)</span>
                </div>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    Menarik data resmi Dapodik terpusat (Profil Sekolah, GTK + F-PTK, Rombel, Siswa Aktif, Alumni, &amp; Sarpras) secara <strong>non-destructive upsert</strong> — tidak pernah menghapus data lama, foto, dokumen PDF, password akun, atau pengaturan CMS.
                </p>
            </div>
            @if(!empty($bdcConfig['last_sync_at']))
                <div class="text-right text-xs text-gray-500 dark:text-gray-400">
                    <div>Sinkron API terakhir:</div>
                    <div class="font-semibold text-gray-800 dark:text-gray-200">{{ $bdcConfig['last_sync_at'] }}</div>
                </div>
            @endif
        </div>

        @php
            $activeReport = !empty($bdcReport)
                ? array_merge($bdcReport, ['is_persisted' => false])
                : (!empty($bdcConfig['last_sync_summary']['entities'])
                    ? array_merge($bdcConfig['last_sync_summary'], ['is_persisted' => true])
                    : null);
        @endphp

        @if(!empty($activeReport))
            @php
                $isDry = !empty($activeReport['dry_run']);
                $hasErr = !empty($activeReport['errors']);
                $isPersisted = !empty($activeReport['is_persisted']);
                $repTotals = $activeReport['totals'] ?? [];
                $boxClass = $hasErr
                    ? 'border-red-200 bg-red-50/40 dark:border-red-500/30 dark:bg-red-500/10'
                    : ($isDry
                        ? 'border-amber-200 bg-amber-50/50 dark:border-amber-500/30 dark:bg-amber-500/10'
                        : 'border-emerald-200 bg-emerald-50/40 dark:border-emerald-500/30 dark:bg-emerald-500/10');
                $headClass = $hasErr
                    ? 'text-red-900 dark:text-red-200'
                    : ($isDry ? 'text-amber-900 dark:text-amber-200' : 'text-emerald-900 dark:text-emerald-200');
            @endphp
            <div class="mt-4 overflow-hidden rounded-xl border {{ $boxClass }}">
                <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 text-xs font-semibold {{ $headClass }}">
                    <div class="flex flex-wrap items-center gap-2">
                        <span>
                            @if($isDry)
                                Laporan Simulasi Preview (Belum Disimpan ke Database)
                            @elseif($isPersisted)
                                Laporan Lengkap Sinkronisasi Terakhir
                            @else
                                Laporan Lengkap Tarik Data BENLUTU DATA CENTER
                            @endif
                        </span>
                        <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $hasErr ? 'bg-red-600 text-white' : ($isDry ? 'bg-amber-500 text-white' : 'bg-emerald-600 text-white') }}">
                            {{ $hasErr ? 'ADA CATATAN ERROR' : ($isDry ? 'PREVIEW' : 'BERHASIL') }}
                        </span>
                        <span class="font-normal opacity-80">&bull; TA {{ $activeReport['school_year'] ?? '-' }}</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-3 text-[11px] font-normal opacity-90">
                        @if(!empty($activeReport['finished_at']))
                            <span>Selesai: <strong>{{ $activeReport['finished_at'] }}</strong></span>
                        @endif
                        @if(isset($activeReport['duration_seconds']) && (float) $activeReport['duration_seconds'] > 0)
                            <span>Durasi: <strong>{{ number_format((float) $activeReport['duration_seconds'], 2) }} detik</strong></span>
                        @endif
                    </div>
                </div>

                {{-- 5 KPI Ringkasan Laporan --}}
                <div class="grid grid-cols-2 gap-2 border-t border-gray-100 bg-white/80 px-4 py-3 sm:grid-cols-5 dark:border-gray-800 dark:bg-gray-900/40">
                    <div class="rounded-lg border border-gray-100 bg-white px-3 py-2 text-center dark:border-gray-800 dark:bg-gray-900/70">
                        <div class="text-[10px] font-semibold uppercase tracking-wide text-gray-400">Total Diambil</div>
                        <div class="mt-0.5 text-base font-bold text-gray-900 dark:text-white">{{ number_format($repTotals['fetched'] ?? 0) }}</div>
                    </div>
                    <div class="rounded-lg border border-emerald-100 bg-emerald-50/40 px-3 py-2 text-center dark:border-emerald-500/20 dark:bg-emerald-500/10">
                        <div class="text-[10px] font-semibold uppercase tracking-wide text-emerald-600 dark:text-emerald-300">Data Baru</div>
                        <div class="mt-0.5 text-base font-bold text-emerald-700 dark:text-emerald-300">{{ number_format($repTotals['created'] ?? 0) }}</div>
                    </div>
                    <div class="rounded-lg border border-blue-100 bg-blue-50/40 px-3 py-2 text-center dark:border-blue-500/20 dark:bg-blue-500/10">
                        <div class="text-[10px] font-semibold uppercase tracking-wide text-blue-600 dark:text-blue-300">Diperbarui</div>
                        <div class="mt-0.5 text-base font-bold text-blue-700 dark:text-blue-300">{{ number_format($repTotals['updated'] ?? 0) }}</div>
                    </div>
                    <div class="rounded-lg border border-gray-100 bg-gray-50/60 px-3 py-2 text-center dark:border-gray-800 dark:bg-gray-800/40">
                        <div class="text-[10px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Tetap (Sama)</div>
                        <div class="mt-0.5 text-base font-bold text-gray-700 dark:text-gray-200">{{ number_format($repTotals['unchanged'] ?? 0) }}</div>
                    </div>
                    <div class="rounded-lg border border-gray-100 bg-gray-50/60 px-3 py-2 text-center dark:border-gray-800 dark:bg-gray-800/40 col-span-2 sm:col-span-1">
                        <div class="text-[10px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Dilewati</div>
                        <div class="mt-0.5 text-base font-bold text-gray-600 dark:text-gray-300">{{ number_format($repTotals['skipped'] ?? 0) }}</div>
                    </div>
                </div>

                {{-- Tabel Rincian Per Entitas --}}
                <div class="overflow-x-auto bg-white dark:bg-gray-900/60">
                    <table class="w-full text-xs">
                        <thead class="border-y border-gray-100 bg-gray-50 text-gray-500 dark:border-gray-800 dark:bg-gray-800/50 dark:text-gray-400">
                            <tr>
                                <th class="px-4 py-2.5 text-left">Entitas Data</th>
                                <th class="px-3 py-2.5 text-center">Diambil</th>
                                <th class="px-3 py-2.5 text-center">Baru</th>
                                <th class="px-3 py-2.5 text-center">Diperbarui</th>
                                <th class="px-3 py-2.5 text-center">Tetap</th>
                                <th class="px-3 py-2.5 text-center">Dilewati</th>
                                <th class="px-4 py-2.5 text-left">Status &amp; Rincian</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach(($activeReport['entities'] ?? []) as $entKey => $st)
                                <tr class="hover:bg-gray-50/60 dark:hover:bg-white/[0.02]">
                                    <td class="px-4 py-2.5 font-semibold text-gray-800 dark:text-gray-200">{{ $st['label'] ?? strtoupper($entKey) }}</td>
                                    <td class="px-3 py-2.5 text-center font-medium">{{ number_format($st['fetched'] ?? 0) }}</td>
                                    <td class="px-3 py-2.5 text-center font-semibold text-emerald-700 dark:text-emerald-400">{{ number_format($st['created'] ?? 0) }}</td>
                                    <td class="px-3 py-2.5 text-center font-semibold text-blue-700 dark:text-blue-400">{{ number_format($st['updated'] ?? 0) }}</td>
                                    <td class="px-3 py-2.5 text-center text-gray-500">{{ number_format($st['unchanged'] ?? 0) }}</td>
                                    <td class="px-3 py-2.5 text-center text-gray-400">{{ number_format($st['skipped'] ?? 0) }}</td>
                                    <td class="px-4 py-2.5 {{ !empty($st['error']) ? 'font-medium text-red-600' : 'text-gray-600 dark:text-gray-300' }}">
                                        @if(!empty($st['error']))
                                            {{ $st['error'] }}
                                        @else
                                            <span class="inline-flex items-center gap-1.5">
                                                <span class="inline-block size-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                                                <span>{{ $st['note'] ?? 'Berhasil disinkronkan' }}</span>
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if(!empty($activeReport['errors']))
                    <div class="border-t border-red-200 bg-red-50 px-4 py-2.5 text-xs text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-300">
                        <strong>Catatan Error:</strong> {{ implode(' | ', $activeReport['errors']) }}
                    </div>
                @endif
            </div>
        @endif

        <div class="mt-5 grid grid-cols-1 gap-6 lg:grid-cols-2">
            {{-- Connection Config --}}
            <form action="{{ route('admin.utility.dapodik.bdc_config') }}" method="POST" class="space-y-3 rounded-xl border border-gray-200 p-4 dark:border-gray-800">
                @csrf
                <div class="flex items-center justify-between">
                    <h4 class="text-sm font-semibold text-gray-800 dark:text-white/90">1. Konfigurasi Koneksi Server Data Center</h4>
                    <span class="text-[11px] font-medium {{ !empty($bdcConfig['has_token']) ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600' }}">
                        {{ !empty($bdcConfig['has_token']) ? 'Token Terpasang (' . $bdcConfig['source'] . ')' : 'Belum Dikonfigurasi' }}
                    </span>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">URL Endpoint API v1 *</label>
                    <input type="url" name="bdc_api_url" required value="{{ old('bdc_api_url', $bdcConfig['url'] ?? '') }}" placeholder="https://data.smanben.sch.id/api/v1 atau http://localhost/serverdata/public/api/v1" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">
                        Bearer Token (Preset: Lengkap — Website Sekolah)
                    </label>
                    @if(!empty($bdcConfig['has_token']))
                        <div id="bdc-token-saved-box" class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-emerald-200 bg-emerald-50/70 px-3 py-2 text-xs dark:border-emerald-500/30 dark:bg-emerald-500/10">
                            <div class="flex items-center gap-2 text-emerald-800 dark:text-emerald-300">
                                <span class="inline-block h-2 w-2 rounded-full bg-emerald-500"></span>
                                <span>Tersimpan permanen &amp; terenkripsi: <code class="font-mono font-semibold">{{ $bdcConfig['token_masked'] }}</code></span>
                            </div>
                            <button type="button" onclick="document.getElementById('bdc-token-input-wrap').classList.toggle('hidden'); document.getElementById('bdc-token-input').focus();" class="rounded-md border border-emerald-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-emerald-700 hover:bg-emerald-50 dark:border-emerald-500/40 dark:bg-gray-900 dark:text-emerald-300">
                                Ganti Token
                            </button>
                        </div>
                        <div id="bdc-token-input-wrap" class="mt-2 hidden">
                            <input id="bdc-token-input" type="password" name="bdc_api_token" autocomplete="new-password" placeholder="Tempel token baru bdc_... (biarkan kosong jika tetap pakai token tersimpan)" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        </div>
                    @else
                        <input type="password" name="bdc_api_token" autocomplete="new-password" placeholder="Tempel token bdc_... dari BENLUTU DATA CENTER" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                    @endif
                </div>
                <div class="flex flex-wrap items-center gap-4 text-xs text-gray-600 dark:text-gray-400">
                    <label class="flex items-center gap-2">
                        <span>Timeout (detik):</span>
                        <input type="number" name="bdc_api_timeout" min="5" max="180" value="{{ (int) ($bdcConfig['timeout'] ?? 30) }}" class="h-8 w-20 rounded-lg border border-gray-300 bg-transparent px-2 text-xs dark:border-gray-700 dark:bg-gray-900">
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="hidden" name="bdc_api_verify_ssl" value="0">
                        <input type="checkbox" name="bdc_api_verify_ssl" value="1" @checked($bdcConfig['verify_ssl'] ?? true)>
                        <span>Verifikasi Sertifikat SSL (HTTPS)</span>
                    </label>
                </div>
                <div class="flex flex-wrap gap-2 pt-1">
                    <button type="submit" class="rounded-lg bg-gray-900 px-4 py-2 text-xs font-semibold text-white hover:bg-gray-800 dark:bg-white dark:text-gray-900">Simpan Pengaturan</button>
                    <button type="submit" formaction="{{ route('admin.utility.dapodik.bdc_test') }}" class="rounded-lg border border-blue-300 bg-blue-50 px-4 py-2 text-xs font-semibold text-blue-700 hover:bg-blue-100 dark:border-blue-500/40 dark:bg-blue-500/10 dark:text-blue-300">Test Koneksi API</button>
                </div>
            </form>

            {{-- Pull Execution Form --}}
            <form x-ref="pullForm" action="{{ route('admin.utility.dapodik.bdc_pull') }}" method="POST"
                x-data="{
                    running: false,
                    mode: 'commit',
                    confirmModal: false,
                    selectedCount: 10,
                    openConfirm() {
                        if (this.running) return;
                        this.selectedCount = this.$refs.pullForm.querySelectorAll('.bdc-entity-cb:checked').length;
                        this.confirmModal = true;
                    },
                    confirmSync() {
                        if (this.running) return;
                        this.mode = 'commit';
                        this.confirmModal = false;
                        this.running = true;
                        this.$nextTick(() => this.$refs.pullForm.submit());
                    }
                }"
                @submit="if (running) { $event.preventDefault(); return; } running = true;"
                @keydown.escape.window="confirmModal = false"
                class="space-y-3 rounded-xl border border-gray-200 p-4 dark:border-gray-800">
                @csrf
                <input type="hidden" name="action_mode" :value="mode">
                <h4 class="text-sm font-semibold text-gray-800 dark:text-white/90">2. Eksekusi Penarikan Data</h4>
                <div>
                    <label class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">Pilih Data yang Ditarik:</label>
                    <div class="grid grid-cols-2 gap-2 text-xs text-gray-700 dark:text-gray-300">
                        <label class="flex items-center gap-2"><input type="checkbox" class="bdc-entity-cb" name="entities[]" value="school" checked> Profil Sekolah</label>
                        <label class="flex items-center gap-2"><input type="checkbox" class="bdc-entity-cb" name="entities[]" value="subjects" checked> Mata Pelajaran</label>
                        <label class="flex items-center gap-2"><input type="checkbox" class="bdc-entity-cb" name="entities[]" value="gtk" checked> Data GTK + Riwayat F-PTK</label>
                        <label class="flex items-center gap-2 font-medium text-brand-700 dark:text-brand-300"><input type="checkbox" class="bdc-entity-cb" name="entities[]" value="sso_gtk" checked> SSO / User Login GTK</label>
                        <label class="flex items-center gap-2"><input type="checkbox" class="bdc-entity-cb" name="entities[]" value="rombels" checked> Rombel / Kelas &amp; Wali</label>
                        <label class="flex items-center gap-2"><input type="checkbox" class="bdc-entity-cb" name="entities[]" value="siswa" checked> Peserta Didik Aktif</label>
                        <label class="flex items-center gap-2"><input type="checkbox" class="bdc-entity-cb" name="entities[]" value="guru_wali" checked> Anggota Guru Wali (Bimbingan)</label>
                        <label class="flex items-center gap-2"><input type="checkbox" class="bdc-entity-cb" name="entities[]" value="ekstrakurikuler" checked> Ekstrakurikuler (Pembina &amp; Anggota)</label>
                        <label class="flex items-center gap-2"><input type="checkbox" class="bdc-entity-cb" name="entities[]" value="alumni" checked> Arsip Alumni / Keluar</label>
                        <label class="flex items-center gap-2"><input type="checkbox" class="bdc-entity-cb" name="entities[]" value="sarpras" checked> Sarpras (Ruang &amp; Alat)</label>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-700 dark:text-gray-300">Tahun Ajaran Target</label>
                        <select name="school_year_id" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                            @foreach($years as $y)
                                <option value="{{ $y->id }}" @selected(($activeYear?->id ?? null) == $y->id)>{{ $y->year }} ({{ $y->semester }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end pb-1.5">
                        <label class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-400">
                            <input type="hidden" name="sync_gtk_details" value="0">
                            <input type="checkbox" name="sync_gtk_details" value="1" checked>
                            <span>Sertakan 14 riwayat F-PTK GTK</span>
                        </label>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2 pt-1">
                    <button type="submit" @click="mode = 'preview'" :class="running ? 'opacity-50 pointer-events-none' : ''"
                        class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-2 text-xs font-semibold text-amber-800 hover:bg-amber-100 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-300 cursor-pointer">
                        Simulasi Preview (Aman)
                    </button>
                    <button type="button" @click="openConfirm()" :class="running ? 'opacity-50 pointer-events-none' : ''"
                        class="rounded-lg bg-brand-600 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-700 shadow-theme-xs transition cursor-pointer">
                        Tarik &amp; Sinkronkan Sekarang
                    </button>
                </div>

                {{-- Styled Confirmation Modal (replaces native browser confirm dialog) --}}
                <div x-cloak x-show="confirmModal" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
                    <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="confirmModal = false"></div>
                    <div class="relative z-10 w-full max-w-md overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
                        <div class="flex items-start gap-3.5 p-5">
                            <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                                <svg class="size-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <h3 class="text-base font-bold text-gray-900 dark:text-white">Konfirmasi Sinkronisasi Data</h3>
                                <p class="mt-1.5 text-xs leading-relaxed text-gray-600 dark:text-gray-300">
                                    Sistem akan menarik <strong class="text-brand-600 dark:text-brand-400" x-text="selectedCount + ' entitas data'"></strong> dari <strong>BENLUTU DATA CENTER</strong> dan memperbarui database Web Sekolah.
                                </p>
                                <div class="mt-3 flex items-start gap-2 rounded-xl border border-success-200 bg-success-50/70 px-3 py-2 text-[11px] text-success-800 dark:border-success-500/25 dark:bg-success-500/10 dark:text-success-300">
                                    <x-svg.check class="mt-0.5 size-3.5 shrink-0" />
                                    <span><strong>Aman:</strong> Data lama, foto profil, dokumen PDF, dan akun login user <strong>tidak akan dihapus</strong>.</span>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center justify-end gap-2 border-t border-gray-100 bg-gray-50/70 px-5 py-3.5 dark:border-gray-800 dark:bg-white/[0.02]">
                            <button type="button" @click="confirmModal = false"
                                class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700 cursor-pointer">
                                Batal
                            </button>
                            <button type="button" @click="confirmSync()"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-brand-600 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-700 shadow-theme-xs cursor-pointer">
                                <x-svg.check class="size-3.5" />
                                <span>Ya, Sinkronkan Sekarang</span>
                            </button>
                        </div>
                    </div>
                </div>
                <div x-show="running" x-cloak class="flex items-center gap-2 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-xs font-medium text-blue-700 dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-blue-300">
                    <svg class="size-4 animate-spin shrink-0" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/></svg>
                    <span>Sedang menarik &amp; memproses data dari BENLUTU DATA CENTER... Mohon tunggu beberapa detik.</span>
                </div>
                <p class="text-[11px] text-gray-400">Tip produksi (VPS): bisa juga dijadwalkan via CLI <code>php artisan bdc:sync --dry-run</code> atau <code>php artisan bdc:sync</code>.</p>
            </form>
        </div>
    </div>

    {{-- Optional Fallback: Manual Excel Upload & Rombel Sync (collapsed by default since API handles everything) --}}
    <details class="group rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-6 py-4 text-sm font-semibold text-gray-700 hover:text-gray-900 dark:text-gray-300 dark:hover:text-white">
            <div>
                <span>Opsi Cadangan (Offline): Upload Excel Export Dapodik Manual &amp; Sinkron Rombel</span>
                <p class="mt-0.5 text-xs font-normal text-gray-500 dark:text-gray-400">Tidak perlu digunakan jika Anda sudah menarik data otomatis lewat BENLUTU DATA CENTER di atas. Klik untuk membuka hanya jika diperlukan.</p>
            </div>
            <span class="shrink-0 rounded-lg border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-500 group-open:hidden dark:border-gray-700">Tampilkan</span>
            <span class="hidden shrink-0 rounded-lg border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-500 group-open:inline dark:border-gray-700">Sembunyikan</span>
        </summary>
        <div class="space-y-6 border-t border-gray-100 p-6 dark:border-gray-800">
            <x-main.utility.dapodik-import-card :actionUrl="route('admin.utility.dapodik.sync')" :years="$years" :activeYear="$activeYear" />

            {{-- Secondary Utilities: Auto-Link Rombel + Mapping Guide --}}
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                    <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Sinkronisasi Otomatis Kelas / Rombel</h3>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        Memindai kolom <code>rombel_saat_ini</code> pada data siswa aktif ({{ $stats['unlinked_siswa'] }} siswa belum tertaut kelas/tahun ajaran), membuatkan master Kelas jika belum ada, dan menautkan relasi <code>id_kelas</code> &amp; <code>school_year_id</code>.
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
                            <span>Sinkronkan Rombel &amp; Siswa</span>
                        </button>
                    </form>
                </div>

                <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                    <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Aturan Pencocokan (Update / Upsert)</h3>
                    <ul class="mt-2 space-y-1.5 text-xs text-gray-600 dark:text-gray-400">
                        <li><strong>GTK / PTK (<code>daftar-guru-*.xlsx</code>):</strong> Mencocokkan NIP &rarr; NUPTK &rarr; NIK &rarr; Nama persis. Memperbarui 50+ atribut Dapodik tanpa menghapus foto, dokumen PDF, atau password akun.</li>
                        <li><strong>Formulir PTK (<code>formulir_ptk_*.xlsx</code>):</strong> Mengimpor biodata individu F-PTK beserta 14 tabel riwayat Dapodik (Pendidikan, Sertifikasi, Kepangkatan, Diklat, Gaji Berkala, Anak, Karir, dll.).</li>
                        <li><strong>Peserta Didik (<code>daftar_pd-*.xlsx</code>):</strong> Mencocokkan NISN &rarr; NIPD &rarr; NIK &rarr; Nama dalam Tahun Ajaran target. Mendukung header 2 baris (<code>Data Ayah</code>, <code>Data Ibu</code>, <code>Data Wali</code>) dan pemetaan otomatis <code>Rombel Saat Ini</code>.</li>
                        <li><strong>Profil Sekolah (<code>profil-*.xlsx</code>):</strong> Memperkaya kualifikasi PTK, memperbarui Wali Kelas pada sheet <code>Rombongan Belajar</code>, dan menyinkronkan ruang dari sheet <code>Prasarana</code>.</li>
                        <li><strong>Peserta Didik Keluar (<code>*.xls</code> / <code>.xlsx</code>):</strong> Membaca SpreadsheetML 2003 XML maupun XLSX, menandai siswa sebagai <em>Alumni/Keluar</em> dan melakukan upsert ke tabel Alumni.</li>
                    </ul>
                </div>
            </div>
        </div>
    </details>
</div>
@endsection
