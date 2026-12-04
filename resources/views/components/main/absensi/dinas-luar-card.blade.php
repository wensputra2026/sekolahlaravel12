@props(['dinasLuarList' => collect(), 'gtkList' => collect()])

@php
    $gtkDinasOptions = collect($gtkList)->map(fn ($teacher) => [
        'value' => (string) $teacher->id,
        'label' => $teacher->nama . ' (' . ($teacher->nip ?: '-') . ')',
    ])->values()->all();
@endphp

<div x-data="{ addDinasModal: false, dinasError: '' }" x-effect="window.__absensiDinasModalOpen = addDinasModal" class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4 border-b border-gray-100 dark:border-gray-800">
        <div>
            <h3 class="text-sm sm:text-base font-bold text-gray-800 dark:text-white flex items-center gap-2">
                <x-svg.building class="size-4 text-brand-500" />
                <span>Manajemen Dinas Luar GTK</span>
            </h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Daftar penugasan dinas luar guru & tenaga kependidikan yang otomatis tercatat pada rekap absensi bulanan.
            </p>
        </div>
        <button type="button" @click="addDinasModal = true"
            class="inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white shadow-theme-xs hover:bg-brand-600 transition cursor-pointer">
            <x-svg.plus class="size-4" />
            <span>Tambah Dinas Luar</span>
        </button>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-start text-xs sm:text-sm">
            <thead>
                <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:border-gray-800 dark:bg-gray-800/20 dark:text-gray-400">
                    <th class="py-3 px-4 text-center w-12">No</th>
                    <th class="py-3 px-4 text-start">Nama GTK</th>
                    <th class="py-3 px-4 text-center">Tanggal Mulai</th>
                    <th class="py-3 px-4 text-center">Tanggal Selesai</th>
                    <th class="py-3 px-4 text-start">Nomor Surat</th>
                    <th class="py-3 px-4 text-start">Keterangan</th>
                    <th class="py-3 px-4 text-center w-20">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse($dinasLuarList as $i => $dl)
                    <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                        <td class="py-3 px-4 text-center text-gray-400">{{ $i + 1 }}</td>
                        <td class="py-3 px-4 font-semibold text-gray-800 dark:text-white">{{ $dl->nama_gtk ?? '-' }}</td>
                        <td class="py-3 px-4 text-center font-mono text-xs text-gray-600 dark:text-gray-300">{{ format_tanggal_indo($dl->tanggal_mulai) }}</td>
                        <td class="py-3 px-4 text-center font-mono text-xs text-gray-600 dark:text-gray-300">{{ format_tanggal_indo($dl->tanggal_selesai) }}</td>
                        <td class="py-3 px-4 font-mono text-xs text-brand-600 dark:text-brand-400">{{ $dl->nomor_surat ?: '-' }}</td>
                        <td class="py-3 px-4 text-xs text-gray-600 dark:text-gray-300">{{ $dl->keterangan ?: '-' }}</td>
                        <td class="py-3 px-4 text-center">
                            <form action="{{ route('admin.absensi.dinas_luar.delete', $dl->id) }}" method="POST"
                                onsubmit="return confirm('Hapus data Dinas Luar ini?')">
                                @csrf
                                <button type="submit" class="inline-flex items-center justify-center rounded-lg p-1.5 text-error-600 hover:bg-error-50 dark:hover:bg-error-500/10 transition cursor-pointer" title="Hapus">
                                    <x-svg.trash class="size-4" />
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-8 text-center text-xs text-gray-400">
                            Belum ada data penugasan Dinas Luar GTK.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Modal Tambah Dinas Luar -->
    <div x-cloak x-show="addDinasModal" @keydown.escape.window="addDinasModal = false"
        class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="addDinasModal = false"></div>
        <div class="relative w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl dark:bg-gray-900 z-10">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-gray-800 mb-4">
                <h4 class="text-base font-bold text-gray-800 dark:text-white">Tambah Penugasan Dinas Luar GTK</h4>
                <button type="button" @click="addDinasModal = false" class="text-gray-400 hover:text-gray-600 cursor-pointer">
                    <x-svg.x class="size-5" />
                </button>
            </div>
            <form action="{{ route('admin.absensi.dinas_luar.store') }}" method="POST"
                @submit="
                    dinasError = '';
                    const val = ($el.querySelector('[name=id_gtk]')?.value || '').trim();
                    if (!val) {
                        $event.preventDefault();
                        dinasError = 'Silakan cari dan pilih nama GTK terlebih dahulu.';
                    }
                "
                class="space-y-4">
                @csrf
                <div x-show="dinasError" x-cloak class="rounded-xl border border-error-200 bg-error-50 px-3.5 py-2.5 text-xs font-medium text-error-700 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-300" x-text="dinasError"></div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Cari &amp; Pilih GTK <span class="text-error-500">*</span></label>
                    <x-ui.searchable-select
                        name="id_gtk"
                        :options="$gtkDinasOptions"
                        placeholder="-- Cari / Pilih GTK --"
                        searchPlaceholder="Ketik nama atau NIP GTK..."
                        size="sm"
                    />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Tanggal Mulai <span class="text-error-500">*</span></label>
                        <input type="date" name="tanggal_mulai" value="{{ date('Y-m-d') }}" required
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Tanggal Selesai <span class="text-error-500">*</span></label>
                        <input type="date" name="tanggal_selesai" value="{{ date('Y-m-d') }}" required
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Nomor Surat Tugas</label>
                    <input type="text" name="nomor_surat" placeholder="Contoh: 800/123/SMANBEN/2026"
                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Keterangan Kegiatan</label>
                    <textarea name="keterangan" rows="3" placeholder="Contoh: Mengikuti BIMTEK Kurikulum di Kupang"
                        class="w-full rounded-xl border border-gray-200 bg-white p-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addDinasModal = false"
                        class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Batal</button>
                    <button type="submit"
                        class="rounded-xl bg-brand-500 px-5 py-2 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Simpan Dinas Luar</button>
                </div>
            </form>
        </div>
    </div>
</div>
