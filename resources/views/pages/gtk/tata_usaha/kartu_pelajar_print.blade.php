<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Kartu Pelajar CR80 (2 Sisi) - {{ $school->nama_sekolah ?? 'SMAN Benlutu' }}</title>
    <style>
        * { box-sizing: border-box; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        body { font-family: Arial, Helvetica, sans-serif; background: #e5e7eb; margin: 0; padding: 20px; color: #111827; }
        .no-print { max-width: 960px; margin: 0 auto 20px; background: #fff; padding: 12px 18px; border-radius: 12px; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; box-shadow: 0 2px 8px rgba(0,0,0,.06); }
        .btn { background: #2563eb; color: #fff; border: none; padding: 8px 16px; border-radius: 8px; cursor: pointer; font-weight: 700; text-decoration: none; font-size: 12px; display: inline-flex; align-items: center; gap: 6px; }
        .btn-outline { background: #fff; color: #374151; border: 1px solid #d1d5db; }
        .sheet { max-width: 210mm; margin: 0 auto; display: flex; flex-direction: column; gap: 6mm; align-items: center; }

        /* CR80 Foldable Pair: 85.6mm x 53.98mm per side -> 171.2mm total width */
        .card-pair {
            display: flex;
            align-items: stretch;
            gap: 0;
            border: 1px dashed #9ca3af;
            padding: 1.5mm;
            background: #fff;
            border-radius: 4px;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .fold-line {
            width: 0;
            border-left: 1px dashed #9ca3af;
            margin: 0 1mm;
            position: relative;
        }
        .cr80 {
            width: 85.6mm;
            height: 53.98mm;
            border-radius: 3mm;
            overflow: hidden;
            position: relative;
            border: 0.3mm solid #cbd5e1;
            background-color: #ffffff;
            background-size: cover;
            background-position: center;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .cr80-front {
            background-image: linear-gradient(135deg, rgba(255,255,255,0.94), rgba(239,246,255,0.92));
        }
        .cr80-back {
            background-image: linear-gradient(135deg, rgba(248,250,252,0.96), rgba(238,242,255,0.95));
        }

        /* Header Kop CR80 */
        .kop-bar {
            background: linear-gradient(120deg, #0f172a, #1d4ed8);
            color: #ffffff;
            padding: 1.8mm 2.5mm;
            display: flex;
            align-items: center;
            gap: 2mm;
            border-bottom: 0.6mm solid #facc15;
        }
        .kop-bar img.logo {
            width: 7.5mm;
            height: 7.5mm;
            object-fit: contain;
            background: #fff;
            border-radius: 1.2mm;
            padding: 0.4mm;
            flex-shrink: 0;
        }
        .kop-title { flex: 1; text-align: center; line-height: 1.15; }
        .kop-title .prov { font-size: 4.8pt; font-weight: 700; letter-spacing: 0.2px; text-transform: uppercase; opacity: 0.92; }
        .kop-title .sch { font-size: 6.8pt; font-weight: 800; text-transform: uppercase; letter-spacing: 0.3px; color: #fef08a; }
        .kop-title .addr { font-size: 4.3pt; opacity: 0.85; }

        /* Body Front */
        .front-body {
            flex: 1;
            display: flex;
            padding: 2mm 2.8mm 1mm;
            gap: 2.5mm;
            align-items: flex-start;
        }
        .photo-box {
            width: 17.5mm;
            height: 22.5mm;
            border-radius: 1.5mm;
            border: 0.4mm solid #cbd5e1;
            overflow: hidden;
            background: #ffffff;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .photo-box img { width: 100%; height: 100%; object-fit: cover; }
        .bio-box { flex: 1; font-size: 5.5pt; line-height: 1.32; }
        .badge-title {
            display: inline-block;
            background: #1d4ed8;
            color: #fff;
            font-size: 5pt;
            font-weight: 800;
            padding: 0.4mm 1.8mm;
            border-radius: 1mm;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin-bottom: 1mm;
        }
        .student-name {
            font-size: 7pt;
            font-weight: 800;
            color: #0f172a;
            text-transform: uppercase;
            margin-bottom: 0.8mm;
            line-height: 1.15;
        }
        table.bio-tbl { width: 100%; border-collapse: collapse; }
        table.bio-tbl td { padding: 0.15mm 0; vertical-align: top; font-size: 5.3pt; }
        table.bio-tbl td.lbl { width: 14mm; color: #475569; font-weight: 600; }
        table.bio-tbl td.sep { width: 1.5mm; }
        table.bio-tbl td.val { font-weight: 700; color: #0f172a; }

        /* Footer Front (Signature) */
        .front-footer {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            padding: 0 2.8mm 1.6mm;
            font-size: 4.6pt;
        }
        .valid-pill {
            background: #dcfce7;
            color: #166534;
            border: 0.2mm solid #86efac;
            padding: 0.5mm 1.5mm;
            border-radius: 1mm;
            font-weight: 700;
            font-size: 4.5pt;
        }
        .kepsek-sign { text-align: right; line-height: 1.2; }
        .kepsek-sign .nm { font-weight: 800; text-decoration: underline; color: #0f172a; font-size: 5pt; margin-top: 2.2mm; }

        /* Back Side */
        .back-header {
            background: #0f172a;
            color: #fff;
            padding: 1.5mm 3mm;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 5.5pt;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .back-body {
            flex: 1;
            display: flex;
            padding: 2mm 2.8mm;
            gap: 2.5mm;
            align-items: center;
        }
        .rules-box { flex: 1; font-size: 4.9pt; line-height: 1.38; color: #1e293b; }
        .rules-box ol { margin: 0; padding-left: 3.5mm; }
        .rules-box li { margin-bottom: 0.6mm; }
        .qr-box {
            width: 21mm;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: #fff;
            border: 0.3mm solid #cbd5e1;
            border-radius: 1.8mm;
            padding: 1.2mm;
            text-align: center;
        }
        .qr-box img { width: 16.5mm; height: 16.5mm; object-fit: contain; }
        .qr-box .serial { font-family: monospace; font-size: 4.5pt; font-weight: 700; color: #0f172a; margin-top: 0.6mm; }
        .back-footer {
            background: #1d4ed8;
            color: #fff;
            text-align: center;
            padding: 1mm 2mm;
            font-size: 4.5pt;
            font-weight: 600;
            letter-spacing: 0.2px;
        }

        @media print {
            @page { size: A4 portrait; margin: 8mm; }
            body { background: #fff; padding: 0; }
            .no-print { display: none !important; }
            .sheet { gap: 4mm; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <a href="{{ url('gtk/tata-usaha/kartu-pelajar') }}" class="btn btn-outline">&larr; Kembali ke Data Kartu Pelajar</a>
        <div style="font-size:12px;color:#374151;">
            Siap Cetak: <strong>{{ count($students) }} Kartu Pelajar CR80 (Depan &amp; Belakang Lipat)</strong>
        </div>
        <button type="button" onclick="window.print()" class="btn">Cetak Kartu Pelajar (CR80)</button>
    </div>

    @php
        $logoUrl = function_exists('school_logo') ? school_logo() : asset('uploads/images/logo.png');
        $bgDepanUrl = !empty($bgDepan) ? asset($bgDepan) : null;
        $bgBelakangUrl = !empty($bgBelakang) ? asset($bgBelakang) : null;
    @endphp

    <div class="sheet">
        @forelse($students as $s)
            @php
                $rawFoto = trim((string) ($s->foto ?? ''));
                $fotoRel = ($rawFoto !== '' && strtolower($rawFoto) !== 'default.png')
                    ? (str_contains($rawFoto, '/') ? ltrim($rawFoto, '/') : 'uploads/siswa/' . $rawFoto)
                    : null;
                $fotoPath = ($fotoRel && file_exists(public_path($fotoRel))) ? asset($fotoRel) : null;
                $serialNo = 'SISWA-' . date('Y') . '-' . str_pad((string)$s->id, 5, '0', STR_PAD_LEFT);
                $qrPayload = urlencode(($s->nisn ?: $serialNo) . ' | ' . $s->nama . ' | ' . ($school->nama_sekolah ?? 'SMAN Benlutu'));
                $qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=140x140&margin=1&data={$qrPayload}";
            @endphp
            <div class="card-pair">
                {{-- SISI DEPAN (85.6mm x 53.98mm) --}}
                <div class="cr80 cr80-front" @if($bgDepanUrl) style="background-image: linear-gradient(135deg, rgba(255,255,255,0.86), rgba(239,246,255,0.88)), url('{{ $bgDepanUrl }}');" @endif>
                    <div class="kop-bar">
                        <img src="{{ $logoUrl }}" alt="Logo" class="logo" onerror="this.style.display='none'">
                        <div class="kop-title">
                            <div class="prov">Pemerintah Provinsi Nusa Tenggara Timur</div>
                            <div class="prov">Dinas Pendidikan dan Kebudayaan</div>
                            <div class="sch">{{ $school->nama_sekolah ?? 'SMA NEGERI BENLUTU' }}</div>
                            <div class="addr">{{ $school->alamat ?? 'Kec. Batu Putih, Kab. Timor Tengah Selatan' }}</div>
                        </div>
                    </div>

                    <div class="front-body">
                        <div class="photo-box">
                            @if($fotoPath)
                                <img src="{{ $fotoPath }}" alt="{{ $s->nama }}" onerror="this.remove()">
                            @endif
                        </div>
                        <div class="bio-box">
                            <span class="badge-title">Kartu Identitas Pelajar</span>
                            <div class="student-name">{{ $s->nama }}</div>
                            <table class="bio-tbl">
                                <tr>
                                    <td class="lbl">NISN / NIPD</td>
                                    <td class="sep">:</td>
                                    <td class="val">{{ $s->nisn ?: '-' }} / {{ $s->nipd ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="lbl">TTL</td>
                                    <td class="sep">:</td>
                                    <td class="val">{{ $s->tempat_lahir ?: '-' }}, {{ $s->tanggal_lahir ? format_tanggal_indo($s->tanggal_lahir) : '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="lbl">Jenis Kelamin</td>
                                    <td class="sep">:</td>
                                    <td class="val">{{ $s->jk === 'L' ? 'Laki-laki' : 'Perempuan' }}</td>
                                </tr>
                                <tr>
                                    <td class="lbl">Kelas / Agama</td>
                                    <td class="sep">:</td>
                                    <td class="val">{{ $s->nama_kelas ?: '-' }} / {{ $s->agama ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="lbl">Alamat</td>
                                    <td class="sep">:</td>
                                    <td class="val">{{ \Illuminate\Support\Str::limit($s->alamat ?: ($s->kelurahan ?: 'Benlutu'), 36) }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <div class="front-footer">
                        <div>
                            <span class="valid-pill">BERLAKU SELAMA MENJADI SISWA AKTIF</span>
                        </div>
                        <div class="kepsek-sign">
                            <div>Benlutu, {{ format_tanggal_indo(now()) }}</div>
                            <div>Kepala Sekolah,</div>
                            <div class="nm">{{ $kepsek->nama ?? ($school->kepala_sekolah ?? 'Kepala Sekolah') }}</div>
                            <div>NIP. {{ $kepsek->nip ?? ($school->nip_kepala_sekolah ?? '-') }}</div>
                        </div>
                    </div>
                </div>

                <div class="fold-line" title="Garis Lipat Tengah"></div>

                {{-- SISI BELAKANG (85.6mm x 53.98mm) --}}
                <div class="cr80 cr80-back" @if($bgBelakangUrl) style="background-image: linear-gradient(135deg, rgba(248,250,252,0.9), rgba(238,242,255,0.9)), url('{{ $bgBelakangUrl }}');" @endif>
                    <div class="back-header">
                        <span>Ketentuan &amp; Tata Tertib Kartu Pelajar</span>
                        <span>{{ $serialNo }}</span>
                    </div>

                    <div class="back-body">
                        <div class="rules-box">
                            <ol>
                                <li>Kartu ini adalah identitas resmi peserta didik <strong>{{ $school->nama_sekolah ?? 'SMA Negeri Benlutu' }}</strong>.</li>
                                <li>Wajib dibawa setiap hari sekolah dan ditunjukkan saat layanan akademik, perpustakaan, atau ujian.</li>
                                <li>Dilarang memindahtangankan atau menyalahgunakan kartu ini kepada pihak lain.</li>
                                <li>Apabila kartu ini hilang atau rusak, segera melapor ke bagian Tata Usaha Sekolah.</li>
                                <li>Barangsiapa menemukan kartu ini mohon dikembalikan ke alamat sekolah tertera.</li>
                            </ol>
                        </div>
                        <div class="qr-box">
                            <img src="{{ $qrUrl }}" alt="QR {{ $s->nisn }}">
                            <div class="serial">{{ $s->nisn ?: $serialNo }}</div>
                        </div>
                    </div>

                    <div class="back-footer">
                        {{ strtoupper($school->nama_sekolah ?? 'SMA NEGERI BENLUTU') }} &bull; NPSN: {{ $school->npsn ?? '50300592' }}
                    </div>
                </div>
            </div>
        @empty
            <div style="background:#fff;padding:32px;border-radius:12px;text-align:center;">Tidak ada data siswa yang dipilih untuk dicetak.</div>
        @endforelse
    </div>
</body>
</html>
