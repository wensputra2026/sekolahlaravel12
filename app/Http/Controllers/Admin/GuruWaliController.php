<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gtk;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GuruWaliController extends Controller
{
    public function index(Request $request)
    {
        $activeYear = TahunAjaran::current();

        $query = Gtk::query()
            ->where('jenis_ptk', 'Guru')
            ->withCount(['anakWali' => function ($q) use ($activeYear) {
                $q->where('status', 'Aktif');
                if ($activeYear) {
                    $q->where('school_year_id', $activeYear->id);
                }
            }]);

        if ($request->filled('keyword')) {
            $keyword = $request->keyword;
            $query->where(function ($q) use ($keyword) {
                $q->where('nama', 'like', "%{$keyword}%")
                  ->orWhere('nip', 'like', "%{$keyword}%");
            });
        }

        $gtk_list = $query->orderBy('nama', 'asc')->get();

        return view('pages.admin.master.guru_wali.index', [
            'title' => 'Manajemen Guru Wali',
            'gtk_list' => $gtk_list,
            'active_year' => $activeYear,
            'keyword' => $request->keyword,
        ]);
    }

    public function studentsJson($id_gtk)
    {
        $gtk = Gtk::findOrFail($id_gtk);
        $activeYear = TahunAjaran::current();
        $students = Siswa::with('kelas')
            ->where('status', 'Aktif')
            ->when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))
            ->orderBy('nama', 'asc')
            ->get()
            ->map(fn ($s) => [
                'id' => (int) $s->id,
                'nama' => $s->nama,
                'nisn' => $s->nisn ?: '-',
                'nipd' => $s->nipd ?: '-',
                'jk' => $s->jk ?: '-',
                'kelas' => $s->kelas?->nama ?: '-',
                'guru_wali_id' => $s->guru_wali_id ? (int) $s->guru_wali_id : null,
            ])
            ->values();

        $assigned = $students
            ->where('guru_wali_id', (int) $id_gtk)
            ->sortBy([
                ['kelas', 'asc'],
                ['nama', 'asc'],
            ])
            ->values();

        return response()->json([
            'status' => 'ok',
            'guru' => [
                'id' => $gtk->id,
                'nama' => $gtk->nama,
                'nip' => $gtk->nip ?: ($gtk->nuptk ?: '-'),
                'jabatan' => $gtk->jabatan ?: 'Guru Mata Pelajaran',
            ],
            'selected_ids' => $assigned->pluck('id')->values(),
            'assigned_students' => $assigned,
            'students' => $students,
        ]);
    }

    public function input($id_gtk)
    {
        $gtk = Gtk::findOrFail($id_gtk);
        $activeYear = TahunAjaran::current();

        // Students currently assigned to THIS Guru Wali (strictly active academic year)
        $students_in_wali = Siswa::with('kelas')
            ->where('guru_wali_id', $id_gtk)
            ->where('status', 'Aktif')
            ->when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))
            ->orderBy('nama', 'asc')
            ->get();

        // Students available (either have no guru wali or different guru wali)
        $students_available = Siswa::with('kelas')
            ->where('status', 'Aktif')
            ->when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))
            ->where(function ($q) use ($id_gtk) {
                $q->whereNull('guru_wali_id')
                  ->orWhere('guru_wali_id', '!=', $id_gtk);
            })
            ->orderBy('nama', 'asc')
            ->get();

        return view('pages.admin.master.guru_wali.form', [
            'title' => 'Atur Anak Wali - ' . $gtk->nama,
            'gtk' => $gtk,
            'active_year' => $activeYear,
            'students_in_wali' => $students_in_wali,
            'students_available' => $students_available,
        ]);
    }

    public function save(Request $request, $id_gtk)
    {
        $gtk = Gtk::findOrFail($id_gtk);
        $activeYear = TahunAjaran::current();
        $selectedStudentIds = $request->input('student_ids', []);

        // 1. Remove students in active year who were previously assigned to this guru wali but not selected now
        Siswa::where('guru_wali_id', $id_gtk)
            ->when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))
            ->whereNotIn('id', $selectedStudentIds)
            ->update(['guru_wali_id' => null]);

        // 2. Assign selected students in active year to this guru wali
        if (!empty($selectedStudentIds)) {
            Siswa::whereIn('id', $selectedStudentIds)
                ->when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))
                ->update(['guru_wali_id' => $id_gtk]);
        }

        return redirect()->route('admin.master.guru_wali.index')->with('success', 'Data Anak Wali untuk ' . $gtk->nama . ' berhasil diperbarui.');
    }

    /**
     * 1-Click pull of Guru Wali groups & student assignments directly from centralized
     * BENLUTU DATA CENTER (https://server.smanben.sch.id/api/v1/guru-wali).
     */
    public function syncFromBdc(\App\Services\BenlutuDataCenterSyncService $bdc)
    {
        try {
            $activeYear = TahunAjaran::current();
            $report = $bdc->syncAll(['guru_wali'], [
                'school_year_id' => $activeYear?->id,
                'dry_run' => false,
                'sync_gtk_details' => false,
            ]);
            $gw = $report['entities']['guru_wali'] ?? [];

            if (!empty($gw['error'])) {
                return redirect()->route('admin.master.guru_wali.index')
                    ->with('error', 'Gagal menarik Guru Wali dari BENLUTU DATA CENTER: ' . $gw['error']);
            }
            if (!empty($report['errors'])) {
                return redirect()->route('admin.master.guru_wali.index')
                    ->with('error', 'Gagal sinkronisasi: ' . implode(' | ', $report['errors']));
            }

            $fetched = (int) ($gw['fetched'] ?? 0);
            $updated = (int) ($gw['updated'] ?? 0);
            $unchanged = (int) ($gw['unchanged'] ?? 0);
            $note = trim((string) ($gw['note'] ?? ''));

            if ($fetched === 0) {
                return redirect()->route('admin.master.guru_wali.index')
                    ->with('error', 'Data Guru Wali di BENLUTU DATA CENTER masih kosong. Pastikan file Absensi Dapodik sudah diunggah/push ke Data Center terlebih dahulu.');
            }

            $msg = "Sinkronisasi Guru Wali dari BENLUTU DATA CENTER berhasil! {$updated} siswa diperbarui, {$unchanged} sudah sesuai" . ($note !== '' ? " ({$note})" : '.');

            return redirect()->route('admin.master.guru_wali.index')->with('success', $msg);
        } catch (\Throwable $e) {
            return redirect()->route('admin.master.guru_wali.index')
                ->with('error', 'Gagal menghubungi BENLUTU DATA CENTER: ' . $e->getMessage());
        }
    }

    /**
     * Direct import of Guru Wali (Jenis Rombel 18) groups & student assignments
     * from an official Dapodik `Absensi - <School>.xls/.xlsx` multi-sheet file.
     */
    public function importAbsensiDapodik(Request $request)
    {
        $request->validate([
            'absensi_file' => 'required|file|extensions:xls,xlsx|max:20480',
        ], [
            'absensi_file.required' => 'Pilih file Absensi Dapodik (.xls / .xlsx) terlebih dahulu.',
            'absensi_file.extensions' => 'File harus berformat Excel (.xls / .xlsx) hasil ekspor Absensi Dapodik.',
        ]);

        $file = $request->file('absensi_file');
        $path = $file->getRealPath();
        $activeYear = TahunAjaran::current();

        try {
            $groups = $this->parseDapodikAbsensiGuruWali($path);
        } catch (\Throwable $e) {
            return redirect()->route('admin.master.guru_wali.index')
                ->with('error', 'Gagal membaca file Absensi Dapodik: ' . $e->getMessage());
        }

        if ($groups === []) {
            return redirect()->route('admin.master.guru_wali.index')
                ->with('error', 'Tidak ditemukan sheet Guru Wali (Jenis Rombel: 18) di dalam file yang diunggah.');
        }

        $normalize = static function (string $s): string {
            $c = mb_strtolower(trim($s));
            $c = preg_replace('/[^a-z0-9\s]/u', ' ', $c) ?? $c;
            return trim(preg_replace('/\s+/u', ' ', $c) ?? $c);
        };

        $gtkByName = [];
        foreach (Gtk::select('id', 'nama')->get() as $g) {
            $norm = $normalize((string) $g->nama);
            if ($norm !== '') {
                $gtkByName[$norm] = (int) $g->id;
            }
        }

        $students = Siswa::where('status', 'Aktif')
            ->when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))
            ->get(['id', 'nisn', 'nipd', 'nama', 'guru_wali_id']);

        $stByNisn = [];
        $stByNisnTrim = [];
        $stByNipd = [];
        $stByName = [];
        foreach ($students as $st) {
            $nisn = preg_replace('/[^0-9]/', '', (string) ($st->nisn ?? '')) ?? '';
            if ($nisn !== '') {
                $stByNisn[$nisn] = $st;
                $trim = ltrim($nisn, '0');
                if ($trim !== '') $stByNisnTrim[$trim] = $st;
            }
            $nipd = preg_replace('/[^0-9]/', '', (string) ($st->nipd ?? '')) ?? '';
            if ($nipd !== '') $stByNipd[$nipd] = $st;
            $norm = $normalize((string) $st->nama);
            if ($norm !== '') $stByName[$norm] = $st;
        }

        $matchedGroups = 0;
        $updatedStudents = 0;
        $unchangedStudents = 0;
        $unmatchedTeachers = [];

        DB::transaction(function () use (
            $groups, $normalize, $gtkByName, $stByNisn, $stByNisnTrim, $stByNipd, $stByName,
            &$matchedGroups, &$updatedStudents, &$unchangedStudents, &$unmatchedTeachers
        ) {
            foreach ($groups as $grp) {
                $gwName = trim((string) ($grp['guru_wali_name'] ?? ''));
                $gtkId = $gtkByName[$normalize($gwName)] ?? null;
                if (!$gtkId) {
                    if ($gwName !== '') $unmatchedTeachers[] = $gwName;
                    continue;
                }
                $matchedGroups++;

                foreach ($grp['students'] as $row) {
                    $nisn = preg_replace('/[^0-9]/', '', (string) ($row['nisn'] ?? '')) ?? '';
                    $nisnTrim = ltrim($nisn, '0');
                    $nis = preg_replace('/[^0-9]/', '', (string) ($row['nis'] ?? '')) ?? '';
                    $nm = $normalize((string) ($row['nama'] ?? ''));

                    $st = null;
                    if ($nisn !== '' && isset($stByNisn[$nisn])) $st = $stByNisn[$nisn];
                    elseif ($nisnTrim !== '' && isset($stByNisnTrim[$nisnTrim])) $st = $stByNisnTrim[$nisnTrim];
                    elseif ($nis !== '' && isset($stByNipd[$nis])) $st = $stByNipd[$nis];
                    elseif ($nm !== '' && isset($stByName[$nm])) $st = $stByName[$nm];

                    if (!$st) continue;
                    if ((int) ($st->guru_wali_id ?? 0) === $gtkId) {
                        $unchangedStudents++;
                        continue;
                    }
                    DB::table('siswa')->where('id', $st->id)->update([
                        'guru_wali_id' => $gtkId,
                        'updated_at' => now(),
                    ]);
                    $st->guru_wali_id = $gtkId;
                    $updatedStudents++;
                }
            }
        });

        $msg = "Import Guru Wali berhasil! {$matchedGroups}/" . count($groups) . " kelompok Guru Wali cocok, {$updatedStudents} siswa diperbarui ({$unchangedStudents} sudah sesuai).";
        if ($unmatchedTeachers !== []) {
            $msg .= ' Guru belum cocok: ' . implode(', ', array_slice(array_unique($unmatchedTeachers), 0, 5)) . '.';
        }

        return redirect()->route('admin.master.guru_wali.index')->with('success', $msg);
    }

    private function parseDapodikAbsensiGuruWali(string $filePath): array
    {
        $sig = @file_get_contents($filePath, false, null, 0, 4);
        $groups = [];

        if ($sig === "PK\x03\x04" && class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive();
            if ($zip->open($filePath) === true) {
                try {
                    $shared = [];
                    $ssXml = $zip->getFromName('xl/sharedStrings.xml');
                    if ($ssXml !== false && ($sx = @simplexml_load_string($ssXml))) {
                        foreach ($sx->si as $si) {
                            if (isset($si->t)) {
                                $shared[] = (string) $si->t;
                            } else {
                                $buf = '';
                                foreach ($si->r as $r) $buf .= (string) ($r->t ?? '');
                                $shared[] = $buf;
                            }
                        }
                    }
                    $rels = [];
                    $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
                    if ($relsXml !== false && ($rx = @simplexml_load_string($relsXml))) {
                        foreach ($rx->Relationship as $rel) {
                            $a = $rel->attributes();
                            $rid = (string) ($a['Id'] ?? '');
                            $tgt = ltrim((string) ($a['Target'] ?? ''), '/');
                            if (!str_starts_with($tgt, 'xl/')) $tgt = 'xl/' . $tgt;
                            if ($rid !== '') $rels[$rid] = $tgt;
                        }
                    }
                    $wbXml = $zip->getFromName('xl/workbook.xml');
                    if ($wbXml !== false && ($wb = @simplexml_load_string($wbXml)) && isset($wb->sheets)) {
                        foreach ($wb->sheets->sheet as $shNode) {
                            $rAttrs = $shNode->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                            $tgt = $rels[(string) ($rAttrs['id'] ?? '')] ?? null;
                            if (!$tgt) continue;
                            $wsXml = $zip->getFromName($tgt);
                            if ($wsXml === false || !($wx = @simplexml_load_string($wsXml)) || !isset($wx->sheetData)) continue;

                            $rows = [];
                            foreach ($wx->sheetData->row as $rowNode) {
                                $rNum = (int) ($rowNode->attributes()['r'] ?? 0);
                                foreach ($rowNode->c as $cNode) {
                                    $ca = $cNode->attributes();
                                    if (!preg_match('/^([A-D])(\d+)$/', (string) ($ca['r'] ?? ''), $m)) continue;
                                    $t = (string) ($ca['t'] ?? '');
                                    $val = $t === 's' ? ($shared[(int) ($cNode->v ?? -1)] ?? '') : ($t === 'inlineStr' ? (string) ($cNode->is->t ?? '') : (string) ($cNode->v ?? ''));
                                    $val = trim($val);
                                    if ($val !== '') $rows[$rNum][$m[1]] = $val;
                                }
                            }
                            $a4 = (string) ($rows[4]['A'] ?? '');
                            if (!preg_match('/Jenis\s+Rombel\s*:\s*(?:18\b|Guru\s+Wali\b)/i', $a4)) continue;
                            $gwName = preg_match('/(?:Wali\s+Kelas|Guru\s+Wali)\s*:\s*(.+)$/i', $a4, $wm) ? trim($wm[1]) : '';
                            $stRows = [];
                            ksort($rows);
                            foreach ($rows as $rn => $cols) {
                                if ($rn < 9) continue;
                                $a = $cols['A'] ?? '';
                                if (stripos($a, 'keterangan') !== false) break;
                                if (!is_numeric($a)) continue;
                                $b = $cols['B'] ?? '';
                                $nisn = $b;
                                $nis = '';
                                if (str_contains($b, '/')) {
                                    [$nisn, $nis] = array_map('trim', explode('/', $b, 2));
                                }
                                $stRows[] = ['nisn' => $nisn, 'nis' => $nis, 'nama' => $cols['C'] ?? ''];
                            }
                            if ($stRows !== []) {
                                $groups[] = ['guru_wali_name' => $gwName, 'students' => $stRows];
                            }
                        }
                    }
                    return $groups;
                } finally {
                    $zip->close();
                }
            }
        }

        // Fallback via PhpSpreadsheet for genuine legacy binary .xls
        $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($filePath);
        if (method_exists($reader, 'setReadDataOnly')) $reader->setReadDataOnly(true);
        if (method_exists($reader, 'setReadFilter')) {
            $reader->setReadFilter(new class implements \PhpOffice\PhpSpreadsheet\Reader\IReadFilter {
                public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
                {
                    return $columnAddress === 'A' || $columnAddress === 'B' || $columnAddress === 'C' || $columnAddress === 'D';
                }
            });
        }
        $sp = $reader->load($filePath);
        foreach ($sp->getAllSheets() as $sh) {
            $a4 = trim((string) $sh->getCell('A4')->getValue());
            if (!preg_match('/Jenis\s+Rombel\s*:\s*(?:18\b|Guru\s+Wali\b)/i', $a4)) continue;
            $gwName = preg_match('/(?:Wali\s+Kelas|Guru\s+Wali)\s*:\s*(.+)$/i', $a4, $wm) ? trim($wm[1]) : '';
            $stRows = [];
            for ($r = 10; $r <= $sh->getHighestRow(); $r++) {
                $a = trim((string) $sh->getCell('A' . $r)->getValue());
                if (stripos($a, 'keterangan') !== false) break;
                if (!is_numeric($a)) continue;
                $b = trim((string) $sh->getCell('B' . $r)->getValue());
                $nisn = $b; $nis = '';
                if (str_contains($b, '/')) [$nisn, $nis] = array_map('trim', explode('/', $b, 2));
                $stRows[] = ['nisn' => $nisn, 'nis' => $nis, 'nama' => trim((string) $sh->getCell('C' . $r)->getValue())];
            }
            if ($stRows !== []) $groups[] = ['guru_wali_name' => $gwName, 'students' => $stRows];
        }
        $sp->disconnectWorksheets();
        return $groups;
    }
}
