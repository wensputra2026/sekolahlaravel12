<?php

namespace App\Http\Controllers\Gtk\Concerns;

use App\Support\ExcelHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

trait HandlesGtkGuruWali
{
    public function guruWali(Request $request)
    {
        if ($request->filled('catatan_siswa_id')) {
            return $this->guruWaliCatatan($request, $request->input('catatan_siswa_id'));
        }

        $gtk = $this->resolveGtk($request);
        $activeYear = $this->activeYear();

        $students = DB::table('siswa')
            ->leftJoin('kelas', 'kelas.id', '=', 'siswa.id_kelas')
            ->where('siswa.guru_wali_id', $gtk->id ?? 0)
            ->where('siswa.status', 'Aktif')
            ->when($activeYear, fn ($q) => $q->where('siswa.school_year_id', $activeYear->id))
            ->select('siswa.*', 'kelas.nama as nama_kelas')
            ->orderBy('kelas.nama')
            ->orderBy('siswa.nama')
            ->get();

        $catatan = DB::table('catatan_pendampingan')
            ->leftJoin('siswa', 'siswa.id', '=', 'catatan_pendampingan.siswa_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'siswa.id_kelas')
            ->where('catatan_pendampingan.guru_wali_id', $gtk->id ?? 0)
            ->select('catatan_pendampingan.*', 'siswa.nama as nama_siswa', 'siswa.nisn', 'kelas.nama as nama_kelas')
            ->orderBy('catatan_pendampingan.tanggal', 'desc')
            ->orderBy('catatan_pendampingan.id', 'desc')
            ->limit(30)
            ->get();

        return view('pages.gtk.guru_wali', [
            'title' => 'Siswa Bimbingan (Guru Wali)',
            'gtk' => $gtk,
            'activeYear' => $activeYear,
            'students' => $students,
            'catatan' => $catatan,
        ]);
    }

    public function guruWaliCatatan(Request $request, $siswaId)
    {
        $gtk = $this->resolveGtk($request);
        $activeYear = $this->activeYear();

        $siswa = DB::table('siswa')
            ->leftJoin('kelas', 'kelas.id', '=', 'siswa.id_kelas')
            ->where('siswa.id', $siswaId)
            ->when($gtk && !auth()->user()?->isAdmin(), fn ($q) => $q->where('siswa.guru_wali_id', $gtk->id))
            ->select('siswa.*', 'kelas.nama as nama_kelas')
            ->first();

        if (!$siswa) {
            return redirect()->route('gtk.guru_wali')->with('error', 'Data siswa tidak ditemukan atau bukan siswa bimbingan Anda.');
        }

        $catatan = DB::table('catatan_pendampingan')
            ->where('siswa_id', $siswa->id)
            ->when($gtk && !auth()->user()?->isAdmin(), fn ($q) => $q->where('guru_wali_id', $gtk->id))
            ->orderBy('tanggal', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        return view('pages.gtk.guru_wali_catatan', [
            'title' => 'Catatan Pendampingan: ' . $siswa->nama,
            'gtk' => $gtk,
            'activeYear' => $activeYear,
            'siswa' => $siswa,
            'catatan' => $catatan,
        ]);
    }

    public function guruWaliCatatanJson(Request $request, $siswaId)
    {
        $gtk = $this->resolveGtk($request);
        $siswa = DB::table('siswa')
            ->where('id', $siswaId)
            ->when($gtk && !auth()->user()?->isAdmin(), fn ($q) => $q->where('guru_wali_id', $gtk->id))
            ->first();

        if (!$siswa) {
            return response()->json(['status' => 'error', 'message' => 'Siswa tidak ditemukan.'], 404);
        }

        $catatan = DB::table('catatan_pendampingan')
            ->where('siswa_id', $siswa->id)
            ->when($gtk && !auth()->user()?->isAdmin(), fn ($q) => $q->where('guru_wali_id', $gtk->id))
            ->orderBy('tanggal', 'desc')
            ->orderBy('id', 'desc')
            ->limit(15)
            ->get();

        return response()->json([
            'status' => 'ok',
            'items' => $catatan->map(fn ($c) => [
                'id' => $c->id,
                'tanggal_indo' => format_tanggal_indo($c->tanggal),
                'topik' => $c->topik,
                'permasalahan_html' => render_rich_note($c->permasalahan),
                'solusi_html' => render_rich_note($c->solusi_tindakan),
                'catatan_html' => render_rich_note($c->catatan),
                'delete_url' => route('gtk.guru_wali.catatan.delete', $c->id),
            ])->values(),
        ]);
    }

    public function storeCatatanPendampingan(Request $request)
    {
        $gtk = $this->resolveGtk($request);
        $activeYear = $this->activeYear();
        $v = $request->validate([
            'siswa_id' => 'required|integer',
            'tanggal' => 'required|date',
            'topik' => 'required|string|max:200',
            'permasalahan' => 'nullable|string',
            'solusi_tindakan' => 'nullable|string',
            'catatan' => 'nullable|string',
        ]);

        // Verify ownership of mentored student
        $student = DB::table('siswa')->where('id', $v['siswa_id'])->first();
        if (!$student || ($gtk && !auth()->user()?->isAdmin() && (int) $student->guru_wali_id !== (int) $gtk->id)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['status' => 'error', 'message' => 'Siswa tersebut bukan siswa bimbingan Anda.'], 403);
            }
            return redirect()->back()->with('error', 'Siswa tersebut bukan siswa bimbingan Anda.');
        }

        $permasalahan = sanitize_rich_note($v['permasalahan'] ?? null) ?: null;
        $solusi = sanitize_rich_note($v['solusi_tindakan'] ?? null) ?: null;
        $catatan = sanitize_rich_note($v['catatan'] ?? null) ?: null;

        $id = DB::table('catatan_pendampingan')->insertGetId([
            'guru_wali_id' => $gtk->id ?? null,
            'siswa_id' => $v['siswa_id'],
            'tahun_ajaran_id' => $activeYear->id ?? null,
            'tanggal' => $v['tanggal'],
            'topik' => $v['topik'],
            'permasalahan' => $permasalahan,
            'solusi_tindakan' => $solusi,
            'catatan' => $catatan,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->logGtkActivity('catatan_guru_wali', 'Menambah catatan pendampingan untuk ' . $student->nama);

        // Immediately notify student in Web Portal & Android APK
        \App\Services\PortalNotificationService::notifyStudentBySiswaId(
            (int) $v['siswa_id'],
            'gw_catatan_' . $id,
            'info',
            'Guru Wali',
            'Bimbingan Guru Wali: ' . Str::limit($v['topik'], 70),
            'Arahan baru dari ' . ($gtk->nama ?? 'Guru Wali') . ' (' . format_tanggal_indo($v['tanggal']) . '). Klik untuk membaca selengkapnya.',
            url('siswa/bimbingan?tab=guru_wali')
        );

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'ok',
                'message' => 'Catatan pendampingan siswa berhasil disimpan.',
                'item' => [
                    'id' => $id,
                    'tanggal_indo' => format_tanggal_indo($v['tanggal']),
                    'topik' => $v['topik'],
                    'permasalahan_html' => render_rich_note($permasalahan),
                    'solusi_html' => render_rich_note($solusi),
                    'catatan_html' => render_rich_note($catatan),
                    'delete_url' => route('gtk.guru_wali.catatan.delete', $id),
                ],
            ]);
        }

        return redirect()->back()->with('success', 'Catatan pendampingan siswa berhasil disimpan.');
    }

    public function deleteCatatanPendampingan(Request $request, $id)
    {
        $gtk = $this->resolveGtk($request);
        $catatan = DB::table('catatan_pendampingan')->where('id', $id)->first();

        if (!$catatan || ($gtk && !auth()->user()?->isAdmin() && (int) $catatan->guru_wali_id !== (int) $gtk->id)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['status' => 'error', 'message' => 'Catatan tidak ditemukan atau akses ditolak.'], 403);
            }
            return redirect()->back()->with('error', 'Catatan pendampingan tidak ditemukan atau akses ditolak.');
        }

        DB::table('catatan_pendampingan')->where('id', $id)->delete();
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['status' => 'ok', 'message' => 'Catatan pendampingan berhasil dihapus.']);
        }
        return redirect()->back()->with('success', 'Catatan pendampingan berhasil dihapus.');
    }
}
