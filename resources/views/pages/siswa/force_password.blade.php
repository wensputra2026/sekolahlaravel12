@extends('layouts.fullscreen-layout')

@section('content')
<div class="min-h-screen flex items-center justify-center bg-slate-50 dark:bg-gray-950 p-4 sm:p-6">
    <div class="w-full max-w-md rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900 overflow-hidden">
        <!-- Navy & Gold Header -->
        <div class="mobile-school-header px-6 py-5 text-white relative">
            <div class="flex items-center gap-3.5">
                <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-white/15 p-1.5 ring-1 ring-warning-300/50">
                    <img src="{{ function_exists('school_logo') ? school_logo() : asset('uploads/images/logo.png') }}"
                         alt="Logo Sekolah" class="size-full object-contain">
                </div>
                <div class="min-w-0">
                    <span class="inline-block rounded-full bg-warning-400/20 px-2.5 py-0.5 text-[10px] font-extrabold uppercase tracking-wider text-warning-200">
                        Keamanan Akun Siswa
                    </span>
                    <h1 class="mt-0.5 text-base sm:text-lg font-extrabold leading-tight truncate">Wajib Ganti Kata Sandi</h1>
                    <p class="text-[11px] text-white/80 truncate">{{ $siswa->nama ?? $user->name }} {{ $nisn ? '• NISN ' . $nisn : '' }}</p>
                </div>
            </div>
            <div class="mobile-gold-stripe absolute bottom-0 inset-x-0 h-1"></div>
        </div>

        <div class="p-6 space-y-5">
            <div class="rounded-xl border border-warning-200 bg-warning-50/80 p-3.5 text-xs text-warning-800 dark:border-warning-500/30 dark:bg-warning-500/10 dark:text-warning-300 leading-relaxed">
                <strong>Login Pertama Terdeteksi:</strong> Anda masih menggunakan kata sandi bawaan (<strong>NISN</strong>). Demi keamanan data belajar &amp; absensi Anda, wajib buat kata sandi pribadi yang baru sebelum melanjutkan.
            </div>

            @if(isset($errors) && $errors->any())
                <div class="rounded-xl border border-error-200 bg-error-50 px-4 py-3 text-xs font-medium text-error-700 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-300">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('siswa.force_password.update') }}" class="space-y-4">
                @csrf
                <div x-data="{ show: false }">
                    <label for="new_pass" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                        Kata Sandi Baru <span class="text-error-500">*</span>
                    </label>
                    <div class="relative">
                        <input :type="show ? 'text' : 'password'" id="new_pass" name="password" required minlength="6" autofocus
                            placeholder="Minimal 6 karakter (bukan NISN)"
                            class="h-11 w-full rounded-xl border border-gray-300 bg-white ps-3.5 pe-10 text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                        <button type="button" @click="show = !show"
                            class="absolute inset-y-0 end-3 flex items-center text-xs font-semibold text-gray-400 hover:text-gray-600 cursor-pointer"
                            x-text="show ? 'Sembunyi' : 'Lihat'"></button>
                    </div>
                </div>

                <div x-data="{ showConf: false }">
                    <label for="new_pass_confirm" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                        Konfirmasi Kata Sandi Baru <span class="text-error-500">*</span>
                    </label>
                    <div class="relative">
                        <input :type="showConf ? 'text' : 'password'" id="new_pass_confirm" name="password_confirmation" required minlength="6"
                            placeholder="Ketik ulang kata sandi baru"
                            class="h-11 w-full rounded-xl border border-gray-300 bg-white ps-3.5 pe-10 text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                        <button type="button" @click="showConf = !showConf"
                            class="absolute inset-y-0 end-3 flex items-center text-xs font-semibold text-gray-400 hover:text-gray-600 cursor-pointer"
                            x-text="showConf ? 'Sembunyi' : 'Lihat'"></button>
                    </div>
                </div>

                <button type="submit"
                    class="w-full h-11 rounded-xl bg-brand-500 text-sm font-bold text-white shadow-theme-xs hover:bg-brand-600 transition active:scale-[0.99] cursor-pointer">
                    Simpan Kata Sandi &amp; Lanjutkan
                </button>
            </form>

            <form method="POST" action="{{ route('logout') }}" class="pt-2 border-t border-gray-100 dark:border-gray-800 text-center">
                @csrf
                <button type="submit" class="text-xs font-semibold text-gray-500 hover:text-error-600 dark:text-gray-400 cursor-pointer">
                    Keluar / Ganti Akun
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
