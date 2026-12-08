<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title ?? 'Laporan Guru Wali' }}</title>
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
        .meta-box { border: 1px solid #cbd5e1; border-radius: 6px; padding: 8px 12px; background: #f8fafc; margin-bottom: 12px; font-size: 11px; }
        table.data-table { width: 100%; border-collapse: collapse; margin-top: 8px; margin-bottom: 14px; }
        table.data-table th, table.data-table td { border: 1px solid #64748b; padding: 5px 7px; text-align: left; vertical-align: top; }
        table.data-table th { background: #f1f5f9; text-align: center; font-weight: 700; font-size: 9.5px; text-transform: uppercase; }
        .text-center { text-align: center !important; }
        .footer-sign { margin-top: 28px; width: 100%; display: flex; justify-content: space-between; page-break-inside: avoid; }
        .sign-box { width: 220px; text-align: center; font-size: 11px; }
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

    @if($jenis === 'siswa')
        <div class="report-title">
            <h2>LAPORAN RIWAYAT PENDAMPINGAN BERKELANJUTAN PESERTA DIDIK</h2>
            <p>Nama Siswa: <strong>{{ $student->nama }}</strong> &bull; NISN: {{ $student->nisn ?: '-' }} &bull; Kelas Saat Ini: {{ $student->nama_kelas ?: '-' }}</p>
        </div>

        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 28px;">No</th>
                    <th style="width: 80px;">Tanggal</th>
                    <th style="width: 90px;">Tugas Utama</th>
                    <th>Topik &amp; Kondisi</th>
                    <th>Solusi / Tindak Lanjut</th>
                    <th style="width: 110px;">Guru Wali</th>
                </tr>
            </thead>
            <tbody>
                @forelse($continuity['notes'] as $idx => $n)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>{{ format_tanggal_indo($n->tanggal) }}</td>
                        <td>Tugas #{{ $n->tugas_ke ?? 1 }}</td>
                        <td>
                            <strong>{{ $n->topik }}</strong>
                            @if(!empty($n->permasalahan))<div>{!! render_rich_note($n->permasalahan) !!}</div>@endif
                        </td>
                        <td>{!! render_rich_note($n->solusi_tindakan) !!}</td>
                        <td>{{ $n->nama_guru_wali ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center">Belum ada catatan pendampingan.</td></tr>
                @endforelse
            </tbody>
        </table>
    @else
        <div class="report-title">
            <h2>LAPORAN PELAKSANAAN TUGAS GURU WALI ({{ strtoupper($jenis) }})</h2>
            <p>Tahun Pelajaran: {{ $report['tahun_pelajaran'] }} ({{ $activeYear?->semester ?? '-' }})</p>
        </div>

        <div class="meta-box">
            <strong>Guru Wali:</strong> {{ $gtk->nama ?? '-' }} (NIP/NUPTK: {{ $gtk->nip ?: ($gtk->nuptk ?: '-') }}) &bull;
            <strong>Jumlah Siswa Bimbingan:</strong> {{ count($report['students']) }} siswa &bull;
            <strong>Ekuivalensi Beban Kerja:</strong> {{ $report['policy']['default_jtm'] ?? 2 }} JTM
            @if(!empty($report['sk'])) &bull; <strong>Dasar SK:</strong> {{ $report['sk']->nomor_sk }} @endif
        </div>

        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 28px;">No</th>
                    <th style="width: 78px;">Tanggal</th>
                    <th>Siswa (Kelas)</th>
                    <th style="width: 65px;">Tugas #</th>
                    <th>Topik &amp; Solusi Tindak Lanjut</th>
                </tr>
            </thead>
            <tbody>
                @forelse($report['notes'] as $idx => $n)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>{{ format_tanggal_indo($n->tanggal) }}</td>
                        <td>{{ $n->nama_siswa ?? '-' }} ({{ $n->nama_kelas ?? '-' }})</td>
                        <td class="text-center">Tugas #{{ $n->tugas_ke ?? 1 }}</td>
                        <td>
                            <strong>{{ $n->topik }}</strong>
                            @if(!empty($n->nama_program_prioritas)) <em>[{{ $n->nama_program_prioritas }}]</em> @endif
                            @if(!empty($n->solusi_tindakan))<div>{!! render_rich_note($n->solusi_tindakan) !!}</div>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center">Belum ada catatan pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif

    <div class="footer-sign">
        <div class="sign-box">
            <p>Mengetahui,</p>
            <p>Kepala Sekolah,</p>
            <div class="sign-space"></div>
            <p><strong><u>{{ $school->kepala_sekolah ?? 'Kepala SMA Negeri Benlutu' }}</u></strong></p>
        </div>
        <div class="sign-box">
            <p>Benlutu, {{ format_tanggal_indo(now()->toDateString()) }}</p>
            <p>Guru Wali,</p>
            <div class="sign-space"></div>
            <p><strong><u>{{ $gtk->nama ?? '-' }}</u></strong></p>
        </div>
    </div>
</body>
</html>
