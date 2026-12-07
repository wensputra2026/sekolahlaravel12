<?php

namespace App\Http\Controllers\Gtk\Concerns;

use App\Support\ExcelHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

trait HandlesGtkRemedial
{
    public function remedial(Request $request)
    {
        $gtk = $this->resolveGtk($request);
        $gtkId = $gtk->id ?? 0;
        $filterGmId = (int) $request->query('guru_mapel_id', 0);

        $remedial = DB::table('remedial_pengayaan')
            ->join('penilaian_siswa', 'penilaian_siswa.id', '=', 'remedial_pengayaan.penilaian_siswa_id')
            ->leftJoin('siswa', 'siswa.id', '=', 'penilaian_siswa.siswa_id')
            ->leftJoin('guru_mapel', 'guru_mapel.id', '=', 'penilaian_siswa.guru_mapel_id')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
            ->where('penilaian_siswa.gtk_id', $gtkId)
            ->when($filterGmId > 0, fn ($q) => $q->where('penilaian_siswa.guru_mapel_id', $filterGmId))
            ->select(
                'remedial_pengayaan.*',
                'siswa.nama as nama_siswa',
                'mata_pelajaran.nama as nama_mapel',
                'kelas.nama as nama_kelas',
                'penilaian_siswa.guru_mapel_id',
                'penilaian_siswa.jenis_nilai',
                'penilaian_siswa.judul_asesmen',
                'penilaian_siswa.tanggal_asesmen',
                'penilaian_siswa.nilai as nilai_awal',
                'guru_mapel.kkm'
            )
            ->orderBy('remedial_pengayaan.id', 'desc')
            ->paginate(12)
            ->withQueryString();

        $penilaianList = DB::table('penilaian_siswa')
            ->leftJoin('siswa', 'siswa.id', '=', 'penilaian_siswa.siswa_id')
            ->leftJoin('guru_mapel', 'guru_mapel.id', '=', 'penilaian_siswa.guru_mapel_id')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
            ->where('penilaian_siswa.gtk_id', $gtkId)
            ->whereNotNull('penilaian_siswa.nilai')
            ->when($filterGmId > 0, fn ($q) => $q->where('penilaian_siswa.guru_mapel_id', $filterGmId))
            ->select(
                'penilaian_siswa.id',
                'siswa.nama as nama_siswa',
                'mata_pelajaran.nama as nama_mapel',
                'kelas.nama as nama_kelas',
                'penilaian_siswa.jenis_nilai',
                'penilaian_siswa.judul_asesmen',
                'penilaian_siswa.tanggal_asesmen',
                'penilaian_siswa.nilai',
                'guru_mapel.kkm'
            )
            ->orderBy('siswa.nama', 'asc')
            ->orderByDesc('penilaian_siswa.id')
            ->get();

        return view('pages.gtk.remedial', [
            'title' => 'Remedial & Pengayaan',
            'gtk' => $gtk,
            'remedial' => $remedial,
            'penilaianList' => $penilaianList,
            'filterGmId' => $filterGmId,
        ]);
    }

    public function storeRemedial(Request $request)
    {
        if ($request->filled('update_id')) {
            return $this->updateRemedial($request, $request->input('update_id'));
        }

        $gtk = $this->resolveGtk($request);
        $v = $request->validate([
            'penilaian_siswa_id' => 'required|integer',
            'tanggal_pelaksanaan' => 'nullable|date',
            'jenis' => 'required|in:Remedial,Pengayaan',
            'bentuk_kegiatan' => 'required|string|max:255',
            'nilai_hasil' => 'required|numeric|min:0|max:100',
        ]);

        $penilaian = DB::table('penilaian_siswa')->where('id', $v['penilaian_siswa_id'])->first();
        if (!$penilaian || ($gtk && !auth()->user()?->isAdmin() && (int) $penilaian->gtk_id !== (int) $gtk->id)) {
            return redirect()->back()->with('error', 'Data penilaian tidak ditemukan atau bukan milik Anda.');
        }

        $payload = [
            'penilaian_siswa_id' => $v['penilaian_siswa_id'],
            'jenis' => $v['jenis'],
            'bentuk_kegiatan' => $v['bentuk_kegiatan'],
            'nilai_hasil' => $v['nilai_hasil'],
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('remedial_pengayaan', 'tanggal_pelaksanaan')) {
            $payload['tanggal_pelaksanaan'] = $v['tanggal_pelaksanaan'] ?: now()->toDateString();
        }

        DB::table('remedial_pengayaan')->insert($payload);
        $this->syncRemedialToAssessmentAndRapor((int) $penilaian->id);

        $this->logGtkActivity('tambah_remedial', 'Menambah data ' . $v['jenis']);

        return redirect()->back()->with('success', 'Data ' . $v['jenis'] . ' berhasil disimpan & nilai akhir e-Rapor otomatis diperbarui.');
    }

    public function updateRemedial(Request $request, $id)
    {
        $gtk = $this->resolveGtk($request);
        $row = DB::table('remedial_pengayaan')
            ->join('penilaian_siswa', 'penilaian_siswa.id', '=', 'remedial_pengayaan.penilaian_siswa_id')
            ->where('remedial_pengayaan.id', $id)
            ->select('remedial_pengayaan.*', 'penilaian_siswa.gtk_id')
            ->first();

        if (!$row || ($gtk && !auth()->user()?->isAdmin() && (int) $row->gtk_id !== (int) $gtk->id)) {
            return redirect()->back()->with('error', 'Data tidak ditemukan atau akses ditolak.');
        }

        $v = $request->validate([
            'tanggal_pelaksanaan' => 'nullable|date',
            'jenis' => 'nullable|in:Remedial,Pengayaan',
            'bentuk_kegiatan' => 'required|string|max:255',
            'nilai_hasil' => 'nullable|numeric|min:0|max:100',
        ]);

        $update = [
            'jenis' => $v['jenis'] ?? $row->jenis,
            'bentuk_kegiatan' => $v['bentuk_kegiatan'],
            'nilai_hasil' => $v['nilai_hasil'] ?? $row->nilai_hasil,
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('remedial_pengayaan', 'tanggal_pelaksanaan') && !empty($v['tanggal_pelaksanaan'])) {
            $update['tanggal_pelaksanaan'] = $v['tanggal_pelaksanaan'];
        }

        DB::table('remedial_pengayaan')->where('id', $id)->update($update);
        $this->syncRemedialToAssessmentAndRapor((int) $row->penilaian_siswa_id);

        return redirect()->back()->with('success', 'Data remedial / pengayaan diperbarui & nilai akhir e-Rapor otomatis disinkronkan.');
    }

    public function deleteRemedial(Request $request, $id)
    {
        $gtk = $this->resolveGtk($request);
        $row = DB::table('remedial_pengayaan')
            ->join('penilaian_siswa', 'penilaian_siswa.id', '=', 'remedial_pengayaan.penilaian_siswa_id')
            ->where('remedial_pengayaan.id', $id)
            ->select('remedial_pengayaan.*', 'penilaian_siswa.gtk_id')
            ->first();

        if (!$row || ($gtk && !auth()->user()?->isAdmin() && (int) $row->gtk_id !== (int) $gtk->id)) {
            return redirect()->back()->with('error', 'Data tidak ditemukan atau akses ditolak.');
        }

        $penilaianId = (int) $row->penilaian_siswa_id;
        DB::table('remedial_pengayaan')->where('id', $id)->delete();
        $this->syncRemedialToAssessmentAndRapor($penilaianId);

        return redirect()->back()->with('success', 'Data remedial / pengayaan berhasil dihapus & nilai akhir diperbarui.');
    }

    // =========================================================================
    // PRIVATE HELPERS
    // =========================================================================

    private function syncRemedialToAssessmentAndRapor(int $penilaianSiswaId): void
    {
        $penilaian = DB::table('penilaian_siswa')->where('id', $penilaianSiswaId)->first();
        if (!$penilaian || $penilaian->nilai === null) {
            return;
        }

        $bestRemedial = DB::table('remedial_pengayaan')
            ->where('penilaian_siswa_id', $penilaianSiswaId)
            ->where('jenis', 'Remedial')
            ->max('nilai_hasil');

        $skema = Schema::hasTable('penilaian_skema')
            ? DB::table('penilaian_skema')->where('guru_mapel_id', $penilaian->guru_mapel_id)->orderByDesc('id')->first()
            : null;
        $gm = DB::table('guru_mapel')->where('id', $penilaian->guru_mapel_id)->first(['kkm']);
        $kktp = (int) ($skema->kktp ?? $gm->kkm ?? 75);
        $policy = (string) ($skema->remedial_policy ?? 'terbaik');

        $remScore = $bestRemedial !== null ? (float) $bestRemedial : null;
        $grading = app(\App\Services\KurikulumMerdekaGradingService::class);
        $finalScore = $grading->resolveEffectiveScore((float) $penilaian->nilai, $remScore, $kktp, $policy);

        DB::table('penilaian_siswa')->where('id', $penilaianSiswaId)->update([
            'nilai_remedial' => $remScore,
            'nilai_final' => $finalScore,
            'updated_at' => now(),
        ]);

        if (!empty($penilaian->guru_mapel_id)) {
            app(\App\Http\Controllers\EraporPenilaianController::class)
                ->recalculateForGuruMapelId((int) $penilaian->guru_mapel_id);
        }
    }
}
