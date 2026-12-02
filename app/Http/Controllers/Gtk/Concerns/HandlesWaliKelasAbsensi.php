<?php

namespace App\Http\Controllers\Gtk\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

trait HandlesWaliKelasAbsensi
{
    public function absensi(Request $request)
    {
        $kelas = $this->resolveWaliKelas($request);
        $tanggal = $request->get('tanggal', now()->toDateString());
        $students = $kelas
            ? DB::table('siswa')->where('id_kelas', $kelas->id)->where('status', 'Aktif')->orderBy('nama')->get()
            : collect();

        $studentIds = $students->pluck('id');
        $existing = DB::table('absensi')
            ->whereIn('id_siswa', $studentIds)
            ->where('tanggal', $tanggal)
            ->pluck('status', 'id_siswa')
            ->toArray();

        $pendingLogs = $studentIds->isNotEmpty()
            ? DB::table('absensi')
                ->join('siswa', 'siswa.id', '=', 'absensi.id_siswa')
                ->whereIn('absensi.id_siswa', $studentIds)
                ->where('absensi.status_konfirmasi', 'Pending')
                ->select('absensi.*', 'siswa.nama as nama_siswa', 'siswa.nisn')
                ->orderBy('absensi.tanggal', 'desc')
                ->orderBy('absensi.id', 'desc')
                ->get()
            : collect();

        return view('pages.gtk.wali_kelas.absensi', [
            'title' => 'Manajemen Absensi Siswa',
            'kelas' => $kelas,
            'tanggal' => $tanggal,
            'students' => $students,
            'existing' => $existing,
            'pendingLogs' => $pendingLogs,
        ]);
    }

    public function confirmAbsensi($id)
    {
        DB::table('absensi')->where('id', $id)->update([
            'status_konfirmasi' => 'Disetujui',
            'konfirmasi_oleh' => auth()->user()->name ?? 'Wali Kelas',
            'konfirmasi_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Laporan izin/sakit siswa berhasil disetujui.');
    }

    public function rejectAbsensi($id)
    {
        DB::table('absensi')->where('id', $id)->update([
            'status_konfirmasi' => 'Ditolak',
            'konfirmasi_oleh' => auth()->user()->name ?? 'Wali Kelas',
            'konfirmasi_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Laporan izin/sakit siswa ditolak.');
    }

    public function submitAbsensi(Request $request)
    {
        $tanggal = $request->input('tanggal', now()->toDateString());
        $statuses = $request->input('status', []);
        $saved = 0;

        foreach ($statuses as $siswaId => $st) {
            if (!$st) {
                continue;
            }
            DB::table('absensi')->updateOrInsert(
                ['id_siswa' => (int) $siswaId, 'tanggal' => $tanggal, 'jenis' => 'Masuk'],
                [
                    'user_id' => auth()->id(),
                    'jam' => now()->format('H:i:s'),
                    'status' => $st,
                    'latitude' => '0',
                    'longitude' => '0',
                    'jarak' => 0,
                    'foto' => '',
                    'status_konfirmasi' => 'Disetujui',
                    'konfirmasi_oleh' => auth()->user()->name ?? 'Wali Kelas',
                    'konfirmasi_at' => now(),
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
            $saved++;
        }

        return redirect()->back()->with('success', "Absensi kolektif untuk {$saved} siswa berhasil disimpan.");
    }

    private function buildDailyIntegratedMonitoring($kelas, string $tanggal): array
    {
        $students = $kelas
            ? DB::table('siswa')->where('id_kelas', $kelas->id)->where('status', 'Aktif')->orderBy('nama')->get()
            : collect();

        $studentIds = $students->pluck('id')->all();
        if (empty($studentIds)) {
            return ['students' => $students, 'jurnals' => collect(), 'rekap' => []];
        }

        $gateLogs = DB::table('absensi')
            ->where('tanggal', $tanggal)
            ->whereIn('id_siswa', $studentIds)
            ->get();

        $gateData = [];
        foreach ($gateLogs as $log) {
            $jenis = $log->jenis ?: 'Masuk';
            $gateData[$log->id_siswa][$jenis] = $log;
        }

        $jurnals = collect();
        if (Schema::hasTable('jurnal_mengajar') && Schema::hasTable('guru_mapel')) {
            $jurnals = DB::table('jurnal_mengajar')
                ->join('guru_mapel', 'guru_mapel.id', '=', 'jurnal_mengajar.guru_mapel_id')
                ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
                ->leftJoin('gtk', 'gtk.id', '=', 'jurnal_mengajar.gtk_id')
                ->where('guru_mapel.kelas_id', $kelas->id)
                ->where('jurnal_mengajar.tanggal', $tanggal)
                ->select('jurnal_mengajar.*', 'mata_pelajaran.nama as nama_mapel', 'gtk.nama as nama_guru')
                ->orderBy('jurnal_mengajar.jam_mulai')
                ->get();
        }

        $journalData = [];
        foreach ($jurnals as $jurnal) {
            $kehadiran = json_decode((string) ($jurnal->kehadiran_json ?? '{}'), true) ?: [];
            foreach ($studentIds as $sid) {
                $journalData[$sid][] = [
                    'mapel' => $jurnal->nama_mapel ?? '-',
                    'guru' => $jurnal->nama_guru ?? '-',
                    'jam' => trim(($jurnal->jam_mulai ?? '') . '-' . ($jurnal->jam_selesai ?? ''), '-'),
                    'status' => $kehadiran[$sid] ?? ($kehadiran[(string) $sid] ?? '-'),
                    'jurnal_id' => $jurnal->id,
                ];
            }
        }

        $rekap = [];
        foreach ($students as $student) {
            $sid = $student->id;
            $masuk = $gateData[$sid]['Masuk'] ?? null;
            $pulang = $gateData[$sid]['Pulang'] ?? null;
            $journals = $journalData[$sid] ?? [];

            $hCount = 0;
            $sCount = 0;
            $iCount = 0;
            $aCount = 0;
            $totalJurnals = count($journals);

            foreach ($journals as $j) {
                $st = strtoupper((string) $j['status']);
                if ($st === 'H' || $st === 'HADIR') {
                    $hCount++;
                } elseif ($st === 'S' || $st === 'SAKIT') {
                    $sCount++;
                } elseif ($st === 'I' || $st === 'IZIN') {
                    $iCount++;
                } elseif ($st === 'A' || $st === 'ALPA' || $st === 'ALPHA') {
                    $aCount++;
                }
            }

            $statusAkhir = '-';
            $notes = [];
            $masukStatus = strtolower((string) ($masuk->status ?? ''));

            if ($masuk && in_array($masukStatus, ['hadir', 'tepat waktu', 'terlambat'], true)) {
                if ($totalJurnals > 0 && $aCount === $totalJurnals) {
                    $statusAkhir = 'Bolos';
                    $notes[] = 'Check-in tapi tidak masuk kelas';
                } elseif ($aCount > 0) {
                    $statusAkhir = 'Hadir (Parsial)';
                    $notes[] = "{$aCount} Mapel Alpa";
                } else {
                    $statusAkhir = $pulang ? 'Hadir Penuh' : 'Hadir (Belum Pulang)';
                    if ($masukStatus === 'terlambat') {
                        $notes[] = 'Terlambat';
                    }
                }
            } elseif ($masuk && str_contains($masukStatus, 'sakit')) {
                $statusAkhir = 'Sakit';
            } elseif ($masuk && str_contains($masukStatus, 'izin')) {
                $statusAkhir = 'Izin';
            } else {
                if ($hCount > 0) {
                    $statusAkhir = 'Lupa Check-in';
                    $notes[] = "Hadir di {$hCount} Mapel";
                } elseif ($totalJurnals > 0 && $sCount === $totalJurnals) {
                    $statusAkhir = 'Sakit';
                } elseif ($totalJurnals > 0 && $iCount === $totalJurnals) {
                    $statusAkhir = 'Izin';
                } else {
                    $statusAkhir = 'Alpa';
                }
            }

            $rekap[] = [
                'student' => $student,
                'masuk' => $masuk,
                'pulang' => $pulang,
                'journals' => $journals,
                'status_akhir' => $statusAkhir,
                'notes' => implode(', ', $notes),
            ];
        }

        return ['students' => $students, 'jurnals' => $jurnals, 'rekap' => $rekap];
    }

    public function rekapHarian(Request $request)
    {
        $kelas = $this->resolveWaliKelas($request);
        $mode = $request->get('mode', $request->filled('bulan') && !$request->filled('tanggal') ? 'bulanan' : 'harian');
        $tanggal = $request->get('tanggal', now()->toDateString());
        $bulan = $request->get('bulan', now()->format('Y-m'));

        $daily = $this->buildDailyIntegratedMonitoring($kelas, $tanggal);
        $students = $daily['students'];

        $raw = DB::table('absensi')
            ->whereIn('id_siswa', $students->pluck('id'))
            ->where('tanggal', 'like', $bulan . '%')
            ->get();

        $summary = [];
        foreach ($raw as $r) {
            $st = strtolower($r->status ?? '');
            $key = str_contains($st, 'sakit') ? 'S' : (str_contains($st, 'izin') ? 'I' : (str_contains($st, 'alpa') || str_contains($st, 'alpha') ? 'A' : 'H'));
            $summary[$r->id_siswa][$key] = ($summary[$r->id_siswa][$key] ?? 0) + 1;
        }

        return view('pages.gtk.wali_kelas.rekap_harian', [
            'title' => 'Monitoring & Rekap Absensi Harian',
            'kelas' => $kelas,
            'mode' => $mode,
            'tanggal' => $tanggal,
            'bulan' => $bulan,
            'students' => $students,
            'jurnals' => $daily['jurnals'],
            'rekap' => $daily['rekap'],
            'summary' => $summary,
        ]);
    }

    public function printRekapHarian(Request $request)
    {
        $kelas = $this->resolveWaliKelas($request);
        $mode = $request->get('mode', $request->filled('tanggal') ? 'harian' : 'bulanan');

        if ($mode === 'harian') {
            $tanggal = $request->get('tanggal', now()->toDateString());
            $daily = $this->buildDailyIntegratedMonitoring($kelas, $tanggal);
            $rows = collect($daily['rekap'])->map(function ($r) {
                $obj = [
                    'nama' => $r['student']->nama,
                    'nisn' => $r['student']->nisn ?: '-',
                    'masuk' => $r['masuk'] ? substr((string) ($r['masuk']->jam ?? '-'), 0, 5) : '-',
                    'pulang' => $r['pulang'] ? substr((string) ($r['pulang']->jam ?? '-'), 0, 5) : '-',
                    'status_akhir' => $r['status_akhir'],
                    'notes' => $r['notes'] ?: '-',
                ];
                foreach ($r['journals'] as $idx => $j) {
                    $obj['j_' . $idx] = $j['status'];
                }
                return (object) $obj;
            });

            $columns = [
                ['key' => 'nama', 'label' => 'Nama Siswa'],
                ['key' => 'nisn', 'label' => 'NISN'],
                ['key' => 'masuk', 'label' => 'Masuk', 'align' => 'text-center'],
            ];
            foreach ($daily['jurnals'] as $idx => $j) {
                $columns[] = [
                    'key' => 'j_' . $idx,
                    'label' => Str::limit((string) ($j->nama_mapel ?? 'Mapel'), 10, ''),
                    'align' => 'text-center',
                ];
            }
            $columns[] = ['key' => 'pulang', 'label' => 'Pulang', 'align' => 'text-center'];
            $columns[] = ['key' => 'status_akhir', 'label' => 'Status', 'align' => 'text-center'];
            $columns[] = ['key' => 'notes', 'label' => 'Catatan'];

            return view('pages.shared.print_report', [
                'title' => 'Monitoring Harian Terintegrasi — Kelas ' . ($kelas->nama ?? '-'),
                'subtitle' => 'Tanggal: ' . format_tanggal_indo($tanggal),
                'rows' => $rows,
                'columns' => $columns,
            ]);
        }

        $bulan = $request->get('bulan', now()->format('Y-m'));
        $students = $kelas
            ? DB::table('siswa')->where('id_kelas', $kelas->id)->where('status', 'Aktif')->orderBy('nama')->get()
            : collect();

        $raw = DB::table('absensi')
            ->whereIn('id_siswa', $students->pluck('id'))
            ->where('tanggal', 'like', $bulan . '%')
            ->get();

        $summary = [];
        foreach ($raw as $r) {
            $st = strtolower($r->status ?? '');
            $key = str_contains($st, 'sakit') ? 'S' : (str_contains($st, 'izin') ? 'I' : (str_contains($st, 'alpa') || str_contains($st, 'alpha') ? 'A' : 'H'));
            $summary[$r->id_siswa][$key] = ($summary[$r->id_siswa][$key] ?? 0) + 1;
        }

        $rows = $students->map(function ($s) use ($summary) {
            $h = (int) ($summary[$s->id]['H'] ?? 0);
            $sk = (int) ($summary[$s->id]['S'] ?? 0);
            $iz = (int) ($summary[$s->id]['I'] ?? 0);
            $al = (int) ($summary[$s->id]['A'] ?? 0);
            return (object) [
                'nama' => $s->nama,
                'nisn' => $s->nisn ?: '-',
                'hadir' => $h,
                'sakit' => $sk,
                'izin' => $iz,
                'alpa' => $al,
                'total' => $h + $sk + $iz + $al,
            ];
        });

        return view('pages.shared.print_report', [
            'title' => 'Rekap Absensi Kelas ' . ($kelas->nama ?? '-'),
            'subtitle' => 'Periode: ' . format_bulan_tahun_indo($bulan),
            'rows' => $rows,
            'columns' => [
                ['key' => 'nama', 'label' => 'Nama Siswa'],
                ['key' => 'nisn', 'label' => 'NISN'],
                ['key' => 'hadir', 'label' => 'Hadir', 'align' => 'text-center'],
                ['key' => 'sakit', 'label' => 'Sakit', 'align' => 'text-center'],
                ['key' => 'izin', 'label' => 'Izin', 'align' => 'text-center'],
                ['key' => 'alpa', 'label' => 'Alpa', 'align' => 'text-center'],
                ['key' => 'total', 'label' => 'Total', 'align' => 'text-center'],
            ],
        ]);
    }

    public function exportRekapHarianExcel(Request $request)
    {
        $kelas = $this->resolveWaliKelas($request);
        $mode = $request->get('mode', $request->filled('tanggal') ? 'harian' : 'bulanan');

        if ($mode === 'harian') {
            $tanggal = $request->get('tanggal', now()->toDateString());
            $daily = $this->buildDailyIntegratedMonitoring($kelas, $tanggal);

            $headers = ['No', 'Nama Siswa', 'NISN', 'Masuk'];
            foreach ($daily['jurnals'] as $j) {
                $headers[] = Str::limit((string) ($j->nama_mapel ?? 'Mapel'), 14, '');
            }
            $headers[] = 'Pulang';
            $headers[] = 'Status Akhir';
            $headers[] = 'Catatan';

            $data = [];
            foreach ($daily['rekap'] as $i => $r) {
                $row = [
                    $i + 1,
                    $r['student']->nama,
                    (string) ($r['student']->nisn ?: '-'),
                    $r['masuk'] ? substr((string) ($r['masuk']->jam ?? '-'), 0, 5) : '-',
                ];
                foreach ($r['journals'] as $j) {
                    $row[] = $j['status'];
                }
                $row[] = $r['pulang'] ? substr((string) ($r['pulang']->jam ?? '-'), 0, 5) : '-';
                $row[] = $r['status_akhir'];
                $row[] = $r['notes'] ?: '-';
                $data[] = $row;
            }

            return \App\Support\ExcelHelper::download(
                'monitoring_harian_' . ($kelas->nama ?? 'kelas') . '_' . $tanggal . '.xlsx',
                $headers,
                $data,
                'Monitoring Harian',
                'Monitoring Harian Kelas ' . ($kelas->nama ?? '-') . ' — ' . format_tanggal_indo($tanggal)
            );
        }

        $bulan = $request->get('bulan', now()->format('Y-m'));
        $students = $kelas
            ? DB::table('siswa')->where('id_kelas', $kelas->id)->where('status', 'Aktif')->orderBy('nama')->get()
            : collect();

        $raw = DB::table('absensi')
            ->whereIn('id_siswa', $students->pluck('id'))
            ->where('tanggal', 'like', $bulan . '%')
            ->get();

        $summary = [];
        foreach ($raw as $r) {
            $st = strtolower($r->status ?? '');
            $key = str_contains($st, 'sakit') ? 'S' : (str_contains($st, 'izin') ? 'I' : (str_contains($st, 'alpa') || str_contains($st, 'alpha') ? 'A' : 'H'));
            $summary[$r->id_siswa][$key] = ($summary[$r->id_siswa][$key] ?? 0) + 1;
        }

        $data = [];
        foreach ($students as $i => $s) {
            $data[] = [
                $i + 1,
                $s->nama,
                (int) ($summary[$s->id]['H'] ?? 0),
                (int) ($summary[$s->id]['S'] ?? 0),
                (int) ($summary[$s->id]['I'] ?? 0),
                (int) ($summary[$s->id]['A'] ?? 0),
            ];
        }

        return \App\Support\ExcelHelper::download(
            'rekap_absensi_' . $bulan . '.xlsx',
            ['No', 'Nama Siswa', 'Hadir', 'Sakit', 'Izin', 'Alpa'],
            $data,
            'Rekap Absensi',
            'Rekap Absensi Kelas ' . ($kelas->nama ?? '-') . ' — ' . format_bulan_tahun_indo($bulan)
        );
    }
}
