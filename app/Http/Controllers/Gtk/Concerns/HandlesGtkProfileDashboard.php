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
            'jurnal' => DB::table('jurnal_mengajar')
                ->where('gtk_id', $gtkId)
                ->when($activeYear, fn ($q) => $q->whereIn('guru_mapel_id', $guruMapelIds))
                ->count(),
            'materi' => DB::table('materi_belajar')
                ->where('gtk_id', $gtkId)
                ->when($activeYear && Schema::hasColumn('materi_belajar', 'tahun_ajaran_id'), fn ($q) => $q->where(fn ($sub) => $sub->where('tahun_ajaran_id', $activeYear->id)->orWhereNull('tahun_ajaran_id')))
                ->count(),
            'perangkat' => DB::table('perangkat_pembelajaran')
                ->where('gtk_id', $gtkId)
                ->when($activeYear, fn ($q) => $q->where(fn ($sub) => $sub->where('tahun_ajaran_id', $activeYear->id)->orWhereNull('tahun_ajaran_id')))
                ->count(),
            'bimbingan' => DB::table('siswa')
                ->where('guru_wali_id', $gtkId)
                ->where('status', 'Aktif')
                ->when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))
                ->count(),
            'absensi_bulan' => DB::table('absensi')->where('id_gtk', $gtkId)->whereMonth('tanggal', now()->month)->whereYear('tanggal', now()->year)->count(),
        ];

        $assignedTasks = $this->getAssignedTasks($gtkId, $activeYear?->id);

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
            ? DB::table('siswa')
                ->where('id_kelas', $waliKelasRow->id)
                ->where('status', 'Aktif')
                ->when($activeYear && Schema::hasColumn('siswa', 'school_year_id'), fn ($q) => $q->where('school_year_id', $activeYear->id))
                ->count()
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
        return app(\App\Http\Controllers\UserActivityController::class)->index($request, 'gtk');
    }

    public function materi(Request $request)
    {
        $gtk = $this->resolveGtk($request);
        $activeYear = $this->activeYear();
        $isAdmin = (bool) auth()->user()?->isAdmin();
        $yearId = $activeYear?->id;

        // 1. Resolve teaching assignments (guru_mapel) for active school year
        $assignments = collect();
        if (Schema::hasTable('guru_mapel') && Schema::hasTable('mata_pelajaran') && Schema::hasTable('kelas')) {
            $assignments = DB::table('guru_mapel as gm')
                ->join('mata_pelajaran as mp', 'mp.id', '=', 'gm.mata_pelajaran_id')
                ->join('kelas as k', 'k.id', '=', 'gm.kelas_id')
                ->when($yearId && Schema::hasColumn('guru_mapel', 'tahun_ajaran_id'), fn ($q) => $q->where('gm.tahun_ajaran_id', $yearId))
                ->when($gtk && !$isAdmin, fn ($q) => $q->where('gm.gtk_id', $gtk->id))
                ->select('gm.mata_pelajaran_id', 'mp.nama as nama_mapel', 'gm.kelas_id', 'k.nama as nama_kelas', 'k.tingkat')
                ->orderBy('mp.nama')
                ->orderBy('k.tingkat')
                ->orderBy('k.nama')
                ->get();
        }

        // Active student counts per class (strictly scoped to active school year)
        $siswaCountByKelas = Schema::hasTable('siswa')
            ? DB::table('siswa')
                ->where('status', 'Aktif')
                ->when($yearId && Schema::hasColumn('siswa', 'school_year_id'), fn ($q) => $q->where('school_year_id', $yearId))
                ->whereNotNull('id_kelas')
                ->select('id_kelas', DB::raw('COUNT(*) as total'))
                ->groupBy('id_kelas')
                ->pluck('total', 'id_kelas')
                ->map(fn ($v) => (int) $v)
                ->all()
            : [];

        // Mapel & Kelas lists strictly filtered by guru's active teaching assignments (with fallback for Admin / unassigned GTK)
        if ($assignments->isNotEmpty() && !$isAdmin) {
            $mapelIds = $assignments->pluck('mata_pelajaran_id')->unique()->values()->all();
            $kelasIds = $assignments->pluck('kelas_id')->unique()->values()->all();
            $mapelList = DB::table('mata_pelajaran')->whereIn('id', $mapelIds)->orderBy('nama')->get();
            $kelasList = DB::table('kelas')->whereIn('id', $kelasIds)->orderBy('tingkat')->orderBy('nama')->get();
        } else {
            $mapelList = DB::table('mata_pelajaran')
                ->whereRaw("LOWER(COALESCE(status, 'aktif')) IN ('aktif','active')")
                ->orderBy('nama')
                ->get();
            $kelasList = DB::table('kelas')
                ->when($yearId && Schema::hasColumn('kelas', 'tahun_ajaran_id'), fn ($q) => $q->where('tahun_ajaran_id', $yearId))
                ->orderBy('tingkat')
                ->orderBy('nama')
                ->get();
        }

        // Build Mapel -> Kelas cascading map with student counts & normalized Tingkat for Tambah Materi modal
        $normalizeTingkat = static function (?string $rawTingkat, ?string $namaKelas = null): string {
            $t = strtoupper(trim((string) $rawTingkat));
            if ($t === '10') $t = 'X';
            elseif ($t === '11') $t = 'XI';
            elseif ($t === '12') $t = 'XII';
            if ($t !== '') {
                return $t;
            }
            $name = strtoupper(trim((string) $namaKelas));
            if (preg_match('/^(XII|XI|X)\b/', $name, $m)) {
                return $m[1];
            }
            if (preg_match('/^(12|11|10)\b/', $name, $m)) {
                return ['10' => 'X', '11' => 'XI', '12' => 'XII'][$m[1]];
            }
            return 'Lainnya';
        };

        $mapelKelasMap = [];
        foreach ($assignments as $a) {
            $mId = (string) $a->mata_pelajaran_id;
            $kId = (int) $a->kelas_id;
            $mapelKelasMap[$mId][$kId] = [
                'id' => $kId,
                'nama' => (string) $a->nama_kelas,
                'tingkat' => $normalizeTingkat($a->tingkat ?? null, $a->nama_kelas ?? null),
                'siswa_count' => $siswaCountByKelas[$kId] ?? 0,
            ];
        }
        foreach ($mapelKelasMap as $mId => $rows) {
            $mapelKelasMap[$mId] = array_values($rows);
        }

        $allKelasOptions = $kelasList->map(fn ($k) => [
            'id' => (int) $k->id,
            'nama' => (string) $k->nama,
            'tingkat' => $normalizeTingkat($k->tingkat ?? null, $k->nama ?? null),
            'siswa_count' => $siswaCountByKelas[(int) $k->id] ?? 0,
        ])->values()->all();

        $totalSiswaTarget = array_sum(array_map(fn ($k) => $k['siswa_count'], $allKelasOptions));

        // 2. Filtered Materi listing (scoped to active school year's classes + keyword/mapel/kelas/tingkat/semester filters)
        $filterKeyword = trim((string) $request->get('keyword', ''));
        $filterMapel = $request->filled('mata_pelajaran_id') ? (int) $request->get('mata_pelajaran_id') : null;
        $rawFilterKelas = trim((string) $request->get('kelas_id', ''));
        $filterTingkat = str_starts_with($rawFilterKelas, 'tingkat:') ? strtoupper(trim(substr($rawFilterKelas, 8))) : null;
        $filterKelas = (!$filterTingkat && ctype_digit($rawFilterKelas)) ? (int) $rawFilterKelas : null;
        $filterSemester = $this->normalizeMateriSemesterInput($request->get('semester'));
        $hasSemesterCol = Schema::hasColumn('materi_belajar', 'semester');
        $hasTaCol = Schema::hasColumn('materi_belajar', 'tahun_ajaran_id');

        $materiQuery = DB::table('materi_belajar')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'materi_belajar.mata_pelajaran_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'materi_belajar.kelas_id')
            ->when($gtk && !$isAdmin, fn ($q) => $q->where('materi_belajar.gtk_id', $gtk->id))
            ->when($yearId && Schema::hasColumn('kelas', 'tahun_ajaran_id'), function ($q) use ($yearId) {
                $q->where(function ($sub) use ($yearId) {
                    $sub->whereNull('materi_belajar.kelas_id')
                        ->orWhere('kelas.tahun_ajaran_id', $yearId);
                });
            })
            ->when($yearId && $hasTaCol, function ($q) use ($yearId) {
                $q->where(function ($sub) use ($yearId) {
                    $sub->whereNull('materi_belajar.tahun_ajaran_id')
                        ->orWhere('materi_belajar.tahun_ajaran_id', $yearId);
                });
            })
            ->when($filterKeyword !== '', function ($q) use ($filterKeyword) {
                $q->where(function ($sub) use ($filterKeyword) {
                    $sub->where('materi_belajar.judul', 'like', "%{$filterKeyword}%")
                        ->orWhere('materi_belajar.deskripsi', 'like', "%{$filterKeyword}%")
                        ->orWhere('mata_pelajaran.nama', 'like', "%{$filterKeyword}%")
                        ->orWhere('kelas.nama', 'like', "%{$filterKeyword}%");
                });
            })
            ->when($filterMapel, fn ($q) => $q->where('materi_belajar.mata_pelajaran_id', $filterMapel))
            ->when($filterKelas, fn ($q) => $q->where('materi_belajar.kelas_id', $filterKelas))
            ->when($filterTingkat, function ($q) use ($filterTingkat, $kelasList, $normalizeTingkat) {
                $matchingIds = $kelasList
                    ->filter(fn ($k) => $normalizeTingkat($k->tingkat ?? null, $k->nama ?? null) === $filterTingkat)
                    ->pluck('id')
                    ->all();
                $q->whereIn('materi_belajar.kelas_id', $matchingIds ?: [0]);
            })
            ->when($filterSemester && $hasSemesterCol, fn ($q) => $q->where('materi_belajar.semester', $filterSemester));

        $materi = $materiQuery
            ->select('materi_belajar.*', 'mata_pelajaran.nama as nama_mapel', 'kelas.nama as nama_kelas', 'kelas.tingkat as tingkat_kelas')
            ->orderBy('materi_belajar.id', 'desc')
            ->paginate(10)
            ->withQueryString();

        // Count unique students who accessed each materi
        $accessCounts = [];
        $materiIds = collect($materi->items())->pluck('id')->all();
        if (!empty($materiIds) && Schema::hasTable('materi_belajar_log')) {
            $accessCounts = DB::table('materi_belajar_log')
                ->whereIn('materi_id', $materiIds)
                ->select('materi_id', DB::raw('COUNT(DISTINCT siswa_id) as total'))
                ->groupBy('materi_id')
                ->pluck('total', 'materi_id')
                ->map(fn ($v) => (int) $v)
                ->all();
        }

        return view('pages.gtk.materi', [
            'title' => 'Materi Belajar (LMS Siswa)',
            'gtk' => $gtk,
            'activeYear' => $activeYear,
            'materi' => $materi,
            'mapelList' => $mapelList,
            'kelasList' => $kelasList,
            'mapelKelasMap' => $mapelKelasMap,
            'allKelasOptions' => $allKelasOptions,
            'siswaCountByKelas' => $siswaCountByKelas,
            'totalSiswaTarget' => $totalSiswaTarget,
            'accessCounts' => $accessCounts,
            'hasGuruAssignments' => $assignments->isNotEmpty() && !$isAdmin,
            'defaultSemester' => $this->resolveDefaultMateriSemester($activeYear),
        ]);
    }

    public function storeMateri(Request $request)
    {
        if ($request->filled('update_id')) {
            return $this->updateMateri($request, $request->input('update_id'));
        }

        $gtk = $this->resolveGtk($request);
        $activeYear = $this->activeYear();
        $v = $request->validate([
            'judul' => 'required|string|max:255',
            'mata_pelajaran_id' => 'required|integer',
            'kelas_id' => 'nullable|string|max:30',
            'semester' => 'required|in:Ganjil,Genap',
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

        $tipe = strtolower((string) ($v['tipe'] ?? ($filePath ? 'file' : (!empty($v['link_url']) ? 'link' : 'teks'))));
        $rawTarget = trim((string) ($v['kelas_id'] ?? ''));

        $basePayload = [
            'gtk_id' => $gtk->id ?? null,
            'mata_pelajaran_id' => $v['mata_pelajaran_id'],
            'judul' => $v['judul'],
            'deskripsi' => $v['deskripsi'] ?? null,
            'tipe' => $tipe,
            'file_path' => $filePath,
            'link_url' => $v['link_url'] ?? null,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('materi_belajar', 'semester')) {
            $basePayload['semester'] = $v['semester'];
        }
        if ($activeYear && Schema::hasColumn('materi_belajar', 'tahun_ajaran_id')) {
            $basePayload['tahun_ajaran_id'] = (int) $activeYear->id;
        }

        if (str_starts_with($rawTarget, 'tingkat:')) {
            $targetTingkat = strtoupper(trim(substr($rawTarget, 8)));
            $numericAliases = ['X' => ['X', '10'], 'XI' => ['XI', '11'], 'XII' => ['XII', '12']][$targetTingkat] ?? [$targetTingkat];
            $yearId = $activeYear?->id;
            $isAdmin = auth()->user()?->isAdmin() ?? false;

            $kelasIds = collect();
            if ($gtk && !$isAdmin && Schema::hasTable('guru_mapel') && Schema::hasTable('kelas')) {
                $kelasIds = DB::table('guru_mapel as gm')
                    ->join('kelas as k', 'k.id', '=', 'gm.kelas_id')
                    ->where('gm.gtk_id', $gtk->id)
                    ->where('gm.mata_pelajaran_id', $v['mata_pelajaran_id'])
                    ->when($yearId && Schema::hasColumn('guru_mapel', 'tahun_ajaran_id'), fn ($q) => $q->where('gm.tahun_ajaran_id', $yearId))
                    ->where(function ($q) use ($numericAliases, $targetTingkat) {
                        $q->whereIn(DB::raw('UPPER(TRIM(COALESCE(k.tingkat, \'\')))'), $numericAliases)
                          ->orWhere('k.nama', 'like', $targetTingkat . ' %');
                    })
                    ->orderBy('k.nama')
                    ->pluck('k.id');
            }

            if ($kelasIds->isEmpty() && Schema::hasTable('kelas')) {
                $kelasIds = DB::table('kelas')
                    ->when($yearId && Schema::hasColumn('kelas', 'tahun_ajaran_id'), fn ($q) => $q->where('tahun_ajaran_id', $yearId))
                    ->where(function ($q) use ($numericAliases, $targetTingkat) {
                        $q->whereIn(DB::raw('UPPER(TRIM(COALESCE(tingkat, \'\')))'), $numericAliases)
                          ->orWhere('nama', 'like', $targetTingkat . ' %');
                    })
                    ->orderBy('nama')
                    ->pluck('id');
            }

            $uniqueIds = $kelasIds->unique()->values();
            if ($uniqueIds->isEmpty()) {
                return redirect()->back()->with('error', 'Tidak ada kelas target pada Tingkat ' . $targetTingkat . ' untuk mata pelajaran ini.');
            }

            foreach ($uniqueIds as $targetKelasId) {
                $rowPayload = $basePayload;
                $rowPayload['kelas_id'] = (int) $targetKelasId;
                DB::table('materi_belajar')->insert($rowPayload);
            }

            $this->logGtkActivity('upload_materi', 'Mengunggah materi LMS: ' . $v['judul'] . ' (Tingkat ' . $targetTingkat . ', ' . $uniqueIds->count() . ' kelas, Semester ' . $v['semester'] . ')');

            return redirect()->back()->with('success', 'Materi belajar berhasil ditambahkan untuk ' . $uniqueIds->count() . ' kelas Tingkat ' . $targetTingkat . '.');
        }

        $basePayload['kelas_id'] = ($rawTarget !== '' && ctype_digit($rawTarget)) ? (int) $rawTarget : null;
        DB::table('materi_belajar')->insert($basePayload);

        $this->logGtkActivity('upload_materi', 'Mengunggah materi LMS: ' . $v['judul'] . ' (Semester ' . $v['semester'] . ')');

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
            'semester' => 'required|in:Ganjil,Genap',
            'tipe' => 'nullable|string|max:30',
            'deskripsi' => 'nullable|string',
            'link_url' => 'nullable|string|max:500',
            'file_materi' => 'nullable|file|max:20480',
        ]);

        $update = [
            'mata_pelajaran_id' => $v['mata_pelajaran_id'],
            'kelas_id' => !empty($v['kelas_id']) ? (int) $v['kelas_id'] : null,
            'judul' => $v['judul'],
            'deskripsi' => $v['deskripsi'] ?? null,
            'tipe' => strtolower((string) ($v['tipe'] ?? $materi->tipe ?? 'file')),
            'link_url' => $v['link_url'] ?? null,
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('materi_belajar', 'semester')) {
            $update['semester'] = $v['semester'];
        }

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
        $this->logGtkActivity('update_materi', 'Memperbarui materi LMS: ' . $v['judul'] . ' (Semester ' . $v['semester'] . ')');

        return redirect()->back()->with('success', 'Materi belajar berhasil diperbarui.');
    }

    public function uploadMateriImage(Request $request)
    {
        $request->validate(['image' => 'required|image|max:5120']);
        $file = $request->file('image');
        $dir = public_path('uploads/materi_belajar/images');
        $name = \App\Services\ImageOptimizationService::store($file, $dir, time() . '_' . Str::random(8), 1600, 82);

        return response(asset('uploads/materi_belajar/images/' . $name), 200, ['Content-Type' => 'text/plain']);
    }

    private function normalizeMateriSemesterInput(?string $raw): ?string
    {
        $val = strtolower(trim((string) $raw));
        if ($val === '') {
            return null;
        }
        if (str_contains($val, 'genap') || $val === '2') {
            return 'Genap';
        }
        if (str_contains($val, 'ganjil') || $val === '1') {
            return 'Ganjil';
        }
        return null;
    }

    private function resolveDefaultMateriSemester(?object $activeYear): string
    {
        return $this->normalizeMateriSemesterInput($activeYear->semester ?? null) ?? 'Ganjil';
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

    private function getAssignedTasks(int $gtkId, ?int $activeYearId = null)
    {
        if (!$gtkId || !Schema::hasTable('gtk_tugas') || !Schema::hasTable('tugas_tambahan')) {
            return collect();
        }

        $query = DB::table('gtk_tugas')
            ->join('tugas_tambahan', 'tugas_tambahan.id', '=', 'gtk_tugas.tugas_tambahan_id')
            ->where('gtk_tugas.gtk_id', $gtkId);

        if ($activeYearId && Schema::hasColumn('gtk_tugas', 'tahun_ajaran_id')) {
            $hasActiveTasks = (clone $query)->where('gtk_tugas.tahun_ajaran_id', $activeYearId)->exists();
            if ($hasActiveTasks) {
                $query->where('gtk_tugas.tahun_ajaran_id', $activeYearId);
            } else {
                $query->where(fn ($q) => $q->whereNull('gtk_tugas.tahun_ajaran_id')->orWhere('gtk_tugas.tahun_ajaran_id', $activeYearId));
            }
        }

        return $query->select('tugas_tambahan.*')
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
        \App\Services\ActivityLogService::log($action, $description);
    }
}
