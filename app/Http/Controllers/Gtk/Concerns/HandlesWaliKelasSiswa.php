<?php

namespace App\Http\Controllers\Gtk\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

trait HandlesWaliKelasSiswa
{
    public function index(Request $request)
    {
        $kelas = $this->resolveWaliKelas($request);
        $activeYear = $this->activeYear();
        $kelasList = DB::table('kelas')
            ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get();

        $keyword = trim((string) $request->get('keyword', ''));
        $perPageRaw = (string) $request->get('per_page', '25');
        $perPage = in_array($perPageRaw, ['10', '25', '50', '100'], true) ? (int) $perPageRaw : 25;

        $studentsQuery = $kelas
            ? DB::table('siswa')->where('id_kelas', $kelas->id)->where('status', 'Aktif')
            : null;

        $allStudents = $studentsQuery ? (clone $studentsQuery)->get() : collect();
        $genderStats = [
            'total' => $allStudents->count(),
            'L' => $allStudents->where('jk', 'L')->count(),
            'P' => $allStudents->where('jk', 'P')->count(),
        ];

        $todayStats = $this->computeAttendanceStats($kelas, $allStudents->pluck('id')->all());

        if ($studentsQuery && $keyword !== '') {
            $studentsQuery->where(fn ($q) => $q
                ->where('nama', 'like', "%{$keyword}%")
                ->orWhere('nisn', 'like', "%{$keyword}%")
                ->orWhere('nipd', 'like', "%{$keyword}%"));
        }

        $students = $studentsQuery
            ? $studentsQuery->orderBy('nama')->paginate($perPage)->withQueryString()
            : collect();

        return view('pages.gtk.wali_kelas.index', [
            'title' => 'Data Siswa Kelas (Wali Kelas)',
            'kelas' => $kelas,
            'kelasList' => $kelasList,
            'students' => $students,
            'genderStats' => $genderStats,
            'todayStats' => $todayStats,
            'keyword' => $keyword,
            'perPage' => $perPage,
            'activeYear' => $activeYear,
        ]);
    }

    public function getAttendanceStats(Request $request)
    {
        $kelas = $this->resolveWaliKelas($request);
        if (!$kelas) {
            return response()->json(['status' => 'error', 'message' => 'Kelas binaan belum ditetapkan'], 200);
        }

        $studentIds = DB::table('siswa')
            ->where('id_kelas', $kelas->id)
            ->where('status', 'Aktif')
            ->pluck('id')
            ->all();

        return response()->json($this->computeAttendanceStats($kelas, $studentIds));
    }

    private function computeAttendanceStats($kelas, array $studentIds): array
    {
        $total = count($studentIds);
        if (!$kelas || $total === 0) {
            return [
                'total_siswa' => $total,
                'hadir_total' => 0,
                'terlambat_total' => 0,
                'hadir_val' => 0,
                'hadir_perc' => 0,
                'hadir_text' => '0/0',
                'terlambat_val' => 0,
                'terlambat_perc' => 0,
                'terlambat_text' => '0/0',
                'belum_absen_val' => 0,
                'belum_absen_perc' => 0,
                'belum_absen_text' => '0/0',
            ];
        }

        $today = now()->toDateString();
        $logs = DB::table('absensi')
            ->where('tanggal', $today)
            ->whereIn('id_siswa', $studentIds)
            ->get();

        $hadir = 0;
        $terlambat = 0;
        $tepatWaktu = 0;
        $pulangCepat = 0;
        $checkedInStudents = [];

        foreach ($logs as $log) {
            $jenis = (string) ($log->jenis ?? 'Masuk');
            $status = (string) ($log->status ?? '');
            if ($jenis === 'Masuk' || $jenis === '') {
                $checkedInStudents[$log->id_siswa] = true;
                if (strcasecmp($status, 'Hadir') === 0) {
                    $hadir++;
                } elseif (strcasecmp($status, 'Terlambat') === 0) {
                    $terlambat++;
                } elseif (strcasecmp($status, 'Tepat Waktu') === 0) {
                    $tepatWaktu++;
                }
            } elseif ($jenis === 'Pulang' && strcasecmp($status, 'Pulang Cepat') === 0) {
                $pulangCepat++;
            }
        }

        $hadirExact = $tepatWaktu + $hadir;
        $lateFast = $terlambat + $pulangCepat;
        $belumAbsen = max(0, $total - count($checkedInStudents));

        return [
            'total_siswa' => $total,
            'hadir_total' => $hadirExact,
            'terlambat_total' => $lateFast,
            'hadir_val' => $hadirExact,
            'hadir_perc' => round(($hadirExact / $total) * 100, 1),
            'hadir_text' => "{$hadirExact}/{$total}",
            'terlambat_val' => $terlambat,
            'terlambat_perc' => round(($terlambat / $total) * 100, 1),
            'terlambat_text' => "{$terlambat}/{$total}",
            'belum_absen_val' => $belumAbsen,
            'belum_absen_perc' => round(($belumAbsen / $total) * 100, 1),
            'belum_absen_text' => "{$belumAbsen}/{$total}",
        ];
    }

    public function updateContact(Request $request)
    {
        $v = $request->validate([
            'siswa_id' => 'required|integer',
            'no_wa_ortu' => 'nullable|string|max:30',
        ]);

        $kelas = $this->resolveWaliKelas($request);
        $studentQuery = DB::table('siswa')->where('id', $v['siswa_id']);
        if (!auth()->user()?->isAdmin() && $kelas) {
            $studentQuery->where('id_kelas', $kelas->id);
        }
        $student = $studentQuery->first();

        if (!$student) {
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => 'Siswa tidak ditemukan di kelas binaan Anda.'], 404);
            }
            return redirect()->back()->with('error', 'Siswa tidak ditemukan di kelas binaan Anda.');
        }

        $cleanWa = trim((string) ($v['no_wa_ortu'] ?? ''));
        DB::table('siswa')->where('id', $student->id)->update([
            'no_wa_ortu' => $cleanWa !== '' ? $cleanWa : null,
            'updated_at' => now(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Nomor WhatsApp Orang Tua berhasil diperbarui.',
                'no_wa_ortu' => $cleanWa,
            ]);
        }

        return redirect()->back()->with('success', 'Nomor WhatsApp Orang Tua ' . $student->nama . ' berhasil diperbarui.');
    }

    public function generateStudentUsers(Request $request)
    {
        $kelas = $this->resolveWaliKelas($request);
        if (!$kelas) {
            return redirect()->back()->with('error', 'Anda belum memiliki kelas binaan.');
        }

        $students = DB::table('siswa')
            ->where('id_kelas', $kelas->id)
            ->where('status', 'Aktif')
            ->get();

        $userCols = Schema::hasTable('users') ? Schema::getColumnListing('users') : [];
        $created = 0;

        foreach ($students as $s) {
            $nisn = trim((string) ($s->nisn ?? ''));
            if ($nisn === '') {
                continue;
            }

            $email = $nisn . '@smanben.sch.id';
            $exists = DB::table('users')
                ->where(function ($q) use ($s, $email, $userCols) {
                    if (in_array('id_siswa', $userCols, true)) {
                        $q->where('id_siswa', $s->id)->orWhere('email', $email);
                    } else {
                        $q->where('email', $email);
                    }
                })
                ->exists();

            if ($exists) {
                continue;
            }

            $payload = [
                'name' => $s->nama,
                'email' => $email,
                'password' => Hash::make($nisn),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if (in_array('id_siswa', $userCols, true)) {
                $payload['id_siswa'] = $s->id;
            }
            if (in_array('role', $userCols, true)) {
                $payload['role'] = 'siswa';
            }
            if (in_array('status', $userCols, true)) {
                $payload['status'] = 'active';
            }
            if (in_array('photo', $userCols, true)) {
                $payload['photo'] = $s->foto ?: 'default.png';
            }
            if (in_array('password_plain', $userCols, true)) {
                $payload['password_plain'] = $nisn;
            }

            DB::table('users')->insert($payload);
            $created++;
        }

        $msg = $created > 0
            ? "{$created} akun login siswa berhasil dibuat (Email: NISN@smanben.sch.id, Password default: NISN)."
            : 'Seluruh siswa aktif di kelas ini sudah memiliki akun login.';

        return redirect()->back()->with('success', $msg);
    }

    public function guru(Request $request)
    {
        $kelas = $this->resolveWaliKelas($request);
        $activeYear = $this->activeYear();
        $teachers = $kelas
            ? DB::table('guru_mapel')
                ->leftJoin('gtk', 'gtk.id', '=', 'guru_mapel.gtk_id')
                ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
                ->where('guru_mapel.kelas_id', $kelas->id)
                ->when($activeYear && Schema::hasColumn('guru_mapel', 'tahun_ajaran_id'), fn ($q) => $q->where('guru_mapel.tahun_ajaran_id', $activeYear->id))
                ->select('guru_mapel.*', 'gtk.nama as nama_guru', 'gtk.foto as foto_guru', 'gtk.jk as jk_guru', 'gtk.nip', 'gtk.hp', 'mata_pelajaran.nama as nama_mapel')
                ->orderBy('mata_pelajaran.nama')
                ->get()
            : collect();

        return view('pages.gtk.wali_kelas.guru', [
            'title' => 'Guru Pengajar di Kelas',
            'kelas' => $kelas,
            'teachers' => $teachers,
        ]);
    }

    public function reqPerubahan(Request $request, $siswaId)
    {
        $kelas = $this->resolveWaliKelas($request);
        $siswaQuery = DB::table('siswa')->where('id', $siswaId);
        if (!auth()->user()?->isAdmin() && $kelas) {
            $siswaQuery->where('id_kelas', $kelas->id);
        }
        $siswa = $siswaQuery->first();

        if (!$siswa) {
            return redirect()->to(url('gtk/wali-kelas'))->with('error', 'Siswa tidak ditemukan di kelas binaan Anda.');
        }

        return view('pages.gtk.wali_kelas.req_perubahan', [
            'title' => 'Pengajuan Perubahan Data & Berkas Siswa',
            'kelas' => $kelas,
            'siswa' => $siswa,
        ]);
    }

    public function uploadIjazah(Request $request)
    {
        $v = $request->validate([
            'siswa_id' => 'required|integer',
            'ijazah_sd' => 'nullable|file|mimes:pdf|max:2048',
            'ijazah_smp' => 'nullable|file|mimes:pdf|max:2048',
            'ijazah_sma' => 'nullable|file|mimes:pdf|max:2048',
            'skl' => 'nullable|file|mimes:pdf|max:2048',
            'e_ijazah' => 'nullable|file|mimes:pdf|max:2048',
            'file_sktm' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'file_slip_gaji' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'file_bansos' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ]);

        $kelas = $this->resolveWaliKelas($request);
        $siswaQuery = DB::table('siswa')->where('id', $v['siswa_id']);
        if (!auth()->user()?->isAdmin() && $kelas) {
            $siswaQuery->where('id_kelas', $kelas->id);
        }
        $siswa = $siswaQuery->first();

        if (!$siswa) {
            return redirect()->back()->with('error', 'Siswa tidak ditemukan di kelas binaan Anda.');
        }

        $uploadDir = public_path('uploads/siswa');
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }

        $columns = Schema::hasTable('siswa') ? Schema::getColumnListing('siswa') : [];
        $berkasFields = ['ijazah_sd', 'ijazah_smp', 'ijazah_sma', 'skl', 'e_ijazah', 'file_sktm', 'file_slip_gaji', 'file_bansos'];
        $updatePayload = [];

        foreach ($berkasFields as $fld) {
            if ($request->hasFile($fld) && in_array($fld, $columns, true)) {
                $file = $request->file($fld);
                if ($file && $file->isValid()) {
                    $newName = time() . '_' . $fld . '_' . Str::random(8) . '.' . strtolower($file->getClientOriginalExtension());
                    $file->move($uploadDir, $newName);
                    $updatePayload[$fld] = $newName;

                    $oldFile = $siswa->{$fld} ?? null;
                    if (!empty($oldFile) && file_exists($uploadDir . DIRECTORY_SEPARATOR . $oldFile)) {
                        @unlink($uploadDir . DIRECTORY_SEPARATOR . $oldFile);
                    }
                }
            }
        }

        if (empty($updatePayload)) {
            return redirect()->back()->with('error', 'Pilih minimal satu berkas dokumen untuk diunggah.');
        }

        $updatePayload['updated_at'] = now();
        DB::table('siswa')->where('id', $siswa->id)->update($updatePayload);

        return redirect()->back()->with('success', count($updatePayload) - 1 . ' berkas dokumen siswa berhasil diunggah.');
    }

    public function reqPerubahanSubmit(Request $request)
    {
        $gtk = $this->resolveGtk($request);
        $kelas = $this->resolveWaliKelas($request);

        $v = $request->validate([
            'siswa_id' => 'required|integer',
            'foto_kk' => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'keterangan' => 'required|string|max:1000',
            'nama' => 'nullable|string|max:150',
            'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date',
            'nisn' => 'nullable|string|max:30',
            'nik' => 'nullable|string|max:30',
            'nama_ayah' => 'nullable|string|max:150',
            'nama_ibu' => 'nullable|string|max:150',
        ]);

        $siswaQuery = DB::table('siswa')->where('id', $v['siswa_id']);
        if (!auth()->user()?->isAdmin() && $kelas) {
            $siswaQuery->where('id_kelas', $kelas->id);
        }
        $siswa = $siswaQuery->first();
        if (!$siswa) {
            return redirect()->back()->with('error', 'Siswa tidak ditemukan di kelas binaan Anda.');
        }

        $dataPerubahan = array_filter([
            'nama' => trim((string) ($v['nama'] ?? '')),
            'tempat_lahir' => trim((string) ($v['tempat_lahir'] ?? '')),
            'tanggal_lahir' => trim((string) ($v['tanggal_lahir'] ?? '')),
            'nisn' => trim((string) ($v['nisn'] ?? '')),
            'nik' => trim((string) ($v['nik'] ?? '')),
            'nama_ayah' => trim((string) ($v['nama_ayah'] ?? '')),
            'nama_ibu' => trim((string) ($v['nama_ibu'] ?? '')),
        ], fn ($val) => $val !== '');

        if (empty($dataPerubahan)) {
            return redirect()->back()->withInput()->with('error', 'Isi minimal satu kolom data baru yang ingin diajukan perubahannya.');
        }

        $uploadDir = public_path('uploads/permintaan_perubahan');
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }

        $fileKK = $request->file('foto_kk');
        $kkName = time() . '_kk_' . Str::random(8) . '.' . strtolower($fileKK->getClientOriginalExtension());
        $fileKK->move($uploadDir, $kkName);

        $insertData = [
            'siswa_id' => $siswa->id,
            'gtk_id' => $gtk->id ?? null,
            'data_perubahan' => json_encode($dataPerubahan),
            'keterangan' => $v['keterangan'],
            'status' => 'Pending',
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('perubahan_identitas_siswa', 'foto_kk')) {
            $insertData['foto_kk'] = $kkName;
        }

        DB::table('perubahan_identitas_siswa')->insert($insertData);

        return redirect()->to(url('gtk/wali-kelas/riwayat-perubahan'))
            ->with('success', 'Pengajuan perubahan data siswa ' . $siswa->nama . ' beserta lampiran KK berhasil dikirim ke Admin/TU.');
    }

    public function riwayatPerubahan(Request $request)
    {
        $kelas = $this->resolveWaliKelas($request);
        $studentIds = $kelas ? DB::table('siswa')->where('id_kelas', $kelas->id)->pluck('id') : collect();
        $requests = DB::table('perubahan_identitas_siswa')
            ->leftJoin('siswa', 'siswa.id', '=', 'perubahan_identitas_siswa.siswa_id')
            ->when($studentIds->isNotEmpty(), fn ($q) => $q->whereIn('perubahan_identitas_siswa.siswa_id', $studentIds))
            ->select('perubahan_identitas_siswa.*', 'siswa.nama as nama_siswa', 'siswa.nisn')
            ->orderBy('perubahan_identitas_siswa.id', 'desc')
            ->paginate(10);

        $students = $kelas ? DB::table('siswa')->where('id_kelas', $kelas->id)->orderBy('nama')->get() : collect();

        return view('pages.gtk.wali_kelas.riwayat_perubahan', [
            'title' => 'Riwayat Permintaan Perubahan Data Siswa',
            'kelas' => $kelas,
            'requests' => $requests,
            'students' => $students,
        ]);
    }

    public function storePerubahan(Request $request)
    {
        $gtk = $this->resolveGtk($request);
        $v = $request->validate([
            'siswa_id' => 'required|integer',
            'field_name' => 'required|string|max:50',
            'new_value' => 'required|string|max:255',
            'keterangan' => 'nullable|string',
        ]);

        DB::table('perubahan_identitas_siswa')->insert([
            'siswa_id' => $v['siswa_id'],
            'gtk_id' => $gtk->id ?? null,
            'data_perubahan' => json_encode([$v['field_name'] => $v['new_value']]),
            'keterangan' => $v['keterangan'] ?? null,
            'status' => 'Pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Permintaan perubahan data siswa telah diajukan ke Admin/TU.');
    }
}
