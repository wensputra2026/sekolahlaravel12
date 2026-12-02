@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div>
        <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Daftar guru mata pelajaran yang mengajar di kelas <strong>{{ $kelas->nama ?? '-' }}</strong>.</p>
    </div>

    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800/20">
                        <th class="py-3.5 px-4 text-center w-12">No</th>
                        <th class="py-3.5 px-4 text-start">Mata Pelajaran</th>
                        <th class="py-3.5 px-4 text-start">Nama Guru</th>
                        <th class="py-3.5 px-4 text-start">NIP</th>
                        <th class="py-3.5 px-4 text-start">Kontak</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($teachers as $i => $t)
                        <tr>
                            <td class="py-3 px-4 text-center text-gray-400">{{ $i + 1 }}</td>
                            <td class="py-3 px-4 font-semibold text-gray-800 dark:text-white">{{ $t->nama_mapel ?: '-' }}</td>
                            <td class="py-3 px-4 text-gray-700 dark:text-gray-200">{{ $t->nama_guru ?: '-' }}</td>
                            <td class="py-3 px-4 font-mono text-xs text-gray-500">{{ $t->nip ?: '-' }}</td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-300">{{ $t->hp ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-10 text-center text-xs text-gray-400">Belum ada guru pengajar yang terhubung ke kelas ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
