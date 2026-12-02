<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kartu Anggota Perpustakaan - {{ $anggota->nama }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; background: #f3f4f6; display: flex; flex-direction: column; align-items: center; padding: 24px; }
        .card { width: 340px; border-radius: 14px; overflow: hidden; background: #fff; box-shadow: 0 10px 25px rgba(0,0,0,.1); border: 1px solid #e5e7eb; }
        .card-header { background: linear-gradient(120deg, #101828, #465fff); color: #fff; padding: 14px 16px; display: flex; align-items: center; gap: 12px; }
        .card-header img { width: 40px; height: 40px; object-fit: contain; background: #fff; border-radius: 8px; padding: 2px; }
        .card-header h1 { margin: 0; font-size: 13px; text-transform: uppercase; letter-spacing: .5px; }
        .card-header p { margin: 2px 0 0; font-size: 10px; opacity: .85; }
        .card-body { padding: 16px; font-size: 12px; }
        .row { display: flex; justify-content: space-between; margin-bottom: 6px; border-bottom: 1px dashed #e5e7eb; padding-bottom: 4px; }
        .label { color: #6b7280; }
        .val { font-weight: 700; color: #111827; text-align: right; }
        .barcode { text-align: center; margin-top: 12px; padding: 8px; border: 1px solid #e5e7eb; border-radius: 8px; font-family: monospace; font-size: 14px; letter-spacing: 2px; font-weight: 700; background: #f9fafb; }
        .card-footer { background: #f9fafb; padding: 8px 16px; font-size: 10px; color: #6b7280; display: flex; justify-content: space-between; }
        .actions { margin-bottom: 16px; display: flex; gap: 8px; }
        .btn { background: #465fff; color: #fff; border: none; padding: 8px 16px; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 12px; text-decoration: none; }
        .btn-outline { background: #fff; color: #374151; border: 1px solid #d1d5db; }
        @media print { body { background: #fff; padding: 0; } .actions { display: none; } }
    </style>
</head>
<body>
    <div class="actions">
        <a href="{{ url('gtk/perpustakaan/anggota') }}" class="btn btn-outline">&larr; Kembali</a>
        <button type="button" onclick="window.print()" class="btn">Cetak Kartu</button>
    </div>
    <div class="card">
        <div class="card-header">
            <img src="{{ function_exists('school_logo') ? school_logo() : asset('uploads/images/logo.png') }}" alt="Logo" onerror="this.style.display='none'">
            <div>
                <h1>Kartu Anggota Perpustakaan</h1>
                @php
                    $schoolName = $school->nama_sekolah ?? 'SMA Negeri Benlutu';
                    $libName = trim((string) ($cfg->nama_perpustakaan ?? ''));
                    if ($libName === '' || stripos($libName, 'bengkulu') !== false) {
                        $libName = 'Perpustakaan ' . $schoolName;
                    }
                @endphp
                <p>{{ $libName }}</p>
            </div>
        </div>
        <div class="card-body">
            <div class="row"><span class="label">Nama</span><span class="val">{{ $anggota->nama }}</span></div>
            <div class="row"><span class="label">Nomor Anggota</span><span class="val">{{ $anggota->nomor_anggota }}</span></div>
            <div class="row"><span class="label">Status / Tipe</span><span class="val">{{ $anggota->tipe_anggota ?? 'Anggota' }}</span></div>
            <div class="row"><span class="label">Telepon</span><span class="val">{{ $anggota->telepon ?: '-' }}</span></div>
            <div class="barcode">{{ $anggota->nomor_anggota }}</div>
        </div>
        <div class="card-footer">
            <span>Terdaftar: {{ format_tanggal_indo($anggota->created_at ?? now()) }}</span>
            <span>Berlaku Selama Aktif</span>
        </div>
    </div>
</body>
</html>
