<?php

namespace App\Http\Controllers\Gtk\Concerns;

use App\Support\ExcelHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

trait HandlesGtkProfileDashboard
{
    public function dashboard(Request $request)
    {
        $gtk = $this->resolveGtk($request);
        $activeYear = $this->activeYear();
        $gtkId = $gtk->id ?? 0;

        // Self-healing photo & name sync with users table
        if ($gtk && auth()->check() && (int) (auth()->user()->id_gtk ?? 0) === (int) $gtkId) {
            $userUpdates = [];
            if (!empty($gtk->foto) && auth()->user()->photo !== $gtk->foto) {
                $userUpdates['photo'] = $gtk->foto;
            }
            if (!empty($gtk->nama) && auth()->user()->name !== $gtk->nama) {
                $userUpdates['name'] = $gtk->nama;
            }
            if (!empty($userUpdates)) {
                DB::table('users')->where('id', auth()->id())->update($userUpdates);
            }
        }

        $guruMapelIds = DB::table('guru_mapel')
            ->where('gtk_id', $gtkId)
            ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
            ->pluck('id');

        $stats = [
            'jadwal' => DB::table('jadwal_pelajaran')->whereIn('guru_mapel_id', $guruMapelIds)->count(),
            'jurnal' => DB::table('jurnal_mengajar')->where('gtk_id', $gtkId)->count(),
            'materi' => DB::table('materi_belajar')->where('gtk_id', $gtkId)->count(),
            'perangkat' => DB::table('perangkat_pembelajaran')
                ->where('gtk_id', $gtkId)
                ->when($activeYear, fn ($q) => $q->where(fn ($sub) => $sub->where('tahun_ajaran_id', $activeYear->id)->orWhereNull('tahun_ajaran_id')))
                ->count(),
            'bimbingan' => DB::table('siswa')->where('guru_wali_id', $gtkId)->where('status', 'Aktif')->count(),
            'absensi_bulan' => DB::table('absensi')->where('id_gtk', $gtkId)->whereMonth('tanggal', now()->month)->whereYear('tanggal', now()->year)->count(),
        ];

        $assignedTasks = $this->getAssignedTasks($gtkId);

        $teachingAssignments = DB::table('jadwal_pelajaran')
            ->join('guru_mapel', 'guru_mapel.id', '=', 'jadwal_pelajaran.guru_mapel_id')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
            ->where('guru_mapel.gtk_id', $gtkId)
            ->when($activeYear, fn ($q) => $q->where('guru_mapel.tahun_ajaran_id', $activeYear->id))
            ->select(
                'jadwal_pelajaran.*',
                'mata_pelajaran.nama as nama_mapel',
                'mata_pelajaran.kode as kode_mapel',
                'kelas.nama as nama_kelas'
            )
            ->orderByRaw("FIELD(jadwal_pelajaran.hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu')")
            ->orderBy('jadwal_pelajaran.jam_mulai')
            ->get();

        $waliKelasRow = DB::table('kelas')
            ->where('wali_kelas_id', $gtkId)
            ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
            ->first();

        $isWaliKelas = $waliKelasRow !== null || $assignedTasks->contains(fn ($t) => in_array(strtolower($t->slug ?? ''), ['wali_kelas', 'wali-kelas'], true));
        $jumlahSiswaBinaan = $waliKelasRow
            ? DB::table('siswa')->where('id_kelas', $waliKelasRow->id)->where('status', 'Aktif')->count()
            : 0;

        $todayLogs = DB::table('absensi')
            ->where('id_gtk', $gtkId)
            ->where('tanggal', now()->toDateString())
            ->orderBy('jam', 'asc')
            ->get();

        $todayMasuk = $todayLogs->firstWhere('jenis', 'Masuk');
        $todayPulang = $todayLogs->firstWhere('jenis', 'Pulang');

        $profileCompletion = $this->calculateProfileCompletion($gtk);
        $perangkatProgress = $this->calculatePerangkatProgress($gtkId, $activeYear);

        $recentJurnal = DB::table('jurnal_mengajar')
            ->leftJoin('guru_mapel', 'guru_mapel.id', '=', 'jurnal_mengajar.guru_mapel_id')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
            ->where('jurnal_mengajar.gtk_id', $gtkId)
            ->select('jurnal_mengajar.*', 'mata_pelajaran.nama as nama_mapel', 'kelas.nama as nama_kelas')
            ->orderBy('jurnal_mengajar.tanggal', 'desc')
            ->orderBy('jurnal_mengajar.id', 'desc')
            ->limit(6)
            ->get();

        return view('pages.gtk.dashboard', [
            'title' => 'Dashboard GTK',
            'gtk' => $gtk,
            'activeYear' => $activeYear,
            'stats' => $stats,
            'assignedTasks' => $assignedTasks,
            'teachingAssignments' => $teachingAssignments,
            'isWaliKelas' => $isWaliKelas,
            'kelasInfo' => $waliKelasRow,
            'jumlahSiswa' => $jumlahSiswaBinaan,
            'todayLogs' => $todayLogs,
            'todayMasuk' => $todayMasuk,
            'todayPulang' => $todayPulang,
            'profileCompletion' => $profileCompletion,
            'perangkatProgress' => $perangkatProgress,
            'recentJurnal' => $recentJurnal,
        ]);
    }

    public function profile(Request $request)
    {
        $gtk = $this->resolveGtk($request);
        $context = app(\App\Services\GtkProfileService::class)->loadFormContext($gtk);

        return view('pages.gtk.profile', array_merge($context, [
            'title' => 'Profil Saya (Dapodik GTK)',
        ]));
    }

    public function updateProfile(Request $request)
    {
        $gtk = $this->resolveGtk($request);
        if (!$gtk) {
            return redirect()->back()->with('error', 'Data GTK tidak ditemukan.');
        }

        $request->validate([
            'nama' => 'required|string|max:150',
            'email' => 'nullable|email|max:150',
            'nik' => 'nullable|string|max:30',
            'foto' => 'nullable|image|max:4096',
        ]);

        app(\App\Services\GtkProfileService::class)->saveProfile($request, (int) $gtk->id, false);

        $this->logGtkActivity('update_gtk_profile', 'Memperbarui profil & dokumen Dapodik GTK');

        return redirect()
            ->back()
            ->with('active_tab', $request->input('active_tab', 'identitas'))
            ->with('success', 'Profil GTK, riwayat, dan berkas dokumen berhasil diperbarui.');
    }

    public function activityLog(Request $request)
    {
        $userId = auth()->id();
        $logs = DB::table('activity_logs')
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->orderBy('id', 'desc')
            ->paginate(10);

        return view('pages.gtk.activity_log', [
            'title' => 'Riwayat Aktivitas GTK',
            'logs' => $logs,
        ]);
    }

    public function materi(Request $request)
    {
        $gtk = $this->resolveGtk($request);
        $activeYear = $this->activeYear();

        $materi = DB::table('materi_belajar')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'materi_belajar.mata_pelajaran_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'materi_belajar.kelas_id')
            ->when($gtk && !auth()->user()?->isAdmin(), fn ($q) => $q->where('materi_belajar.gtk_id', $gtk->id))
            ->select('materi_belajar.*', 'mata_pelajaran.nama as nama_mapel', 'kelas.nama as nama_kelas')
            ->orderBy('materi_belajar.id', 'desc')
            ->paginate(10);

        $mapelList = DB::table('mata_pelajaran')
            ->whereRaw("LOWER(COALESCE(status, 'aktif')) IN ('aktif','active')")
            ->orderBy('nama')
            ->get();

        $kelasList = DB::table('kelas')
            ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get();

        return view('pages.gtk.materi', [
            'title' => 'Materi Belajar (LMS Siswa)',
            'gtk' => $gtk,
            'activeYear' => $activeYear,
            'materi' => $materi,
            'mapelList' => $mapelList,
            'kelasList' => $kelasList,
        ]);
    }

    public function storeMateri(Request $request)
    {
        if ($request->filled('update_id')) {
            return $this->updateMateri($request, $request->input('update_id'));
        }

        $gtk = $this->resolveGtk($request);
        $v = $request->validate([
            'judul' => 'required|string|max:255',
            'mata_pelajaran_id' => 'required|integer',
            'kelas_id' => 'nullable|integer',
            'tipe' => 'nullable|string|max:30',
            'deskripsi' => 'nullable|string',
            'link_url' => 'nullable|string|max:500',
            'file_materi' => 'nullable|file|max:20480',
        ]);

        $filePath = null;
        if ($request->hasFile('file_materi') && $request->file('file_materi')->isValid()) {
            $dir = public_path('uploads/materi_belajar');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $name = time() . '_' . Str::random(8) . '.' . $request->file('file_materi')->getClientOriginalExtension();
            $request->file('file_materi')->move($dir, $name);
            $filePath = 'uploads/materi_belajar/' . $name;
        }

        $tipe = $v['tipe'] ?? ($filePath ? 'File' : (!empty($v['link_url']) ? 'Link' : 'File'));

        DB::table('materi_belajar')->insert([
            'gtk_id' => $gtk->id ?? null,
            'mata_pelajaran_id' => $v['mata_pelajaran_id'],
            'kelas_id' => !empty($v['kelas_id']) ? $v['kelas_id'] : null,
            'judul' => $v['judul'],
            'deskripsi' => $v['deskripsi'] ?? null,
            'tipe' => $tipe,
            'file_path' => $filePath,
            'link_url' => $v['link_url'] ?? null,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->logGtkActivity('upload_materi', 'Mengunggah materi LMS: ' . $v['judul']);

        return redirect()->back()->with('success', 'Materi belajar berhasil ditambahkan.');
    }

    public function updateMateri(Request $request, $id)
    {
        $gtk = $this->resolveGtk($request);
        $materi = DB::table('materi_belajar')->where('id', $id)->first();

        if (!$materi || ($gtk && !auth()->user()?->isAdmin() && (int) $materi->gtk_id !== (int) $gtk->id)) {
            return redirect()->back()->with('error', 'Materi tidak ditemukan atau akses ditolak.');
        }

        $v = $request->validate([
            'judul' => 'required|string|max:255',
            'mata_pelajaran_id' => 'required|integer',
            'kelas_id' => 'nullable|integer',
            'tipe' => 'nullable|string|max:30',
            'deskripsi' => 'nullable|string',
            'link_url' => 'nullable|string|max:500',
            'file_materi' => 'nullable|file|max:20480',
        ]);

        $update = [
            'mata_pelajaran_id' => $v['mata_pelajaran_id'],
            'kelas_id' => !empty($v['kelas_id']) ? $v['kelas_id'] : null,
            'judul' => $v['judul'],
            'deskripsi' => $v['deskripsi'] ?? null,
            'tipe' => $v['tipe'] ?? $materi->tipe,
            'link_url' => $v['link_url'] ?? null,
            'updated_at' => now(),
        ];

        if ($request->hasFile('file_materi') && $request->file('file_materi')->isValid()) {
            $dir = public_path('uploads/materi_belajar');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $name = time() . '_' . Str::random(8) . '.' . $request->file('file_materi')->getClientOriginalExtension();
            $request->file('file_materi')->move($dir, $name);
            $update['file_path'] = 'uploads/materi_belajar/' . $name;
        }

        DB::table('materi_belajar')->where('id', $id)->update($update);
        $this->logGtkActivity('update_materi', 'Memperbarui materi LMS: ' . $v['judul']);

        return redirect()->back()->with('success', 'Materi belajar berhasil diperbarui.');
    }

    public function deleteMateri(Request $request, $id)
    {
        $gtk = $this->resolveGtk($request);
        $materi = DB::table('materi_belajar')->where('id', $id)->first();

        if (!$materi || ($gtk && !auth()->user()?->isAdmin() && (int) $materi->gtk_id !== (int) $gtk->id)) {
            return redirect()->back()->with('error', 'Materi tidak ditemukan atau akses ditolak.');
        }

        DB::table('materi_belajar')->where('id', $id)->delete();
        $this->logGtkActivity('delete_materi', 'Menghapus materi LMS: ' . ($materi->judul ?? '#' . $id));

        return redirect()->back()->with('success', 'Materi belajar berhasil dihapus.');
    }

    private function getAssignedTasks(int $gtkId)
    {
        if (!$gtkId || !Schema::hasTable('gtk_tugas') || !Schema::hasTable('tugas_tambahan')) {
            return collect();
        }

        return DB::table('gtk_tugas')
            ->join('tugas_tambahan', 'tugas_tambahan.id', '=', 'gtk_tugas.tugas_tambahan_id')
            ->where('gtk_tugas.gtk_id', $gtkId)
            ->select('tugas_tambahan.*')
            ->distinct()
            ->get();
    }

    private function calculateProfileCompletion(?object $gtk): array
    {
        if (!$gtk) {
            return ['percentage' => 0, 'completed' => 0, 'total' => 27, 'remaining' => 27];
        }

        $essentialFields = [
            'nama', 'nip', 'nik', 'tempat_lahir', 'tanggal_lahir', 'jk',
            'agama', 'hp', 'email', 'nuptk', 'alamat_jalan', 'rt', 'rw',
            'desa_kelurahan', 'kecamatan', 'kode_pos', 'npwp', 'no_kk',
            'sk_pengangkatan', 'tmt_pengangkatan', 'status_kepegawaian',
        ];

        $documentFields = [
            'file_ktp', 'file_kk', 'file_npwp', 'file_ijazah_s1', 'file_sk_pangkat',
        ];

        $total = count($essentialFields) + count($documentFields) + 1;
        $completed = 0;

        foreach ($essentialFields as $f) {
            if (!empty($gtk->{$f})) {
                $completed++;
            }
        }
        foreach ($documentFields as $df) {
            if (!empty($gtk->{$df})) {
                $completed++;
            }
        }

        if (Schema::hasTable('gtk_pendidikan') && DB::table('gtk_pendidikan')->where('gtk_id', $gtk->id)->exists()) {
            $completed++;
        }

        $percentage = $total > 0 ? (int) round(($completed / $total) * 100) : 0;

        return [
            'percentage' => min(100, $percentage),
            'completed' => $completed,
            'total' => $total,
            'remaining' => max(0, $total - $completed),
        ];
    }

    private function calculatePerangkatProgress(int $gtkId, ?object $activeYear): array
    {
        $requiredTypes = [
            'Program Tahunan (Prota)',
            'Program Semester (Promes)',
            'ATP (Alur Tujuan Pembelajaran)',
            'Modul Ajar (MA)',
            'KKTP',
        ];

        if (!$gtkId) {
            return [
                'percentage' => 0,
                'completed' => 0,
                'total' => count($requiredTypes),
                'required_types' => $requiredTypes,
                'uploaded_types' => [],
            ];
        }

        $uploadedRaw = DB::table('perangkat_pembelajaran')
            ->where('gtk_id', $gtkId)
            ->when($activeYear, fn ($q) => $q->where(fn ($sub) => $sub->where('tahun_ajaran_id', $activeYear->id)->orWhereNull('tahun_ajaran_id')))
            ->pluck('jenis_perangkat')
            ->map(fn ($v) => trim((string) $v))
            ->unique()
            ->values()
            ->all();

        $matched = [];
        foreach ($requiredTypes as $req) {
            if (in_array($req, $uploadedRaw, true)) {
                $matched[] = $req;
                continue;
            }
            // Match common aliases
            foreach ($uploadedRaw as $up) {
                $upLow = strtolower($up);
                if (
                    (str_contains($req, 'Prota') && str_contains($upLow, 'prota')) ||
                    (str_contains($req, 'Promes') && str_contains($upLow, 'promes')) ||
                    (str_contains($req, 'ATP') && (str_contains($upLow, 'atp') || str_contains($upLow, 'silabus'))) ||
                    (str_contains($req, 'Modul Ajar') && (str_contains($upLow, 'modul ajar') || str_contains($upLow, 'rpp'))) ||
                    (str_contains($req, 'KKTP') && (str_contains($upLow, 'kktp') || str_contains($upLow, 'kkm')))
                ) {
                    $matched[] = $req;
                    break;
                }
            }
        }

        $matched = array_values(array_unique($matched));
        $total = count($requiredTypes);
        $completed = count($matched);

        return [
            'percentage' => $total > 0 ? (int) round(($completed / $total) * 100) : 0,
            'completed' => $completed,
            'total' => $total,
            'required_types' => $requiredTypes,
            'uploaded_types' => $matched,
        ];
    }

    private function syncGtkHistoryTable(
        Request $request,
        int $gtkId,
        string $inputKey,
        string $tableName,
        string $requiredField,
        array $allowedColumns
    ): void {
        if (!$request->has($inputKey) || !Schema::hasTable($tableName)) {
            return;
        }

        $rows = $request->input($inputKey);
        if (!is_array($rows)) {
            return;
        }

        $tableColumns = Schema::getColumnListing($tableName);
        DB::table($tableName)->where('gtk_id', $gtkId)->delete();

        foreach ($rows as $row) {
            if (!is_array($row) || empty(trim((string) ($row[$requiredField] ?? '')))) {
                continue;
            }

            $insert = ['gtk_id' => $gtkId];
            foreach ($allowedColumns as $col) {
                if (in_array($col, $tableColumns, true) && array_key_exists($col, $row)) {
                    $val = $row[$col];
                    $insert[$col] = ($val === '') ? null : $val;
                }
            }
            DB::table($tableName)->insert($insert);
        }
    }

    private function queryGtkJadwal(?object $gtk, ?object $activeYear)
    {
        return DB::table('jadwal_pelajaran')
            ->join('guru_mapel', 'guru_mapel.id', '=', 'jadwal_pelajaran.guru_mapel_id')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
            ->leftJoin('gtk', 'gtk.id', '=', 'guru_mapel.gtk_id')
            ->when($gtk && !auth()->user()?->isAdmin(), fn ($q) => $q->where('guru_mapel.gtk_id', $gtk->id))
            ->when($activeYear, fn ($q) => $q->where('guru_mapel.tahun_ajaran_id', $activeYear->id))
            ->select(
                'jadwal_pelajaran.*',
                'mata_pelajaran.nama as nama_mapel',
                'mata_pelajaran.kode as kode_mapel',
                'kelas.nama as nama_kelas',
                'gtk.nama as nama_guru'
            )
            ->orderByRaw("FIELD(jadwal_pelajaran.hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu')")
            ->orderBy('jadwal_pelajaran.jam_mulai')
            ->get();
    }

    private function logGtkActivity(string $action, string $description): void
    {
        if (!Schema::hasTable('activity_logs')) {
            return;
        }
        try {
            DB::table('activity_logs')->insert([
                'user_id' => auth()->id(),
                'action' => $action,
                'description' => $description,
                'ip_address' => request()->ip(),
                'user_agent' => substr((string) request()->userAgent(), 0, 250),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // ignore logging failures
        }
    }
}
