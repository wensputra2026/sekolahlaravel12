@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-gray-900 sm:text-2xl dark:text-white">
                Kalender Akademik Sekolah
            </h1>
            <p class="mt-1 text-xs text-gray-500 sm:text-sm dark:text-gray-400">
                Jadwal kegiatan akademik, ujian, upacara, dan agenda resmi SMA Negeri Benlutu
            </p>
        </div>
        <nav class="flex items-center gap-1.5 text-xs sm:text-sm">
            <a href="{{ url('admin/dashboard') }}" class="text-gray-500 hover:text-brand-500 dark:text-gray-400">Beranda</a>
            <span class="text-gray-300 dark:text-gray-600">/</span>
            <span class="text-gray-500 dark:text-gray-400">Akademik</span>
            <span class="text-gray-300 dark:text-gray-600">/</span>
            <span class="font-medium text-brand-600 dark:text-brand-400">Kalender</span>
        </nav>
    </div>

    <x-main.calendar />
</div>
@endsection
