@props(['groupedPrograms' => [], 'snpCategories' => [], 'storeUrl', 'updateBaseUrl', 'deleteBaseUrl'])

@php
    $alpha = 'A';
@endphp

<div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-start text-xs border-collapse">
            <thead>
                <tr class="border-b border-gray-200 bg-gray-50/80 text-[11px] font-bold uppercase text-gray-600 dark:border-gray-800 dark:bg-gray-800/40 dark:text-gray-300">
                    <th class="py-3.5 px-3 text-center w-12 border-e border-gray-200 dark:border-gray-800">No</th>
                    <th class="py-3.5 px-4 text-start border-e border-gray-200 dark:border-gray-800 min-w-[180px]">Nama Kegiatan</th>
                    <th class="py-3.5 px-4 text-start border-e border-gray-200 dark:border-gray-800 min-w-[200px]">Uraian Kegiatan</th>
                    <th class="py-3.5 px-4 text-start border-e border-gray-200 dark:border-gray-800 min-w-[180px]">Tujuan Kegiatan</th>
                    <th class="py-3.5 px-4 text-start border-e border-gray-200 dark:border-gray-800 min-w-[170px]">Indikator Ketercapaian</th>
                    <th class="py-3.5 px-3 text-start border-e border-gray-200 dark:border-gray-800">Unsur Terlibat</th>
                    <th class="py-3.5 px-3 text-start border-e border-gray-200 dark:border-gray-800">Penanggung Jawab</th>
                    <th class="py-3.5 px-3 text-center border-e border-gray-200 dark:border-gray-800">Waktu</th>
                    <th class="py-3.5 px-3 text-start border-e border-gray-200 dark:border-gray-800">Ket / Berkas</th>
                    <th class="py-3.5 px-3 text-center w-24 print:hidden">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse($groupedPrograms as $kategori => $items)
                    <!-- Category Section Header (A., B., C...) -->
                    <tr class="bg-success-50/90 dark:bg-success-500/15 font-bold text-success-900 dark:text-success-200">
                        <td class="py-2.5 px-3 text-center border-e border-success-200/60 dark:border-gray-800">{{ $alpha++ }}.</td>
                        <td colspan="9" class="py-2.5 px-4 uppercase tracking-wider text-xs">{{ $kategori }}</td>
                    </tr>
                    @foreach($items as $idx => $item)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                            <td class="py-3 px-3 text-center text-gray-500 border-e border-gray-100 dark:border-gray-800">{{ $idx + 1 }}.</td>
                            <td class="py-3 px-4 font-bold text-gray-900 dark:text-white border-e border-gray-100 dark:border-gray-800">
                                {{ $item->nama_program }}
                                <div class="mt-1">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold {{ in_array($item->status, ['Approved','Disetujui','Berjalan']) ? 'bg-success-50 text-success-700' : 'bg-warning-50 text-warning-700' }}">
                                        {{ $item->status ?: 'Draft' }}
                                    </span>
                                </div>
                            </td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-300 border-e border-gray-100 dark:border-gray-800">{{ $item->uraian_kegiatan ?: ($item->deskripsi ?: '-') }}</td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-300 border-e border-gray-100 dark:border-gray-800">{{ $item->tujuan_kegiatan ?: '-' }}</td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-300 border-e border-gray-100 dark:border-gray-800">{{ $item->indikator_ketercapaian ?: '-' }}</td>
                            <td class="py-3 px-3 text-gray-600 dark:text-gray-300 border-e border-gray-100 dark:border-gray-800">{{ $item->unsur_terlibat ?: '-' }}</td>
                            <td class="py-3 px-3 text-gray-700 dark:text-gray-200 font-medium border-e border-gray-100 dark:border-gray-800">{{ $item->penanggung_jawab ?: '-' }}</td>
                            <td class="py-3 px-3 text-center text-gray-600 dark:text-gray-300 border-e border-gray-100 dark:border-gray-800">{{ $item->waktu ?: '-' }}</td>
                            <td class="py-3 px-3 text-gray-600 dark:text-gray-300 border-e border-gray-100 dark:border-gray-800">
                                <div>{{ $item->keterangan ?: '-' }}</div>
                                @if(!empty($item->file_path))
                                    <a href="{{ asset($item->file_path) }}" target="_blank" class="inline-flex items-center gap-1 mt-1 text-[11px] font-semibold text-brand-600 hover:underline">
                                        <x-svg.download class="size-3" />
                                        <span>Unduh Lampiran</span>
                                    </a>
                                @endif
                            </td>
                            <td class="py-3 px-3 text-center print:hidden">
                                <div class="inline-flex items-center gap-1">
                                    <button type="button"
                                        @click="openEdit({{ json_encode([
                                            'id' => $item->id,
                                            'kategori' => $item->kategori,
                                            'nama_program' => $item->nama_program,
                                            'uraian_kegiatan' => $item->uraian_kegiatan ?: $item->deskripsi,
                                            'tujuan_kegiatan' => $item->tujuan_kegiatan,
                                            'indikator_ketercapaian' => $item->indikator_ketercapaian,
                                            'unsur_terlibat' => $item->unsur_terlibat,
                                            'penanggung_jawab' => $item->penanggung_jawab,
                                            'waktu' => $item->waktu,
                                            'keterangan' => $item->keterangan,
                                            'status' => $item->status ?: 'Draft',
                                        ]) }})"
                                        class="rounded-lg p-1.5 text-brand-600 hover:bg-brand-50 dark:hover:bg-brand-500/10 cursor-pointer" title="Edit Program">
                                        <x-svg.edit class="size-4" />
                                    </button>
                                    <form action="{{ $deleteBaseUrl . '/' . $item->id }}" method="POST" onsubmit="return confirm('Hapus program kerja kurikulum ini?')" class="inline">
                                        @csrf
                                        <button type="submit" class="rounded-lg p-1.5 text-error-600 hover:bg-error-50 dark:hover:bg-error-500/10 cursor-pointer" title="Hapus">
                                            <x-svg.trash class="size-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                @empty
                    <tr>
                        <td colspan="10" class="py-12">
                            <x-common.empty-state title="Belum Ada Program Kerja Kurikulum" description="Tambahkan program kerja kurikulum berdasarkan 8 Standar Nasional Pendidikan." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
