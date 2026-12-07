<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} — {{ $school->nama_sekolah ?? 'SMA Negeri Benlutu' }}</title>
    <style>
        @page { size: A4 landscape; margin: 14mm; }
        body { font-family: Arial, Helvetica, sans-serif; color: #111827; font-size: 11px; margin: 0; padding: 16px; background: #fff; }
        .no-print { display: flex; gap: 8px; justify-content: flex-end; margin-bottom: 14px; }
        .btn { padding: 7px 14px; border-radius: 8px; border: 1px solid #d1d5db; background: #1d4ed8; color: #fff; font-weight: 600; font-size: 12px; cursor: pointer; text-decoration: none; }
        .btn-outline { background: #fff; color: #374151; }
        .kop { text-align: center; border-bottom: 3px double #111827; padding-bottom: 8px; margin-bottom: 12px; }
        .kop h1 { margin: 0; font-size: 16px; letter-spacing: .4px; text-transform: uppercase; }
        .kop p { margin: 2px 0 0; font-size: 11px; color: #4b5563; }
        .meta { display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #9ca3af; padding: 5px 7px; text-align: left; vertical-align: top; }
        th { background: #f3f4f6; font-weight: 700; text-transform: uppercase; font-size: 10px; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .total-row td { font-weight: 700; background: #f9fafb; }
        .sig { margin-top: 28px; display: flex; justify-content: space-between; page-break-inside: avoid; }
        .sig-box { width: 240px; text-align: center; }
        .sig-space { height: 56px; }
        @media print { .no-print { display: none !important; } body { padding: 0; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button type="button" class="btn" onclick="window.print()">Cetak / Simpan PDF</button>
        <button type="button" class="btn btn-outline" onclick="window.close()">Tutup</button>
    </div>

    <div class="kop">
        <h1>{{ strtoupper($school->nama_sekolah ?? 'SMA NEGERI BENLUTU') }}</h1>
        <p>{{ $school->alamat ?? 'Jl. Timor Raya Km. 11, Benlutu, Kec. Batuputih, Kab. Timor Tengah Selatan, NTT' }}</p>
        <p><strong>{{ strtoupper($title) }}</strong></p>
    </div>

    <div class="meta">
        <div>Total Data: <strong>{{ number_format($rows->count()) }}</strong></div>
        <div>Tanggal Cetak: <strong>{{ now()->format('d/m/Y H:i') }} WITA</strong></div>
    </div>

    <table>
        <thead>
            <tr>
                <th class="text-center" style="width:34px;">No</th>
                @foreach($columns as $col)
                    <th>{{ $col['label'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $idx => $r)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    @foreach($columns as $col)
                        @php
                            $k = $col['key'];
                            $v = $r->{$k} ?? '';
                        @endphp
                        <td class="{{ ($col['type'] ?? '') === 'money' ? 'text-right' : (($col['align'] ?? '') === 'text-center' ? 'text-center' : '') }}">
                            @if(($col['type'] ?? '') === 'money')
                                Rp {{ number_format((float) $v, 0, ',', '.') }}
                            @elseif(($col['type'] ?? '') === 'date' && $v)
                                {{ format_tanggal_indo($v) }}
                            @else
                                {{ $v !== '' && $v !== null ? $v : '-' }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($columns) + 1 }}" class="text-center">Belum ada data.</td></tr>
            @endforelse
            @if($totalHarga !== null && $rows->count() > 0)
                <tr class="total-row">
                    <td colspan="4" class="text-right">TOTAL NILAI PEROLEHAN</td>
                    <td class="text-right">Rp {{ number_format($totalHarga, 0, ',', '.') }}</td>
                    <td colspan="{{ max(1, count($columns) - 4) }}"></td>
                </tr>
            @endif
        </tbody>
    </table>

    <div class="sig">
        <div class="sig-box">
            <div>Mengetahui,<br>Kepala Sekolah</div>
            <div class="sig-space"></div>
            <div><strong>{{ $school->kepala_sekolah ?? '........................................' }}</strong></div>
            <div>NIP. {{ $school->nip_kepsek ?? '................................' }}</div>
        </div>
        <div class="sig-box">
            <div>Benlutu, {{ format_tanggal_indo(now()->toDateString()) }}<br>Wakasek Sarana &amp; Prasarana</div>
            <div class="sig-space"></div>
            <div><strong>........................................</strong></div>
            <div>NIP. ................................</div>
        </div>
    </div>
</body>
</html>
