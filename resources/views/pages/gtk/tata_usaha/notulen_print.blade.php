<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Notulen Rapat - {{ $item->judul }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; color: #111827; margin: 28px; font-size: 13px; line-height: 1.6; }
        .kop { display: flex; align-items: center; gap: 16px; border-bottom: 3px double #111827; padding-bottom: 12px; margin-bottom: 20px; }
        .kop img { width: 68px; height: 68px; object-fit: contain; }
        .kop-text { flex: 1; text-align: center; }
        .kop-text .gov { font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.4px; }
        .kop-text h1 { margin: 2px 0; font-size: 18px; text-transform: uppercase; }
        .kop-text p { margin: 2px 0 0; font-size: 11px; color: #4b5563; }
        h2 { text-align: center; text-transform: uppercase; font-size: 15px; margin-bottom: 16px; text-decoration: underline; }
        .meta { width: 100%; margin-bottom: 10px; }
        .meta td { padding: 3px 8px; vertical-align: top; }
        .box { border: 1px solid #d1d5db; padding: 12px 16px; border-radius: 6px; margin-top: 8px; background: #fafafa; white-space: pre-line; }
        .doc-img { margin-top: 10px; max-height: 220px; border-radius: 6px; border: 1px solid #d1d5db; }
        .signs { display: flex; justify-content: space-between; margin-top: 40px; page-break-inside: avoid; }
        .sign-col { width: 240px; text-align: center; }
        .sign-space { height: 64px; }
        .no-print { margin-bottom: 16px; display: flex; justify-content: space-between; align-items: center; gap: 8px; }
        .btn { background: #465fff; color: #fff; border: none; padding: 8px 16px; border-radius: 8px; cursor: pointer; font-weight: 600; text-decoration: none; font-size: 12px; }
        .btn-outline { background: #fff; color: #374151; border: 1px solid #d1d5db; }
        @media print { .no-print { display: none !important; } body { margin: 12mm; } }
    </style>
</head>
<body>
    <div class="no-print">
        <a href="{{ url('gtk/tata-usaha/notulen-rapat') }}" class="btn btn-outline">&larr; Kembali</a>
        <div style="display:flex;gap:8px;">
            <a href="{{ url('gtk/tata-usaha/notulen-rapat/print-absensi/' . $item->id) }}" class="btn btn-outline">Cetak Daftar Hadir</a>
            <button type="button" onclick="window.print()" class="btn">Cetak Notulen</button>
        </div>
    </div>
    <div class="kop">
        <img src="{{ function_exists('school_logo') ? school_logo() : asset('uploads/images/logo.png') }}" alt="Logo" onerror="this.style.display='none'">
        <div class="kop-text">
            <div class="gov">Pemerintah Provinsi Nusa Tenggara Timur &bull; Dinas Pendidikan dan Kebudayaan</div>
            <h1>{{ $school->nama_sekolah ?? 'SMA Negeri Benlutu' }}</h1>
            <p>{{ $school->alamat ?? '' }} {{ !empty($school->email) ? '• Email: ' . $school->email : '' }} {{ !empty($school->npsn) ? '• NPSN: ' . $school->npsn : '' }}</p>
        </div>
    </div>

    <h2>Risalah / Notulen Rapat Dinas</h2>
    <table class="meta">
        <tr><td style="width:160px;"><strong>Judul / Acara Rapat</strong></td><td>: {{ $item->judul }}</td></tr>
        <tr><td><strong>Hari / Tanggal</strong></td><td>: {{ formatTanggalIndonesia($item->tanggal) }}</td></tr>
        <tr>
            <td><strong>Waktu Pelaksanaan</strong></td>
            <td>:
                @if(!empty($item->waktu_mulai))
                    {{ substr($item->waktu_mulai, 0, 5) }} - {{ !empty($item->waktu_selesai) ? substr($item->waktu_selesai, 0, 5) : 'Selesai' }} WITA
                @else
                    08:00 - Selesai WITA
                @endif
            </td>
        </tr>
        <tr><td><strong>Tempat</strong></td><td>: {{ $item->tempat ?: 'Ruang Guru' }}</td></tr>
        <tr><td><strong>Pimpinan Rapat</strong></td><td>: {{ $item->pimpinan_rapat ?: '-' }}</td></tr>
        <tr><td><strong>Notulis</strong></td><td>: {{ $item->notulis ?: '-' }}</td></tr>
        @if(!empty($item->peserta_hadir))
            @php
                $pesertaList = array_values(array_filter(array_map('trim', preg_split('/[,\n]+/', $item->peserta_hadir))));
            @endphp
            <tr><td><strong>Jumlah Peserta Hadir</strong></td><td>: {{ count($pesertaList) }} Orang</td></tr>
        @endif
    </table>

    <h3 style="margin-top:16px;margin-bottom:4px;font-size:13px;">A. Agenda Rapat</h3>
    <div class="box">{{ $item->agenda ?: '-' }}</div>

    <h3 style="margin-top:16px;margin-bottom:4px;font-size:13px;">B. Pembahasan &amp; Keputusan Rapat</h3>
    <div class="box">{{ $item->isi_rapat ?: '-' }}</div>

    <h3 style="margin-top:16px;margin-bottom:4px;font-size:13px;">C. Rencana Tindak Lanjut</h3>
    <div class="box">{{ !empty($item->tindak_lanjut) ? $item->tindak_lanjut : '-' }}</div>

    @if(!empty($item->peserta_hadir))
        <h3 style="margin-top:16px;margin-bottom:4px;font-size:13px;">D. Daftar Peserta Hadir</h3>
        <div class="box">{{ $item->peserta_hadir }}</div>
    @endif

    @if(!empty($item->dokumentasi))
        @php
            $docUrl = str_starts_with($item->dokumentasi, 'http') || str_contains($item->dokumentasi, '/')
                ? asset($item->dokumentasi)
                : asset('uploads/tata_usaha/notulen/' . $item->dokumentasi);
        @endphp
        <h3 style="margin-top:16px;margin-bottom:4px;font-size:13px;">E. Dokumentasi Rapat</h3>
        <div>
            <img src="{{ $docUrl }}" alt="Dokumentasi Rapat" class="doc-img" onerror="this.style.display='none'" />
        </div>
    @endif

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
