@extends('layouts.app')

@section('content')
<div class="space-y-6"
     x-data="{
        membersModal: false,
        membersTitle: '',
        membersPembina: '-',
        membersList: [],
        membersSearch: '',
        deleteModal: false,
        deleteAction: '#',
        deleteName: '',
        openMembers(info) {
            this.membersTitle = info.name || '';
            this.membersPembina = info.pembina_name || '-';
            this.membersList = info.members || [];
            this.membersSearch = '';
            this.membersModal = true;
        },
        filteredMembers() {
            const q = this.membersSearch.trim().toLowerCase();
            if (!q) return this.membersList;
            return this.membersList.filter(m =>
                (m.nama || '').toLowerCase().includes(q)
                || (m.nisn || '').toLowerCase().includes(q)
                || (m.kelas || '').toLowerCase().includes(q)
            );
        },
        openDelete(url, name) {
            this.deleteAction = url;
            this.deleteName = name;
            this.deleteModal = true;
        }
     }"
     @keydown.escape.window="membersModal = false; deleteModal = false">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Ekstrakurikuler Sekolah</h2>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                Terpusat dari <strong>BENLUTU DATA CENTER</strong> (Pembina &amp; daftar siswa anggota Jenis Rombel 51) beserta galeri fotonya.
                @if(!empty($bdcLastSynced))
                    <span class="ms-1 text-brand-600 dark:text-brand-400 font-medium">&bull; Sinkron terakhir: {{ \Carbon\Carbon::parse($bdcLastSynced)->format('d M Y H:i') }}</span>
                @endif
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form action="{{ route('admin.ekstrakurikuler.sync_bdc') }}" method="POST" x-data="{ syncing: false }" @submit="if (syncing) { $event.preventDefault(); return; } syncing = true;">
                @csrf
                <button type="submit" :disabled="syncing" :class="syncing ? 'opacity-60 cursor-wait' : ''"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-brand-200 bg-brand-50 px-3.5 py-2.5 text-xs font-bold text-brand-700 hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-300 transition cursor-pointer">
                    <svg class="size-4" :class="syncing ? 'animate-spin' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    <span x-text="syncing ? 'Menarik dari Data Center...' : 'Tarik Ekskul dari Data Center'"></span>
                </button>
            </form>
            <a href="{{ route('admin.ekstrakurikuler.create') }}"
                class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-theme-xs transition hover:bg-brand-600">
                <x-svg.plus class="size-4" />
                <span>Tambah Baru</span>
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">
            {{ session('error') }}
        </div>
    @endif

    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        {{-- Header & Search --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-gray-800">
            <div class="flex items-center gap-2">
                <span class="inline-flex size-8 items-center justify-center rounded-lg bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z" />
                    </svg>
                </span>
                <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">Daftar Ekstrakurikuler</h3>
                <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                    {{ $ekskul->total() }}
                </span>
            </div>

            <form action="{{ url()->current() }}" method="GET" class="flex flex-wrap items-center gap-2">
                <div class="relative">
                    <input type="text" name="keyword" value="{{ $keyword ?? '' }}" placeholder="Cari ekstrakurikuler atau pembina..."
                        class="h-9 w-56 rounded-xl border border-gray-200 bg-white ps-3.5 pe-9 text-xs text-gray-800 placeholder:text-gray-400 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 sm:w-64" />
                    <button type="submit" title="Cari"
                        class="absolute inset-y-0 end-0 flex items-center pe-3 text-gray-400 hover:text-brand-500 cursor-pointer">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35m0 0A7.5 7.5 0 1 0 5.65 5.65a7.5 7.5 0 0 0 11 11Z" />
                        </svg>
                    </button>
                </div>
                @if(!empty($keyword))
                    <a href="{{ url()->current() }}"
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
                        <th class="w-20 px-4 py-3 text-center">Cover</th>
                        <th class="px-4 py-3 text-start">Nama &amp; Deskripsi</th>
                        <th class="px-4 py-3 text-start">Pembina</th>
                        <th class="px-4 py-3 text-center">Anggota</th>
                        <th class="w-36 px-4 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($ekskul as $idx => $ex)
                        @php
                            $coverUrl = !empty($ex->cover_image)
                                ? upload_url($ex->cover_image, 'extracurricular')
                                : '';
                            $bdcInfo = ($bdcMembersMap ?? [])[mb_strtolower(trim((string) $ex->name))] ?? null;
                            $memberCount = (int) ($bdcInfo['member_count'] ?? 0);
                            $pembinaName = $bdcInfo['pembina_name'] ?? '-';
                        @endphp
                        <tr class="transition hover:bg-gray-50/60 dark:hover:bg-white/[0.02]">
                            <td class="px-4 py-3.5 text-center text-xs font-semibold text-gray-500 dark:text-gray-400">
                                {{ $ekskul->firstItem() + $idx }}
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                @if($coverUrl)
                                    <img src="{{ $coverUrl }}" alt="{{ $ex->name }}"
                                        class="mx-auto size-12 rounded-xl border border-gray-200 object-cover shadow-theme-xs dark:border-gray-700"
                                        loading="lazy" />
                                @else
                                    <div class="mx-auto flex size-12 items-center justify-center rounded-xl border border-dashed border-gray-200 bg-gray-50 text-[10px] text-gray-400 dark:border-gray-700 dark:bg-gray-800">
                                        Tanpa Foto
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-semibold text-gray-800 dark:text-white/90">{{ $ex->name }}</div>
                                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                    {{ \Illuminate\Support\Str::limit(strip_tags((string) ($ex->description ?? '')), 110) ?: '-' }}
                                </p>
                            </td>
                            <td class="px-4 py-3.5 text-xs font-medium text-gray-700 dark:text-gray-300">
                                {{ $pembinaName }}
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                @if($memberCount > 0)
                                    <button type="button"
                                        @click='openMembers(@json($bdcInfo))'
                                        title="Klik untuk melihat daftar siswa anggota"
                                        class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-2.5 py-1 text-xs font-bold text-brand-700 border border-brand-200 hover:bg-brand-100 dark:bg-brand-500/15 dark:text-brand-300 dark:border-brand-500/30 transition cursor-pointer">
                                        <span>{{ $memberCount }} Siswa</span>
                                    </button>
                                @else
                                    <span class="text-xs text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    @if($memberCount > 0)
                                        <button type="button" @click='openMembers(@json($bdcInfo))' title="Lihat Anggota"
                                            class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-brand-600 transition hover:border-brand-300 hover:bg-brand-50 dark:border-gray-700 dark:bg-gray-800 dark:text-brand-400 cursor-pointer">
                                            <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                        </button>
                                    @endif
                                    <a href="{{ route('admin.ekstrakurikuler.edit', $ex->id) }}" title="Edit"
                                        class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-warning-600 transition hover:border-warning-300 hover:bg-warning-50 dark:border-gray-700 dark:bg-gray-800 dark:text-warning-400 dark:hover:bg-warning-500/10">
                                        <x-svg.pencil class="size-4" />
                                    </a>
                                    <button type="button" @click="openDelete('{{ route('admin.ekstrakurikuler.delete', $ex->id) }}', {{ json_encode($ex->name) }})" title="Hapus"
                                        class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-error-600 transition hover:border-error-300 hover:bg-error-50 dark:border-gray-700 dark:bg-gray-800 dark:text-error-400 dark:hover:bg-error-500/10 cursor-pointer">
                                        <x-svg.trash class="size-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-sm text-gray-500 dark:text-gray-400">
                                Data ekstrakurikuler belum tersedia. Klik <strong>Tarik Ekskul dari Data Center</strong> di kanan atas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Footer & Pagination --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 px-5 py-3.5 dark:border-gray-800">
            <div class="text-xs text-gray-500 dark:text-gray-400">
                @if($ekskul->total() > 0)
                    Menampilkan <span class="font-semibold text-gray-700 dark:text-gray-200">{{ $ekskul->firstItem() }}</span>–<span class="font-semibold text-gray-700 dark:text-gray-200">{{ $ekskul->lastItem() }}</span> dari <span class="font-semibold text-gray-700 dark:text-gray-200">{{ $ekskul->total() }}</span> ekstrakurikuler
                @else
                    Menampilkan 0 ekstrakurikuler
                @endif
            </div>
            <div>
                {{ $ekskul->links() }}
            </div>
        </div>
    </div>

    <!-- Modal Lihat Daftar Anggota Ekstrakurikuler -->
    <div x-cloak x-show="membersModal" class="fixed inset-0 z-99999 flex items-center justify-center p-3 sm:p-5">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="membersModal = false"></div>
        <div class="relative z-10 flex max-h-[86vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
            <div class="flex items-start justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-gray-800">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-base font-bold text-gray-900 dark:text-white" x-text="membersTitle"></h3>
                        <span class="inline-flex rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-bold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300" x-text="membersList.length + ' Siswa'"></span>
                    </div>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Pembina: <strong class="text-brand-600 dark:text-brand-400" x-text="membersPembina"></strong></p>
                </div>
                <button type="button" @click="membersModal = false" class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer"><x-svg.x class="size-5" /></button>
            </div>
            <div class="border-b border-gray-100 bg-gray-50/60 px-5 py-3 dark:border-gray-800 dark:bg-white/[0.02]">
                <input type="text" x-model="membersSearch" placeholder="Cari nama siswa, NISN, atau kelas..."
                    class="h-9 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
            </div>
            <div class="flex-1 overflow-y-auto custom-scrollbar">
                <table class="w-full text-start text-xs border-collapse">
                    <thead class="sticky top-0 bg-gray-50/95 dark:bg-gray-900/95 border-b border-gray-100 dark:border-gray-800">
                        <tr class="text-[11px] font-semibold uppercase text-gray-500 dark:text-gray-400">
                            <th class="px-4 py-2.5 text-start w-12">No</th>
                            <th class="px-4 py-2.5 text-start">Nama Siswa</th>
                            <th class="px-4 py-2.5 text-start">NISN</th>
                            <th class="px-4 py-2.5 text-center w-14">JK</th>
                            <th class="px-4 py-2.5 text-start">Kelas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        <template x-for="(m, i) in filteredMembers()" :key="i">
                            <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                                <td class="px-4 py-2 text-gray-400" x-text="i + 1"></td>
                                <td class="px-4 py-2 font-semibold text-gray-800 dark:text-white/90" x-text="m.nama"></td>
                                <td class="px-4 py-2 font-mono text-gray-500 dark:text-gray-400" x-text="m.nisn"></td>
                                <td class="px-4 py-2 text-center" x-text="m.jk"></td>
                                <td class="px-4 py-2"><span class="inline-flex rounded-lg bg-gray-100 px-2 py-0.5 text-[11px] font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-300" x-text="m.kelas"></span></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
            <div class="flex items-center justify-end border-t border-gray-100 px-5 py-3 dark:border-gray-800">
                <button type="button" @click="membersModal = false" class="rounded-xl bg-gray-800 px-4 py-2 text-xs font-semibold text-white hover:bg-gray-900 dark:bg-white/10 cursor-pointer">Tutup</button>
            </div>
        </div>
    </div>

    <!-- Modal Konfirmasi Hapus -->
    <div x-cloak x-show="deleteModal" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="deleteModal = false"></div>
        <div class="relative z-10 w-full max-w-md overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
            <div class="p-5">
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Hapus Ekstrakurikuler?</h3>
                <p class="mt-1.5 text-xs text-gray-600 dark:text-gray-300">Anda yakin ingin menghapus <strong x-text="deleteName"></strong>?</p>
            </div>
            <form :action="deleteAction" method="POST" class="flex items-center justify-end gap-2 border-t border-gray-100 bg-gray-50/70 px-5 py-3.5 dark:border-gray-800 dark:bg-white/[0.02]">
                @csrf
                <button type="button" @click="deleteModal = false" class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 cursor-pointer">Batal</button>
                <button type="submit" class="rounded-xl bg-error-600 px-4 py-2 text-xs font-semibold text-white hover:bg-error-700 cursor-pointer">Ya, Hapus</button>
            </form>
        </div>
    </div>
</div>
@endsection
