@php
    $stStats = $studentStats ?? ['total' => $items->total(), 'gender' => [], 'religion' => [], 'class' => []];
@endphp

<div x-data="{
    showModal: false,
    selected: null,
    openModal(siswa) {
        this.selected = siswa;
        this.showModal = true;
    }
}" @keydown.escape.window="showModal = false">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left Column: Student Directory Cards -->
        <div class="lg:col-span-8 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-2 border-s-4 border-brand-500 ps-3.5">
                <div>
                    <h2 class="text-lg font-bold text-gray-900">Daftar Peserta Didik</h2>
                    <p class="text-xs text-gray-500">Menampilkan <strong>{{ $items->total() }}</strong> siswa aktif</p>
                </div>
                <div class="flex flex-wrap items-center gap-1.5">
                    @if(!empty($selectedKelasId))
                        @php $selKelasObj = ($kelasList ?? collect())->firstWhere('id', (int) $selectedKelasId); @endphp
                        @if($selKelasObj)
                            <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700">
                                Kelas: {{ $selKelasObj->nama }}
                            </span>
                        @endif
                    @endif
                    @if(request()->filled('keyword'))
                        <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-600">
                            Pencarian: "{{ request('keyword') }}"
                        </span>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                @forelse($items as $st)
                    @php
                        $stAvatar = person_avatar($st->foto ?? null, $st->jk ?? null, 'siswa');
                        $stTtl = ($st->tempat_lahir ? $st->tempat_lahir . ', ' : '') . ($st->tanggal_lahir ? format_tanggal_indo($st->tanggal_lahir) : '-');
                        $stJk = $st->jk === 'L' ? 'Laki-laki' : ($st->jk === 'P' ? 'Perempuan' : '-');
                        $stKelas = $st->nama_kelas ?: ($st->rombel_saat_ini ?: 'Tanpa Kelas');
                        $stData = [
                            'id' => $st->id,
                            'nama' => $st->nama,
                            'nipd' => $st->nipd ?: '-',
                            'nisn' => $st->nisn ?: '-',
                            'jk' => $stJk,
                            'ttl' => $stTtl,
                            'agama' => $st->agama ?: '-',
                            'kelas' => $stKelas,
                            'alamat' => $st->alamat ?: '-',
                            'sekolah_asal' => $st->sekolah_asal ?: '-',
                            'orang_tua' => trim(($st->ayah_nama ? 'Ayah: ' . $st->ayah_nama : '') . ($st->ibu_nama ? ($st->ayah_nama ? ', ' : '') . 'Ibu: ' . $st->ibu_nama : '')) ?: '-',
                            'foto' => $stAvatar,
                        ];
                    @endphp
                    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs hover:shadow-theme-md transition-all flex flex-col justify-between text-center group">
                        <div>
                            <div class="mx-auto size-24 rounded-full overflow-hidden border-4 border-gray-50 shadow-sm mb-3 bg-gray-100">
                                <img src="{{ $stAvatar }}" alt="{{ $st->nama }}" class="size-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy">
                            </div>
                            <h3 class="text-sm font-bold text-gray-900 line-clamp-2 min-h-[2.5rem] leading-snug">
                                <button type="button" @click="openModal(@js($stData))" class="hover:text-brand-600 transition cursor-pointer">
                                    {{ $st->nama }}
                                </button>
                            </h3>
                            <p class="mt-1 text-[11px] font-mono text-gray-400">NIS: {{ $st->nipd ?: '-' }}</p>
                            <span class="mt-2 inline-flex items-center rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-semibold text-brand-700">
                                {{ $stKelas }}
                            </span>
                        </div>
                        <div class="mt-4 pt-3 border-t border-gray-100">
                            <button type="button" @click="openModal(@js($stData))"
                                class="inline-flex items-center justify-center gap-1.5 rounded-full border border-brand-200 bg-brand-50/60 px-4 py-1.5 text-xs font-semibold text-brand-700 hover:bg-brand-500 hover:text-white hover:border-brand-500 transition cursor-pointer">
                                <span>Detail Profil</span>
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full rounded-2xl border border-gray-200 bg-white py-12 text-center text-sm text-gray-500">
                        Data siswa tidak ditemukan.
                    </div>
                @endforelse
            </div>

            @if($items->hasPages())
                <div class="pt-4 flex justify-center">
                    {{ $items->links('vendor.pagination.tailwind') }}
                </div>
            @endif
        </div>

        <!-- Right Sticky Column: Filter & 3 ApexCharts -->
        <div class="lg:col-span-4 space-y-5 lg:sticky lg:top-24">
            <!-- Filter Card -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
                <h3 class="text-sm font-bold text-gray-900 mb-3.5 flex items-center gap-2">
                    <span class="inline-flex size-7 items-center justify-center rounded-lg bg-brand-50 text-brand-600">
                        <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                    </span>
                    <span>Filter Data</span>
                </h3>
                <form method="GET" action="{{ url()->current() }}" class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Tahun Ajaran</label>
                        <select name="tahun_ajaran" onchange="this.form.submit()"
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 focus:border-brand-500 focus:outline-none">
                            @foreach($schoolYears as $sy)
                                <option value="{{ $sy->id }}" {{ (string) $selectedYearId === (string) $sy->id ? 'selected' : '' }}>
                                    {{ $sy->year }} ({{ $sy->semester }}) {{ $sy->status === 'Active' ? '— Aktif' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Filter Per Kelas</label>
                        <select name="kelas" onchange="this.form.submit()"
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 focus:border-brand-500 focus:outline-none">
                            <option value="">Semua Kelas ({{ ($kelasList ?? collect())->count() }} rombel)</option>
                            @foreach(($kelasList ?? collect()) as $kl)
                                <option value="{{ $kl->id }}" {{ (string) ($selectedKelasId ?? '') === (string) $kl->id ? 'selected' : '' }}>
                                    {{ $kl->nama }} ({{ $kl->total_siswa }} siswa)
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Cari Nama / NIS / NISN</label>
                        <div class="flex gap-2">
                            <input type="text" name="keyword" value="{{ $keyword ?? '' }}" placeholder="Kata kunci..."
                                class="h-10 flex-1 rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 focus:border-brand-500 focus:outline-none" />
                            <button type="submit" class="h-10 rounded-xl bg-brand-500 px-4 text-xs font-semibold text-white hover:bg-brand-600 transition cursor-pointer">
                                Cari
                            </button>
                        </div>
                    </div>
                    @if(request()->filled('keyword') || request()->filled('kelas'))
                        <a href="{{ url()->current() }}?tahun_ajaran={{ $selectedYearId }}" class="inline-block text-xs font-semibold text-gray-500 hover:text-brand-600">Reset filter</a>
                    @endif
                </form>
            </div>

            <!-- Chart 1: Jenis Kelamin -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
                <h4 class="text-sm font-bold text-gray-900 mb-2">Statistik Jenis Kelamin</h4>
                <div id="public-siswa-gender-chart" class="min-h-[220px]"></div>
            </div>

            <!-- Chart 2: Agama -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
                <h4 class="text-sm font-bold text-gray-900 mb-2">Statistik Agama</h4>
                <div id="public-siswa-religion-chart" class="min-h-[220px]"></div>
            </div>

            <!-- Chart 3: Sebaran Per Kelas -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
                <h4 class="text-sm font-bold text-gray-900 mb-2">Sebaran Per Kelas</h4>
                <div id="public-siswa-class-chart" class="min-h-[260px]"></div>
            </div>
        </div>
    </div>

    <!-- Siswa Detail Modal -->
    <div x-show="showModal" x-cloak class="fixed inset-0 z-99999 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs" @click.self="showModal = false">
        <div class="relative w-full max-w-lg bg-white rounded-2xl overflow-hidden shadow-2xl border border-gray-200" @click.stop>
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/70">
                <h4 class="text-sm font-bold text-gray-900">Detail Profil Siswa</h4>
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
                            <span class="inline-block mt-1 px-3 py-0.5 rounded-full text-xs font-semibold bg-brand-50 text-brand-600" x-text="'Kelas: ' + selected.kelas"></span>
                        </div>
                        <div class="bg-gray-50/80 rounded-xl p-4 border border-gray-100 divide-y divide-gray-100 text-xs sm:text-sm">
                            <div class="py-2 flex justify-between gap-4"><span class="text-gray-500">NIS / NIPD</span><strong class="text-gray-900" x-text="selected.nipd"></strong></div>
                            <div class="py-2 flex justify-between gap-4"><span class="text-gray-500">NISN</span><span class="text-gray-800" x-text="selected.nisn"></span></div>
                            <div class="py-2 flex justify-between gap-4"><span class="text-gray-500">Jenis Kelamin</span><span class="text-gray-800" x-text="selected.jk"></span></div>
                            <div class="py-2 flex justify-between gap-4"><span class="text-gray-500">Tempat, Tgl Lahir</span><span class="text-gray-800" x-text="selected.ttl"></span></div>
                            <div class="py-2 flex justify-between gap-4"><span class="text-gray-500">Agama</span><span class="text-gray-800" x-text="selected.agama"></span></div>
                            <div class="py-2 flex justify-between gap-4"><span class="text-gray-500">Sekolah Asal</span><span class="text-gray-800" x-text="selected.sekolah_asal"></span></div>
                            <div class="py-2 flex justify-between gap-4"><span class="text-gray-500">Orang Tua</span><span class="text-gray-800 text-end" x-text="selected.orang_tua"></span></div>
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
    const stats = @js($stStats);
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
        const genderEl = document.getElementById('public-siswa-gender-chart');
        const relEl = document.getElementById('public-siswa-religion-chart');
        const clsEl = document.getElementById('public-siswa-class-chart');
        if (genderEl && !genderEl.dataset.rendered) {
            genderEl.dataset.rendered = '1';
            new ApexCharts(genderEl, donutOpts(
                Object.keys(stats.gender || {}),
                Object.values(stats.gender || {}),
                ['#465fff', '#ec4899']
            )).render();
        }
        if (relEl && !relEl.dataset.rendered) {
            relEl.dataset.rendered = '1';
            new ApexCharts(relEl, donutOpts(
                Object.keys(stats.religion || {}),
                Object.values(stats.religion || {}),
                ['#465fff', '#10b981', '#f59e0b', '#8b5cf6', '#06b6d4', '#ef4444']
            )).render();
        }
        if (clsEl && !clsEl.dataset.rendered) {
            clsEl.dataset.rendered = '1';
            const clsEntries = Object.entries(stats.class || {});
            new ApexCharts(clsEl, {
                chart: { type: 'bar', height: Math.max(240, clsEntries.length * 26), toolbar: { show: false }, fontFamily: 'Outfit, sans-serif' },
                plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '65%' } },
                series: [{ name: 'Jumlah Siswa', data: clsEntries.map(e => e[1]) }],
                xaxis: { categories: clsEntries.map(e => e[0]) },
                colors: ['#465fff'],
                tooltip: { theme: 'light' },
                dataLabels: { enabled: true, dropShadow: { enabled: false }, style: { fontSize: '11px', fontWeight: 700, colors: ['#ffffff'] } }
            }).render();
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
