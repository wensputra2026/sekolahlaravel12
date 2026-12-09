@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{
    replyOpen: false,
    replyAction: '',
    replyTargetName: '',
    replyTargetExcerpt: '',
    openReply(url, name, excerpt) {
        this.replyAction = url;
        this.replyTargetName = name;
        this.replyTargetExcerpt = excerpt;
        this.replyOpen = true;
    }
}">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Kelola Komentar</h2>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Moderasi komentar pengunjung pada artikel dan berita website sekolah.</p>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">
            {{ session('success') }}
        </div>
    @endif

    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        {{-- Header & Filter --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-gray-800">
            <div class="flex items-center gap-2">
                <span class="inline-flex size-8 items-center justify-center rounded-lg bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" />
                    </svg>
                </span>
                <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">Daftar Komentar Masuk</h3>
                <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                    {{ $comments->total() }}
                </span>
            </div>

            <form action="{{ route('admin.komentar.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
                <select name="status" onchange="this.form.submit()"
                    class="h-9 rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-700 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                    <option value="">Semua Status</option>
                    <option value="Pending" {{ ($statusFilter ?? '') === 'Pending' ? 'selected' : '' }}>Menunggu</option>
                    <option value="Approved" {{ ($statusFilter ?? '') === 'Approved' ? 'selected' : '' }}>Disetujui</option>
                    <option value="Spam" {{ ($statusFilter ?? '') === 'Spam' ? 'selected' : '' }}>Spam</option>
                </select>
                <div class="relative">
                    <input type="text" name="keyword" value="{{ $keyword ?? '' }}" placeholder="Cari pengirim / komentar..."
                        class="h-9 w-52 rounded-xl border border-gray-200 bg-white ps-3.5 pe-9 text-xs text-gray-800 placeholder:text-gray-400 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 sm:w-60" />
                    <button type="submit" title="Cari"
                        class="absolute inset-y-0 end-0 flex items-center pe-3 text-gray-400 hover:text-brand-500 cursor-pointer">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35m0 0A7.5 7.5 0 1 0 5.65 5.65a7.5 7.5 0 0 0 11 11Z" />
                        </svg>
                    </button>
                </div>
                @if(!empty($keyword) || !empty($statusFilter))
                    <a href="{{ route('admin.komentar.index') }}"
                        class="inline-flex h-9 items-center rounded-xl border border-gray-200 px-3 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="w-full text-start text-sm">
                <thead class="border-b border-gray-100 bg-gray-50/70 text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:border-gray-800 dark:bg-gray-900/50 dark:text-gray-400">
                    <tr>
                        <th class="w-12 px-4 py-3 text-center">No</th>
                        <th class="w-44 px-4 py-3 text-start">Pengirim</th>
                        <th class="w-56 px-4 py-3 text-start">Pada Postingan</th>
                        <th class="px-4 py-3 text-start">Isi Komentar</th>
                        <th class="w-28 px-4 py-3 text-center">Status</th>
                        <th class="w-32 px-4 py-3 text-center">Tanggal</th>
                        <th class="w-32 px-4 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($comments as $idx => $c)
                        @php
                            $postUrl = !empty($c->post_slug) ? url('berita/' . $c->post_slug) : (!empty($c->post_id) ? url('read/' . $c->post_id) : '#');
                        @endphp
                        <tr class="transition hover:bg-gray-50/60 dark:hover:bg-white/[0.02]">
                            <td class="px-4 py-3.5 text-center text-xs font-semibold text-gray-500 dark:text-gray-400">
                                {{ $comments->firstItem() + $idx }}
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="font-semibold text-gray-800 dark:text-white/90">{{ $c->name }}</span>
                                    @if(!empty($c->is_admin_reply))
                                        <span class="rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-bold text-brand-600 dark:bg-brand-500/15 dark:text-brand-300">Balasan Admin</span>
                                    @elseif(!empty($c->parent_id))
                                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-300">Balasan</span>
                                    @endif
                                </div>
                                <div class="text-xs text-gray-500 dark:text-gray-400">{{ $c->email }}</div>
                            </td>
                            <td class="px-4 py-3.5">
                                @if(!empty($c->post_title))
                                    <a href="{{ $postUrl }}" target="_blank" class="inline-flex items-start gap-1 text-xs font-medium text-brand-600 hover:underline dark:text-brand-400">
                                        <span>{{ \Illuminate\Support\Str::limit($c->post_title, 55) }}</span>
                                    </a>
                                @else
                                    <span class="text-xs text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-xs text-gray-700 dark:text-gray-300">
                                {{ $c->content }}
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                @if($c->status === 'Approved')
                                    <span class="inline-flex items-center rounded-full bg-success-50 px-2.5 py-1 text-xs font-semibold text-success-700 dark:bg-success-500/15 dark:text-success-400">Disetujui</span>
                                @elseif($c->status === 'Spam')
                                    <span class="inline-flex items-center rounded-full bg-error-50 px-2.5 py-1 text-xs font-semibold text-error-700 dark:bg-error-500/15 dark:text-error-400">Spam</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-warning-50 px-2.5 py-1 text-xs font-semibold text-warning-700 dark:bg-warning-500/15 dark:text-warning-400">Menunggu</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <div class="text-xs font-medium text-gray-700 dark:text-gray-200">{{ $c->created_at ? format_tanggal_indo($c->created_at) : '-' }}</div>
                                <div class="text-[11px] text-gray-400">{{ $c->created_at ? date('H:i', strtotime($c->created_at)) : '' }}</div>
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <div class="inline-flex items-center gap-1">
                                    <button type="button" title="Balas sebagai Admin"
                                        @click="openReply('{{ route('admin.komentar.reply', $c->id) }}', @js($c->name), @js(\Illuminate\Support\Str::limit($c->content, 160)))"
                                        class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-brand-600 transition hover:border-brand-300 hover:bg-brand-50 dark:border-gray-700 dark:bg-gray-800 dark:text-brand-400 dark:hover:bg-brand-500/10 cursor-pointer">
                                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3" />
                                        </svg>
                                    </button>
                                    @if($c->status !== 'Approved')
                                        <form action="{{ route('admin.komentar.approve', $c->id) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" title="Setujui (Approve)"
                                                class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-success-600 transition hover:border-success-300 hover:bg-success-50 dark:border-gray-700 dark:bg-gray-800 dark:text-success-400 dark:hover:bg-success-500/10 cursor-pointer">
                                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                                </svg>
                                            </button>
                                        </form>
                                    @endif
                                    @if($c->status !== 'Spam')
                                        <form action="{{ route('admin.komentar.reject', $c->id) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" title="Tandai Spam"
                                                class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-warning-600 transition hover:border-warning-300 hover:bg-warning-50 dark:border-gray-700 dark:bg-gray-800 dark:text-warning-400 dark:hover:bg-warning-500/10 cursor-pointer">
                                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 0 0 5.636 5.636m12.728 12.728A9 9 0 0 1 5.636 5.636m12.728 12.728L5.636 5.636" />
                                                </svg>
                                            </button>
                                        </form>
                                    @endif
                                    <form action="{{ route('admin.komentar.delete', $c->id) }}" method="POST" class="inline"
                                        onsubmit="return confirm('Hapus komentar ini?')">
                                        @csrf
                                        <button type="submit" title="Hapus Komentar"
                                            class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-error-600 transition hover:border-error-300 hover:bg-error-50 dark:border-gray-700 dark:bg-gray-800 dark:text-error-400 dark:hover:bg-error-500/10 cursor-pointer">
                                            <x-svg.trash class="size-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-sm text-gray-500 dark:text-gray-400">
                                Belum ada komentar masuk.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Footer & Pagination --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 px-5 py-3.5 dark:border-gray-800">
            <div class="text-xs text-gray-500 dark:text-gray-400">
                @if($comments->total() > 0)
                    Menampilkan <span class="font-semibold text-gray-700 dark:text-gray-200">{{ $comments->firstItem() }}</span>–<span class="font-semibold text-gray-700 dark:text-gray-200">{{ $comments->lastItem() }}</span> dari <span class="font-semibold text-gray-700 dark:text-gray-200">{{ $comments->total() }}</span> komentar
                @else
                    Menampilkan 0 komentar
                @endif
            </div>
            <div>
                {{ $comments->links() }}
            </div>
        </div>
    </div>

    {{-- Modal Balasan Admin --}}
    <div x-show="replyOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="replyOpen = false"></div>
        <div class="relative z-10 w-full max-w-lg rounded-2xl border border-gray-200 bg-white p-6 shadow-2xl dark:border-gray-700 dark:bg-gray-900">
            <div class="flex items-center justify-between gap-2 pb-3 border-b border-gray-100 dark:border-gray-800">
                <h3 class="text-base font-semibold text-gray-900 dark:text-white">Balas Komentar Pengunjung</h3>
                <button type="button" @click="replyOpen = false" class="text-gray-400 hover:text-gray-600 text-xl leading-none cursor-pointer">&times;</button>
            </div>
            <div class="mt-3 rounded-xl bg-gray-50 p-3 text-xs text-gray-600 dark:bg-gray-800/70 dark:text-gray-300">
                <div class="font-semibold text-gray-800 dark:text-white" x-text="replyTargetName"></div>
                <p class="mt-1 italic" x-text="replyTargetExcerpt"></p>
            </div>
            <form :action="replyAction" method="POST" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Balasan Resmi Admin Sekolah *</label>
                    <textarea name="content" rows="4" required placeholder="Tulis balasan Anda..."
                        class="w-full rounded-xl border border-gray-200 bg-white p-3 text-sm text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                    <p class="mt-1 text-[11px] text-gray-400">Balasan akan langsung tampil dengan lencana <strong>Admin Sekolah</strong> (dan komentar induk otomatis disetujui jika masih Pending).</p>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="replyOpen = false" class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Batal</button>
                    <button type="submit" class="rounded-xl bg-brand-600 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-700 cursor-pointer">Kirim Balasan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
