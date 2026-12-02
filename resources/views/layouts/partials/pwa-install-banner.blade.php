@if(auth()->check() && (auth()->user()->isGtk() || auth()->user()->isSiswa()))
<div id="pwa-install-banner"
     x-data="{
        visible: false,
        isIos: false,
        canPrompt: false,
        deferredPrompt: null,
        init() {
            const ua = navigator.userAgent || '';
            if (ua.includes('SMANBenlutuApp')) return;
            if (window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true) return;
            const dismissedUntil = parseInt(localStorage.getItem('pwaBannerDismissedUntil') || '0', 10);
            if (Date.now() < dismissedUntil) return;

            this.isIos = /iPhone|iPad|iPod/i.test(ua) && !window.MSStream;
            if (this.isIos) {
                this.visible = true;
            }
            window.addEventListener('beforeinstallprompt', (e) => {
                e.preventDefault();
                this.deferredPrompt = e;
                this.canPrompt = true;
                this.visible = true;
            });
        },
        async installPwa() {
            if (!this.deferredPrompt) return;
            this.deferredPrompt.prompt();
            try { await this.deferredPrompt.userChoice; } catch (_) {}
            this.deferredPrompt = null;
            this.visible = false;
        },
        dismiss() {
            this.visible = false;
            localStorage.setItem('pwaBannerDismissedUntil', String(Date.now() + 7 * 86400 * 1000));
        }
     }"
     x-show="visible"
     x-cloak
     class="md:hidden border-b border-brand-200/70 bg-brand-50/90 px-4 py-2.5 text-xs text-brand-950 dark:border-brand-500/20 dark:bg-brand-500/10 dark:text-brand-100">
    <div class="flex items-center justify-between gap-2.5">
        <div class="min-w-0 flex-1">
            <p class="font-bold leading-snug">Pasang Aplikasi Portal Sekolah</p>
            <p x-show="isIos" class="mt-0.5 text-[11px] text-brand-800 dark:text-brand-200/80">
                Ketuk ikon <strong>Bagikan (Share)</strong> di Safari lalu pilih <strong>Tambah ke Layar Utama</strong>.
            </p>
            <p x-show="!isIos" class="mt-0.5 text-[11px] text-brand-800 dark:text-brand-200/80">
                Akses absensi &amp; jadwal lebih cepat langsung dari layar utama HP Anda.
            </p>
        </div>
        <div class="flex items-center gap-1.5 shrink-0">
            <button type="button" x-show="canPrompt" @click="installPwa()"
                class="rounded-lg bg-brand-600 px-3 py-1.5 text-[11px] font-bold text-white shadow-theme-xs hover:bg-brand-700 cursor-pointer">
                Pasang
            </button>
            <a x-show="!isIos" href="{{ route('public.download_apk') }}" data-no-spa
                class="rounded-lg border border-brand-300 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-brand-700 dark:border-brand-500/40 dark:bg-gray-900 dark:text-brand-300">
                APK
            </a>
            <button type="button" @click="dismiss()" aria-label="Tutup"
                class="rounded-lg p-1 text-brand-600/80 hover:bg-brand-100 dark:text-brand-300 dark:hover:bg-brand-500/20 cursor-pointer">
                <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
    </div>
</div>
@endif
