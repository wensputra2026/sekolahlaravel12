<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Laporan Jurnal Mengajar' }}</title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        * { box-sizing: border-box; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #111827;
            font-size: 11px;
            line-height: 1.45;
            margin: 0;
            padding: 16px;
            background: #f8fafc;
        }
        .sheet {
            max-width: 1100px;
            margin: 0 auto;
            background: #ffffff;
            padding: 20px 24px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.06);
        }
        .no-print {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            margin-bottom: 14px;
        }
        .btn {
            border: 1px solid #d1d5db;
            background: #ffffff;
            color: #1f2937;
            padding: 8px 14px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-primary {
            background: #2563eb;
            border-color: #2563eb;
            color: #ffffff;
        }
        .kop {
            display: flex;
            align-items: center;
            gap: 14px;
            border-bottom: 3px double #111827;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .kop img { width: 64px; height: 64px; object-fit: contain; }
        .kop-text { flex: 1; text-align: center; }
        .kop-text h2 { margin: 0; font-size: 16px; text-transform: uppercase; letter-spacing: 0.4px; }
        .kop-text p { margin: 2px 0 0; font-size: 11px; color: #374151; }
        .doc-title { text-align: center; margin-bottom: 14px; }
        .doc-title h3 { margin: 0; font-size: 14px; text-transform: uppercase; }
        .doc-title p { margin: 3px 0 0; font-size: 11px; color: #4b5563; }
        .meta {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px 24px;
            margin-bottom: 12px;
            font-size: 11px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }
        th, td {
            border: 1px solid #374151;
            padding: 6px 8px;
            vertical-align: top;
        }
        th {
            background: #f3f4f6;
            text-transform: uppercase;
            font-size: 10px;
            text-align: center;
        }
        .text-center { text-align: center; }
        .thumb {
            max-width: 72px;
            max-height: 52px;
            object-fit: cover;
            border-radius: 4px;
            border: 1px solid #d1d5db;
        }
        .signatures {
            display: flex;
            justify-content: space-between;
            margin-top: 28px;
            page-break-inside: avoid;
        }
        .sig-box { width: 260px; text-align: center; }
        .sig-space { height: 60px; }
        @media print {
            body { background: #ffffff; padding: 0; }
            .sheet { box-shadow: none; padding: 0; max-width: 100%; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
@php
    $schoolName = $school->nama_sekolah ?? 'SMA Negeri Benlutu';
    $schoolAddress = $school->alamat ?? '';
    $schoolPhone = $school->telepon ?? $school->hp ?? '';
    $schoolEmail = $school->email ?? '';
    $kepsekName = $school->kepala_sekolah ?? $school->nama_kepsek ?? 'Kepala Sekolah';
    $kepsekNip = $school->nip_kepala_sekolah ?? $school->nip_kepsek ?? '-';

    $logoUrl = null;
    if (!empty($school->logo)) {
        foreach (['uploads/school/' . $school->logo, 'uploads/' . $school->logo, $school->logo] as $cand) {
            if (file_exists(public_path($cand))) {
                $logoUrl = asset($cand);
                break;
            }
        }
    }
@endphp
<div class="sheet">
    <div class="no-print">
        <a href="{{ route('gtk.jurnal', ['bulan' => $bulan, 'tahun' => $tahun]) }}" class="btn">&larr; Kembali</a>
        <button type="button" onclick="window.print()" class="btn btn-primary">Cetak / Simpan PDF</button>
    </div>

    <div class="kop">
        @if($logoUrl)
            <img src="{{ $logoUrl }}" alt="Logo Sekolah">
        @endif
        <div class="kop-text">
            <h2>{{ $schoolName }}</h2>
            @if($schoolAddress)
                <p>{{ $schoolAddress }}</p>
            @endif
            <p>
                @if($schoolPhone) Telp: {{ $schoolPhone }} @endif
                @if($schoolPhone && $schoolEmail) &bull; @endif
                @if($schoolEmail) Email: {{ $schoolEmail }} @endif
            </p>
        </div>
    </div>

    <div class="doc-title">
        <h3>Laporan Jurnal Mengajar Guru</h3>
        <p>Periode: {{ $periodeLabel }}</p>
    </div>

    <div class="meta">
        <div><strong>Nama Guru / GTK:</strong> {{ $gtk->nama ?? auth()->user()->name ?? '-' }}</div>
        <div><strong>NIP:</strong> {{ $gtk->nip ?? '-' }}</div>
        <div><strong>Periode:</strong> {{ $periodeLabel }}</div>
        <div><strong>Total Pertemuan:</strong> {{ count($jurnals) }} Jurnal</div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 34px;">No</th>
                <th style="width: 110px;">Tanggal &amp; Jam</th>
                <th style="width: 150px;">Kelas &amp; Mapel</th>
                <th>Materi / Kegiatan</th>
                <th style="width: 110px;">Metode</th>
                <th style="width: 180px;">Ketidakhadiran / Catatan</th>
                <th style="width: 86px;">Dokumentasi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($jurnals as $idx => $j)
                @php
                    $kh = json_decode((string) ($j->kehadiran_json ?? '{}'), true) ?: [];
                    $absentList = [];
                    foreach ($kh as $sid => $st) {
                        $stUp = strtoupper((string) $st);
                        if ($stUp !== 'H' && $stUp !== 'HADIR') {
                            $nm = $studentNames[(int) $sid] ?? ('Siswa #' . $sid);
                            $absentList[] = $nm . ' (' . $st . ')';
                        }
                    }

                    $fotoUrl = null;
                    if (!empty($j->foto_kegiatan)) {
                        $cleanFoto = ltrim((string) $j->foto_kegiatan, '/');
                        foreach (['uploads/jurnal/' . $cleanFoto, 'uploads/' . $cleanFoto, $cleanFoto] as $cand) {
                            if (file_exists(public_path($cand))) {
                                $fotoUrl = asset($cand);
                                break;
                            }
                        }
                    }
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="text-center">
                        <strong>{{ format_tanggal_indo($j->tanggal) }}</strong><br>
                        <span>{{ $j->jam_mulai ? substr($j->jam_mulai, 0, 5) : '-' }} - {{ $j->jam_selesai ? substr($j->jam_selesai, 0, 5) : '-' }}</span>
                    </td>
                    <td>
                        @if(!empty($j->nama_kelas))
                            <strong>{{ $j->nama_kelas }}</strong><br>{{ $j->nama_mapel ?: '-' }}
                        @else
                            <strong>{{ $j->tempat_kegiatan ?: 'Non-KBM' }}</strong><br>Kegiatan Luar Kelas
                        @endif
                    </td>
                    <td>{{ $j->materi ?: '-' }}</td>
                    <td class="text-center">{{ $j->metode ?: '-' }}</td>
                    <td>
                        @if(!empty($absentList))
                            <div><strong>Absen:</strong> {{ implode(', ', $absentList) }}</div>
                        @endif
                        @if(!empty($j->catatan))
                            <div>{{ $j->catatan }}</div>
                        @endif
                        @if(empty($absentList) && empty($j->catatan))
                            <span style="color: #6b7280;">Nihil</span>
                        @endif
                    </td>
                    <td class="text-center">
                        @if($fotoUrl)
                            <img src="{{ $fotoUrl }}" alt="Dokumentasi" class="thumb">
                        @else
                            <span style="color: #9ca3af;">-</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center" style="padding: 20px; color: #6b7280;">Belum ada data jurnal mengajar pada periode {{ $periodeLabel }}.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="signatures">
        <div class="sig-box">
            <div>Mengetahui,<br>Kepala Sekolah</div>
            <div class="sig-space"></div>
            <div><strong>{{ $kepsekName }}</strong></div>
            <div>NIP. {{ $kepsekNip }}</div>
        </div>
        <div class="sig-box">
            <div>Benlutu, {{ format_tanggal_indo(now()->toDateString()) }}<br>Guru Mata Pelajaran</div>
            <div class="sig-space"></div>
            <div><strong>{{ $gtk->nama ?? auth()->user()->name ?? '-' }}</strong></div>
            <div>NIP. {{ $gtk->nip ?? '-' }}</div>
        </div>
    </div>
</div>
</body>
</html>
