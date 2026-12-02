<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Hadir Rapat - {{ $item->judul }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; color: #111827; margin: 24px; font-size: 12px; line-height: 1.5; }
        .kop { display: flex; align-items: center; gap: 16px; border-bottom: 3px double #111827; padding-bottom: 12px; margin-bottom: 18px; }
        .kop img { width: 64px; height: 64px; object-fit: contain; }
        .kop-text { flex: 1; text-align: center; }
        .kop-text .gov { font-size: 11px; font-weight: 700; text-transform: uppercase; }
        .kop-text h1 { margin: 2px 0; font-size: 18px; text-transform: uppercase; }
        .kop-text p { margin: 2px 0 0; font-size: 11px; color: #4b5563; }
        h2 { text-align: center; text-transform: uppercase; font-size: 15px; margin: 0 0 14px; text-decoration: underline; }
        .meta { width: 100%; margin-bottom: 14px; }
        .meta td { padding: 2px 6px; vertical-align: top; }
        table.attendance { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.attendance th, table.attendance td { border: 1px solid #111827; padding: 7px 10px; vertical-align: middle; }
        table.attendance th { background: #f3f4f6; text-transform: uppercase; font-size: 11px; text-align: center; }
        .sign-cell { height: 28px; font-size: 11px; color: #374151; }
        .signs { display: flex; justify-content: space-between; margin-top: 32px; page-break-inside: avoid; }
        .sign-col { width: 240px; text-align: center; }
        .sign-space { height: 60px; }
        .no-print { margin-bottom: 16px; display: flex; justify-content: space-between; align-items: center; }
        .btn { background: #465fff; color: #fff; border: none; padding: 8px 16px; border-radius: 8px; cursor: pointer; font-weight: 600; text-decoration: none; font-size: 12px; }
        .btn-outline { background: #fff; color: #374151; border: 1px solid #d1d5db; }
        @media print { .no-print { display: none !important; } body { margin: 10mm; } }
    </style>
</head>
<body>
    <div class="no-print">
        <a href="{{ url('gtk/tata-usaha/notulen-rapat') }}" class="btn btn-outline">&larr; Kembali</a>
        <div style="display:flex;gap:8px;">
            <a href="{{ url('gtk/tata-usaha/notulen-rapat/print/' . $item->id) }}" class="btn btn-outline">Lihat Risalah Notulen</a>
            <button type="button" onclick="window.print()" class="btn">Cetak Daftar Hadir (A4)</button>
        </div>
    </div>

    <div class="kop">
        <img src="{{ function_exists('school_logo') ? school_logo() : asset('uploads/images/logo.png') }}" alt="Logo" onerror="this.style.display='none'">
        <div class="kop-text">
            <div class="gov">Pemerintah Provinsi Nusa Tenggara Timur &bull; Dinas Pendidikan dan Kebudayaan</div>
            <h1>{{ $school->nama_sekolah ?? 'SMA Negeri Benlutu' }}</h1>
            <p>{{ $school->alamat ?? '' }} {{ !empty($school->email) ? '• Email: ' . $school->email : '' }}</p>
        </div>
    </div>

    <h2>Daftar Hadir Peserta Rapat</h2>

    <table class="meta">
        <tr>
            <td style="width:140px;"><strong>Acara / Rapat</strong></td>
            <td>: {{ $item->judul }}</td>
            <td style="width:130px;"><strong>Tempat</strong></td>
            <td>: {{ $item->tempat ?: 'Ruang Guru' }}</td>
        </tr>
        <tr>
            <td><strong>Hari / Tanggal</strong></td>
            <td>: {{ formatTanggalIndonesia($item->tanggal) }}</td>
            <td><strong>Pimpinan Rapat</strong></td>
            <td>: {{ $item->pimpinan_rapat ?: '-' }}</td>
        </tr>
        <tr>
            <td><strong>Waktu</strong></td>
            <td>: {{ !empty($item->waktu_mulai) ? substr($item->waktu_mulai, 0, 5) : '08:00' }} - {{ !empty($item->waktu_selesai) ? substr($item->waktu_selesai, 0, 5) : 'Selesai' }} WITA</td>
            <td><strong>Notulis</strong></td>
            <td>: {{ $item->notulis ?: '-' }}</td>
        </tr>
    </table>

    @php
        $rawPeserta = !empty($item->peserta_hadir)
            ? array_values(array_filter(array_map('trim', preg_split('/[,\n]+/', $item->peserta_hadir))))
            : [];
        if (count($rawPeserta) === 0 && !empty($gtks)) {
            $rawPeserta = collect($gtks)->pluck('nama')->all();
        }
        $totalRows = max(count($rawPeserta), 20);
    @endphp

    <table class="attendance">
        <thead>
            <tr>
                <th style="width:40px;">No</th>
                <th>Nama Lengkap Peserta</th>
                <th style="width:150px;">Jabatan / Unsur</th>
                <th colspan="2" style="width:240px;">Tanda Tangan</th>
            </tr>
        </thead>
        <tbody>
            @for($i = 0; $i < $totalRows; $i++)
                @php
                    $no = $i + 1;
                    $namaPeserta = $rawPeserta[$i] ?? '';
                    $isOdd = ($no % 2 === 1);
                @endphp
                <tr>
                    <td style="text-align:center;">{{ $no }}</td>
                    <td><strong>{{ $namaPeserta }}</strong></td>
                    <td style="text-align:center;">{{ $namaPeserta ? 'GTK / Peserta' : '' }}</td>
                    <td class="sign-cell" style="width:120px; border-right: 1px dashed #d1d5db;">
                        @if($isOdd)
                            <span>{{ $no }}. ......................</span>
                        @endif
                    </td>
                    <td class="sign-cell" style="width:120px;">
                        @if(!$isOdd)
                            <span>{{ $no }}. ......................</span>
                        @endif
                    </td>
                </tr>
            @endfor
        </tbody>
    </table>

    <div class="signs">
        <div class="sign-col">
            <div>Mengetahui,</div>
            <div>Pimpinan Rapat</div>
            <div class="sign-space"></div>
            <strong><u>{{ $item->pimpinan_rapat ?: ($school->kepala_sekolah ?? '_____________________') }}</u></strong>
        </div>
        <div class="sign-col">
            <div>Benlutu, {{ format_tanggal_indo($item->tanggal) }}</div>
            <div>Notulis Rapat</div>
            <div class="sign-space"></div>
            <strong><u>{{ $item->notulis ?: '_____________________' }}</u></strong>
        </div>
    </div>
</body>
</html>
