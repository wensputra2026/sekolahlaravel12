@extends('layouts.app')

@section('content')
@php
    $palette = ['#465fff', '#12b76a', '#f79009', '#0ba5ec', '#f04438', '#7a5af8', '#ee46bc', '#667085'];
    $chartsPayload = [];
@endphp

<div class="space-y-6" x-data="{
    modalOpen: false,
    isEdit: false,
    editId: null,
    form: { question: '', status: 'Active', options: '' },
    openCreate() {
        this.isEdit = false;
        this.editId = null;
        this.form = { question: '', status: 'Active', options: '' };
        this.modalOpen = true;
    },
    openEdit(pol) {
        this.isEdit = true;
        this.editId = pol.id;
        this.form = {
            question: pol.question || '',
            status: pol.status || 'Active',
            options: pol.options_text || ''
        };
        this.modalOpen = true;
    },
    get formAction() {
        return this.isEdit
            ? '{{ url('admin/polling/update') }}/' + this.editId
            : '{{ route('admin.polling.store') }}';
    }
}">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Polling / Jajak Pendapat</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Visualisasi hasil survei opini dan manajemen jajak pendapat pengunjung website sekolah.</p>
        </div>
        <button type="button" @click="openCreate()" class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2 text-xs sm:text-sm font-semibold text-white shadow-theme-xs hover:bg-brand-600 transition cursor-pointer">
            <x-svg.plus class="size-4" />
            <span>Tambah Polling Baru</span>
        </button>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">
            {{ session('success') }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        @forelse($pollings as $pol)
            @php
                $opts = collect($optionsByPolling[$pol->id] ?? []);
                $totalVotes = (int) $opts->sum('votes');
                $isActive = in_array(strtolower((string) ($pol->status ?? '')), ['active', 'aktif'], true);
                $editPayload = [
                    'id' => (int) $pol->id,
                    'question' => $pol->question,
                    'status' => $isActive ? 'Active' : 'Inactive',
                    'options_text' => $opts->pluck('option_text')->implode("\n"),
                ];
                $chartsPayload[] = [
                    'id' => (int) $pol->id,
                    'labels' => $opts->pluck('option_text')->values()->all(),
                    'series' => $opts->map(fn ($o) => (int) ($o->votes ?? 0))->values()->all(),
                    'colors' => $opts->values()->map(fn ($o, $i) => $palette[$i % count($palette)])->all(),
                ];
            @endphp
            <div class="rounded-2xl border border-gray-200 border-t-4 {{ $isActive ? 'border-t-success-500' : 'border-t-gray-400' }} bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] flex flex-col justify-between overflow-hidden">
                <!-- Card Header -->
                <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-800 flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 mb-1">
                            <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $isActive ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400' }}">
                                <span class="size-1.5 rounded-full {{ $isActive ? 'bg-success-500' : 'bg-gray-400' }}"></span>
                                {{ $isActive ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                        <h3 class="text-sm sm:text-base font-bold text-gray-800 dark:text-white leading-snug">{{ $pol->question }}</h3>
                    </div>
                    <div class="flex items-center gap-1 shrink-0">
                        <button type="button" @click="openEdit(@js($editPayload))" title="Edit Polling"
                            class="flex size-8 items-center justify-center rounded-lg bg-warning-50 text-warning-600 hover:bg-warning-100 dark:bg-warning-500/15 dark:text-warning-400 transition cursor-pointer">
                            <x-svg.edit class="size-4" />
                        </button>
                        <form action="{{ route('admin.polling.toggle', $pol->id) }}" method="POST">
                            @csrf
                            <button type="submit" title="{{ $isActive ? 'Nonaktifkan' : 'Aktifkan' }}"
                                class="rounded-lg bg-brand-50 px-2.5 py-1.5 text-[11px] font-semibold text-brand-600 hover:bg-brand-100 dark:bg-brand-500/15 dark:text-brand-400 transition cursor-pointer">
                                {{ $isActive ? 'Jeda' : 'Aktifkan' }}
                            </button>
                        </form>
                        <form action="{{ route('admin.polling.delete', $pol->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus polling ini?')">
                            @csrf
                            <button type="submit" title="Hapus Polling"
                                class="flex size-8 items-center justify-center rounded-lg bg-error-50 text-error-600 hover:bg-error-100 dark:bg-error-500/15 dark:text-error-400 transition cursor-pointer">
                                <x-svg.trash class="size-4" />
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Card Body: Doughnut Chart + Legend -->
                <div class="p-5 grid grid-cols-1 sm:grid-cols-12 gap-4 items-center">
                    <div class="sm:col-span-6 flex items-center justify-center">
                        <div id="poll-donut-{{ $pol->id }}" class="w-full max-w-[220px] min-h-[190px]"></div>
                    </div>
                    <div class="sm:col-span-6 space-y-2.5">
                        @forelse($opts as $i => $opt)
                            @php
                                $c = $palette[$i % count($palette)];
                                $v = (int) ($opt->votes ?? 0);
                                $pct = $totalVotes > 0 ? round(($v / $totalVotes) * 100) : 0;
                            @endphp
                            <div class="space-y-1">
                                <div class="flex items-center justify-between gap-2 text-xs">
                                    <span class="inline-flex items-center gap-2 min-w-0 font-medium text-gray-700 dark:text-gray-200">
                                        <span class="size-2.5 rounded-full shrink-0" style="background-color: {{ $c }}"></span>
                                        <span class="truncate">{{ $opt->option_text }}</span>
                                    </span>
                                    <span class="font-bold text-gray-800 dark:text-white whitespace-nowrap">{{ $v }} <span class="text-gray-400 font-normal">({{ $pct }}%)</span></span>
                                </div>
                                <div class="h-1.5 w-full rounded-full bg-gray-100 dark:bg-gray-800 overflow-hidden">
                                    <div class="h-full rounded-full" style="width: {{ $pct }}%; background-color: {{ $c }}"></div>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-gray-400">Belum ada opsi jawaban.</p>
                        @endforelse
                    </div>
                </div>

                <!-- Card Footer -->
                <div class="px-5 py-3 border-t border-gray-100 bg-gray-50/50 dark:border-gray-800 dark:bg-gray-800/20 flex items-center justify-between text-xs text-gray-500 dark:text-gray-400">
                    <span>Total Suara: <strong class="text-gray-800 dark:text-white">{{ number_format($totalVotes) }}</strong></span>
                    <span>{{ !empty($pol->created_at) ? format_tanggal_indo($pol->created_at) . ' ' . date('H:i', strtotime($pol->created_at)) : '-' }}</span>
                </div>
            </div>
        @empty
            <div class="col-span-full rounded-2xl border border-gray-200 bg-white py-12 dark:border-gray-800 dark:bg-white/[0.03]">
                <x-common.empty-state title="Belum Ada Polling" description="Klik Tambah Polling Baru untuk membuat survei pengunjung." icon="bar-chart" />
            </div>
        @endforelse
    </div>

    @if($pollings->hasPages())
        <div>{{ $pollings->links() }}</div>
    @endif

    <!-- Modal Tambah / Edit Polling -->
    <div x-cloak x-show="modalOpen" @keydown.escape.window="modalOpen = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="modalOpen = false"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-white shadow-2xl dark:bg-gray-900 p-6 z-10">
            <h3 class="text-base font-bold text-gray-800 dark:text-white mb-4" x-text="isEdit ? 'Edit Polling' : 'Buat Polling Baru'"></h3>
            <form :action="formAction" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Pertanyaan Polling *</label>
                    <input type="text" name="question" x-model="form.question" required class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Status</label>
                    <select name="status" x-model="form.status" class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <option value="Active">Aktif</option>
                        <option value="Inactive">Nonaktif</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Opsi Jawaban (satu opsi per baris)</label>
                    <textarea name="options" x-model="form.options" rows="5" placeholder="Sangat Bagus&#10;Bagus&#10;Cukup&#10;Perlu Perbaikan" class="w-full rounded-xl border border-gray-300 bg-white p-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modalOpen = false" class="px-4 py-2 rounded-xl text-xs font-semibold border border-gray-200 text-gray-700 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl text-xs font-semibold bg-brand-500 text-white hover:bg-brand-600 cursor-pointer" x-text="isEdit ? 'Simpan Perubahan' : 'Simpan Polling'"></button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/apexcharts@3.54.1/dist/apexcharts.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const charts = @json($chartsPayload);
    if (typeof ApexCharts === 'undefined') return;
    charts.forEach(function (cfg) {
        const el = document.getElementById('poll-donut-' + cfg.id);
        if (!el) return;
        const total = cfg.series.reduce((a, b) => a + b, 0);
        const seriesData = total > 0 ? cfg.series : [1];
        const labelsData = total > 0 ? cfg.labels : ['Belum ada suara'];
        const colorsData = total > 0 ? cfg.colors : ['#e4e7ec'];

        new ApexCharts(el, {
            chart: { type: 'donut', height: 200, fontFamily: 'Outfit, sans-serif' },
            series: seriesData,
            labels: labelsData,
            colors: colorsData,
            legend: { show: false },
            dataLabels: { enabled: false },
            stroke: { width: 2, colors: ['transparent'] },
            plotOptions: {
                pie: {
                    donut: {
                        size: '65%',
                        labels: {
                            show: true,
                            total: {
                                show: true,
                                label: 'Suara',
                                fontSize: '11px',
                                formatter: () => String(total)
                            }
                        }
                    }
                }
            },
            tooltip: {
                y: { formatter: (val) => total > 0 ? (val + ' suara') : '0 suara' }
            }
        }).render();
    });
});
</script>
@endpush
