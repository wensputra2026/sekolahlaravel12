<?php

namespace App\Http\Controllers\Gtk\Concerns;

use App\Support\ExcelHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

trait HandlesGtkAsesmen
{
    public function asesmen(Request $request)
    {
        if ($request->boolean('download_template')) {
            return $this->downloadTemplateAsesmen($request);
        }

        // Unified into the Kurikulum Merdeka Penilaian & Ekspor e-Rapor workspace (all penilaian_siswa data stays intact)
        return redirect()->route('gtk.erapor.index', array_filter([
            'guru_mapel_id' => $request->query('guru_mapel_id'),
            'tab' => 'nilai',
        ]));
    }

    public function asesmenLegacy(Request $request)
    {
        if ($request->boolean('download_template')) {
            return $this->downloadTemplateAsesmen($request);
        }

        $gtk = $this->resolveGtk($request);
        $activeYear = $this->activeYear();
        $gtkId = $gtk->id ?? 0;

        // Strictly scope guruMapel to $gtkId and active year!
        $guruMapel = DB::table('guru_mapel')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
            ->where('guru_mapel.gtk_id', $gtkId)
            ->when($activeYear, fn ($q) => $q->where('guru_mapel.tahun_ajaran_id', $activeYear->id))
            ->select(
                'guru_mapel.id',
                'guru_mapel.kelas_id',
                'guru_mapel.mata_pelajaran_id',
                'guru_mapel.kkm',
                'mata_pelajaran.nama as nama_mapel',
                'kelas.nama as nama_kelas',
                'kelas.tingkat'
            )
            ->orderBy('kelas.nama')
            ->orderBy('mata_pelajaran.nama')
            ->get();

        $selectedMapel = $request->get('guru_mapel_id');
        $selectedJenis = $request->get('jenis_nilai');

        $selectedGmObj = $selectedMapel ? $guruMapel->firstWhere('id', (int) $selectedMapel) : null;

        $asesmenQuery = DB::table('penilaian_siswa')
            ->leftJoin('siswa', 'siswa.id', '=', 'penilaian_siswa.siswa_id')
            ->leftJoin('guru_mapel', 'guru_mapel.id', '=', 'penilaian_siswa.guru_mapel_id')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
            ->where('penilaian_siswa.gtk_id', $gtkId)
            ->when($selectedMapel, fn ($q) => $q->where('penilaian_siswa.guru_mapel_id', $selectedMapel))
            ->when($selectedJenis, fn ($q) => $q->where('penilaian_siswa.jenis_nilai', $selectedJenis))
            ->select(
                'penilaian_siswa.*',
                'siswa.nama as nama_siswa',
                'siswa.nisn as nisn_siswa',
                'mata_pelajaran.nama as nama_mapel',
                'kelas.nama as nama_kelas',
                'guru_mapel.kkm'
            )
            ->orderBy('siswa.nama', 'asc')
            ->orderBy('penilaian_siswa.id', 'desc');

        $asesmen = $asesmenQuery->paginate(35)->withQueryString();

        // Build roster & existing score map per guru_mapel_id for Bulk Input & Single Input modals
        $rosterByMapel = [];
        $gradesByMapelJenis = [];

        $kelasIds = $guruMapel->pluck('kelas_id')->filter()->unique()->values();
        $allClassStudents = $kelasIds->isNotEmpty()
            ? DB::table('siswa')
                ->whereIn('id_kelas', $kelasIds)
                ->where('status', 'Aktif')
                ->orderBy('nama')
                ->get(['id', 'id_kelas', 'nama', 'nisn'])
                ->groupBy('id_kelas')
            : collect();

        $allMyGrades = $guruMapel->isNotEmpty()
            ? DB::table('penilaian_siswa')
                ->where('gtk_id', $gtkId)
                ->whereIn('guru_mapel_id', $guruMapel->pluck('id'))
                ->get(['id', 'guru_mapel_id', 'siswa_id', 'jenis_nilai', 'nilai', 'keterangan'])
            : collect();

        foreach ($allMyGrades as $g) {
            $gradesByMapelJenis[$g->guru_mapel_id][$g->jenis_nilai][$g->siswa_id] = $g->nilai;
        }

        foreach ($guruMapel as $gm) {
            $rosterByMapel[$gm->id] = ($allClassStudents[$gm->kelas_id] ?? collect())->values()->all();
        }

        $students = $selectedGmObj
            ? ($allClassStudents[$selectedGmObj->kelas_id] ?? collect())
            : $allClassStudents->flatten(1);

        return view('pages.gtk.asesmen', [
            'title' => 'Asesmen & Penilaian Siswa',
            'gtk' => $gtk,
            'activeYear' => $activeYear,
            'asesmen' => $asesmen,
            'guruMapel' => $guruMapel,
            'students' => $students,
            'selectedMapel' => $selectedMapel,
            'selectedJenis' => $selectedJenis,
            'selectedGmObj' => $selectedGmObj,
            'rosterByMapel' => $rosterByMapel,
            'gradesByMapelJenis' => $gradesByMapelJenis,
        ]);
    }

    public function storeAsesmen(Request $request)
    {
        if ($request->filled('update_id')) {
            return $this->updateAsesmen($request, $request->input('update_id'));
        }
        if ($request->hasFile('file_import')) {
            return $this->importAsesmen($request);
        }
        if ($request->has('bulk_grades')) {
            return $this->storeBulkAsesmen($request);
        }

        $gtk = $this->resolveGtk($request);
        $v = $request->validate([
            'siswa_id' => 'required|integer',
            'guru_mapel_id' => 'required|integer',
            'jenis_nilai' => 'required|string|max:80',
            'nilai' => 'required|numeric|min:0|max:100',
            'keterangan' => 'nullable|string',
        ]);

        // Verify ownership of guru_mapel_id
        $gm = DB::table('guru_mapel')->where('id', $v['guru_mapel_id'])->first();
        if (!$gm || ($gtk && !auth()->user()?->isAdmin() && (int) $gm->gtk_id !== (int) $gtk->id)) {
            return redirect()->back()->with('error', 'Penugasan mata pelajaran tidak valid.');
        }

        $existing = DB::table('penilaian_siswa')
            ->where('gtk_id', $gtk->id ?? null)
            ->where('guru_mapel_id', $v['guru_mapel_id'])
            ->where('siswa_id', $v['siswa_id'])
            ->where('jenis_nilai', $v['jenis_nilai'])
            ->first();

        if ($existing) {
            DB::table('penilaian_siswa')->where('id', $existing->id)->update([
                'nilai' => $v['nilai'],
                'keterangan' => $v['keterangan'] ?? $existing->keterangan,
                'updated_at' => now(),
            ]);
        } else {
            DB::table('penilaian_siswa')->insert([
                'gtk_id' => $gtk->id ?? null,
                'siswa_id' => $v['siswa_id'],
                'guru_mapel_id' => $v['guru_mapel_id'],
                'jenis_nilai' => $v['jenis_nilai'],
                'nilai' => $v['nilai'],
                'keterangan' => $v['keterangan'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->logGtkActivity('input_nilai', 'Input nilai asesmen ' . $v['jenis_nilai']);

        return redirect()
            ->route('gtk.asesmen', ['guru_mapel_id' => $v['guru_mapel_id'], 'jenis_nilai' => $v['jenis_nilai']])
            ->with('success', 'Nilai asesmen siswa berhasil disimpan.');
    }

    public function storeBulkAsesmen(Request $request)
    {
        $gtk = $this->resolveGtk($request);
        $v = $request->validate([
            'guru_mapel_id' => 'required|integer',
            'jenis_nilai' => 'required|string|max:80',
            'bulk_grades' => 'required|array',
        ]);

        $gm = DB::table('guru_mapel')->where('id', $v['guru_mapel_id'])->first();
        if (!$gm || ($gtk && !auth()->user()?->isAdmin() && (int) $gm->gtk_id !== (int) $gtk->id)) {
            return redirect()->back()->with('error', 'Penugasan mata pelajaran tidak ditemukan.');
        }

        $savedCount = 0;
        foreach ($v['bulk_grades'] as $siswaId => $nilai) {
            if ($nilai === '' || $nilai === null) {
                continue;
            }
            $numNilai = (float) $nilai;
            if ($numNilai < 0 || $numNilai > 100) {
                continue;
            }

            $existing = DB::table('penilaian_siswa')
                ->where('gtk_id', $gtk->id)
                ->where('guru_mapel_id', $v['guru_mapel_id'])
                ->where('siswa_id', (int) $siswaId)
                ->where('jenis_nilai', $v['jenis_nilai'])
                ->first();

            if ($existing) {
                DB::table('penilaian_siswa')->where('id', $existing->id)->update([
                    'nilai' => $numNilai,
                    'keterangan' => 'Input Massal',
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('penilaian_siswa')->insert([
                    'gtk_id' => $gtk->id,
                    'guru_mapel_id' => $v['guru_mapel_id'],
                    'siswa_id' => (int) $siswaId,
                    'jenis_nilai' => $v['jenis_nilai'],
                    'nilai' => $numNilai,
                    'keterangan' => 'Input Massal',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            $savedCount++;
        }

        $this->logGtkActivity('bulk_input_nilai', "Input nilai massal {$v['jenis_nilai']} ({$savedCount} siswa)");

        return redirect()
            ->route('gtk.asesmen', ['guru_mapel_id' => $v['guru_mapel_id'], 'jenis_nilai' => $v['jenis_nilai']])
            ->with('success', "Berhasil menyimpan {$savedCount} nilai asesmen secara massal.");
    }

    public function updateAsesmen(Request $request, $id)
    {
        $gtk = $this->resolveGtk($request);
        $row = DB::table('penilaian_siswa')->where('id', $id)->first();

        if (!$row || ($gtk && !auth()->user()?->isAdmin() && (int) $row->gtk_id !== (int) $gtk->id)) {
            return redirect()->back()->with('error', 'Data nilai tidak ditemukan atau akses ditolak.');
        }

        $v = $request->validate([
            'nilai' => 'required|numeric|min:0|max:100',
            'jenis_nilai' => 'nullable|string|max:80',
            'keterangan' => 'nullable|string',
        ]);

        DB::table('penilaian_siswa')->where('id', $id)->update([
            'nilai' => $v['nilai'],
            'jenis_nilai' => $v['jenis_nilai'] ?? $row->jenis_nilai,
            'keterangan' => $v['keterangan'] ?? null,
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Nilai asesmen berhasil diperbarui.');
    }

    public function deleteAsesmen(Request $request, $id)
    {
        $gtk = $this->resolveGtk($request);
        $row = DB::table('penilaian_siswa')->where('id', $id)->first();

        if (!$row || ($gtk && !auth()->user()?->isAdmin() && (int) $row->gtk_id !== (int) $gtk->id)) {
            return redirect()->back()->with('error', 'Data nilai tidak ditemukan atau akses ditolak.');
        }

        DB::table('penilaian_siswa')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Data asesmen berhasil dihapus.');
    }

    public function updateKkm(Request $request)
    {
        $gtk = $this->resolveGtk($request);
        $v = $request->validate([
            'guru_mapel_id' => 'required|integer',
            'kkm' => 'required|numeric|min:0|max:100',
        ]);

        $gm = DB::table('guru_mapel')->where('id', $v['guru_mapel_id'])->first();
        if (!$gm || ($gtk && !auth()->user()?->isAdmin() && (int) $gm->gtk_id !== (int) $gtk->id)) {
            return redirect()->back()->with('error', 'Mata pelajaran tidak ditemukan atau bukan milik Anda.');
        }

        $kelas = DB::table('kelas')->where('id', $gm->kelas_id)->first();
        if ($kelas && !empty($kelas->tingkat)) {
            $siblingIds = DB::table('guru_mapel')
                ->join('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
                ->where('guru_mapel.gtk_id', $gm->gtk_id)
                ->where('guru_mapel.mata_pelajaran_id', $gm->mata_pelajaran_id)
                ->where('guru_mapel.tahun_ajaran_id', $gm->tahun_ajaran_id)
                ->where('kelas.tingkat', $kelas->tingkat)
                ->pluck('guru_mapel.id');

            if ($siblingIds->isNotEmpty()) {
                DB::table('guru_mapel')->whereIn('id', $siblingIds)->update([
                    'kkm' => $v['kkm'],
                    'updated_at' => now(),
                ]);
                return redirect()->back()->with('success', "Nilai KKTP ({$v['kkm']}) berhasil diperbarui untuk seluruh kelas tingkat {$kelas->tingkat}.");
            }
        }

        DB::table('guru_mapel')->where('id', $v['guru_mapel_id'])->update([
            'kkm' => $v['kkm'],
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Nilai KKTP / KKM berhasil diperbarui.');
    }

    public function downloadTemplateAsesmen(Request $request)
    {
        $gtk = $this->resolveGtk($request);
        $guruMapelId = $request->get('guru_mapel_id');
        $jenisNilai = $request->get('jenis_nilai') ?: 'Asesmen Formatif';

        $gm = DB::table('guru_mapel')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
            ->where('guru_mapel.id', $guruMapelId)
            ->when($gtk && !auth()->user()?->isAdmin(), fn ($q) => $q->where('guru_mapel.gtk_id', $gtk->id))
            ->select('guru_mapel.*', 'mata_pelajaran.nama as nama_mapel', 'kelas.nama as nama_kelas')
            ->first();

        if (!$gm) {
            return redirect()->back()->with('error', 'Silakan pilih Mata Pelajaran & Kelas terlebih dahulu untuk mengunduh template.');
        }

        $students = DB::table('siswa')
            ->where('id_kelas', $gm->kelas_id)
            ->where('status', 'Aktif')
            ->orderBy('nama')
            ->get();

        $rows = [];
        foreach ($students as $i => $s) {
            $rows[] = [
                $i + 1,
                (string) ($s->nisn ?: ''),
                $s->nama,
                $gm->nama_mapel,
                $jenisNilai,
                '',
            ];
        }

        $safeKelas = Str::slug($gm->nama_kelas ?: 'kelas');
        $safeMapel = Str::slug($gm->nama_mapel ?: 'mapel');

        return ExcelHelper::download(
            "Template_Asesmen_{$safeKelas}_{$safeMapel}.xlsx",
            ['NO', 'NISN', 'NAMA SISWA', 'MATA PELAJARAN', 'JENIS ASESMEN', 'NILAI'],
            $rows,
            'Template Nilai',
            "TEMPLATE IMPORT NILAI ASESMEN — {$gm->nama_mapel} ({$gm->nama_kelas})"
        );
    }

    public function importAsesmen(Request $request)
    {
        $gtk = $this->resolveGtk($request);
        $request->validate([
            'file_import' => 'required|file|max:10240',
            'guru_mapel_id' => 'required|integer',
            'jenis_nilai' => 'required|string|max:80',
        ]);

        $gm = DB::table('guru_mapel')
            ->where('id', $request->input('guru_mapel_id'))
            ->when($gtk && !auth()->user()?->isAdmin(), fn ($q) => $q->where('gtk_id', $gtk->id))
            ->first();

        if (!$gm) {
            return redirect()->back()->with('error', 'Mata pelajaran tidak ditemukan atau akses ditolak.');
        }

        $file = $request->file('file_import');
        $allRows = ExcelHelper::readRows($file->getRealPath(), $file->getClientOriginalExtension());
        if (empty($allRows)) {
            return redirect()->back()->with('error', 'File Excel kosong atau format tidak terbaca.');
        }

        // Detect header row containing NISN & NILAI
        $nisnCol = 1;
        $nilaiCol = 5;
        $dataStartRow = 1;

        foreach ($allRows as $rIdx => $row) {
            $upper = array_map(fn ($c) => strtoupper(trim((string) $c)), $row);
            $foundNisn = array_search('NISN', $upper, true);
            $foundNilai = array_search('NILAI', $upper, true);
            if ($foundNisn !== false && $foundNilai !== false) {
                $nisnCol = (int) $foundNisn;
                $nilaiCol = (int) $foundNilai;
                $dataStartRow = $rIdx + 1;
                break;
            }
        }

        $imported = 0;
        $jenisNilai = $request->input('jenis_nilai');

        foreach (array_slice($allRows, $dataStartRow) as $row) {
            $nisn = trim((string) ($row[$nisnCol] ?? ''));
            $nilaiRaw = str_replace(',', '.', trim((string) ($row[$nilaiCol] ?? '')));

            if ($nisn === '' || $nilaiRaw === '' || !is_numeric($nilaiRaw)) {
                continue;
            }

            $nilai = round((float) $nilaiRaw, 2);
            if ($nilai < 0 || $nilai > 100) {
                continue;
            }

            $siswa = DB::table('siswa')
                ->where('nisn', $nisn)
                ->where('id_kelas', $gm->kelas_id)
                ->where('status', 'Aktif')
                ->first();

            if (!$siswa) {
                continue;
            }

            $existing = DB::table('penilaian_siswa')
                ->where('gtk_id', $gtk->id)
                ->where('guru_mapel_id', $gm->id)
                ->where('siswa_id', $siswa->id)
                ->where('jenis_nilai', $jenisNilai)
                ->first();

            if ($existing) {
                DB::table('penilaian_siswa')->where('id', $existing->id)->update([
                    'nilai' => $nilai,
                    'keterangan' => 'Import dari Excel',
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('penilaian_siswa')->insert([
                    'gtk_id' => $gtk->id,
                    'guru_mapel_id' => $gm->id,
                    'siswa_id' => $siswa->id,
                    'jenis_nilai' => $jenisNilai,
                    'nilai' => $nilai,
                    'keterangan' => 'Import dari Excel',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            $imported++;
        }

        $this->logGtkActivity('import_asesmen', "Mengimpor {$imported} nilai asesmen {$jenisNilai} dari Excel");

        return redirect()
            ->route('gtk.asesmen', ['guru_mapel_id' => $gm->id, 'jenis_nilai' => $jenisNilai])
            ->with('success', "Berhasil mengimpor {$imported} nilai asesmen siswa dari Excel.");
    }
}
