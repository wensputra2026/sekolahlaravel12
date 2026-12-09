@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ detailModal: false, activeMsg: {} }" @keydown.escape.window="detailModal = false">
    <div>
        <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Pesan Masuk (Hubungi Kami)</h2>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Kelola pesan pertanyaan dan saran dari formulir kontak website.</p>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif

    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-gray-800">
            <div class="flex items-center gap-2">
                <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">Daftar Pesan</h3>
                <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">{{ $contacts->total() }}</span>
            </div>
            <form method="GET" action="{{ route('admin.kontak.index') }}" class="flex flex-wrap items-center gap-2">
                <select name="status" onchange="this.form.submit()" class="h-9 rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                    <option value="">Semua Status</option>
                    <option value="Baru" {{ ($statusFilter ?? '') === 'Baru' ? 'selected' : '' }}>Belum Dibaca</option>
                    <option value="Dibaca" {{ ($statusFilter ?? '') === 'Dibaca' ? 'selected' : '' }}>Dibaca</option>
                </select>
                <div class="relative">
                    <input type="text" name="keyword" value="{{ $keyword ?? '' }}" placeholder="Cari pengirim / subjek..."
                        class="h-9 w-52 rounded-xl border border-gray-200 bg-white ps-3.5 pe-9 text-xs text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white/90" />
                    <button type="submit" class="absolute inset-y-0 end-0 flex items-center pe-3 text-gray-400 hover:text-brand-500 cursor-pointer"><x-svg.search class="size-3.5" /></button>
                </div>
                @if(!empty($keyword) || !empty($statusFilter))
                    <a href="{{ route('admin.kontak.index') }}" class="inline-flex h-9 items-center rounded-xl border border-gray-200 px-3 text-xs font-medium text-gray-600 dark:border-gray-700 dark:text-gray-300">Reset</a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/70 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-900/50 dark:text-gray-400">
                        <th class="py-3 px-4 text-center w-12">No</th>
                        <th class="py-3 px-4 text-start">Pengirim</th>
                        <th class="py-3 px-4 text-start">Subjek &amp; Isi Pesan</th>
                        <th class="py-3 px-4 text-center w-28">Status</th>
                        <th class="py-3 px-4 text-center w-44">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($contacts as $idx => $c)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                            <td class="py-3 px-4 text-center text-gray-400">{{ $contacts->firstItem() + $idx }}</td>
                            <td class="py-3 px-4">
                                <div class="font-semibold text-gray-800 dark:text-white">{{ $c->name }}</div>
                                <div class="text-[11px] text-gray-400">{{ $c->email }} {{ $c->whatsapp ? ' / '.$c->whatsapp : '' }}</div>
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-semibold text-gray-800 dark:text-white">{{ $c->subject ?: '-' }}</div>
                                <p class="text-xs text-gray-600 dark:text-gray-300 mt-0.5 line-clamp-2">{{ $c->message }}</p>
                            </td>
                            @php $isRead = in_array(strtolower($c->status ?? ''), ['dibaca', 'read'], true); @endphp
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $isRead ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400' : 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-300' }}">{{ $isRead ? 'Dibaca' : 'Belum Dibaca' }}</span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <button type="button" @click="activeMsg = @js(['name' => $c->name, 'email' => $c->email, 'whatsapp' => $c->whatsapp ?? '', 'subject' => $c->subject ?: '-', 'message' => $c->message, 'date' => $c->created_at ? format_tanggal_indo($c->created_at, true) : '-']); detailModal = true"
                                        class="px-2.5 py-1 rounded-lg text-xs font-semibold border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 cursor-pointer">Baca</button>
                                    @if(!$isRead)
                                        <form action="{{ route('admin.kontak.read', $c->id) }}" method="POST">@csrf<button type="submit" class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-brand-50 text-brand-600 hover:bg-brand-100 dark:bg-brand-500/15 dark:text-brand-300 cursor-pointer">Tandai Dibaca</button></form>
                                    @endif
                                    <form action="{{ route('admin.kontak.delete', $c->id) }}" method="POST" onsubmit="return confirm('Hapus pesan ini?')">@csrf<button type="submit" class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-error-600 hover:bg-error-50 dark:border-gray-700 dark:bg-gray-800 cursor-pointer"><x-svg.trash class="size-4" /></button></form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-12"><x-common.empty-state title="Tidak Ada Pesan Masuk" description="Belum ada pesan dari halaman Hubungi Kami." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($contacts->hasPages())
            <div class="border-t border-gray-100 px-5 py-3.5 dark:border-gray-800">{{ $contacts->links() }}</div>
        @endif
    </div>

    {{-- Modal Detail Pesan --}}
    <div x-cloak x-show="detailModal" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="detailModal = false"></div>
        <div class="relative z-10 w-full max-w-lg rounded-2xl border border-gray-200 bg-white p-6 shadow-2xl dark:border-gray-800 dark:bg-gray-900 space-y-4">
            <div class="flex items-start justify-between gap-3 border-b border-gray-100 pb-3 dark:border-gray-800">
                <div>
                    <h3 class="text-base font-bold text-gray-800 dark:text-white" x-text="activeMsg.subject"></h3>
                    <p class="text-xs text-gray-500 mt-0.5"><span x-text="activeMsg.name"></span> &bull; <span x-text="activeMsg.email"></span> <span x-show="activeMsg.whatsapp" x-text="'• ' + activeMsg.whatsapp"></span></p>
                </div>
                <button type="button" @click="detailModal = false" class="text-gray-400 hover:text-gray-600 cursor-pointer">&times;</button>
            </div>
            <div class="rounded-xl bg-gray-50 p-4 text-sm text-gray-700 whitespace-pre-line dark:bg-gray-800/60 dark:text-gray-200" x-text="activeMsg.message"></div>
            <div class="flex items-center justify-between text-xs text-gray-400">
                <span x-text="'Dikirim: ' + activeMsg.date"></span>
                <button type="button" @click="detailModal = false" class="rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection
