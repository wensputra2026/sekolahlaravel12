<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ExcelHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class KelulusanController extends Controller
{
    private function baseUrl(Request $request): string
    {
        return $request->is('admin/*')
            ? url('admin/kelulusan')
            : url('gtk/tata-usaha/kelulusan');
    }

    private function activeYear(): ?object
    {
        if (! Schema::hasTable('school_years')) {
            return null;
        }

        return active_school_year();
    }

    private function isKelasXiiRecord(?string $tingkat, ?string $nama): bool
    {
        $t = strtoupper(trim((string) $tingkat));
        $n = strtoupper(trim((string) $nama));

        if (in_array($t, ['XII', '12'], true)) {
            return true;
        }

        return (bool) preg_match('/^(XII|12)(\b|\s|-|_|$)/i', $n);
    }

    private function getKelasXiiList(?int $activeYearId)
    {
        if (! Schema::hasTable('kelas')) {
            return collect();
        }

        $query = DB::table('kelas')->orderBy('nama');
        if ($activeYearId && Schema::hasColumn('kelas', 'tahun_ajaran_id')) {
            $forYear = (clone $query)->where('tahun_ajaran_id', $activeYearId)->get();
            $rows = $forYear->isNotEmpty() ? $forYear : $query->get();
        } else {
            $rows = $query->get();
        }

        return $rows->filter(fn ($k) => $this->isKelasXiiRecord($k->tingkat ?? '', $k->nama ?? ''))->values();
    }

    private function buildBaseQuery(?int $activeYearId, array $kelasXiiIds)
    {
        $useYearFilter = $activeYearId
            && Schema::hasColumn('siswa', 'school_year_id')
            && DB::table('siswa')
                ->where('school_year_id', $activeYearId)
                ->when(! empty($kelasXiiIds), fn ($q) => $q->whereIn('id_kelas', $kelasXiiIds))
                ->exists();

        $query = DB::table('siswa')
            ->leftJoin('kelas', 'kelas.id', '=', 'siswa.id_kelas')
            ->leftJoin('kelulusan_siswa as ks', function ($join) use ($activeYearId) {
                $join->on('ks.siswa_id', '=', 'siswa.id');
                if ($activeYearId) {
                    $join->where(function ($w) use ($activeYearId) {
                        $w->where('ks.school_year_id', $activeYearId)
                            ->orWhereNull('ks.school_year_id');
                    });
                }
            })
            ->select([
                'siswa.id',
                'siswa.nama',
                'siswa.nisn',
                'siswa.nipd',
                'siswa.jk',
                'siswa.foto',
                'siswa.id_kelas',
                'siswa.rombel_saat_ini',
                'siswa.status as status_siswa',
                'kelas.nama as nama_kelas',
                'kelas.tingkat as tingkat_kelas',
                DB::raw("COALESCE(ks.status_kelulusan, 'LULUS') as status_kelulusan"),
                'ks.catatan as catatan_kelulusan',
                'ks.checked_at',
                'ks.last_checked_at',
                DB::raw('COALESCE(ks.check_count, 0) as check_count'),
                'ks.last_ip',
                'ks.updated_by',
            ]);

        if ($useYearFilter) {
            $query->where('siswa.school_year_id', $activeYearId);
        }

        // Filter KETAT: hanya peserta didik Kelas XII
        if (! empty($kelasXiiIds)) {
            $query->where(function ($q) use ($kelasXiiIds) {
                $q->whereIn('siswa.id_kelas', $kelasXiiIds);
                if (Schema::hasColumn('siswa', 'rombel_saat_ini')) {
                    $q->orWhere(function ($sub) {
                        $sub->where(fn ($z) => $z->whereNull('siswa.id_kelas')->orWhere('siswa.id_kelas', 0))
                            ->whereRaw("UPPER(TRIM(COALESCE(siswa.rombel_saat_ini, ''))) REGEXP '^(XII|12)([[:space:]]|-|_|$)'");
                    });
                }
            });
        } elseif (Schema::hasColumn('siswa', 'rombel_saat_ini')) {
            $query->whereRaw("UPPER(TRIM(COALESCE(siswa.rombel_saat_ini, ''))) REGEXP '^(XII|12)([[:space:]]|-|_|$)'");
        } else {
            $query->whereRaw('1 = 0');
        }

        // Abaikan siswa yang sudah mutasi/keluar jika kolom status tersedia
        if (Schema::hasColumn('siswa', 'status')) {
            $query->where(function ($q) {
                $q->whereNull('siswa.status')
                    ->orWhereNotIn(DB::raw('LOWER(TRIM(siswa.status))'), ['keluar', 'pindah', 'mutasi', 'do', 'drop out', 'mengundurkan diri']);
            });
        }

        return $query;
    }

    private function applyFilters($query, Request $request, array $kelasXiiIds)
    {
        $selectedKelas = $request->filled('id_kelas') ? (int) $request->get('id_kelas') : null;
        if ($selectedKelas && in_array($selectedKelas, $kelasXiiIds, true)) {
            $query->where('siswa.id_kelas', $selectedKelas);
        }

        $cek = strtolower(trim((string) $request->get('cek', '')));
        if ($cek === 'sudah') {
            $query->whereNotNull('ks.checked_at');
        } elseif ($cek === 'belum') {
            $query->whereNull('ks.checked_at');
        }

        $status = strtoupper(trim((string) $request->get('status', '')));
        if (in_array($status, ['LULUS', 'TIDAK LULUS', 'DITUNDA'], true)) {
            $query->whereRaw("COALESCE(ks.status_kelulusan, 'LULUS') = ?", [$status]);
        }

        $keyword = trim((string) $request->get('keyword', ''));
        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('siswa.nama', 'like', "%{$keyword}%")
                    ->orWhere('siswa.nisn', 'like', "%{$keyword}%")
                    ->orWhere('siswa.nipd', 'like', "%{$keyword}%");
            });
        }

        return $query;
    }

    private function loadSettings(): array
    {
        $rows = Schema::hasTable('settings')
            ? DB::table('settings')->pluck('value', 'setting_key')->toArray()
            : [];

        return [
            'siswa_kelulusan_enabled' => ($rows['siswa_kelulusan_enabled'] ?? '0') === '1',
            'siswa_skl_enabled' => ($rows['siswa_skl_enabled'] ?? '0') === '1',
            'siswa_e_ijazah_enabled' => ($rows['siswa_e_ijazah_enabled'] ?? '0') === '1',
            'siswa_kelulusan_open_at' => (string) ($rows['siswa_kelulusan_open_at'] ?? ''),
            'siswa_kelulusan_sk' => (string) ($rows['siswa_kelulusan_sk'] ?? ''),
            'siswa_kelulusan_pesan' => (string) ($rows['siswa_kelulusan_pesan'] ?? 'Selamat atas kelulusan Anda! Semoga sukses meraih cita-cita di jenjang berikutnya.'),
        ];
    }

    public function index(Request $request)
    {
        $activeYear = $this->activeYear();
        $activeYearId = $activeYear?->id ? (int) $activeYear->id : null;
        $kelasXiiList = $this->getKelasXiiList($activeYearId);
        $kelasXiiIds = $kelasXiiList->pluck('id')->map(fn ($id) => (int) $id)->all();

        $allXiiRows = $this->buildBaseQuery($activeYearId, $kelasXiiIds)->get();
        $totalXii = $allXiiRows->count();
        $sudahCek = $allXiiRows->filter(fn ($r) => ! empty($r->checked_at))->count();
        $belumCek = max(0, $totalXii - $sudahCek);
        $persenCek = $totalXii > 0 ? round(($sudahCek / $totalXii) * 100, 1) : 0;
        $jumlahLulus = $allXiiRows->where('status_kelulusan', 'LULUS')->count();
        $jumlahTidakLulus = $allXiiRows->where('status_kelulusan', 'TIDAK LULUS')->count();
        $jumlahDitunda = $allXiiRows->where('status_kelulusan', 'DITUNDA')->count();

        // Rekap singkat per rombel Kelas XII
        $rekapPerKelas = $allXiiRows
            ->groupBy(fn ($r) => $r->nama_kelas ?: ($r->rombel_saat_ini ?: 'Kelas XII'))
            ->map(function ($items, $kelasNama) {
                $tot = $items->count();
                $sdh = $items->filter(fn ($r) => ! empty($r->checked_at))->count();

                return (object) [
                    'kelas' => $kelasNama,
                    'id_kelas' => $items->first()->id_kelas,
                    'total' => $tot,
                    'sudah_cek' => $sdh,
                    'belum_cek' => max(0, $tot - $sdh),
                    'lulus' => $items->where('status_kelulusan', 'LULUS')->count(),
                    'persen_cek' => $tot > 0 ? round(($sdh / $tot) * 100, 1) : 0,
                ];
            })
            ->sortBy('kelas')
            ->values();

        $filteredQuery = $this->applyFilters(
            $this->buildBaseQuery($activeYearId, $kelasXiiIds),
            $request,
            $kelasXiiIds
        )->orderByRaw('CASE WHEN ks.checked_at IS NULL THEN 1 ELSE 0 END ASC')
            ->orderByDesc('ks.checked_at')
            ->orderBy('kelas.nama')
            ->orderBy('siswa.nama');

        $perPage = $request->get('per_page', '10');
        if ($perPage === 'all') {
            $students = $filteredQuery->paginate(max($totalXii, 1))->withQueryString();
        } else {
            $limit = in_array((int) $perPage, [10, 25, 50, 100], true) ? (int) $perPage : 10;
            $students = $filteredQuery->paginate($limit)->withQueryString();
        }

        return view('pages.admin.kelulusan.index', [
            'title' => 'Kelulusan Kelas XII & Laporan Cek',
            'baseUrl' => $this->baseUrl($request),
            'isTataUsaha' => ! $request->is('admin/*'),
            'activeYear' => $activeYear,
            'kelasXiiList' => $kelasXiiList,
            'students' => $students,
            'settings' => $this->loadSettings(),
            'stats' => [
                'total' => $totalXii,
                'sudah_cek' => $sudahCek,
                'belum_cek' => $belumCek,
                'persen_cek' => $persenCek,
                'lulus' => $jumlahLulus,
                'tidak_lulus' => $jumlahTidakLulus,
                'ditunda' => $jumlahDitunda,
            ],
            'rekapPerKelas' => $rekapPerKelas,
            'filters' => [
                'id_kelas' => $request->get('id_kelas', ''),
                'cek' => $request->get('cek', ''),
                'status' => $request->get('status', ''),
                'keyword' => $request->get('keyword', ''),
                'per_page' => $perPage,
            ],
        ]);
    }

    public function saveSettings(Request $request)
    {
        if (! Schema::hasTable('settings')) {
            return redirect()->back()->with('error', 'Tabel settings tidak ditemukan.');
        }

        $pairs = [
            'siswa_kelulusan_enabled' => $request->boolean('siswa_kelulusan_enabled') ? '1' : '0',
            'siswa_skl_enabled' => $request->boolean('siswa_skl_enabled') ? '1' : '0',
            'siswa_e_ijazah_enabled' => $request->boolean('siswa_e_ijazah_enabled') ? '1' : '0',
            'siswa_kelulusan_open_at' => trim((string) $request->input('siswa_kelulusan_open_at', '')),
            'siswa_kelulusan_sk' => trim((string) $request->input('siswa_kelulusan_sk', '')),
            'siswa_kelulusan_pesan' => trim((string) $request->input('siswa_kelulusan_pesan', '')),
        ];

        foreach ($pairs as $key => $val) {
            DB::table('settings')->updateOrInsert(
                ['setting_key' => $key],
                ['value' => $val]
            );
        }

        Cache::forget('global_school_data');

        return redirect()->back()->with('success', 'Pengaturan pengumuman kelulusan Kelas XII berhasil disimpan.');
    }

    public function updateStatus(Request $request, int $siswaId)
    {
        $request->validate([
            'status_kelulusan' => 'required|in:LULUS,TIDAK LULUS,DITUNDA',
            'catatan' => 'nullable|string|max:500',
        ]);

        $activeYear = $this->activeYear();
        $activeYearId = $activeYear?->id ? (int) $activeYear->id : null;
        $kelasXiiIds = $this->getKelasXiiList($activeYearId)->pluck('id')->map(fn ($id) => (int) $id)->all();

        $siswa = $this->buildBaseQuery($activeYearId, $kelasXiiIds)
            ->where('siswa.id', $siswaId)
            ->first();

        if (! $siswa) {
            return redirect()->back()->with('error', 'Data siswa tidak ditemukan pada daftar Kelas XII.');
        }

        $actor = auth()->user()?->name ?? auth()->user()?->username ?? 'Admin';

        DB::table('kelulusan_siswa')->updateOrInsert(
            [
                'siswa_id' => $siswaId,
                'school_year_id' => $activeYearId,
            ],
            [
                'status_kelulusan' => strtoupper(trim((string) $request->input('status_kelulusan'))),
                'catatan' => trim((string) $request->input('catatan', '')) ?: null,
                'updated_by' => $actor,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        return redirect()->back()->with('success', 'Status kelulusan ' . $siswa->nama . ' diperbarui menjadi ' . strtoupper((string) $request->input('status_kelulusan')) . '.');
    }

    public function bulkSetStatus(Request $request)
    {
        $request->validate([
            'status_kelulusan' => 'required|in:LULUS,TIDAK LULUS,DITUNDA',
            'id_kelas' => 'nullable|integer',
        ]);

        $activeYear = $this->activeYear();
        $activeYearId = $activeYear?->id ? (int) $activeYear->id : null;
        $kelasXiiIds = $this->getKelasXiiList($activeYearId)->pluck('id')->map(fn ($id) => (int) $id)->all();

        $query = $this->buildBaseQuery($activeYearId, $kelasXiiIds);
        $selectedKelas = $request->filled('id_kelas') ? (int) $request->input('id_kelas') : null;
        if ($selectedKelas && in_array($selectedKelas, $kelasXiiIds, true)) {
            $query->where('siswa.id_kelas', $selectedKelas);
        }

        $targetIds = $query->pluck('siswa.id')->all();
        if (empty($targetIds)) {
            return redirect()->back()->with('error', 'Tidak ada siswa Kelas XII untuk diperbarui.');
        }

        $status = strtoupper((string) $request->input('status_kelulusan'));
        $actor = auth()->user()?->name ?? auth()->user()?->username ?? 'Admin';
        $now = now();

        foreach ($targetIds as $sid) {
            $existing = DB::table('kelulusan_siswa')
                ->where('siswa_id', $sid)
                ->where('school_year_id', $activeYearId)
                ->first();

            if ($existing) {
                DB::table('kelulusan_siswa')->where('id', $existing->id)->update([
                    'status_kelulusan' => $status,
                    'updated_by' => $actor,
                    'updated_at' => $now,
                ]);
            } else {
                DB::table('kelulusan_siswa')->insert([
                    'siswa_id' => $sid,
                    'school_year_id' => $activeYearId,
                    'status_kelulusan' => $status,
                    'check_count' => 0,
                    'updated_by' => $actor,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        return redirect()->back()->with('success', count($targetIds) . ' siswa Kelas XII berhasil ditetapkan berstatus ' . $status . '.');
    }

    public function resetCheck(Request $request, int $siswaId)
    {
        $activeYear = $this->activeYear();
        $activeYearId = $activeYear?->id ? (int) $activeYear->id : null;

        DB::table('kelulusan_siswa')
            ->where('siswa_id', $siswaId)
            ->when($activeYearId, fn ($q) => $q->where('school_year_id', $activeYearId))
            ->update([
                'checked_at' => null,
                'last_checked_at' => null,
                'check_count' => 0,
                'last_ip' => null,
                'updated_at' => now(),
            ]);

        return redirect()->back()->with('success', 'Log cek kelulusan siswa berhasil direset menjadi Belum Cek.');
    }

    public function exportExcel(Request $request)
    {
        $activeYear = $this->activeYear();
        $activeYearId = $activeYear?->id ? (int) $activeYear->id : null;
        $kelasXiiList = $this->getKelasXiiList($activeYearId);
        $kelasXiiIds = $kelasXiiList->pluck('id')->map(fn ($id) => (int) $id)->all();

        $rows = $this->applyFilters(
            $this->buildBaseQuery($activeYearId, $kelasXiiIds),
            $request,
            $kelasXiiIds
        )->orderBy('kelas.nama')->orderBy('siswa.nama')->get();

        $school = Schema::hasTable('school_identity') ? DB::table('school_identity')->first() : null;
        $kopLines = array_values(array_filter([
            strtoupper((string) ($school->nama_sekolah ?? 'SMA NEGERI BENLUTU')),
            trim((string) ($school->alamat ?? '')),
        ]));

        $cekFilter = strtolower((string) $request->get('cek', ''));
        $labelCek = match ($cekFilter) {
            'sudah' => 'Sudah Cek',
            'belum' => 'Belum Cek',
            default => 'Semua Siswa Kelas XII',
        };

        $headers = [
            'No',
            'Nama Siswa',
            'NISN',
            'NIPD',
            'L/P',
            'Kelas XII',
            'Status Kelulusan',
            'Status Cek',
            'Waktu Pertama Cek',
            'Terakhir Cek',
            'Jumlah Cek',
            'Catatan',
        ];

        $dataRows = [];
        foreach ($rows as $idx => $r) {
            $dataRows[] = [
                $idx + 1,
                $r->nama ?: '-',
                $r->nisn ?: '-',
                $r->nipd ?: '-',
                $r->jk ?: '-',
                $r->nama_kelas ?: ($r->rombel_saat_ini ?: 'Kelas XII'),
                $r->status_kelulusan ?: 'LULUS',
                ! empty($r->checked_at) ? 'Sudah Cek' : 'Belum Cek',
                ! empty($r->checked_at) ? format_tanggal_indo($r->checked_at, true) : '-',
                ! empty($r->last_checked_at) ? format_tanggal_indo($r->last_checked_at, true) : '-',
                (int) ($r->check_count ?? 0),
                $r->catatan_kelulusan ?: '-',
            ];
        }

        $filename = 'Laporan_Kelulusan_Kelas_XII_' . str_replace(' ', '_', $labelCek) . '_' . date('Ymd') . '.xlsx';

        return ExcelHelper::download(
            $filename,
            $headers,
            $dataRows,
            'Kelulusan XII',
            'LAPORAN MONITORING CEK KELULUSAN KELAS XII (' . strtoupper($labelCek) . ')',
            $kopLines
        );
    }

    public function printReport(Request $request)
    {
        $activeYear = $this->activeYear();
        $activeYearId = $activeYear?->id ? (int) $activeYear->id : null;
        $kelasXiiList = $this->getKelasXiiList($activeYearId);
        $kelasXiiIds = $kelasXiiList->pluck('id')->map(fn ($id) => (int) $id)->all();

        $allXii = $this->buildBaseQuery($activeYearId, $kelasXiiIds)->get();
        $filtered = $this->applyFilters(
            $this->buildBaseQuery($activeYearId, $kelasXiiIds),
            $request,
            $kelasXiiIds
        )->orderBy('kelas.nama')->orderBy('siswa.nama')->get();

        $cekFilter = strtolower((string) $request->get('cek', ''));
        $subtitleParts = ['Tahun Pelajaran ' . ($activeYear->year ?? $activeYear->name ?? date('Y'))];
        if ($cekFilter === 'sudah') {
            $subtitleParts[] = 'Filter: Sudah Cek Kelulusan';
        } elseif ($cekFilter === 'belum') {
            $subtitleParts[] = 'Filter: Belum Cek Kelulusan';
        } else {
            $subtitleParts[] = 'Seluruh Peserta Didik Kelas XII';
        }

        $totalXii = $allXii->count();
        $sudahCek = $allXii->filter(fn ($r) => ! empty($r->checked_at))->count();
        $belumCek = max(0, $totalXii - $sudahCek);
        $lulus = $allXii->where('status_kelulusan', 'LULUS')->count();

        $rows = $filtered->map(fn ($r) => [
            'nama' => $r->nama ?: '-',
            'nisn' => $r->nisn ?: '-',
            'kelas' => $r->nama_kelas ?: ($r->rombel_saat_ini ?: 'Kelas XII'),
            'status_kelulusan' => $r->status_kelulusan ?: 'LULUS',
            'status_cek' => ! empty($r->checked_at) ? 'Sudah Cek (' . (int) ($r->check_count ?? 1) . 'x)' : 'Belum Cek',
            'waktu_cek' => ! empty($r->checked_at) ? format_tanggal_indo($r->checked_at, true) : '-',
        ])->all();

        return view('pages.shared.print_report', [
            'title' => 'Laporan Monitoring Kelulusan Kelas XII',
            'subtitle' => implode(' • ', $subtitleParts),
            'summary' => [
                ['label' => 'Total Kelas XII', 'value' => $totalXii . ' Siswa'],
                ['label' => 'Sudah Cek', 'value' => $sudahCek . ' Siswa'],
                ['label' => 'Belum Cek', 'value' => $belumCek . ' Siswa'],
                ['label' => 'Dinyatakan Lulus', 'value' => $lulus . ' Siswa'],
            ],
            'columns' => [
                ['key' => 'nama', 'label' => 'Nama Siswa'],
                ['key' => 'nisn', 'label' => 'NISN', 'align' => 'text-center'],
                ['key' => 'kelas', 'label' => 'Kelas XII', 'align' => 'text-center'],
                ['key' => 'status_kelulusan', 'label' => 'Kelulusan', 'align' => 'text-center'],
                ['key' => 'status_cek', 'label' => 'Status Cek', 'align' => 'text-center'],
                ['key' => 'waktu_cek', 'label' => 'Waktu Cek Pertama'],
            ],
            'rows' => $rows,
        ]);
    }
}
