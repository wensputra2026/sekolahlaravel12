@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div>
        <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Ekstrakurikuler Saya</h2>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
            Daftar kegiatan ekstrakurikuler yang Anda ikuti beserta nama pembina (tersinkron otomatis dari Dapodik / BENLUTU DATA CENTER).
        </p>
    </div>

    <!-- Ekskul yang Diikuti Siswa -->
    <div class="rounded-2xl border border-brand-200 bg-brand-50/40 p-5 dark:border-brand-500/20 dark:bg-brand-500/10">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3.5">
            <h3 class="text-sm font-bold text-brand-900 dark:text-white">Ekstrakurikuler Terdaftar Atas Nama Anda</h3>
            <span class="inline-flex rounded-full bg-brand-600 px-3 py-0.5 text-xs font-bold text-white">{{ count($myEkskul) }} Ekskul</span>
        </div>

        @if(empty($myEkskul))
            <div class="rounded-xl border border-dashed border-brand-200 bg-white/80 p-6 text-center text-xs text-gray-500 dark:border-brand-500/30 dark:bg-gray-900/50 dark:text-gray-400">
                Anda belum terdaftar sebagai anggota ekstrakurikuler pada semester aktif ini. Hubungi Pembina Ekskul atau Wakasek Kesiswaan untuk mendaftar.
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($myEkskul as $ex)
                    <div class="rounded-2xl border border-white bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900 flex flex-col justify-between gap-3">
                        <div class="flex items-start gap-3">
                            <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-300 font-bold text-sm">
                                {{ strtoupper(substr($ex['name'], 0, 2)) }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <span class="inline-flex rounded-full bg-success-50 px-2 py-0.5 text-[10px] font-bold text-success-700 dark:bg-success-500/15 dark:text-success-300">Anggota Aktif</span>
                                <h4 class="mt-1 text-sm font-bold text-gray-900 dark:text-white">{{ $ex['name'] }}</h4>
                                <p class="mt-0.5 text-xs text-gray-600 dark:text-gray-300">Pembina: <strong>{{ $ex['pembina_name'] }}</strong></p>
                                <p class="mt-0.5 text-[11px] text-gray-400">Total anggota: {{ $ex['member_count'] }} siswa {{ $ex['semester_name'] ? '• ' . $ex['semester_name'] : '' }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Seluruh Ekstrakurikuler Sekolah -->
    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="border-b border-gray-100 px-5 py-4 dark:border-gray-800 flex items-center justify-between">
            <h3 class="text-sm font-bold text-gray-800 dark:text-white">Daftar Semua Ekstrakurikuler Sekolah</h3>
            <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-300">{{ count($allEkskul) }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs">
                <thead class="bg-gray-50 text-[11px] font-bold uppercase text-gray-500 dark:bg-gray-900/50 dark:text-gray-400 border-b border-gray-100 dark:border-gray-800">
                    <tr>
                        <th class="px-4 py-3 text-center w-12">No</th>
                        <th class="px-4 py-3 text-start">Nama Ekstrakurikuler</th>
                        <th class="px-4 py-3 text-start">Pembina</th>
                        <th class="px-4 py-3 text-center">Anggota</th>
                        <th class="px-4 py-3 text-center">Status Anda</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($allEkskul as $idx => $ex)
                        <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                            <td class="px-4 py-2.5 text-center text-gray-400">{{ $idx + 1 }}</td>
                            <td class="px-4 py-2.5 font-semibold text-gray-800 dark:text-white/90">{{ $ex['name'] }}</td>
                            <td class="px-4 py-2.5 text-gray-600 dark:text-gray-300">{{ $ex['pembina_name'] }}</td>
                            <td class="px-4 py-2.5 text-center font-medium text-gray-700 dark:text-gray-300">{{ $ex['member_count'] }} siswa</td>
                            <td class="px-4 py-2.5 text-center">
                                @if($ex['is_member'])
                                    <span class="inline-flex rounded-full bg-success-50 px-2.5 py-0.5 text-[11px] font-bold text-success-700 dark:bg-success-500/15 dark:text-success-300">Terdaftar</span>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-gray-400">Belum ada data ekstrakurikuler tersinkron.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
