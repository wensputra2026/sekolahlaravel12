<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title ?? 'Cetak Jadwal Pelajaran' }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #111827; margin: 24px; }
        h2 { margin: 0 0 4px 0; font-size: 18px; }
        p { margin: 0 0 16px 0; color: #4b5563; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #d1d5db; padding: 7px 10px; text-align: left; }
        th { background: #f3f4f6; font-weight: bold; }
        .no-print { margin-bottom: 16px; }
        @media print { .no-print { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" style="padding:8px 16px;background:#465fff;color:#fff;border:none;border-radius:8px;cursor:pointer;font-weight:bold;">Cetak / Simpan PDF</button>
        <button onclick="window.close()" style="padding:8px 16px;background:#e5e7eb;color:#111827;border:none;border-radius:8px;cursor:pointer;margin-left:8px;">Tutup</button>
    </div>
    <h2>Jadwal Pelajaran — {{ $school->school_name ?? 'SMA Negeri Benlutu' }}</h2>
    <p>Tahun Ajaran: {{ $active_year ? $active_year->year . ' (' . $active_year->semester . ')' : '-' }}</p>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Hari</th>
                <th>Waktu</th>
                <th>Kelas</th>
                <th>Mata Pelajaran</th>
                <th>Guru Pengampu</th>
                <th>Ruangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($jadwal as $idx => $row)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ $row->hari }}</td>
                    <td>{{ date('H:i', strtotime($row->jam_mulai)) }} - {{ date('H:i', strtotime($row->jam_selesai)) }}</td>
                    <td>{{ $row->guruMapel?->kelas?->nama ?? '-' }}</td>
                    <td>{{ $row->guruMapel?->mataPelajaran?->nama ?? '-' }}</td>
                    <td>{{ $row->guruMapel?->gtk?->nama ?? '-' }}</td>
                    <td>{{ $row->ruangan ?: 'Ruang Kelas' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center;">Belum ada jadwal pelajaran.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
