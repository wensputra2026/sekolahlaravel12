<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title ?? 'Laporan Jurnal Mengajar' }}</title>
    <style>
        body { font-family: 'Arial Narrow', Arial, sans-serif; font-size: 12px; color: #000; line-height: 1.35; margin: 20px; }
        .kop-surat { text-align: center; border-bottom: 3px double #000; padding-bottom: 10px; margin-bottom: 18px; position: relative; min-height: 75px; }
        .logo-container { position: absolute; left: 16px; top: 0; }
        .logo { width: 70px; height: auto; }
        .header-content h3 { margin: 0; font-size: 13px; text-transform: uppercase; font-weight: normal; }
        .header-content h1 { margin: 2px 0; font-size: 18px; text-transform: uppercase; font-weight: bold; }
        .header-content p { margin: 1px 0; font-size: 11px; }
        .report-title { text-align: center; margin-bottom: 16px; text-transform: uppercase; }
        .report-title h4 { margin: 0; text-decoration: underline; font-size: 14px; }
        .report-title p { margin: 4px 0 0; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #000; padding: 6px; text-align: left; vertical-align: top; }
        th { background-color: #f3f4f6; text-align: center; font-weight: bold; }
        .text-center { text-align: center; }
        .signature-area { margin-top: 36px; display: flex; justify-content: space-between; width: 100%; }
        .signature-box { width: 240px; text-align: center; }
        .sign-space { height: 64px; }
        .no-print { margin-bottom: 16px; display: flex; justify-content: space-between; align-items: center; }
        .btn { background: #2563eb; color: #fff; border: none; padding: 8px 16px; border-radius: 6px; cursor: pointer; font-weight: bold; text-decoration: none; font-size: 12px; }
        .btn-outline { background: #fff; color: #374151; border: 1px solid #d1d5db; }
        @media print {
            .no-print { display: none !important; }
            @page { margin: 1cm 1.5cm; }
        }
    </style>
</head>
<body onload="window.print()">
    <div class="no-print">
        <a href="{{ url('admin/jurnal') }}" class="btn btn-outline">&larr; Kembali</a>
        <button type="button" onclick="window.print()" class="btn">CETAK / SIMPAN PDF</button>
    </div>

    <div class="kop-surat">
        <div class="logo-container">
            <img src="{{ function_exists('school_logo') ? school_logo() : asset('uploads/images/logo.png') }}" class="logo" alt="Logo" onerror="this.style.display='none'">
        </div>
        <div class="header-content">
            <h3>PEMERINTAH PROVINSI NUSA TENGGARA TIMUR</h3>
            <h3>DINAS PENDIDIKAN DAN KEBUDAYAAN</h3>
            <h1>{{ $school->nama_sekolah ?? 'SMA NEGERI BENLUTU' }}</h1>
            <p>Alamat: {{ $school->alamat ?? '-' }}</p>
            <p>Email: {{ $school->email ?? '-' }} | Website: {{ $school->website ?? '-' }}</p>
        </div>
    </div>

    <div class="report-title">
        <h4>LAPORAN JURNAL MENGAJAR GURU</h4>
        <p>Periode: {{ $periode_label ?? 'Semua Periode' }}</p>
        @if(!empty($guru))
            <p style="text-align: left; margin-top: 10px; text-transform: none;">
                <strong>Nama Guru:</strong> {{ $guru->nama }}<br>
                <strong>NIP:</strong> {{ $guru->nip ?: '-' }}
            </p>
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 4%;">No</th>
                <th style="width: 11%;">Tanggal</th>
                <th style="width: 9%;">Jam</th>
                <th style="width: 14%;">Guru & Kelas/Mapel</th>
                <th style="width: 24%;">Materi & Kegiatan</th>
                <th style="width: 10%;">Metode</th>
                <th style="width: 12%;">Foto</th>
                <th style="width: 16%;">Kehadiran</th>
            </tr>
        </thead>
        <tbody>
            @forelse($jurnals as $i => $row)
                @php
                    $kehadiran = json_decode($row->kehadiran_json ?? '[]', true);
                    $hadir = 0;
                    $absents = [];
                    if (is_array($kehadiran)) {
                        foreach ($kehadiran as $sid => $k) {
                            $st = strtoupper((string) $k);
                            if ($st === 'H') {
                                $hadir++;
                            } else {
                                $name = $student_names[$sid] ?? ('Siswa #' . $sid);
                                $absents[] = $name . ' (' . $st . ')';
                            }
                        }
                    }

                    $fotoPath = null;
                    if (!empty($row->foto_kegiatan)) {
                        foreach (['uploads/jurnal/' . $row->foto_kegiatan, 'uploads/' . $row->foto_kegiatan, $row->foto_kegiatan] as $cand) {
                            if (file_exists(public_path($cand))) {
                                $fotoPath = asset($cand);
                                break;
                            }
                        }
                    }
                @endphp
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td class="text-center">{{ format_tanggal_indo($row->tanggal) }}</td>
                    <td class="text-center">
                        {{ $row->jam_mulai ? substr($row->jam_mulai, 0, 5) : '-' }} - {{ $row->jam_selesai ? substr($row->jam_selesai, 0, 5) : '-' }}
                    </td>
                    <td>
                        <strong>{{ $row->nama_guru ?: '-' }}</strong><br>
                        <span>{{ $row->nama_kelas ?: '-' }} &bull; {{ $row->nama_mapel ?: '-' }}</span>
                    </td>
                    <td>
                        <strong>Materi:</strong> {{ $row->materi ?: '-' }}
                        @if(!empty($row->catatan))
                            <br><em>Catatan: {{ $row->catatan }}</em>
                        @endif
                    </td>
                    <td class="text-center">{{ $row->metode ?: '-' }}</td>
                    <td class="text-center">
                        @if($fotoPath)
                            <img src="{{ $fotoPath }}" style="max-width: 90px; height: auto; border: 1px solid #ccc; padding: 2px;" alt="Foto">
                        @else
                            -
                        @endif
                    </td>
                    <td>
                        <strong>{{ $hadir }} Hadir</strong>
                        @if(!empty($absents))
                            <br><span style="font-size: 10px; color: #b91c1c;">Tidak Hadir: {{ implode(', ', $absents) }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center">Belum ada data jurnal mengajar.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Dual Signature Block: Kepala Sekolah & Guru Mata Pelajaran -->
    <div class="signature-area">
        <div class="signature-box">
            <p>Mengetahui,<br>Kepala Sekolah</p>
            <div class="sign-space"></div>
            <p>
                <strong>{{ $school->nama_kepsek ?? '.........................' }}</strong><br>
                NIP. {{ $school->nip_kepsek ?? '.........................' }}
            </p>
        </div>

        <div class="signature-box">
            <p>Benlutu, {{ format_tanggal_indo(now()) }}<br>Guru Mata Pelajaran</p>
            <div class="sign-space"></div>
            <p>
                <strong>{{ !empty($guru) ? $guru->nama : '.........................' }}</strong><br>
                NIP. {{ !empty($guru) ? ($guru->nip ?: '-') : '.........................' }}
            </p>
        </div>
    </div>
</body>
</html>
