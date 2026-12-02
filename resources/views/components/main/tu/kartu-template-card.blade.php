@props(['school' => null, 'bgDepan' => null, 'bgBelakang' => null])

<div x-data="{ openTpl: false }" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                <x-svg.image class="size-5" />
            </div>
            <div>
                <h3 class="text-xs sm:text-sm font-bold text-gray-800 dark:text-white">Desain Background Kartu Pelajar (CR80 2 Sisi)</h3>
                <p class="text-[11px] text-gray-500 dark:text-gray-400">Sesuaikan latar depan & belakang kartu pelajar ukuran standar CR80 (85.6mm &times; 53.98mm).</p>
            </div>
        </div>
        <button type="button" @click="openTpl = !openTpl" class="rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 cursor-pointer">
            <span x-text="openTpl ? 'Tutup Pengaturan Desain' : 'Atur Template Background'"></span>
        </button>
    </div>

    <div x-cloak x-show="openTpl" class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-800">
        <form action="{{ url('gtk/tata-usaha/kartu-pelajar/template') }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Background Sisi Depan (PNG/JPG)</label>
                @if($bgDepan)
                    <div class="mb-1.5 text-[11px] text-brand-600 dark:text-brand-400">
                        <a href="{{ asset($bgDepan) }}" target="_blank" class="hover:underline">Lihat Background Depan Aktif</a>
                    </div>
                @endif
                <input type="file" name="bg_depan" accept="image/*" class="w-full text-xs border border-gray-200 dark:border-gray-700 rounded-xl p-1.5 dark:text-gray-300" />
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Background Sisi Belakang (PNG/JPG)</label>
                @if($bgBelakang)
                    <div class="mb-1.5 text-[11px] text-brand-600 dark:text-brand-400">
                        <a href="{{ asset($bgBelakang) }}" target="_blank" class="hover:underline">Lihat Background Belakang Aktif</a>
                    </div>
                @endif
                <input type="file" name="bg_belakang" accept="image/*" class="w-full text-xs border border-gray-200 dark:border-gray-700 rounded-xl p-1.5 dark:text-gray-300" />
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-brand-500 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Simpan Template</button>
            </div>
        </form>
    </div>
</div>
