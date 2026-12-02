<?php

namespace App\Http\Controllers\Gtk\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

trait HandlesWaliKelasLegerCatatan
{
    private function buildLegerMatrix($kelas): array
    {
        $activeYear = $this->activeYear();
        $students = $kelas
            ? DB::table('siswa')->where('id_kelas', $kelas->id)->where('status', 'Aktif')->orderBy('nama')->get()
            : collect();

        if (!$kelas || $students->isEmpty()) {
            return ['students' => $students, 'subjects' => collect(), 'leger' => []];
        }

        $hasKkm = Schema::hasColumn('guru_mapel', 'kkm');
        $subjects = DB::table('guru_mapel')
            ->join('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->where('guru_mapel.kelas_id', $kelas->id)
            ->when($activeYear && Schema::hasColumn('guru_mapel', 'tahun_ajaran_id'), fn ($q) => $q->where('guru_mapel.tahun_ajaran_id', $activeYear->id))
            ->select(
                'guru_mapel.id as guru_mapel_id',
                'mata_pelajaran.nama as nama_mapel',
                $hasKkm ? 'guru_mapel.kkm' : DB::raw('75 as kkm')
            )
            ->orderBy('mata_pelajaran.nama')
            ->get();

        // Fallback to any year if active year has no guru_mapel entries yet
        if ($subjects->isEmpty()) {
            $subjects = DB::table('guru_mapel')
                ->join('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
                ->where('guru_mapel.kelas_id', $kelas->id)
                ->select(
                    'guru_mapel.id as guru_mapel_id',
                    'mata_pelajaran.nama as nama_mapel',
                    $hasKkm ? 'guru_mapel.kkm' : DB::raw('75 as kkm')
                )
                ->orderBy('mata_pelajaran.nama')
                ->get();
        }

        $subjectIds = $subjects->pluck('guru_mapel_id')->all();
        $studentIds = $students->pluck('id')->all();
        $studentGrades = [];

        if (!empty($subjectIds) && Schema::hasTable('penilaian_siswa')) {
            $grades = DB::table('penilaian_siswa')
                ->whereIn('guru_mapel_id', $subjectIds)
                ->whereIn('siswa_id', $studentIds)
                ->get(['siswa_id', 'guru_mapel_id', 'nilai']);

            foreach ($grades as $g) {
                $sid = (int) $g->siswa_id;
                $gmid = (int) $g->guru_mapel_id;
                if (!isset($studentGrades[$sid][$gmid])) {
                    $studentGrades[$sid][$gmid] = ['total' => 0.0, 'count' => 0];
                }
                $studentGrades[$sid][$gmid]['total'] += (float) $g->nilai;
                $studentGrades[$sid][$gmid]['count']++;
            }
        }

        $leger = [];
        foreach ($students as $student) {
            $gradesRow = [];
            $sumAvg = 0.0;
            $cntAvg = 0;

            foreach ($subjects as $sub) {
                $gmid = (int) $sub->guru_mapel_id;
                $val = 0.0;
                if (isset($studentGrades[$student->id][$gmid]) && $studentGrades[$student->id][$gmid]['count'] > 0) {
                    $val = $studentGrades[$student->id][$gmid]['total'] / $studentGrades[$student->id][$gmid]['count'];
                    $sumAvg += $val;
                    $cntAvg++;
                }
                $gradesRow[$gmid] = $val;
            }

            $leger[] = [
                'student' => $student,
                'grades' => $gradesRow,
                'rata_rata' => $cntAvg > 0 ? round($sumAvg / $cntAvg, 2) : 0,
            ];
        }

        return ['students' => $students, 'subjects' => $subjects, 'leger' => $leger];
    }

    public function leger(Request $request)
    {
        $kelas = $this->resolveWaliKelas($request);
        $matrix = $this->buildLegerMatrix($kelas);

        return view('pages.gtk.wali_kelas.leger', [
            'title' => 'Leger Nilai Asesmen Kelas',
            'kelas' => $kelas,
            'students' => $matrix['students'],
            'subjects' => $matrix['subjects'],
            'leger' => $matrix['leger'],
        ]);
    }

    public function legerRapor(Request $request)
    {
        $kelas = $this->resolveWaliKelas($request);
        if ($kelas) {
            return redirect()->route('admin.master.siswa.leger_rapor', ['id_kelas' => $kelas->id]);
        }
        return redirect()->route('admin.master.siswa.leger_rapor');
    }

    private function sanitizeCatatanHtml(string $html): string
    {
        $clean = strip_tags($html, '<p><br><b><strong><i><em><u><ul><ol><li>');
        $clean = (string) preg_replace('/<(p|br|b|strong|i|em|u|ul|ol|li)\b[^>]*>/i', '<$1>', $clean);
        return trim($clean);
    }

    public function catatan(Request $request, $siswaId)
    {
        $siswa = DB::table('siswa')->where('id', $siswaId)->first();
        if (!$siswa) {
            abort(404);
        }

        $catatan = DB::table('catatan_wali_kelas')
            ->where('siswa_id', $siswa->id)
            ->orderBy('tanggal', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        return view('pages.gtk.wali_kelas.catatan', [
            'title' => 'Catatan Wali Kelas',
            'siswa' => $siswa,
            'catatan' => $catatan,
        ]);
    }

    public function catatanJson(Request $request, $siswaId)
    {
        $siswa = DB::table('siswa')->where('id', $siswaId)->first();
        if (!$siswa) {
            return response()->json(['status' => 'error', 'message' => 'Siswa tidak ditemukan.'], 404);
        }

        $catatan = DB::table('catatan_wali_kelas')
            ->where('siswa_id', $siswa->id)
            ->orderBy('tanggal', 'desc')
            ->orderBy('id', 'desc')
            ->limit(15)
            ->get();

        return response()->json([
            'status' => 'ok',
            'siswa' => [
                'id' => $siswa->id,
                'nama' => $siswa->nama,
                'nisn' => $siswa->nisn ?: '-',
                'full_url' => url('gtk/wali-kelas/catatan/' . $siswa->id),
            ],
            'items' => $catatan->map(function ($c) {
                $html = $this->sanitizeCatatanHtml((string) ($c->catatan ?? ''));
                if ($html !== '' && !preg_match('/<(p|br|ul|ol|li|b|strong|i|em|u)>/i', $html)) {
                    $html = nl2br(e($html));
                }
                return [
                    'id' => $c->id,
                    'tanggal' => $c->tanggal,
                    'tanggal_indo' => format_tanggal_indo($c->tanggal),
                    'perkembangan' => $c->perkembangan ?: 'Baik',
                    'catatan_html' => $html,
                    'delete_url' => url('gtk/wali-kelas/hapus_catatan/' . $c->id),
                ];
            })->values(),
        ]);
    }

    public function simpanCatatan(Request $request)
    {
        $gtk = $this->resolveGtk($request);
        $activeYear = $this->activeYear();
        $v = $request->validate([
            'siswa_id' => 'required|integer',
            'tanggal' => 'required|date',
            'perkembangan' => 'nullable|string|max:255',
            'catatan' => 'required|string',
        ]);

        $cleanHtml = $this->sanitizeCatatanHtml((string) $v['catatan']);
        $plainText = trim(preg_replace('/\x{00A0}+/u', ' ', html_entity_decode(strip_tags($cleanHtml), ENT_QUOTES, 'UTF-8')));

        if ($plainText === '') {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Isi catatan tidak boleh kosong.',
                ], 422);
            }
            return redirect()->back()->with('error', 'Isi catatan tidak boleh kosong.')->withInput();
        }

        $id = DB::table('catatan_wali_kelas')->insertGetId([
            'wali_kelas_id' => $gtk->id ?? null,
            'siswa_id' => $v['siswa_id'],
            'tahun_ajaran_id' => $activeYear->id ?? null,
            'tanggal' => $v['tanggal'],
            'perkembangan' => $v['perkembangan'] ?: 'Baik',
            'catatan' => $cleanHtml,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            $displayHtml = $cleanHtml;
            if (!preg_match('/<(p|br|ul|ol|li|b|strong|i|em|u)>/i', $displayHtml)) {
                $displayHtml = nl2br(e($displayHtml));
            }
            return response()->json([
                'status' => 'ok',
                'message' => 'Catatan wali kelas berhasil disimpan.',
                'item' => [
                    'id' => $id,
                    'tanggal' => $v['tanggal'],
                    'tanggal_indo' => format_tanggal_indo($v['tanggal']),
                    'perkembangan' => $v['perkembangan'] ?: 'Baik',
                    'catatan_html' => $displayHtml,
                    'delete_url' => url('gtk/wali-kelas/hapus_catatan/' . $id),
                ],
            ]);
        }

        return redirect()->back()->with('success', 'Catatan wali kelas berhasil disimpan.');
    }

    public function hapusCatatan(Request $request, $id)
    {
        DB::table('catatan_wali_kelas')->where('id', $id)->delete();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'ok',
                'message' => 'Catatan wali kelas dihapus.',
            ]);
        }

        return redirect()->back()->with('success', 'Catatan wali kelas dihapus.');
    }

    public function exportStudentsExcel(Request $request)
    {
        $kelas = $this->resolveWaliKelas($request);
        $students = $kelas
            ? DB::table('siswa')->where('id_kelas', $kelas->id)->where('status', 'Aktif')->orderBy('nama')->get()
            : collect();

        $data = [];
        foreach ($students as $i => $s) {
            $data[] = [
                $i + 1,
                $s->nama,
                (string) ($s->nisn ?: '-'),
                (string) ($s->nipd ?: '-'),
                $s->jk,
                $s->tempat_lahir ?: '-',
                $s->tanggal_lahir ? format_tanggal_indo($s->tanggal_lahir) : '-',
                $s->agama ?: '-',
                (string) ($s->no_wa_ortu ?: '-'),
                $kelas->nama ?? '-',
            ];
        }

        return \App\Support\ExcelHelper::download(
            'daftar_siswa_' . ($kelas->nama ?? 'kelas') . '.xlsx',
            ['No', 'Nama Siswa', 'NISN', 'NIPD', 'JK', 'Tempat Lahir', 'Tanggal Lahir', 'Agama', 'WA Ortu', 'Kelas'],
            $data,
            'Daftar Siswa',
            'Daftar Siswa Kelas ' . ($kelas->nama ?? '-')
        );
    }

    public function exportStudentsPdf(Request $request)
    {
        $kelas = $this->resolveWaliKelas($request);
        $activeYear = $this->activeYear();
        $students = $kelas
            ? DB::table('siswa')->where('id_kelas', $kelas->id)->where('status', 'Aktif')->orderBy('nama')->get()
            : collect();

        $rows = $students->map(fn ($s) => (object) [
            'nama' => $s->nama,
            'nisn' => $s->nisn ?: '-',
            'nipd' => $s->nipd ?: '-',
            'jk' => $s->jk ?: '-',
            'agama' => $s->agama ?: '-',
            'no_wa_ortu' => $s->no_wa_ortu ?: '-',
        ]);

        return view('pages.shared.print_report', [
            'title' => 'Daftar Siswa Kelas ' . ($kelas->nama ?? '-'),
            'subtitle' => 'Tahun Ajaran ' . ($activeYear->year ?? $activeYear->tahun ?? '-') . ' (' . ($activeYear->semester ?? '-') . ') • Total: ' . $students->count() . ' Siswa',
            'rows' => $rows,
            'columns' => [
                ['key' => 'nama', 'label' => 'Nama Siswa'],
                ['key' => 'nisn', 'label' => 'NISN', 'align' => 'text-center'],
                ['key' => 'nipd', 'label' => 'NIPD', 'align' => 'text-center'],
                ['key' => 'jk', 'label' => 'L/P', 'align' => 'text-center'],
                ['key' => 'agama', 'label' => 'Agama', 'align' => 'text-center'],
                ['key' => 'no_wa_ortu', 'label' => 'WA Orang Tua', 'align' => 'text-center'],
            ],
        ]);
    }

    public function exportLegerExcel(Request $request)
    {
        $kelas = $this->resolveWaliKelas($request);
        $matrix = $this->buildLegerMatrix($kelas);

        $headers = ['No', 'Nama Siswa', 'NISN'];
        foreach ($matrix['subjects'] as $sub) {
            $headers[] = $sub->nama_mapel;
        }
        $headers[] = 'Rata-Rata';

        $data = [];
        foreach ($matrix['leger'] as $i => $row) {
            $line = [
                $i + 1,
                $row['student']->nama,
                (string) ($row['student']->nisn ?: '-'),
            ];
            foreach ($matrix['subjects'] as $sub) {
                $val = $row['grades'][$sub->guru_mapel_id] ?? 0;
                $line[] = $val > 0 ? round($val, 1) : '-';
            }
            $line[] = $row['rata_rata'] > 0 ? $row['rata_rata'] : '-';
            $data[] = $line;
        }

        return \App\Support\ExcelHelper::download(
            'leger_nilai_' . ($kelas->nama ?? 'kelas') . '.xlsx',
            $headers,
            $data,
            'Leger Nilai',
            'Leger Nilai Asesmen Kelas ' . ($kelas->nama ?? '-')
        );
    }

    public function exportLegerPdf(Request $request)
    {
        $kelas = $this->resolveWaliKelas($request);
        $activeYear = $this->activeYear();
        $matrix = $this->buildLegerMatrix($kelas);

        $columns = [
            ['key' => 'nama', 'label' => 'Nama Siswa'],
        ];
        foreach ($matrix['subjects'] as $sub) {
            $columns[] = [
                'key' => 'm_' . $sub->guru_mapel_id,
                'label' => Str::upper(Str::substr((string) $sub->nama_mapel, 0, 4)),
                'align' => 'text-center',
            ];
        }
        $columns[] = ['key' => 'rata_rata', 'label' => 'Rata-Rata', 'align' => 'text-center'];

        $rows = collect($matrix['leger'])->map(function ($row) use ($matrix) {
            $item = [
                'nama' => $row['student']->nama,
                'rata_rata' => $row['rata_rata'] > 0 ? number_format($row['rata_rata'], 2) : '-',
            ];
            foreach ($matrix['subjects'] as $sub) {
                $val = $row['grades'][$sub->guru_mapel_id] ?? 0;
                $item['m_' . $sub->guru_mapel_id] = $val > 0 ? number_format($val, 0) : '-';
            }
            return (object) $item;
        });

        return view('pages.shared.print_report', [
            'title' => 'Leger Nilai Asesmen Kelas ' . ($kelas->nama ?? '-'),
            'subtitle' => 'Tahun Ajaran ' . ($activeYear->year ?? $activeYear->tahun ?? '-') . ' (' . ($activeYear->semester ?? '-') . ')',
            'rows' => $rows,
            'columns' => $columns,
        ]);
    }
}
