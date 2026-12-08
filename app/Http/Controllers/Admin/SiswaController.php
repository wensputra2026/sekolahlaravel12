<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Siswa;
use App\Models\Kelas;
use App\Models\Gtk;
use App\Models\MataPelajaran;
use App\Models\TahunAjaran;
use App\Services\DapodikImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SiswaController extends Controller
{
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 10);
        $limit = ($perPage === 'all') ? 1000 : (int) $perPage;

        $activeYear = TahunAjaran::current()
                    ?? TahunAjaran::latest('id')->first();
        $tahunAjaranAll = TahunAjaran::orderBy('year', 'desc')->orderBy('id', 'desc')->get();

        $selectedYearId = $request->get('school_year_id', $activeYear?->id);
        $selectedStatus = $request->get('status', 'Aktif');

        $query = Siswa::query()->with(['kelas', 'guruWali']);

        if ($selectedYearId && $selectedYearId !== 'all') {
            $query->where('school_year_id', $selectedYearId);
        }

        if ($selectedStatus && $selectedStatus !== 'all') {
            $query->where('status', $selectedStatus);
        }

        if ($request->filled('id_kelas')) {
            $query->where('id_kelas', $request->id_kelas);
        }

        if ($request->filled('keyword')) {
            $keyword = $request->keyword;
            $query->where(function ($q) use ($keyword) {
                $q->where('nama', 'like', "%{$keyword}%")
                  ->orWhere('nisn', 'like', "%{$keyword}%")
                  ->orWhere('nipd', 'like', "%{$keyword}%");
            });
        }

        $siswa = $query->orderBy('nama', 'asc')->paginate($limit)->withQueryString();

        $photoMap = \App\Services\PhotoSyncService::batchResolveSiswaPhotos($siswa->items());
        foreach ($siswa->items() as $item) {
            $item->effective_foto = $photoMap[(int) $item->id] ?? ($item->foto ?? null);
        }

        $filterYearForKelas = ($selectedYearId && $selectedYearId !== 'all') ? $selectedYearId : $activeYear?->id;
        $kelasList = Kelas::query()
            ->when($filterYearForKelas, fn ($q) => $q->where('tahun_ajaran_id', $filterYearForKelas))
            ->whereRaw("LOWER(COALESCE(status, 'aktif')) NOT IN ('nonaktif', 'inactive')")
            ->orderBy('nama', 'asc')
            ->get();

        return view('pages.admin.master.siswa.index', [
            'title' => 'Data Siswa',
            'siswa' => $siswa,
            'kelasList' => $kelasList,
            'selected_kelas' => $request->id_kelas,
            'selected_year' => $selectedYearId,
            'selected_status' => $selectedStatus,
            'tahun_ajaran_all' => $tahunAjaranAll,
            'keyword' => $request->keyword,
            'perPage' => $perPage,
            'active_year' => $activeYear,
        ]);
    }

    protected function loadReferences(): array
    {
        $fetchRef = function (string $table, array $fallback) {
            if (Schema::hasTable($table)) {
                $rows = DB::table($table)->get();
                if ($rows->isNotEmpty()) {
                    return $rows;
                }
            }
            return collect($fallback)->map(fn ($nama) => (object) ['id' => $nama, 'nama' => $nama]);
        };

        return [
            'agama_list' => $fetchRef('agama', ['Kristen Protestan', 'Katolik', 'Islam', 'Hindu', 'Buddha', 'Konghucu']),
            'pekerjaan_list' => $fetchRef('pekerjaan', ['Tidak Bekerja', 'Petani', 'Nelayan', 'Peternak', 'PNS/TNI/Polri', 'Karyawan Swasta', 'Pedagang Kecil', 'Wiraswasta', 'Wirausaha', 'Buruh', 'Pensiunan', 'Sudah Meninggal', 'Lainnya']),
            'penghasilan_list' => $fetchRef('penghasilan', ['Kurang dari Rp. 500,000', 'Rp. 500,000 - Rp. 999,999', 'Rp. 1,000,000 - Rp. 1,999,999', 'Rp. 2,000,000 - Rp. 4,999,999', 'Rp. 5,000,000 - Rp. 20,000,000', 'Lebih dari Rp. 20,000,000', 'Tidak Berpenghasilan']),
            'jenjang_pendidikan_list' => $fetchRef('jenjang_pendidikan', ['Tidak Sekolah', 'Putus SD', 'SD / Sederajat', 'SMP / Sederajat', 'SMA / Sederajat', 'D1', 'D2', 'D3', 'D4 / S1', 'S2', 'S3']),
            'jenis_tinggal_list' => $fetchRef('jenis_tinggal', ['Bersama Orang Tua', 'Wali', 'Kost', 'Asrama', 'Panti Asuhan', 'Pesantren', 'Lainnya']),
            'moda_transportasi_list' => $fetchRef('moda_transportasi', ['Jalan Kaki', 'Angkutan Umum / Bus / Pete-pete', 'Mobil / Bus Antar Jemput', 'Kereta Api', 'Ojek', 'Andong / Bendi / Sado / Dokar', 'Perahu Penyebrangan / Rakit / Getek', 'Kuda', 'Sepeda', 'Sepeda Motor', 'Mobil Pribadi', 'Lainnya']),
            'kebutuhan_khusus_list' => $fetchRef('kebutuhan_khusus', ['Tidak', 'Netra (A)', 'Rungu (B)', 'Grahita Ringan (C)', 'Grahita Sedang (C1)', 'Daksa Ringan (D)', 'Daksa Sedang (D1)', 'Laras (E)', 'Wicara (F)', 'Tuna Ganda (G)', 'Hiperaktif (H)', 'Cerdas Istimewa (I)', 'Bakat Istimewa (J)', 'Kesulitan Belajar (K)']),
            'alasan_keluar_list' => $fetchRef('alasan_keluar', ['Lulus', 'Mutasi / Pindah', 'Dikeluarkan', 'Mengundurkan Diri', 'Putus Sekolah', 'Wafat', 'Hilang']),
            'gtk_list' => Gtk::orderBy('nama', 'asc')->get(),
        ];
    }

    public function create()
    {
        $activeYear = TahunAjaran::current();
        $kelasList = Kelas::query()
            ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
            ->orderBy('nama', 'asc')
            ->get();

        return view('pages.admin.master.siswa.form', array_merge([
            'title' => 'Tambah Data Siswa',
            'kelasList' => $kelasList,
            'active_year' => $activeYear,
            'history' => collect(),
            'effective_foto' => null,
            'account' => null,
            'completion' => ['percent' => 0, 'filled' => 0, 'total' => 12],
        ], $this->loadReferences()));
    }

    public function store(Request $request)
    {
        $activeYear = TahunAjaran::current();
        $yearId = $activeYear?->id;

        $request->validate([
            'nama' => 'required|string|max:150',
            'nisn' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('siswa', 'nisn')->where(fn ($q) => $q->where('school_year_id', $yearId)),
            ],
            'nipd' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('siswa', 'nipd')->where(fn ($q) => $q->where('school_year_id', $yearId)),
            ],
            'jk' => 'required|in:L,P',
            'id_kelas' => 'nullable|integer',
            'status' => 'nullable|in:Aktif,Keluar,Lulus,Pindah',
            'foto' => 'nullable|image|max:2048',
        ], [
            'nisn.unique' => 'NISN sudah terdaftar pada Tahun Ajaran aktif.',
            'nipd.unique' => 'NIPD sudah terdaftar pada Tahun Ajaran aktif.',
        ]);

        $payload = $this->extractSiswaPayload($request);
        $payload['school_year_id'] = $yearId;
        $payload['status'] = $payload['status'] ?? 'Aktif';

        $this->handleSiswaUploads($request, $payload);

        if (!empty($payload['id_kelas'])) {
            $kelas = Kelas::find($payload['id_kelas']);
            if ($kelas && Schema::hasColumn('siswa', 'rombel_saat_ini')) {
                $payload['rombel_saat_ini'] = $kelas->nama;
            }
        }

        $created = Siswa::create($payload);
        if (!empty($created->foto)) {
            \App\Services\PhotoSyncService::syncSiswaPhoto((int) $created->id, $created->foto);
        }
        if ($request->boolean('create_account')) {
            $this->ensureSiswaUserAccount($created);
        }

        return redirect()->route('admin.master.siswa.index')->with('success', 'Data Siswa berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $siswa = Siswa::findOrFail($id);
        $activeYear = TahunAjaran::current();
        $kelasList = Kelas::query()
            ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
            ->orderBy('nama', 'asc')
            ->get();

        // Class history across school years
        $history = collect();
        if (!empty($siswa->nipd) || !empty($siswa->nisn)) {
            $history = DB::table('siswa')
                ->leftJoin('kelas', 'kelas.id', '=', 'siswa.id_kelas')
                ->leftJoin('school_years as sy_direct', 'sy_direct.id', '=', 'siswa.school_year_id')
                ->leftJoin('school_years as sy_kelas', 'sy_kelas.id', '=', 'kelas.tahun_ajaran_id')
                ->select(
                    'siswa.id',
                    'siswa.id_kelas',
                    'siswa.school_year_id as ta_id',
                    'kelas.nama as nama_kelas',
                    'kelas.tingkat',
                    DB::raw('COALESCE(sy_direct.year, sy_kelas.year) as tahun_ajaran'),
                    DB::raw('COALESCE(sy_direct.semester, sy_kelas.semester) as semester'),
                    'siswa.status'
                )
                ->where(function ($q) use ($siswa) {
                    if (!empty($siswa->nipd)) {
                        $q->where('siswa.nipd', $siswa->nipd);
                    }
                    if (!empty($siswa->nisn)) {
                        $q->orWhere('siswa.nisn', $siswa->nisn);
                    }
                })
                ->orderByDesc('tahun_ajaran')
                ->get();
        }

        $effectiveFoto = \App\Services\PhotoSyncService::resolveSiswaPhoto($siswa);
        $account = $this->resolveSiswaAccount($siswa);
        $completion = $this->calculateSiswaCompletion($siswa, $effectiveFoto);

        return view('pages.admin.master.siswa.form', array_merge([
            'title' => 'Edit Data Siswa',
            'siswa' => $siswa,
            'kelasList' => $kelasList,
            'active_year' => $activeYear,
            'history' => $history,
            'effective_foto' => $effectiveFoto,
            'account' => $account,
            'completion' => $completion,
        ], $this->loadReferences()));
    }

    public function update(Request $request, $id)
    {
        $siswa = Siswa::findOrFail($id);
        $yearId = $siswa->school_year_id;

        $request->validate([
            'nama' => 'required|string|max:150',
            'nisn' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('siswa', 'nisn')->where(fn ($q) => $q->where('school_year_id', $yearId))->ignore($id),
            ],
            'nipd' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('siswa', 'nipd')->where(fn ($q) => $q->where('school_year_id', $yearId))->ignore($id),
            ],
            'jk' => 'required|in:L,P',
            'id_kelas' => 'nullable|integer',
            'status' => 'nullable|in:Aktif,Keluar,Lulus,Pindah,Nonaktif',
            'foto' => 'nullable|image|max:4096',
        ], [
            'nisn.unique' => 'NISN sudah terdaftar pada Tahun Ajaran ini.',
            'nipd.unique' => 'NIPD sudah terdaftar pada Tahun Ajaran ini.',
        ]);

        $payload = $this->extractSiswaPayload($request);
        $this->handleSiswaUploads($request, $payload, $siswa);

        if ($request->boolean('hapus_foto') && !$request->hasFile('foto')) {
            $oldRel = \App\Services\PhotoSyncService::resolveExistingRelativePath($siswa->foto ?? null, 'siswa');
            if ($oldRel && str_starts_with($oldRel, 'uploads/siswa/') && is_file(public_path($oldRel))) {
                @unlink(public_path($oldRel));
            }
            $payload['foto'] = null;
        }

        if (!empty($payload['id_kelas'])) {
            $kelas = Kelas::find($payload['id_kelas']);
            if ($kelas && Schema::hasColumn('siswa', 'rombel_saat_ini')) {
                $payload['rombel_saat_ini'] = $kelas->nama;
            }
        }

        $siswa->update($payload);

        if ($request->hasFile('foto') || $request->boolean('hapus_foto')) {
            \App\Services\PhotoSyncService::syncSiswaPhoto((int) $siswa->id, $payload['foto'] ?? null);
        }

        if ($request->boolean('reset_password_nisn')) {
            $this->resetSiswaPasswordToNisn($siswa);
        } elseif ($request->boolean('create_account')) {
            $this->ensureSiswaUserAccount($siswa);
        }

        $activeTab = $request->input('active_tab', 'identitas');

        return redirect()->route('admin.master.siswa.edit', $siswa->id)
            ->with('success', 'Data & foto Siswa berhasil diperbarui.')
            ->with('active_tab', $activeTab);
    }

    protected function resolveSiswaAccount(Siswa $siswa): ?object
    {
        if (!Schema::hasTable('users')) {
            return null;
        }
        $siblingIds = \App\Services\PhotoSyncService::siblingSiswaIds($siswa);
        $nisn = trim((string) ($siswa->nisn ?? ''));
        $nipd = trim((string) ($siswa->nipd ?? ''));
        $hasUsername = Schema::hasColumn('users', 'username');

        return DB::table('users')
            ->where(function ($q) use ($siswa, $siblingIds, $nisn, $nipd, $hasUsername) {
                $hasCond = false;
                if (!empty($siswa->user_id)) {
                    $q->where('id', (int) $siswa->user_id);
                    $hasCond = true;
                }
                if (!empty($siblingIds)) {
                    $hasCond ? $q->orWhereIn('id_siswa', $siblingIds) : $q->whereIn('id_siswa', $siblingIds);
                    $hasCond = true;
                }
                if ($nisn !== '') {
                    $q->orWhere(function ($sq) use ($nisn, $hasUsername) {
                        $sq->where('role', 'siswa')->where(function ($m) use ($nisn, $hasUsername) {
                            $m->where('email', $nisn)->orWhere('email', 'like', $nisn . '@%');
                            if ($hasUsername) {
                                $m->orWhere('username', $nisn);
                            }
                        });
                    });
                    $hasCond = true;
                }
                if ($nipd !== '' && $hasUsername) {
                    $q->orWhere(fn ($sq) => $sq->where('role', 'siswa')->where('username', $nipd));
                    $hasCond = true;
                }
                if (!$hasCond) {
                    $q->whereRaw('1 = 0');
                }
            })
            ->orderByDesc('id')
            ->first();
    }

    protected function ensureSiswaUserAccount(Siswa $siswa): void
    {
        if (!Schema::hasTable('users') || $this->resolveSiswaAccount($siswa)) {
            return;
        }
        $nisn = trim((string) ($siswa->nisn ?: $siswa->nipd ?: ''));
        if ($nisn === '') {
            return;
        }
        $email = trim((string) ($siswa->email ?? '')) ?: ($nisn . '@siswa.smanben.sch.id');
        if (DB::table('users')->where('email', $email)->exists()) {
            $email = $nisn . '.' . $siswa->id . '@siswa.smanben.sch.id';
        }
        $insert = [
            'name' => $siswa->nama ?: ('Siswa ' . $nisn),
            'email' => $email,
            'password' => \Illuminate\Support\Facades\Hash::make($nisn),
            'role' => 'siswa',
            'id_siswa' => $siswa->id,
            'photo' => \App\Services\PhotoSyncService::resolveSiswaPhoto($siswa),
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('users', 'username')) {
            $insert['username'] = $nisn;
        }
        if (Schema::hasColumn('users', 'password_plain')) {
            $insert['password_plain'] = $nisn;
        }
        if (Schema::hasColumn('users', 'must_change_password')) {
            $insert['must_change_password'] = 1;
        }
        $uid = DB::table('users')->insertGetId($insert);
        if (Schema::hasColumn('siswa', 'user_id')) {
            DB::table('siswa')->where('id', $siswa->id)->update(['user_id' => $uid]);
        }
    }

    protected function resetSiswaPasswordToNisn(Siswa $siswa): void
    {
        $account = $this->resolveSiswaAccount($siswa);
        $nisn = trim((string) ($siswa->nisn ?: $siswa->nipd ?: ''));
        if (!$account || $nisn === '') {
            return;
        }
        $update = [
            'password' => \Illuminate\Support\Facades\Hash::make($nisn),
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('users', 'password_plain')) {
            $update['password_plain'] = $nisn;
        }
        if (Schema::hasColumn('users', 'must_change_password')) {
            $update['must_change_password'] = 1;
        }
        DB::table('users')->where('id', $account->id)->update($update);
    }

    protected function calculateSiswaCompletion(Siswa $siswa, ?string $effectiveFoto): array
    {
        $fields = [
            !empty($siswa->nama),
            !empty($siswa->nisn),
            !empty($siswa->nik),
            !empty($siswa->tempat_lahir) && !empty($siswa->tanggal_lahir),
            !empty($siswa->agama),
            !empty($siswa->alamat),
            !empty($siswa->hp) || !empty($siswa->telepon),
            !empty($siswa->ayah_nama) || !empty($siswa->ibu_nama),
            !empty($siswa->id_kelas),
            !empty($effectiveFoto),
            !empty($siswa->file_kk),
            !empty($siswa->ijazah_smp) || !empty($siswa->ijazah_sd),
        ];
        $filled = count(array_filter($fields));
        $total = count($fields);
        return [
            'filled' => $filled,
            'total' => $total,
            'percent' => $total > 0 ? (int) round(($filled / $total) * 100) : 0,
        ];
    }

    protected function extractSiswaPayload(Request $request): array
    {
        $input = $request->except(['_token', '_method', 'active_tab', 'hapus_foto', 'reset_password_nisn', 'create_account', 'foto', 'ijazah_sd', 'ijazah_smp', 'ijazah_sma', 'skl', 'e_ijazah', 'file_kk', 'file_sktm', 'file_slip_gaji', 'file_bansos']);

        // Normalize parent field aliases (both nama_ayah and ayah_nama conventions)
        $aliases = [
            'nama_ayah' => 'ayah_nama',
            'nik_ayah' => 'ayah_nik',
            'tahun_lahir_ayah' => 'ayah_tahun_lahir',
            'jenjang_pendidikan_ayah' => 'ayah_jenjang_pendidikan',
            'pekerjaan_ayah' => 'ayah_pekerjaan',
            'penghasilan_ayah' => 'ayah_penghasilan',
            'kebutuhan_khusus_ayah' => 'ayah_kebutuhan_khusus',
            'nama_ibu' => 'ibu_nama',
            'nik_ibu' => 'ibu_nik',
            'tahun_lahir_ibu' => 'ibu_tahun_lahir',
            'jenjang_pendidikan_ibu' => 'ibu_jenjang_pendidikan',
            'pekerjaan_ibu' => 'ibu_pekerjaan',
            'penghasilan_ibu' => 'ibu_penghasilan',
            'kebutuhan_khusus_ibu' => 'ibu_kebutuhan_khusus',
            'nama_wali' => 'wali_nama',
            'nik_wali' => 'wali_nik',
            'tahun_lahir_wali' => 'wali_tahun_lahir',
            'jenjang_pendidikan_wali' => 'wali_jenjang_pendidikan',
            'pekerjaan_wali' => 'wali_pekerjaan',
            'penghasilan_wali' => 'wali_penghasilan',
            'telepon' => 'no_telp',
        ];

        foreach ($aliases as $from => $to) {
            if (array_key_exists($from, $input) && !array_key_exists($to, $input)) {
                $input[$to] = $input[$from];
            }
        }

        if (!empty($input['tempat_tinggal']) && empty($input['jenis_tinggal'])) {
            $input['jenis_tinggal'] = $input['tempat_tinggal'];
        }
        if (!empty($input['moda_transportasi']) && empty($input['alat_transportasi'])) {
            $input['alat_transportasi'] = $input['moda_transportasi'];
        }
        if (!empty($input['tanggal_masuk']) && empty($input['tanggal_registrasi'])) {
            $input['tanggal_registrasi'] = $input['tanggal_masuk'];
        }

        $columns = Schema::hasTable('siswa') ? Schema::getColumnListing('siswa') : [];
        $payload = [];

        foreach ($input as $key => $val) {
            if (empty($columns) || in_array($key, $columns, true)) {
                if (is_array($val)) {
                    $val = implode(',', $val);
                }
                $payload[$key] = ($val === '') ? null : $val;
            }
        }

        return $payload;
    }

    protected function handleSiswaUploads(Request $request, array &$payload, ?Siswa $existing = null): void
    {
        $uploadDir = public_path('uploads/siswa');
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }

        $fileFields = [
            'foto', 'ijazah_sd', 'ijazah_smp', 'ijazah_sma', 'skl', 'e_ijazah',
            'file_kk', 'file_sktm', 'file_slip_gaji', 'file_bansos'
        ];

        $columns = Schema::hasTable('siswa') ? Schema::getColumnListing('siswa') : [];

        foreach ($fileFields as $field) {
            if ($request->hasFile($field)) {
                $file = $request->file($field);
                if ($file && $file->isValid()) {
                    $maxW = $field === 'foto' ? 800 : 1600;
                    $fileName = \App\Services\ImageOptimizationService::store($file, $uploadDir, time() . '_' . $field . '_' . Str::random(8), $maxW, 82);
                    if (empty($columns) || in_array($field, $columns, true)) {
                        $payload[$field] = $fileName;
                    }
                    if ($existing && !empty($existing->{$field}) && file_exists($uploadDir . '/' . $existing->{$field})) {
                        @unlink($uploadDir . '/' . $existing->{$field});
                    }
                }
            }
        }
    }

    public function destroy($id)
    {
        $siswa = Siswa::findOrFail($id);
        $siswa->delete();

        return redirect()->route('admin.master.siswa.index')->with('success', 'Data Siswa berhasil dihapus.');
    }

    public function leger_rapor($id_kelas = null)
    {
        $activeYear = TahunAjaran::current();

        // Get class list for dropdown
        $kelasList = Kelas::query()
            ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
            ->orderBy('nama', 'asc')
            ->get();

        if (!$id_kelas && $kelasList->isNotEmpty()) {
            return redirect()->route('admin.master.siswa.leger_rapor', ['id_kelas' => $kelasList->first()->id]);
        }

        $selectedClass = $id_kelas ? Kelas::with(['waliKelas', 'jurusan'])->find($id_kelas) : null;

        $students = collect();
        $subjects = collect();
        $grades = [];

        if ($selectedClass) {
            $students = Siswa::where('id_kelas', $selectedClass->id)
                ->where('status', 'Aktif')
                ->orderBy('nama', 'asc')
                ->get();

            $subjects = MataPelajaran::whereRaw("LOWER(status) IN ('aktif', 'active')")
                ->orderBy('urutan', 'asc')
                ->orderBy('nama', 'asc')
                ->get();

            // Load grades if table exists
            if (DB::getSchemaBuilder()->hasTable('siswa_nilai_rapor')) {
                $rawGrades = DB::table('siswa_nilai_rapor')
                    ->whereIn('siswa_id', $students->pluck('id'))
                    ->get();

                foreach ($rawGrades as $g) {
                    $grades[$g->siswa_id][$g->mata_pelajaran_id][$g->semester] = $g->nilai;
                }
            }
        }

        // Max semester based on level: X -> 2, XI -> 4, XII -> 6
        $tingkat = strtoupper($selectedClass?->tingkat ?? 'X');
        $maxSemester = match ($tingkat) {
            'XII', '12' => 6,
            'XI', '11' => 4,
            default => 2,
        };

        return view('pages.admin.master.siswa.leger_rapor', [
            'title' => 'Leger Rapor Siswa',
            'kelasList' => $kelasList,
            'selected_kelas' => $id_kelas,
            'selectedClass' => $selectedClass,
            'students' => $students,
            'subjects' => $subjects,
            'grades' => $grades,
            'maxSemester' => $maxSemester,
            'active_year' => $activeYear,
        ]);
    }

    public function bulkDelete(Request $request)
    {
        $ids = $request->input('ids', []);
        if (is_string($ids)) {
            $ids = array_filter(explode(',', $ids));
        }
        if (empty($ids)) {
            return redirect()->back()->with('error', 'Tidak ada siswa yang dipilih.');
        }

        Siswa::whereIn('id', $ids)->delete();
        return redirect()->route('admin.master.siswa.index')->with('success', count($ids) . ' data siswa berhasil dihapus.');
    }

    public function import_view()
    {
        return view('pages.admin.master.shared.import', [
            'title' => 'Import Data Siswa',
            'subtitle' => 'Impor massal data peserta didik dari file Excel (.xlsx).',
            'moduleLabel' => 'Data Siswa',
            'backUrl' => route('admin.master.siswa.index'),
            'templateUrl' => route('admin.master.siswa.download_template'),
            'importUrl' => route('admin.master.siswa.import'),
            'headers' => ['Nama Siswa', 'NISN', 'NIPD', 'JK (L/P)', 'Nama Kelas', 'Tempat Lahir', 'Tanggal Lahir (YYYY-MM-DD)', 'Agama', 'Status'],
            'notes' => [
                'Nama Siswa wajib diisi. Jika NISN sudah terdaftar pada tahun ajaran aktif, data akan diperbarui.',
                'Nama Kelas dicocokkan dengan nama kelas pada Tahun Ajaran aktif.',
            ],
        ]);
    }

    public function download_template()
    {
        return \App\Support\ExcelHelper::download(
            'template_siswa.xlsx',
            ['Nama Siswa', 'NISN', 'NIPD', 'JK', 'Nama Kelas', 'Tempat Lahir', 'Tanggal Lahir', 'Agama', 'Status'],
            [
                ['Andi Pratama', '0081234567', '2025001', 'L', 'X-A', 'Soe', '2009-05-12', 'Kristen', 'Aktif'],
            ],
            'Template Siswa'
        );
    }

    public function import(Request $request)
    {
        $request->validate(['file_excel' => 'required|file|max:20480']);
        $activeYear = TahunAjaran::current();
        $file = $request->file('file_excel');
        $ext = $file->getClientOriginalExtension();

        /** @var \App\Services\DapodikImportService $dapodik */
        $dapodik = app(\App\Services\DapodikImportService::class);
        $detected = $dapodik->detectType($file->getRealPath(), $ext);
        if (in_array($detected, ['siswa', 'siswa_keluar'], true)) {
            $res = $dapodik->run($file->getRealPath(), $ext, $detected, [
                'dry_run'           => false,
                'school_year_id'    => $activeYear?->id,
                'auto_create_kelas' => true,
            ]);
            return redirect()->route('admin.master.siswa.index')->with(
                'success',
                "Update-Import Dapodik Siswa selesai: {$res['created']} baru, {$res['updated']} diperbarui, {$res['unchanged']} sama, {$res['classes_created']} kelas dibuat."
            );
        }

        $kelasMap = Kelas::query()
            ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
            ->get()
            ->mapWithKeys(fn ($k) => [strtolower(trim($k->nama)) => $k->id]);

        $imported = 0;
        $allRows = \App\Support\ExcelHelper::readRows($file->getRealPath(), $ext);
        foreach (array_slice($allRows, 1) as $row) {
            $nama = trim((string) ($row[0] ?? ''));
            if ($nama === '') continue;

            $nisn = trim((string) ($row[1] ?? '')) ?: null;
            $jk = strtoupper(trim((string) ($row[3] ?? 'L')));
            $jk = in_array($jk, ['L', 'P'], true) ? $jk : 'L';
            $kelasKey = strtolower(trim((string) ($row[4] ?? '')));
            $kelasId = $kelasMap[$kelasKey] ?? null;

            $payload = [
                'nama' => $nama,
                'nisn' => $nisn,
                'nipd' => trim((string) ($row[2] ?? '')) ?: null,
                'jk' => $jk,
                'id_kelas' => $kelasId,
                'tempat_lahir' => trim((string) ($row[5] ?? '')) ?: null,
                'tanggal_lahir' => !empty(trim((string) ($row[6] ?? ''))) ? trim((string) $row[6]) : null,
                'agama' => trim((string) ($row[7] ?? '')) ?: null,
                'status' => trim((string) ($row[8] ?? '')) ?: 'Aktif',
                'school_year_id' => $activeYear?->id,
            ];

            if ($nisn) {
                Siswa::updateOrCreate(
                    ['nisn' => $nisn, 'school_year_id' => $activeYear?->id],
                    $payload
                );
            } else {
                Siswa::create($payload);
            }
            $imported++;
        }

        return redirect()->route('admin.master.siswa.index')->with('success', "Berhasil mengimpor {$imported} data siswa.");
    }

    public function copyData(Request $request)
    {
        $activeYear = TahunAjaran::current();
        if (!$activeYear) {
            return redirect()->back()->with('error', 'Tahun Ajaran aktif belum ditentukan.');
        }

        $sourceYearId = $request->input('source_year_id');
        if (!$sourceYearId) {
            $updated = Siswa::where('status', 'Aktif')->whereNull('school_year_id')->update(['school_year_id' => $activeYear->id]);
            return redirect()->route('admin.master.siswa.index')->with('success', "Sinkronisasi selesai ({$updated} siswa ditautkan ke Tahun Ajaran aktif).");
        }

        if ((int) $sourceYearId === (int) $activeYear->id) {
            return redirect()->back()->with('error', 'Tahun Ajaran sumber dan tujuan tidak boleh sama.');
        }

        $sourceStudents = Siswa::where('school_year_id', $sourceYearId)->get();
        if ($sourceStudents->isEmpty()) {
            return redirect()->back()->with('error', 'Tidak ditemukan data siswa pada Tahun Ajaran sumber.');
        }

        // Map target classes by lowercase name
        $targetClasses = Kelas::where('tahun_ajaran_id', $activeYear->id)->get()->keyBy(fn ($k) => strtolower(trim($k->nama)));
        $sourceClasses = Kelas::whereIn('id', $sourceStudents->pluck('id_kelas')->filter()->unique())->get()->keyBy('id');

        $copied = 0;
        $skipped = 0;
        $duplicates = 0;

        foreach ($sourceStudents as $st) {
            $oldClass = $st->id_kelas ? ($sourceClasses[$st->id_kelas] ?? Kelas::find($st->id_kelas)) : null;
            if (!$oldClass) {
                $skipped++;
                continue;
            }

            $newClass = $targetClasses[strtolower(trim($oldClass->nama))] ?? null;
            if (!$newClass) {
                $skipped++;
                continue;
            }

            // Check duplicate in active year by nipd or nisn
            $exists = Siswa::where('school_year_id', $activeYear->id)
                ->where(function ($q) use ($st) {
                    if (!empty($st->nipd)) {
                        $q->where('nipd', $st->nipd);
                    } elseif (!empty($st->nisn)) {
                        $q->where('nisn', $st->nisn);
                    } else {
                        $q->where('nama', $st->nama);
                    }
                })
                ->exists();

            if ($exists) {
                $duplicates++;
                continue;
            }

            $newData = $st->toArray();
            unset($newData['id'], $newData['created_at'], $newData['updated_at']);
            $newData['school_year_id'] = $activeYear->id;
            $newData['id_kelas'] = $newClass->id;
            if (Schema::hasColumn('siswa', 'rombel_saat_ini')) {
                $newData['rombel_saat_ini'] = $newClass->nama;
            }

            try {
                Siswa::create($newData);
                $copied++;
            } catch (\Throwable $e) {
                $duplicates++;
            }
        }

        $msg = "{$copied} siswa berhasil disalin ke Tahun Ajaran aktif.";
        if ($skipped > 0) {
            $msg .= " {$skipped} dilewati (kelas tujuan belum dibuat di TA aktif).";
        }
        if ($duplicates > 0) {
            $msg .= " {$duplicates} dilewati (sudah terdaftar di TA aktif).";
        }

        app(\App\Services\GuruWaliService::class)->inheritContinuityForYear($activeYear, auth()->id());

        return redirect()->route('admin.master.siswa.index')->with('success', $msg);
    }

    public function nilaiRapor($id)
    {
        $siswa = Siswa::with('kelas')->findOrFail($id);
        $subjects = MataPelajaran::whereRaw("LOWER(status) IN ('aktif', 'active')")
            ->orderBy('urutan', 'asc')
            ->orderBy('nama', 'asc')
            ->get();

        $tingkat = strtoupper($siswa->kelas?->tingkat ?? 'X');
        $maxSemester = match ($tingkat) {
            'XII', '12' => 6,
            'XI', '11' => 4,
            default => 2,
        };

        $grades = [];
        if (DB::getSchemaBuilder()->hasTable('siswa_nilai_rapor')) {
            foreach (DB::table('siswa_nilai_rapor')->where('siswa_id', $siswa->id)->get() as $g) {
                $grades[$g->mata_pelajaran_id][$g->semester] = $g->nilai;
            }
        }

        return view('pages.admin.master.siswa.nilai_rapor', [
            'title' => 'Input Nilai Rapor',
            'siswa' => $siswa,
            'subjects' => $subjects,
            'grades' => $grades,
            'maxSemester' => $maxSemester,
        ]);
    }

    public function saveNilaiRapor(Request $request)
    {
        $request->validate([
            'siswa_id' => 'required|integer',
            'nilai' => 'nullable|array',
        ]);

        $siswaId = (int) $request->siswa_id;
        $nilaiData = $request->input('nilai', []);

        if (DB::getSchemaBuilder()->hasTable('siswa_nilai_rapor')) {
            foreach ($nilaiData as $mapelId => $semesters) {
                if (!is_array($semesters)) continue;
                foreach ($semesters as $semester => $val) {
                    if ($val === null || $val === '') continue;
                    DB::table('siswa_nilai_rapor')->updateOrInsert(
                        [
                            'siswa_id' => $siswaId,
                            'mata_pelajaran_id' => (int) $mapelId,
                            'semester' => (int) $semester,
                        ],
                        [
                            'nilai' => (float) $val,
                            'updated_at' => now(),
                        ]
                    );
                }
            }
        }

        return redirect()->back()->with('success', 'Nilai rapor siswa berhasil disimpan.');
    }

    public function downloadTemplateLeger($id_kelas = null)
    {
        $activeYear = TahunAjaran::current();
        $kelas = $id_kelas
            ? Kelas::find($id_kelas)
            : Kelas::when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))->orderBy('nama')->first();

        $students = $kelas
            ? Siswa::where('id_kelas', $kelas->id)->where('status', 'Aktif')->orderBy('nama')->get()
            : collect([(object) ['nisn' => '0081234567', 'nipd' => '2025001', 'nama' => 'CONTOH NAMA SISWA']]);

        $subjects = MataPelajaran::whereRaw("LOWER(status) IN ('aktif', 'active')")->orderBy('urutan')->orderBy('nama')->get();

        $tingkat = strtoupper($kelas?->tingkat ?? 'XII');
        $maxSm = match ($tingkat) {
            'X', '10' => 2,
            'XI', '11' => 4,
            default => 6,
        };

        // Multi-semester headers: NISN, NIPD, Nama Siswa, followed by [KODE/NAMA MAPEL (Sm1..SmN)]
        $header = ['NISN', 'NIPD', 'Nama Siswa'];
        foreach ($subjects as $s) {
            $label = $s->kode ?: $s->nama;
            for ($sm = 1; $sm <= $maxSm; $sm++) {
                $header[] = "{$label} (Sm{$sm})";
            }
        }

        $rows = [];
        foreach ($students as $st) {
            $row = [(string) ($st->nisn ?? ''), (string) ($st->nipd ?? ''), $st->nama];
            foreach ($subjects as $s) {
                for ($sm = 1; $sm <= $maxSm; $sm++) {
                    $row[] = '';
                }
            }
            $rows[] = $row;
        }

        $slug = $kelas ? Str::slug($kelas->nama) : 'semua_kelas';
        return \App\Support\ExcelHelper::download(
            'template_leger_' . $slug . '.xlsx',
            $header,
            $rows,
            'Template Leger'
        );
    }

    public function importLegerRapor(Request $request)
    {
        $request->validate([
            'file_excel' => 'required|file|max:10240',
            'kelas_id' => 'nullable|integer',
        ]);

        $subjects = MataPelajaran::whereRaw("LOWER(status) IN ('aktif', 'active')")->orderBy('urutan')->orderBy('nama')->get()->values();
        $saved = 0;

        if (DB::getSchemaBuilder()->hasTable('siswa_nilai_rapor')) {
            $file = $request->file('file_excel');
            $allRows = \App\Support\ExcelHelper::readRows($file->getRealPath(), $file->getClientOriginalExtension());
            $headerRow0 = $allRows[0] ?? [];
            $headerRow1 = $allRows[1] ?? [];

            // Detect format:
            // Format A (CI4 2-row wide header): Row 1 has 'SM 1' / 'SM1'
            $isTwoRowWide = isset($headerRow1[3]) && preg_match('/^SM\s*[1-6]$/i', trim((string) $headerRow1[3]));
            // Format B (Single-row multi-semester header): Row 0 has '(Sm1)'
            $isOneRowMultiSm = isset($headerRow0[3]) && preg_match('/\(Sm\s*([1-6])\)/i', trim((string) $headerRow0[3]));

            if ($isTwoRowWide) {
                // Map subject start columns from Row 0
                $colMap = [];
                $currentMapelId = null;
                for ($c = 3; $c < count($headerRow0); $c++) {
                    $mName = trim((string) ($headerRow0[$c] ?? ''));
                    if ($mName !== '') {
                        $found = $subjects->first(fn ($s) => strcasecmp($s->nama, $mName) === 0 || strcasecmp($s->kode, $mName) === 0 || stripos($s->nama, $mName) !== false);
                        $currentMapelId = $found?->id;
                    }
                    $smLabel = trim((string) ($headerRow1[$c] ?? ''));
                    if ($currentMapelId && preg_match('/([1-6])/', $smLabel, $m)) {
                        $colMap[$c] = ['mapel_id' => $currentMapelId, 'semester' => (int) $m[1]];
                    }
                }

                foreach (array_slice($allRows, 2) as $row) {
                    $nisn = trim((string) ($row[0] ?? ''));
                    $nipd = trim((string) ($row[1] ?? ''));
                    if ($nisn === '' && $nipd === '') continue;

                    $siswa = ($nisn !== '' ? Siswa::where('nisn', $nisn)->first() : null)
                          ?? ($nipd !== '' ? Siswa::where('nipd', $nipd)->first() : null);
                    if (!$siswa) continue;

                    foreach ($colMap as $colIdx => $meta) {
                        $val = trim((string) ($row[$colIdx] ?? ''));
                        if ($val !== '' && is_numeric($val)) {
                            DB::table('siswa_nilai_rapor')->updateOrInsert(
                                [
                                    'siswa_id' => $siswa->id,
                                    'mata_pelajaran_id' => $meta['mapel_id'],
                                    'semester' => $meta['semester'],
                                ],
                                [
                                    'nilai' => (float) $val,
                                    'updated_at' => now(),
                                ]
                            );
                            $saved++;
                        }
                    }
                }
            } elseif ($isOneRowMultiSm) {
                // Single header row: ['NISN', 'NIPD', 'Nama Siswa', 'MP001 (Sm1)', 'MP001 (Sm2)', ...]
                $colMap = [];
                for ($c = 3; $c < count($headerRow0); $c++) {
                    $hText = trim((string) ($headerRow0[$c] ?? ''));
                    if (preg_match('/^(.+?)\s*\(Sm\s*([1-6])\)$/i', $hText, $m)) {
                        $mKey = trim($m[1]);
                        $smNum = (int) $m[2];
                        $found = $subjects->first(fn ($s) => strcasecmp($s->kode, $mKey) === 0 || strcasecmp($s->nama, $mKey) === 0);
                        if ($found) {
                            $colMap[$c] = ['mapel_id' => $found->id, 'semester' => $smNum];
                        }
                    }
                }

                foreach (array_slice($allRows, 1) as $row) {
                    $nisn = trim((string) ($row[0] ?? ''));
                    $nipd = trim((string) ($row[1] ?? ''));
                    if ($nisn === '' && $nipd === '') continue;

                    $siswa = ($nisn !== '' ? Siswa::where('nisn', $nisn)->first() : null)
                          ?? ($nipd !== '' ? Siswa::where('nipd', $nipd)->first() : null);
                    if (!$siswa) continue;

                    foreach ($colMap as $colIdx => $meta) {
                        $val = trim((string) ($row[$colIdx] ?? ''));
                        if ($val !== '' && is_numeric($val)) {
                            DB::table('siswa_nilai_rapor')->updateOrInsert(
                                [
                                    'siswa_id' => $siswa->id,
                                    'mata_pelajaran_id' => $meta['mapel_id'],
                                    'semester' => $meta['semester'],
                                ],
                                [
                                    'nilai' => (float) $val,
                                    'updated_at' => now(),
                                ]
                            );
                            $saved++;
                        }
                    }
                }
            } else {
                // Legacy single-semester format: ['NISN', 'Nama Siswa', 'Semester', ...subjects]
                foreach (array_slice($allRows, 1) as $row) {
                    $nisn = trim((string) ($row[0] ?? ''));
                    $semester = (int) trim((string) ($row[2] ?? 1)) ?: 1;
                    if ($nisn === '') continue;

                    $siswa = Siswa::where('nisn', $nisn)->orWhere('nipd', $nisn)->first();
                    if (!$siswa) continue;

                    foreach ($subjects as $sIdx => $subj) {
                        $val = trim((string) ($row[3 + $sIdx] ?? ''));
                        if ($val !== '' && is_numeric($val)) {
                            DB::table('siswa_nilai_rapor')->updateOrInsert(
                                [
                                    'siswa_id' => $siswa->id,
                                    'mata_pelajaran_id' => $subj->id,
                                    'semester' => $semester,
                                ],
                                [
                                    'nilai' => (float) $val,
                                    'updated_at' => now(),
                                ]
                            );
                            $saved++;
                        }
                    }
                }
            }
        }

        return redirect()->route('admin.master.siswa.leger_rapor', ['id_kelas' => $request->kelas_id])
            ->with('success', "Berhasil mengimpor {$saved} nilai rapor.");
    }

    public function syncDapodik(Request $request, DapodikImportService $dapodik)
    {
        $request->validate([
            'file_excel'     => 'required|file|max:20480',
            'mode'           => 'nullable|in:auto,siswa,siswa_keluar',
            'school_year_id' => 'nullable|integer|exists:school_years,id',
            'action_mode'    => 'nullable|in:commit,preview',
        ]);

        $file = $request->file('file_excel');
        $mode = (string) $request->input('mode', 'auto');
        $isPreview = $request->input('action_mode') === 'preview';

        try {
            $result = $dapodik->run(
                $file->getRealPath(),
                $file->getClientOriginalExtension(),
                $mode,
                [
                    'dry_run'           => $isPreview,
                    'school_year_id'    => $request->input('school_year_id'),
                    'create_users'      => $request->boolean('create_users'),
                    'auto_create_kelas' => $request->boolean('auto_create_kelas', true),
                ]
            );

            $verb = $isPreview ? 'Simulasi Preview (belum disimpan)' : 'Sinkronisasi Dapodik selesai';
            $msg = "{$verb} [{$result['label']}]: {$result['created']} baru, {$result['updated']} diperbarui, {$result['unchanged']} tidak berubah, {$result['skipped']} dilewati.";

            return redirect()
                ->route('admin.master.siswa.index')
                ->with('dapodik_result', $result)
                ->with('success', $msg);
        } catch (\Throwable $e) {
            return redirect()
                ->route('admin.master.siswa.index')
                ->with('error', 'Gagal memproses file Excel Dapodik: ' . $e->getMessage());
        }
    }
}
