<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title ?? 'Laporan Capaian 8 Standar Nasional Pendidikan' }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #1f2937; line-height: 1.5; margin: 24px; }
        .no-print { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
        .btn { background: #465fff; color: #fff; border: none; padding: 8px 16px; border-radius: 8px; cursor: pointer; font-weight: 600; text-decoration: none; font-size: 12px; }
        .btn-outline { background: #fff; color: #374151; border: 1px solid #d1d5db; }
        .header { text-align: center; border-bottom: 3px double #111827; padding-bottom: 12px; margin-bottom: 20px; }
        .header h2 { margin: 0; text-transform: uppercase; font-size: 18px; }
        .header p { margin: 4px 0 0; font-size: 11px; color: #4b5563; }
        .title { text-align: center; margin-bottom: 24px; }
        .title h1 { margin: 0; font-size: 16px; text-transform: uppercase; text-decoration: underline; }
        .title p { margin: 4px 0 0; font-size: 11px; color: #4b5563; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
        th, td { border: 1px solid #9ca3af; padding: 10px; text-align: left; vertical-align: top; }
        th { background-color: #f3f4f6; font-weight: bold; text-transform: uppercase; font-size: 11px; }
        .text-center { text-align: center; }
        .percentage { font-weight: bold; font-size: 14px; }
        .status { padding: 4px 8px; border-radius: 4px; font-weight: bold; font-size: 11px; }
        .sangat-baik { color: #15803d; }
        .baik { color: #1d4ed8; }
        .cukup { color: #b45309; }
        .kurang { color: #b91c1c; }
        .detail-row { font-size: 11px; color: #4b5563; margin: 6px 0 0; list-style: none; padding-left: 0; }
        .detail-row li { display: inline-block; margin-right: 16px; }
        .sign-wrapper { margin-top: 40px; display: flex; justify-content: flex-end; }
        .sign-box { width: 260px; text-align: center; }
        .sign-space { height: 64px; }
        .footer { margin-top: 40px; text-align: right; font-size: 10px; font-style: italic; border-top: 1px solid #d1d5db; padding-top: 6px; color: #6b7280; }
        @media print { .no-print { display: none !important; } body { margin: 10mm; } }
    </style>
</head>
<body onload="window.print()">
    <div class="no-print">
        <a href="{{ route('admin.monitoring.index') }}" class="btn btn-outline">&larr; Kembali</a>
        <button type="button" onclick="window.print()" class="btn">Cetak / Simpan PDF</button>
    </div>

    <div class="header">
        <h2>{{ $school->nama_sekolah ?? 'SMA NEGERI BENLUTU' }}</h2>
        <p>{{ $school->alamat ?? 'Nusa Tenggara Timur' }} | Email: {{ $school->email ?? '-' }} {{ !empty($school->telepon) ? '| Telp: ' . $school->telepon : '' }}</p>
    </div>

    <div class="title">
        <h1>{{ $title }}</h1>
        <p>Tahun Ajaran: {{ $tahun_ajaran_nama ?? '-' }} | Dicetak pada: {{ $date }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 6%;" class="text-center">No</th>
                <th style="width: 49%;">Standar Nasional Pendidikan</th>
                <th style="width: 18%;" class="text-center">Capaian (%)</th>
                <th style="width: 27%;" class="text-center">Status Mutu</th>
            </tr>
        </thead>
        <tbody>
            @php $no = 1; @endphp
            @foreach($standar as $key => $val)
                @php
                    $p = (int) ($val['persentase'] ?? 0);
                    $cls = $p >= 85 ? 'sangat-baik' : ($p >= 75 ? 'baik' : ($p >= 60 ? 'cukup' : 'kurang'));
                @endphp
                <tr>
                    <td class="text-center">{{ $no++ }}</td>
                    <td>
                        <strong>{{ $val['nama'] ?? $val['title'] }}</strong>
                        @if(!empty($val['detail']))
                            <ul class="detail-row">
                                @foreach($val['detail'] as $k => $v)
                                    <li>
                                        {{ ucwords(str_replace('_', ' ', $k)) }}:
                                        <strong>
                                            @if(in_array($k, ['total_anggaran', 'realisasi']))
                                                Rp {{ number_format((float) $v, 0, ',', '.') }}
                                            @else
                                                {{ is_numeric($v) ? number_format((float) $v, 0, ',', '.') : $v }}
                                            @endif
                                        </strong>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </td>
                    <td class="text-center">
                        <span class="percentage">{{ $p }}%</span>
                    </td>
                    <td class="text-center">
                        <span class="status {{ $cls }}">{{ $val['status'] }}</span>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="sign-wrapper">
        <div class="sign-box">
            <p>Mengetahui,<br>Kepala Sekolah</p>
            <div class="sign-space"></div>
            <p>
                <strong>{{ $school->nama_kepsek ?? '( __________________________ )' }}</strong><br>
                NIP. {{ $school->nip_kepsek ?? '..........................................' }}
            </p>
        </div>
    </div>

    <div class="footer">
        Laporan ini dihasilkan secara otomatis oleh Sistem Informasi Manajemen {{ $school->nama_sekolah ?? 'SMAN Benlutu' }} pada {{ format_tanggal_indo(now(), true) }}
    </div>
</body>
</html>
