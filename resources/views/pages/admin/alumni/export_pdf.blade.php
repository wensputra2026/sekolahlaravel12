<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title ?? 'Laporan Data Alumni' }}</title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        body { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 11px; color: #111827; line-height: 1.4; margin: 20px; }
        .no-print { background: #1e293b; padding: 10px 14px; text-align: center; margin-bottom: 18px; border-radius: 8px; display: flex; justify-content: center; gap: 10px; flex-wrap: wrap; }
        .no-print button { padding: 8px 18px; border: none; border-radius: 6px; cursor: pointer; font-weight: 700; font-size: 12px; color: #fff; }
        .btn-print { background: #16a34a; }
        .btn-close { background: #64748b; }
        .kop-surat { display: flex; align-items: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 16px; position: relative; min-height: 76px; }
        .logo-container { position: absolute; left: 4px; top: 0; }
        .logo { width: 72px; height: 72px; object-fit: contain; }
        .header-content { text-align: center; width: 100%; padding: 0 84px; }
        .header-content .gov { margin: 0; font-weight: 700; font-size: 11.5px; letter-spacing: 0.4px; text-transform: uppercase; }
        .header-content h1 { margin: 2px 0; font-size: 18px; text-transform: uppercase; letter-spacing: 0.8px; color: #000; }
        .header-content .npsn { margin: 1px 0; font-size: 11px; font-weight: 700; }
        .header-content .addr { margin: 1px 0; font-size: 10px; color: #374151; }
        .report-title { text-align: center; margin-bottom: 14px; }
        .report-title h2 { margin: 0; text-decoration: underline; font-size: 14px; text-transform: uppercase; letter-spacing: 0.4px; }
        .report-title p { margin: 4px 0 0; font-size: 11px; font-weight: 700; color: #1f2937; }
        .report-title .printed-at { font-weight: 400; font-size: 10px; color: #6b7280; }
        .summary-grid { display: flex; gap: 10px; margin-bottom: 14px; }
        .summary-box { flex: 1; border: 1px solid #cbd5e1; border-radius: 6px; padding: 7px 10px; background: #f8fafc; text-align: center; }
        .summary-box small { display: block; color: #64748b; font-size: 9.5px; text-transform: uppercase; font-weight: 700; }
        .summary-box strong { font-size: 14px; color: #0f172a; }
        table.data-table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.data-table th, table.data-table td { border: 1px solid #64748b; padding: 5px 7px; text-align: left; vertical-align: top; }
        table.data-table th { background-color: #f1f5f9; text-align: center; font-weight: 700; text-transform: uppercase; font-size: 9.5px; color: #0f172a; }
        table.data-table tr:nth-child(even) { background-color: #f9fafb; }
        .text-center { text-align: center !important; }
        .mono { font-family: 'Consolas', 'Courier New', monospace; font-size: 10px; }
        .footer-sign { margin-top: 28px; width: 100%; display: flex; justify-content: flex-end; page-break-inside: avoid; }
        .sign-box { width: 250px; text-align: center; font-size: 11px; }
        .sign-space { height: 62px; }
        @media print {
            .no-print { display: none !important; }
            body { margin: 0; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button type="button" class="btn-print" onclick="window.print()">CETAK / SIMPAN PDF</button>
        <button type="button" class="btn-close" onclick="window.close()">TUTUP</button>
    </div>

    <div class="kop-surat">
        <div class="logo-container">
            <img src="{{ function_exists('school_logo') ? school_logo() : (!empty($school->logo) ? upload_url($school->logo, 'school') : asset('uploads/images/logo.png')) }}" class="logo" alt="Logo Sekolah" onerror="this.style.display='none'">
        </div>
        <div class="header-content">
            <p class="gov">PEMERINTAH PROVINSI NUSA TENGGARA TIMUR</p>
            <p class="gov">DINAS PENDIDIKAN DAN KEBUDAYAAN</p>
            <h1>{{ $school->nama_sekolah ?? 'SMA NEGERI BENLUTU' }}</h1>
            <p class="npsn">NPSN: {{ $school->npsn ?? '-' }}</p>
            <p class="addr">
                {{ $school->alamat ?? '-' }}{{ !empty($school->kecamatan) ? ', Kec. ' . $school->kecamatan : '' }}{{ !empty($school->kabupaten_kota) ? ', Kab. ' . $school->kabupaten_kota : '' }}
            </p>
            <p class="addr">
                Email: {{ $school->email ?? '-' }} | Telp: {{ $school->telepon ?? '-' }} | Kode Pos: {{ $school->kode_pos ?? '-' }}
            </p>
        </div>
    </div>

    <div class="report-title">
        <h2>DAFTAR DATA ALUMNI / PENELUSURAN LULUSAN</h2>
        <p>{{ $filter_label }}</p>
        <p class="printed-at">Dicetak pada {{ formatTanggalIndonesia() }}</p>
    </div>

    <div class="summary-grid">
        <div class="summary-box">
            <small>Total Alumni</small>
            <strong>{{ number_format($stats['total'] ?? 0) }}</strong>
        </div>
        <div class="summary-box">
            <small>Laki-laki</small>
            <strong>{{ number_format($stats['laki'] ?? 0) }}</strong>
        </div>
        <div class="summary-box">
            <small>Perempuan</small>
            <strong>{{ number_format($stats['perempuan'] ?? 0) }}</strong>
        </div>
        <div class="summary-box">
            <small>Melanjutkan Kuliah</small>
            <strong>{{ number_format($stats['kuliah'] ?? 0) }}</strong>
        </div>
        <div class="summary-box">
            <small>Sudah Bekerja</small>
            <strong>{{ number_format($stats['bekerja'] ?? 0) }}</strong>
        </div>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 30px;">No</th>
                <th>Nama Lengkap</th>
                <th style="width: 115px;">NIPD / NISN</th>
                <th style="width: 30px;">JK</th>
                <th style="width: 145px;">Tempat, Tgl Lahir</th>
                <th style="width: 90px;">Tahun Lulus / TA</th>
                <th style="width: 125px;">No. Ijazah</th>
                <th>Aktivitas Terkini (Kerja / Kuliah)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $idx => $row)
                @php
                    $th = trim((string) ($row->tahun_lulus ?? ''));
                    if ($th === '' && !empty($row->tanggal_keluar)) {
                        $th = date('Y', strtotime((string) $row->tanggal_keluar));
                    }
                    $ta = ($th !== '' && is_numeric($th)) ? (((int) $th - 1) . '/' . $th) : '-';
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td><strong>{{ $row->nama }}</strong></td>
                    <td class="mono">
                        {{ $row->nipd ?: '-' }}
                        @if(!empty($row->nisn))
                            <br><span style="color:#475569;">NISN: {{ $row->nisn }}</span>
                        @endif
                    </td>
                    <td class="text-center">{{ strtoupper((string) ($row->jk ?: '-')) }}</td>
                    <td>
                        {{ $row->tempat_lahir ? $row->tempat_lahir . ', ' : '' }}{{ $row->tanggal_lahir ? format_tanggal_indo($row->tanggal_lahir) : '-' }}
                    </td>
                    <td class="text-center">
                        <strong>{{ $th ?: '-' }}</strong>
                        @if($ta !== '-')
                            <br><span style="font-size:9.5px;color:#475569;">TA {{ $ta }}</span>
                        @endif
                    </td>
                    <td class="mono">{{ $row->no_ijazah ?: '-' }}</td>
                    <td>
                        @if(!empty($row->bekerja_nama_perusahaan))
                            <strong>Bekerja:</strong> {{ $row->bekerja_nama_perusahaan }}
                            @if(!empty($row->bekerja_pekerjaan)) ({{ $row->bekerja_pekerjaan }}) @endif
                        @elseif(!empty($row->kuliah_nama_perguruan_tinggi))
                            <strong>Kuliah:</strong> {{ $row->kuliah_nama_perguruan_tinggi }}
                            @if(!empty($row->kuliah_program_studi)) — {{ $row->kuliah_program_studi }} @endif
                        @else
                            <span style="color:#64748b;font-style:italic;">Belum terlacak</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center" style="padding: 18px; color: #64748b;">Tidak ada data alumni pada filter ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer-sign">
        <div class="sign-box">
            <div>Benlutu, {{ format_tanggal_indo(now()) }}</div>
            <div>Mengetahui,<br>Kepala {{ $school->nama_sekolah ?? 'SMA Negeri Benlutu' }}</div>
            <div class="sign-space"></div>
            <strong>{{ $school->nama_kepsek ?? $school->kepala_sekolah ?? '___________________________' }}</strong>
            @php $nipKepsek = $school->nip_kepsek ?? $school->nip_kepala_sekolah ?? null; @endphp
            @if(!empty($nipKepsek))
                <div>NIP. {{ $nipKepsek }}</div>
            @endif
        </div>
    </div>
</body>
</html>
