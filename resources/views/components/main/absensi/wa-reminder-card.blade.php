@props(['waReminders' => []])

@php
    $schedOn = ($waReminders['wa_reminder_schedule_enabled'] ?? '0') === '1';
    $schedMin = (int) ($waReminders['wa_reminder_schedule_minutes'] ?? 15);
    $gtkOn = ($waReminders['wa_reminder_gtk_unattended_enabled'] ?? '0') === '1';
    $gtkTime = (string) ($waReminders['wa_reminder_gtk_time'] ?? '07:35');
    $siswaOn = ($waReminders['wa_reminder_siswa_unattended_enabled'] ?? '0') === '1';
    $siswaTime = (string) ($waReminders['wa_reminder_siswa_time'] ?? '07:45');
    $siswaMode = (string) ($waReminders['wa_reminder_siswa_mode'] ?? 'wali_kelas');
@endphp

<div class="space-y-4">
    <div>
        <h3 class="text-sm font-bold text-gray-800 dark:text-white flex items-center gap-2">
            <x-svg.bell class="size-4 text-success-600 dark:text-success-400" />
            <span>Pengingat Otomatis WhatsApp (Fonnte Scheduler)</span>
        </h3>
        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
            Kirim pengingat otomatis via Fonnte untuk jadwal mengajar guru dan GTK/Siswa yang belum absen. Anti-spam (maksimal 1&times; per hari per penerima &amp; otomatis libur Sabtu &amp; Minggu — 5 hari sekolah).
        </p>
    </div>

    <div class="space-y-3">
        {{-- 1. Pengingat Jadwal Mengajar --}}
        <div class="rounded-xl border border-gray-200 bg-gray-50/70 p-3.5 dark:border-gray-700 dark:bg-gray-800/50">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <label class="flex items-start gap-3 cursor-pointer flex-1 min-w-[220px]">
                    <input type="checkbox" name="wa_reminder_schedule_enabled" value="1" {{ $schedOn ? 'checked' : '' }}
                        class="mt-0.5 size-5 rounded border-gray-300 text-brand-500 focus:ring-brand-500" />
                    <span>
                        <span class="block text-xs font-bold text-gray-800 dark:text-white">Pengingat Jadwal Mengajar Guru</span>
                        <span class="mt-0.5 block text-[11px] text-gray-500 dark:text-gray-400">Mengirim pesan WA ke nomor HP guru sebelum jam pelajaran dimulai sesuai Jadwal Pelajaran TA Aktif.</span>
                    </span>
                </label>
                <div class="flex items-center gap-2 shrink-0">
                    <span class="text-[11px] font-medium text-gray-600 dark:text-gray-300">Kirim</span>
                    <select name="wa_reminder_schedule_minutes"
                        class="h-9 rounded-lg border border-gray-200 bg-white px-2.5 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        @foreach([5, 10, 15, 20, 30] as $m)
                            <option value="{{ $m }}" {{ $schedMin === $m ? 'selected' : '' }}>{{ $m }} menit</option>
                        @endforeach
                    </select>
                    <span class="text-[11px] font-medium text-gray-600 dark:text-gray-300">sebelumnya</span>
                </div>
            </div>
        </div>

        {{-- 2. Pengingat GTK Belum Absen --}}
        <div class="rounded-xl border border-gray-200 bg-gray-50/70 p-3.5 dark:border-gray-700 dark:bg-gray-800/50">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <label class="flex items-start gap-3 cursor-pointer flex-1 min-w-[220px]">
                    <input type="checkbox" name="wa_reminder_gtk_unattended_enabled" value="1" {{ $gtkOn ? 'checked' : '' }}
                        class="mt-0.5 size-5 rounded border-gray-300 text-brand-500 focus:ring-brand-500" />
                    <span>
                        <span class="block text-xs font-bold text-gray-800 dark:text-white">Pengingat GTK Belum Absen Masuk</span>
                        <span class="mt-0.5 block text-[11px] text-gray-500 dark:text-gray-400">Mengirim pengingat ke GTK aktif (bukan Dinas Luar) yang belum tercatat absensi masuk hari itu.</span>
                    </span>
                </label>
                <div class="flex items-center gap-2 shrink-0">
                    <span class="text-[11px] font-medium text-gray-600 dark:text-gray-300">Mulai pukul</span>
                    <input type="time" name="wa_reminder_gtk_time" value="{{ $gtkTime }}"
                        class="h-9 w-28 rounded-lg border border-gray-200 bg-white px-2.5 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                </div>
            </div>
        </div>

        {{-- 3. Pengingat Siswa Belum Absen --}}
        <div class="rounded-xl border border-gray-200 bg-gray-50/70 p-3.5 dark:border-gray-700 dark:bg-gray-800/50 space-y-3">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <label class="flex items-start gap-3 cursor-pointer flex-1 min-w-[220px]">
                    <input type="checkbox" name="wa_reminder_siswa_unattended_enabled" value="1" {{ $siswaOn ? 'checked' : '' }}
                        class="mt-0.5 size-5 rounded border-gray-300 text-brand-500 focus:ring-brand-500" />
                    <span>
                        <span class="block text-xs font-bold text-gray-800 dark:text-white">Pengingat Siswa Belum Absen Masuk</span>
                        <span class="mt-0.5 block text-[11px] text-gray-500 dark:text-gray-400">Mengirim rekap daftar siswa belum absen ke Wali Kelas (hemat kuota Fonnte) atau langsung ke WA Orang Tua.</span>
                    </span>
                </label>
                <div class="flex items-center gap-2 shrink-0">
                    <span class="text-[11px] font-medium text-gray-600 dark:text-gray-300">Mulai pukul</span>
                    <input type="time" name="wa_reminder_siswa_time" value="{{ $siswaTime }}"
                        class="h-9 w-28 rounded-lg border border-gray-200 bg-white px-2.5 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                </div>
            </div>
            <div class="ps-8 flex flex-wrap items-center gap-2">
                <span class="text-[11px] font-semibold text-gray-600 dark:text-gray-300">Tujuan Notifikasi Siswa:</span>
                <select name="wa_reminder_siswa_mode"
                    class="h-9 rounded-lg border border-gray-200 bg-white px-3 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    <option value="wali_kelas" {{ $siswaMode === 'wali_kelas' ? 'selected' : '' }}>Ringkasan ke Wali Kelas (Rekomendasi — Hemat Kuota)</option>
                    <option value="ortu" {{ $siswaMode === 'ortu' ? 'selected' : '' }}>Langsung ke WA Orang Tua Siswa</option>
                    <option value="both" {{ $siswaMode === 'both' ? 'selected' : '' }}>Keduanya (Wali Kelas &amp; WA Orang Tua)</option>
                </select>
            </div>
        </div>
    </div>

    <div class="rounded-xl border border-brand-200/80 bg-brand-50/60 px-3.5 py-2.5 text-[11px] text-brand-900 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-200">
        <span class="font-bold">Catatan VPS:</span> Pastikan 1 baris cron Laravel aktif di server agar scheduler berjalan otomatis tiap 5 menit:
        <code class="mt-1 block rounded bg-white/80 dark:bg-gray-900/70 px-2 py-1 font-mono text-[11px] text-gray-800 dark:text-gray-200 select-all">* * * * * cd /path/ke/project && php artisan schedule:run >> /dev/null 2>&1</code>
    </div>
</div>
