@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="window.__guruWaliPage()">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Daftar Siswa Bimbingan (Pendampingan Personal)</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Pendampingan personal Guru Wali terhadap siswa bimbingan (Kurikulum Merdeka)
                @if(!empty($activeYear))
                    &bull; T.A. <strong class="text-brand-600 dark:text-brand-400">{{ $activeYear->year ?? $activeYear->tahun ?? '-' }} ({{ $activeYear->semester ?? '-' }})</strong>
                @endif
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center rounded-xl bg-brand-50 px-3 py-2 text-xs font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                Total: {{ count($students) }} Siswa
            </span>
            @if(count($students) > 0)
                <button type="button"
                        data-id="{{ $students->first()->id }}"
                        data-nama="{{ $students->first()->nama }}"
                        data-kelas="{{ $students->first()->nama_kelas ?: '' }}"
                        @click="openModal($el.dataset.id, $el.dataset.nama, $el.dataset.kelas)"
                        class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2 text-xs sm:text-sm font-semibold text-white hover:bg-brand-600 shadow-theme-xs transition cursor-pointer">
                    <x-svg.plus class="size-4" />
                    <span>Tambah Catatan Cepat</span>
                </button>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">{{ session('error') }}</div>
    @endif

    <!-- Daftar Siswa Bimbingan (matching smanben1/gtk/guru-wali) -->
    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between gap-3">
            <h3 class="text-sm font-bold text-gray-800 dark:text-white flex items-center gap-2">
                <x-svg.users class="size-4 text-brand-500" />
                <span>Siswa Bimbingan Saya</span>
            </h3>
            <span class="text-xs text-gray-500 dark:text-gray-400">Klik <strong>Bimbing</strong> untuk melihat profil &amp; riwayat pendampingan per siswa</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/60 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800/30">
                        <th class="py-3.5 px-4 text-center w-12">No</th>
                        <th class="py-3.5 px-4 text-start">Siswa</th>
                        <th class="py-3.5 px-4 text-start">NISN / NIPD</th>
                        <th class="py-3.5 px-4 text-start">Kelas</th>
                        <th class="py-3.5 px-4 text-start">Kontak Siswa / Ortu</th>
                        <th class="py-3.5 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($students as $index => $s)
                        @php
                            $avatar = person_avatar($s->foto ?? null, $s->jk ?? null, 'siswa');
                            $waOrtu = preg_replace('/[^0-9]/', '', (string) ($s->no_wa_ortu ?? ''));
                            if (str_starts_with($waOrtu, '0')) {
                                $waOrtu = '62' . substr($waOrtu, 1);
                            }
                        @endphp
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                            <td class="py-3 px-4 text-center text-gray-400 font-medium">{{ $index + 1 }}</td>
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $avatar }}" alt="{{ $s->nama }}" class="size-10 rounded-full object-cover object-top ring-2 ring-gray-100 dark:ring-gray-800 shrink-0" loading="lazy">
                                    <div class="min-w-0">
                                        <div class="font-semibold text-gray-800 dark:text-white">{{ $s->nama }}</div>
                                        <div class="text-[11px] text-gray-500 dark:text-gray-400">{{ ($s->jk ?? '') === 'L' ? 'Laki-laki' : (($s->jk ?? '') === 'P' ? 'Perempuan' : '-') }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-4 font-mono text-xs">
                                <div class="font-semibold text-brand-600 dark:text-brand-400">{{ $s->nisn ?: '-' }}</div>
                                <div class="text-gray-400">{{ $s->nipd ?: '-' }}</div>
                            </td>
                            <td class="py-3 px-4">
                                <span class="inline-flex items-center rounded-full border border-brand-200 bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-700 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-300">
                                    {{ $s->nama_kelas ?: '-' }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-xs">
                                @if(!empty($s->hp))
                                    <div class="text-gray-700 dark:text-gray-300">HP: {{ $s->hp }}</div>
                                @endif
                                @if(!empty($s->no_wa_ortu))
                                    <div>
                                        <a href="https://wa.me/{{ $waOrtu }}" target="_blank" class="text-success-600 dark:text-success-400 font-medium hover:underline">
                                            WA Ortu: {{ $s->no_wa_ortu }}
                                        </a>
                                    </div>
                                @endif
                                @if(empty($s->hp) && empty($s->no_wa_ortu))
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    <button type="button"
                                            data-id="{{ $s->id }}"
                                            data-nama="{{ $s->nama }}"
                                            data-kelas="{{ $s->nama_kelas ?: '' }}"
                                            @click="openModal($el.dataset.id, $el.dataset.nama, $el.dataset.kelas)"
                                            class="inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-brand-600 shadow-theme-xs transition cursor-pointer">
                                        <x-svg.pencil class="size-3.5" />
                                        <span>Bimbing</span>
                                    </button>
                                    <a href="{{ route('gtk.guru_wali.catatan', $s->id) }}" title="Buka Halaman Profil & Riwayat Penuh"
                                       class="inline-flex items-center rounded-xl border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                        Detail
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 px-4 text-center">
                                <div class="max-w-md mx-auto">
                                    <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Belum ada siswa yang ditugaskan sebagai bimbingan personal Anda.</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Penetapan Guru Wali dilakukan oleh Admin di menu Master Data &rarr; Guru Wali.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3 border-t border-gray-100 bg-gray-50/40 dark:border-gray-800 dark:bg-white/[0.01] text-xs text-gray-500 dark:text-gray-400">
            Fungsi Guru Wali adalah memberikan pendampingan personal kepada siswa selama menempuh pendidikan (Kurikulum Merdeka).
        </div>
    </div>

    <!-- Riwayat Catatan Pendampingan Terbaru -->
    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between">
            <h3 class="text-sm font-bold text-gray-800 dark:text-white">Riwayat Catatan Pendampingan Terbaru</h3>
            <span class="text-xs text-gray-500 dark:text-gray-400">{{ count($catatan) }} catatan</span>
        </div>
        <div class="divide-y divide-gray-100 dark:divide-gray-800">
            @forelse($catatan as $c)
                <div class="p-4 sm:p-5 flex items-start justify-between gap-4 hover:bg-gray-50/40 dark:hover:bg-white/[0.01]">
                    <div class="space-y-1.5 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('gtk.guru_wali.catatan', $c->siswa_id) }}" class="font-bold text-sm text-brand-600 dark:text-brand-400 hover:underline">
                                {{ $c->nama_siswa ?: '-' }}
                            </a>
                            @if(!empty($c->nama_kelas))
                                <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">{{ $c->nama_kelas }}</span>
                            @endif
                            <span class="text-xs text-gray-400">&bull; {{ format_tanggal_indo($c->tanggal) }}</span>
                        </div>
                        <div class="text-xs sm:text-sm font-semibold text-gray-800 dark:text-white">{{ $c->topik }}</div>
                        @if(!empty($c->permasalahan))
                            <div class="text-xs text-gray-600 dark:text-gray-300"><strong class="text-gray-700 dark:text-gray-200">Masalah:</strong> <span class="[&_ul]:list-disc [&_ul]:ps-5">{!! render_rich_note($c->permasalahan) !!}</span></div>
                        @endif
                        @if(!empty($c->solusi_tindakan))
                            <div class="text-xs text-gray-600 dark:text-gray-300"><strong class="text-gray-700 dark:text-gray-200">Solusi / Tindak Lanjut:</strong> <span class="[&_ul]:list-disc [&_ul]:ps-5 [&_ol]:list-decimal [&_ol]:ps-5">{!! render_rich_note($c->solusi_tindakan) !!}</span></div>
                        @endif
                        @if(!empty($c->catatan))
                            <div class="text-xs text-gray-500 dark:text-gray-400 italic">{!! render_rich_note($c->catatan) !!}</div>
                        @endif
                    </div>
                    <form action="{{ route('gtk.guru_wali.catatan.delete', $c->id) }}" method="POST" onsubmit="return confirm('Hapus catatan pendampingan ini?')" class="shrink-0">
                        @csrf
                        <button type="submit" class="rounded-lg p-2 text-error-600 hover:bg-error-50 dark:hover:bg-error-500/10 cursor-pointer" title="Hapus Catatan">
                            <x-svg.trash class="size-4" />
                        </button>
                    </form>
                </div>
            @empty
                <div class="p-8 text-center text-xs text-gray-400">Belum ada catatan pendampingan yang tercatat.</div>
            @endforelse
        </div>
    </div>

    @include('pages.gtk.partials._modal-guru-wali-catatan')
</div>

<script>
window.__guruWaliPage = function () {
    const baseUrl = @js(url('gtk/guru-wali/catatan'));
    const storeUrl = @js(route('gtk.guru_wali.catatan.store'));
    const todayStr = @js(date('Y-m-d'));
    const studentMap = @js($students->mapWithKeys(fn ($s) => [(string) $s->id => ['nama' => $s->nama, 'kelas' => $s->nama_kelas ?: '']])->all());

    return {
        modalOpen: false,
        siswaId: '',
        siswaNama: '',
        siswaKelas: '',
        fullPageUrl: '#',
        tanggal: todayStr,
        topik: '',
        items: [],
        loading: false,
        saving: false,
        flashMsg: '',
        flashType: 'success',
        templates: [
            { label: 'Motivasi Belajar', topik: 'Pendampingan Motivasi & Kebiasaan Belajar', masalah: '<p>Konsentrasi belajar siswa sempat menurun pada beberapa mata pelajaran.</p>', solusi: '<ul><li>Menyusun jadwal belajar rutin di rumah</li><li>Evaluasi mingguan bersama Guru Wali</li></ul>' },
            { label: 'Pemilihan Jurusan/Karier', topik: 'Konsultasi Minat Bakat & Pilihan Lanjutan', masalah: '<p>Siswa masih mempertimbangkan pilihan jurusan/program studi lanjutan.</p>', solusi: '<p>Pemetaan nilai rapor, minat bakat, dan diskusi bersama orang tua.</p>' },
            { label: 'Kedisiplinan Kehadiran', topik: 'Pembinaan Kehadiran & Kedisiplinan', masalah: '<p>Tercatat keterlambatan/ketidakhadiran beberapa kali bulan ini.</p>', solusi: '<p>Komitmen datang tepat waktu dan koordinasi berkala dengan orang tua.</p>' },
        ],
        csrf() {
            const m = document.querySelector('meta[name=csrf-token]');
            return m ? m.getAttribute('content') : '';
        },
        openModal(id, nama, kelas) {
            this.siswaId = String(id || '');
            this.siswaNama = nama || (studentMap[this.siswaId]?.nama ?? '');
            this.siswaKelas = kelas || (studentMap[this.siswaId]?.kelas ?? '');
            this.fullPageUrl = baseUrl + '/' + this.siswaId;
            this.tanggal = todayStr;
            this.topik = '';
            this.flashMsg = '';
            this.modalOpen = true;
            this.$nextTick(() => {
                ['edMasalah', 'edSolusi', 'edCatatan'].forEach((r) => { if (this.$refs[r]) this.$refs[r].innerHTML = ''; });
                if (this.$refs.dateInput && this.$refs.dateInput._flatpickr) {
                    this.$refs.dateInput._flatpickr.setDate(todayStr, false);
                } else if (typeof window.__initIndoDatePickers === 'function') {
                    window.__initIndoDatePickers(this.$el);
                }
            });
            this.fetchHistory();
        },
        onSelectStudentChange() {
            const info = studentMap[String(this.siswaId)] || {};
            this.siswaNama = info.nama || '';
            this.siswaKelas = info.kelas || '';
            this.fullPageUrl = baseUrl + '/' + this.siswaId;
            this.fetchHistory();
        },
        async fetchHistory() {
            if (!this.siswaId) return;
            this.loading = true;
            this.items = [];
            try {
                const res = await fetch(baseUrl + '/' + this.siswaId + '/json', {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                const d = await res.json();
                if (d && d.status === 'ok') this.items = d.items || [];
            } catch (_) {}
            this.loading = false;
        },
        fmt(refName, cmd) {
            const el = this.$refs[refName];
            if (!el) return;
            el.focus();
            document.execCommand(cmd, false, null);
        },
        applyTemplate(tpl) {
            this.topik = tpl.topik;
            if (this.$refs.edMasalah) this.$refs.edMasalah.innerHTML = tpl.masalah;
            if (this.$refs.edSolusi) this.$refs.edSolusi.innerHTML = tpl.solusi;
        },
        async submitCatatan() {
            if (!this.topik.trim()) {
                this.flashType = 'error';
                this.flashMsg = 'Topik pembahasan wajib diisi.';
                return;
            }
            this.saving = true;
            this.flashMsg = '';
            try {
                const body = new FormData();
                body.append('_token', this.csrf());
                body.append('siswa_id', this.siswaId);
                body.append('tanggal', this.$refs.dateInput ? this.$refs.dateInput.value : this.tanggal);
                body.append('topik', this.topik.trim());
                body.append('permasalahan', this.$refs.edMasalah ? this.$refs.edMasalah.innerHTML.trim() : '');
                body.append('solusi_tindakan', this.$refs.edSolusi ? this.$refs.edSolusi.innerHTML.trim() : '');
                body.append('catatan', this.$refs.edCatatan ? this.$refs.edCatatan.innerHTML.trim() : '');
                const res = await fetch(storeUrl, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': this.csrf() },
                    body
                });
                const d = await res.json();
                if (!res.ok || d.status !== 'ok') {
                    this.flashType = 'error';
                    this.flashMsg = d.message || 'Gagal menyimpan catatan.';
                } else {
                    if (d.item) this.items.unshift(d.item);
                    this.topik = '';
                    ['edMasalah', 'edSolusi', 'edCatatan'].forEach((r) => { if (this.$refs[r]) this.$refs[r].innerHTML = ''; });
                    this.flashType = 'success';
                    this.flashMsg = d.message || 'Catatan pendampingan berhasil disimpan.';
                }
            } catch (_) {
                this.flashType = 'error';
                this.flashMsg = 'Terjadi kesalahan jaringan.';
            }
            this.saving = false;
        },
        async deleteItem(row) {
            if (!confirm('Hapus catatan pendampingan ini?')) return;
            try {
                const body = new FormData();
                body.append('_token', this.csrf());
                const res = await fetch(row.delete_url, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': this.csrf() },
                    body
                });
                if (res.ok) {
                    this.items = this.items.filter(x => x.id !== row.id);
                    this.flashType = 'success';
                    this.flashMsg = 'Catatan pendampingan berhasil dihapus.';
                }
            } catch (_) {}
        }
    };
};
</script>
@endsection
