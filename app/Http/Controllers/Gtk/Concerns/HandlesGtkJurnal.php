<?php

namespace App\Http\Controllers\Gtk\Concerns;

use App\Support\ExcelHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

trait HandlesGtkJurnal
{
    public function jurnal(Request $request)
    {
        if ($request->get('export') === 'pdf') {
            return $this->jurnalExportPdf($request);
        }
        if ($request->filled('ajax_students_gmid')) {
            return $this->getJurnalStudents($request, $request->get('ajax_students_gmid'));
        }

        $gtk = $this->resolveGtk($request);
        $activeYear = $this->activeYear();
        $gtkId = $gtk->id ?? 0;

        $bulan = (int) ($request->get('bulan') ?: now()->month);
        $tahun = (int) ($request->get('tahun') ?: now()->year);

        $jurnalQuery = DB::table('jurnal_mengajar')
            ->leftJoin('guru_mapel', 'guru_mapel.id', '=', 'jurnal_mengajar.guru_mapel_id')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id');

        $hasTpJoin = Schema::hasTable('tujuan_pembelajaran') && Schema::hasColumn('jurnal_mengajar', 'tujuan_pembelajaran_id');
        if ($hasTpJoin) {
            $jurnalQuery->leftJoin('tujuan_pembelajaran', 'tujuan_pembelajaran.id', '=', 'jurnal_mengajar.tujuan_pembelajaran_id');
        }

        $jurnal = $jurnalQuery
            ->where('jurnal_mengajar.gtk_id', $gtkId)
            ->whereMonth('jurnal_mengajar.tanggal', $bulan)
            ->whereYear('jurnal_mengajar.tanggal', $tahun)
            ->select(array_filter([
                'jurnal_mengajar.*',
                'mata_pelajaran.nama as nama_mapel',
                'kelas.nama as nama_kelas',
                $hasTpJoin ? 'tujuan_pembelajaran.kode_tp as tp_kode' : null,
                $hasTpJoin ? 'tujuan_pembelajaran.deskripsi as tp_deskripsi' : null,
            ]))
            ->orderBy('jurnal_mengajar.tanggal', 'desc')
            ->orderBy('jurnal_mengajar.id', 'desc')
            ->paginate(10)
            ->withQueryString();

        $formCtx = $this->buildJurnalFormContext($request, $gtk, $activeYear);

        return view('pages.gtk.jurnal', array_merge($formCtx, [
            'title' => 'Jurnal Mengajar / Harian',
            'gtk' => $gtk,
            'activeYear' => $activeYear,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'jurnal' => $jurnal,
        ]));
    }

    public function createJurnal(Request $request)
    {
        $gtk = $this->resolveGtk($request);
        $activeYear = $this->activeYear();
        $formCtx = $this->buildJurnalFormContext($request, $gtk, $activeYear);

        return view('pages.gtk.jurnal_form', array_merge($formCtx, [
            'title' => 'Isi Jurnal Mengajar / Harian',
            'gtk' => $gtk,
            'activeYear' => $activeYear,
            'editItem' => null,
        ]));
    }

    public function editJurnal(Request $request, $id)
    {
        $gtk = $this->resolveGtk($request);
        $activeYear = $this->activeYear();

        $editItem = DB::table('jurnal_mengajar')->where('id', $id)->first();
        if (!$editItem || ($gtk && !auth()->user()?->isAdmin() && (int) $editItem->gtk_id !== (int) $gtk->id)) {
            return redirect()->route('gtk.jurnal')->with('error', 'Data jurnal tidak ditemukan atau akses ditolak.');
        }

        $formCtx = $this->buildJurnalFormContext($request, $gtk, $activeYear);

        return view('pages.gtk.jurnal_form', array_merge($formCtx, [
            'title' => 'Edit Jurnal Mengajar / Harian',
            'gtk' => $gtk,
            'activeYear' => $activeYear,
            'editItem' => $editItem,
        ]));
    }

    private function buildJurnalFormContext(Request $request, ?object $gtk, ?object $activeYear): array
    {
        $gtkId = $gtk->id ?? 0;

        $guruMapel = DB::table('guru_mapel')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
            ->where('guru_mapel.gtk_id', $gtkId)
            ->when($activeYear, fn ($q) => $q->where('guru_mapel.tahun_ajaran_id', $activeYear->id))
            ->select('guru_mapel.id', 'guru_mapel.kelas_id', 'guru_mapel.mata_pelajaran_id', 'mata_pelajaran.nama as nama_mapel', 'kelas.nama as nama_kelas', 'kelas.tingkat')
            ->orderBy('kelas.nama')
            ->orderBy('mata_pelajaran.nama')
            ->get();

        $studentsByGuruMapel = [];
        $tpsByGuruMapel = [];
        $hasTpTable = Schema::hasTable('tujuan_pembelajaran');
        $semStr = strtolower(trim((string) ($activeYear->semester ?? '')));
        $semNum = str_contains($semStr, 'genap') || $semStr === '2' ? 2 : 1;
        $gradingSvc = $hasTpTable ? app(\App\Services\KurikulumMerdekaGradingService::class) : null;

        foreach ($guruMapel as $gm) {
            $studentsByGuruMapel[$gm->id] = $this->fetchFilteredStudentsForGuruMapel($gm);
            if ($hasTpTable && $gradingSvc && !empty($gm->mata_pelajaran_id)) {
                $tingkat = $gradingSvc->normalizeTingkat($gm->tingkat ?? $gm->nama_kelas ?? 10);
                $tpsByGuruMapel[$gm->id] = DB::table('tujuan_pembelajaran')
                    ->where('mata_pelajaran_id', $gm->mata_pelajaran_id)
                    ->where('tingkat', $tingkat)
                    ->where('semester', $semNum)
                    ->when($activeYear, fn ($q) => $q->where(fn ($sub) => $sub->where('tahun_ajaran_id', $activeYear->id)->orWhereNull('tahun_ajaran_id')))
                    ->where('is_active', true)
                    ->orderBy('urutan')
                    ->orderBy('id')
                    ->get(['id', 'kode_tp', 'deskripsi'])
                    ->map(fn ($t) => [
                        'id' => (int) $t->id,
                        'label' => ($t->kode_tp ?: ('TP#' . $t->id)) . ' — ' . Str::limit((string) $t->deskripsi, 75),
                    ])
                    ->values()
                    ->all();
            } else {
                $tpsByGuruMapel[$gm->id] = [];
            }
        }

        $dayMap = [
            'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu',
        ];
        $todayName = $dayMap[now()->format('l')] ?? 'Senin';

        $allJadwal = DB::table('jadwal_pelajaran')
            ->join('guru_mapel', 'guru_mapel.id', '=', 'jadwal_pelajaran.guru_mapel_id')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
            ->where('guru_mapel.gtk_id', $gtkId)
            ->when($activeYear, fn ($q) => $q->where('guru_mapel.tahun_ajaran_id', $activeYear->id))
            ->select('jadwal_pelajaran.*', 'mata_pelajaran.nama as nama_mapel', 'kelas.nama as nama_kelas')
            ->orderBy('jadwal_pelajaran.jam_mulai')
            ->get();

        $jadwalHariIni = $allJadwal->where('hari', $todayName)->values();

        $preselectedJadwal = null;
        if ($request->filled('jadwal_id')) {
            $preselectedJadwal = $allJadwal->firstWhere('id', (int) $request->get('jadwal_id'));
        }

        return [
            'guruMapel' => $guruMapel,
            'studentsByGuruMapel' => $studentsByGuruMapel,
            'tpsByGuruMapel' => $tpsByGuruMapel,
            'jadwalHariIni' => $jadwalHariIni,
            'allJadwal' => $allJadwal,
            'preselectedJadwal' => $preselectedJadwal,
        ];
    }

    public function getJurnalStudents(Request $request, $guruMapelId)
    {
        $gtk = $this->resolveGtk($request);
        $gm = DB::table('guru_mapel')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
            ->where('guru_mapel.id', $guruMapelId)
            ->when($gtk && !auth()->user()?->isAdmin(), fn ($q) => $q->where('guru_mapel.gtk_id', $gtk->id))
            ->select('guru_mapel.*', 'mata_pelajaran.nama as nama_mapel', 'kelas.nama as nama_kelas')
            ->first();

        if (!$gm) {
            return response()->json([]);
        }

        return response()->json($this->fetchFilteredStudentsForGuruMapel($gm));
    }

    public function storeJurnal(Request $request)
    {
        if ($request->filled('update_id')) {
            return $this->updateJurnal($request, $request->input('update_id'));
        }

        $gtk = $this->resolveGtk($request);
        $modeInput = strtolower(trim((string) $request->input('mode', '')));
        $tempatKegiatan = trim((string) ($request->input('tempat_kegiatan') ?: ($modeInput === 'umum' ? 'Ruang Tata Usaha' : 'Di Dalam Kelas')));
        $standardLocations = ['Di Dalam Kelas', 'Lab Komputer', 'Lab IPA', 'Perpustakaan'];
        $isKbm = $modeInput !== 'umum' && in_array($tempatKegiatan, $standardLocations, true);

        $v = $request->validate([
            'guru_mapel_id' => $isKbm ? 'required|integer' : 'nullable|integer',
            'tujuan_pembelajaran_id' => 'nullable|integer',
            'tanggal' => 'required|date',
            'jam_mulai' => 'nullable|string|max:20',
            'jam_selesai' => 'nullable|string|max:20',
            'tempat_kegiatan' => 'required|string|max:150',
            'materi' => 'required|string',
            'metode' => $isKbm ? 'required|string|max:150' : 'nullable|string|max:150',
            'catatan' => 'nullable|string',
            'foto_kegiatan' => 'nullable|image|max:4096',
            'kehadiran' => 'nullable|array',
        ]);

        $namaFoto = null;
        if ($request->hasFile('foto_kegiatan') && $request->file('foto_kegiatan')->isValid()) {
            $dir = public_path('uploads/jurnal');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $namaFoto = time() . '_' . Str::random(8) . '.' . $request->file('foto_kegiatan')->getClientOriginalExtension();
            $request->file('foto_kegiatan')->move($dir, $namaFoto);
        }

        $kehadiran = $isKbm ? $request->input('kehadiran', []) : [];
        $tpId = ($isKbm && !empty($v['tujuan_pembelajaran_id'])) ? (int) $v['tujuan_pembelajaran_id'] : null;

        $insertData = [
            'gtk_id' => $gtk->id ?? null,
            'guru_mapel_id' => ($isKbm && !empty($v['guru_mapel_id'])) ? $v['guru_mapel_id'] : null,
            'tanggal' => $v['tanggal'],
            'jam_mulai' => $v['jam_mulai'] ?? null,
            'jam_selesai' => $v['jam_selesai'] ?? null,
            'tempat_kegiatan' => $v['tempat_kegiatan'],
            'materi' => $v['materi'],
            'metode' => $v['metode'] ?? null,
            'catatan' => $v['catatan'] ?? null,
            'foto_kegiatan' => $namaFoto,
            'kehadiran_json' => json_encode(is_array($kehadiran) ? $kehadiran : []),
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('jurnal_mengajar', 'tujuan_pembelajaran_id')) {
            $insertData['tujuan_pembelajaran_id'] = $tpId;
        }

        $jurnalId = DB::table('jurnal_mengajar')->insertGetId($insertData);

        $this->logGtkActivity('tambah_jurnal', 'Menambah jurnal ' . ($isKbm ? 'mengajar' : 'harian') . ': ' . Str::limit($v['materi'], 60));

        if ($isKbm && !empty($v['guru_mapel_id']) && $request->boolean('lanjut_asesmen')) {
            return redirect()->route('gtk.erapor.index', array_filter([
                'guru_mapel_id' => (int) $v['guru_mapel_id'],
                'tab' => 'nilai',
                'jurnal_id' => $jurnalId,
                'tanggal' => $v['tanggal'],
                'tp_id' => $tpId,
            ]))->with('success', 'Jurnal mengajar & kehadiran siswa tersimpan. Silakan lanjutkan input nilai asesmen pertemuan ini.');
        }

        return redirect()->route('gtk.jurnal')->with('success', $isKbm ? 'Jurnal mengajar & kehadiran siswa berhasil disimpan.' : 'Jurnal harian berhasil disimpan.');
    }

    public function updateJurnal(Request $request, $id)
    {
        $gtk = $this->resolveGtk($request);
        $jurnal = DB::table('jurnal_mengajar')->where('id', $id)->first();

        if (!$jurnal || ($gtk && !auth()->user()?->isAdmin() && (int) $jurnal->gtk_id !== (int) $gtk->id)) {
            return redirect()->back()->with('error', 'Data jurnal tidak ditemukan atau akses ditolak.');
        }

        $modeInput = strtolower(trim((string) $request->input('mode', '')));
        $tempatKegiatan = trim((string) ($request->input('tempat_kegiatan') ?: ($modeInput === 'umum' ? 'Ruang Tata Usaha' : 'Di Dalam Kelas')));
        $standardLocations = ['Di Dalam Kelas', 'Lab Komputer', 'Lab IPA', 'Perpustakaan'];
        $isKbm = $modeInput !== 'umum' && in_array($tempatKegiatan, $standardLocations, true);

        $v = $request->validate([
            'guru_mapel_id' => $isKbm ? 'required|integer' : 'nullable|integer',
            'tujuan_pembelajaran_id' => 'nullable|integer',
            'tanggal' => 'required|date',
            'jam_mulai' => 'nullable|string|max:20',
            'jam_selesai' => 'nullable|string|max:20',
            'tempat_kegiatan' => 'required|string|max:150',
            'materi' => 'required|string',
            'metode' => $isKbm ? 'required|string|max:150' : 'nullable|string|max:150',
            'catatan' => 'nullable|string',
            'foto_kegiatan' => 'nullable|image|max:4096',
            'kehadiran' => 'nullable|array',
        ]);

        $tpId = ($isKbm && !empty($v['tujuan_pembelajaran_id'])) ? (int) $v['tujuan_pembelajaran_id'] : null;

        $update = [
            'guru_mapel_id' => ($isKbm && !empty($v['guru_mapel_id'])) ? $v['guru_mapel_id'] : null,
            'tanggal' => $v['tanggal'],
            'jam_mulai' => $v['jam_mulai'] ?? null,
            'jam_selesai' => $v['jam_selesai'] ?? null,
            'tempat_kegiatan' => $v['tempat_kegiatan'],
            'materi' => $v['materi'],
            'metode' => $v['metode'] ?? null,
            'catatan' => $v['catatan'] ?? null,
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('jurnal_mengajar', 'tujuan_pembelajaran_id')) {
            $update['tujuan_pembelajaran_id'] = $tpId;
        }

        if ($request->has('kehadiran')) {
            $update['kehadiran_json'] = json_encode($request->input('kehadiran', []));
        }

        if ($request->hasFile('foto_kegiatan') && $request->file('foto_kegiatan')->isValid()) {
            $dir = public_path('uploads/jurnal');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $namaFoto = time() . '_' . Str::random(8) . '.' . $request->file('foto_kegiatan')->getClientOriginalExtension();
            $request->file('foto_kegiatan')->move($dir, $namaFoto);
            $update['foto_kegiatan'] = $namaFoto;
        }

        DB::table('jurnal_mengajar')->where('id', $id)->update($update);
        $this->logGtkActivity('update_jurnal', 'Memperbarui jurnal mengajar tanggal ' . $v['tanggal']);

        if ($isKbm && !empty($v['guru_mapel_id']) && $request->boolean('lanjut_asesmen')) {
            return redirect()->route('gtk.erapor.index', array_filter([
                'guru_mapel_id' => (int) $v['guru_mapel_id'],
                'tab' => 'nilai',
                'jurnal_id' => (int) $id,
                'tanggal' => $v['tanggal'],
                'tp_id' => $tpId,
            ]))->with('success', 'Jurnal mengajar diperbarui. Silakan lanjutkan input nilai asesmen pertemuan ini.');
        }

        return redirect()->route('gtk.jurnal')->with('success', 'Jurnal mengajar berhasil diperbarui.');
    }

    public function deleteJurnal(Request $request, $id)
    {
        $gtk = $this->resolveGtk($request);
        $jurnal = DB::table('jurnal_mengajar')->where('id', $id)->first();

        if (!$jurnal || ($gtk && !auth()->user()?->isAdmin() && (int) $jurnal->gtk_id !== (int) $gtk->id)) {
            return redirect()->back()->with('error', 'Data jurnal tidak ditemukan atau akses ditolak.');
        }

        DB::table('jurnal_mengajar')->where('id', $id)->delete();
        $this->logGtkActivity('delete_jurnal', 'Menghapus jurnal mengajar tanggal ' . ($jurnal->tanggal ?? ''));

        return redirect()->back()->with('success', 'Jurnal mengajar berhasil dihapus.');
    }

    public function jurnalExportPdf(Request $request)
    {
        $gtk = $this->resolveGtk($request);
        $gtkId = $gtk->id ?? 0;
        $bulan = (int) ($request->get('bulan') ?: now()->month);
        $tahun = (int) ($request->get('tahun') ?: now()->year);

        $jurnals = DB::table('jurnal_mengajar')
            ->leftJoin('guru_mapel', 'guru_mapel.id', '=', 'jurnal_mengajar.guru_mapel_id')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
            ->where('jurnal_mengajar.gtk_id', $gtkId)
            ->whereMonth('jurnal_mengajar.tanggal', $bulan)
            ->whereYear('jurnal_mengajar.tanggal', $tahun)
            ->select('jurnal_mengajar.*', 'mata_pelajaran.nama as nama_mapel', 'kelas.nama as nama_kelas')
            ->orderBy('jurnal_mengajar.tanggal', 'asc')
            ->orderBy('jurnal_mengajar.jam_mulai', 'asc')
            ->get();

        $absentIds = [];
        foreach ($jurnals as $j) {
            $kh = json_decode($j->kehadiran_json ?? '{}', true) ?: [];
            foreach ($kh as $sid => $st) {
                if ($st !== 'H') {
                    $absentIds[] = (int) $sid;
                }
            }
        }

        $studentNames = !empty($absentIds)
            ? DB::table('siswa')->whereIn('id', array_unique($absentIds))->pluck('nama', 'id')->toArray()
            : [];

        $school = DB::table('school_identity')->first();
        $bulanNama = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return view('pages.gtk.jurnal_print', [
            'title' => 'Laporan Jurnal Mengajar — ' . ($bulanNama[$bulan] ?? $bulan) . ' ' . $tahun,
            'gtk' => $gtk,
            'school' => $school,
            'jurnals' => $jurnals,
            'studentNames' => $studentNames,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'periodeLabel' => ($bulanNama[$bulan] ?? $bulan) . ' ' . $tahun,
        ]);
    }

    public function jurnalExportExcel(Request $request)
    {
        $gtk = $this->resolveGtk($request);
        $gtkId = $gtk->id ?? 0;
        $bulan = (int) ($request->get('bulan') ?: now()->month);
        $tahun = (int) ($request->get('tahun') ?: now()->year);

        $rows = DB::table('jurnal_mengajar')
            ->leftJoin('guru_mapel', 'guru_mapel.id', '=', 'jurnal_mengajar.guru_mapel_id')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
            ->where('jurnal_mengajar.gtk_id', $gtkId)
            ->whereMonth('jurnal_mengajar.tanggal', $bulan)
            ->whereYear('jurnal_mengajar.tanggal', $tahun)
            ->select('jurnal_mengajar.*', 'mata_pelajaran.nama as nama_mapel', 'kelas.nama as nama_kelas')
            ->orderBy('jurnal_mengajar.tanggal', 'asc')
            ->orderBy('jurnal_mengajar.jam_mulai', 'asc')
            ->get();

        $absentIds = [];
        foreach ($rows as $r) {
            $kh = json_decode($r->kehadiran_json ?? '{}', true) ?: [];
            foreach ($kh as $sid => $st) {
                if ($st !== 'H') {
                    $absentIds[] = (int) $sid;
                }
            }
        }
        $studentNames = !empty($absentIds)
            ? DB::table('siswa')->whereIn('id', array_unique($absentIds))->pluck('nama', 'id')->toArray()
            : [];

        $data = $rows->map(function ($r, $idx) use ($studentNames) {
            $kh = json_decode($r->kehadiran_json ?? '{}', true) ?: [];
            $hCount = 0;
            $absentList = [];
            foreach ($kh as $sid => $st) {
                if ($st === 'H') {
                    $hCount++;
                } else {
                    $absentList[] = ($studentNames[$sid] ?? 'Siswa #' . $sid) . " ({$st})";
                }
            }
            $khSummary = count($kh) > 0
                ? ($hCount . ' Hadir' . (!empty($absentList) ? ' | Absen: ' . implode(', ', $absentList) : ''))
                : '-';

            $jam = ($r->jam_mulai || $r->jam_selesai)
                ? (substr((string) $r->jam_mulai, 0, 5) . ' - ' . substr((string) $r->jam_selesai, 0, 5))
                : '-';

            return [
                $idx + 1,
                format_tanggal_indo($r->tanggal),
                $jam,
                $r->tempat_kegiatan ?: 'Di Dalam Kelas',
                $r->nama_kelas ?: '-',
                $r->nama_mapel ?: 'Kegiatan Umum / Dinas',
                $r->materi ?: '-',
                $r->metode ?: '-',
                $khSummary,
                $r->catatan ?: '-',
            ];
        })->all();

        $bulanFormatted = sprintf('%04d-%02d', $tahun, $bulan);

        return ExcelHelper::download(
            'jurnal_mengajar_' . Str::slug($gtk->nama ?? 'gtk') . '_' . $bulanFormatted . '.xlsx',
            ['No', 'Tanggal', 'Jam', 'Tempat', 'Kelas', 'Mata Pelajaran', 'Materi', 'Metode', 'Kehadiran Siswa', 'Catatan'],
            $data,
            'Jurnal Mengajar',
            'Jurnal Mengajar GTK (' . ($gtk->nama ?? '-') . ') — ' . format_bulan_tahun_indo($bulanFormatted)
        );
    }

    private function fetchFilteredStudentsForGuruMapel(object $gm): array
    {
        $query = DB::table('siswa')
            ->where('id_kelas', $gm->kelas_id ?? 0)
            ->where('status', 'Aktif');

        $subjectName = mb_strtolower((string) ($gm->nama_mapel ?? ''));
        if (str_contains($subjectName, 'islam') || str_contains($subjectName, 'pai')) {
            $query->where('agama', 'like', '%Islam%');
        } elseif (str_contains($subjectName, 'katolik') || str_contains($subjectName, 'katholik')) {
            $query->where(fn ($q) => $q->where('agama', 'like', '%Katolik%')->orWhere('agama', 'like', '%Katholik%'));
        } elseif (str_contains($subjectName, 'kristen') || str_contains($subjectName, 'protestan')) {
            $query->where('agama', 'like', '%Kristen%');
        } elseif (str_contains($subjectName, 'hindu')) {
            $query->where('agama', 'like', '%Hindu%');
        } elseif (str_contains($subjectName, 'buddha') || str_contains($subjectName, 'budha')) {
            $query->where('agama', 'like', '%Buddha%');
        } elseif (str_contains($subjectName, 'khonghucu') || str_contains($subjectName, 'konghucu')) {
            $query->where('agama', 'like', '%Khonghucu%');
        }

        return $query->orderBy('nama', 'asc')
            ->get(['id', 'nama', 'nisn', 'agama', 'jk'])
            ->all();
    }
}
