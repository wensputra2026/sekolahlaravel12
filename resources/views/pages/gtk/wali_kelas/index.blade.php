@extends('layouts.app')

@section('content')
<style>
    .wk-modal-editor ul, .wk-rich-note ul { list-style-type: disc; padding-inline-start: 1.25rem; margin: 0.3rem 0; }
    .wk-modal-editor ol, .wk-rich-note ol { list-style-type: decimal; padding-inline-start: 1.25rem; margin: 0.3rem 0; }
    .wk-modal-editor p, .wk-rich-note p { margin-bottom: 0.3rem; }
    .wk-modal-editor p:last-child, .wk-rich-note p:last-child { margin-bottom: 0; }
    .wk-modal-editor:empty::before { content: attr(data-placeholder); color: #9ca3af; pointer-events: none; }
</style>

<div class="space-y-6" x-data="window.__wkIndexPage()">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Kelas Binaan: <strong class="text-brand-600 dark:text-brand-400">{{ $kelas->nama ?? 'Belum ditetapkan' }}</strong>
                @if(!empty($activeYear))
                    &bull; T.A. {{ $activeYear->year ?? $activeYear->tahun ?? '-' }} ({{ $activeYear->semester ?? '-' }})
                @endif
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if(!empty($kelasList) && $kelasList->count() > 1 && auth()->user()?->isAdmin())
                <form method="GET" class="w-44">
                    <x-ui.searchable-select name="kelas_id" :options="$kelasList->pluck('nama', 'id')->toArray()" :value="$kelas->id ?? ''" placeholder="Pilih Kelas" size="sm" :autoSubmit="true" />
                </form>
            @endif
            @if($kelas)
                <form method="POST" action="{{ route('gtk.wali_kelas.generate_users') }}" onsubmit="return confirm('Buat akun login otomatis untuk seluruh siswa aktif di kelas ini yang belum memiliki akun? Password default adalah NISN.')" class="inline">
                    @csrf
                    @if(request('kelas_id'))<input type="hidden" name="kelas_id" value="{{ request('kelas_id') }}">@endif
                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-brand-200 bg-brand-50 px-3.5 py-2 text-xs font-semibold text-brand-700 hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-300 transition cursor-pointer">
                        <x-svg.user-circle class="size-3.5" />
                        <span>Generate Akun Siswa</span>
                    </button>
                </form>
                <a href="{{ url('gtk/wali-kelas/export_students_excel' . (request('kelas_id') ? '?kelas_id=' . request('kelas_id') : '')) }}" class="inline-flex items-center gap-1.5 rounded-xl bg-success-500 px-3.5 py-2 text-xs font-semibold text-white hover:bg-success-600 shadow-theme-xs transition">Export Excel</a>
                <a href="{{ url('gtk/wali-kelas/export_students_pdf' . (request('kelas_id') ? '?kelas_id=' . request('kelas_id') : '')) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-xl bg-error-500 px-3.5 py-2 text-xs font-semibold text-white hover:bg-error-600 shadow-theme-xs transition">Export PDF</a>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">{{ session('error') }}</div>
    @endif

    @if(!$kelas)
        <div class="rounded-2xl border border-warning-200 bg-warning-50 p-5 text-sm text-warning-800 dark:border-warning-500/30 dark:bg-warning-500/10 dark:text-warning-300">
            Anda belum ditetapkan sebagai Wali Kelas untuk tahun ajaran aktif.
        </div>
    @else
        <!-- Real-time Attendance Card (matching smanben1/gtk/wali-kelas) -->
        <script id="wk-today-stats-json" type="application/json">@json($todayStats)</script>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <div class="lg:col-span-8 rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]"
                 x-data="{
                    stats: JSON.parse(document.getElementById('wk-today-stats-json')?.textContent || '{}'),
                    async refresh() {
                        try {
                            const res = await fetch('{{ url('gtk/wali-kelas/get_attendance_stats' . (request('kelas_id') ? '?kelas_id=' . request('kelas_id') : '')) }}', { headers: { 'Accept': 'application/json' } });
                            const d = await res.json();
                            if (d && d.status !== 'error') this.stats = d;
                        } catch (e) {}
                    }
                 }"
                 x-init="setInterval(() => refresh(), 30000)">
                <div class="flex items-center justify-between gap-2 mb-4">
                    <div class="flex items-center gap-2">
                        <span class="flex size-8 items-center justify-center rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                            <x-svg.check-circle class="size-4" />
                        </span>
                        <div>
                            <h3 class="text-sm font-bold text-gray-800 dark:text-white">Real-time Absensi Siswa Hari Ini</h3>
                            <p class="text-[11px] text-gray-500 dark:text-gray-400">{{ format_tanggal_indo(now()->toDateString()) }}</p>
                        </div>
                    </div>
                    <a href="{{ url('gtk/wali-kelas/absensi') }}" class="text-xs font-semibold text-brand-600 hover:underline dark:text-brand-400">Detail Absensi &rarr;</a>
                </div>

                <div class="grid grid-cols-2 gap-3 mb-4">
                    <div class="rounded-xl bg-brand-50/70 dark:bg-brand-500/10 p-3 text-center">
                        <div class="text-2xl font-bold text-brand-600 dark:text-brand-400" x-text="stats.hadir_total">{{ $todayStats['hadir_total'] }}</div>
                        <div class="text-[11px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Hadir Tepat</div>
                    </div>
                    <div class="rounded-xl bg-warning-50/70 dark:bg-warning-500/10 p-3 text-center">
                        <div class="text-2xl font-bold text-warning-600 dark:text-warning-400" x-text="stats.terlambat_total">{{ $todayStats['terlambat_total'] }}</div>
                        <div class="text-[11px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Terlambat / Pulang Cepat</div>
                    </div>
                </div>

                <div class="space-y-3 text-xs">
                    <div>
                        <div class="flex justify-between mb-1">
                            <span class="font-medium text-gray-600 dark:text-gray-300">Hadir</span>
                            <span class="font-bold text-gray-800 dark:text-white" x-text="stats.hadir_text">{{ $todayStats['hadir_text'] }}</span>
                        </div>
                        <div class="h-2 w-full rounded-full bg-gray-100 dark:bg-gray-800 overflow-hidden">
                            <div class="h-full rounded-full bg-brand-500 transition-all duration-500" :style="'width:' + stats.hadir_perc + '%'"></div>
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between mb-1">
                            <span class="font-medium text-gray-600 dark:text-gray-300">Terlambat</span>
                            <span class="font-bold text-gray-800 dark:text-white" x-text="stats.terlambat_text">{{ $todayStats['terlambat_text'] }}</span>
                        </div>
                        <div class="h-2 w-full rounded-full bg-gray-100 dark:bg-gray-800 overflow-hidden">
                            <div class="h-full rounded-full bg-warning-500 transition-all duration-500" :style="'width:' + stats.terlambat_perc + '%'"></div>
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between mb-1">
                            <span class="font-medium text-gray-600 dark:text-gray-300">Belum Absen</span>
                            <span class="font-bold text-gray-800 dark:text-white" x-text="stats.belum_absen_text">{{ $todayStats['belum_absen_text'] }}</span>
                        </div>
                        <div class="h-2 w-full rounded-full bg-gray-100 dark:bg-gray-800 overflow-hidden">
                            <div class="h-full rounded-full bg-gray-400 dark:bg-gray-600 transition-all duration-500" :style="'width:' + stats.belum_absen_perc + '%'"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Class Gender Summary -->
            <div class="lg:col-span-4 grid grid-cols-3 lg:grid-cols-1 gap-3">
                <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] flex flex-col justify-center">
                    <p class="text-xs text-gray-500 dark:text-gray-400">Total Siswa Aktif</p>
                    <p class="text-2xl font-bold text-gray-800 dark:text-white mt-0.5">{{ $genderStats['total'] ?? 0 }}</p>
                </div>
                <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] flex flex-col justify-center">
                    <p class="text-xs text-gray-500 dark:text-gray-400">Laki-Laki (L)</p>
                    <p class="text-2xl font-bold text-brand-600 dark:text-brand-400 mt-0.5">{{ $genderStats['L'] ?? 0 }}</p>
                </div>
                <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] flex flex-col justify-center">
                    <p class="text-xs text-gray-500 dark:text-gray-400">Perempuan (P)</p>
                    <p class="text-2xl font-bold text-theme-pink-500 mt-0.5">{{ $genderStats['P'] ?? 0 }}</p>
                </div>
            </div>
        </div>

        <!-- Search & Per-Page Bar -->
        <form method="GET" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] flex flex-wrap items-center gap-3">
            @if(request('kelas_id'))<input type="hidden" name="kelas_id" value="{{ request('kelas_id') }}">@endif
            <input type="text" name="keyword" value="{{ $keyword ?? '' }}" placeholder="Cari nama, NISN, atau NIPD..." class="h-9 flex-1 min-w-[200px] rounded-xl border border-gray-300 bg-transparent px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
            <select name="per_page" onchange="this.form.submit()" class="h-9 rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                @foreach([10, 25, 50, 100] as $pp)
                    <option value="{{ $pp }}" {{ ($perPage ?? 25) == $pp ? 'selected' : '' }}>{{ $pp }} / hal</option>
                @endforeach
            </select>
            <button type="submit" class="h-9 rounded-xl bg-brand-500 px-4 text-xs font-semibold text-white hover:bg-brand-600 transition cursor-pointer">Cari</button>
            @if(!empty($keyword))
                <a href="{{ url('gtk/wali-kelas' . (request('kelas_id') ? '?kelas_id=' . request('kelas_id') : '')) }}" class="h-9 inline-flex items-center rounded-xl border border-gray-300 px-3 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Reset</a>
            @endif
        </form>

        <!-- Students Table -->
        <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-start text-xs sm:text-sm">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800/20">
                            <th class="py-3.5 px-4 text-center w-12">No</th>
                            <th class="py-3.5 px-4 text-start">Nama Siswa</th>
                            <th class="py-3.5 px-4 text-start">NISN / NIPD</th>
                            <th class="py-3.5 px-4 text-start">WA Ortu</th>
                            <th class="py-3.5 px-4 text-center">L/P</th>
                            <th class="py-3.5 px-4 text-start">Agama</th>
                            <th class="py-3.5 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @php $rowStart = method_exists($students, 'firstItem') ? ($students->firstItem() ?? 1) : 1; @endphp
                        @forelse($students as $idx => $s)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                                <td class="py-3 px-4 text-center text-gray-400">{{ $rowStart + $idx }}</td>
                                <td class="py-3 px-4 font-semibold text-gray-800 dark:text-white">{{ $s->nama }}</td>
                                <td class="py-3 px-4 font-mono text-xs text-gray-600 dark:text-gray-300">{{ $s->nisn ?: '-' }} / {{ $s->nipd ?: '-' }}</td>
                                <td class="py-3 px-4">
                                    @if(!empty($s->no_wa_ortu))
                                        <span class="text-xs font-semibold text-success-600 dark:text-success-400">{{ $s->no_wa_ortu }}</span>
                                    @else
                                        <span class="text-xs text-gray-400">-</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $s->jk === 'L' ? 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-400' : 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400' }}">{{ $s->jk ?: '-' }}</span>
                                </td>
                                <td class="py-3 px-4 text-gray-600 dark:text-gray-300">{{ $s->agama ?: '-' }}</td>
                                <td class="py-3 px-4 text-center">
                                    <div class="inline-flex flex-wrap items-center justify-center gap-1.5">
                                        <button type="button"
                                                data-id="{{ $s->id }}"
                                                data-nama="{{ $s->nama }}"
                                                data-wa="{{ $s->no_wa_ortu ?? '' }}"
                                                @click="openWaModal($el.dataset.id, $el.dataset.nama, $el.dataset.wa)"
                                                class="rounded-lg border border-success-200 bg-success-50 px-2.5 py-1 text-xs font-semibold text-success-700 hover:bg-success-100 dark:border-success-500/30 dark:bg-success-500/15 dark:text-success-300 cursor-pointer"
                                                title="Update Nomor WA Orang Tua">
                                            WA Ortu
                                        </button>
                                        <button type="button"
                                                data-id="{{ $s->id }}"
                                                data-nama="{{ $s->nama }}"
                                                data-nisn="{{ $s->nisn ?: '-' }}"
                                                @click="openCatatanModal($el.dataset.id, $el.dataset.nama, $el.dataset.nisn)"
                                                class="rounded-lg bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700 hover:bg-brand-100 dark:bg-brand-500/15 dark:text-brand-400 cursor-pointer"
                                                title="Catat & Lihat Riwayat Catatan Wali Kelas">
                                            Catatan
                                        </button>
                                        <a href="{{ url('gtk/wali-kelas/req_perubahan/' . $s->id) }}" class="rounded-lg border border-gray-300 px-2.5 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/5" title="Ajukan Perubahan Identitas & Upload Berkas">Ubah &amp; Berkas</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="py-12"><x-common.empty-state title="Tidak Ada Siswa" description="Belum ada siswa aktif pada kelas ini." /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if(method_exists($students, 'hasPages') && $students->hasPages())
                <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-800">
                    {{ $students->links() }}
                </div>
            @endif
        </div>
    @endif

    @include('pages.gtk.wali_kelas.partials._modal-catatan')
    @include('pages.gtk.wali_kelas.partials._modal-wa')
</div>

<script>
window.__wkIndexPage = function () {
    const baseCatatanUrl = @js(url('gtk/wali-kelas/catatan'));
    const saveCatatanUrl = @js(url('gtk/wali-kelas/simpan_catatan'));
    const todayStr = @js(date('Y-m-d'));

    return {
        waModal: false,
        waSiswaId: '',
        waSiswaNama: '',
        waNumber: '',
        waSaving: false,

        catatanModal: false,
        catatanSiswaId: '',
        catatanSiswaNama: '',
        catatanSiswaNisn: '-',
        catatanFullUrl: '#',
        catatanTanggal: todayStr,
        catatanPerkembangan: 'Baik',
        catatanItems: [],
        catatanLoading: false,
        catatanSaving: false,
        catatanFlash: '',
        catatanFlashType: 'success',
        catatanTemplates: [
            { label: 'Aktif & Disiplin', kategori: 'Sangat Baik', html: '<p>Siswa menunjukkan sikap <strong>disiplin, aktif berpartisipasi</strong> di kelas, dan menyelesaikan tugas tepat waktu.</p>' },
            { label: 'Prestasi Meningkat', kategori: 'Baik', html: '<p>Perkembangan akademik siswa <strong>meningkat dengan baik</strong>. Pertahankan semangat belajar dan konsistensi latihan.</p>' },
            { label: 'Pendampingan Kehadiran', kategori: 'Perlu Bimbingan', html: '<p>Perlu peningkatan <strong>kedisiplinan kehadiran</strong> di sekolah. Disarankan koordinasi rutin bersama orang tua/wali.</p>' },
            { label: 'Bimbingan Belajar', kategori: 'Perlu Perhatian Khusus', html: '<p>Siswa memerlukan <strong>pendampingan belajar tambahan</strong> pada beberapa mata pelajaran inti agar ketuntasan nilai tercapai.</p>' }
        ],

        csrf() {
            const meta = document.querySelector('meta[name=csrf-token]');
            return meta ? meta.getAttribute('content') : '';
        },

        openWaModal(id, nama, wa) {
            this.waSiswaId = id;
            this.waSiswaNama = nama;
            this.waNumber = wa || '';
            this.waModal = true;
        },

        async openCatatanModal(id, nama, nisn) {
            this.catatanSiswaId = id;
            this.catatanSiswaNama = nama;
            this.catatanSiswaNisn = nisn || '-';
            this.catatanFullUrl = baseCatatanUrl + '/' + id;
            this.catatanTanggal = todayStr;
            this.catatanPerkembangan = 'Baik';
            this.catatanFlash = '';
            this.catatanItems = [];
            this.catatanModal = true;
            this.catatanLoading = true;

            this.$nextTick(() => {
                if (this.$refs.catatanEditor) {
                    this.$refs.catatanEditor.innerHTML = '';
                }
                if (this.$refs.catatanDateInput && this.$refs.catatanDateInput._flatpickr) {
                    this.$refs.catatanDateInput._flatpickr.setDate(todayStr, false);
                } else if (typeof window.__initIndoDatePickers === 'function') {
                    window.__initIndoDatePickers(this.$el);
                }
            });

            try {
                const res = await fetch(baseCatatanUrl + '/' + id + '/json', {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                const data = await res.json();
                if (data && data.status === 'ok') {
                    this.catatanItems = data.items || [];
                }
            } catch (e) {
                this.catatanFlashType = 'error';
                this.catatanFlash = 'Gagal memuat riwayat catatan.';
            } finally {
                this.catatanLoading = false;
            }
        },

        execFmt(cmd) {
            const ed = this.$refs.catatanEditor;
            if (!ed) return;
            ed.focus();
            document.execCommand(cmd, false, null);
        },

        clearEditor() {
            if (this.$refs.catatanEditor) {
                this.$refs.catatanEditor.innerHTML = '';
                this.$refs.catatanEditor.focus();
            }
        },

        applyTemplate(tpl) {
            this.catatanPerkembangan = tpl.kategori;
            const ed = this.$refs.catatanEditor;
            if (!ed) return;
            const current = (ed.innerText || '').trim();
            ed.innerHTML = current ? (ed.innerHTML + tpl.html) : tpl.html;
            ed.focus();
        },

        badgeClass(perk) {
            if (perk === 'Sangat Baik') return 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400';
            if (perk === 'Perlu Bimbingan') return 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400';
            if (perk === 'Perlu Perhatian Khusus') return 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400';
            return 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300';
        },

        async submitCatatan() {
            const ed = this.$refs.catatanEditor;
            const html = ed ? ed.innerHTML.trim() : '';
            const plain = ed ? (ed.innerText || '').trim() : '';
            if (!plain) {
                this.catatanFlashType = 'error';
                this.catatanFlash = 'Isi catatan tidak boleh kosong.';
                return;
            }

            const dateVal = this.$refs.catatanDateInput ? this.$refs.catatanDateInput.value : this.catatanTanggal;
            this.catatanSaving = true;
            this.catatanFlash = '';

            try {
                const body = new FormData();
                body.append('_token', this.csrf());
                body.append('siswa_id', this.catatanSiswaId);
                body.append('tanggal', dateVal || todayStr);
                body.append('perkembangan', this.catatanPerkembangan);
                body.append('catatan', html);

                const res = await fetch(saveCatatanUrl, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': this.csrf() },
                    body: body
                });
                const data = await res.json();
                if (!res.ok || data.status !== 'ok') {
                    this.catatanFlashType = 'error';
                    this.catatanFlash = (data && data.message) ? data.message : 'Gagal menyimpan catatan.';
                    return;
                }
                if (data.item) {
                    this.catatanItems.unshift(data.item);
                }
                if (ed) ed.innerHTML = '';
                this.catatanFlashType = 'success';
                this.catatanFlash = data.message || 'Catatan berhasil disimpan.';
            } catch (e) {
                this.catatanFlashType = 'error';
                this.catatanFlash = 'Terjadi kesalahan jaringan saat menyimpan catatan.';
            } finally {
                this.catatanSaving = false;
            }
        },

        async deleteCatatan(item) {
            if (!confirm('Hapus catatan ini?')) return;
            try {
                const body = new FormData();
                body.append('_token', this.csrf());
                const res = await fetch(item.delete_url, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': this.csrf() },
                    body: body
                });
                if (res.ok) {
                    this.catatanItems = this.catatanItems.filter(x => x.id !== item.id);
                    this.catatanFlashType = 'success';
                    this.catatanFlash = 'Catatan wali kelas dihapus.';
                }
            } catch (e) {
                this.catatanFlashType = 'error';
                this.catatanFlash = 'Gagal menghapus catatan.';
            }
        }
    };
};
</script>
@endsection
