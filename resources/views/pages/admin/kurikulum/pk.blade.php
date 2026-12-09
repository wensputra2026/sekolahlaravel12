@extends('layouts.app')

@section('content')
@php
    $isGtk = !empty($isGtkContext);
    $storeUrl = $isGtk ? url('gtk/kurikulum/perencanaan/pk/store') : route('admin.kurikulum.pk.store');
    $updateBaseUrl = $isGtk ? url('gtk/kurikulum/perencanaan/pk/update') : url('admin/kurikulum/pk/update');
    $deleteBaseUrl = $isGtk ? url('gtk/kurikulum/perencanaan/pk/delete') : url('admin/kurikulum/pk/delete');
    $categories = $snpCategories ?? \App\Services\KurikulumService::SNP_CATEGORIES;
@endphp

<div class="space-y-6" x-data="{
    addModal: false,
    editModal: false,
    editForm: {
        id: null,
        kategori: '{{ $categories[0] ?? 'Standar Isi' }}',
        nama_program: '',
        uraian_kegiatan: '',
        tujuan_kegiatan: '',
        indikator_ketercapaian: '',
        unsur_terlibat: '',
        penanggung_jawab: 'Wakasek Kurikulum',
        waktu: '',
        keterangan: '',
        status: 'Approved'
    },
    openEdit(data) {
        this.editForm = Object.assign({
            id: null,
            kategori: '{{ $categories[0] ?? 'Standar Isi' }}',
            nama_program: '',
            uraian_kegiatan: '',
            tujuan_kegiatan: '',
            indikator_ketercapaian: '',
            unsur_terlibat: '',
            penanggung_jawab: 'Wakasek Kurikulum',
            waktu: '',
            keterangan: '',
            status: 'Approved'
        }, data);
        this.editModal = true;
    }
}">
    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">
                {{ $title }}
                @if(!empty($activeYear))
                    <span class="text-sm font-normal text-gray-500 dark:text-gray-400">(T.A. {{ $activeYear->year }} {{ $activeYear->semester }})</span>
                @endif
            </h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Perencanaan, indikator ketercapaian, dan realisasi program kerja bidang kurikulum berdasarkan 8 Standar Nasional Pendidikan.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="window.print()"
                class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs sm:text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 cursor-pointer">
                <x-svg.file class="size-4" />
                <span>Cetak / Export</span>
            </button>
            <button type="button" @click="addModal = true"
                class="inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2 text-xs sm:text-sm font-semibold text-white hover:bg-brand-600 cursor-pointer">
                <x-svg.plus class="size-4" />
                <span>Tambah Program</span>
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300 print:hidden">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300 print:hidden">{{ session('error') }}</div>
    @endif

    <!-- Grouped 9-Column Program Kerja Table -->
    <x-main.kurikulum.pk-grouped-table
        :groupedPrograms="$groupedPrograms ?? []"
        :snpCategories="$categories"
        :storeUrl="$storeUrl"
        :updateBaseUrl="$updateBaseUrl"
        :deleteBaseUrl="$deleteBaseUrl" />

    <!-- Modal Tambah Program Kerja -->
    <div x-cloak x-show="addModal" @keydown.escape.window="addModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4 print:hidden">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="addModal = false"></div>
        <div class="relative w-full max-w-2xl max-h-[90vh] overflow-y-auto custom-scrollbar rounded-2xl bg-white shadow-2xl dark:bg-gray-900 p-6 z-10">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-gray-800 mb-4">
                <h3 class="text-base font-bold text-gray-800 dark:text-white">Tambah Program Kerja Kurikulum</h3>
                <button type="button" @click="addModal = false" class="text-gray-400 hover:text-gray-600 cursor-pointer"><x-svg.x class="size-5" /></button>
            </div>
            <form action="{{ $storeUrl }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Kategori Standar (8 SNP) <span class="text-error-500">*</span></label>
                        <select name="kategori" required class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            @foreach($categories as $cat)
                                <option value="{{ $cat }}">{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Nama Program / Kegiatan <span class="text-error-500">*</span></label>
                        <input type="text" name="nama_program" required placeholder="Contoh: Penyusunan Dokumen KOSP"
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Uraian Kegiatan</label>
                        <textarea name="uraian_kegiatan" rows="2" placeholder="Rincian pelaksanaan kegiatan..."
                            class="w-full rounded-xl border border-gray-200 bg-white p-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Tujuan Kegiatan</label>
                        <textarea name="tujuan_kegiatan" rows="2" placeholder="Tujuan yang ingin dicapai..."
                            class="w-full rounded-xl border border-gray-200 bg-white p-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Indikator Ketercapaian</label>
                        <textarea name="indikator_ketercapaian" rows="2" placeholder="Tolok ukur keberhasilan program..."
                            class="w-full rounded-xl border border-gray-200 bg-white p-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Unsur yang Terlibat</label>
                        <input type="text" name="unsur_terlibat" placeholder="Contoh: Kepala Sekolah, Tim Kurikulum, Guru"
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mt-2 mb-1">Keterangan Tambahan</label>
                        <input type="text" name="keterangan" placeholder="Keterangan..."
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Penanggung Jawab</label>
                        <input type="text" name="penanggung_jawab" value="Wakasek Kurikulum"
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Waktu Pelaksanaan</label>
                        <input type="text" name="waktu" placeholder="Contoh: Juli 2026"
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Status</label>
                        <select name="status" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="Approved">Disetujui / Berjalan</option>
                            <option value="Draft">Draf</option>
                            <option value="Pending">Menunggu</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">File Lampiran Program (Opsional - PDF/DOCX/XLSX)</label>
                    <input type="file" name="file_path" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx"
                        class="w-full rounded-xl border border-gray-200 bg-white p-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300" />
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold border border-gray-200 dark:border-gray-700 cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl text-xs font-semibold bg-brand-500 text-white hover:bg-brand-600 cursor-pointer">Simpan Program</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Program Kerja -->
    <div x-cloak x-show="editModal" @keydown.escape.window="editModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4 print:hidden">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="editModal = false"></div>
        <div class="relative w-full max-w-2xl max-h-[90vh] overflow-y-auto custom-scrollbar rounded-2xl bg-white shadow-2xl dark:bg-gray-900 p-6 z-10">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-gray-800 mb-4">
                <h3 class="text-base font-bold text-gray-800 dark:text-white">Edit Program Kerja Kurikulum</h3>
                <button type="button" @click="editModal = false" class="text-gray-400 hover:text-gray-600 cursor-pointer"><x-svg.x class="size-5" /></button>
            </div>
            <form :action="'{{ $updateBaseUrl }}/' + editForm.id" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Kategori Standar (8 SNP) <span class="text-error-500">*</span></label>
                        <select name="kategori" x-model="editForm.kategori" required class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            @foreach($categories as $cat)
                                <option value="{{ $cat }}">{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Nama Program / Kegiatan <span class="text-error-500">*</span></label>
                        <input type="text" name="nama_program" x-model="editForm.nama_program" required
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Uraian Kegiatan</label>
                        <textarea name="uraian_kegiatan" x-model="editForm.uraian_kegiatan" rows="2"
                            class="w-full rounded-xl border border-gray-200 bg-white p-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Tujuan Kegiatan</label>
                        <textarea name="tujuan_kegiatan" x-model="editForm.tujuan_kegiatan" rows="2"
                            class="w-full rounded-xl border border-gray-200 bg-white p-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Indikator Ketercapaian</label>
                        <textarea name="indikator_ketercapaian" x-model="editForm.indikator_ketercapaian" rows="2"
                            class="w-full rounded-xl border border-gray-200 bg-white p-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Unsur yang Terlibat</label>
                        <input type="text" name="unsur_terlibat" x-model="editForm.unsur_terlibat"
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mt-2 mb-1">Keterangan Tambahan</label>
                        <input type="text" name="keterangan" x-model="editForm.keterangan"
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Penanggung Jawab</label>
                        <input type="text" name="penanggung_jawab" x-model="editForm.penanggung_jawab"
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Waktu Pelaksanaan</label>
                        <input type="text" name="waktu" x-model="editForm.waktu"
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Status</label>
                        <select name="status" x-model="editForm.status" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="Approved">Disetujui / Berjalan</option>
                            <option value="Draft">Draf</option>
                            <option value="Pending">Menunggu</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Ganti File Lampiran (Opsional)</label>
                    <input type="file" name="file_path" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx"
                        class="w-full rounded-xl border border-gray-200 bg-white p-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300" />
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold border border-gray-200 dark:border-gray-700 cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl text-xs font-semibold bg-brand-500 text-white hover:bg-brand-600 cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
