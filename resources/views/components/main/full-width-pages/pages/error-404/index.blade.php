@php
    $schoolName = 'SMA Negeri Benlutu';
    try {
        $ident = \Illuminate\Support\Facades\DB::table('school_identity')->first(['nama_sekolah']);
        if (!empty($ident?->nama_sekolah)) {
            $schoolName = $ident->nama_sekolah;
        }
    } catch (\Throwable $e) {
    }
@endphp
<div class="relative z-1 flex min-h-screen flex-col items-center justify-center overflow-hidden p-6">
    <x-common.common-grid-shape />
    <div class="mx-auto w-full max-w-60.5 text-center sm:max-w-118">
        <h1 class="mb-8 text-title-md font-bold text-gray-800 xl:text-title-2xl dark:text-white/90">ERROR</h1>

        <img src="/assets/images/error/404.svg" alt="404" class="mx-auto dark:hidden" width="472" height="152" />
        <img src="/assets/images/error/404-dark.svg" alt="404" class="mx-auto hidden dark:block" width="472" height="152" />

        <p class="mt-10 mb-6 text-base text-gray-700 sm:text-lg dark:text-gray-400">
            Maaf, halaman yang Anda cari tidak dapat ditemukan!
        </p>

        <a href="{{ url('/') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-3.5 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 hover:text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-white/[0.03] dark:hover:text-gray-200 transition">
            Kembali ke Beranda
        </a>
    </div>

    <p class="absolute start-1/2 bottom-6 -translate-x-1/2 text-center text-sm text-gray-500 rtl:translate-x-1/2 dark:text-gray-400">
        &copy; {{ date('Y') }} - {{ $schoolName }}
    </p>
</div>
