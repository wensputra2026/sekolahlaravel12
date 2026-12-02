@php
    $alStats = $alumniStats ?? ['total' => $items->total(), 'bekerja' => 0, 'kuliah' => 0, 'lainnya' => 0, 'gender' => [], 'religion' => []];
@endphp

<div x-data="{
    showModal: false,
    selected: null,
    openModal(alumni) {
        this.selected = alumni;
        this.showModal = true;
    }
}" @keydown.escape.window="showModal = false">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left Column: Alumni Directory Cards -->
        <div class="lg:col-span-8 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-2 border-s-4 border-brand-500 ps-3.5">
                <div>
                    <h2 class="text-lg font-bold text-gray-900">Direktori Alumni</h2>
                    <p class="text-xs text-gray-500">Menampilkan <strong>{{ $items->total() }}</strong> alumni terdata</p>
                </div>
                @if(request()->filled('keyword'))
                    <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-600">
                        Pencarian: "{{ request('keyword') }}"
                    </span>
                @endif
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                @forelse($items as $al)
                    @php
                        $alAvatar = person_avatar(null, $al->jk ?? null, 'siswa');
                        $alTtl = ($al->tempat_lahir ? $al->tempat_lahir . ', ' : '') . ($al->tanggal_lahir ? format_tanggal_indo($al->tanggal_lahir) : '-');
                        $alJk = $al->jk === 'L' ? 'Laki-laki' : ($al->jk === 'P' ? 'Perempuan' : '-');
                        $hasKuliah = !empty($al->kuliah_nama_perguruan_tinggi);
                        $hasKerja = !empty($al->bekerja_nama_perusahaan);
                        $statusText = 'Belum Terdata';
                        $statusClass = 'bg-gray-100 text-gray-600';
                        if ($hasKuliah && $hasKerja) {
                            $statusText = 'Bekerja & Kuliah';
                            $statusClass = 'bg-purple-50 text-purple-700';
                        } elseif ($hasKuliah) {
                            $statusText = 'Kuliah';
                            $statusClass = 'bg-blue-50 text-blue-700';
                        } elseif ($hasKerja) {
                            $statusText = 'Bekerja';
                            $statusClass = 'bg-emerald-50 text-emerald-700';
                        }
                        $alData = [
                            'id' => $al->id,
                            'nama' => $al->nama,
                            'nipd' => $al->nipd ?: '-',
                            'nisn' => $al->nisn ?: '-',
                            'jk' => $alJk,
                            'ttl' => $alTtl,
                            'agama' => $al->agama ?: '-',
                            'tahun_lulus' => $al->tahun_lulus_final ?: '-',
                            'status' => $statusText,
                            'status_class' => $statusClass,
                            'perusahaan' => $al->bekerja_nama_perusahaan ?: '-',
                            'pekerjaan' => $al->bekerja_pekerjaan ?: '-',
                            'kampus' => $al->kuliah_nama_perguruan_tinggi ?: '-',
                            'prodi' => $al->kuliah_program_studi ?: '-',
                            'alamat' => $al->alamat ?: '-',
                            'foto' => $alAvatar,
                        ];
                    @endphp
                    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs hover:shadow-theme-md transition-all flex flex-col justify-between text-center group">
                        <div>
                            <div class="mx-auto size-24 rounded-full overflow-hidden border-4 border-gray-50 shadow-sm mb-3 bg-gray-100">
                                <img src="{{ $alAvatar }}" alt="{{ $al->nama }}" class="size-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy">
                            </div>
                            <h3 class="text-sm font-bold text-gray-900 line-clamp-2 min-h-[2.5rem] leading-snug">
                                <button type="button" @click="openModal(@js($alData))" class="hover:text-brand-600 transition cursor-pointer">
                                    {{ $al->nama }}
                                </button>
                            </h3>
                            <p class="mt-1 text-[11px] font-mono text-gray-400">
                                NIPD: {{ $al->nipd ?: '-' }} &bull; Lulus {{ $al->tahun_lulus_final ?: '-' }}
                            </p>
                            <span class="mt-2 inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $statusClass }}">
                                {{ $statusText }}
                            </span>
                        </div>
                        <div class="mt-4 pt-3 border-t border-gray-100">
                            <button type="button" @click="openModal(@js($alData))"
                                class="inline-flex items-center justify-center gap-1.5 rounded-full border border-brand-200 bg-brand-50/60 px-4 py-1.5 text-xs font-semibold text-brand-700 hover:bg-brand-500 hover:text-white hover:border-brand-500 transition cursor-pointer">
                                <span>Detail Profil</span>
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full rounded-2xl border border-gray-200 bg-white py-12 text-center text-sm text-gray-500">
                        Data alumni tidak ditemukan.
                    </div>
                @endforelse
            </div>

            @if($items->hasPages())
                <div class="pt-4 flex justify-center">
                    {{ $items->links('vendor.pagination.tailwind') }}
                </div>
            @endif
        </div>

        <!-- Right Sticky Column: Filter + 4 Summary Cards + 3 ApexCharts + Tracer Study Info -->
        <div class="lg:col-span-4 space-y-5 lg:sticky lg:top-24">
            <!-- Filter Card -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
                <h3 class="text-sm font-bold text-gray-900 mb-3.5">Filter Data Alumni</h3>
                <form method="GET" action="{{ url()->current() }}" class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Tahun Lulus</label>
                        <select name="tahun_lulus" onchange="this.form.submit()"
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 focus:border-brand-500 focus:outline-none">
                            <option value="">Semua Tahun</option>
                            @foreach($graduationYears as $yr)
                                <option value="{{ $yr }}" {{ (string) ($selectedYear ?? '') === (string) $yr ? 'selected' : '' }}>{{ $yr }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Cari Nama / NIPD / Kampus / Perusahaan</label>
                        <div class="flex gap-2">
                            <input type="text" name="keyword" value="{{ $keyword ?? '' }}" placeholder="Kata kunci..."
                                class="h-10 flex-1 rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 focus:border-brand-500 focus:outline-none" />
                            <button type="submit" class="h-10 rounded-xl bg-brand-500 px-4 text-xs font-semibold text-white hover:bg-brand-600 transition cursor-pointer">
                                Cari
                            </button>
                        </div>
                    </div>
                    @if(request()->filled('keyword') || request()->filled('tahun_lulus'))
                        <a href="{{ url()->current() }}" class="inline-block text-xs font-semibold text-gray-500 hover:text-brand-600">Reset filter</a>
                    @endif
                </form>
            </div>

            <!-- 4 Summary Cards -->
            <div class="grid grid-cols-2 gap-3">
                <div class="rounded-2xl border border-gray-200 bg-white p-4 text-center shadow-theme-xs">
                    <div class="text-xs text-gray-500">Total Alumni</div>
                    <div class="mt-1 text-2xl font-extrabold text-gray-900">{{ number_format($alStats['total']) }}</div>
                </div>
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50/50 p-4 text-center shadow-theme-xs">
                    <div class="text-xs text-emerald-700">Bekerja</div>
                    <div class="mt-1 text-2xl font-extrabold text-emerald-700">{{ number_format($alStats['bekerja']) }}</div>
                </div>
                <div class="rounded-2xl border border-blue-200 bg-blue-50/50 p-4 text-center shadow-theme-xs">
                    <div class="text-xs text-blue-700">Kuliah</div>
                    <div class="mt-1 text-2xl font-extrabold text-blue-700">{{ number_format($alStats['kuliah']) }}</div>
                </div>
                <div class="rounded-2xl border border-gray-200 bg-gray-50 p-4 text-center shadow-theme-xs">
                    <div class="text-xs text-gray-600">Lainnya</div>
                    <div class="mt-1 text-2xl font-extrabold text-gray-700">{{ number_format($alStats['lainnya']) }}</div>
                </div>
            </div>

            <!-- Chart 1: Status Alumni -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
                <h4 class="text-sm font-bold text-gray-900 mb-2">Status Alumni</h4>
                <div id="public-alumni-status-chart" class="min-h-[220px]"></div>
            </div>

            <!-- Chart 2: Jenis Kelamin -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
                <h4 class="text-sm font-bold text-gray-900 mb-2">Jenis Kelamin</h4>
                <div id="public-alumni-gender-chart" class="min-h-[220px]"></div>
            </div>

            <!-- Chart 3: Agama -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
                <h4 class="text-sm font-bold text-gray-900 mb-2">Agama</h4>
                <div id="public-alumni-religion-chart" class="min-h-[220px]"></div>
            </div>

            <!-- About Tracer Study -->
            <div class="rounded-2xl bg-gray-900 p-5 text-white shadow-theme-sm">
                <h4 class="text-sm font-bold mb-1.5">Tentang Tracer Study</h4>
                <p class="text-xs text-gray-300 leading-relaxed">
                    Penelusuran alumni (Tracer Study) bertujuan memantau perkembangan lulusan SMA Negeri Benlutu baik di perguruan tinggi maupun dunia kerja sebagai bahan evaluasi mutu pendidikan sekolah.
                </p>
            </div>
        </div>
    </div>

    <!-- Alumni Detail Modal -->
    <div x-show="showModal" x-cloak class="fixed inset-0 z-99999 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs" @click.self="showModal = false">
        <div class="relative w-full max-w-lg bg-white rounded-2xl overflow-hidden shadow-2xl border border-gray-200" @click.stop>
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/70">
                <h4 class="text-sm font-bold text-gray-900">Detail Profil Alumni</h4>
                <button type="button" @click="showModal = false" class="p-1.5 rounded-lg text-gray-400 hover:text-gray-600 cursor-pointer">&times;</button>
            </div>
            <div class="p-6 max-h-[80vh] overflow-y-auto">
                <template x-if="selected">
                    <div>
                        <div class="text-center mb-5">
                            <div class="size-24 mx-auto rounded-full overflow-hidden bg-gray-100 border-4 border-white shadow-md mb-3">
                                <img :src="selected.foto" :alt="selected.nama" class="size-full object-cover">
                            </div>
                            <h3 class="text-lg font-bold text-gray-900" x-text="selected.nama"></h3>
                            <div class="flex items-center justify-center gap-2 mt-1">
                                <span class="inline-block px-3 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-700" x-text="'Lulus ' + selected.tahun_lulus"></span>
                                <span class="inline-block px-3 py-0.5 rounded-full text-xs font-semibold" :class="selected.status_class" x-text="selected.status"></span>
                            </div>
                        </div>
                        <div class="bg-gray-50/80 rounded-xl p-4 border border-gray-100 divide-y divide-gray-100 text-xs sm:text-sm">
                            <div class="py-2 flex justify-between gap-4"><span class="text-gray-500">NIS / NIPD</span><strong class="text-gray-900" x-text="selected.nipd"></strong></div>
                            <div class="py-2 flex justify-between gap-4"><span class="text-gray-500">NISN</span><span class="text-gray-800" x-text="selected.nisn"></span></div>
                            <div class="py-2 flex justify-between gap-4"><span class="text-gray-500">Jenis Kelamin</span><span class="text-gray-800" x-text="selected.jk"></span></div>
                            <div class="py-2 flex justify-between gap-4"><span class="text-gray-500">Tempat, Tgl Lahir</span><span class="text-gray-800" x-text="selected.ttl"></span></div>
                            <div class="py-2 flex justify-between gap-4"><span class="text-gray-500">Agama</span><span class="text-gray-800" x-text="selected.agama"></span></div>
                            <div class="py-2 flex justify-between gap-4"><span class="text-gray-500">Perusahaan / Pekerjaan</span><span class="text-gray-800 text-end" x-text="selected.perusahaan + (selected.pekerjaan !== '-' ? ' (' + selected.pekerjaan + ')' : '')"></span></div>
                            <div class="py-2 flex justify-between gap-4"><span class="text-gray-500">Perguruan Tinggi / Prodi</span><span class="text-gray-800 text-end" x-text="selected.kampus + (selected.prodi !== '-' ? ' (' + selected.prodi + ')' : '')"></span></div>
                            <div class="py-2 flex flex-col gap-1"><span class="text-gray-500">Alamat</span><p class="text-gray-800 font-medium" x-text="selected.alamat"></p></div>
                        </div>
                    </div>
                </template>
            </div>
            <div class="px-6 py-3.5 bg-gray-50/70 border-t border-gray-100 flex justify-end">
                <button type="button" @click="showModal = false" class="px-4 py-2 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-xs font-semibold text-gray-700 cursor-pointer">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const stats = @js($alStats);
    function donutOpts(labels, series, colors) {
        return {
            chart: { type: 'donut', height: 240, fontFamily: 'Outfit, sans-serif' },
            series: series,
            labels: labels,
            colors: colors,
            stroke: { width: 2, colors: ['#ffffff'] },
            plotOptions: { pie: { donut: { size: '54%' } } },
            dataLabels: {
                enabled: true,
                dropShadow: { enabled: false },
                style: { fontSize: '11px', fontWeight: 700, colors: ['#ffffff'] }
            },
            tooltip: { theme: 'light', fillSeriesColor: false },
            legend: {
                position: 'bottom',
                fontSize: '12px',
                labels: { colors: '#374151' },
                formatter: function (seriesName, opts) {
                    return seriesName + ' (' + opts.w.globals.series[opts.seriesIndex] + ')';
                }
            }
        };
    }
    function renderCharts() {
        if (typeof ApexCharts === 'undefined') return;
        const stEl = document.getElementById('public-alumni-status-chart');
        const gEl = document.getElementById('public-alumni-gender-chart');
        const rEl = document.getElementById('public-alumni-religion-chart');
        if (stEl && !stEl.dataset.rendered) {
            stEl.dataset.rendered = '1';
            new ApexCharts(stEl, donutOpts(
                ['Bekerja', 'Kuliah', 'Lainnya'],
                [stats.bekerja || 0, stats.kuliah || 0, stats.lainnya || 0],
                ['#10b981', '#465fff', '#6b7280']
            )).render();
        }
        if (gEl && !gEl.dataset.rendered) {
            gEl.dataset.rendered = '1';
            new ApexCharts(gEl, donutOpts(
                Object.keys(stats.gender || {}),
                Object.values(stats.gender || {}),
                ['#465fff', '#ec4899']
            )).render();
        }
        if (rEl && !rEl.dataset.rendered) {
            rEl.dataset.rendered = '1';
            new ApexCharts(rEl, donutOpts(
                Object.keys(stats.religion || {}),
                Object.values(stats.religion || {}),
                ['#465fff', '#10b981', '#f59e0b', '#8b5cf6', '#06b6d4', '#ef4444']
            )).render();
        }
    }
    if (typeof ApexCharts !== 'undefined') {
        renderCharts();
    } else {
        const s = document.createElement('script');
        s.src = 'https://cdn.jsdelivr.net/npm/apexcharts';
        s.onload = renderCharts;
        document.head.appendChild(s);
    }
})();
</script>
