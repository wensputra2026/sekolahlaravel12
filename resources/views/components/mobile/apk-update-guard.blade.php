@php
    $apkStatus = app(\App\Services\MobileAppService::class)->inspectClientApkStatus(request()->userAgent());
@endphp

@if($apkStatus['is_apk'] && $apkStatus['has_apk'])
<div x-data="{
        installedVer: @js($apkStatus['installed_version']),
        installedCode: 0,
        latestVer: @js($apkStatus['latest_version']),
        latestCode: {{ (int) $apkStatus['latest_code'] }},
        needsUpdate: {{ $apkStatus['needs_update'] ? 'true' : 'false' }},
        forceUpdate: {{ $apkStatus['force_update'] ? 'true' : 'false' }},
        showModal: false,
        apkUrl: @js($apkStatus['apk_url']),
        sizeHuman: @js($apkStatus['file_size_human']),
        changelog: @js($apkStatus['changelog']),
        init() {
            const bridge = window.SMANBenApp;
            if (bridge && typeof bridge.getVersionCode === 'function') {
                const vc = Number(bridge.getVersionCode() || 0);
                if (vc > 0) {
                    this.installedCode = vc;
                    if (typeof bridge.getVersionName === 'function') {
                        const vn = bridge.getVersionName();
                        if (vn) this.installedVer = vn;
                    }
                    this.needsUpdate = vc < this.latestCode;
                }
            }
            if (this.needsUpdate) {
                const dismissKey = 'smanben_apk_modal_seen_' + this.latestCode;
                if (this.forceUpdate || sessionStorage.getItem(dismissKey) !== '1') {
                    this.showModal = true;
                }
            }
        },
        dismissModal() {
            if (this.forceUpdate) return;
            this.showModal = false;
            try { sessionStorage.setItem('smanben_apk_modal_seen_' + this.latestCode, '1'); } catch (e) {}
        },
        triggerUpdate() {
            if (window.SMANBenApp && typeof window.SMANBenApp.checkForUpdate === 'function') {
                window.SMANBenApp.checkForUpdate();
                return;
            }
            window.location.href = this.apkUrl;
        }
     }">

    {{-- Sticky Top Update Notice Banner (visible on all mobile screens whenever an older APK is detected) --}}
    <div x-show="needsUpdate" x-cloak
         class="sticky top-0 z-9999 flex items-center justify-between gap-2.5 bg-warning-400 px-3.5 py-2.5 text-gray-950 shadow-theme-sm">
        <div class="min-w-0 flex-1">
            <p class="text-xs font-extrabold leading-tight truncate">
                Update APK Tersedia: v<span x-text="latestVer"></span> (Build <span x-text="latestCode"></span>)
            </p>
            <p class="text-[11px] font-semibold text-gray-900/80 truncate">
                Versi di perangkat Anda: v<span x-text="installedVer"></span> &bull; <span x-text="sizeHuman"></span>
            </p>
        </div>
        <button type="button" @click="triggerUpdate()"
            class="shrink-0 rounded-xl bg-brand-900 px-3 py-1.5 text-[11px] font-extrabold text-white shadow-theme-xs active:scale-95 transition cursor-pointer">
            Perbarui
        </button>
    </div>

    {{-- In-App Update Notification Modal (works even on older APKs v1.0.0 - v1.4.0) --}}
    <div x-show="showModal && needsUpdate" x-cloak
         class="fixed inset-0 z-999999 flex items-center justify-center p-4 bg-gray-950/75 backdrop-blur-xs">
        <div class="w-full max-w-sm rounded-2xl border border-warning-300/40 bg-white p-5 shadow-theme-xl dark:border-gray-700 dark:bg-gray-900 space-y-4">
            <div class="flex items-start gap-3">
                <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-brand-900 text-warning-400">
                    <svg class="size-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <span class="inline-block rounded-full bg-warning-100 px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wider text-warning-800 dark:bg-warning-500/20 dark:text-warning-300">
                        Pembaruan Aplikasi
                    </span>
                    <h3 class="mt-1 text-base font-extrabold text-gray-900 dark:text-white">
                        SMAN Benlutu Mobile v<span x-text="latestVer"></span>
                    </h3>
                </div>
            </div>

            <div class="rounded-xl bg-gray-50 p-3 text-xs space-y-1 dark:bg-gray-800/70">
                <div class="flex justify-between gap-2">
                    <span class="text-gray-500 dark:text-gray-400">Versi terpasang Anda:</span>
                    <strong class="font-mono text-error-600 dark:text-error-400">v<span x-text="installedVer"></span></strong>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-gray-500 dark:text-gray-400">Versi terbaru:</span>
                    <strong class="font-mono text-success-700 dark:text-success-400">v<span x-text="latestVer"></span> (Build <span x-text="latestCode"></span>)</strong>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-gray-500 dark:text-gray-400">Ukuran paket:</span>
                    <strong class="text-gray-800 dark:text-gray-200" x-text="sizeHuman"></strong>
                </div>
            </div>

            <div class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                <strong class="block text-gray-800 dark:text-white mb-0.5">Catatan Pembaruan:</strong>
                <span x-text="changelog"></span>
            </div>

            <div class="flex flex-col gap-2 pt-1">
                <button type="button" @click="triggerUpdate()"
                    class="w-full rounded-xl bg-brand-600 py-3 text-xs font-extrabold text-white hover:bg-brand-700 shadow-theme-sm active:scale-[0.99] transition cursor-pointer">
                    Unduh &amp; Perbarui Sekarang
                </button>
                <button type="button" x-show="!forceUpdate" @click="dismissModal()"
                    class="w-full rounded-xl border border-gray-200 bg-white py-2.5 text-xs font-bold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 cursor-pointer">
                    Ingatkan Nanti
                </button>
            </div>
        </div>
    </div>
</div>
@endif
