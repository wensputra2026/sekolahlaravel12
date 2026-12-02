@extends('layouts.app')

@section('content')
    <x-common.page-breadcrumb pageTitle="Spinners" />

    <div class="space-y-6">
        {{-- Card 1: Default SVG Circle Spinners --}}
        <x-common.component-card title="Circle Spinners (Default TailAdmin)">
            <p class="mb-5 text-sm text-gray-500 dark:text-gray-400">
                Pilihan spinner melingkar bawaan TailAdmin (seperti pada <code class="text-brand-500">demo.tailadmin.com/spinners</code>) dalam berbagai ukuran.
            </p>
            <div class="flex flex-wrap items-center gap-6">
                <div class="flex flex-col items-center gap-2">
                    <x-ui.spinner size="xs" />
                    <span class="text-xs text-gray-400">xs</span>
                </div>
                <div class="flex flex-col items-center gap-2">
                    <x-ui.spinner size="sm" />
                    <span class="text-xs text-gray-400">sm</span>
                </div>
                <div class="flex flex-col items-center gap-2">
                    <x-ui.spinner size="md" />
                    <span class="text-xs text-gray-400">md</span>
                </div>
                <div class="flex flex-col items-center gap-2">
                    <x-ui.spinner size="lg" />
                    <span class="text-xs text-gray-400">lg</span>
                </div>
                <div class="flex flex-col items-center gap-2">
                    <x-ui.spinner size="xl" />
                    <span class="text-xs text-gray-400">xl</span>
                </div>
                <div class="flex flex-col items-center gap-2">
                    <x-ui.spinner size="2xl" />
                    <span class="text-xs text-gray-400">2xl</span>
                </div>
            </div>
        </x-common.component-card>

        {{-- Card 2: Border Spinners --}}
        <x-common.component-card title="Border Spinners">
            <p class="mb-5 text-sm text-gray-500 dark:text-gray-400">
                Varian spinner berbasis border CSS murni dengan rotasi linear.
            </p>
            <div class="flex flex-wrap items-center gap-6">
                <div class="flex flex-col items-center gap-2">
                    <x-ui.spinner variant="border" size="xs" />
                    <span class="text-xs text-gray-400">xs</span>
                </div>
                <div class="flex flex-col items-center gap-2">
                    <x-ui.spinner variant="border" size="sm" />
                    <span class="text-xs text-gray-400">sm</span>
                </div>
                <div class="flex flex-col items-center gap-2">
                    <x-ui.spinner variant="border" size="md" />
                    <span class="text-xs text-gray-400">md</span>
                </div>
                <div class="flex flex-col items-center gap-2">
                    <x-ui.spinner variant="border" size="lg" />
                    <span class="text-xs text-gray-400">lg</span>
                </div>
                <div class="flex flex-col items-center gap-2">
                    <x-ui.spinner variant="border" size="xl" />
                    <span class="text-xs text-gray-400">xl</span>
                </div>
            </div>
        </x-common.component-card>

        {{-- Card 3: Color Variants --}}
        <x-common.component-card title="Warna Spinner">
            <p class="mb-5 text-sm text-gray-500 dark:text-gray-400">
                Varian warna tema TailAdmin untuk status operasi (sukses, peringatan, galat, netral).
            </p>
            <div class="flex flex-wrap items-center gap-8">
                <div class="flex items-center gap-3">
                    <x-ui.spinner size="lg" color="brand" />
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Brand</span>
                </div>
                <div class="flex items-center gap-3">
                    <x-ui.spinner size="lg" color="success" />
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Success</span>
                </div>
                <div class="flex items-center gap-3">
                    <x-ui.spinner size="lg" color="warning" />
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Warning</span>
                </div>
                <div class="flex items-center gap-3">
                    <x-ui.spinner size="lg" color="error" />
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Error</span>
                </div>
                <div class="flex items-center gap-3">
                    <x-ui.spinner size="lg" color="gray" />
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Gray</span>
                </div>
            </div>
        </x-common.component-card>

        {{-- Card 4: Buttons with Spinner (Proses Aplikasi) --}}
        <x-common.component-card title="Status Tombol Memproses (Button Loading State)">
            <p class="mb-5 text-sm text-gray-500 dark:text-gray-400">
                Penggunaan spinner langsung pada tombol untuk memberikan indikator saat proses penyimpanan atau pengiriman data sedang berjalan.
            </p>
            <div class="flex flex-wrap items-center gap-4">
                <button type="button" disabled class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-5 py-2.5 text-sm font-medium text-white opacity-80 cursor-not-allowed shadow-theme-xs">
                    <x-ui.spinner size="sm" color="white" />
                    <span>Menyimpan...</span>
                </button>

                <button type="button" disabled class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-5 py-2.5 text-sm font-medium text-gray-700 opacity-80 cursor-not-allowed shadow-theme-xs dark:border-gray-800 dark:bg-gray-800 dark:text-gray-300">
                    <x-ui.spinner size="sm" color="gray" />
                    <span>Memproses...</span>
                </button>

                <button type="button" disabled class="inline-flex items-center gap-2 rounded-xl bg-error-500 px-5 py-2.5 text-sm font-medium text-white opacity-80 cursor-not-allowed shadow-theme-xs">
                    <x-ui.spinner size="sm" color="white" />
                    <span>Menghapus...</span>
                </button>
            </div>
        </x-common.component-card>

        {{-- Card 5: Full Application Loader Simulation --}}
        <x-common.component-card title="Uji Coba Loader Penuh Aplikasi">
            <p class="mb-5 text-sm text-gray-500 dark:text-gray-400">
                Klik tombol di bawah ini untuk melihat loader aplikasi bawaan TailAdmin beroperasi secara penuh dan mulus selama 2 detik tanpa kedap-kedip.
            </p>
            <button
                type="button"
                onclick="window.showAppLoader('Sedang memproses simulasi data aplikasi...'); setTimeout(() => window.hideAppLoader(), 2000);"
                class="inline-flex items-center gap-2 rounded-xl bg-brand-500 hover:bg-brand-600 px-5 py-2.5 text-sm font-medium text-white transition-all shadow-theme-xs cursor-pointer"
            >
                <x-ui.spinner size="sm" color="white" />
                <span>Simulasikan Loading Proses (2 Detik)</span>
            </button>
        </x-common.component-card>
    </div>
@endsection
