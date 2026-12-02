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
