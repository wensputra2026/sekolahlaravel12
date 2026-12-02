@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div>
        <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Informasi kontak wali kelas dan guru wali pendamping Anda di sekolah.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] space-y-2">
            <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-brand-50 text-brand-700">Wali Kelas {{ $kelas->nama ?? '' }}</span>
            <h3 class="text-lg font-bold text-gray-900 dark:text-white pt-1">{{ $wali->nama ?? 'Belum ditentukan' }}</h3>
            <p class="text-xs text-gray-500 font-mono">NIP: {{ $wali->nip ?? '-' }}</p>
            <p class="text-xs text-gray-600 dark:text-gray-300">HP / WA: {{ $wali->hp ?? ($wali->telepon ?? '-') }}</p>
            <p class="text-xs text-gray-600 dark:text-gray-300">Email: {{ $wali->email ?? '-' }}</p>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] space-y-2">
            <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-success-50 text-success-700">Guru Wali Pendamping</span>
            <h3 class="text-lg font-bold text-gray-900 dark:text-white pt-1">{{ $guruWali->nama ?? 'Belum ditentukan' }}</h3>
            <p class="text-xs text-gray-500 font-mono">NIP: {{ $guruWali->nip ?? '-' }}</p>
            <p class="text-xs text-gray-600 dark:text-gray-300">HP / WA: {{ $guruWali->hp ?? ($guruWali->telepon ?? '-') }}</p>
            <p class="text-xs text-gray-600 dark:text-gray-300">Email: {{ $guruWali->email ?? '-' }}</p>
        </div>
    </div>
</div>
@endsection
