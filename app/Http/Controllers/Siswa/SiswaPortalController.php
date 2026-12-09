<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Concerns\ResolvesPortalContext;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SiswaPortalController extends Controller
{
    use ResolvesPortalContext;

    public function activityLog(Request $request)
    {
        return app(\App\Http\Controllers\UserActivityController::class)->index($request, 'siswa');
    }

    public function dashboard(Request $request)
    {
        $siswa = $this->resolveSiswa($request);
        $activeYear = $this->activeYear();
        $kelas = $siswa && $siswa->id_kelas ? DB::table('kelas')->where('id', $siswa->id_kelas)->first() : null;
        $wali = $kelas && $kelas->wali_kelas_id ? DB::table('gtk')->where('id', $kelas->wali_kelas_id)->first() : null;

        $hariMap = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
        $hariIni = $hariMap[(int) now()->format('N')] ?? 'Senin';

        $jadwalHariIni = DB::table('jadwal_pelajaran')
            ->join('guru_mapel', 'guru_mapel.id', '=', 'jadwal_pelajaran.guru_mapel_id')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->leftJoin('gtk', 'gtk.id', '=', 'guru_mapel.gtk_id')
            ->where('guru_mapel.kelas_id', $siswa->id_kelas ?? 0)
            ->when($activeYear, fn ($q) => $q->where('guru_mapel.tahun_ajaran_id', $activeYear->id))
            ->where('jadwal_pelajaran.hari', $hariIni)
            ->select('jadwal_pelajaran.*', 'mata_pelajaran.nama as nama_mapel', 'gtk.nama as nama_guru')
            ->orderBy('jadwal_pelajaran.jam_mulai')
            ->get();

        $absensiHariIni = DB::table('absensi')
            ->where('id_siswa', $siswa->id ?? 0)
            ->where('tanggal', now()->toDateString())
            ->orderBy('jam')
            ->get()
            ->keyBy('jenis');

        $materiTerbaru = DB::table('materi_belajar')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'materi_belajar.mata_pelajaran_id')
            ->where(fn ($q) => $q->whereNull('materi_belajar.kelas_id')->orWhere('materi_belajar.kelas_id', $siswa->id_kelas ?? 0))
            ->select('materi_belajar.id', 'materi_belajar.judul', 'materi_belajar.created_at', 'mata_pelajaran.nama as nama_mapel')
            ->orderBy('materi_belajar.id', 'desc')
            ->limit(5)
            ->get();

        $stats = [
            'materi' => DB::table('materi_belajar')
                ->where(fn ($q) => $q->whereNull('kelas_id')->orWhere('kelas_id', $siswa->id_kelas ?? 0))
                ->count(),
            'mapel' => DB::table('guru_mapel')
                ->where('kelas_id', $siswa->id_kelas ?? 0)
                ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
                ->count(),
            'absensi_bulan' => DB::table('absensi')
                ->where('id_siswa', $siswa->id ?? 0)
                ->whereMonth('tanggal', now()->month)
                ->whereYear('tanggal', now()->year)
                ->count(),
            'nilai' => DB::table('penilaian_siswa')->where('siswa_id', $siswa->id ?? 0)->count(),
        ];

        return view('pages.siswa.dashboard', [
            'title' => 'Dashboard Siswa',
            'siswa' => $siswa,
            'kelas' => $kelas,
            'wali' => $wali,
            'activeYear' => $activeYear,
            'stats' => $stats,
            'hariIni' => $hariIni,
            'jadwalHariIni' => $jadwalHariIni,
            'absensiHariIni' => $absensiHariIni,
            'materiTerbaru' => $materiTerbaru,
        ]);
    }

    public function profil(Request $request)
    {
        $siswa = $this->resolveSiswa($request);
        $kelas = $siswa && $siswa->id_kelas ? DB::table('kelas')->where('id', $siswa->id_kelas)->first() : null;
        $agamaList = Schema::hasTable('ref_agama') ? DB::table('ref_agama')->orderBy('nama')->pluck('nama')->toArray() : ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'];
        $effectiveFoto = $siswa ? \App\Services\PhotoSyncService::resolveSiswaPhoto($siswa, auth()->user()) : null;

        return view('pages.siswa.profil', [
            'title' => 'Profil Saya (Siswa)',
            'siswa' => $siswa,
            'kelas' => $kelas,
            'agamaList' => $agamaList,
            'effectiveFoto' => $effectiveFoto,
        ]);
    }

    public function updateProfil(Request $request)
    {
        $siswa = $this->resolveSiswa($request);
        if (!$siswa) return redirect()->back()->with('error', 'Data siswa tidak ditemukan.');

        if ($request->hasFile('foto')) {
            $request->validate(['foto' => 'image|mimes:jpg,jpeg,png,webp|max:2048']);
        }

        $allowedCols = [
            'jk', 'nik', 'no_kk', 'tempat_lahir', 'tanggal_lahir', 'no_registrasi_akta_lahir', 'agama',
            'alamat', 'rt', 'rw', 'dusun', 'kelurahan', 'kecamatan', 'kode_pos',
            'jenis_tinggal', 'alat_transportasi', 'telepon', 'hp', 'email',
            'ayah_nama', 'ayah_tahun_lahir', 'ayah_jenjang_pendidikan', 'ayah_pekerjaan', 'ayah_penghasilan', 'ayah_nik',
            'ibu_nama', 'ibu_tahun_lahir', 'ibu_jenjang_pendidikan', 'ibu_pekerjaan', 'ibu_penghasilan', 'ibu_nik',
            'wali_nama', 'wali_tahun_lahir', 'wali_jenjang_pendidikan', 'wali_pekerjaan', 'wali_penghasilan', 'wali_nik',
            'tinggi_badan', 'berat_badan', 'jarak_rumah_ke_sekolah_km', 'jml_saudara_kandung',
        ];

        $existingCols = Schema::getColumnListing('siswa');
        $update = [];
        foreach ($allowedCols as $col) {
            if (in_array($col, $existingCols, true) && $request->has($col)) {
                $update[$col] = $request->input($col);
            }
        }

        // Also map legacy form input names (`nama_ayah`, `pendidikan_ayah`, etc.) if sent
        $legacyMap = [
            'nama_ayah' => 'ayah_nama', 'nik_ayah' => 'ayah_nik', 'pekerjaan_ayah' => 'ayah_pekerjaan', 'pendidikan_ayah' => 'ayah_jenjang_pendidikan',
            'nama_ibu' => 'ibu_nama', 'nik_ibu' => 'ibu_nik', 'pekerjaan_ibu' => 'ibu_pekerjaan', 'pendidikan_ibu' => 'ibu_jenjang_pendidikan',
            'nama_wali' => 'wali_nama', 'nik_wali' => 'wali_nik', 'pekerjaan_wali' => 'wali_pekerjaan', 'pendidikan_wali' => 'wali_jenjang_pendidikan',
            'jumlah_saudara' => 'jml_saudara_kandung',
        ];
        foreach ($legacyMap as $inKey => $dbCol) {
            if (in_array($dbCol, $existingCols, true) && $request->has($inKey) && !array_key_exists($dbCol, $update)) {
                $update[$dbCol] = $request->input($inKey);
            }
        }

        $newPhotoRel = null;
        $photoChanged = false;

        if ($request->boolean('hapus_foto') && !$request->hasFile('foto')) {
            $oldRel = \App\Services\PhotoSyncService::resolveExistingRelativePath($siswa->foto ?? null, 'siswa');
            if ($oldRel && str_starts_with($oldRel, 'uploads/siswa/') && is_file(public_path($oldRel))) {
                @unlink(public_path($oldRel));
            }
            if (in_array('foto', $existingCols, true)) {
                $update['foto'] = null;
            }
            $newPhotoRel = null;
            $photoChanged = true;
        } elseif ($request->hasFile('foto')) {
            $dir = public_path('uploads/siswa');
            $fname = \App\Services\ImageOptimizationService::store($request->file('foto'), $dir, 'siswa_' . $siswa->id . '_' . time() . '_' . Str::random(4), 800, 82);
            $newPhotoRel = 'uploads/siswa/' . $fname;

            $oldRel = \App\Services\PhotoSyncService::resolveExistingRelativePath($siswa->foto ?? null, 'siswa');
            if ($oldRel && $oldRel !== $newPhotoRel && str_starts_with($oldRel, 'uploads/siswa/') && is_file(public_path($oldRel))) {
                @unlink(public_path($oldRel));
            }

            if (in_array('foto', $existingCols, true)) {
                $update['foto'] = $newPhotoRel;
            }
            $photoChanged = true;
        }

        if (in_array('updated_at', $existingCols, true)) {
            $update['updated_at'] = now();
        }
        if (!empty($update)) {
            DB::table('siswa')->where('id', $siswa->id)->update($update);
        }

        if ($photoChanged) {
            \App\Services\PhotoSyncService::syncSiswaPhoto((int) $siswa->id, $newPhotoRel, auth()->id());
        }

        return redirect()->back()
            ->with('active_tab', $request->input('active_tab', 'pribadi'))
            ->with('success', $photoChanged ? 'Foto & profil siswa berhasil diperbarui dan disinkronkan.' : 'Profil biodata siswa berhasil diperbarui.');
    }

    private function resolveKelulusanRecordForSiswa(?object $siswa, ?object $activeYear): ?object
    {
        if (! $siswa || ! Schema::hasTable('kelulusan_siswa')) {
            return null;
        }

        $candidateIds = [(int) $siswa->id];
        if (! empty($siswa->nisn) && Schema::hasTable('siswa')) {
            $sameNisnIds = DB::table('siswa')->where('nisn', $siswa->nisn)->pluck('id')->map(fn ($v) => (int) $v)->all();
            $candidateIds = array_values(array_unique(array_merge($candidateIds, $sameNisnIds)));
        }

        return DB::table('kelulusan_siswa')
            ->whereIn('siswa_id', $candidateIds)
            ->when($activeYear, fn ($q) => $q->where(function ($w) use ($activeYear) {
                $w->where('school_year_id', $activeYear->id)->orWhereNull('school_year_id');
            }))
            ->orderByDesc('id')
            ->first();
    }

    private function resolveSklPdfFullPath(?string $relPath): ?string
    {
        $clean = ltrim(trim((string) $relPath), '/');
        if ($clean === '' || str_contains($clean, '..')) {
            return null;
        }
        foreach ([storage_path('app/' . $clean), public_path($clean), public_path('uploads/' . $clean)] as $path) {
            if (is_file($path)) {
                return $path;
            }
        }
        return null;
    }

    private function getKelulusanSchedule(): array
    {
        $tz = (string) config('app.timezone', 'Asia/Makassar');
        $now = now($tz);
        $openAtRaw = Schema::hasTable('settings')
            ? trim((string) (DB::table('settings')->where('setting_key', 'siswa_kelulusan_open_at')->value('value') ?? ''))
            : '';

        $openAt = null;
        if ($openAtRaw !== '') {
            try {
                $openAt = \Carbon\Carbon::parse($openAtRaw, $tz);
            } catch (\Throwable) {
                $openAt = null;
            }
        }

        return [
            'openAt' => $openAt,
            'openAtIso' => $openAt ? $openAt->toIso8601String() : null,
            'openAtFormatted' => $openAt ? format_tanggal_indo($openAt, true) : null,
            'isLocked' => $openAt !== null && $now->lt($openAt),
            'serverNowIso' => $now->toIso8601String(),
        ];
    }

    public function skl(Request $request)
    {
        $enabled = Schema::hasTable('settings') && DB::table('settings')->where('setting_key', 'siswa_skl_enabled')->value('value') === '1';
        if (!$enabled || !is_siswa_kelas_xii()) {
            return redirect()->route('siswa.dashboard')->with('error', 'Menu SKL hanya tersedia untuk siswa Kelas XII saat diaktifkan oleh Admin.');
        }

        $kelulusanEnabled = Schema::hasTable('settings')
            && DB::table('settings')->where('setting_key', 'siswa_kelulusan_enabled')->value('value') === '1';
        $schedule = $this->getKelulusanSchedule();
        if ($kelulusanEnabled && $schedule['isLocked']) {
            return redirect()->route('siswa.kelulusan')->with('error', 'Dokumen SKL baru dapat diakses setelah jadwal pengumuman kelulusan dibuka pada ' . ($schedule['openAtFormatted'] ?? '-') . ' WITA.');
        }

        $siswa = $this->resolveSiswa($request);
        $kelas = $siswa && $siswa->id_kelas ? DB::table('kelas')->where('id', $siswa->id_kelas)->first() : null;
        $school = DB::table('school_identity')->first();
        $activeYear = $this->activeYear();
        $kelulusanRecord = $this->resolveKelulusanRecordForSiswa($siswa, $activeYear);
        $sklFullPath = $kelulusanRecord && ! empty($kelulusanRecord->skl_file ?? null)
            ? $this->resolveSklPdfFullPath($kelulusanRecord->skl_file)
            : null;
        $hasSklPdf = $sklFullPath !== null;

        return view('pages.siswa.dokumen', [
            'title' => 'Surat Keterangan Lulus (SKL)',
            'docType' => 'SKL',
            'siswa' => $siswa,
            'kelas' => $kelas,
            'school' => $school,
            'kelulusanRecord' => $kelulusanRecord,
            'hasSklPdf' => $hasSklPdf,
            'sklPdfUrl' => $hasSklPdf ? route('siswa.skl.file') : null,
            'sklDownloadUrl' => $hasSklPdf ? route('siswa.skl.file', ['download' => 1]) : null,
            'sklOriginalName' => $kelulusanRecord->skl_original_name ?? null,
        ]);
    }

    public function sklFile(Request $request)
    {
        $enabled = Schema::hasTable('settings') && DB::table('settings')->where('setting_key', 'siswa_skl_enabled')->value('value') === '1';
        if (!$enabled || !is_siswa_kelas_xii()) {
            abort(403, 'Akses dokumen SKL belum diaktifkan.');
        }

        $kelulusanEnabled = Schema::hasTable('settings')
            && DB::table('settings')->where('setting_key', 'siswa_kelulusan_enabled')->value('value') === '1';
        if ($kelulusanEnabled && $this->getKelulusanSchedule()['isLocked']) {
            abort(403, 'Dokumen SKL belum dapat diakses sebelum jadwal pengumuman kelulusan dibuka.');
        }

        $siswa = $this->resolveSiswa($request);
        $activeYear = $this->activeYear();
        $kelulusanRecord = $this->resolveKelulusanRecordForSiswa($siswa, $activeYear);
        $statusKelulusan = strtoupper(trim((string) ($kelulusanRecord->status_kelulusan ?? 'LULUS')));
        if ($statusKelulusan === 'TIDAK LULUS') {
            abort(403, 'Dokumen SKL tidak tersedia untuk status kelulusan ini.');
        }

        $fullPath = $kelulusanRecord && ! empty($kelulusanRecord->skl_file ?? null)
            ? $this->resolveSklPdfFullPath($kelulusanRecord->skl_file)
            : null;
        if (! $fullPath) {
            abort(404, 'File SKL PDF dari e-Rapor belum diunggah oleh Admin.');
        }

        $safeStudent = preg_replace('/[^a-zA-Z0-9_-]+/', '_', (string) ($siswa->nama ?? 'Siswa'));
        $fileName = $kelulusanRecord->skl_original_name ?: ('SKL_' . ($siswa->nisn ?: $siswa->id) . '_' . $safeStudent . '.pdf');
        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return response()->file($fullPath, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition . '; filename="' . str_replace('"', '', $fileName) . '"',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function eIjazah(Request $request)
    {
        $enabled = Schema::hasTable('settings') && DB::table('settings')->where('setting_key', 'siswa_e_ijazah_enabled')->value('value') === '1';
        if (!$enabled || !is_siswa_kelas_xii()) {
            return redirect()->route('siswa.dashboard')->with('error', 'Menu E-Ijazah hanya tersedia untuk siswa Kelas XII saat diaktifkan oleh Admin.');
        }

        $siswa = $this->resolveSiswa($request);
        $kelas = $siswa && $siswa->id_kelas ? DB::table('kelas')->where('id', $siswa->id_kelas)->first() : null;
        $school = DB::table('school_identity')->first();

        return view('pages.siswa.dokumen', [
            'title' => 'E-Ijazah Digital',
            'docType' => 'E-Ijazah',
            'siswa' => $siswa,
            'kelas' => $kelas,
            'school' => $school,
            'hasSklPdf' => false,
        ]);
    }

    public function kelulusan(Request $request)
    {
        $enabled = Schema::hasTable('settings')
            && DB::table('settings')->where('setting_key', 'siswa_kelulusan_enabled')->value('value') === '1';
        if (!$enabled) {
            return redirect()->route('siswa.dashboard')->with('error', 'Pengumuman Kelulusan belum dibuka oleh Admin sekolah.');
        }

        if (!is_siswa_kelas_xii()) {
            return redirect()->route('siswa.dashboard')->with('error', 'Halaman Info Kelulusan khusus untuk peserta didik Kelas XII.');
        }

        $siswa = $this->resolveSiswa($request);
        $kelas = $siswa && $siswa->id_kelas ? DB::table('kelas')->where('id', $siswa->id_kelas)->first() : null;
        $school = DB::table('school_identity')->first();
        $activeYear = $this->activeYear();
        $settings = Schema::hasTable('settings')
            ? DB::table('settings')->pluck('value', 'setting_key')->toArray()
            : [];

        $kelulusanRecord = $this->resolveKelulusanRecordForSiswa($siswa, $activeYear);
        $hasSklPdf = $kelulusanRecord && ! empty($kelulusanRecord->skl_file ?? null)
            && $this->resolveSklPdfFullPath($kelulusanRecord->skl_file) !== null;

        $schedule = $this->getKelulusanSchedule();

        return view('pages.siswa.kelulusan', [
            'title' => 'Pengumuman Kelulusan Kelas XII',
            'siswa' => $siswa,
            'kelas' => $kelas,
            'school' => $school,
            'kelulusanRecord' => $kelulusanRecord,
            'hasSklPdf' => $hasSklPdf,
            'sklDownloadUrl' => $hasSklPdf ? route('siswa.skl.file', ['download' => 1]) : null,
            'openAtIso' => $schedule['openAtIso'],
            'openAtFormatted' => $schedule['openAtFormatted'],
            'isCountdownLocked' => $schedule['isLocked'],
            'serverNowIso' => $schedule['serverNowIso'],
            'nomorSk' => $settings['siswa_kelulusan_sk'] ?? null,
            'pesanKelulusan' => $settings['siswa_kelulusan_pesan'] ?? 'Selamat atas kelulusan Anda! Semoga sukses meraih cita-cita di jenjang berikutnya.',
            'sklEnabled' => ($settings['siswa_skl_enabled'] ?? '0') === '1',
            'eIjazahEnabled' => ($settings['siswa_e_ijazah_enabled'] ?? '0') === '1',
        ]);
    }

    public function logCekKelulusan(Request $request)
    {
        $enabled = Schema::hasTable('settings')
            && DB::table('settings')->where('setting_key', 'siswa_kelulusan_enabled')->value('value') === '1';
        if (!$enabled || !is_siswa_kelas_xii()) {
            return response()->json(['ok' => false, 'message' => 'Akses ditolak.'], 403);
        }

        if ($this->getKelulusanSchedule()['isLocked']) {
            return response()->json(['ok' => false, 'message' => 'Pengumuman belum dibuka.'], 403);
        }

        $siswa = $this->resolveSiswa($request);
        if (!$siswa || !Schema::hasTable('kelulusan_siswa')) {
            return response()->json(['ok' => false], 404);
        }

        $activeYear = $this->activeYear();
        $yearId = $activeYear?->id ? (int) $activeYear->id : null;
        $now = now();

        $existing = DB::table('kelulusan_siswa')
            ->where('siswa_id', $siswa->id)
            ->when($yearId, fn ($q) => $q->where('school_year_id', $yearId))
            ->first();

        if ($existing) {
            $newCount = ((int) ($existing->check_count ?? 0)) + 1;
            DB::table('kelulusan_siswa')->where('id', $existing->id)->update([
                'checked_at' => $existing->checked_at ?: $now,
                'last_checked_at' => $now,
                'check_count' => $newCount,
                'last_ip' => $request->ip(),
                'updated_at' => $now,
            ]);
            $checkedAt = $existing->checked_at ?: $now;
        } else {
            $newCount = 1;
            $checkedAt = $now;
            DB::table('kelulusan_siswa')->insert([
                'siswa_id' => $siswa->id,
                'school_year_id' => $yearId,
                'status_kelulusan' => 'LULUS',
                'checked_at' => $now,
                'last_checked_at' => $now,
                'check_count' => 1,
                'last_ip' => $request->ip(),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return response()->json([
            'ok' => true,
            'checked_at' => format_tanggal_indo($checkedAt, true),
            'check_count' => $newCount,
        ]);
    }

    public function materi(Request $request)
    {
        $siswa = $this->resolveSiswa($request);
        $activeYear = active_school_year();
        $kelasId = $siswa->id_kelas ?? 0;

        $allowedMapelIds = ($kelasId && Schema::hasTable('guru_mapel'))
            ? DB::table('guru_mapel')
                ->where('kelas_id', $kelasId)
                ->when($activeYear && Schema::hasColumn('guru_mapel', 'tahun_ajaran_id'), fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
                ->pluck('mata_pelajaran_id')
                ->unique()
                ->values()
                ->all()
            : [];

        $query = DB::table('materi_belajar')
            ->leftJoin('gtk', 'gtk.id', '=', 'materi_belajar.gtk_id')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'materi_belajar.mata_pelajaran_id')
            ->where(function ($q) use ($kelasId, $allowedMapelIds) {
                $q->where('materi_belajar.kelas_id', $kelasId)
                    ->orWhere(function ($sub) use ($allowedMapelIds) {
                        $sub->whereNull('materi_belajar.kelas_id');
                        if (!empty($allowedMapelIds)) {
                            $sub->whereIn('materi_belajar.mata_pelajaran_id', $allowedMapelIds);
                        }
                    });
            })
            ->select('materi_belajar.*', 'gtk.nama as nama_guru', 'mata_pelajaran.nama as nama_mapel');

        if ($request->filled('mata_pelajaran_id')) {
            $query->where('materi_belajar.mata_pelajaran_id', (int) $request->mata_pelajaran_id);
        }

        if ($request->filled('semester') && Schema::hasColumn('materi_belajar', 'semester')) {
            $query->where('materi_belajar.semester', (string) $request->semester);
        }

        if ($request->filled('keyword')) {
            $kw = trim((string) $request->keyword);
            $query->where(fn ($q) => $q->where('materi_belajar.judul', 'like', "%{$kw}%")->orWhere('mata_pelajaran.nama', 'like', "%{$kw}%")->orWhere('gtk.nama', 'like', "%{$kw}%"));
        }

        return view('pages.siswa.materi', [
            'title' => 'Materi Belajar (LMS)',
            'siswa' => $siswa,
            'materi' => $query->orderBy('materi_belajar.id', 'desc')->paginate(10)->withQueryString(),
        ]);
    }

    public function aksesMateri(Request $request, $id)
    {
        $siswa = $this->resolveSiswa($request);
        $m = DB::table('materi_belajar')
            ->leftJoin('gtk', 'gtk.id', '=', 'materi_belajar.gtk_id')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'materi_belajar.mata_pelajaran_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'materi_belajar.kelas_id')
            ->where('materi_belajar.id', $id)
            ->select('materi_belajar.*', 'gtk.nama as nama_guru', 'mata_pelajaran.nama as nama_mapel', 'kelas.nama as nama_kelas')
            ->first();
        if (!$m) abort(404);

        if ($siswa) {
            DB::table('materi_belajar_log')->insert([
                'materi_id' => $m->id,
                'siswa_id' => $siswa->id,
                'accessed_at' => now(),
            ]);
        }

        if (!$request->boolean('raw') && trim(strip_tags((string) ($m->deskripsi ?? ''))) !== '') {
            return view('pages.siswa.materi_detail', [
                'title' => $m->judul,
                'materi' => $m,
                'siswa' => $siswa,
            ]);
        }

        if ($m->file_path) {
            return redirect(asset($m->file_path));
        }
        if ($m->link_url) {
            return redirect()->away($m->link_url);
        }
        return view('pages.siswa.materi_detail', [
            'title' => $m->judul,
            'materi' => $m,
            'siswa' => $siswa,
        ]);
    }

    public function mataPelajaran(Request $request)
    {
        $siswa = $this->resolveSiswa($request);
        $activeYear = $this->activeYear();
        $mapel = DB::table('guru_mapel')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->leftJoin('gtk', 'gtk.id', '=', 'guru_mapel.gtk_id')
            ->where('guru_mapel.kelas_id', $siswa->id_kelas ?? 0)
            ->when($activeYear, fn ($q) => $q->where('guru_mapel.tahun_ajaran_id', $activeYear->id))
            ->select('guru_mapel.*', 'mata_pelajaran.nama as nama_mapel', 'mata_pelajaran.kode', 'mata_pelajaran.kelompok', 'gtk.nama as nama_guru')
            ->orderBy('mata_pelajaran.urutan')
            ->orderBy('mata_pelajaran.nama')
            ->get();

        return view('pages.siswa.mata_pelajaran', [
            'title' => 'Mata Pelajaran Kelas',
            'siswa' => $siswa,
            'mapel' => $mapel,
        ]);
    }

    public function waliKelas(Request $request)
    {
        $siswa = $this->resolveSiswa($request);
        $kelas = $siswa && $siswa->id_kelas ? DB::table('kelas')->where('id', $siswa->id_kelas)->first() : null;
        $wali = $kelas && $kelas->wali_kelas_id ? DB::table('gtk')->where('id', $kelas->wali_kelas_id)->first() : null;
        $guruWali = $siswa && $siswa->guru_wali_id ? DB::table('gtk')->where('id', $siswa->guru_wali_id)->first() : null;

        return view('pages.siswa.wali_kelas', [
            'title' => 'Informasi Wali Kelas & Guru Wali',
            'siswa' => $siswa,
            'kelas' => $kelas,
            'wali' => $wali,
            'guruWali' => $guruWali,
        ]);
    }

    /**
     * Transparan untuk Siswa & Orang Tua:
     * Tab 1: Profil Guru Wali + Riwayat Catatan Pendampingan (`catatan_pendampingan`).
     * Tab 2: Bimbingan Konseling (BK) — Total Poin, Pelanggaran, Konseling, & Home Visit.
     */
    public function bimbingan(Request $request)
    {
        $siswa = $this->resolveSiswa($request);
        $activeYear = $this->activeYear();
        $tab = (string) $request->query('tab', $request->is('siswa/bk') ? 'bk' : 'guru_wali');
        if (!in_array($tab, ['guru_wali', 'bk'], true)) {
            $tab = 'guru_wali';
        }

        $kelas = $siswa && $siswa->id_kelas ? DB::table('kelas')->where('id', $siswa->id_kelas)->first() : null;
        $wali = $kelas && $kelas->wali_kelas_id ? DB::table('gtk')->where('id', $kelas->wali_kelas_id)->first() : null;
        $guruWali = $siswa && !empty($siswa->guru_wali_id) ? DB::table('gtk')->where('id', $siswa->guru_wali_id)->first() : null;

        // Collect all siswa IDs sharing same NISN so historical guidance/BK records stay visible
        $candidateIds = $siswa ? [(int) $siswa->id] : [];
        if ($siswa && !empty($siswa->nisn) && Schema::hasTable('siswa')) {
            $sameIds = DB::table('siswa')->where('nisn', $siswa->nisn)->pluck('id')->map(fn ($v) => (int) $v)->all();
            $candidateIds = array_values(array_unique(array_merge($candidateIds, $sameIds)));
        }

        $catatanWali = collect();
        if (!empty($candidateIds) && Schema::hasTable('catatan_pendampingan')) {
            $sKey = $siswa ? app(\App\Services\GuruWaliService::class)->studentKeyFor($siswa) : null;
            $catatanWali = DB::table('catatan_pendampingan')
                ->leftJoin('gtk', 'gtk.id', '=', 'catatan_pendampingan.guru_wali_id')
                ->leftJoin('master_program_prioritas as mpp', 'mpp.id', '=', 'catatan_pendampingan.program_prioritas_id')
                ->where(function ($q) use ($candidateIds, $sKey) {
                    $q->whereIn('catatan_pendampingan.siswa_id', $candidateIds);
                    if ($sKey && Schema::hasColumn('catatan_pendampingan', 'student_key')) {
                        $q->orWhere('catatan_pendampingan.student_key', $sKey);
                    }
                })
                ->when(Schema::hasColumn('catatan_pendampingan', 'archived_at'), fn ($q) => $q->whereNull('catatan_pendampingan.archived_at'))
                ->when(Schema::hasColumn('catatan_pendampingan', 'visibilitas_siswa'), fn ($q) => $q->where('catatan_pendampingan.visibilitas_siswa', 1))
                ->select('catatan_pendampingan.*', 'gtk.nama as nama_guru_wali', 'mpp.nama_program as nama_program_prioritas')
                ->orderByDesc('catatan_pendampingan.tanggal')
                ->orderByDesc('catatan_pendampingan.id')
                ->get();
        }

        $pelanggaran = collect();
        $totalPoin = 0;
        if (!empty($candidateIds) && Schema::hasTable('bk_pelanggaran')) {
            $pelanggaran = DB::table('bk_pelanggaran')
                ->whereIn('siswa_id', $candidateIds)
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->get();
            $totalPoin = (int) $pelanggaran->sum('poin');
        }

        $konseling = collect();
        if (!empty($candidateIds) && Schema::hasTable('bk_konseling')) {
            $konseling = DB::table('bk_konseling')
                ->leftJoin('gtk', 'gtk.id', '=', 'bk_konseling.gtk_id')
                ->whereIn('bk_konseling.siswa_id', $candidateIds)
                ->select('bk_konseling.*', 'gtk.nama as nama_konselor')
                ->orderByDesc('bk_konseling.tanggal')
                ->orderByDesc('bk_konseling.id')
                ->get();
        }

        $homeVisits = collect();
        if (!empty($candidateIds) && Schema::hasTable('bk_home_visit')) {
            $homeVisits = DB::table('bk_home_visit')
                ->whereIn('siswa_id', $candidateIds)
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->get();
        }

        return view('pages.siswa.bimbingan', [
            'title' => 'Bimbingan Guru Wali & BK',
            'tab' => $tab,
            'siswa' => $siswa,
            'kelas' => $kelas,
            'wali' => $wali,
            'guruWali' => $guruWali,
            'activeYear' => $activeYear,
            'catatanWali' => $catatanWali,
            'pelanggaran' => $pelanggaran,
            'totalPoin' => $totalPoin,
            'konseling' => $konseling,
            'homeVisits' => $homeVisits,
        ]);
    }

    /**
     * Ekstrakurikuler Saya — otomatis mencocokkan NISN / Nama siswa pada data
     * `ekskul_bdc_members_map` yang disinkronkan dari BENLUTU DATA CENTER.
     */
    public function ekstrakurikuler(Request $request)
    {
        $siswa = $this->resolveSiswa($request);
        $activeYear = $this->activeYear();

        $bdcMap = [];
        if (Schema::hasTable('settings')) {
            $raw = DB::table('settings')->where('setting_key', 'ekskul_bdc_members_map')->value('value');
            if ($raw) {
                $dec = json_decode((string) $raw, true);
                if (is_array($dec)) {
                    $bdcMap = $dec;
                }
            }
        }

        $ekskulTable = Schema::hasTable('extracurriculars')
            ? DB::table('extracurriculars')->orderBy('name')->get()->keyBy(fn ($e) => mb_strtolower(trim((string) $e->name)))
            : collect();

        $myNisn = preg_replace('/[^0-9]/', '', (string) ($siswa->nisn ?? '')) ?? '';
        $myNisnTrim = ltrim($myNisn, '0');
        $myNameNorm = trim(preg_replace('/\s+/u', ' ', mb_strtolower((string) ($siswa->nama ?? ''))) ?? '');

        $myEkskul = [];
        $allEkskul = [];

        foreach ($bdcMap as $key => $info) {
            $members = is_array($info['members'] ?? null) ? $info['members'] : [];
            $isMember = false;
            foreach ($members as $m) {
                $mNisn = preg_replace('/[^0-9]/', '', (string) ($m['nisn'] ?? '')) ?? '';
                $mNisnTrim = ltrim($mNisn, '0');
                $mName = trim(preg_replace('/\s+/u', ' ', mb_strtolower((string) ($m['nama'] ?? ''))) ?? '');

                if (($myNisn !== '' && $mNisn === $myNisn)
                    || ($myNisnTrim !== '' && $mNisnTrim === $myNisnTrim)
                    || ($myNameNorm !== '' && $mName === $myNameNorm)) {
                    $isMember = true;
                    break;
                }
            }

            $dbRec = $ekskulTable->get($key);
            $entry = [
                'name' => (string) ($info['name'] ?? ($dbRec->name ?? '')),
                'pembina_name' => (string) ($info['pembina_name'] ?? '-'),
                'semester_name' => (string) ($info['semester_name'] ?? ''),
                'member_count' => count($members),
                'description' => $dbRec?->description ?? null,
                'cover_image' => $dbRec?->cover_image ?? null,
                'is_member' => $isMember,
                'members' => $members,
            ];

            $allEkskul[] = $entry;
            if ($isMember) {
                $myEkskul[] = $entry;
            }
        }

        // Also include any manually created extracurriculars not in BDC map
        foreach ($ekskulTable as $k => $dbRec) {
            if (!isset($bdcMap[$k])) {
                $allEkskul[] = [
                    'name' => (string) $dbRec->name,
                    'pembina_name' => '-',
                    'semester_name' => '',
                    'member_count' => 0,
                    'description' => $dbRec->description,
                    'cover_image' => $dbRec->cover_image,
                    'is_member' => false,
                    'members' => [],
                ];
            }
        }

        usort($allEkskul, static fn ($a, $b) => strcasecmp($a['name'], $b['name']));

        return view('pages.siswa.ekstrakurikuler', [
            'title' => 'Ekstrakurikuler Saya',
            'siswa' => $siswa,
            'activeYear' => $activeYear,
            'myEkskul' => $myEkskul,
            'allEkskul' => $allEkskul,
        ]);
    }

    /**
     * Rekap Nilai Asesmen Harian, Status Susulan, dan Remedial untuk Siswa & Orang Tua.
     */
    public function nilai(Request $request)
    {
        $siswa = $this->resolveSiswa($request);
        $activeYear = $this->activeYear();
        $selectedMapelId = (int) $request->query('mapel_id', 0);

        $rows = collect();
        $mapelList = collect();
        $mapelSummary = [];
        $stats = [
            'total_asesmen' => 0,
            'rata_rata' => null,
            'belum_ikut' => 0,
            'remedial' => 0,
        ];

        if ($siswa && Schema::hasTable('penilaian_siswa')) {
            $baseQuery = DB::table('penilaian_siswa')
                ->leftJoin('guru_mapel', 'guru_mapel.id', '=', 'penilaian_siswa.guru_mapel_id')
                ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
                ->leftJoin('gtk', 'gtk.id', '=', 'penilaian_siswa.gtk_id')
                ->leftJoin('tujuan_pembelajaran', 'tujuan_pembelajaran.id', '=', 'penilaian_siswa.tujuan_pembelajaran_id')
                ->where('penilaian_siswa.siswa_id', $siswa->id)
                ->when($activeYear, fn ($q) => $q->where(function ($w) use ($activeYear) {
                    $w->where('guru_mapel.tahun_ajaran_id', $activeYear->id)
                        ->orWhereNull('guru_mapel.tahun_ajaran_id');
                }))
                ->select(
                    'penilaian_siswa.*',
                    'mata_pelajaran.id as mapel_id',
                    'mata_pelajaran.nama as nama_mapel',
                    'gtk.nama as nama_guru',
                    'tujuan_pembelajaran.kode_tp',
                    'tujuan_pembelajaran.deskripsi as deskripsi_tp'
                );

            $allRows = (clone $baseQuery)
                ->orderByDesc('penilaian_siswa.tanggal_asesmen')
                ->orderByDesc('penilaian_siswa.id')
                ->get();

            $stats['total_asesmen'] = $allRows->count();
            $numericScores = [];
            foreach ($allRows as $r) {
                $eff = $r->nilai_final ?? $r->nilai_remedial ?? $r->nilai;
                if (($r->status_peserta ?? '') === 'belum_ikut' || $eff === null) {
                    $stats['belum_ikut']++;
                } elseif (is_numeric($eff)) {
                    $numericScores[] = (float) $eff;
                }
                if ($r->nilai_remedial !== null) {
                    $stats['remedial']++;
                }

                $mid = (int) ($r->mapel_id ?? 0);
                $mName = (string) ($r->nama_mapel ?: 'Mata Pelajaran Lainnya');
                if (!isset($mapelSummary[$mid])) {
                    $mapelSummary[$mid] = [
                        'mapel_id' => $mid,
                        'nama_mapel' => $mName,
                        'nama_guru' => (string) ($r->nama_guru ?: '-'),
                        'count' => 0,
                        'scores' => [],
                        'belum_ikut' => 0,
                        'remedial' => 0,
                    ];
                }
                $mapelSummary[$mid]['count']++;
                if (($r->status_peserta ?? '') === 'belum_ikut' || $eff === null) {
                    $mapelSummary[$mid]['belum_ikut']++;
                } elseif (is_numeric($eff)) {
                    $mapelSummary[$mid]['scores'][] = (float) $eff;
                }
                if ($r->nilai_remedial !== null) {
                    $mapelSummary[$mid]['remedial']++;
                }
            }

            if ($numericScores !== []) {
                $stats['rata_rata'] = round(array_sum($numericScores) / count($numericScores), 1);
            }

            foreach ($mapelSummary as &$ms) {
                $ms['avg'] = $ms['scores'] !== [] ? round(array_sum($ms['scores']) / count($ms['scores']), 1) : null;
                unset($ms['scores']);
            }
            unset($ms);
            usort($mapelSummary, static fn ($a, $b) => strcasecmp($a['nama_mapel'], $b['nama_mapel']));

            $mapelList = collect($mapelSummary)->pluck('nama_mapel', 'mapel_id');
            $rows = $selectedMapelId > 0
                ? $allRows->filter(fn ($r) => (int) ($r->mapel_id ?? 0) === $selectedMapelId)->values()
                : $allRows;
        }

        return view('pages.siswa.nilai', [
            'title' => 'Nilai Asesmen & Progres Belajar',
            'siswa' => $siswa,
            'activeYear' => $activeYear,
            'stats' => $stats,
            'mapelSummary' => $mapelSummary,
            'mapelList' => $mapelList,
            'selectedMapelId' => $selectedMapelId,
            'rows' => $rows,
        ]);
    }

    public function jadwal(Request $request)
    {
        $siswa = $this->resolveSiswa($request);
        $activeYear = $this->activeYear();
        $jadwal = DB::table('jadwal_pelajaran')
            ->join('guru_mapel', 'guru_mapel.id', '=', 'jadwal_pelajaran.guru_mapel_id')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->leftJoin('gtk', 'gtk.id', '=', 'guru_mapel.gtk_id')
            ->where('guru_mapel.kelas_id', $siswa->id_kelas ?? 0)
            ->when($activeYear, fn ($q) => $q->where('guru_mapel.tahun_ajaran_id', $activeYear->id))
            ->select('jadwal_pelajaran.*', 'mata_pelajaran.nama as nama_mapel', 'gtk.nama as nama_guru')
            ->orderByRaw("FIELD(jadwal_pelajaran.hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu')")
            ->orderBy('jadwal_pelajaran.jam_mulai')
            ->get();

        return view('pages.siswa.jadwal', [
            'title' => 'Jadwal Pelajaran Siswa',
            'siswa' => $siswa,
            'jadwal' => $jadwal,
            'jadwalByDay' => $jadwal->groupBy('hari'),
            'activeYear' => $activeYear,
        ]);
    }

    public function absensi(Request $request)
    {
        $siswa = $this->resolveSiswa($request);
        $bulan = (int) $request->get('bulan', now()->month);
        $tahun = (int) $request->get('tahun', now()->year);

        $setting = Schema::hasTable('absensi_settings') ? DB::table('absensi_settings')->first() : null;
        $todayLogs = DB::table('absensi')
            ->where('id_siswa', $siswa->id ?? 0)
            ->where('tanggal', now()->toDateString())
            ->orderBy('jam', 'asc')
            ->get();

        $monthLogsAll = DB::table('absensi')
            ->where('id_siswa', $siswa->id ?? 0)
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun)
            ->get();

        $masukMonth = $monthLogsAll->filter(fn ($r) => ($r->jenis ?? 'Masuk') === 'Masuk');
        $stats = [
            'hadir' => $masukMonth->filter(fn ($r) => in_array(strtolower((string) $r->status), ['hadir', 'tepat waktu'], true))->count(),
            'terlambat' => $masukMonth->filter(fn ($r) => str_contains(strtolower((string) $r->status), 'terlambat'))->count(),
            'izin' => $masukMonth->filter(fn ($r) => strtolower((string) $r->status) === 'izin')->count(),
            'sakit' => $masukMonth->filter(fn ($r) => strtolower((string) $r->status) === 'sakit')->count(),
            'dinas_luar' => 0,
        ];

        $manualMonth = $monthLogsAll->filter(fn ($r) => !in_array(strtolower((string) $r->status), ['hadir', 'tepat waktu'], true));
        $summary = [
            'manual_reports' => $manualMonth->count(),
            'pending' => $monthLogsAll->filter(fn ($r) => ($r->status_konfirmasi ?? '') === 'Pending')->count(),
            'approved' => $monthLogsAll->filter(fn ($r) => ($r->status_konfirmasi ?? '') === 'Disetujui')->count(),
            'rejected' => $monthLogsAll->filter(fn ($r) => ($r->status_konfirmasi ?? '') === 'Ditolak')->count(),
        ];

        $logs = DB::table('absensi')
            ->where('id_siswa', $siswa->id ?? 0)
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun)
            ->orderBy('tanggal', 'desc')
            ->orderBy('jam', 'desc')
            ->paginate(10)
            ->withQueryString();

        $absensiSvc = app(\App\Services\AbsensiService::class);
        $waCfg = $absensiSvc->getWaReminderSettings();
        $strictSchoolOnly = ($waCfg['strict_school_location'] ?? '1') === '1';

        $faceService = app(\App\Services\FaceRecognitionService::class);
        $faceCfg = $faceService->getSettings($setting);
        $storedVec = $siswa ? $faceService->parseDescriptor($siswa->face_descriptor ?? null) : null;

        return view('pages.siswa.absensi', [
            'title' => 'Absensi Mandiri Siswa',
            'siswa' => $siswa,
            'logs' => $logs,
            'todayLogs' => $todayLogs,
            'settings' => $setting,
            'setting' => $setting,
            'strictSchoolOnly' => $strictSchoolOnly,
            'stats' => $stats,
            'summary' => $summary,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'faceConfig' => [
                'enabled' => $faceCfg['enabled'],
                'liveness' => $faceCfg['liveness'],
                'threshold' => $faceCfg['threshold'],
                'enrolled' => $storedVec !== null,
                'descriptor' => $storedVec,
            ],
        ]);
    }

    public function submitAbsensi(Request $request)
    {
        $siswa = $this->resolveSiswa($request);
        $isAjax = $request->expectsJson() || $request->ajax();

        if (now()->isWeekend()) {
            $msg = 'Hari libur akhir pekan (Sabtu/Minggu). Sekolah menerapkan 5 hari kerja (Senin–Jumat), sehingga absensi tidak dibuka hari ini.';
            return $isAjax
                ? response()->json(['status' => false, 'message' => $msg], 422)
                : redirect()->back()->with('error', $msg);
        }

        $setting = Schema::hasTable('absensi_settings') ? DB::table('absensi_settings')->first() : null;

        $manualStatus = trim((string) $request->input('manual_status', ''));
        $forceStatus = trim((string) $request->input('force_status', ''));
        $jenis = $request->input('jenis', $request->input('type', 'Masuk'));
        if (!in_array($jenis, ['Masuk', 'Pulang'], true)) {
            $jenis = 'Masuk';
        }

        if ($manualStatus !== '') {
            $status = $manualStatus;
            $jenis = 'Masuk';
        } elseif ($forceStatus !== '') {
            $status = $forceStatus;
        } else {
            $status = trim((string) $request->input('status', 'Hadir'));
            if ($jenis === 'Masuk' && in_array($status, ['Hadir', ''], true)) {
                $batasMasuk = substr((string) ($setting->jam_masuk_selesai ?? '07:30:00'), 0, 5);
                $status = now()->format('H:i') > $batasMasuk ? 'Terlambat' : 'Hadir';
            }
        }

        $todayExists = DB::table('absensi')
            ->where('id_siswa', $siswa->id ?? 0)
            ->where('tanggal', now()->toDateString())
            ->where('jenis', $jenis)
            ->exists();

        if ($todayExists) {
            $msg = "Anda sudah melakukan absensi {$jenis} hari ini.";
            return $isAjax
                ? response()->json(['status' => false, 'message' => $msg], 422)
                : redirect()->back()->with('error', $msg);
        }

        // Server-side GPS Radius Geofence & 128-D Face Recognition Verification for Siswa Masuk/Pulang
        $absensiSvc = app(\App\Services\AbsensiService::class);
        $waCfg = $absensiSvc->getWaReminderSettings();
        $strictSchoolOnly = ($waCfg['strict_school_location'] ?? '1') === '1';
        $allowOutsideSiswa = !$strictSchoolOnly && ((int) ($setting->allow_outside_siswa ?? 0) === 1);

        $lat = (float) ($request->input('latitude') ?: 0);
        $lng = (float) ($request->input('longitude') ?: 0);
        $jarak = 0.0;
        if (abs($lat) >= 0.0001 && abs($lng) >= 0.0001 && !empty($setting->latitude) && !empty($setting->longitude)) {
            $jarak = $absensiSvc->calculateDistanceMeters(
                $lat,
                $lng,
                (float) $setting->latitude,
                (float) $setting->longitude
            );
        }

        if ($manualStatus === '' && $forceStatus === '') {
            $maxRadius = (float) ($setting->radius ?? 100);
            if (!$allowOutsideSiswa) {
                if (abs($lat) < 0.0001 || abs($lng) < 0.0001) {
                    $msg = 'Lokasi GPS perangkat tidak terbaca. Aktifkan GPS dan pastikan Anda berada di lokasi sekolah.';
                    return $isAjax
                        ? response()->json(['status' => false, 'message' => $msg], 422)
                        : redirect()->back()->with('error', $msg);
                }
                if ($maxRadius > 0 && $jarak > $maxRadius) {
                    $msg = 'Anda berada di luar lokasi sekolah (' . round($jarak) . ' m dari batas radius ' . round($maxRadius) . ' m). Absensi wajib dilakukan di lokasi sekolah.';
                    return $isAjax
                        ? response()->json(['status' => false, 'message' => $msg], 422)
                        : redirect()->back()->with('error', $msg);
                }
            }

            $faceService = app(\App\Services\FaceRecognitionService::class);
            $faceCfg = $faceService->getSettings($setting);

            if ($faceCfg['enabled']) {
                if ($faceCfg['liveness'] && (int) $request->input('liveness_verified', 0) !== 1) {
                    $msg = 'Uji kehidupan (anti-foto) belum terpenuhi. Kedipkan mata atau gerakkan kepala sedikit di depan kamera.';
                    return $isAjax
                        ? response()->json(['status' => false, 'message' => $msg], 422)
                        : redirect()->back()->with('error', $msg);
                }
                $check = $faceService->verify(
                    $request->input('live_descriptor'),
                    $siswa->face_descriptor ?? null,
                    $faceCfg['threshold']
                );
                if (!$check['ok']) {
                    return $isAjax
                        ? response()->json(['status' => false, 'message' => $check['message']], 422)
                        : redirect()->back()->with('error', $check['message']);
                }
                $faceVerified = true;
                $faceScore = $check['similarity'];
                $livenessVerified = (int) $request->input('liveness_verified', 0) === 1;
            }
        }

        $fotoFilename = '';
        $rawFoto = (string) $request->input('foto', '');
        if (str_starts_with($rawFoto, 'data:image/')) {
            $dir = public_path('uploads/absensi');
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $parts = explode(',', $rawFoto, 2);
            if (count($parts) === 2) {
                $decoded = base64_decode($parts[1]);
                if ($decoded !== false) {
                    $fotoFilename = time() . '_siswa_' . ($siswa->id ?? '0') . '_' . Str::random(5) . '.jpg';
                    file_put_contents($dir . DIRECTORY_SEPARATOR . $fotoFilename, $decoded);
                }
            }
        }

        $lampiranPath = null;
        if ($request->hasFile('lampiran')) {
            $dir = public_path('uploads/absensi');
            $lampiranPath = \App\Services\ImageOptimizationService::store($request->file('lampiran'), $dir, time() . '_lampiran_siswa_' . Str::random(6), 1400, 82);
        }

        $faceVerified = false;
        $faceScore = null;
        $livenessVerified = false;

        $isAutoApproved = in_array($status, ['Hadir', 'Tepat Waktu', 'Terlambat'], true) && $manualStatus === '' && $forceStatus === '';

        $data = [
            'user_id' => auth()->id(),
            'id_siswa' => $siswa->id ?? null,
            'tanggal' => now()->toDateString(),
            'jam' => now()->format('H:i:s'),
            'jenis' => $jenis,
            'status' => $status,
            'latitude' => (string) ($lat ?: '0'),
            'longitude' => (string) ($lng ?: '0'),
            'jarak' => round($jarak, 2),
            'foto' => $fotoFilename,
            'status_konfirmasi' => $isAutoApproved ? 'Disetujui' : 'Pending',
            'keterangan' => $request->input('keterangan') ?: null,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if ($lampiranPath && Schema::hasColumn('absensi', 'lampiran')) {
            $data['lampiran'] = $lampiranPath;
        }
        if (Schema::hasColumn('absensi', 'face_verified')) {
            $data['face_verified'] = $faceVerified ? 1 : 0;
            $data['face_score'] = $faceScore;
            $data['liveness_verified'] = $livenessVerified ? 1 : 0;
        }

        DB::table('absensi')->insert($data);

        // Automatic real-time WA notification to Parent/Guardian (when enabled in Absensi Settings)
        app(\App\Services\AbsensiService::class)->notifyParentAttendance(
            (int) $siswa->id,
            (string) $jenis,
            (string) $status,
            (string) $data['tanggal'],
            (string) $data['jam'],
            $data['keterangan'] ?? null
        );

        $msg = "Absensi {$jenis} ({$status}) berhasil dicatat.";
        return $isAjax
            ? response()->json(['status' => true, 'message' => $msg])
            : redirect()->back()->with('success', $msg);
    }

    private function bulanNama(int $bulan): string
    {
        $map = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        return $map[$bulan] ?? (string) $bulan;
    }

    public function absensiExportExcel(Request $request)
    {
        $siswa = $this->resolveSiswa($request);
        $bulan = (int) $request->get('bulan', now()->month);
        $tahun = (int) $request->get('tahun', now()->year);
        $bulanLabel = $this->bulanNama($bulan);
        $school = DB::table('school_identity')->first();
        $kelas = ($siswa && $siswa->id_kelas) ? DB::table('kelas')->where('id', $siswa->id_kelas)->value('nama') : '-';

        $logs = DB::table('absensi')
            ->where('id_siswa', $siswa->id ?? 0)
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun)
            ->orderBy('tanggal', 'asc')
            ->orderBy('jam', 'asc')
            ->get();

        $data = $logs->values()->map(fn ($l, $i) => [
            $i + 1,
            format_tanggal_indo($l->tanggal),
            substr((string) $l->jam, 0, 5),
            $l->jenis,
            $l->status,
            (float) ($l->jarak ?? 0) > 0 ? round((float) $l->jarak) . ' m' : '-',
            $l->status_konfirmasi ?: 'Menunggu',
            $l->keterangan ?: '-',
        ])->all();

        $kopLines = array_filter([
            strtoupper((string) ($school->nama_sekolah ?? 'SMA NEGERI BENLUTU')),
            trim(($school->alamat ?? '') . (!empty($school->telepon) ? ' | Telp: ' . $school->telepon : '') . (!empty($school->email) ? ' | Email: ' . $school->email : '')),
            'Nama Siswa: ' . ($siswa->nama ?? '-') . ' | NISN: ' . ($siswa->nisn ?? '-') . ' | Kelas: ' . ($kelas ?: '-'),
        ]);

        return \App\Support\ExcelHelper::download(
            "rekap_absensi_siswa_{$tahun}_{$bulan}.xlsx",
            ['No', 'Tanggal', 'Jam', 'Jenis', 'Status', 'Jarak', 'Konfirmasi', 'Keterangan'],
            $data,
            'Rekap Absensi',
            "REKAPITULASI KEHADIRAN SISWA — {$bulanLabel} {$tahun}",
            $kopLines
        );
    }

    public function absensiExportPdf(Request $request)
    {
        $siswa = $this->resolveSiswa($request);
        $bulan = (int) $request->get('bulan', now()->month);
        $tahun = (int) $request->get('tahun', now()->year);
        $bulanLabel = $this->bulanNama($bulan);
        $kelas = ($siswa && $siswa->id_kelas) ? DB::table('kelas')->where('id', $siswa->id_kelas)->value('nama') : '-';

        $logs = DB::table('absensi')
            ->where('id_siswa', $siswa->id ?? 0)
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun)
            ->orderBy('tanggal', 'asc')
            ->orderBy('jam', 'asc')
            ->get();

        $masuk = $logs->filter(fn ($r) => ($r->jenis ?? 'Masuk') === 'Masuk');
        $summary = [
            ['label' => 'Hadir / Tepat Waktu', 'value' => $masuk->filter(fn ($r) => in_array(strtolower((string) $r->status), ['hadir', 'tepat waktu'], true))->count()],
            ['label' => 'Terlambat', 'value' => $masuk->filter(fn ($r) => str_contains(strtolower((string) $r->status), 'terlambat'))->count()],
            ['label' => 'Izin', 'value' => $masuk->filter(fn ($r) => strtolower((string) $r->status) === 'izin')->count()],
            ['label' => 'Sakit', 'value' => $masuk->filter(fn ($r) => strtolower((string) $r->status) === 'sakit')->count()],
        ];

        return view('pages.shared.print_report', [
            'title' => 'Rekapitulasi Kehadiran Siswa — ' . ($siswa->nama ?? '-'),
            'subtitle' => 'NISN: ' . ($siswa->nisn ?? '-') . ' • Kelas: ' . ($kelas ?: '-') . " • Periode: {$bulanLabel} {$tahun}",
            'summary' => $summary,
            'rows' => $logs,
            'columns' => [
                ['key' => 'tanggal', 'label' => 'Tanggal', 'type' => 'date'],
                ['key' => 'jam', 'label' => 'Jam'],
                ['key' => 'jenis', 'label' => 'Jenis', 'align' => 'text-center'],
                ['key' => 'status', 'label' => 'Status', 'align' => 'text-center'],
                ['key' => 'status_konfirmasi', 'label' => 'Konfirmasi', 'align' => 'text-center'],
                ['key' => 'keterangan', 'label' => 'Keterangan'],
            ],
        ]);
    }

    public function showForcePassword(Request $request)
    {
        $user = $request->user();
        if (!$user || strtolower((string) $user->role) !== 'siswa') {
            return redirect()->to('/');
        }

        if (!(bool) ($user->must_change_password ?? false) && !(bool) session('must_change_password')) {
            return is_native_mobile_app($request)
                ? redirect()->route('mobile.home')
                : redirect()->route('siswa.dashboard');
        }

        $siswa = $this->resolveSiswa($request);
        $nisn = $user->resolveSiswaNisn();

        return view('pages.siswa.force_password', [
            'title' => 'Wajib Ganti Kata Sandi',
            'user' => $user,
            'siswa' => $siswa,
            'nisn' => $nisn,
        ]);
    }

    public function updateForcePassword(Request $request)
    {
        $user = $request->user();
        if (!$user || strtolower((string) $user->role) !== 'siswa') {
            return redirect()->to('/');
        }

        $v = $request->validate([
            'password' => 'required|string|min:6|confirmed',
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $newPassword = (string) $v['password'];
        $nisn = $user->resolveSiswaNisn();

        if (($nisn !== '' && $newPassword === $nisn) || $newPassword === '123456') {
            return back()->withErrors([
                'password' => 'Kata sandi baru tidak boleh sama dengan NISN atau kata sandi bawaan.',
            ]);
        }

        $update = [
            'password' => Hash::make($newPassword),
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('users', 'password_plain')) {
            $update['password_plain'] = null;
        }
        if (Schema::hasColumn('users', 'must_change_password')) {
            $update['must_change_password'] = 0;
        }

        DB::table('users')->where('id', $user->id)->update($update);
        session()->forget('must_change_password');

        if (is_native_mobile_app($request)) {
            return redirect()->route('mobile.home')->with('success', 'Kata sandi baru berhasil disimpan! Selamat datang di Portal Siswa.');
        }

        $ua = (string) $request->userAgent();
        if ((bool) preg_match('/android|iphone|ipad|ipod|mobile|tablet|silk|playbook|harmonyos|miui|samsungbrowser/i', $ua)) {
            return redirect()->route('public.launch_mobile', ['next' => 'app']);
        }

        return redirect()->route('siswa.dashboard')->with('success', 'Kata sandi baru berhasil disimpan! Selamat datang di Portal Siswa.');
    }
}
