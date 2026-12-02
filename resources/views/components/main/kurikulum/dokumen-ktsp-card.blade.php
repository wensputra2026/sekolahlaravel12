@props(['docs', 'deleteBaseUrl'])

<div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-start text-xs sm:text-sm">
            <thead>
                <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800/20">
                    <th class="py-3.5 px-4 text-center w-12">No</th>
                    <th class="py-3.5 px-4 text-start">Nama Dokumen</th>
                    <th class="py-3.5 px-4 text-start">Kategori Dokumen</th>
                    <th class="py-3.5 px-4 text-center">Tanggal Unggah</th>
                    <th class="py-3.5 px-4 text-center">Berkas</th>
                    <th class="py-3.5 px-4 text-center w-28">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse($docs as $idx => $d)
                    <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                        <td class="py-3 px-4 text-center text-gray-400">{{ ($docs instanceof \Illuminate\Pagination\AbstractPaginator ? $docs->firstItem() : 1) + $idx }}</td>
                        <td class="py-3 px-4 font-semibold text-gray-800 dark:text-white">
                            <div>{{ $d->nama_dokumen }}</div>
                            @if(!empty($d->tahun_ajaran))
                                <span class="text-[11px] font-normal text-gray-400">TA {{ $d->tahun_ajaran }} ({{ $d->semester_ajaran ?? '-' }})</span>
                            @endif
                        </td>
                        <td class="py-3 px-4">
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                                {{ $d->kategori ?: 'KOSP / KTSP' }}
                            </span>
                        </td>
                        <td class="py-3 px-4 text-center text-xs text-gray-500">{{ !empty($d->created_at) ? format_tanggal_indo($d->created_at) : '-' }}</td>
                        <td class="py-3 px-4 text-center">
                            @if($d->file_path)
                                <a href="{{ asset($d->file_path) }}" target="_blank"
                                    class="inline-flex items-center gap-1.5 rounded-xl bg-brand-50 px-3 py-1.5 text-xs font-semibold text-brand-600 hover:bg-brand-100 dark:bg-brand-500/15 dark:text-brand-300">
                                    <x-svg.download class="size-3.5" />
                                    <span>Unduh / Lihat</span>
                                </a>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="py-3 px-4 text-center">
                            <div class="inline-flex items-center gap-1">
                                <button type="button"
                                    @click="openEdit({{ json_encode(['id' => $d->id, 'nama_dokumen' => $d->nama_dokumen, 'kategori' => $d->kategori]) }})"
                                    class="rounded-lg p-1.5 text-brand-600 hover:bg-brand-50 dark:hover:bg-brand-500/10 cursor-pointer" title="Edit Dokumen">
                                    <x-svg.edit class="size-4" />
                                </button>
                                <form action="{{ $deleteBaseUrl . '/' . $d->id }}" method="POST" onsubmit="return confirm('Hapus dokumen KTSP/KOSP ini?')" class="inline">
                                    @csrf
                                    <button type="submit" class="rounded-lg p-1.5 text-error-600 hover:bg-error-50 dark:hover:bg-error-500/10 cursor-pointer" title="Hapus">
                                        <x-svg.trash class="size-4" />
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-12">
                            <x-common.empty-state title="Belum Ada Dokumen KOSP / KTSP" description="Unggah dokumen KOSP/KTSP, peraturan akademik, atau kalender pendidikan." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($docs instanceof \Illuminate\Pagination\AbstractPaginator && $docs->hasPages())
        <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-800">{{ $docs->links() }}</div>
    @endif
</div>
