<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title ?? 'Rekap Absensi' }}</title>
    <style>
        body { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 11px; color: #222; line-height: 1.4; margin: 20px; }
        .kop-surat { display: flex; align-items: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 18px; position: relative; min-height: 75px; }
        .logo-container { position: absolute; left: 0; top: 0; }
        .logo { width: 72px; height: 72px; object-fit: contain; }
        .header-content { text-align: center; width: 100%; }
        .header-content h1 { margin: 2px 0; font-size: 17px; text-transform: uppercase; letter-spacing: 0.8px; }
        .header-content h2 { margin: 2px 0; font-size: 12px; font-weight: bold; }
        .header-content p { margin: 1px 0; font-size: 10px; color: #444; }
        .report-title { text-align: center; margin-bottom: 16px; }
        .report-title h3 { margin: 0; text-decoration: underline; font-size: 14px; text-transform: uppercase; }
        .report-title p { margin: 4px 0 0; font-weight: bold; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #888; padding: 6px 8px; text-align: left; }
        th { background-color: #f1f5f9; text-align: center; font-weight: bold; text-transform: uppercase; font-size: 10px; }
        tr:nth-child(even) { background-color: #fafafa; }
        .footer { margin-top: 32px; width: 100%; }
        .sig-table { width: 100%; border: none; }
        .sig-table td { border: none; text-align: center; width: 50%; }
        @media print { .no-print { display: none !important; } body { margin: 0; } }
    </style>
</head>
<body onload="window.print()">
    <div class="no-print" style="background: #1e293b; padding: 10px; text-align: center; margin-bottom: 18px; border-radius: 8px;">
        <button onclick="window.print()" style="padding: 8px 16px; background: #16a34a; color: #fff; border: none; border-radius: 6px; cursor: pointer; font-weight: bold;">
            CETAK LAPORAN (PDF)
        </button>
        <button onclick="window.close()" style="padding: 8px 16px; background: #64748b; color: #fff; border: none; border-radius: 6px; cursor: pointer; margin-left: 8px;">
            TUTUP
        </button>
    </div>

    <div class="kop-surat">
        <div class="logo-container">
            @if(!empty($school->logo))
                <img src="{{ upload_url($school->logo, 'school') }}" class="logo" alt="Logo" onerror="this.style.display='none'">
            @endif
        </div>
        <div class="header-content">
            <p style="font-weight:bold; font-size:11px;">PEMERINTAH PROVINSI NUSA TENGGARA TIMUR</p>
            <p style="font-weight:bold; font-size:11px;">DINAS PENDIDIKAN DAN KEBUDAYAAN</p>
            <h1>{{ $school->nama_sekolah ?? 'SMA NEGERI BENLUTU' }}</h1>
            <h2>NPSN: {{ $school->npsn ?? '-' }}</h2>
            <p>{{ $school->alamat ?? '-' }}, Kec. {{ $school->kecamatan ?? '-' }}, Kab. {{ $school->kabupaten_kota ?? '-' }}</p>
            <p>Email: {{ $school->email ?? '-' }} | Telp: {{ $school->telepon ?? '-' }} | Kode Pos: {{ $school->kode_pos ?? '-' }}</p>
        </div>
    </div>

    <div class="report-title">
        <h3>REKAPITULASI KEHADIRAN GTK & SISWA</h3>
        <p>Periode: {{ $period_label }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th width="28">No</th>
                <th width="85">Tanggal</th>
                <th width="55">Jam</th>
                <th>Nama Lengkap</th>
                <th width="55">Peran</th>
                <th width="70">Jenis</th>
                <th width="85">Status</th>
                <th width="60">Jarak (m)</th>
                <th>Keterangan / Device</th>
            </tr>
        </thead>
        <tbody>
            @forelse($logs as $idx => $log)
                @php
                    $st = $log['status'] ?? 'Hadir';
                    $isOk = in_array($st, ['Hadir', 'Tepat Waktu'], true);
                @endphp
                <tr>
                    <td style="text-align:center;">{{ $idx + 1 }}</td>
                    <td style="text-align:center;">{{ format_tanggal_indo($log['tanggal']) }}</td>
                    <td style="text-align:center;">{{ substr((string) ($log['jam'] ?? ''), 0, 5) }}</td>
                    <td><strong>{{ $log['nama_gtk'] ?: ($log['nama_siswa'] ?: ($log['nama_lengkap'] ?? '-')) }}</strong></td>
                    <td style="text-align:center;">{{ !empty($log['id_gtk']) ? 'GTK' : 'SISWA' }}</td>
                    <td style="text-align:center;">{{ $log['jenis'] ?? '-' }}</td>
                    <td style="text-align:center; font-weight:bold; color: {{ $isOk ? '#15803d' : '#dc2626' }};">{{ $st }}</td>
                    <td style="text-align:center;">{{ round((float) ($log['jarak'] ?? 0)) }}</td>
                    <td style="font-size:9.5px;">{{ $log['device_info'] ?: ($log['keterangan'] ?? '-') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" style="text-align:center; padding: 18px;">Tidak ada data kehadiran pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <table class="sig-table">
            <tr>
                <td></td>
                <td>
                    <p>Benlutu, {{ formatTanggalIndonesia(now()) }}</p>
                    <p>Kepala Sekolah,</p>
                    <br><br><br><br>
                    <p><strong><u>{{ $school->nama_kepsek ?: '__________________________' }}</u></strong></p>
                    <p>NIP. {{ $school->nip_kepsek ?: '______________________' }}</p>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
