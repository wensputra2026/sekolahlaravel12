@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Cadangkan seluruh tabel database aktif (<strong>{{ $dbName }}</strong>) ke file SQL secara aman.</p>
        </div>
        <form action="{{ route('admin.backup.create') }}" method="POST">
            @csrf
            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2.5 text-xs sm:text-sm font-semibold text-white hover:bg-brand-600 transition cursor-pointer">
                <x-svg.download class="size-4" />
                <span>Buat Backup Baru (.SQL)</span>
            </button>
        </form>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">{{ session('error') }}</div>
    @endif

    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] space-y-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h3 class="text-sm font-bold text-gray-800 dark:text-white">Auto-Backup Terjadwal ke Cloud (Setiap Malam 02:00)</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                    Buat cadangan terkompresi (<code>.sql.gz</code>) otomatis dengan retensi lokal dan kirim ke <strong>Telegram Bot</strong> pribadi sekolah atau <strong>Google Drive Webhook</strong>.
                </p>
                @if(!empty($cloud['backup_last_run_at']))
                    <p class="text-[11px] font-semibold text-brand-600 dark:text-brand-400 mt-1">
                        Terakhir jalan: {{ $cloud['backup_last_run_at'] }} — {{ $cloud['backup_last_status'] ?? '-' }}
                    </p>
                @endif
            </div>
            <form action="{{ route('admin.backup.cloud_run') }}" method="POST">
                @csrf
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-brand-200 bg-brand-50 px-3.5 py-2 text-xs font-semibold text-brand-700 hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-300 cursor-pointer">
                    Jalankan &amp; Kirim Backup Sekarang
                </button>
            </form>
        </div>

        <form action="{{ route('admin.backup.cloud_config') }}" method="POST" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <label class="flex items-start justify-between gap-3 rounded-xl border border-gray-200 bg-gray-50/70 p-3.5 dark:border-gray-700 dark:bg-gray-800/50 cursor-pointer">
                    <div>
                        <span class="block text-xs font-bold text-gray-800 dark:text-white">Aktifkan Auto-Backup Malam (02:00)</span>
                        <span class="mt-0.5 block text-[11px] text-gray-500 dark:text-gray-400">Dijalankan otomatis melalui Laravel Cron Scheduler.</span>
                    </div>
                    <input type="checkbox" name="backup_auto_enabled" value="1" {{ ($cloud['backup_auto_enabled'] ?? '0') === '1' ? 'checked' : '' }}
                        class="mt-0.5 size-5 rounded border-gray-300 text-brand-500 focus:ring-brand-500" />
                </label>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Retensi Backup Lokal (Hari)</label>
                    <input type="number" name="backup_retention_days" min="3" max="90" value="{{ $cloud['backup_retention_days'] ?? 14 }}"
                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Telegram Bot Token (Opsional)</label>
                    <input type="text" name="backup_telegram_bot_token" value="{{ $cloud['backup_telegram_bot_token'] ?? '' }}" placeholder="123456789:ABCdef..."
                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs font-mono dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Telegram Chat / Group ID (Opsional)</label>
                    <input type="text" name="backup_telegram_chat_id" value="{{ $cloud['backup_telegram_chat_id'] ?? '' }}" placeholder="-1001234567890"
                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs font-mono dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Google Drive / Cloud Webhook URL HTTPS (Opsional)</label>
                    <input type="url" name="backup_webhook_url" value="{{ $cloud['backup_webhook_url'] ?? '' }}" placeholder="https://script.google.com/macros/s/.../exec"
                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs font-mono dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
            </div>
            <div class="flex justify-end">
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 transition cursor-pointer">
                    Simpan Konfigurasi Cloud Backup
                </button>
            </div>
        </form>
    </div>

    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <h3 class="text-sm font-bold text-gray-800 dark:text-white mb-1">Restore Database (.SQL)</h3>
        <p class="text-xs text-gray-500 dark:text-gray-400 mb-3">Unggah file cadangan <code>.sql</code> untuk memulihkan database aktif. Pastikan Anda telah membuat backup terbaru terlebih dahulu.</p>
        <form action="{{ route('admin.backup.restore') }}" method="POST" enctype="multipart/form-data" onsubmit="return confirm('Restore database akan menimpa data saat ini. Lanjutkan?')" class="flex flex-wrap items-center gap-3">
            @csrf
            <input type="file" name="sql_file" accept=".sql" required class="text-xs border border-gray-200 dark:border-gray-700 rounded-xl p-2 bg-white dark:bg-gray-800 dark:text-white" />
            <button type="submit" class="inline-flex items-center gap-2 rounded-xl border border-amber-300 bg-amber-50 px-4 py-2 text-xs font-semibold text-amber-800 hover:bg-amber-100 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300 cursor-pointer">
                Restore SQL
            </button>
        </form>
    </div>

    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800/20 dark:text-gray-400">
                        <th class="py-3.5 px-4 text-start">Nama File Backup</th>
                        <th class="py-3.5 px-4 text-center">Ukuran</th>
                        <th class="py-3.5 px-4 text-start">Tanggal Dibuat</th>
                        <th class="py-3.5 px-4 text-center w-40">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($files as $f)
                        <tr>
                            <td class="py-3 px-4 font-mono text-xs font-semibold text-gray-800 dark:text-white">{{ $f['name'] }}</td>
                            <td class="py-3 px-4 text-center text-gray-600 dark:text-gray-300">{{ $f['size'] }}</td>
                            <td class="py-3 px-4 text-gray-500">{{ $f['date'] }}</td>
                            <td class="py-3 px-4 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <a href="{{ route('admin.backup.download', $f['name']) }}" class="px-3 py-1 rounded-lg text-xs font-semibold bg-brand-50 text-brand-600 hover:bg-brand-100">Unduh</a>
                                    <form action="{{ route('admin.backup.delete', $f['name']) }}" method="POST" onsubmit="return confirm('Hapus file backup ini?')">
                                        @csrf
                                        <button type="submit" class="p-1 text-error-600 hover:text-error-800 cursor-pointer"><x-svg.trash class="size-4" /></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-12"><x-common.empty-state title="Belum Ada File Backup" description="Klik tombol Buat Backup Baru untuk membuat cadangan SQL." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
