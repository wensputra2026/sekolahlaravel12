@extends('layouts.fullscreen-layout')

@section('content')
<div class="min-h-screen flex items-center justify-center bg-gray-50 dark:bg-gray-950 p-4 sm:p-6">
    <div class="w-full max-w-2xl rounded-2xl border border-gray-200 bg-white p-6 sm:p-8 shadow-theme-lg dark:border-gray-800 dark:bg-gray-900">
        <div class="text-center mb-6">
            <img src="{{ function_exists('school_logo') ? school_logo() : asset('uploads/images/logo.png') }}" alt="Logo" class="h-14 w-14 mx-auto object-contain mb-3" onerror="this.style.display='none'">
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400 mb-2">Multi-Peran GTK</span>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white">Selamat Datang, {{ $user->name }}</h1>
            <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-1">Akun Anda terdaftar pada beberapa peran tugas. Silakan pilih peran yang ingin digunakan (Anda dapat berpindah peran kapan saja dari header).</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
            @foreach($roles as $r)
                <a href="{{ route('switch.role', ['role' => $r['slug']]) }}"
                   class="group flex items-center gap-3.5 rounded-xl border border-gray-200 bg-white p-4 hover:border-brand-500 hover:bg-brand-50/40 dark:border-gray-800 dark:bg-gray-800/40 dark:hover:border-brand-500 transition-all no-underline">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $r['color'] ?? 'bg-brand-500/10 text-brand-600' }}">
                        <x-svg.users class="size-5" />
                    </span>
                    <div class="min-w-0 flex-1 text-start">
                        <div class="text-sm font-bold text-gray-900 dark:text-white group-hover:text-brand-600 dark:group-hover:text-brand-400 truncate">{{ $r['name'] }}</div>
                        <div class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ $r['desc'] ?? 'Masuk ke portal peran ini' }}</div>
                    </div>
                    <x-svg.chevron-right class="size-4 text-gray-400 group-hover:text-brand-500 rtl:rotate-180 shrink-0" />
                </a>
            @endforeach
        </div>

        <div class="mt-6 pt-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between text-xs text-gray-500">
            <span>{{ formatTanggalIndonesia() }}</span>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="text-error-600 hover:underline font-semibold cursor-pointer">Keluar Akun</button>
            </form>
        </div>
    </div>
</div>
@endsection
