<div
    x-data="{
        isOpen: false,
        action: '',
        method: 'POST',
        title: 'Konfirmasi Tindakan',
        message: 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
        variant: 'destructive',
        confirmText: 'Lanjutkan',
        cancelText: 'Batal',
        targetForm: null,
        openModal(detail) {
            this.action = detail.action || '';
            this.method = detail.method || 'POST';
            this.title = detail.title || (detail.variant === 'destructive' ? 'Konfirmasi Hapus Data' : 'Konfirmasi Tindakan');
            this.message = detail.message || 'Apakah Anda yakin ingin melanjutkan?';
            this.variant = detail.variant || 'destructive';
            this.confirmText = detail.confirmText || (detail.variant === 'destructive' ? 'Hapus Data' : 'Lanjutkan');
            this.cancelText = detail.cancelText || 'Batal';
            this.targetForm = detail.targetForm || null;
            this.isOpen = true;
        },
        closeModal() {
            this.isOpen = false;
            this.targetForm = null;
        },
        handleSubmit(e) {
            const latestCsrf = document.querySelector('meta[name=csrf-token]')?.getAttribute('content');
            if (latestCsrf) {
                const formEl = this.targetForm || e.target;
                const tokenInput = formEl?.querySelector('input[name=_token]');
                if (tokenInput) tokenInput.value = latestCsrf;
            }
            if (this.targetForm) {
                e.preventDefault();
                this.targetForm.dataset.confirmed = '1';
                this.isOpen = false;
                this.targetForm.submit();
            }
        }
    }"
    @open-confirm-modal.window="openModal($event.detail)"
    @keydown.escape.window="closeModal()"
    x-cloak
>
    <!-- Modal Backdrop & Container -->
    <div
        x-show="isOpen"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-99999 flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-xs"
        @click.self="closeModal()"
        aria-modal="true"
        role="dialog"
    >
        <!-- Modal Card Dialog -->
        <div
            x-show="isOpen"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-4 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 translate-y-4 scale-95"
            class="relative w-full max-w-md overflow-hidden rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xl dark:border-gray-800 dark:bg-gray-900"
        >
            <!-- Close X Button -->
            <button
                type="button"
                @click="closeModal()"
                class="absolute end-4 top-4 rounded-lg p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-800 dark:hover:text-gray-200 cursor-pointer"
            >
                <x-svg.x class="size-5" />
            </button>

            <!-- Icon & Header Section -->
            <div class="flex items-start gap-4">
                <!-- Destructive Icon -->
                <template x-if="variant === 'destructive'">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-400 shadow-sm">
                        <x-svg.trash-bin class="size-6" />
                    </span>
                </template>

                <!-- Warning / Logout Icon -->
                <template x-if="variant === 'warning' || variant === 'logout'">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-warning-50 text-warning-600 dark:bg-warning-500/15 dark:text-warning-400 shadow-sm">
                        <x-svg.log-out class="size-6" />
                    </span>
                </template>

                <!-- Info / Primary Icon -->
                <template x-if="variant === 'info' || variant === 'primary'">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400 shadow-sm">
                        <x-svg.info-circle class="size-6" />
                    </span>
                </template>

                <div class="text-start pe-6">
                    <h3 class="text-base font-bold text-gray-900 dark:text-white" x-text="title"></h3>
                    <p class="mt-1 text-xs sm:text-sm text-gray-500 dark:text-gray-400" x-text="message"></p>
                </div>
            </div>

            <!-- TailAdmin Alert Box Inside Modal -->
            <div class="mt-4">
                <template x-if="variant === 'destructive'">
                    <div class="rounded-xl border border-error-200 bg-error-50/70 p-3 text-xs text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300 flex items-center gap-2.5">
                        <x-svg.octagon-alert class="size-4 text-error-500 shrink-0" />
                        <span>Data yang sudah dihapus tidak dapat dipulihkan kembali dari sistem.</span>
                    </div>
                </template>
                <template x-if="variant === 'logout'">
                    <div class="rounded-xl border border-warning-200 bg-warning-50/70 p-3 text-xs text-warning-800 dark:border-warning-500/20 dark:bg-warning-500/10 dark:text-warning-300 flex items-center gap-2.5">
                        <x-svg.alert class="size-4 text-warning-500 shrink-0" />
                        <span>Sesi aktif Anda akan ditutup. Anda harus login kembali untuk mengakses panel.</span>
                    </div>
                </template>
            </div>

            <!-- Modal Action Buttons Form -->
            <form :action="action" :method="method === 'GET' ? 'GET' : 'POST'" @submit="handleSubmit($event)" class="mt-6 flex items-center justify-end gap-3">
                @csrf
                <template x-if="method === 'DELETE'">
                    <input type="hidden" name="_method" value="DELETE">
                </template>
                <template x-if="method === 'PUT'">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <button
                    type="button"
                    @click="closeModal()"
                    class="inline-flex h-10 items-center justify-center rounded-xl border border-gray-200 bg-white px-4 text-xs sm:text-sm font-semibold text-gray-700 shadow-theme-xs hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-white/5 transition-all cursor-pointer"
                    x-text="cancelText"
                >
                    Batal
                </button>

                <button
                    type="submit"
                    class="inline-flex h-10 items-center justify-center gap-2 rounded-xl px-5 text-xs sm:text-sm font-semibold text-white shadow-theme-xs transition-all cursor-pointer"
                    :class="{
                        'bg-error-500 hover:bg-error-600 shadow-error-500/20': variant === 'destructive',
                        'bg-brand-500 hover:bg-brand-600 shadow-brand-500/20': variant === 'logout' || variant === 'primary' || variant === 'info',
                        'bg-warning-500 hover:bg-warning-600 shadow-warning-500/20': variant === 'warning'
                    }"
                    x-text="confirmText"
                >
                    Konfirmasi
                </button>
            </form>
        </div>
    </div>
</div>
