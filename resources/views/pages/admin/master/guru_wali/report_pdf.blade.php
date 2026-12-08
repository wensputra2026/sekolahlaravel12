<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title ?? 'Laporan Rekap Guru Wali Sekolah' }}</title>
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        body { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 11px; color: #111827; line-height: 1.4; margin: 20px; }
        .no-print { background: #1e293b; padding: 10px 14px; text-align: center; margin-bottom: 18px; border-radius: 8px; display: flex; justify-content: center; gap: 10px; }
        .no-print button { padding: 8px 18px; border: none; border-radius: 6px; cursor: pointer; font-weight: 700; font-size: 12px; color: #fff; }
        .btn-print { background: #16a34a; }
        .btn-close { background: #64748b; }
        .kop-surat { display: flex; align-items: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 16px; position: relative; min-height: 76px; }
        .logo-container { position: absolute; left: 4px; top: 0; }
        .logo { width: 70px; height: 70px; object-fit: contain; }
        .header-content { text-align: center; width: 100%; padding: 0 80px; }
        .header-content .gov { margin: 0; font-weight: 700; font-size: 11px; text-transform: uppercase; }
        .header-content h1 { margin: 2px 0; font-size: 17px; text-transform: uppercase; color: #000; }
        .header-content .addr { margin: 1px 0; font-size: 10px; color: #374151; }
        .report-title { text-align: center; margin-bottom: 14px; }
        .report-title h2 { margin: 0; text-decoration: underline; font-size: 13.5px; text-transform: uppercase; }
        .report-title p { margin: 4px 0 0; font-size: 10.5px; color: #374151; }
        table.data-table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.data-table th, table.data-table td { border: 1px solid #64748b; padding: 5px 7px; text-align: left; vertical-align: top; }
        table.data-table th { background: #f1f5f9; text-align: center; font-weight: 700; font-size: 9.5px; text-transform: uppercase; }
        .text-center { text-align: center !important; }
        .footer-sign { margin-top: 28px; width: 100%; display: flex; justify-content: flex-end; page-break-inside: avoid; }
        .sign-box { width: 240px; text-align: center; font-size: 11px; }
        .sign-space { height: 60px; }
        @media print { .no-print { display: none !important; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button type="button" class="btn-print" onclick="window.print()">CETAK / SIMPAN PDF</button>
        <button type="button" class="btn-close" onclick="window.close()">TUTUP</button>
    </div>

    <div class="kop-surat">
        <div class="logo-container">
            <img src="{{ function_exists('school_logo') ? school_logo() : asset('uploads/images/logo.png') }}" class="logo" alt="Logo" onerror="this.style.display='none'">
        </div>
        <div class="header-content">
            <p class="gov">PEMERINTAH PROVINSI NUSA TENGGARA TIMUR</p>
            <p class="gov">DINAS PENDIDIKAN DAN KEBUDAYAAN</p>
            <h1>{{ $school->nama_sekolah ?? 'SMA NEGERI BENLUTU' }}</h1>
            <p class="addr">NPSN: {{ $school->npsn ?? '-' }} | {{ $school->alamat ?? '-' }}</p>
            <p class="addr">Email: {{ $school->email ?? '-' }} | Telp: {{ $school->telepon ?? '-' }}</p>
        </div>
    </div>

    <div class="report-title">
        <h2>REKAPITULASI PENUGASAN &amp; BEBAN KERJA GURU WALI</h2>
        <p>Tahun Pelajaran: {{ $activeYear?->year ?? '-' }} ({{ $activeYear?->semester ?? '-' }}) &bull; Mode: {{ ucfirst($policy['assignment_mode'] ?? 'tahunan') }} &bull; Ekuivalensi: {{ $policy['default_jtm'] ?? 2 }} JTM</p>
        @if($sk)
            <p>Dasar SK: {{ $sk->nomor_sk }} tanggal {{ format_tanggal_indo($sk->tanggal_sk) }}</p>
        @endif
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 28px;">No</th>
                <th>Nama Guru Wali</th>
                <th>NIP / NUPTK</th>
                <th>Jabatan / Tugas</th>
                <th style="width: 65px;">Siswa Bimbingan</th>
                <th style="width: 55px;">JTM</th>
                <th style="width: 60px;">Catatan</th>
                <th>Daftar Siswa Bimbingan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($gurus as $idx => $g)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td><strong>{{ $g->nama }}</strong></td>
                    <td>{{ $g->nip ?: ($g->nuptk ?: '-') }}</td>
                    <td>{{ $g->jabatan_tampil ?? 'Guru Mata Pelajaran' }}</td>
                    <td class="text-center">{{ (int) $g->anak_wali_count }}</td>
                    <td class="text-center">{{ $policy['default_jtm'] ?? 2 }} JTM</td>
                    <td class="text-center">{{ (int) ($g->catatan_count ?? 0) }}</td>
                    <td>
                        @if($g->students_list->isNotEmpty())
                            {{ $g->students_list->map(fn ($s) => $s->nama . ' (' . ($s->kelas?->nama ?? '-') . ')')->implode(', ') }}
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer-sign">
        <div class="sign-box">
            <p>Benlutu, {{ format_tanggal_indo(now()->toDateString()) }}</p>
            <p>Kepala Sekolah,</p>
            <div class="sign-space"></div>
            <p><strong><u>{{ $school->kepala_sekolah ?? 'Kepala SMA Negeri Benlutu' }}</u></strong></p>
            @if(!empty($school->nip_kepsek))
                <p>NIP. {{ $school->nip_kepsek }}</p>
            @endif
        </div>
    </div>
</body>
</html>
