@props(['title' => 'Danger Zone'])

<x-ui.card {{ $attributes->merge(['class' => 'rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-700 dark:bg-white/[0.03]']) }}>
    <h4 class="text-lg font-semibold text-gray-800 dark:text-white/90">
        {{ $title }}
    </h4>

    <div class="mt-1 divide-y divide-gray-200 dark:divide-gray-700">
        <!-- Logout all devices -->
        <div class="flex flex-col justify-between gap-4 py-4 first:pt-3 sm:flex-row sm:items-center">
            <div>
                <h4 class="mb-1 text-base font-medium text-gray-800 dark:text-white/90">
                    Logout all devices
                </h4>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Sign out from every active session.
                </p>
            </div>
            <div class="flex shrink-0 items-center">
                <form action="{{ route('profile.logout_devices') }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin logout dari semua sesi perangkat lain?')">
                    @csrf
                    <x-ui.button type="submit" variant="outline" class="gap-2">
                        <x-svg.log-out class="size-5" />
                        <span>Logout all devices</span>
                    </x-ui.button>
                </form>
            </div>
        </div>

        <!-- Delete account -->
        <div class="flex flex-col justify-between gap-4 py-4 sm:flex-row sm:items-center">
            <div>
                <h4 class="mb-1 text-base font-medium text-gray-800 dark:text-white/90">
                    Delete account
                </h4>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Permanently remove your account and all data.
                </p>
            </div>
            <div class="flex shrink-0 items-center">
                <form action="{{ route('profile.delete_account') }}" method="POST" onsubmit="return confirm('PERINGATAN: Apakah Anda yakin ingin menghapus / menonaktifkan akun Anda secara permanen?')">
                    @csrf
                    <x-ui.button type="submit" variant="outline" class="gap-2 border-red-300 text-red-500 shadow-theme-xs hover:bg-red-50 hover:text-red-600 dark:border-red-500/40 dark:text-red-400 dark:hover:bg-red-500/10">
                        <x-svg.trash-bin class="size-5" />
                        <span>Delete account</span>
                    </x-ui.button>
                </form>
            </div>
        </div>
    </div>
</x-ui.card>
