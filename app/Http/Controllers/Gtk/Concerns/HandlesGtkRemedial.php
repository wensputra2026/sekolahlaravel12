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

        $remedial = DB::table('remedial_pengayaan')
            ->join('penilaian_siswa', 'penilaian_siswa.id', '=', 'remedial_pengayaan.penilaian_siswa_id')
            ->leftJoin('siswa', 'siswa.id', '=', 'penilaian_siswa.siswa_id')
            ->leftJoin('guru_mapel', 'guru_mapel.id', '=', 'penilaian_siswa.guru_mapel_id')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
            ->where('penilaian_siswa.gtk_id', $gtkId)
            ->select(
                'remedial_pengayaan.*',
                'siswa.nama as nama_siswa',
                'mata_pelajaran.nama as nama_mapel',
                'kelas.nama as nama_kelas',
                'penilaian_siswa.jenis_nilai',
                'penilaian_siswa.nilai as nilai_awal',
                'guru_mapel.kkm'
            )
            ->orderBy('remedial_pengayaan.id', 'desc')
            ->paginate(10);

        $penilaianList = DB::table('penilaian_siswa')
            ->leftJoin('siswa', 'siswa.id', '=', 'penilaian_siswa.siswa_id')
            ->leftJoin('guru_mapel', 'guru_mapel.id', '=', 'penilaian_siswa.guru_mapel_id')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
            ->where('penilaian_siswa.gtk_id', $gtkId)
            ->select(
                'penilaian_siswa.id',
                'siswa.nama as nama_siswa',
                'mata_pelajaran.nama as nama_mapel',
                'kelas.nama as nama_kelas',
                'penilaian_siswa.jenis_nilai',
                'penilaian_siswa.nilai',
                'guru_mapel.kkm'
            )
            ->orderBy('siswa.nama', 'asc')
            ->get();

        return view('pages.gtk.remedial', [
            'title' => 'Remedial & Pengayaan',
            'gtk' => $gtk,
            'remedial' => $remedial,
            'penilaianList' => $penilaianList,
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
            'jenis' => 'required|in:Remedial,Pengayaan',
            'bentuk_kegiatan' => 'required|string|max:255',
            'nilai_hasil' => 'required|numeric|min:0|max:100',
        ]);

        $penilaian = DB::table('penilaian_siswa')->where('id', $v['penilaian_siswa_id'])->first();
        if (!$penilaian || ($gtk && !auth()->user()?->isAdmin() && (int) $penilaian->gtk_id !== (int) $gtk->id)) {
            return redirect()->back()->with('error', 'Data penilaian tidak ditemukan atau bukan milik Anda.');
        }

        DB::table('remedial_pengayaan')->insert([
            'penilaian_siswa_id' => $v['penilaian_siswa_id'],
            'jenis' => $v['jenis'],
            'bentuk_kegiatan' => $v['bentuk_kegiatan'],
            'nilai_hasil' => $v['nilai_hasil'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->logGtkActivity('tambah_remedial', 'Menambah data ' . $v['jenis']);

        return redirect()->back()->with('success', 'Data remedial / pengayaan berhasil ditambahkan.');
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
            'jenis' => 'nullable|in:Remedial,Pengayaan',
            'bentuk_kegiatan' => 'required|string|max:255',
            'nilai_hasil' => 'nullable|numeric|min:0|max:100',
        ]);

        DB::table('remedial_pengayaan')->where('id', $id)->update([
            'jenis' => $v['jenis'] ?? $row->jenis,
            'bentuk_kegiatan' => $v['bentuk_kegiatan'],
            'nilai_hasil' => $v['nilai_hasil'] ?? null,
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Data remedial / pengayaan berhasil diperbarui.');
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

        DB::table('remedial_pengayaan')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Data remedial / pengayaan berhasil dihapus.');
    }

    // =========================================================================
    // PRIVATE HELPERS
    // =========================================================================
}
