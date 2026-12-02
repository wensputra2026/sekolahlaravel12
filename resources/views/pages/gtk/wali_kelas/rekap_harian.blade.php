@extends('layouts.app')

@section('content')
@php
    $isHarian = ($mode ?? 'harian') === 'harian';

    if ($isHarian) {
        $monColumns = [
            ['key' => 'nama', 'label' => 'Nama Siswa', 'priority' => 'primary'],
            ['key' => 'status_akhir', 'label' => 'Status Akhir', 'priority' => 'primary', 'align' => 'center'],
            ['key' => 'jam_ringkas', 'label' => 'Masuk / Pulang', 'priority' => 'primary', 'align' => 'center'],
            ['key' => 'masuk', 'label' => 'Absen Masuk', 'priority' => 'secondary', 'align' => 'center'],
            ['key' => 'pulang', 'label' => 'Absen Pulang', 'priority' => 'secondary', 'align' => 'center'],
        ];
        foreach ($jurnals as $jIdx => $j) {
            $monColumns[] = [
                'key' => 'j_' . $jIdx,
                'label' => ($j->nama_mapel ?? 'Mapel') . ' (' . substr((string) ($j->jam_mulai ?? ''), 0, 5) . ')',
                'shortLabel' => \Illuminate\Support\Str::limit((string) ($j->nama_mapel ?? 'Mapel'), 8, ''),
                'title' => ($j->nama_mapel ?? '-') . ' — ' . ($j->nama_guru ?? '-'),
                'priority' => 'secondary',
                'align' => 'center',
                'attendanceTone' => true,
            ];
        }
        $monColumns[] = ['key' => 'notes', 'label' => 'Catatan', 'priority' => 'secondary'];

        $monRows = [];
        foreach ($rekap as $r) {
            $masukTxt = $r['masuk'] ? substr((string) ($r['masuk']->jam ?? '-'), 0, 5) : '-';
            $pulangTxt = $r['pulang'] ? substr((string) ($r['pulang']->jam ?? '-'), 0, 5) : '-';
            $rowItem = [
                'id' => $r['student']->id,
                'nama' => $r['student']->nama,
                'nisn' => 'NISN: ' . ($r['student']->nisn ?: '-'),
                'status_akhir' => $r['status_akhir'],
                'jam_ringkas' => $masukTxt . ' / ' . $pulangTxt,
                'masuk' => $masukTxt,
                'pulang' => $pulangTxt,
                'notes' => $r['notes'] ?: '-',
            ];
            foreach ($r['journals'] as $jIdx => $j) {
                $rowItem['j_' . $jIdx] = $j['status'];
            }
            $monRows[] = $rowItem;
        }
    } else {
        $monColumns = [
            ['key' => 'nama', 'label' => 'Nama Siswa', 'priority' => 'primary'],
            ['key' => 'kategori_kehadiran', 'label' => 'Status', 'priority' => 'primary', 'align' => 'center'],
            ['key' => 'persentase', 'label' => 'Persentase', 'priority' => 'primary', 'align' => 'center'],
            ['key' => 'hadir', 'label' => 'Hadir (H)', 'priority' => 'secondary', 'align' => 'center'],
            ['key' => 'sakit', 'label' => 'Sakit (S)', 'priority' => 'secondary', 'align' => 'center'],
            ['key' => 'izin', 'label' => 'Izin (I)', 'priority' => 'secondary', 'align' => 'center'],
            ['key' => 'alpa', 'label' => 'Alpa (A)', 'priority' => 'secondary', 'align' => 'center'],
        ];

        $monRows = [];
        foreach ($students as $s) {
            $h = (int) ($summary[$s->id]['H'] ?? 0);
            $sk = (int) ($summary[$s->id]['S'] ?? 0);
            $iz = (int) ($summary[$s->id]['I'] ?? 0);
            $al = (int) ($summary[$s->id]['A'] ?? 0);
            $tot = $h + $sk + $iz + $al;
            $pct = $tot > 0 ? round(($h / $tot) * 100) : 0;
            $kat = $tot === 0 ? 'Belum Ada Data' : ($pct >= 80 ? 'Hadir Penuh' : ($pct >= 60 ? 'Perlu Perhatian' : 'Alpa Tinggi'));

            $monRows[] = [
                'id' => $s->id,
                'nama' => $s->nama,
                'nisn' => 'NISN: ' . ($s->nisn ?: '-'),
                'kategori_kehadiran' => $kat,
                'persentase' => $pct . '%',
                'hadir' => $h,
                'sakit' => $sk,
                'izin' => $iz,
                'alpa' => $al,
            ];
        }
    }
@endphp

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Kelas: <strong class="text-brand-600 dark:text-brand-400">{{ $kelas->nama ?? '-' }}</strong>
                &bull;
                @if($isHarian)
                    Monitoring Terintegrasi Tanggal <strong>{{ format_tanggal_indo($tanggal) }}</strong>
                @else
                    Rekap Bulanan Periode <strong>{{ format_bulan_tahun_indo($bulan) }}</strong>
                @endif
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($isHarian)
                <form method="GET" class="flex items-center gap-2">
                    <input type="hidden" name="mode" value="harian">
                    <input type="date" name="tanggal" value="{{ $tanggal }}" onchange="this.form.submit()" class="h-11 rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                </form>
                <a href="{{ url('gtk/wali-kelas/rekap_harian/export/excel?mode=harian&tanggal=' . $tanggal) }}" class="inline-flex min-h-11 items-center rounded-xl bg-success-500 px-3.5 text-xs font-semibold text-white hover:bg-success-600 shadow-theme-xs">Export Excel</a>
                <a href="{{ url('gtk/wali-kelas/rekap_harian/export/pdf?mode=harian&tanggal=' . $tanggal) }}" target="_blank" class="inline-flex min-h-11 items-center rounded-xl bg-error-500 px-3.5 text-xs font-semibold text-white hover:bg-error-600 shadow-theme-xs">Cetak PDF</a>
            @else
                @php
                    [$selYear, $selMonth] = array_pad(explode('-', (string) $bulan), 2, '');
                    $selYear = (int) ($selYear ?: date('Y'));
                    $selMonth = str_pad((string) ((int) ($selMonth ?: date('n'))), 2, '0', STR_PAD_LEFT);
                    $bulanIndoOpts = [
                        '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
                        '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
                        '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
                    ];
                    $yearOpts = range(max(2023, (int) date('Y') - 2), (int) date('Y') + 1);
                    if (!in_array($selYear, $yearOpts, true)) {
                        $yearOpts[] = $selYear;
                        sort($yearOpts);
                    }
                @endphp
                <form method="GET" class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="mode" value="bulanan">
                    <input type="hidden" name="bulan" value="{{ $selYear }}-{{ $selMonth }}">
                    <select aria-label="Pilih Bulan"
                        onchange="var f=this.form; f.querySelector('input[name=bulan]').value = f.querySelector('[data-yr]').value + '-' + this.value; f.submit();"
                        class="h-11 rounded-xl border border-gray-300 bg-white px-3 text-xs font-medium text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        @foreach($bulanIndoOpts as $mVal => $mLabel)
                            <option value="{{ $mVal }}" @selected($selMonth === $mVal)>{{ $mLabel }}</option>
                        @endforeach
                    </select>
                    <select data-yr aria-label="Pilih Tahun"
                        onchange="var f=this.form; f.querySelector('input[name=bulan]').value = this.value + '-' + f.querySelector('select[aria-label=\'Pilih Bulan\']').value; f.submit();"
                        class="h-11 rounded-xl border border-gray-300 bg-white px-3 text-xs font-medium text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                        @foreach($yearOpts as $yr)
                            <option value="{{ $yr }}" @selected($selYear === (int) $yr)>{{ $yr }}</option>
                        @endforeach
                    </select>
                </form>
                <a href="{{ url('gtk/wali-kelas/rekap_harian/export/excel?mode=bulanan&bulan=' . $bulan) }}" class="inline-flex min-h-11 items-center rounded-xl bg-success-500 px-3.5 text-xs font-semibold text-white hover:bg-success-600 shadow-theme-xs">Export Excel</a>
                <a href="{{ url('gtk/wali-kelas/rekap_harian/export/pdf?mode=bulanan&bulan=' . $bulan) }}" target="_blank" class="inline-flex min-h-11 items-center rounded-xl bg-error-500 px-3.5 text-xs font-semibold text-white hover:bg-error-600 shadow-theme-xs">Cetak PDF</a>
            @endif
        </div>
    </div>

    <!-- Mode Switcher (Thumb-friendly >= 44px) -->
    <div class="flex flex-wrap items-center gap-2 border-b border-gray-200 dark:border-gray-800">
        <a href="{{ url('gtk/wali-kelas/rekap-harian?mode=harian&tanggal=' . $tanggal) }}"
           class="inline-flex min-h-11 items-center border-b-2 px-4 text-xs font-semibold transition {{ $isHarian ? 'border-brand-500 text-brand-600 dark:text-brand-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400' }}">
            Monitoring Harian Terintegrasi
        </a>
        <a href="{{ url('gtk/wali-kelas/rekap-harian?mode=bulanan&bulan=' . $bulan) }}"
           class="inline-flex min-h-11 items-center border-b-2 px-4 text-xs font-semibold transition {{ !$isHarian ? 'border-brand-500 text-brand-600 dark:text-brand-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400' }}">
            Rekap Bulanan (H / S / I / A)
        </a>
    </div>

    <x-ui.responsive-data-table
        :columns="$monColumns"
        :rows="$monRows"
        id-key="id"
        title-key="nama"
        subtitle-key="nisn"
        :status-key="$isHarian ? 'status_akhir' : 'kategori_kehadiran'"
        :highlight-key="$isHarian ? 'jam_ringkas' : 'persentase'"
        search-placeholder="Cari nama siswa, NISN, atau status kehadiran..."
        :per-page="20"
        :selectable="false"
        secondary-layout="grid"
        empty-text="Belum ada data kehadiran siswa untuk periode ini."
    />
</div>
@endsection
