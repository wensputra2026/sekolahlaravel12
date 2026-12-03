@extends('layouts.app')

@section('content')
<div
    x-data="orgChartAdmin({
        initialNodes: @js($nodes),
        gtkList: @js($gtkList),
        initialTab: @js($tab),
        csrfToken: '{{ csrf_token() }}',
        saveDesignUrl: '{{ route('admin.struktur_organisasi.save_design') }}',
        storeUrl: '{{ route('admin.struktur_organisasi.store') }}',
        updateBaseUrl: '{{ url('/admin/struktur-organisasi/update') }}',
        deleteBaseUrl: '{{ url('/admin/struktur-organisasi/delete') }}'
    })"
    x-init="init()"
    class="space-y-5"
>
    <!-- Header -->
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-xl font-bold text-gray-800 dark:text-white/90">Struktur Organisasi Sekolah</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Kelola jabatan, hubungkan langsung ke data GTK (foto &amp; NIP otomatis), dan atur posisi bagan secara visual untuk halaman publik.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('public.organization') }}" target="_blank"
                class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                <span>Lihat Halaman Publik</span>
            </a>
            <a href="{{ route('admin.struktur_organisasi.print') }}" target="_blank"
                class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Cetak Bagan</span>
            </a>
            <form action="{{ route('admin.struktur_organisasi.sync_gtk') }}" method="POST">
                @csrf
                <button type="submit"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-brand-200 bg-brand-50 px-3.5 py-2 text-xs font-semibold text-brand-700 hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-300 cursor-pointer">
                    <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span>Sinkron dari GTK</span>
                </button>
            </form>
            <button type="button" @click="openCreateModal()"
                class="inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 shadow-theme-xs cursor-pointer">
                <x-svg.plus class="size-4" />
                <span>Tambah Jabatan</span>
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-3.5 text-xs sm:text-sm font-medium text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-3.5 text-xs sm:text-sm font-medium text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-3.5 text-xs sm:text-sm font-medium text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">
            <ul class="list-disc ps-4 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Tabs & Quick Stats -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <button type="button" @click="tab = 'design'"
                :class="tab === 'design' ? 'bg-brand-500 text-white shadow-theme-xs' : 'bg-white border border-gray-200 text-gray-700 hover:bg-gray-50 dark:bg-gray-900 dark:border-gray-800 dark:text-gray-300'"
                class="rounded-xl px-4 py-2 text-xs font-semibold transition cursor-pointer">
                Desainer Bagan Visual
            </button>
            <button type="button" @click="tab = 'list'"
                :class="tab === 'list' ? 'bg-brand-500 text-white shadow-theme-xs' : 'bg-white border border-gray-200 text-gray-700 hover:bg-gray-50 dark:bg-gray-900 dark:border-gray-800 dark:text-gray-300'"
                class="rounded-xl px-4 py-2 text-xs font-semibold transition cursor-pointer">
                Daftar Jabatan (<span x-text="nodes.length"></span>)
            </button>
        </div>
        <div x-show="saveNotice" x-cloak class="rounded-lg bg-success-50 px-3 py-1.5 text-xs font-semibold text-success-700 dark:bg-success-500/15 dark:text-success-300" x-text="saveNotice"></div>
    </div>

    <!-- TAB 1: VISUAL DRAG & DROP DESIGNER -->
    <div x-show="tab === 'design'" class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <!-- Designer Toolbar -->
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 px-4 py-3 dark:border-gray-800 bg-gray-50/70 dark:bg-gray-900/50">
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="applyAutoLayout()"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 cursor-pointer">
                    <span>Auto-Susun Bagan</span>
                </button>
                <div class="inline-flex items-center rounded-lg border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800 overflow-hidden">
                    <button type="button" @click="zoom = Math.max(0.5, Number((zoom - 0.1).toFixed(2)))" class="px-2.5 py-1.5 text-xs font-bold text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700 cursor-pointer">&minus;</button>
                    <span class="px-2 text-[11px] font-semibold text-gray-600 dark:text-gray-300" x-text="Math.round(zoom * 100) + '%'"></span>
                    <button type="button" @click="zoom = Math.min(1.5, Number((zoom + 0.1).toFixed(2)))" class="px-2.5 py-1.5 text-xs font-bold text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700 cursor-pointer">+</button>
                    <button type="button" @click="zoom = 1" class="border-s border-gray-200 dark:border-gray-700 px-2.5 py-1.5 text-[11px] font-semibold text-gray-500 hover:bg-gray-100 dark:text-gray-300 cursor-pointer">Reset</button>
                </div>
                <span class="text-[11px] text-gray-500 dark:text-gray-400">Geser kartu untuk mengatur posisi &bull; Klik tombol edit pada kartu untuk ubah atasan/cabang.</span>
            </div>
            <button type="button" @click="saveDesign()" :disabled="saving"
                class="inline-flex items-center gap-1.5 rounded-xl bg-success-600 px-4 py-2 text-xs font-semibold text-white hover:bg-success-700 disabled:opacity-60 shadow-theme-xs cursor-pointer">
                <span x-text="saving ? 'Menyimpan...' : 'Simpan Posisi Bagan'"></span>
            </button>
        </div>

        <!-- Interactive Scrollable Canvas -->
        <div class="relative overflow-auto custom-scrollbar bg-[radial-gradient(#cbd5e1_1px,transparent_1px)] dark:bg-[radial-gradient(#334155_1px,transparent_1px)] [background-size:20px_20px] min-h-[540px] max-h-[72vh]"
            @mousemove.window="onDragMove($event)"
            @mouseup.window="onDragEnd()">
            <div class="relative origin-top-left transition-transform duration-100"
                :style="`width: ${canvasWidth}px; height: ${canvasHeight}px; transform: scale(${zoom});`">

                <!-- Orthogonal SVG Connector Lines -->
                <svg class="pointer-events-none absolute inset-0" :width="canvasWidth" :height="canvasHeight">
                    <template x-for="edge in connectorEdges" :key="edge.key">
                        <path :d="edge.path" fill="none" stroke="#1d4ed8" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" :stroke-dasharray="edge.dashed ? '6 4' : ''" opacity="0.75"></path>
                    </template>
                </svg>

                <!-- Draggable Node Cards -->
                <template x-for="node in nodes" :key="node.id">
                    <div
                        @mousedown="onDragStart($event, node)"
                        :style="`left: ${node.x}px; top: ${node.y}px; width: ${NODE_W}px;`"
                        :class="[
                            node.parent_id === null ? 'ring-2 ring-brand-500 bg-brand-600 text-white' : 'bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-gray-800 dark:text-white',
                            draggingId === node.id ? 'z-30 shadow-2xl scale-[1.02]' : 'z-10 shadow-theme-sm hover:shadow-theme-md',
                            node.status !== 'Active' ? 'opacity-55' : ''
                        ]"
                        class="absolute select-none rounded-2xl p-3 cursor-grab active:cursor-grabbing transition-shadow"
                    >
                        <div class="flex items-center gap-2.5">
                            <img :src="node.avatar_url" :alt="node.display_name"
                                class="size-11 rounded-full object-cover object-top shrink-0 border-2"
                                :class="node.parent_id === null ? 'border-white/70 bg-white' : 'border-brand-200 bg-gray-100 dark:border-brand-500/40'" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-xs font-bold leading-snug" x-text="node.display_name"></p>
                                <p class="truncate text-[11px] font-medium"
                                    :class="node.parent_id === null ? 'text-brand-100' : 'text-brand-600 dark:text-brand-400'"
                                    x-text="node.position"></p>
                                <p x-show="node.nip" class="truncate text-[10px] opacity-75" x-text="'NIP ' + node.nip"></p>
                            </div>
                        </div>
                        <div class="mt-2 pt-2 flex items-center justify-between border-t text-[10px]"
                            :class="node.parent_id === null ? 'border-white/20 text-brand-100' : 'border-gray-100 dark:border-gray-800 text-gray-400'">
                            <span x-text="branchLabel(node.branch_side)"></span>
                            <div class="flex items-center gap-1" @mousedown.stop>
                                <button type="button" @click="openEditModal(node)"
                                    class="rounded px-1.5 py-0.5 font-semibold cursor-pointer"
                                    :class="node.parent_id === null ? 'bg-white/20 text-white hover:bg-white/30' : 'bg-brand-50 text-brand-700 hover:bg-brand-100 dark:bg-brand-500/15 dark:text-brand-300'">
                                    Edit
                                </button>
                                <button type="button" @click="openCreateModal(node.id)"
                                    title="Tambah bawahan langsung"
                                    class="rounded px-1.5 py-0.5 font-semibold cursor-pointer"
                                    :class="node.parent_id === null ? 'bg-white/20 text-white hover:bg-white/30' : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-200'">
                                    + Anak
                                </button>
                            </div>
                        </div>
                    </div>
                </template>

                <div x-show="nodes.length === 0" class="absolute inset-0 flex flex-col items-center justify-center p-8 text-center">
                    <p class="text-sm font-semibold text-gray-500">Belum ada data jabatan di Struktur Organisasi.</p>
                    <button type="button" @click="openCreateModal()" class="mt-3 rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white cursor-pointer">+ Tambah Jabatan Pertama</button>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 2: TABLE LIST CRUD -->
    <div x-show="tab === 'list'" x-cloak class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead class="bg-gray-50 dark:bg-gray-900/60 border-b border-gray-200 dark:border-gray-800 text-[11px] uppercase tracking-wider text-gray-500">
                    <tr>
                        <th class="px-4 py-3 text-start">Personel</th>
                        <th class="px-4 py-3 text-start">Jabatan</th>
                        <th class="px-4 py-3 text-start">Atasan / Induk</th>
                        <th class="px-4 py-3 text-center">Cabang</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    <template x-for="node in nodes" :key="'row-' + node.id">
                        <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <img :src="node.avatar_url" :alt="node.display_name" class="size-10 rounded-full object-cover object-top border border-gray-200 dark:border-gray-700 shrink-0" />
                                    <div class="min-w-0">
                                        <div class="font-bold text-gray-800 dark:text-white truncate" x-text="node.display_name"></div>
                                        <div class="text-[11px] text-gray-400" x-text="node.nip ? 'NIP ' + node.nip : (node.gtk_id ? 'Terhubung Data GTK' : 'Manual')"></div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 font-semibold text-brand-700 dark:text-brand-300" x-text="node.position"></td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-300" x-text="parentName(node.parent_id)"></td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-0.5 text-[11px] font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-300" x-text="branchLabel(node.branch_side)"></span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span :class="node.status === 'Active' ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-300' : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400'"
                                    class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold" x-text="node.status === 'Active' ? 'Aktif' : 'Nonaktif'"></span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" @click="openEditModal(node)"
                                        class="rounded-lg bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700 hover:bg-brand-100 dark:bg-brand-500/15 dark:text-brand-300 cursor-pointer">Edit</button>
                                    <form :action="deleteBaseUrl + '/' + node.id" method="POST" onsubmit="return confirm('Hapus jabatan ini dari struktur organisasi?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg bg-error-50 px-2.5 py-1 text-xs font-semibold text-error-700 hover:bg-error-100 dark:bg-error-500/15 dark:text-error-300 cursor-pointer">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL: TAMBAH / EDIT JABATAN -->
    <div x-cloak x-show="modalOpen" @keydown.escape.window="modalOpen = false"
        class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="modalOpen = false"></div>
        <div class="relative z-10 w-full max-w-lg rounded-2xl border border-gray-200 bg-white p-5 shadow-2xl dark:border-gray-800 dark:bg-gray-900 max-h-[90vh] overflow-y-auto custom-scrollbar">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-gray-800">
                <h3 class="text-sm font-bold text-gray-800 dark:text-white" x-text="form.id ? 'Edit Jabatan Struktur Organisasi' : 'Tambah Jabatan Baru'"></h3>
                <button type="button" @click="modalOpen = false" class="text-gray-400 hover:text-gray-700 dark:hover:text-white text-lg cursor-pointer">&times;</button>
            </div>

            <form :action="formAction" method="POST" enctype="multipart/form-data" class="mt-4 space-y-3.5">
                @csrf
                <input type="hidden" name="redirect_tab" :value="tab">

                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Pilih dari Data GTK (Opsional — Otomatis isi Nama, NIP &amp; Foto)</label>
                    <select name="gtk_id" x-model="form.gtk_id" @change="onSelectGtk()"
                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <option value="">— Input Manual (mis. Komite Sekolah / Pengawas) —</option>
                        <template x-for="g in gtkList" :key="g.id">
                            <option :value="String(g.id)" x-text="g.nama + (g.nip ? ' — ' + g.nip : '')"></option>
                        </template>
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Nama Jabatan <span class="text-error-500">*</span></label>
                        <input type="text" name="position" x-model="form.position" required placeholder="Contoh: Wakasek Kurikulum"
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Nama Pejabat</label>
                        <input type="text" name="name" x-model="form.name" placeholder="Otomatis dari GTK atau ketik manual"
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">NIP (Opsional)</label>
                        <input type="text" name="nip" x-model="form.nip" placeholder="Opsional"
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Atasan / Induk Bagan</label>
                        <select name="parent_id" x-model="form.parent_id"
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="">— Puncak / Root (Kepala Sekolah) —</option>
                            <template x-for="p in nodes.filter(n => n.id !== form.id)" :key="'p-' + p.id">
                                <option :value="String(p.id)" x-text="p.position + ' (' + p.display_name + ')'"></option>
                            </template>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Posisi Cabang</label>
                        <select name="branch_side" x-model="form.branch_side"
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="center">Di Bawah Induk</option>
                            <option value="left">Samping Kanan (Koordinasi)</option>
                            <option value="right">Samping Kiri (Staff/TU)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Urutan</label>
                        <input type="number" min="0" name="order_index" x-model="form.order_index"
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Status</label>
                        <select name="status" x-model="form.status"
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="Active">Aktif</option>
                            <option value="Inactive">Nonaktif</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Upload Foto Khusus (Opsional — jika kosong pakai foto/avatar GTK)</label>
                    <input type="file" name="photo" accept="image/*"
                        class="block w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-xs text-gray-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300" />
                    <label x-show="form.id && form.has_custom_photo" x-cloak class="mt-2 inline-flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300 cursor-pointer">
                        <input type="checkbox" name="remove_photo" value="1" class="rounded border-gray-300 text-error-500">
                        <span>Hapus foto khusus saat ini</span>
                    </label>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-100 dark:border-gray-800">
                    <button type="button" @click="modalOpen = false" class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Batal</button>
                    <button type="submit" class="rounded-xl bg-brand-500 px-5 py-2 text-xs font-semibold text-white hover:bg-brand-600 shadow-theme-xs cursor-pointer" x-text="form.id ? 'Simpan Perubahan' : 'Simpan Jabatan'"></button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function orgChartAdmin(cfg) {
    return {
        NODE_W: 230,
        NODE_H: 100,
        V_GAP: 72,
        H_GAP: 36,
        nodes: [],
        gtkList: cfg.gtkList || [],
        tab: cfg.initialTab || 'design',
        zoom: 1,
        saving: false,
        saveNotice: '',
        draggingId: null,
        dragOffsetX: 0,
        dragOffsetY: 0,
        modalOpen: false,
        deleteBaseUrl: cfg.deleteBaseUrl,
        form: {
            id: null,
            gtk_id: '',
            position: '',
            name: '',
            nip: '',
            parent_id: '',
            branch_side: 'center',
            order_index: 1,
            status: 'Active',
            has_custom_photo: false
        },

        get formAction() {
            return this.form.id ? `${cfg.updateBaseUrl}/${this.form.id}` : cfg.storeUrl;
        },

        init() {
            const raw = (cfg.initialNodes || []).map(n => ({
                ...n,
                x: n.position_x !== null && n.position_x !== undefined ? Number(n.position_x) : null,
                y: n.position_y !== null && n.position_y !== undefined ? Number(n.position_y) : null,
            }));
            this.nodes = raw;
            const allPositioned = raw.length > 0 && raw.every(n => n.x !== null && n.y !== null);
            if (!allPositioned) {
                this.applyAutoLayout();
            }
        },

        applyAutoLayout() {
            const map = new Map();
            const children = new Map();
            this.nodes.forEach(n => {
                map.set(n.id, n);
                const pid = n.parent_id ?? null;
                if (!children.has(pid)) children.set(pid, []);
                children.get(pid).push(n.id);
            });

            const splitDir = (pid) => {
                const all = children.get(pid) || [];
                const vertical = [], right = [], left = [];
                all.forEach(cid => {
                    const c = map.get(cid);
                    const side = c?.branch_side || 'center';
                    if (side === 'left') right.push(cid);
                    else if (side === 'right') left.push(cid);
                    else vertical.push(cid);
                });
                return { vertical, right, left };
            };

            const sizeOf = (id) => {
                const { vertical, right, left } = splitDir(id);
                const vertW = vertical.length === 0
                    ? this.NODE_W
                    : vertical.reduce((s, cid) => s + sizeOf(cid).w, 0) + this.H_GAP * (vertical.length - 1);
                const sideExtra = (right.length > 0 ? this.NODE_W + this.H_GAP : 0) + (left.length > 0 ? this.NODE_W + this.H_GAP : 0);
                return { w: Math.max(this.NODE_W + sideExtra, vertW) };
            };

            const place = (id, x, y) => {
                const n = map.get(id);
                if (!n) return;
                n.x = Math.round(x);
                n.y = Math.round(y);
                const { vertical, right, left } = splitDir(id);

                let ry = y;
                right.forEach(cid => {
                    place(cid, x + this.NODE_W + this.H_GAP + 24, ry);
                    ry += this.NODE_H + 24;
                });

                let ly = y;
                left.forEach(cid => {
                    place(cid, x - this.NODE_W - this.H_GAP - 24, ly);
                    ly += this.NODE_H + 24;
                });

                if (vertical.length > 0) {
                    const totalW = vertical.reduce((s, cid) => s + sizeOf(cid).w, 0) + this.H_GAP * (vertical.length - 1);
                    let sx = x + this.NODE_W / 2 - totalW / 2;
                    vertical.forEach(cid => {
                        const w = sizeOf(cid).w;
                        place(cid, sx + w / 2 - this.NODE_W / 2, y + this.NODE_H + this.V_GAP);
                        sx += w + this.H_GAP;
                    });
                }
            };

            const roots = children.get(null) || [];
            let startX = 480;
            roots.forEach(rid => {
                place(rid, startX, 48);
                startX += sizeOf(rid).w + 80;
            });

            // Normalize coordinates so minimum X/Y has comfortable 48px padding
            const minX = Math.min(...this.nodes.map(n => n.x ?? 48), 48);
            if (minX < 48) {
                const shift = 48 - minX;
                this.nodes.forEach(n => { n.x = Math.round((n.x ?? 48) + shift); });
            }
        },

        get canvasWidth() {
            const maxX = this.nodes.reduce((m, n) => Math.max(m, (n.x ?? 0) + this.NODE_W + 80), 960);
            return Math.max(960, maxX);
        },

        get canvasHeight() {
            const maxY = this.nodes.reduce((m, n) => Math.max(m, (n.y ?? 0) + this.NODE_H + 90), 540);
            return Math.max(540, maxY);
        },

        get connectorEdges() {
            const map = new Map(this.nodes.map(n => [n.id, n]));
            const edges = [];
            this.nodes.forEach(child => {
                if (!child.parent_id || !map.has(child.parent_id)) return;
                const parent = map.get(child.parent_id);
                const side = child.branch_side || 'center';

                let d = '';
                let dashed = false;
                if (side === 'left') {
                    // Child to the right of parent (e.g. Komite Sekolah)
                    const x1 = parent.x + this.NODE_W;
                    const y1 = parent.y + this.NODE_H / 2;
                    const x2 = child.x;
                    const y2 = child.y + this.NODE_H / 2;
                    const mx = (x1 + x2) / 2;
                    d = `M ${x1} ${y1} L ${mx} ${y1} L ${mx} ${y2} L ${x2} ${y2}`;
                    dashed = true;
                } else if (side === 'right') {
                    // Child to the left of parent (e.g. Kepala TU)
                    const x1 = parent.x;
                    const y1 = parent.y + this.NODE_H / 2;
                    const x2 = child.x + this.NODE_W;
                    const y2 = child.y + this.NODE_H / 2;
                    const mx = (x1 + x2) / 2;
                    d = `M ${x1} ${y1} L ${mx} ${y1} L ${mx} ${y2} L ${x2} ${y2}`;
                } else {
                    const x1 = parent.x + this.NODE_W / 2;
                    const y1 = parent.y + this.NODE_H;
                    const x2 = child.x + this.NODE_W / 2;
                    const y2 = child.y;
                    const my = y1 + (y2 - y1) / 2;
                    d = `M ${x1} ${y1} L ${x1} ${my} L ${x2} ${my} L ${x2} ${y2}`;
                }
                edges.push({ key: `${parent.id}-${child.id}`, path: d, dashed });
            });
            return edges;
        },

        onDragStart(ev, node) {
            if (ev.button !== 0) return;
            this.draggingId = node.id;
            this.dragOffsetX = ev.clientX / this.zoom - node.x;
            this.dragOffsetY = ev.clientY / this.zoom - node.y;
        },

        onDragMove(ev) {
            if (!this.draggingId) return;
            const node = this.nodes.find(n => n.id === this.draggingId);
            if (!node) return;
            node.x = Math.max(16, Math.round(ev.clientX / this.zoom - this.dragOffsetX));
            node.y = Math.max(16, Math.round(ev.clientY / this.zoom - this.dragOffsetY));
        },

        onDragEnd() {
            this.draggingId = null;
        },

        async saveDesign() {
            this.saving = true;
            this.saveNotice = '';
            try {
                const payload = this.nodes.map(n => ({
                    id: n.id,
                    parent_id: n.parent_id,
                    branch_side: n.branch_side || 'center',
                    connector_from: n.branch_side === 'left' ? 'right' : (n.branch_side === 'right' ? 'left' : 'bottom'),
                    position_x: n.x,
                    position_y: n.y,
                }));
                const r = await fetch(cfg.saveDesignUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': cfg.csrfToken
                    },
                    body: JSON.stringify({ nodes: payload })
                });
                const data = await r.json();
                if (r.ok) {
                    this.saveNotice = data.message || 'Tata letak bagan berhasil disimpan!';
                    setTimeout(() => { this.saveNotice = ''; }, 4000);
                }
            } catch (_) {}
            this.saving = false;
        },

        openCreateModal(parentId = '') {
            this.form = {
                id: null,
                gtk_id: '',
                position: '',
                name: '',
                nip: '',
                parent_id: parentId ? String(parentId) : '',
                branch_side: 'center',
                order_index: this.nodes.length + 1,
                status: 'Active',
                has_custom_photo: false
            };
            this.modalOpen = true;
        },

        openEditModal(node) {
            this.form = {
                id: node.id,
                gtk_id: node.gtk_id ? String(node.gtk_id) : '',
                position: node.position || '',
                name: node.name || '',
                nip: node.nip || '',
                parent_id: node.parent_id ? String(node.parent_id) : '',
                branch_side: node.branch_side || 'center',
                order_index: node.order_index ?? 0,
                status: node.status || 'Active',
                has_custom_photo: Boolean(node.photo)
            };
            this.modalOpen = true;
        },

        onSelectGtk() {
            const g = this.gtkList.find(item => String(item.id) === String(this.form.gtk_id));
            if (g) {
                this.form.name = g.nama;
                if (g.nip) this.form.nip = g.nip;
            }
        },

        parentName(pid) {
            if (!pid) return 'Puncak (Root)';
            const p = this.nodes.find(n => n.id === pid);
            return p ? `${p.position} — ${p.display_name}` : '-';
        },

        branchLabel(side) {
            if (side === 'left') return 'Samping Kanan';
            if (side === 'right') return 'Samping Kiri';
            return 'Di Bawah Induk';
        }
    };
}
</script>
@endpush
