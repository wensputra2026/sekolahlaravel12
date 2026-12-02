@php
    $toastType = null;
    $toastMsg = null;
    if (session('success')) {
        $toastType = 'success';
        $toastMsg = (string) session('success');
    } elseif (session('error')) {
        $toastType = 'error';
        $toastMsg = (string) session('error');
    } elseif (session('warning')) {
        $toastType = 'warning';
        $toastMsg = (string) session('warning');
    } elseif (isset($errors) && $errors->any()) {
        $toastType = 'error';
        $toastMsg = (string) $errors->first();
    }
    $isValidationToast = isset($errors) && $errors->any() && !session('success') && !session('error') && !session('warning');
@endphp

@if($toastMsg)
<div
    id="global-flash-toast"
    data-toast-type="{{ $toastType }}"
    data-toast-msg="{{ $toastMsg }}"
    data-toast-validation="{{ $isValidationToast ? '1' : '0' }}"
    x-data="{ show: true }"
    x-init="setTimeout(() => show = false, 4800)"
    x-show="show"
    x-cloak
    x-transition:enter="transition ease-out duration-250"
    x-transition:enter-start="opacity-0 translate-y-3 scale-95"
    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
    x-transition:leave="transition ease-in duration-200"
    x-transition:leave-start="opacity-100 translate-y-0 scale-100"
    x-transition:leave-end="opacity-0 translate-y-2 scale-95"
    role="status"
    class="fixed {{ str_contains((string) request()->userAgent(), 'SMANBenlutuApp') ? 'bottom-24' : 'bottom-5' }} end-4 md:end-5 z-99999 w-[calc(100vw-2rem)] max-w-sm rounded-2xl border p-4 shadow-theme-xl backdrop-blur-md
        {{ $toastType === 'success' ? 'border-success-200 bg-white/95 dark:border-success-500/30 dark:bg-gray-900/95' : '' }}
        {{ $toastType === 'error' ? 'border-error-200 bg-white/95 dark:border-error-500/30 dark:bg-gray-900/95' : '' }}
        {{ $toastType === 'warning' ? 'border-warning-200 bg-white/95 dark:border-warning-500/30 dark:bg-gray-900/95' : '' }}">
    <div class="flex items-start gap-3">
        <span class="flex size-8 shrink-0 items-center justify-center rounded-xl text-white
            {{ $toastType === 'success' ? 'bg-success-500' : ($toastType === 'warning' ? 'bg-warning-500' : 'bg-error-500') }}">
            @if($toastType === 'success')
                <x-svg.check class="size-4" />
            @else
                <x-svg.alert class="size-4" />
            @endif
        </span>
        <div class="flex-1 min-w-0 text-start">
            <p class="text-xs font-bold uppercase tracking-wider
                {{ $toastType === 'success' ? 'text-success-600 dark:text-success-400' : ($toastType === 'warning' ? 'text-warning-600 dark:text-warning-400' : 'text-error-600 dark:text-error-400') }}">
                {{ $toastType === 'success' ? 'Berhasil' : ($toastType === 'warning' ? 'Perhatian' : 'Gagal') }}
            </p>
            <p class="mt-0.5 text-xs sm:text-sm font-medium text-gray-800 dark:text-white/90 leading-snug">{{ $toastMsg }}</p>
        </div>
        <button type="button" @click="show = false" class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-800 dark:hover:text-gray-200 cursor-pointer" aria-label="Tutup">
            <x-svg.x class="size-4" />
        </button>
    </div>
</div>
@endif

<script>
    window.__dedupeInlineAlerts = function (root) {
        const toast = document.getElementById('global-flash-toast');
        if (!toast || toast.dataset.toastValidation === '1') return;

        const norm = (s) => String(s || '').replace(/[×✕]/g, '').replace(/\s+/g, ' ').trim();
        const targetMsg = norm(toast.dataset.toastMsg);
        if (!targetMsg) return;

        const scope = root || document.getElementById('main-content') || document;
        const candidates = scope.querySelectorAll(
            '[role="alert"], [class*="bg-success-50"], [class*="bg-emerald-50"], [class*="bg-green-50"], [class*="bg-error-50"], [class*="bg-red-50"], [class*="bg-warning-50"], [class*="bg-amber-50"]'
        );

        candidates.forEach(function (el) {
            if (!el || el.id === 'global-flash-toast' || el.closest('#global-flash-toast')) return;
            if (el.hasAttribute('data-keep-inline-alert')) return;
            if (el.querySelector('input, select, textarea, table, form, ul')) return;
            const txt = norm(el.textContent);
            if (txt === targetMsg) {
                el.style.display = 'none';
            }
        });
    };

    document.addEventListener('DOMContentLoaded', function () {
        window.__dedupeInlineAlerts(document.getElementById('main-content') || document);
    });
</script>
