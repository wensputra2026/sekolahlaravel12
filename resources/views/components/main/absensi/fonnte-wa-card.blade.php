@props(['settings', 'gtkList' => collect(), 'siswaList' => collect(), 'waLastGroupStatus' => null])

<div class="rounded-2xl border border-gray-200 bg-gray-50/60 p-4 sm:p-5 dark:border-gray-800 dark:bg-gray-800/30 space-y-4">
    <div>
        <h4 class="text-xs sm:text-sm font-bold uppercase tracking-wider text-gray-800 dark:text-white flex items-center gap-2">
            <x-svg.chat class="size-4 text-success-500" />
            <span>Konfigurasi Notifikasi WhatsApp (Fonnte Gateway)</span>
        </h4>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
            Integrasi pesan otomatis ke grup WhatsApp sekolah dan nomor orang tua/wali siswa.
        </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                API Token Fonnte
            </label>
            <input type="text" name="fonnte_token" id="input-fonnte-token"
                value="{{ old('fonnte_token', $settings->fonnte_token ?? '') }}"
                placeholder="Masukkan Token Fonnte..."
                class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 placeholder-gray-400 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
            <span class="text-[11px] text-gray-400 mt-1 block">Dapatkan token di <a href="https://fonnte.com" target="_blank" class="text-brand-600 hover:underline">fonnte.com</a></span>
        </div>

        <div>
            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                ID Grup WA Sekolah (Laporan Real-Time GTK)
            </label>
            <div class="flex gap-2">
                <input type="text" name="fonnte_group_target" id="input-fonnte-group"
                    value="{{ old('fonnte_group_target', $settings->fonnte_group_target ?: '120363426375358896@g.us') }}"
                    placeholder="Contoh: 120363426375358896@g.us"
                    class="h-10 flex-1 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 placeholder-gray-400 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                <button type="button" id="btn-test-group-wa"
                    class="inline-flex h-10 items-center justify-center gap-1.5 rounded-xl bg-brand-500 px-3.5 text-xs font-semibold text-white hover:bg-brand-600 transition shrink-0 cursor-pointer"
                    title="Uji kirim pesan langsung ke Grup WA Sekolah">
                    <x-svg.send class="size-3.5" />
                    <span>Test Grup</span>
                </button>
            </div>
            <span class="text-[11px] text-gray-400 mt-1 block">Grup untuk laporan real-time absen GTK, dinas luar, dan ulang tahun (akhiri dengan <code>@g.us</code>).</span>
        </div>
    </div>

    @if(!empty($waLastGroupStatus))
        <div class="rounded-xl border px-3.5 py-2.5 text-xs {{ !empty($waLastGroupStatus['ok']) ? 'border-success-200 bg-success-50/70 text-success-800 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-300' : 'border-error-200 bg-error-50/70 text-error-800 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-300' }}">
            <span class="font-bold">Status Laporan Grup WA Terakhir ({{ $waLastGroupStatus['sent_at'] ?? '-' }}):</span>
            {{ $waLastGroupStatus['gtk_name'] ?? 'GTK' }} ({{ $waLastGroupStatus['jenis'] ?? '-' }} - {{ $waLastGroupStatus['status'] ?? '-' }}) &rarr;
            <strong>{{ !empty($waLastGroupStatus['ok']) ? 'Terkirim' : 'Gagal' }}</strong>
            ({{ $waLastGroupStatus['target'] ?? '-' }}: {{ $waLastGroupStatus['detail'] ?? '-' }})
        </div>
    @endif

    <!-- 3 Interactive Simulators -->
    <div class="pt-3 border-t border-gray-200/70 dark:border-gray-700/70 space-y-3">
        <div id="wa-sim-alert" class="hidden rounded-xl px-4 py-2.5 text-xs font-semibold"></div>

        <!-- 1. Uji Coba Kirim Pesan -->
        <div>
            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                1. Uji Coba Kirim Pesan WhatsApp
            </label>
            <div class="flex flex-col sm:flex-row gap-2">
                <input type="text" id="test_wa_number" placeholder="Nomor Tujuan (Contoh: 081234567890)"
                    class="h-10 flex-1 rounded-xl border border-gray-200 bg-white px-3.5 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                <button type="button" id="btn-test-wa"
                    class="inline-flex h-10 items-center justify-center gap-1.5 rounded-xl bg-success-600 px-4 text-xs font-semibold text-white hover:bg-success-700 transition shrink-0 cursor-pointer">
                    <x-svg.send class="size-3.5" />
                    <span>Kirim Test</span>
                </button>
            </div>
        </div>

        <!-- 2. Uji Coba Kirim Jadwal (Simulasi Absen Masuk Guru) -->
        <div>
            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                2. Uji Coba Kirim Jadwal (Simulasi Absen Masuk Guru)
            </label>
            <div class="flex flex-col sm:flex-row gap-2">
                <select id="test_schedule_gtk"
                    class="h-10 flex-1 rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    <option value="">-- Pilih GTK --</option>
                    @foreach($gtkList as $teacher)
                        <option value="{{ $teacher->id }}">{{ $teacher->nama }} ({{ $teacher->hp ?? $teacher->nip ?? '-' }})</option>
                    @endforeach
                </select>
                <button type="button" id="btn-test-schedule"
                    class="inline-flex h-10 items-center justify-center gap-1.5 rounded-xl bg-warning-500 px-4 text-xs font-semibold text-white hover:bg-warning-600 transition shrink-0 cursor-pointer">
                    <x-svg.calendar class="size-3.5" />
                    <span>Kirim Jadwal</span>
                </button>
            </div>
        </div>

        <!-- 3. Uji Coba Notifikasi Siswa (Simulasi Hadir & Alpha) -->
        <div>
            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                3. Uji Coba Notifikasi Orang Tua Siswa (Simulasi Hadir / Alpha)
            </label>
            <div class="flex flex-col sm:flex-row gap-2">
                <select id="test_siswa_select"
                    class="h-10 flex-1 rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    <option value="">-- Pilih Siswa --</option>
                    @foreach($siswaList as $st)
                        <option value="{{ $st->id }}">{{ $st->nama }} ({{ $st->nisn ?: '-' }}) {{ !empty($st->no_wa_ortu) ? '- WA Ortu: ' . $st->no_wa_ortu : '' }}</option>
                    @endforeach
                </select>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button" id="btn-test-siswa-hadir"
                        class="inline-flex h-10 items-center justify-center gap-1.5 rounded-xl bg-brand-500 px-3.5 text-xs font-semibold text-white hover:bg-brand-600 transition cursor-pointer">
                        <x-svg.check-circle class="size-3.5" />
                        <span>Simulasi Hadir</span>
                    </button>
                    <button type="button" id="btn-test-siswa-alpha"
                        class="inline-flex h-10 items-center justify-center gap-1.5 rounded-xl bg-error-600 px-3.5 text-xs font-semibold text-white hover:bg-error-700 transition cursor-pointer">
                        <x-svg.x class="size-3.5" />
                        <span>Simulasi Alpha</span>
                    </button>
                </div>
            </div>
            <span class="text-[11px] text-gray-400 mt-1 block">Simpan token terlebih dahulu sebelum melakukan uji coba pengiriman.</span>
        </div>
    </div>
</div>
