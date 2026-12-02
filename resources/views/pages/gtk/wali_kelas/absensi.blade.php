@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ tab: '{{ request('tab', 'kolektif') }}' }">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Kelas: <strong class="text-brand-600 dark:text-brand-400">{{ $kelas->nama ?? '-' }}</strong> &bull; Tanggal {{ format_tanggal_indo($tanggal) }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ url('gtk/wali-kelas/rekap_harian/export/excel?bulan=' . substr($tanggal, 0, 7)) }}" class="rounded-lg bg-success-500 px-3 py-2 text-xs font-semibold text-white hover:bg-success-600 transition">Export Excel</a>
            <a href="{{ url('gtk/wali-kelas/rekap_harian/export/pdf?bulan=' . substr($tanggal, 0, 7)) }}" target="_blank" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 transition">Cetak PDF</a>
        </div>
    </div>

    <div class="flex items-center gap-2 border-b border-gray-200 dark:border-gray-800">
        <button type="button" @click="tab = 'kolektif'" :class="tab === 'kolektif' ? 'border-brand-500 text-brand-600 dark:text-brand-400' : 'border-transparent text-gray-500 hover:text-gray-700'" class="border-b-2 px-4 py-2.5 text-xs font-semibold transition">
            Absensi Kolektif
        </button>
        <button type="button" @click="tab = 'verifikasi'" :class="tab === 'verifikasi' ? 'border-brand-500 text-brand-600 dark:text-brand-400' : 'border-transparent text-gray-500 hover:text-gray-700'" class="border-b-2 px-4 py-2.5 text-xs font-semibold transition inline-flex items-center gap-1.5">
            Verifikasi Izin
            @if(($pendingLogs ?? collect())->count() > 0)
                <span class="rounded-full bg-error-500 px-1.5 py-0.5 text-[10px] font-bold text-white">{{ $pendingLogs->count() }}</span>
            @endif
        </button>
    </div>

    <div x-show="tab === 'kolektif'" class="space-y-4">
        <form method="GET" class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex items-center gap-2">
                <label class="text-xs font-semibold text-gray-600 dark:text-gray-300">Tanggal:</label>
                <input type="date" name="tanggal" value="{{ $tanggal }}" onchange="this.form.submit()" class="h-9 rounded-lg border border-gray-300 bg-transparent px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
            </div>
            <button type="button" onclick="document.querySelectorAll('select[name^=&quot;status[&quot;]').forEach(s => s.value = 'Hadir')" class="rounded-lg bg-success-50 px-3 py-1.5 text-xs font-semibold text-success-700 hover:bg-success-100 dark:bg-success-500/15 dark:text-success-400">
                Set Semua Hadir
            </button>
        </form>

        <form method="POST" action="{{ route('gtk.wali_kelas.absensi.submit') }}" class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
            @csrf
            <input type="hidden" name="tanggal" value="{{ $tanggal }}">
            <div class="overflow-x-auto">
                <table class="w-full text-start text-xs sm:text-sm">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800/20">
                            <th class="py-3.5 px-4 text-center w-12">No</th>
                            <th class="py-3.5 px-4 text-start">Nama Siswa</th>
                            <th class="py-3.5 px-4 text-start">NISN</th>
                            <th class="py-3.5 px-4 text-center w-48">Status Kehadiran</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($students as $i => $s)
                            @php $curSt = $existing[$s->id] ?? 'Hadir'; @endphp
                            <tr>
                                <td class="py-3 px-4 text-center text-gray-400">{{ $i + 1 }}</td>
                                <td class="py-3 px-4 font-semibold text-gray-800 dark:text-white">{{ $s->nama }}</td>
                                <td class="py-3 px-4 font-mono text-xs text-gray-500">{{ $s->nisn ?: '-' }}</td>
                                <td class="py-3 px-4 text-center">
                                    <select name="status[{{ $s->id }}]" class="h-8 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-xs font-medium text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                                        @foreach(['Hadir', 'Sakit', 'Izin', 'Alpa', 'Terlambat'] as $opt)
                                            <option value="{{ $opt }}" {{ $curSt === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                        @endforeach
                                    </select>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-10 text-center text-xs text-gray-400">Belum ada data siswa di kelas ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($students->isNotEmpty())
                <div class="flex justify-end px-5 py-4 border-t border-gray-100 dark:border-gray-800">
                    <button type="submit" class="rounded-lg bg-brand-500 px-5 py-2.5 text-xs font-semibold text-white hover:bg-brand-600 transition">Simpan Absensi Kolektif</button>
                </div>
            @endif
        </form>
    </div>

    <div x-show="tab === 'verifikasi'" x-cloak class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800/20">
                        <th class="py-3.5 px-4 text-start">Nama Siswa</th>
                        <th class="py-3.5 px-4 text-start">Tanggal &amp; Jam</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-start">Keterangan / Lampiran</th>
                        <th class="py-3.5 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($pendingLogs ?? [] as $pl)
                        <tr>
                            <td class="py-3 px-4 font-semibold text-gray-800 dark:text-white">{{ $pl->nama_siswa }}</td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-300">{{ format_tanggal_indo($pl->tanggal) }} <span class="text-xs text-gray-400">({{ $pl->jam }})</span></td>
                            <td class="py-3 px-4 text-center"><span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400">{{ $pl->status }}</span></td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-300">
                                {{ $pl->keterangan ?? $pl->device_info ?? '-' }}
                                @if(!empty($pl->lampiran))
                                    <a href="{{ asset('uploads/absensi/' . $pl->lampiran) }}" target="_blank" class="ms-2 text-brand-600 font-semibold hover:underline">Lihat Surat</a>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <form method="POST" action="{{ route('gtk.wali_kelas.absensi.confirm', $pl->id) }}">@csrf<button type="submit" class="rounded-lg bg-success-500 px-3 py-1 text-xs font-semibold text-white hover:bg-success-600">Setujui</button></form>
                                    <form method="POST" action="{{ route('gtk.wali_kelas.absensi.reject', $pl->id) }}">@csrf<button type="submit" class="rounded-lg bg-error-500 px-3 py-1 text-xs font-semibold text-white hover:bg-error-600">Tolak</button></form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-12"><x-common.empty-state title="Tidak Ada Izin Pending" description="Seluruh pengajuan izin/sakit siswa telah diverifikasi." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
