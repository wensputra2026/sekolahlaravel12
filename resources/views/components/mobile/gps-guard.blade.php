@php
    $isAbsensiScreen = request()->is('gtk/absensi*', 'siswa/absensi*', 'app', 'app/*');
    $shouldGuardGps = auth()->check() && (is_native_mobile_app(request()) || $isAbsensiScreen);
@endphp

@if($shouldGuardGps)
<div id="gps-guard-wrapper"
     x-data="smanbenGpsGuard({
        isNativeApk: {{ is_native_mobile_app(request()) ? 'true' : 'false' }},
        isAbsensiPage: {{ request()->is('gtk/absensi*', 'siswa/absensi*') ? 'true' : 'false' }}
     })"
     x-init="init()"
     x-cloak>
    <!-- Prominent Top Warning Banner when GPS / Location Permission is OFF -->
    <div x-show="needsGps && !dismissed"
         x-transition
         role="alert"
         class="fixed inset-x-3 top-3 sm:inset-x-auto sm:end-5 sm:top-5 sm:w-[430px] z-99998 rounded-2xl border-2 border-error-400 bg-white/98 p-4 shadow-2xl backdrop-blur-md dark:border-error-500/60 dark:bg-gray-900/98">
        <div class="flex items-start gap-3">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-error-100 text-error-600 dark:bg-error-500/20 dark:text-error-400 animate-pulse">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                </svg>
            </span>
            <div class="min-w-0 flex-1">
                <div class="flex items-center justify-between gap-2">
                    <h4 class="text-xs sm:text-sm font-extrabold text-error-700 dark:text-error-300">
                        Wajib Aktifkan &amp; Izinkan GPS
                    </h4>
                    <button x-show="!isAbsensiPage" type="button" @click="dismissed = true"
                        class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-800 cursor-pointer"
                        title="Tutup sementara">
                        <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <p class="mt-1 text-[11px] sm:text-xs text-gray-600 dark:text-gray-300 leading-relaxed" x-text="reasonText"></p>

                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <template x-if="hasNativeGpsBridge">
                        <div class="flex flex-wrap gap-2">
                            <button x-show="!nativePermOk" type="button" @click="triggerNativePermission()"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-error-600 px-3 py-1.5 text-[11px] font-bold text-white shadow-xs hover:bg-error-700 transition cursor-pointer">
                                <span>Izinkan Lokasi</span>
                            </button>
                            <button x-show="nativePermOk && !nativeGpsOk" type="button" @click="triggerNativeLocationSettings()"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-error-600 px-3 py-1.5 text-[11px] font-bold text-white shadow-xs hover:bg-error-700 transition cursor-pointer">
                                <span>Aktifkan GPS HP</span>
                            </button>
                            <button type="button" @click="recheck(true)"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-gray-50 px-3 py-1.5 text-[11px] font-semibold text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 cursor-pointer">
                                <span>Periksa Ulang</span>
                            </button>
                        </div>
                    </template>
                    <template x-if="!hasNativeGpsBridge">
                        <div class="flex flex-wrap gap-2">
                            <button type="button" @click="recheck(true)"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-error-600 px-3.5 py-1.5 text-[11px] font-bold text-white shadow-xs hover:bg-error-700 transition cursor-pointer">
                                <span>Aktifkan / Periksa Ulang GPS</span>
                            </button>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
window.smanbenGpsGuard = window.smanbenGpsGuard || function (cfg) {
    return {
        isNativeApk: Boolean(cfg.isNativeApk),
        isAbsensiPage: Boolean(cfg.isAbsensiPage),
        needsGps: false,
        dismissed: false,
        hasNativeGpsBridge: false,
        nativePermOk: true,
        nativeGpsOk: true,
        reasonText: 'GPS perangkat belum aktif atau izin lokasi aplikasi belum diberikan. Aktifkan GPS agar absensi sekolah berfungsi.',
        timer: null,

        init() {
            this.hasNativeGpsBridge = !!(window.SMANBenApp && typeof window.SMANBenApp.isGpsReady === 'function');
            setTimeout(() => this.recheck(false), 1200);
            this.timer = setInterval(() => {
                if (document.visibilityState === 'visible') {
                    this.recheck(false);
                }
            }, 15000);
            window.addEventListener('focus', () => this.recheck(false));
        },

        triggerNativePermission() {
            try {
                if (window.SMANBenApp && typeof window.SMANBenApp.requestLocationPermission === 'function') {
                    window.SMANBenApp.requestLocationPermission();
                }
            } catch (_) {}
        },

        triggerNativeLocationSettings() {
            try {
                if (window.SMANBenApp && typeof window.SMANBenApp.openLocationSettings === 'function') {
                    window.SMANBenApp.openLocationSettings();
                }
            } catch (_) {}
        },

        recheck(manualRetry) {
            if (manualRetry) {
                this.dismissed = false;
            }

            if (this.hasNativeGpsBridge) {
                try {
                    this.nativePermOk = Boolean(window.SMANBenApp.isLocationPermissionGranted());
                    this.nativeGpsOk = Boolean(window.SMANBenApp.isGpsProviderEnabled());
                    if (!this.nativePermOk) {
                        this.needsGps = true;
                        this.reasonText = 'Izin Lokasi APK belum diaktifkan. Ketuk "Izinkan Lokasi" agar absensi radius sekolah dapat berjalan.';
                        return;
                    }
                    if (!this.nativeGpsOk) {
                        this.needsGps = true;
                        this.reasonText = 'GPS / Layanan Lokasi HP sedang mati. Ketuk "Aktifkan GPS HP" lalu hidupkan Lokasi.';
                        return;
                    }
                    this.needsGps = false;
                    return;
                } catch (_) {}
            }

            if (!navigator.geolocation) {
                this.needsGps = true;
                this.reasonText = 'Perangkat/WebView tidak mendukung layanan GPS. Gunakan aplikasi resmi SMAN Benlutu dengan GPS aktif.';
                return;
            }

            navigator.geolocation.getCurrentPosition(
                () => {
                    this.needsGps = false;
                },
                (err) => {
                    this.needsGps = true;
                    if (err && err.code === 1) {
                        this.reasonText = 'Izin Lokasi aplikasi belum diberikan. Ketuk tombol di bawah atau buka Pengaturan HP -> Aplikasi -> SMAN Benlutu -> Izin -> Lokasi -> Izinkan.';
                    } else {
                        this.reasonText = 'GPS HP belum aktif atau sinyal lokasi belum ditemukan. Aktifkan Lokasi/GPS di bilah cepat HP Anda lalu ketuk Periksa Ulang.';
                    }
                },
                { enableHighAccuracy: false, timeout: 7000, maximumAge: 30000 }
            );
        }
    };
};
</script>
@endif
