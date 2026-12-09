@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Pengaturan umum website, mode pemeliharaan (maintenance), menu navigasi publik, dan pembersihan cache.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if(($plainPasswordCount ?? 0) > 0)
                <form action="{{ route('admin.utility.purge_plain_passwords') }}" method="POST" onsubmit="return confirm('Konversi seluruh {{ $plainPasswordCount }} akun ke bcrypt dan kosongkan password_plain? Akun tetap bisa login seperti biasa.')">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl border border-warning-300 bg-warning-50 px-3.5 py-2 text-xs font-semibold text-warning-800 hover:bg-warning-100 dark:border-warning-500/30 dark:bg-warning-500/15 dark:text-warning-300 cursor-pointer">
                        Amankan Sandi Legacy ({{ $plainPasswordCount }})
                    </button>
                </form>
            @endif
            <form action="{{ route('admin.utility.clear_cache', [], false) }}" method="POST" data-no-spa>
                @csrf
                <input type="hidden" name="tab" value="{{ $tab }}">
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 cursor-pointer transition">
                    Bersihkan Cache
                </button>
            </form>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif
    @if(session('warning'))
        <div class="rounded-xl border border-warning-200 bg-warning-50/80 p-4 text-sm text-warning-800 dark:border-warning-500/20 dark:bg-warning-500/10 dark:text-warning-300">{{ session('warning') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">{{ session('error') }}</div>
    @endif

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.utility.index', ['tab' => 'general']) }}" class="px-4 py-2 rounded-xl text-xs font-semibold {{ $tab === 'general' ? 'bg-brand-500 text-white' : 'bg-white border border-gray-200 text-gray-700 dark:bg-gray-900 dark:border-gray-800 dark:text-gray-300' }}">Pengaturan Umum</a>
        <a href="{{ route('admin.utility.index', ['tab' => 'maintenance']) }}" class="px-4 py-2 rounded-xl text-xs font-semibold {{ $tab === 'maintenance' ? 'bg-brand-500 text-white' : 'bg-white border border-gray-200 text-gray-700 dark:bg-gray-900 dark:border-gray-800 dark:text-gray-300' }}">Maintenance Mode</a>
        <a href="{{ route('admin.utility.index', ['tab' => 'menu']) }}" class="px-4 py-2 rounded-xl text-xs font-semibold {{ $tab === 'menu' ? 'bg-brand-500 text-white' : 'bg-white border border-gray-200 text-gray-700 dark:bg-gray-900 dark:border-gray-800 dark:text-gray-300' }}">Menu Publik ({{ count($menus) }})</a>
        <a href="{{ route('admin.utility.index', ['tab' => 'mobile']) }}" class="px-4 py-2 rounded-xl text-xs font-semibold {{ $tab === 'mobile' ? 'bg-brand-500 text-white' : 'bg-white border border-gray-200 text-gray-700 dark:bg-gray-900 dark:border-gray-800 dark:text-gray-300' }}">Aplikasi Mobile (APK)</a>
        <a href="{{ route('admin.utility.index', ['tab' => 'video_panduan']) }}" class="px-4 py-2 rounded-xl text-xs font-semibold {{ $tab === 'video_panduan' ? 'bg-brand-500 text-white' : 'bg-white border border-gray-200 text-gray-700 dark:bg-gray-900 dark:border-gray-800 dark:text-gray-300' }}">Video Panduan</a>
    </div>

    @if($tab === 'mobile')
        @include('pages.admin.system.partials._tab-mobile-apk')
    @elseif($tab === 'video_panduan')
        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] max-w-4xl">
            <h3 class="text-base font-bold text-gray-800 dark:text-white mb-1">Pengaturan Video Panduan YouTube (Dashboard GTK, Siswa &amp; Pimpinan)</h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-5">
                Tempel link YouTube (<code class="text-[11px]">https://youtu.be/...</code> atau <code class="text-[11px]">https://www.youtube.com/watch?v=...</code>). Video akan tampil otomatis di Dashboard sesuai peran masing-masing pengguna (termasuk saat dibuka lewat APK Android).
            </p>
            <form action="{{ route('admin.utility.save') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="tab" value="video_panduan">

                <div class="flex items-center justify-between rounded-xl border border-gray-200 bg-gray-50/70 p-3.5 dark:border-gray-800 dark:bg-gray-900/40">
                    <div>
                        <div class="text-xs font-bold text-gray-800 dark:text-white">Tampilkan Kartu Video Panduan di Dashboard</div>
                        <div class="text-[11px] text-gray-500 dark:text-gray-400">Nonaktifkan jika sekolah ingin menyembunyikan video panduan sementara.</div>
                    </div>
                    <select name="guide_videos_enabled" class="h-9 rounded-lg border border-gray-200 bg-white px-3 text-xs font-semibold text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        <option value="1" {{ ($settings['guide_videos_enabled'] ?? '1') !== '0' ? 'selected' : '' }}>Aktif (Tampil)</option>
                        <option value="0" {{ ($settings['guide_videos_enabled'] ?? '1') === '0' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>

                @foreach([
                    ['key' => 'guide_video_pimpinan_url', 'label' => 'Seri 1 — Pimpinan, Kepala Sekolah, Kurikulum & Admin', 'default' => 'https://youtu.be/RbMs1fm_xgo'],
                    ['key' => 'guide_video_gtk_url', 'label' => 'Seri 2 — Panduan Lengkap Guru / GTK & e-Rapor', 'default' => 'https://youtu.be/shB2zfR2gsw'],
                    ['key' => 'guide_video_tugas_tambahan_url', 'label' => 'Seri 3 — Panduan Wali Kelas & 8 Tugas Tambahan', 'default' => 'https://youtu.be/WC46H6PavAM'],
                    ['key' => 'guide_video_siswa_url', 'label' => 'Seri 4 — Panduan Lengkap Siswa (Web & APK)', 'default' => 'https://youtu.be/eDLdLbWlUhY'],
                    ['key' => 'guide_video_apk_url', 'label' => 'Seri 5 — Panduan Khusus Aplikasi Android (APK) GTK & Siswa', 'default' => 'https://youtu.be/265Wy3KhXGI'],
                ] as $vf)
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">{{ $vf['label'] }}</label>
                        <input type="url" name="{{ $vf['key'] }}"
                               value="{{ $settings[$vf['key']] ?? $vf['default'] }}"
                               placeholder="https://youtu.be/..."
                               class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    </div>
                @endforeach

                <div class="pt-2">
                    <button type="submit" class="inline-flex h-10 items-center rounded-xl bg-brand-500 px-5 text-xs font-bold text-white hover:bg-brand-600 shadow-theme-xs transition cursor-pointer">
                        Simpan Link Video Panduan
                    </button>
                </div>
            </form>
        </div>
    @elseif($tab === 'maintenance')
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 max-w-5xl">
            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                <h3 class="text-base font-bold text-gray-800 dark:text-white mb-4">Mode Maintenance Website</h3>
                <form action="{{ route('admin.utility.maintenance') }}" method="POST" class="space-y-4">
                    @csrf
                    <label class="flex items-center gap-3 cursor-pointer">
                        <input type="checkbox" name="maintenance_mode" value="1" {{ ($settings['maintenance_mode'] ?? '0') === '1' ? 'checked' : '' }} class="size-4 rounded border-gray-300 text-brand-500">
                        <span class="text-sm font-medium text-gray-800 dark:text-white">Aktifkan Mode Pemeliharaan (Halaman publik menampilkan pesan maintenance)</span>
                    </label>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Pesan Maintenance</label>
                        <textarea name="maintenance_message" rows="3" class="w-full rounded-xl border border-gray-200 bg-white p-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">{{ $settings['maintenance_message'] ?? 'Website sedang dalam pemeliharaan sistem.' }}</textarea>
                    </div>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-brand-500 text-xs sm:text-sm font-semibold text-white hover:bg-brand-600 cursor-pointer">Simpan Status Maintenance</button>
                </form>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] flex flex-col justify-between gap-4">
                <div>
                    <h3 class="text-base font-bold text-gray-800 dark:text-white mb-2">Pembersihan Cache Aplikasi</h3>
                    <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 leading-relaxed">
                        Bersihkan cache tampilan Blade, konfigurasi, route, data aplikasi, pengaturan maintenance, sitemap publik, serta OPcache server agar perubahan terbaru langsung aktif.
                    </p>
                </div>
                <form action="{{ route('admin.utility.clear_cache', [], false) }}" method="POST" data-no-spa>
                    @csrf
                    <input type="hidden" name="tab" value="maintenance">
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-gray-900 px-5 py-2.5 text-xs sm:text-sm font-semibold text-white hover:bg-gray-800 dark:bg-brand-500 dark:hover:bg-brand-600 cursor-pointer transition">
                        <span>Bersihkan Semua Cache Sekarang</span>
                    </button>
                </form>
            </div>
        </div>
    @elseif($tab === 'menu')
        <script id="utility-menu-tree-json" type="application/json">@json($menuTree ?? [])</script>
        <script>
            window.__utilityMenuManager = function () {
                let initialTree = [];
                try {
                    const el = document.getElementById('utility-menu-tree-json');
                    if (el && el.textContent) {
                        initialTree = JSON.parse(el.textContent);
                    }
                } catch (_) {
                    initialTree = [];
                }

                return {
                    tree: Array.isArray(initialTree) ? initialTree : [],
                    dirty: false,
                    saving: false,
                    saveMsg: '',
                    saveErr: '',
                    dragInfo: null,
                    dropHint: null,
                    editOpen: false,
                    editAction: '',
                    editForm: { id: 0, name: '', url: '', parent_id: 0, order_index: 0, target: '_self', status: 'Active' },

                    openEdit(item, parentId) {
                        this.editAction = '{{ url('admin/utility/menu/update') }}/' + item.id;
                        this.editForm = {
                            id: item.id,
                            name: item.name || '',
                            url: item.url || '',
                            parent_id: Number(parentId || 0),
                            order_index: Number(item.order_index || 0),
                            target: item.target || '_self',
                            status: item.status || 'Active',
                        };
                        this.editOpen = true;
                    },

                    markDirty() {
                        this.dirty = true;
                        this.saveMsg = '';
                        this.saveErr = '';
                    },

                    moveRoot(idx, delta) {
                        const target = idx + delta;
                        if (target < 0 || target >= this.tree.length) return;
                        const [item] = this.tree.splice(idx, 1);
                        this.tree.splice(target, 0, item);
                        this.markDirty();
                    },

                    moveSub(pIdx, sIdx, delta) {
                        const subs = this.tree[pIdx].submenus;
                        const target = sIdx + delta;
                        if (target < 0 || target >= subs.length) return;
                        const [item] = subs.splice(sIdx, 1);
                        subs.splice(target, 0, item);
                        this.markDirty();
                    },

                    indentIntoPrev(idx) {
                        if (idx <= 0) return;
                        const item = this.tree[idx];
                        if (item.submenus && item.submenus.length > 0) return;
                        const prev = this.tree[idx - 1];
                        this.tree.splice(idx, 1);
                        if (!Array.isArray(prev.submenus)) prev.submenus = [];
                        prev.submenus.push({
                            id: item.id,
                            parent_id: prev.id,
                            name: item.name,
                            url: item.url,
                            order_index: prev.submenus.length,
                            target: item.target,
                            status: item.status,
                        });
                        this.markDirty();
                    },

                    outdentSub(pIdx, sIdx) {
                        const parent = this.tree[pIdx];
                        const [sub] = parent.submenus.splice(sIdx, 1);
                        this.tree.splice(pIdx + 1, 0, {
                            id: sub.id,
                            parent_id: 0,
                            name: sub.name,
                            url: sub.url,
                            order_index: 0,
                            target: sub.target,
                            status: sub.status,
                            submenus: [],
                        });
                        this.markDirty();
                    },

                    startDrag(type, pIdx, sIdx = null) {
                        this.dragInfo = { type, pIdx, sIdx };
                    },

                    endDrag() {
                        this.dragInfo = null;
                        this.dropHint = null;
                    },

                    extractDragged() {
                        if (!this.dragInfo) return null;
                        const { type, pIdx, sIdx } = this.dragInfo;
                        if (type === 'root') {
                            return this.tree.splice(pIdx, 1)[0];
                        }
                        return this.tree[pIdx].submenus.splice(sIdx, 1)[0];
                    },

                    dropOnRoot(targetIdx, mode) {
                        if (!this.dragInfo) return;
                        const { type, pIdx, sIdx } = this.dragInfo;

                        if (type === 'root' && pIdx === targetIdx) {
                            this.endDrag();
                            return;
                        }

                        if (mode === 'nest') {
                            const candidate = type === 'root' ? this.tree[pIdx] : this.tree[pIdx].submenus[sIdx];
                            if (type === 'root' && candidate.submenus && candidate.submenus.length > 0) {
                                this.saveErr = 'Menu yang sudah memiliki submenu tidak bisa dijadikan submenu (maksimal 1 tingkat).';
                                this.endDrag();
                                return;
                            }
                            const targetId = this.tree[targetIdx].id;
                            const moved = this.extractDragged();
                            const newParent = this.tree.find(x => x.id === targetId);
                            if (newParent && moved) {
                                if (!Array.isArray(newParent.submenus)) newParent.submenus = [];
                                newParent.submenus.push({
                                    id: moved.id,
                                    parent_id: newParent.id,
                                    name: moved.name,
                                    url: moved.url,
                                    order_index: newParent.submenus.length,
                                    target: moved.target,
                                    status: moved.status,
                                });
                                this.markDirty();
                            }
                            this.endDrag();
                            return;
                        }

                        const targetId = this.tree[targetIdx].id;
                        const moved = this.extractDragged();
                        if (!moved) { this.endDrag(); return; }
                        if (!Array.isArray(moved.submenus)) moved.submenus = [];
                        moved.parent_id = 0;

                        let insertIdx = this.tree.findIndex(x => x.id === targetId);
                        if (insertIdx < 0) insertIdx = this.tree.length;
                        if (mode === 'after') insertIdx += 1;
                        this.tree.splice(insertIdx, 0, moved);
                        this.markDirty();
                        this.endDrag();
                    },

                    dropOnSub(targetPIdx, targetSIdx) {
                        if (!this.dragInfo) return;
                        const { type, pIdx, sIdx } = this.dragInfo;
                        if (type === 'sub' && pIdx === targetPIdx && sIdx === targetSIdx) {
                            this.endDrag();
                            return;
                        }
                        if (type === 'root' && this.tree[pIdx].submenus && this.tree[pIdx].submenus.length > 0) {
                            this.saveErr = 'Menu yang sudah memiliki submenu tidak bisa dijadikan submenu (maksimal 1 tingkat).';
                            this.endDrag();
                            return;
                        }
                        const targetParentId = this.tree[targetPIdx].id;
                        const targetSubId = this.tree[targetPIdx].submenus[targetSIdx].id;
                        const moved = this.extractDragged();
                        if (!moved) { this.endDrag(); return; }
                        const parent = this.tree.find(x => x.id === targetParentId);
                        if (parent) {
                            let insertIdx = parent.submenus.findIndex(x => x.id === targetSubId);
                            if (insertIdx < 0) insertIdx = parent.submenus.length;
                            parent.submenus.splice(insertIdx, 0, {
                                id: moved.id,
                                parent_id: parent.id,
                                name: moved.name,
                                url: moved.url,
                                order_index: insertIdx,
                                target: moved.target,
                                status: moved.status,
                            });
                            this.markDirty();
                        }
                        this.endDrag();
                    },

                    async saveOrder() {
                        this.saving = true;
                        this.saveMsg = '';
                        this.saveErr = '';
                        const payload = [];
                        this.tree.forEach((root, rIdx) => {
                            payload.push({ id: root.id, parent_id: 0, order_index: rIdx });
                            (root.submenus || []).forEach((sub, sIdx) => {
                                payload.push({ id: sub.id, parent_id: root.id, order_index: sIdx });
                            });
                        });

                        try {
                            const res = await fetch('{{ route('admin.utility.menu.reorder') }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                    'Accept': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest',
                                },
                                body: JSON.stringify({ items: payload }),
                            });
                            const data = await res.json();
                            if (res.ok && data.ok) {
                                this.dirty = false;
                                this.saveMsg = data.message || 'Urutan & hirarki menu berhasil disimpan.';
                            } else {
                                this.saveErr = data.message || 'Gagal menyimpan urutan menu.';
                            }
                        } catch (e) {
                            this.saveErr = 'Terjadi kesalahan jaringan saat menyimpan urutan.';
                        } finally {
                            this.saving = false;
                        }
                    }
                };
            };
        </script>
        <div
            x-data="window.__utilityMenuManager()"
            @keydown.escape.window="editOpen = false"
            class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start"
        >
            {{-- Kiri (8 kolom): Daftar Menu Hierarki Drag & Drop --}}
            <div class="lg:col-span-8 rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-gray-800">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white">
                            Daftar Menu (Drag &amp; Drop untuk Mengatur &amp; Membuat Submenu)
                        </h3>
                        <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">
                            Seret baris untuk mengubah urutan, seret ke tombol <strong>+ Sub</strong> atau klik panah <strong>&rarr;</strong> untuk menjadikan submenu (maks. 1 tingkat).
                        </p>
                    </div>
                    <button type="button" @click="saveOrder()" :disabled="saving"
                        class="inline-flex min-h-10 items-center gap-2 rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white shadow-theme-xs hover:bg-brand-600 transition cursor-pointer disabled:opacity-60"
                        :class="dirty ? 'ring-2 ring-brand-300 dark:ring-brand-500/40' : ''">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V7l-4-4Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 3v5h8V3M7 21v-7h10v7" />
                        </svg>
                        <span x-text="saving ? 'Menyimpan...' : (dirty ? 'Simpan Urutan & Hirarki *' : 'Simpan Urutan & Hirarki')">Simpan Urutan &amp; Hirarki</span>
                    </button>
                </div>

                {{-- Feedback Save Order --}}
                <div x-show="saveMsg" x-cloak class="mx-5 mt-4 rounded-xl border border-success-200 bg-success-50/80 px-4 py-2.5 text-xs font-semibold text-success-700 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-300" x-text="saveMsg"></div>
                <div x-show="saveErr" x-cloak class="mx-5 mt-4 rounded-xl border border-error-200 bg-error-50/80 px-4 py-2.5 text-xs font-semibold text-error-700 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-300" x-text="saveErr"></div>

                <div class="p-4 sm:p-5 space-y-2.5">
                    <template x-if="tree.length === 0">
                        <div class="rounded-xl border border-dashed border-gray-200 py-10 text-center text-xs text-gray-400 dark:border-gray-700">
                            Belum ada item menu navigasi publik. Tambahkan melalui formulir di sebelah kanan.
                        </div>
                    </template>

                    <template x-for="(menu, pIdx) in tree" :key="menu.id">
                        <div class="space-y-1.5">
                            {{-- Top-Level Menu Item --}}
                            <div
                                draggable="true"
                                @dragstart="startDrag('root', pIdx)"
                                @dragend="endDrag()"
                                @dragover.prevent="dropHint = 'root-' + menu.id"
                                @dragleave="if (dropHint === 'root-' + menu.id) dropHint = null"
                                @drop.prevent="dropOnRoot(pIdx, 'before')"
                                class="group flex flex-wrap items-center justify-between gap-2 rounded-xl border bg-white px-3 py-2.5 transition dark:bg-gray-900"
                                :class="dropHint === 'root-' + menu.id
                                    ? 'border-brand-500 bg-brand-50/40 ring-2 ring-brand-200 dark:bg-brand-500/10'
                                    : (menu.status === 'Active' ? 'border-gray-200 hover:border-gray-300 dark:border-gray-800' : 'border-gray-200/70 bg-gray-50/70 opacity-75 dark:border-gray-800 dark:bg-gray-900/60')"
                            >
                                <div class="flex min-w-0 flex-1 items-center gap-2.5">
                                    {{-- Drag Grip --}}
                                    <span class="cursor-grab text-gray-400 hover:text-gray-600 active:cursor-grabbing shrink-0" title="Seret untuk memindahkan">
                                        <svg class="size-4" fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M7 4a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0Zm0 6a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0Zm0 6a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0Zm8-12a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0Zm0 6a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0Zm0 6a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0Z" />
                                        </svg>
                                    </span>

                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <strong class="text-xs sm:text-sm font-bold text-gray-800 dark:text-white" x-text="menu.name"></strong>
                                            <span class="font-mono text-[11px] text-gray-400 truncate max-w-[200px]" x-text="'(' + menu.url + ')'"></span>
                                            <span x-show="(menu.submenus || []).length > 0"
                                                  class="rounded-md bg-brand-50 px-1.5 py-0.5 text-[10px] font-bold text-brand-600 dark:bg-brand-500/15 dark:text-brand-300"
                                                  x-text="(menu.submenus || []).length + ' sub'"></span>
                                        </div>
                                    </div>
                                </div>

                                {{-- Actions --}}
                                <div class="flex flex-wrap items-center gap-1">
                                    {{-- Drop Zone to nest into this parent while dragging --}}
                                    <span
                                        x-show="dragInfo && !(dragInfo.type === 'root' && dragInfo.pIdx === pIdx)"
                                        x-cloak
                                        @dragover.prevent.stop="dropHint = 'nest-' + menu.id"
                                        @dragleave.stop="if (dropHint === 'nest-' + menu.id) dropHint = null"
                                        @drop.prevent.stop="dropOnRoot(pIdx, 'nest')"
                                        class="rounded-lg border border-dashed px-2 py-1 text-[10px] font-bold transition"
                                        :class="dropHint === 'nest-' + menu.id ? 'border-brand-500 bg-brand-500 text-white' : 'border-brand-300 bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300'"
                                    >
                                        + Jadi Submenu
                                    </span>

                                    {{-- Quick Reorder & Indent buttons --}}
                                    <button type="button" @click="moveRoot(pIdx, -1)" :disabled="pIdx === 0" title="Pindah ke atas"
                                        class="inline-flex size-7 items-center justify-center rounded-lg border border-gray-200 text-gray-500 hover:bg-gray-100 disabled:opacity-30 dark:border-gray-700 dark:text-gray-400 cursor-pointer">&uarr;</button>
                                    <button type="button" @click="moveRoot(pIdx, 1)" :disabled="pIdx === tree.length - 1" title="Pindah ke bawah"
                                        class="inline-flex size-7 items-center justify-center rounded-lg border border-gray-200 text-gray-500 hover:bg-gray-100 disabled:opacity-30 dark:border-gray-700 dark:text-gray-400 cursor-pointer">&darr;</button>
                                    <button type="button" @click="indentIntoPrev(pIdx)"
                                        :disabled="pIdx === 0 || (menu.submenus && menu.submenus.length > 0)"
                                        title="Jadikan submenu dari menu di atasnya"
                                        class="inline-flex size-7 items-center justify-center rounded-lg border border-gray-200 text-gray-500 hover:border-brand-400 hover:text-brand-600 disabled:opacity-30 dark:border-gray-700 dark:text-gray-400 cursor-pointer">&rarr;</button>

                                    {{-- Toggle Active/Inactive --}}
                                    <form :action="'{{ url('admin/utility/menu/toggle') }}/' + menu.id" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" title="Klik untuk aktifkan / nonaktifkan"
                                            class="inline-flex h-7 items-center rounded-lg px-2 text-[10px] font-bold transition cursor-pointer"
                                            :class="menu.status === 'Active'
                                                ? 'bg-success-50 text-success-700 hover:bg-success-100 dark:bg-success-500/15 dark:text-success-400'
                                                : 'bg-gray-100 text-gray-500 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-400'"
                                            x-text="menu.status === 'Active' ? 'Active' : 'Inactive'"></button>
                                    </form>

                                    {{-- Edit --}}
                                    <button type="button" @click="openEdit(menu, 0)" title="Edit Menu"
                                        class="inline-flex size-7 items-center justify-center rounded-lg bg-warning-500 text-white hover:bg-warning-600 transition cursor-pointer">
                                        <x-svg.edit class="size-3.5" />
                                    </button>

                                    {{-- Delete --}}
                                    <form :action="'{{ url('admin/utility/menu/delete') }}/' + menu.id" method="POST"
                                        onsubmit="return confirm('Hapus menu ini? Submenu di bawahnya akan dinaikkan ke menu utama.')" class="inline">
                                        @csrf
                                        <button type="submit" title="Hapus Menu"
                                            class="inline-flex size-7 items-center justify-center rounded-lg bg-error-500 text-white hover:bg-error-600 transition cursor-pointer">
                                            <x-svg.trash class="size-3.5" />
                                        </button>
                                    </form>
                                </div>
                            </div>

                            {{-- Submenus (Indented Level 2) --}}
                            <div x-show="menu.submenus && menu.submenus.length > 0" class="ms-6 sm:ms-8 space-y-1.5 border-s-2 border-brand-200 ps-3 dark:border-brand-500/30">
                                <template x-for="(sub, sIdx) in menu.submenus" :key="sub.id">
                                    <div
                                        draggable="true"
                                        @dragstart.stop="startDrag('sub', pIdx, sIdx)"
                                        @dragend="endDrag()"
                                        @dragover.prevent.stop="dropHint = 'sub-' + sub.id"
                                        @dragleave.stop="if (dropHint === 'sub-' + sub.id) dropHint = null"
                                        @drop.prevent.stop="dropOnSub(pIdx, sIdx)"
                                        class="flex flex-wrap items-center justify-between gap-2 rounded-xl border bg-gray-50/70 px-3 py-2 transition dark:bg-gray-800/50"
                                        :class="dropHint === 'sub-' + sub.id
                                            ? 'border-brand-500 bg-brand-50/50 ring-2 ring-brand-200 dark:bg-brand-500/15'
                                            : (sub.status === 'Active' ? 'border-gray-200/80 dark:border-gray-700/80' : 'border-gray-200/60 opacity-70 dark:border-gray-800')"
                                    >
                                        <div class="flex min-w-0 flex-1 items-center gap-2">
                                            <span class="cursor-grab text-gray-400 hover:text-gray-600 active:cursor-grabbing shrink-0">
                                                <svg class="size-3.5" fill="currentColor" viewBox="0 0 20 20">
                                                    <path d="M7 4a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0Zm0 6a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0Zm0 6a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0Zm8-12a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0Zm0 6a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0Zm0 6a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0Z" />
                                                </svg>
                                            </span>
                                            <span class="text-xs font-semibold text-gray-800 dark:text-gray-100" x-text="sub.name"></span>
                                            <span class="font-mono text-[11px] text-gray-400 truncate max-w-[180px]" x-text="'(' + sub.url + ')'"></span>
                                        </div>

                                        <div class="flex flex-wrap items-center gap-1">
                                            <button type="button" @click="moveSub(pIdx, sIdx, -1)" :disabled="sIdx === 0" title="Naik"
                                                class="inline-flex size-7 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:bg-gray-100 disabled:opacity-30 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 cursor-pointer">&uarr;</button>
                                            <button type="button" @click="moveSub(pIdx, sIdx, 1)" :disabled="sIdx === menu.submenus.length - 1" title="Turun"
                                                class="inline-flex size-7 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:bg-gray-100 disabled:opacity-30 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 cursor-pointer">&darr;</button>
                                            <button type="button" @click="outdentSub(pIdx, sIdx)" title="Keluarkan menjadi Menu Utama"
                                                class="inline-flex size-7 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 hover:border-brand-400 hover:text-brand-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 cursor-pointer">&larr;</button>

                                            <form :action="'{{ url('admin/utility/menu/toggle') }}/' + sub.id" method="POST" class="inline">
                                                @csrf
                                                <button type="submit"
                                                    class="inline-flex h-7 items-center rounded-lg px-2 text-[10px] font-bold transition cursor-pointer"
                                                    :class="sub.status === 'Active'
                                                        ? 'bg-success-50 text-success-700 hover:bg-success-100 dark:bg-success-500/15 dark:text-success-400'
                                                        : 'bg-gray-100 text-gray-500 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-400'"
                                                    x-text="sub.status === 'Active' ? 'Active' : 'Inactive'"></button>
                                            </form>

                                            <button type="button" @click="openEdit(sub, menu.id)" title="Edit Submenu"
                                                class="inline-flex size-7 items-center justify-center rounded-lg bg-warning-500 text-white hover:bg-warning-600 transition cursor-pointer">
                                                <x-svg.edit class="size-3.5" />
                                            </button>

                                            <form :action="'{{ url('admin/utility/menu/delete') }}/' + sub.id" method="POST"
                                                onsubmit="return confirm('Hapus submenu ini?')" class="inline">
                                                @csrf
                                                <button type="submit" title="Hapus Submenu"
                                                    class="inline-flex size-7 items-center justify-center rounded-lg bg-error-500 text-white hover:bg-error-600 transition cursor-pointer">
                                                    <x-svg.trash class="size-3.5" />
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="border-t border-gray-100 bg-gray-50/70 px-5 py-3 text-[11px] text-gray-500 dark:border-gray-800 dark:bg-gray-900/50 dark:text-gray-400">
                    Tips: Setelah mengubah urutan atau memindahkan submenu, klik <strong>Simpan Urutan &amp; Hirarki</strong> agar langsung tampil di navbar website publik.
                </div>
            </div>

            {{-- Kanan (4 kolom): Tambah Menu + Halaman Statis --}}
            <div class="lg:col-span-4 space-y-5">
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white mb-4">Tambah Menu</h3>
                    <form action="{{ route('admin.utility.menu.store') }}" method="POST" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Nama Menu <span class="text-error-500">*</span></label>
                            <input type="text" name="name" required placeholder="Masukkan nama menu"
                                class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Parent Menu</label>
                            <select name="parent_id"
                                class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                <option value="0">-- Parent (Top Level) --</option>
                                @foreach($parentMenus as $pm)
                                    <option value="{{ $pm->id }}">{{ $pm->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">URL <span class="text-error-500">*</span></label>
                            <input type="text" name="url" required placeholder="Contoh: berita, #, atau https://..."
                                class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Urutan</label>
                                <input type="number" name="order_index" value="0"
                                    class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Target</label>
                                <select name="target"
                                    class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                    <option value="_self">Same Window</option>
                                    <option value="_blank">New Tab</option>
                                </select>
                            </div>
                        </div>
                        <button type="submit"
                            class="inline-flex min-h-10 w-full items-center justify-center gap-1.5 rounded-xl bg-success-600 py-2.5 text-xs font-semibold text-white hover:bg-success-700 transition cursor-pointer">
                            <x-svg.plus class="size-4" />
                            <span>Tambah Menu</span>
                        </button>
                    </form>
                </div>

                {{-- Card Halaman Statis Quick-Add (Matching smanben1) --}}
                <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
                    <div class="border-b border-gray-100 px-5 py-3.5 dark:border-gray-800">
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white">Halaman Statis</h3>
                    </div>
                    <div class="divide-y divide-gray-100 dark:divide-gray-800 max-h-64 overflow-y-auto custom-scrollbar">
                        @forelse($staticPages ?? [] as $sp)
                            <div class="flex items-center justify-between gap-2 px-5 py-2.5">
                                <span class="truncate text-xs font-semibold text-gray-700 dark:text-gray-200">{{ $sp->title }}</span>
                                <form action="{{ route('admin.utility.menu.store') }}" method="POST" class="shrink-0">
                                    @csrf
                                    <input type="hidden" name="name" value="{{ $sp->title }}" />
                                    <input type="hidden" name="url" value="halaman/{{ $sp->slug }}" />
                                    <input type="hidden" name="parent_id" value="0" />
                                    <button type="submit" title="Tambahkan ke Menu Publik"
                                        class="inline-flex size-7 items-center justify-center rounded-lg bg-brand-50 text-brand-600 hover:bg-brand-500 hover:text-white dark:bg-brand-500/15 dark:text-brand-300 transition cursor-pointer">
                                        <x-svg.plus class="size-3.5" />
                                    </button>
                                </form>
                            </div>
                        @empty
                            <div class="px-5 py-6 text-center text-xs text-gray-400">
                                Tidak ada halaman statis yang dipublikasikan.
                            </div>
                        @endforelse
                    </div>
                    <div class="border-t border-gray-100 bg-gray-50/60 px-5 py-2.5 text-[11px] text-gray-500 dark:border-gray-800 dark:bg-gray-900/50 dark:text-gray-400">
                        Klik <strong>+</strong> untuk menambah halaman statis langsung ke menu navigasi.
                    </div>
                </div>
            </div>

            {{-- Modal Edit Menu --}}
            <div x-show="editOpen" x-cloak class="fixed inset-0 z-99999 flex items-center justify-center p-4">
                <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="editOpen = false"></div>
                <div class="relative z-10 w-full max-w-md overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl dark:border-gray-800 dark:bg-gray-900">
                    <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4 dark:border-gray-800">
                        <h3 class="text-base font-bold text-gray-900 dark:text-white">Edit Item Menu</h3>
                        <button type="button" @click="editOpen = false" class="text-gray-400 hover:text-gray-600 cursor-pointer"><x-svg.x class="size-5" /></button>
                    </div>
                    <form :action="editAction" method="POST" class="p-5 space-y-3.5">
                        @csrf
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Nama Menu <span class="text-error-500">*</span></label>
                            <input type="text" name="name" x-model="editForm.name" required
                                class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">URL / Path <span class="text-error-500">*</span></label>
                            <input type="text" name="url" x-model="editForm.url" required
                                class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Parent Menu</label>
                            <select name="parent_id" x-model="editForm.parent_id"
                                class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                <option value="0">-- Parent (Top Level) --</option>
                                @foreach($parentMenus as $pm)
                                    <option value="{{ $pm->id }}">{{ $pm->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="grid grid-cols-3 gap-2.5">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Urutan</label>
                                <input type="number" name="order_index" x-model="editForm.order_index"
                                    class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Target</label>
                                <select name="target" x-model="editForm.target"
                                    class="h-10 w-full rounded-xl border border-gray-200 bg-white px-2.5 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                    <option value="_self">Tab Saat Ini</option>
                                    <option value="_blank">Tab Baru</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Status</label>
                                <select name="status" x-model="editForm.status"
                                    class="h-10 w-full rounded-xl border border-gray-200 bg-white px-2.5 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                    <option value="Active">Aktif</option>
                                    <option value="Inactive">Nonaktif</option>
                                </select>
                            </div>
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="editOpen = false"
                                class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Batal</button>
                            <button type="submit"
                                class="rounded-xl bg-brand-500 px-5 py-2 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @else
        <!-- Toggle Aktif / Nonaktif Fitur Chat Sekolah -->
        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                <div>
                    <h3 class="text-base font-bold text-gray-800 dark:text-white">Kontrol Fitur Chat &amp; Pesan Internal Sekolah</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Aktifkan atau nonaktifkan akses chat antar Admin, GTK, Wali Kelas, Guru Wali, dan Siswa (berlaku serentak di Web &amp; APK Mobile).</p>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold {{ ($settings['chat_enabled'] ?? '1') === '1' ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-300' : 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-300' }}">
                    <span class="size-2 rounded-full {{ ($settings['chat_enabled'] ?? '1') === '1' ? 'bg-success-500' : 'bg-error-500' }}"></span>
                    {{ ($settings['chat_enabled'] ?? '1') === '1' ? 'Chat Aktif' : 'Chat Nonaktif' }}
                </span>
            </div>
            <form action="{{ route('admin.utility.save') }}" method="POST" class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 rounded-xl border border-gray-200 bg-gray-50/60 p-4 dark:border-gray-700 dark:bg-gray-800/40">
                @csrf
                <label class="flex items-start gap-3 cursor-pointer">
                    <input type="hidden" name="chat_enabled" value="0">
                    <input type="checkbox" name="chat_enabled" value="1" {{ ($settings['chat_enabled'] ?? '1') === '1' ? 'checked' : '' }} class="mt-0.5 size-4 rounded border-gray-300 text-brand-500">
                    <div>
                        <span class="block text-sm font-semibold text-gray-800 dark:text-white">Aktifkan Fitur Chat Sekolah (<code>/chat</code> &amp; APK)</span>
                        <span class="block text-xs text-gray-500 dark:text-gray-400 mt-0.5">Jika dinonaktifkan, ikon chat, menu chat, dan akses percakapan otomatis disembunyikan untuk seluruh pengguna.</span>
                    </div>
                </label>
                <button type="submit" class="shrink-0 px-5 py-2 rounded-xl bg-brand-500 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Simpan Status Chat</button>
            </form>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
                <div>
                    <h3 class="text-base font-bold text-gray-800 dark:text-white mb-1">Akses Dokumen &amp; Pengumuman Kelulusan Portal Siswa</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Menu SKL, E-Ijazah, dan Info Kelulusan (khusus Kelas XII) pada sidebar Web maupun <strong>APK Siswa</strong> otomatis tampil begitu diaktifkan di sini.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 text-[11px] font-bold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                        SKL PDF e-Rapor: {{ (int) ($sklUploadedCount ?? 0) }} Siswa
                    </span>
                    <a href="{{ route('admin.kelulusan.index') }}"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-success-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-success-700 transition no-underline">
                        <x-svg.upload class="size-3.5" />
                        <span>Upload &amp; Kelola SKL PDF e-Rapor</span>
                    </a>
                </div>
            </div>
            <form action="{{ route('admin.utility.save') }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <label class="flex items-start gap-3 rounded-xl border border-gray-200 bg-gray-50/60 p-4 cursor-pointer dark:border-gray-700 dark:bg-gray-800/40">
                        <input type="hidden" name="siswa_kelulusan_enabled" value="0">
                        <input type="checkbox" name="siswa_kelulusan_enabled" value="1" {{ ($settings['siswa_kelulusan_enabled'] ?? '0') === '1' ? 'checked' : '' }} class="mt-0.5 size-4 rounded border-gray-300 text-brand-500">
                        <div>
                            <span class="block text-sm font-semibold text-gray-800 dark:text-white">Pengumuman Kelulusan (Khusus Kelas XII)</span>
                            <span class="block text-xs text-gray-500 dark:text-gray-400 mt-0.5">Tampilkan menu <code>/siswa/kelulusan</code> di Web &amp; APK Siswa Kelas XII.</span>
                        </div>
                    </label>
                    <label class="flex items-start gap-3 rounded-xl border border-gray-200 bg-gray-50/60 p-4 cursor-pointer dark:border-gray-700 dark:bg-gray-800/40">
                        <input type="hidden" name="siswa_skl_enabled" value="0">
                        <input type="checkbox" name="siswa_skl_enabled" value="1" {{ ($settings['siswa_skl_enabled'] ?? '0') === '1' ? 'checked' : '' }} class="mt-0.5 size-4 rounded border-gray-300 text-brand-500">
                        <div>
                            <span class="block text-sm font-semibold text-gray-800 dark:text-white">Aktifkan Menu SKL (PDF e-Rapor)</span>
                            <span class="block text-xs text-gray-500 dark:text-gray-400 mt-0.5">Tampilkan menu <code>/siswa/skl</code> di Web &amp; APK agar siswa dapat melihat &amp; mengunduh file SKL PDF dari e-Rapor.</span>
                        </div>
                    </label>
                    <label class="flex items-start gap-3 rounded-xl border border-gray-200 bg-gray-50/60 p-4 cursor-pointer dark:border-gray-700 dark:bg-gray-800/40">
                        <input type="hidden" name="siswa_e_ijazah_enabled" value="0">
                        <input type="checkbox" name="siswa_e_ijazah_enabled" value="1" {{ ($settings['siswa_e_ijazah_enabled'] ?? '0') === '1' ? 'checked' : '' }} class="mt-0.5 size-4 rounded border-gray-300 text-brand-500">
                        <div>
                            <span class="block text-sm font-semibold text-gray-800 dark:text-white">Aktifkan Menu E-Ijazah Digital</span>
                            <span class="block text-xs text-gray-500 dark:text-gray-400 mt-0.5">Tampilkan menu <code>/siswa/e_ijazah</code> di Web &amp; APK Kelas XII.</span>
                        </div>
                    </label>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Jadwal Buka Amplop / Countdown (WITA)</label>
                        <input type="datetime-local" name="siswa_kelulusan_open_at" value="{{ $settings['siswa_kelulusan_open_at'] ?? '' }}"
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                        <p class="mt-1 text-[11px] text-gray-400">Amplop &amp; SKL terkunci dengan hitung mundur sampai waktu ini tiba. Kosongkan jika langsung dibuka.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Nomor SK Kelulusan (Opsional)</label>
                        <input type="text" name="siswa_kelulusan_sk" value="{{ $settings['siswa_kelulusan_sk'] ?? '' }}" placeholder="Contoh: 421.3/120/SMAN.BNL/2026"
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Pesan Resmi Pengumuman Kelulusan</label>
                        <input type="text" name="siswa_kelulusan_pesan" value="{{ $settings['siswa_kelulusan_pesan'] ?? 'Selamat atas kelulusan Anda! Semoga sukses meraih cita-cita di jenjang berikutnya.' }}"
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="px-5 py-2 rounded-xl bg-brand-500 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Simpan Akses Dokumen &amp; Kelulusan</button>
                </div>
            </form>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="text-base font-bold text-gray-800 dark:text-white mb-4">Konfigurasi Key-Value Sistem (`settings`)</h3>
            <form action="{{ route('admin.utility.save') }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @forelse($settings as $k => $v)
                        @if(in_array($k, ['chat_enabled', 'siswa_skl_enabled', 'siswa_e_ijazah_enabled', 'siswa_kelulusan_enabled', 'siswa_kelulusan_open_at', 'siswa_kelulusan_sk', 'siswa_kelulusan_pesan'], true)) @continue @endif
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1 font-mono">{{ $k }}</label>
                            <input type="text" name="{{ $k }}" value="{{ $v }}" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                        </div>
                    @empty
                        <p class="text-xs text-gray-400 col-span-2">Belum ada entri di tabel settings.</p>
                    @endforelse
                </div>
                <div class="flex justify-end pt-3">
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-brand-500 text-xs sm:text-sm font-semibold text-white hover:bg-brand-600 cursor-pointer">Simpan Pengaturan</button>
                </div>
            </form>
        </div>
    @endif
</div>
@endsection
