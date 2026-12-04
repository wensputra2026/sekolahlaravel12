@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div>
        <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Catatan aktivitas akun Anda di dalam sistem informasi sekolah.</p>
    </div>
    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800/20">
                        <th class="py-3.5 px-4 text-start">Waktu</th>
                        <th class="py-3.5 px-4 text-start">Aksi</th>
                        <th class="py-3.5 px-4 text-start">Deskripsi</th>
                        <th class="py-3.5 px-4 text-start">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($logs as $l)
                        @php $parsedLog = \App\Services\ActivityLogService::parseDescription($l->description ?? ''); @endphp
                        <tr>
                            <td class="py-3 px-4 text-xs text-gray-500 whitespace-nowrap">{{ $l->created_at ? format_tanggal_indo($l->created_at, true) : '-' }}</td>
                            <td class="py-3 px-4 font-semibold text-gray-800 dark:text-white">{{ $l->action }}</td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-300">{{ $parsedLog['text'] }}</td>
                            <td class="py-3 px-4 font-mono text-xs text-gray-400">{{ $l->ip_address ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-12"><x-common.empty-state title="Belum Ada Aktivitas" description="Belum ada catatan aktivitas tersimpan." /></td></tr>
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
