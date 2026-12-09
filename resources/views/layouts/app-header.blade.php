@php
    $hdrUser = auth()->user();
    $hdrRawRole = strtolower($hdrUser?->role ?? 'admin');
    $hdrRole = strtolower(session('current_role', $hdrRawRole));
    $hdrIsAdmin = in_array($hdrRole, ['admin', 'operator', 'superadmin'], true);
    $hdrIsSiswa = ($hdrRole === 'siswa');

    $quickMenus = [];
    if ($hdrIsAdmin) {
        $quickMenus = [
            ['name' => 'Beranda / Dashboard Admin', 'cat' => 'Utama', 'url' => url('admin/dashboard')],
            ['name' => 'Data Siswa', 'cat' => 'Master Data', 'url' => url('admin/master/siswa')],
            ['name' => 'Leger Rapor Siswa', 'cat' => 'Master Data', 'url' => url('admin/master/siswa/leger_rapor')],
            ['name' => 'Data GTK / Guru', 'cat' => 'Master Data', 'url' => url('admin/master/gtk')],
            ['name' => 'Guru Wali', 'cat' => 'Master Data', 'url' => url('admin/master/guru_wali')],
            ['name' => 'Data Kelas', 'cat' => 'Master Data', 'url' => url('admin/master/kelas')],
            ['name' => 'Mata Pelajaran', 'cat' => 'Master Data', 'url' => url('admin/master/mata_pelajaran')],
            ['name' => 'Jurusan', 'cat' => 'Master Data', 'url' => url('admin/master/jurusan')],
            ['name' => 'Tahun Ajaran', 'cat' => 'Master Data', 'url' => url('admin/master/tahun_ajaran')],
            ['name' => 'Jadwal Pelajaran', 'cat' => 'Master Data', 'url' => url('admin/master/jadwal')],
            ['name' => 'Data Alumni', 'cat' => 'Master Data', 'url' => url('admin/alumni')],
            ['name' => 'Kalender Akademik', 'cat' => 'Akademik', 'url' => url('calendar')],
            ['name' => 'Pindah Kelas', 'cat' => 'Akademik', 'url' => url('admin/akademik/pindah_kelas')],
            ['name' => 'Kenaikan Kelas', 'cat' => 'Akademik', 'url' => url('admin/akademik/kenaikan_kelas')],
            ['name' => 'Materi Belajar (LMS)', 'cat' => 'Akademik', 'url' => url('admin/materi')],
            ['name' => 'Kelulusan Kelas XII & Laporan Cek', 'cat' => 'Akademik', 'url' => url('admin/kelulusan')],
            ['name' => 'PPDB - Pendaftar Calon PD Baru', 'cat' => 'PPDB', 'url' => url('admin/ppdb/registrations')],
            ['name' => 'PPDB - Pengaturan', 'cat' => 'PPDB', 'url' => url('admin/ppdb/settings')],
            ['name' => 'PPDB - Gelombang Pendaftaran', 'cat' => 'PPDB', 'url' => url('admin/ppdb/waves')],
            ['name' => 'PPDB - Kuota & Jalur', 'cat' => 'PPDB', 'url' => url('admin/ppdb/quotas')],
            ['name' => 'PPDB - Seleksi / Diterima', 'cat' => 'PPDB', 'url' => url('admin/ppdb/accepted')],
            ['name' => 'Monitoring Jurnal Mengajar / Harian', 'cat' => 'Monitoring', 'url' => url('admin/jurnal')],
            ['name' => 'Asesmen & Nilai', 'cat' => 'Monitoring', 'url' => url('admin/asesmen')],
            ['name' => 'Remedial & Pengayaan', 'cat' => 'Monitoring', 'url' => url('admin/remedial')],
            ['name' => '8 Standar Nasional Pendidikan', 'cat' => 'Monitoring', 'url' => url('admin/monitoring')],
            ['name' => 'Log & Rekap Absensi', 'cat' => 'Absensi', 'url' => url('admin/absensi/logs')],
            ['name' => 'Pendaftaran Wajah Absensi (GTK & Siswa)', 'cat' => 'Absensi', 'url' => url('admin/absensi/wajah')],
            ['name' => 'Pengaturan Lokasi GPS & WA Absensi', 'cat' => 'Absensi', 'url' => url('admin/absensi/settings')],
            ['name' => 'Blog / Berita & Pengumuman', 'cat' => 'Publikasi', 'url' => url('admin/post')],
            ['name' => 'Halaman Statis', 'cat' => 'Publikasi', 'url' => url('admin/halaman')],
            ['name' => 'Agenda Sekolah', 'cat' => 'Publikasi', 'url' => url('admin/agenda')],
            ['name' => 'Polling / Jajak Pendapat', 'cat' => 'Publikasi', 'url' => url('admin/polling')],
            ['name' => 'Sambutan Kepala Sekolah', 'cat' => 'Publikasi', 'url' => url('admin/sambutan')],
            ['name' => 'Komentar Artikel', 'cat' => 'Publikasi', 'url' => url('admin/komentar')],
            ['name' => 'Ekstrakurikuler', 'cat' => 'Publikasi', 'url' => url('admin/ekstrakurikuler')],
            ['name' => 'Prestasi Sekolah', 'cat' => 'Publikasi', 'url' => url('admin/prestasi')],
            ['name' => 'Fasilitas Sekolah', 'cat' => 'Publikasi', 'url' => url('admin/fasilitas')],
            ['name' => 'Galeri Foto', 'cat' => 'Media', 'url' => url('admin/galeri/foto')],
            ['name' => 'Galeri Video', 'cat' => 'Media', 'url' => url('admin/galeri/video')],
            ['name' => 'Slider Beranda', 'cat' => 'Media', 'url' => url('admin/slider')],
            ['name' => 'Unduhan / Download', 'cat' => 'Media', 'url' => url('admin/download')],
            ['name' => 'Profil Sekolah', 'cat' => 'Sekolah', 'url' => url('admin/profil_sekolah')],
            ['name' => 'Buku Tamu', 'cat' => 'Interaksi', 'url' => url('admin/bukutamu')],
            ['name' => 'Pesan Hubungi Kami', 'cat' => 'Interaksi', 'url' => url('admin/kontak')],
            ['name' => 'Permintaan Perubahan Data Siswa', 'cat' => 'Interaksi', 'url' => url('admin/perubahan_data')],
            ['name' => 'Manajemen Pengguna (Admin/GTK/Siswa)', 'cat' => 'Sistem', 'url' => url('admin/users/admin')],
            ['name' => 'Riwayat Aktivitas', 'cat' => 'Sistem', 'url' => url('admin/activity')],
            ['name' => 'Utility, Menu & Maintenance Mode', 'cat' => 'Sistem', 'url' => url('admin/utility')],
            ['name' => 'Backup & Restore Database SQL', 'cat' => 'Sistem', 'url' => url('admin/backup')],
        ];
    } elseif ($hdrIsSiswa) {
        $quickMenus = [
            ['name' => 'Dashboard Siswa', 'cat' => 'Utama', 'url' => url('siswa/dashboard')],
            ['name' => 'Absensi Mandiri', 'cat' => 'Akademik', 'url' => url('siswa/absensi')],
            ['name' => 'Materi Belajar (LMS)', 'cat' => 'Akademik', 'url' => url('siswa/materi')],
            ['name' => 'Mata Pelajaran', 'cat' => 'Akademik', 'url' => url('siswa/mata_pelajaran')],
            ['name' => 'Jadwal Pelajaran', 'cat' => 'Akademik', 'url' => url('siswa/jadwal')],
            ['name' => 'Wali Kelas & Guru Wali', 'cat' => 'Akademik', 'url' => url('siswa/wali_kelas')],
            ['name' => 'Profil Saya', 'cat' => 'Pribadi', 'url' => url('siswa/profil')],
            ['name' => 'Riwayat Aktivitas Saya', 'cat' => 'Pribadi', 'url' => url('siswa/activity_log')],
            ['name' => 'Surat Keterangan Lulus (SKL)', 'cat' => 'Pribadi', 'url' => url('siswa/skl')],
            ['name' => 'E-Ijazah Digital', 'cat' => 'Pribadi', 'url' => url('siswa/e_ijazah')],
        ];
    } else {
        $quickMenus = [
            ['name' => 'Dashboard GTK', 'cat' => 'GTK', 'url' => url('gtk/dashboard')],
            ['name' => 'Absensi Mandiri GTK', 'cat' => 'GTK', 'url' => url('gtk/absensi')],
            ['name' => 'Rekap Absensi GTK', 'cat' => 'GTK', 'url' => url('gtk/absensi/rekap')],
            ['name' => 'Jurnal Mengajar / Harian', 'cat' => 'GTK', 'url' => url('gtk/jurnal')],
            ['name' => 'Jadwal Mengajar', 'cat' => 'GTK', 'url' => url('gtk/jadwal')],
            ['name' => 'Materi Belajar (LMS)', 'cat' => 'GTK', 'url' => url('gtk/materi')],
            ['name' => 'Penilaian & Ekspor e-Rapor', 'cat' => 'GTK', 'url' => url('gtk/erapor-nilai')],
            ['name' => 'Remedial & Pengayaan', 'cat' => 'GTK', 'url' => url('gtk/remedial')],
            ['name' => 'Perangkat Pembelajaran', 'cat' => 'GTK', 'url' => url('gtk/perangkat')],
            ['name' => 'Siswa Bimbingan (Guru Wali)', 'cat' => 'GTK', 'url' => url('gtk/guru-wali')],
            ['name' => 'Profil Saya', 'cat' => 'Pribadi', 'url' => url('gtk/profile')],
            ['name' => 'Riwayat Aktivitas Saya', 'cat' => 'Pribadi', 'url' => url('gtk/activity_log')],
        ];
        if ($hdrRole === 'perpustakaan') {
            $quickMenus = array_merge([
                ['name' => 'Scan Cepat Barcode Perpustakaan', 'cat' => 'Perpustakaan', 'url' => url('gtk/perpustakaan/scan')],
                ['name' => 'Katalog Data Buku', 'cat' => 'Perpustakaan', 'url' => url('gtk/perpustakaan/buku')],
                ['name' => 'Data Anggota & Kartu', 'cat' => 'Perpustakaan', 'url' => url('gtk/perpustakaan/anggota')],
                ['name' => 'Peminjaman Buku', 'cat' => 'Perpustakaan', 'url' => url('gtk/perpustakaan/pinjam')],
                ['name' => 'Pengembalian Buku', 'cat' => 'Perpustakaan', 'url' => url('gtk/perpustakaan/kembali')],
                ['name' => 'Stock Opname', 'cat' => 'Perpustakaan', 'url' => url('gtk/perpustakaan/stock-opname')],
                ['name' => 'Laporan Sirkulasi', 'cat' => 'Perpustakaan', 'url' => url('gtk/perpustakaan/laporan')],
            ], $quickMenus);
        } elseif ($hdrRole === 'tata-usaha') {
            $quickMenus = array_merge([
                ['name' => 'Surat Masuk', 'cat' => 'Tata Usaha', 'url' => url('gtk/tata-usaha/surat-masuk')],
                ['name' => 'Surat Keluar', 'cat' => 'Tata Usaha', 'url' => url('gtk/tata-usaha/surat-keluar')],
                ['name' => 'Notulen Rapat', 'cat' => 'Tata Usaha', 'url' => url('gtk/tata-usaha/notulen-rapat')],
                ['name' => 'Kartu Pelajar', 'cat' => 'Tata Usaha', 'url' => url('gtk/tata-usaha/kartu-pelajar')],
                ['name' => 'Mata Pelajaran', 'cat' => 'Master Data', 'url' => url('admin/master/mata_pelajaran')],
                ['name' => 'Jurusan', 'cat' => 'Master Data', 'url' => url('admin/master/jurusan')],
                ['name' => 'Tahun Ajaran', 'cat' => 'Master Data', 'url' => url('admin/master/tahun_ajaran')],
                ['name' => 'Kelas', 'cat' => 'Master Data', 'url' => url('admin/master/kelas')],
                ['name' => 'Jadwal Pelajaran', 'cat' => 'Master Data', 'url' => url('admin/master/jadwal')],
                ['name' => 'Data GTK', 'cat' => 'Master Data', 'url' => url('admin/master/gtk')],
                ['name' => 'Guru Wali', 'cat' => 'Master Data', 'url' => url('admin/master/guru_wali')],
                ['name' => 'Data Siswa', 'cat' => 'Master Data', 'url' => url('admin/master/siswa')],
                ['name' => 'Leger Rapor Siswa', 'cat' => 'Master Data', 'url' => url('admin/master/siswa/leger_rapor')],
                ['name' => 'Data Alumni', 'cat' => 'Master Data', 'url' => url('admin/alumni')],
                ['name' => 'Kalender Akademik', 'cat' => 'Proses Akademik', 'url' => url('calendar')],
                ['name' => 'Pindah Kelas', 'cat' => 'Proses Akademik', 'url' => url('admin/akademik/pindah_kelas')],
                ['name' => 'Kenaikan Kelas', 'cat' => 'Proses Akademik', 'url' => url('admin/akademik/kenaikan_kelas')],
                ['name' => 'Materi Belajar (LMS)', 'cat' => 'Proses Akademik', 'url' => url('admin/materi')],
                ['name' => 'Kelulusan Kelas XII & SKL PDF', 'cat' => 'Proses Akademik', 'url' => url('gtk/tata-usaha/kelulusan')],
                ['name' => 'Jurnal Mengajar / Harian', 'cat' => 'Tata Usaha', 'url' => url('gtk/jurnal')],
                ['name' => 'Masa Kerja GTK', 'cat' => 'Tata Usaha', 'url' => url('gtk/tata-usaha/masa-kerja')],
                ['name' => 'Rekap Absen Siswa', 'cat' => 'Tata Usaha', 'url' => url('gtk/tata-usaha/rekap-absen-siswa')],
                ['name' => 'Rekap Absen GTK', 'cat' => 'Tata Usaha', 'url' => url('gtk/tata-usaha/rekap-absen-gtk')],
            ], $quickMenus);
        } elseif ($hdrRole === 'wali-kelas') {
            $quickMenus = array_merge([
                ['name' => 'Data Siswa Kelas', 'cat' => 'Wali Kelas', 'url' => url('gtk/wali-kelas')],
                ['name' => 'Absensi Kolektif Kelas', 'cat' => 'Wali Kelas', 'url' => url('gtk/wali-kelas/absensi')],
                ['name' => 'Pendaftaran Wajah Siswa', 'cat' => 'Wali Kelas', 'url' => url('gtk/wali-kelas/wajah')],
                ['name' => 'Rekap Harian Kelas', 'cat' => 'Wali Kelas', 'url' => url('gtk/wali-kelas/rekap-harian')],
                ['name' => 'Leger Nilai & Rapor', 'cat' => 'Wali Kelas', 'url' => url('gtk/wali-kelas/leger')],
            ], $quickMenus);
        } elseif ($hdrRole === 'sarpras') {
            $quickMenus = array_merge([
                ['name' => 'Tanah & Bangunan', 'cat' => 'Sarpras', 'url' => url('gtk/sarpras/tanah_bangunan')],
                ['name' => 'Ruang', 'cat' => 'Sarpras', 'url' => url('gtk/sarpras/ruang')],
                ['name' => 'Alat & Mesin', 'cat' => 'Sarpras', 'url' => url('gtk/sarpras/alat')],
                ['name' => 'Inventaris Barang', 'cat' => 'Sarpras', 'url' => url('gtk/sarpras/inventaris')],
                ['name' => 'Peminjaman Sarpras', 'cat' => 'Sarpras', 'url' => url('gtk/sarpras/peminjaman')],
            ], $quickMenus);
        } elseif ($hdrRole === 'bendahara-bos') {
            $quickMenus = array_merge([
                ['name' => 'Pemasukan BOS', 'cat' => 'BOS', 'url' => url('gtk/bendahara-bos/pemasukan')],
                ['name' => 'Pengeluaran BOS', 'cat' => 'BOS', 'url' => url('gtk/bendahara-bos/pengeluaran')],
                ['name' => 'Laporan Buku Kas BOS', 'cat' => 'BOS', 'url' => url('gtk/bendahara-bos/laporan')],
            ], $quickMenus);
        } elseif ($hdrRole === 'bk') {
            $quickMenus = array_merge([
                ['name' => 'Data Pelanggaran Siswa', 'cat' => 'BK', 'url' => url('gtk/bk/pelanggaran')],
                ['name' => 'Layanan Konseling', 'cat' => 'BK', 'url' => url('gtk/bk/konseling')],
                ['name' => 'Home Visit', 'cat' => 'BK', 'url' => url('gtk/bk/home_visit')],
            ], $quickMenus);
        }
    }
        $quickMenus[] = ['name' => 'Pesan & Chat Sekolah', 'cat' => 'Komunikasi', 'url' => url('chat')];
@endphp

<header
    id="app-header"
    class="sticky top-0 z-40 flex w-full shrink-0 items-center justify-between gap-2 sm:gap-3 border-b border-gray-200 bg-white px-3 py-2.5 sm:px-5 sm:py-3 dark:border-gray-800 dark:bg-gray-900">
    
    <!-- Left side content: Sidebar toggle (Web) / Mobile App Home Icon (APK) & Quick-Menu Search -->
    <div class="flex min-w-0 flex-1 items-center gap-2 sm:gap-3">
        @if(!is_native_mobile_app(request()))
            <!-- Desktop & Tablet sidebar toggle (md and up) -->
            <x-ui.button variant="outline" size="icon" class="hidden shrink-0 text-gray-500 md:inline-flex size-9 sm:size-10 dark:text-gray-400 cursor-pointer"
                aria-label="{{ __('header.toggleSidebar') }}" @click.stop="$store.sidebar.toggleExpanded()">
                <x-svg.menu-two class="size-auto! rtl:-scale-x-100" />
            </x-ui.button>

            <!-- Mobile drawer toggle (below md) -->
            <x-ui.button variant="outline" size="icon" class="shrink-0 text-gray-500 md:hidden size-9 sm:size-10 dark:text-gray-400 cursor-pointer"
                aria-label="{{ __('header.toggleSidebar') }}" @click.stop="$store.sidebar.toggleMobileOpen()">
                <x-svg.x x-show="$store.sidebar.isMobileOpen" class="size-5" />
                <x-svg.menu-two x-show="!$store.sidebar.isMobileOpen" class="size-auto! rtl:-scale-x-100" />
            </x-ui.button>
        @else
            <a href="{{ route('mobile.home') }}" data-no-spa class="inline-flex shrink-0 items-center gap-2.5 no-underline">
                <img src="{{ school_logo() }}" alt="Logo Sekolah" class="size-8 shrink-0 rounded-lg object-contain">
                <span class="hidden sm:flex flex-col leading-tight whitespace-nowrap">
                    <span class="text-xs font-extrabold tracking-tight text-gray-900 dark:text-white">SMAN Benlutu</span>
                    <span class="text-[10px] font-semibold text-brand-600 dark:text-brand-400">Portal Mobile</span>
                </span>
            </a>
        @endif

        <!-- Global Quick-Menu Search (Ctrl+K / ⌘K) -->
        <script id="header-quick-menus-json" type="application/json">@json($quickMenus)</script>
        <div class="header-search relative min-w-0"
            x-data="{
                q: '',
                open: false,
                modalOpen: false,
                idx: 0,
                items: JSON.parse(document.getElementById('header-quick-menus-json')?.textContent || '[]'),
                get results() {
                    const kw = this.q.trim().toLowerCase();
                    if (!kw) return this.items.slice(0, 8);
                    return this.items.filter(i => (i.name + ' ' + i.cat).toLowerCase().includes(kw)).slice(0, 10);
                },
                openSearch() {
                    if (window.innerWidth >= 1280) {
                        this.open = true;
                        this.$nextTick(() => this.$refs.searchInput?.focus());
                    } else {
                        this.modalOpen = true;
                        this.idx = 0;
                        this.$nextTick(() => this.$refs.modalSearchInput?.focus());
                    }
                },
                go(url) {
                    if (url) window.location.href = url;
                }
            }"
            @keydown.window="if (($event.metaKey || $event.ctrlKey) && $event.key.toLowerCase() === 'k') { $event.preventDefault(); openSearch(); }"
            @keydown.escape.window="open = false; modalOpen = false"
            @click.outside="open = false">

            <!-- Compact Search Trigger Icon for Mobile & Tablet (< xl) -->
            <button type="button" @click="openSearch()"
                aria-label="Cari menu cepat"
                title="Cari menu cepat (Ctrl+K)"
                class="xl:hidden inline-flex size-9 sm:size-10 items-center justify-center rounded-xl border border-gray-200 bg-white text-gray-500 hover:border-brand-500 hover:text-brand-600 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-400 dark:hover:text-brand-400 transition cursor-pointer shrink-0">
                <x-svg.search class="size-4.5" />
            </button>

            <!-- Inline Search Bar for Wide Desktop (>= xl) -->
            <form class="hidden xl:block" @submit.prevent="if (results[idx]) go(results[idx].url)">
                <div class="relative w-72 2xl:w-88">
                    <span class="absolute start-3 top-1/2 -translate-y-1/2 text-gray-400">
                        <x-svg.search class="size-4.5" />
                    </span>
                    <input x-ref="searchInput" type="text" x-model="q"
                        @focus="open = true; idx = 0"
                        @input="open = true; idx = 0"
                        @keydown.arrow-down.prevent="idx = Math.min(idx + 1, Math.max(results.length - 1, 0))"
                        @keydown.arrow-up.prevent="idx = Math.max(idx - 1, 0)"
                        @keydown.escape="open = false; $refs.searchInput?.blur()"
                        placeholder="Cari menu cepat... (Ctrl+K)"
                        autocomplete="off"
                        class="h-10 w-full rounded-xl border border-gray-200 bg-gray-50/50 ps-10 pe-14 text-xs text-gray-800 placeholder:text-gray-400 shadow-theme-xs focus:border-brand-500 focus:bg-white focus:outline-hidden dark:border-gray-800 dark:bg-white/3 dark:text-white dark:placeholder:text-gray-500" />
                    <span class="inline-flex absolute end-2.5 top-1/2 -translate-y-1/2">
                        <x-ui.badge variant="light" color="gray" size="sm"
                            class="cursor-pointer gap-0.5 rounded-lg border border-gray-200 bg-gray-50 px-1.5 py-0.5 text-[10px] text-gray-500 shadow-none dark:border-gray-800 dark:bg-white/3 dark:text-gray-400"
                            @click="open = true; $refs.searchInput?.focus()">
                            <span>Ctrl</span><span>K</span>
                        </x-ui.badge>
                    </span>
                </div>
            </form>

            <!-- Desktop Inline Results Dropdown -->
            <div x-show="open" x-cloak
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 translate-y-1"
                x-transition:enter-end="opacity-100 translate-y-0"
                class="hidden xl:block absolute start-0 mt-2 w-full min-w-[300px] rounded-2xl border border-gray-200 bg-white p-2 shadow-theme-lg dark:border-gray-800 dark:bg-gray-900 z-99999">
                <div class="px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-gray-400 flex items-center justify-between">
                    <span x-text="q.trim() ? 'Hasil Pencarian Menu' : 'Pintasan Menu Cepat'"></span>
                    <span>Enter ↵</span>
                </div>
                <div class="max-h-72 overflow-y-auto custom-scrollbar mt-1 space-y-0.5">
                    <template x-for="(item, i) in results" :key="item.url">
                        <a :href="item.url"
                           @mouseenter="idx = i"
                           class="flex items-center justify-between gap-2 rounded-xl px-3 py-2 text-xs transition no-underline"
                           :class="idx === i ? 'bg-brand-50 text-brand-700 font-semibold dark:bg-brand-500/15 dark:text-brand-400' : 'text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-white/5'">
                            <span class="truncate" x-text="item.name"></span>
                            <span class="shrink-0 rounded-md bg-gray-100 px-1.5 py-0.5 text-[10px] font-medium text-gray-500 dark:bg-gray-800 dark:text-gray-400" x-text="item.cat"></span>
                        </a>
                    </template>
                    <div x-show="results.length === 0" class="px-3 py-4 text-center text-xs text-gray-400">
                        Menu tidak ditemukan untuk "<span x-text="q"></span>".
                    </div>
                </div>
            </div>

            <!-- Tablet & Mobile Search Palette Modal -->
            <div x-show="modalOpen" x-cloak class="fixed inset-0 z-99999 flex items-start justify-center bg-gray-900/55 p-4 pt-16 backdrop-blur-xs xl:hidden">
                <div @click.outside="modalOpen = false" class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-3 shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
                    <form @submit.prevent="if (results[idx]) go(results[idx].url)" class="flex items-center gap-2">
                        <div class="relative flex-1">
                            <span class="absolute start-3 top-1/2 -translate-y-1/2 text-gray-400">
                                <x-svg.search class="size-4" />
                            </span>
                            <input x-ref="modalSearchInput" type="text" x-model="q"
                                @input="idx = 0"
                                @keydown.arrow-down.prevent="idx = Math.min(idx + 1, Math.max(results.length - 1, 0))"
                                @keydown.arrow-up.prevent="idx = Math.max(idx - 1, 0)"
                                placeholder="Cari menu cepat..."
                                autocomplete="off"
                                class="h-10 w-full rounded-xl border border-gray-200 bg-gray-50 ps-9 pe-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                        </div>
                        <button type="button" @click="modalOpen = false" class="size-9 inline-flex items-center justify-center rounded-xl border border-gray-200 text-gray-500 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer shrink-0">
                            <x-svg.x class="size-4" />
                        </button>
                    </form>
                    <div class="max-h-72 overflow-y-auto custom-scrollbar mt-2.5 space-y-0.5">
                        <template x-for="(item, i) in results" :key="'m-' + item.url">
                            <a :href="item.url"
                               @mouseenter="idx = i"
                               class="flex items-center justify-between gap-2 rounded-xl px-3 py-2.5 text-xs transition no-underline"
                               :class="idx === i ? 'bg-brand-50 text-brand-700 font-semibold dark:bg-brand-500/15 dark:text-brand-400' : 'text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-white/5'">
                                <span class="truncate" x-text="item.name"></span>
                                <span class="shrink-0 rounded-md bg-gray-100 px-1.5 py-0.5 text-[10px] font-medium text-gray-500 dark:bg-gray-800 dark:text-gray-400" x-text="item.cat"></span>
                            </a>
                        </template>
                        <div x-show="results.length === 0" class="px-3 py-4 text-center text-xs text-gray-400">
                            Menu tidak ditemukan untuk "<span x-text="q"></span>".
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right side content: Tahun Ajaran, Lihat Situs, Role Switcher, Theme Toggle, Chat, Notification Bell, User Dropdown -->
    <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
        <!-- Tahun Ajaran Aktif -->
        <x-header.tahun-ajaran-switcher />

        @if(!is_native_mobile_app(request()))
            <!-- Lihat Situs Button (Shown on lg+, compact icon on lg, full label on xl+) -->
            <a href="{{ url('/') }}" target="_blank"
                class="hidden lg:inline-flex items-center justify-center gap-1.5 size-10 xl:w-auto xl:px-3 rounded-xl border border-gray-200 bg-white text-xs font-semibold text-gray-700 shadow-theme-xs hover:border-brand-500 hover:text-brand-600 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:text-brand-400 transition-all no-underline shrink-0"
                title="Lihat Situs Website">
                <x-svg.globe class="size-4 text-brand-500 shrink-0" />
                <span class="hidden xl:inline whitespace-nowrap">Lihat Situs</span>
            </a>
        @endif

        <!-- Role Switcher (Tukar Pengguna untuk Admin / Peran Tugas untuk GTK Multi-Peran) -->
        <x-header.role-switcher />

        <!-- Theme toggler -->
        <x-ui.button variant="outline" size="icon" class="relative size-9 sm:size-10 cursor-pointer shrink-0" aria-label="Toggle theme" @click="$store.theme.toggle()">
            <x-svg.sun x-show="$store.theme.resolvedTheme === 'dark'" />
            <x-svg.moon x-show="$store.theme.resolvedTheme !== 'dark'" />
        </x-ui.button>

        <!-- Chat Sekolah Quick Icon (Web & APK — Admin, GTK, Siswa; controlled by Admin setting) -->
        @if(function_exists('is_chat_enabled') && is_chat_enabled())
        @php
            $hdrChatUnread = auth()->check()
                ? (int) (app(\App\Services\ChatService::class)->unreadNotificationsFor(auth()->user(), 1)['total_unread'] ?? 0)
                : 0;
        @endphp
        <a href="{{ route('chat.index') }}" title="Pesan &amp; Chat Sekolah"
           class="relative inline-flex size-9 sm:size-10 items-center justify-center rounded-xl border border-gray-200 bg-white text-gray-600 hover:border-brand-500 hover:text-brand-600 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:text-brand-400 transition-all no-underline shrink-0">
            <svg class="size-4.5 sm:size-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
            </svg>
            @if($hdrChatUnread > 0)
                <span class="absolute -top-1 -end-1 flex min-w-4 h-4 items-center justify-center rounded-full bg-error-500 px-1 text-[9px] font-bold text-white ring-2 ring-white dark:ring-gray-900">
                    {{ $hdrChatUnread > 9 ? '9+' : $hdrChatUnread }}
                </span>
            @endif
        </a>
        @endif

        <!-- Notification dropdown -->
        <x-header.notification-dropdown />

        <!-- User profile dropdown -->
        <x-header.user-dropdown />
    </div>
</header>
