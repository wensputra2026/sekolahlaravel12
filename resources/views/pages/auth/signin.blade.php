@extends('layouts.fullscreen-layout')

@section('content')
    <div class="relative z-1 bg-white p-6 sm:p-0 dark:bg-gray-900">
        <div class="relative flex h-screen w-full flex-col justify-center sm:p-0 lg:flex-row dark:bg-gray-900">
            <!-- Form -->
            @php
                $signUa = (string) request()->userAgent();
                $isSignInNativeApp = is_native_mobile_app(request());
                $isSignInAndroidWeb = !$isSignInNativeApp && (bool) preg_match('/android/i', $signUa);
                $signInIntentUrl = 'intent://open/app#Intent;scheme=smanben;package=com.smanbenlutu.portal;S.browser_fallback_url=' . rawurlencode(route('public.download_apk', ['from' => 'mobile'])) . ';end';
            @endphp
            <div class="flex w-full flex-1 flex-col lg:w-1/2">
                @if(!$isSignInNativeApp)
                    <div class="mx-auto w-full max-w-md pt-10">
                        <a href="/"
                            class="inline-flex items-center gap-2 text-sm text-gray-500 transition-colors hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300">
                            <svg class="stroke-current rtl:rotate-180" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                <path d="M12.7083 5L7.5 10.2083L12.7083 15.4167" stroke="" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            Beranda
                        </a>
                    </div>
                @endif
                <div class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center">
                    <div>
                        {{-- Mobile-Only Official SMAN Benlutu Navy & Gold Brand Header + Smart APK Prompt --}}
                        <div class="mobile-school-header relative mb-6 overflow-hidden rounded-2xl p-4 text-white shadow-theme-md lg:hidden">
                            <div class="flex items-center gap-3.5">
                                <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-white/15 p-1.5 ring-1 ring-warning-300/50">
                                    <img src="{{ function_exists('school_logo') ? school_logo() : asset('uploads/images/logo.png') }}"
                                         alt="Logo SMA Negeri Benlutu" class="size-full object-contain">
                                </div>
                                <div class="min-w-0">
                                    <span class="inline-block rounded-full bg-warning-400/20 px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wider text-warning-200">
                                        SMAN Benlutu Mobile
                                    </span>
                                    <h2 class="mt-0.5 text-base font-extrabold leading-tight truncate">SMA Negeri Benlutu</h2>
                                    <p class="text-[11px] text-warning-200/90 truncate">Ilmu Untuk Masa Depanku</p>
                                </div>
                            </div>
                            @if($isSignInAndroidWeb)
                                <div id="signin-apk-banner" class="mt-3 pt-3 border-t border-white/15 flex items-center justify-between gap-2">
                                    <span class="text-[11px] text-white/90 leading-snug">GTK &amp; Siswa di HP/Tablet: gunakan aplikasi resmi APK.</span>
                                    <a href="{{ $signInIntentUrl }}"
                                       class="shrink-0 rounded-xl bg-warning-400 px-3 py-1.5 text-[11px] font-extrabold text-[#071b4d] shadow-xs">
                                        Buka / Instal APK
                                    </a>
                                </div>
                                <script>
                                    (function () {
                                        if (typeof window.SMANBenApp !== 'undefined' || (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone === true) {
                                            document.cookie = 'smanben_native_app=1; path=/; max-age=31536000; SameSite=Lax';
                                            var b = document.getElementById('signin-apk-banner');
                                            if (b) b.remove();
                                        }
                                    })();
                                </script>
                            @endif
                            <div class="mobile-gold-stripe absolute bottom-0 inset-x-0 h-1"></div>
                        </div>
                        <div class="mb-5 sm:mb-8">
                            <h1 class="text-title-sm sm:text-title-md mb-2 font-semibold text-gray-800 dark:text-white/90">
                                Masuk
                            </h1>
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                Masukkan email, username, atau NISN beserta kata sandi Anda.
                            </p>
                            @php $loginOfficialYear = official_school_year(); @endphp
                            @if($loginOfficialYear)
                                @php
                                    $loginSem = in_array(strtolower((string) ($loginOfficialYear->semester ?? '')), ['ganjil', '1'], true) ? 'Ganjil' : 'Genap';
                                @endphp
                                <div class="mt-3 inline-flex items-center gap-2 rounded-xl border border-brand-200/80 bg-brand-50/70 px-3 py-1.5 text-xs font-semibold text-brand-700 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-300">
                                    <x-svg.calendar class="size-3.5 shrink-0" />
                                    <span>Tahun Ajaran Aktif: {{ $loginOfficialYear->year }} ({{ $loginSem }})</span>
                                </div>
                            @endif
                            @if ($errors->any())
                                <div class="mt-4 rounded-xl border border-error-300 bg-error-50 px-4 py-3 text-sm text-error-700 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-300 space-y-2.5" role="alert">
                                    <p>{{ $errors->first() }}</p>
                                    @if (session('siswa_apk_only_error'))
                                        <a href="{{ route('public.download_apk') }}"
                                           class="inline-flex items-center gap-1.5 rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-brand-700 transition no-underline">
                                            <span>Unduh Aplikasi APK Resmi</span>
                                        </a>
                                    @endif
                                </div>
                            @endif
                        </div>
                        <div>
                            <form method="POST" action="{{ route('signin.store') }}">
                                @csrf
                                <div class="space-y-5">
                                    <!-- Email / NISN -->
                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                                            Email / NISN<span class="text-error-500">*</span>
                                        </label>
                                        <input type="text" id="email" name="email" value="{{ old('email') }}" placeholder="Email, Username, atau NISN" autocomplete="username" required autofocus
                                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                                        <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                                            Khusus <strong>Siswa</strong>: wajib login melalui <strong>Aplikasi APK</strong> (login pertama menggunakan <strong>NISN</strong> sebagai Username &amp; Kata Sandi, lalu wajib ganti sandi).
                                        </p>
                                    </div>
                                    <!-- Password -->
                                    <div>
                                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                                            Kata Sandi<span class="text-error-500">*</span>
                                        </label>
                                        <div x-data="{ showPassword: false }" class="relative">
                                            <input :type="showPassword ? 'text' : 'password'" id="password" name="password" autocomplete="current-password" required
                                                placeholder="Masukkan kata sandi"
                                                class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent py-2.5 pe-11 ps-4 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                                            <span @click="showPassword = !showPassword"
                                                class="absolute top-1/2 right-4 z-30 -translate-y-1/2 cursor-pointer text-gray-500 dark:text-gray-400">
                                                <svg x-show="!showPassword" class="fill-current" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                    <path fill-rule="evenodd" clip-rule="evenodd" d="M10.0002 13.8619C7.23361 13.8619 4.86803 12.1372 3.92328 9.70241C4.86804 7.26761 7.23361 5.54297 10.0002 5.54297C12.7667 5.54297 15.1323 7.26762 16.0771 9.70243C15.1323 12.1372 12.7667 13.8619 10.0002 13.8619ZM10.0002 4.04297C6.48191 4.04297 3.49489 6.30917 2.4155 9.4593C2.3615 9.61687 2.3615 9.78794 2.41549 9.94552C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C13.5184 15.3619 16.5055 13.0957 17.5849 9.94555C17.6389 9.78797 17.6389 9.6169 17.5849 9.45932C16.5055 6.30919 13.5184 4.04297 10.0002 4.04297ZM9.99151 7.84413C8.96527 7.84413 8.13333 8.67606 8.13333 9.70231C8.13333 10.7286 8.96527 11.5605 9.99151 11.5605H10.0064C11.0326 11.5605 11.8646 10.7286 11.8646 9.70231C11.8646 8.67606 11.0326 7.84413 10.0064 7.84413H9.99151Z" fill="#98A2B3" />
                                                </svg>
                                                <svg x-show="showPassword" class="fill-current" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                    <path fill-rule="evenodd" clip-rule="evenodd"
                                                        d="M4.63803 3.57709C4.34513 3.2842 3.87026 3.2842 3.57737 3.57709C3.28447 3.86999 3.28447 4.34486 3.57737 4.63775L4.85323 5.91362C3.74609 6.84199 2.89363 8.06395 2.4155 9.45936C2.3615 9.61694 2.3615 9.78801 2.41549 9.94558C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C11.255 15.3619 12.4422 15.0737 13.4994 14.5598L15.3625 16.4229C15.6554 16.7158 16.1302 16.7158 16.4231 16.4229C16.716 16.13 16.716 15.6551 16.4231 15.3622L4.63803 3.57709ZM12.3608 13.4212L10.4475 11.5079C10.3061 11.5423 10.1584 11.5606 10.0064 11.5606H9.99151C8.96527 11.5606 8.13333 10.7286 8.13333 9.70237C8.13333 9.5461 8.15262 9.39434 8.18895 9.24933L5.91885 6.97923C5.03505 7.69015 4.34057 8.62704 3.92328 9.70247C4.86803 12.1373 7.23361 13.8619 10.0002 13.8619C10.8326 13.8619 11.6287 13.7058 12.3608 13.4212ZM16.0771 9.70249C15.7843 10.4569 15.3552 11.1432 14.8199 11.7311L15.8813 12.7925C16.6329 11.9813 17.2187 11.0143 17.5849 9.94561C17.6389 9.78803 17.6389 9.61696 17.5849 9.45938C16.5055 6.30925 13.5184 4.04303 10.0002 4.04303C9.13525 4.04303 8.30244 4.17999 7.52218 4.43338L8.75139 5.66259C9.1556 5.58413 9.57311 5.54303 10.0002 5.54303C12.7667 5.54303 15.1323 7.26768 16.0771 9.70249Z"
                                                        fill="#98A2B3" />
                                                </svg>
                                            </span>
                                        </div>
                                    </div>
                                    <!-- Kode Keamanan (CAPTCHA) -->
                                    @php
                                        $captchaCode = (string) session('captcha_login_code', '');
                                        if (strlen($captchaCode) !== 5) {
                                            $chars = '23456789ABCDEFGHKLMNPRSTUVWXY';
                                            $captchaCode = '';
                                            for ($i = 0; $i < 5; $i++) {
                                                $captchaCode .= $chars[random_int(0, strlen($chars) - 1)];
                                            }
                                            session(['captcha_login_code' => $captchaCode]);
                                        }
                                    @endphp
                                    <div x-data="{
                                            code: '{{ $captchaCode }}',
                                            loading: false,
                                            async refresh() {
                                                this.loading = true;
                                                try {
                                                    const r = await fetch('{{ route('signin.captcha') }}', { cache: 'no-store' });
                                                    const j = await r.json();
                                                    if (j && j.code) this.code = j.code;
                                                } catch (_) {}
                                                this.loading = false;
                                            }
                                        }">
                                        <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                                            Kode Keamanan (CAPTCHA)<span class="text-error-500">*</span>
                                        </label>
                                        <div class="mb-2.5 flex items-center gap-2.5">
                                            <div class="relative select-none overflow-hidden rounded-lg border border-gray-300 bg-gray-100 px-4 py-2 text-center font-mono text-lg font-extrabold tracking-[0.35em] text-gray-800 shadow-inner dark:border-gray-700 dark:bg-gray-800 dark:text-white min-w-[155px]"
                                                 aria-label="Kode Keamanan">
                                                <span class="pointer-events-none absolute inset-x-0 top-1/2 h-px -rotate-6 bg-gray-400/50 dark:bg-gray-500/50"></span>
                                                <span class="relative z-10 inline-block -rotate-2" x-text="code">{{ $captchaCode }}</span>
                                            </div>
                                            <button type="button" @click="refresh()" :disabled="loading" title="Ganti Kode Keamanan"
                                                class="inline-flex h-10 items-center justify-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer transition">
                                                <svg class="size-4" :class="loading ? 'animate-spin' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                                </svg>
                                                <span>Ganti</span>
                                            </button>
                                        </div>
                                        <input type="text" name="captcha_ans" required autocomplete="off" maxlength="10"
                                            placeholder="Masukkan 5 karakter kode di atas"
                                            class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm uppercase tracking-wider text-gray-800 placeholder:normal-case placeholder:tracking-normal placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                                    </div>
                                    <!-- Checkbox -->
                                    <div class="flex items-center justify-between">
                                        <div x-data="{ checkboxToggle: true }">
                                            <label for="checkboxLabelOne"
                                                class="flex cursor-pointer items-center text-sm font-normal text-gray-700 select-none dark:text-gray-400">
                                                <div class="relative">
                                                    <input type="checkbox" id="checkboxLabelOne" name="remember" value="1" checked class="sr-only" @change="checkboxToggle = !checkboxToggle" />
                                                    <div :class="checkboxToggle ? 'border-brand-500 bg-brand-500' :
                                                        'bg-transparent border-gray-300 dark:border-gray-700'"
                                                        class="me-3 flex h-5 w-5 items-center justify-center rounded-md border-[1.25px]">
                                                        <span :class="checkboxToggle ? '' : 'opacity-0'">
                                                            <svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                                <path d="M11.6666 3.5L5.24992 9.91667L2.33325 7" stroke="white" stroke-width="1.94437" stroke-linecap="round" stroke-linejoin="round" />
                                                            </svg>
                                                        </span>
                                                    </div>
                                                </div>
                                                Ingat saya
                                            </label>
                                        </div>
                                    </div>
                                    <!-- Button -->
                                    <div>
                                        <button
                                            class="bg-brand-500 shadow-theme-xs hover:bg-brand-600 flex w-full items-center justify-center rounded-lg px-4 py-3 text-sm font-medium text-white transition">
                                            Masuk
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-brand-950 relative hidden h-full w-full items-center lg:grid lg:w-1/2 dark:bg-white/5">
                <div class="z-1 flex items-center justify-center">
                    <!-- ===== Common Grid Shape Start ===== -->
                    <x-common.common-grid-shape/>
                    @php
                        $schoolProfile = \Illuminate\Support\Facades\DB::table('school_identity')->first();
                        $schoolName = data_get($schoolProfile, 'nama_sekolah', 'Sekolah');
                        $sliderImage = trim((string) (\Illuminate\Support\Facades\DB::table('sliders')->where('status', 'Active')->orderBy('order_index')->value('image') ?? ''));
                        $sliderImageUrl = null;
                        if ($sliderImage !== '') {
                            if (str_starts_with($sliderImage, 'http://') || str_starts_with($sliderImage, 'https://')) {
                                $sliderImageUrl = $sliderImage;
                            } else {
                                $cleanSlider = ltrim($sliderImage, '/');
                                foreach (["uploads/image_sliders/{$cleanSlider}", "uploads/sliders/{$cleanSlider}", $cleanSlider, "uploads/{$cleanSlider}"] as $sCand) {
                                    if (is_file(public_path($sCand))) {
                                        $sliderImageUrl = asset($sCand);
                                        break;
                                    }
                                }
                            }
                        }
                    @endphp
                    <div class="flex h-full w-full flex-col items-center justify-center px-10 py-12 text-center">
                        @if ($sliderImageUrl)
                            <img class="mb-6 h-[min(70vh,680px)] w-full rounded-2xl object-cover shadow-theme-lg" src="{{ $sliderImageUrl }}" alt="{{ $schoolName }}" />
                        @endif
                        <a href="/" class="mb-3 block text-3xl font-semibold text-white">{{ $schoolName }}</a>
                    </div>
                </div>
            </div>
            <!-- Toggler -->
            <div class="fixed right-6 bottom-6 z-50">
                <button
                    class="bg-brand-500 hover:bg-brand-600 inline-flex size-14 items-center justify-center rounded-full text-white transition-colors"
                    @click.prevent="$store.theme.toggle()">
                    <svg class="hidden fill-current dark:block" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"> <path fill-rule="evenodd" clip-rule="evenodd" d="M9.99998 1.5415C10.4142 1.5415 10.75 1.87729 10.75 2.2915V3.5415C10.75 3.95572 10.4142 4.2915 9.99998 4.2915C9.58577 4.2915 9.24998 3.95572 9.24998 3.5415V2.2915C9.24998 1.87729 9.58577 1.5415 9.99998 1.5415ZM10.0009 6.79327C8.22978 6.79327 6.79402 8.22904 6.79402 10.0001C6.79402 11.7712 8.22978 13.207 10.0009 13.207C11.772 13.207 13.2078 11.7712 13.2078 10.0001C13.2078 8.22904 11.772 6.79327 10.0009 6.79327ZM5.29402 10.0001C5.29402 7.40061 7.40135 5.29327 10.0009 5.29327C12.6004 5.29327 14.7078 7.40061 14.7078 10.0001C14.7078 12.5997 12.6004 14.707 10.0009 14.707C7.40135 14.707 5.29402 12.5997 5.29402 10.0001ZM15.9813 5.08035C16.2742 4.78746 16.2742 4.31258 15.9813 4.01969C15.6884 3.7268 15.2135 3.7268 14.9207 4.01969L14.0368 4.90357C13.7439 5.19647 13.7439 5.67134 14.0368 5.96423C14.3297 6.25713 14.8045 6.25713 15.0974 5.96423L15.9813 5.08035ZM18.4577 10.0001C18.4577 10.4143 18.1219 10.7501 17.7077 10.7501H16.4577C16.0435 10.7501 15.7077 10.4143 15.7077 10.0001C15.7077 9.58592 16.0435 9.25013 16.4577 9.25013H17.7077C18.1219 9.25013 18.4577 9.58592 18.4577 10.0001ZM14.9207 15.9806C15.2135 16.2735 15.6884 16.2735 15.9813 15.9806C16.2742 15.6877 16.2742 15.2128 15.9813 14.9199L15.0974 14.036C14.8045 13.7431 14.3297 13.7431 14.0368 14.036C13.7439 14.3289 13.7439 14.8038 14.0368 15.0967L14.9207 15.9806ZM9.99998 15.7088C10.4142 15.7088 10.75 16.0445 10.75 16.4588V17.7088C10.75 18.123 10.4142 18.4588 9.99998 18.4588C9.58577 18.4588 9.24998 18.123 9.24998 17.7088V16.4588C9.24998 16.0445 9.58577 15.7088 9.99998 15.7088ZM5.96356 15.0972C6.25646 14.8043 6.25646 14.3295 5.96356 14.0366C5.67067 13.7437 5.1958 13.7437 4.9029 14.0366L4.01902 14.9204C3.72613 15.2133 3.72613 15.6882 4.01902 15.9811C4.31191 16.274 4.78679 16.274 5.07968 15.9811L5.96356 15.0972ZM4.29224 10.0001C4.29224 10.4143 3.95645 10.7501 3.54224 10.7501H2.29224C1.87802 10.7501 1.54224 10.4143 1.54224 10.0001C1.54224 9.58592 1.87802 9.25013 2.29224 9.25013H3.54224C3.95645 9.25013 4.29224 9.58592 4.29224 10.0001ZM4.9029 5.9637C5.1958 6.25659 5.67067 6.25659 5.96356 5.9637C6.25646 5.6708 6.25646 5.19593 5.96356 4.90303L5.07968 4.01915C4.78679 3.72626 4.31191 3.72626 4.01902 4.01915C3.72613 4.31204 3.72613 4.78692 4.01902 5.07981L4.9029 5.9637Z" fill="" />
                    </svg>
                    <svg class="fill-current dark:hidden" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M17.4547 11.97L18.1799 12.1611C18.265 11.8383 18.1265 11.4982 17.8401 11.3266C17.5538 11.1551 17.1885 11.1934 16.944 11.4207L17.4547 11.97ZM8.0306 2.5459L8.57989 3.05657C8.80718 2.81209 8.84554 2.44682 8.67398 2.16046C8.50243 1.8741 8.16227 1.73559 7.83948 1.82066L8.0306 2.5459ZM12.9154 13.0035C9.64678 13.0035 6.99707 10.3538 6.99707 7.08524H5.49707C5.49707 11.1823 8.81835 14.5035 12.9154 14.5035V13.0035ZM16.944 11.4207C15.8869 12.4035 14.4721 13.0035 12.9154 13.0035V14.5035C14.8657 14.5035 16.6418 13.7499 17.9654 12.5193L16.944 11.4207ZM16.7295 11.7789C15.9437 14.7607 13.2277 16.9586 10.0003 16.9586V18.4586C13.9257 18.4586 17.2249 15.7853 18.1799 12.1611L16.7295 11.7789ZM10.0003 16.9586C6.15734 16.9586 3.04199 13.8433 3.04199 10.0003H1.54199C1.54199 14.6717 5.32892 18.4586 10.0003 18.4586V16.9586ZM3.04199 10.0003C3.04199 6.77289 5.23988 4.05695 8.22173 3.27114L7.83948 1.82066C4.21532 2.77574 1.54199 6.07486 1.54199 10.0003H3.04199ZM6.99707 7.08524C6.99707 5.52854 7.5971 4.11366 8.57989 3.05657L7.48132 2.03522C6.25073 3.35885 5.49707 5.13487 5.49707 7.08524H6.99707Z" fill="" />
                    </svg>
                </button>
            </div>
        </div>
    </div>
@endsection
