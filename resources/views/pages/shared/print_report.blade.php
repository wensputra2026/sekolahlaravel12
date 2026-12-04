<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title ?? 'Laporan' }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; color: #111827; margin: 24px; font-size: 12px; }
        .kop { display: flex; align-items: center; gap: 16px; border-bottom: 3px double #111827; padding-bottom: 12px; margin-bottom: 18px; }
        .kop img { width: 64px; height: 64px; object-fit: contain; }
        .kop-text { flex: 1; text-align: center; }
        .kop-text h1 { margin: 0; font-size: 18px; text-transform: uppercase; letter-spacing: 0.5px; }
        .kop-text p { margin: 2px 0 0; font-size: 11px; color: #4b5563; }
        .report-title { text-align: center; margin-bottom: 16px; }
        .report-title h2 { margin: 0; font-size: 15px; text-transform: uppercase; }
        .report-title p { margin: 4px 0 0; font-size: 11px; color: #6b7280; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #d1d5db; padding: 6px 8px; text-align: left; vertical-align: top; }
        th { background: #f3f4f6; font-size: 11px; text-transform: uppercase; }
        .text-center { text-align: center; }
        .text-end { text-align: right; }
        .summary-grid { display: flex; gap: 12px; margin-bottom: 14px; }
        .summary-box { flex: 1; border: 1px solid #d1d5db; border-radius: 6px; padding: 8px 12px; background: #f9fafb; }
        .summary-box small { display: block; color: #6b7280; font-size: 10px; text-transform: uppercase; }
        .summary-box strong { font-size: 14px; }
        .footer-sign { margin-top: 32px; display: flex; justify-content: flex-end; }
        .sign-box { width: 240px; text-align: center; }
        .sign-space { height: 64px; }
        .no-print { margin-bottom: 16px; display: flex; justify-content: space-between; align-items: center; }
        .btn { background: #465fff; color: #fff; border: none; padding: 8px 16px; border-radius: 8px; cursor: pointer; font-weight: 600; text-decoration: none; font-size: 12px; }
        .btn-outline { background: #fff; color: #374151; border: 1px solid #d1d5db; }
        @media print { .no-print { display: none !important; } body { margin: 10mm; } }
    </style>
</head>
<body>
    <div class="no-print">
        <a href="javascript:history.back()" class="btn btn-outline">&larr; Kembali</a>
        <button type="button" onclick="window.print()" class="btn">Cetak / Simpan PDF</button>
    </div>

    @php $school = $school ?? \Illuminate\Support\Facades\DB::table('school_identity')->first(); @endphp
    <div class="kop">
        <img src="{{ function_exists('school_logo') ? school_logo() : asset('uploads/images/logo.png') }}" alt="Logo" onerror="this.style.display='none'">
        <div class="kop-text">
            <h1>{{ $school->nama_sekolah ?? 'SMA Negeri Benlutu' }}</h1>
            <p>{{ $school->alamat ?? '' }} {{ !empty($school->telepon) ? '• Telp: ' . $school->telepon : '' }} {{ !empty($school->email) ? '• Email: ' . $school->email : '' }}</p>
        </div>
    </div>

    <div class="report-title">
        <h2>{{ $title }}</h2>
        @if(!empty($subtitle))<p>{{ $subtitle }}</p>@endif
        <p>Dicetak pada {{ formatTanggalIndonesia() }}</p>
    </div>

    @if(!empty($summary))
        <div class="summary-grid">
            @foreach($summary as $s)
                <div class="summary-box">
                    <small>{{ $s['label'] }}</small>
                    <strong>{{ $s['value'] }}</strong>
                </div>
            @endforeach
        </div>
    @endif

    <table>
        <thead>
            <tr>
                <th class="text-center" style="width:36px;">No</th>
                @foreach($columns as $col)
                    <th class="{{ $col['align'] ?? '' }}">{{ $col['label'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $idx => $row)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    @foreach($columns as $col)
                        @php
                            $key = $col['key'];
                            $val = is_array($row) ? ($row[$key] ?? '') : ($row->{$key} ?? '');
                            if (($col['type'] ?? '') === 'date' || (is_string($val) && preg_match('/^\d{4}-\d{2}-\d{2}/', trim($val)))) {
                                $val = format_tanggal_indo($val, str_contains($val, ':'));
                            } elseif (($col['type'] ?? '') === 'money') {
                                $val = 'Rp ' . number_format((float) $val, 0, ',', '.');
                            } elseif (is_string($val) && (str_contains($val, '<') || str_contains($val, '&nbsp;') || str_contains($val, '&amp;') || str_contains($val, '&quot;'))) {
                                $val = clean_plain_text($val);
                            }
                        @endphp
                        <td class="{{ $col['align'] ?? '' }}">{{ $val !== '' && $val !== null ? $val : '-' }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($columns) + 1 }}" class="text-center">Tidak ada data untuk dicetak.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer-sign">
        <div class="sign-box">
            <div>Benlutu, {{ format_tanggal_indo(now()) }}</div>
            <div>{{ $signTitle ?? 'Mengetahui, Kepala Sekolah' }}</div>
            <div class="sign-space"></div>
            <strong>{{ $signName ?? ($school->nama_kepsek ?? $school->kepala_sekolah ?? '___________________________') }}</strong>
            @php $nipKepsek = $school->nip_kepsek ?? $school->nip_kepala_sekolah ?? null; @endphp
            @if(!empty($nipKepsek))
                <div>NIP. {{ $nipKepsek }}</div>
            @endif
        </div>
    </div>
</body>
</html>
