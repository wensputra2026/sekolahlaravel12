@props(['items', 'selectedStatus' => null, 'approveBaseUrl', 'rejectBaseUrl'])

<div x-data="{
    rejectModal: false,
    rejectId: null,
    rejectGuru: '',
    rejectJenis: '',
    rejectNote: '',
    openReject(id, guru, jenis, existingNote) {
        this.rejectId = id;
        this.rejectGuru = guru;
        this.rejectJenis = jenis;
        this.rejectNote = existingNote || '';
        this.rejectModal = true;
    }
}" class="space-y-4">
    <!-- Filter Bar -->
    <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            @php
                $tabs = [
                    '' => 'Semua Status',
                    'Pending' => 'Menunggu Verifikasi',
                    'Approved' => 'Disetujui',
                    'Rejected' => 'Ditolak / Revisi',
                ];
            @endphp
            @foreach($tabs as $stKey => $stLabel)
                <a href="{{ request()->fullUrlWithQuery(['status' => $stKey ?: null]) }}"
                    class="rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ (string) $selectedStatus === $stKey ? 'bg-brand-500 text-white shadow-theme-xs' : 'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300' }}">
                    {{ $stLabel }}
                </a>
            @endforeach
        </div>
    </div>

    <!-- Table Card -->
    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800/20">
                        <th class="py-3.5 px-4 text-center w-12">No</th>
                        <th class="py-3.5 px-4 text-start">Guru Pengajar</th>
                        <th class="py-3.5 px-4 text-start">Informasi Dokumen</th>
                        <th class="py-3.5 px-4 text-center">Lampiran & Tautan</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-center w-48">Aksi Verifikasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($items as $idx => $p)
                        @php
                            $st = $p->status ?: 'Pending';
                            $isApproved = in_array($st, ['Approved', 'Disetujui', 'Valid'], true);
                            $isRejected = in_array($st, ['Rejected', 'Revisi', 'Ditolak'], true);
                            $fileUrl = null;
                            if (!empty($p->file_path)) {
                                $fileUrl = str_starts_with($p->file_path, 'uploads/') ? asset($p->file_path) : asset('uploads/perangkat/' . $p->file_path);
                            }
                        @endphp
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                            <td class="py-3 px-4 text-center text-gray-400">{{ ($items instanceof \Illuminate\Pagination\AbstractPaginator ? $items->firstItem() : 1) + $idx }}</td>
                            <td class="py-3 px-4">
                                <div class="font-bold text-gray-800 dark:text-white">{{ $p->nama_guru ?: '-' }}</div>
                                <div class="text-[11px] text-gray-400 font-mono">NUPTK/NIP: {{ $p->nuptk ?? $p->nip ?? '-' }}</div>
                            </td>
                            <td class="py-3 px-4">
                                <span class="inline-block rounded-lg border border-brand-200 bg-brand-50/70 px-2.5 py-1 text-xs font-semibold text-brand-700 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-300">
                                    {{ $p->jenis_perangkat }}
                                </span>
                                @if(!empty($p->created_at))
                                    <div class="text-[11px] text-gray-400 mt-1">{{ format_tanggal_indo($p->created_at) }}</div>
                                @endif
                                @if(!empty($p->catatan_kurikulum))
                                    <div class="mt-1.5 rounded-lg border border-error-200 bg-error-50/70 px-2.5 py-1.5 text-[11px] text-error-700 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">
                                        <strong>Catatan Kurikulum:</strong> {{ $p->catatan_kurikulum }}
                                    </div>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                <div class="inline-flex flex-wrap items-center justify-center gap-1.5">
                                    @if($fileUrl)
                                        <a href="{{ $fileUrl }}" target="_blank"
                                            class="inline-flex items-center gap-1 rounded-lg border border-brand-200 bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-600 hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-300">
                                            <x-svg.download class="size-3.5" />
                                            <span>File</span>
                                        </a>
                                    @endif
                                    @if(!empty($p->link_drive))
                                        <a href="{{ $p->link_drive }}" target="_blank"
                                            class="inline-flex items-center gap-1 rounded-lg border border-sky-200 bg-sky-50 px-2.5 py-1 text-xs font-semibold text-sky-600 hover:bg-sky-100 dark:border-sky-500/30 dark:bg-sky-500/10 dark:text-sky-300">
                                            <x-svg.link class="size-3.5" />
                                            <span>Drive</span>
                                        </a>
                                    @endif
                                    @if(!$fileUrl && empty($p->link_drive))
                                        <span class="text-gray-400">-</span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if($isApproved)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-300">
                                        <x-svg.check-circle class="size-3.5" />
                                        <span>Disetujui</span>
                                    </span>
                                @elseif($isRejected)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-300">
                                        <x-svg.x class="size-3.5" />
                                        <span>Ditolak / Revisi</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-300">
                                        <x-svg.time class="size-3.5" />
                                        <span>Menunggu</span>
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    @if(!$isApproved)
                                        <form action="{{ $approveBaseUrl . '/' . $p->id }}" method="POST"
                                            onsubmit="return confirm('Setujui perangkat pembelajaran ini?')" class="inline">
                                            @csrf
                                            <input type="hidden" name="status" value="Approved">
                                            <button type="submit" class="inline-flex items-center gap-1 rounded-xl bg-success-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-success-600 transition cursor-pointer" title="Setujui Perangkat">
                                                <x-svg.check class="size-3.5" />
                                                <span>Setujui</span>
                                            </button>
                                        </form>
                                    @endif
                                    <button type="button"
                                        @click="openReject({{ $p->id }}, '{{ addslashes($p->nama_guru ?: '-') }}', '{{ addslashes($p->jenis_perangkat) }}', '{{ addslashes($p->catatan_kurikulum ?? '') }}')"
                                        class="inline-flex items-center gap-1 rounded-xl bg-error-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-error-600 transition cursor-pointer" title="Tolak / Beri Catatan Revisi">
                                        <x-svg.x class="size-3.5" />
                                        <span>Tolak / Revisi</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12">
                                <x-common.empty-state title="Belum Ada Perangkat Ajar" description="Tidak ada perangkat pembelajaran untuk filter status ini." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($items instanceof \Illuminate\Pagination\AbstractPaginator && $items->hasPages())
            <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-800">{{ $items->links() }}</div>
        @endif
    </div>

    <!-- Modal Tolak Perangkat (with required Catatan Kurikulum) -->
    <div x-cloak x-show="rejectModal" @keydown.escape.window="rejectModal = false"
        class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="rejectModal = false"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl dark:bg-gray-900 z-10">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-gray-800 mb-4">
                <h4 class="text-base font-bold text-error-600 dark:text-error-400">Tolak / Minta Revisi Perangkat</h4>
                <button type="button" @click="rejectModal = false" class="text-gray-400 hover:text-gray-600 cursor-pointer">
                    <x-svg.x class="size-5" />
                </button>
            </div>

            <form :action="'{{ $rejectBaseUrl }}/' + rejectId" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="status" value="Rejected">
                <div class="rounded-xl bg-gray-50 p-3 text-xs dark:bg-gray-800">
                    <div><strong>Guru:</strong> <span x-text="rejectGuru"></span></div>
                    <div class="mt-0.5"><strong>Perangkat:</strong> <span x-text="rejectJenis"></span></div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                        Alasan Penolakan / Catatan Perbaikan <span class="text-error-500">*</span>
                    </label>
                    <textarea name="catatan_kurikulum" x-model="rejectNote" rows="4" required
                        placeholder="Contoh: Dokumen belum mencantumkan indikator KKTP semester ini atau perlu perbaikan pada bagian asesmen..."
                        class="w-full rounded-xl border border-gray-200 bg-white p-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="rejectModal = false"
                        class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Batal</button>
                    <button type="submit"
                        class="rounded-xl bg-error-600 px-5 py-2 text-xs font-semibold text-white hover:bg-error-700 cursor-pointer">Kirim Penolakan</button>
                </div>
            </form>
        </div>
    </div>
</div>
