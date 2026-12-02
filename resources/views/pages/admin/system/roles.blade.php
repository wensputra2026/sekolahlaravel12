@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div>
        <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Ringkasan distribusi peran sistem dan tugas tambahan GTK yang terhubung dengan fitur Tukar Pengguna.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="text-sm font-bold text-gray-800 dark:text-white mb-4">Role Utama Pengguna</h3>
            <div class="space-y-3">
                @foreach($roleStats as $r)
                    <div class="flex items-center justify-between rounded-xl border border-gray-100 dark:border-gray-800 px-4 py-3">
                        <span class="font-semibold text-sm text-gray-800 dark:text-white">{{ $r->role ?: 'Tidak Ditentukan' }}</span>
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-400">{{ $r->total }} Akun</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="text-sm font-bold text-gray-800 dark:text-white mb-4">Tugas Tambahan GTK</h3>
            <div class="space-y-3">
                @forelse($tugasStats as $t)
                    <div class="flex items-center justify-between rounded-xl border border-gray-100 dark:border-gray-800 px-4 py-3">
                        <span class="font-medium text-sm text-gray-700 dark:text-gray-200">{{ $t->tugas_tambahan }}</span>
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-success-50 text-success-700 dark:bg-success-500/10 dark:text-success-400">{{ $t->total }} GTK</span>
                    </div>
                @empty
                    <p class="text-xs text-gray-400">Belum ada data tugas tambahan GTK.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
