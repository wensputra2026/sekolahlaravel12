@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Log audit aktivitas pengguna di seluruh modul sistem.</p>
        </div>
        <form action="{{ route('admin.activity.clear') }}" method="POST" onsubmit="return confirm('Hapus log aktivitas lebih lama dari 30 hari?')">
            @csrf
            <input type="hidden" name="days" value="30">
            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-error-200 bg-error-50 px-3.5 py-2 text-xs font-semibold text-error-700 hover:bg-error-100 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-400 cursor-pointer">
                <x-svg.trash class="size-3.5" />
                <span>Bersihkan Log &gt; 30 Hari</span>
            </button>
        </form>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif

    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 border-b border-gray-100 dark:border-gray-800">
            <form method="GET" class="flex flex-wrap items-center gap-3">
                @if(!$roleFilter)
                    <select name="role" onchange="this.form.submit()" class="h-9 rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        <option value="">Semua Role</option>
                        <option value="Admin" {{ $selectedRole === 'Admin' ? 'selected' : '' }}>Admin</option>
                        <option value="GTK" {{ $selectedRole === 'GTK' ? 'selected' : '' }}>GTK</option>
                        <option value="Siswa" {{ $selectedRole === 'Siswa' ? 'selected' : '' }}>Siswa</option>
                    </select>
                @endif
                <input type="text" name="keyword" value="{{ $keyword }}" placeholder="Cari aksi / deskripsi / nama / IP..."
                    class="h-9 w-64 rounded-xl border border-gray-200 bg-transparent px-3 text-xs dark:border-gray-700 dark:text-white" />
                <button type="submit" class="h-9 px-4 rounded-xl bg-brand-500 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Cari</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800/20 dark:text-gray-400">
                        <th class="py-3.5 px-4 text-start">Waktu</th>
                        <th class="py-3.5 px-4 text-start">Pengguna</th>
                        <th class="py-3.5 px-4 text-center">Role</th>
                        <th class="py-3.5 px-4 text-start">Aksi</th>
                        <th class="py-3.5 px-4 text-start">Deskripsi</th>
                        <th class="py-3.5 px-4 text-start">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($logs as $log)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                            <td class="py-3 px-4 text-xs text-gray-500 whitespace-nowrap">{{ $log->created_at ? format_tanggal_indo($log->created_at, true) : '-' }}</td>
                            <td class="py-3 px-4 font-semibold text-gray-800 dark:text-white">{{ $log->user_name ?: 'System' }}</td>
                            <td class="py-3 px-4 text-center"><span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-400">{{ $log->role ?: '-' }}</span></td>
                            <td class="py-3 px-4 font-medium text-gray-700 dark:text-gray-300">{{ $log->action }}</td>
                            <td class="py-3 px-4 text-xs text-gray-600 dark:text-gray-400">{{ $log->description }}</td>
                            <td class="py-3 px-4 font-mono text-xs text-gray-400">{{ $log->ip_address ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-12"><x-common.empty-state title="Belum Ada Log Aktivitas" description="Belum ada catatan aktivitas yang tersimpan." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-800">{{ $logs->links() }}</div>
        @endif
    </div>
</div>
@endsection
