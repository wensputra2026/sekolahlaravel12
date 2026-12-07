<?php

namespace App\Http\Controllers\Gtk;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BkController extends Controller
{
    public function index()
    {
        $recentPelanggaran = DB::table('bk_pelanggaran')
            ->leftJoin('siswa', 'siswa.id', '=', 'bk_pelanggaran.siswa_id')
            ->select('bk_pelanggaran.tanggal', 'siswa.nama as nama_siswa', 'bk_pelanggaran.jenis_pelanggaran', 'bk_pelanggaran.poin', 'bk_pelanggaran.status')
            ->orderByDesc('bk_pelanggaran.tanggal')
            ->orderByDesc('bk_pelanggaran.id')
            ->limit(6)
            ->get();

        $recentKonseling = DB::table('bk_konseling')
            ->leftJoin('siswa', 'siswa.id', '=', 'bk_konseling.siswa_id')
            ->select('bk_konseling.tanggal', 'siswa.nama as nama_siswa', 'bk_konseling.jenis_layanan', 'bk_konseling.status')
            ->orderByDesc('bk_konseling.tanggal')
            ->orderByDesc('bk_konseling.id')
            ->limit(6)
            ->get();

        return view('pages.gtk.shared.dashboard', [
            'title' => 'Dashboard Bimbingan Konseling (BK)',
            'subtitle' => 'Pembinaan karakter, catatan pelanggaran siswa, layanan konseling, dan kunjungan rumah (home visit).',
            'cards' => [
                ['label' => 'Catatan Pelanggaran', 'value' => DB::table('bk_pelanggaran')->count(), 'url' => url('gtk/bk/pelanggaran'), 'color' => 'text-error-600', 'hint' => 'Lihat Data'],
                ['label' => 'Layanan Konseling', 'value' => DB::table('bk_konseling')->count(), 'url' => url('gtk/bk/konseling'), 'color' => 'text-brand-600', 'hint' => 'Lihat Data'],
                ['label' => 'Home Visit', 'value' => DB::table('bk_home_visit')->count(), 'url' => url('gtk/bk/home_visit'), 'hint' => 'Lihat Data'],
                ['label' => 'Referensi Poin', 'value' => DB::table('bk_ref_pelanggaran')->count(), 'url' => url('gtk/bk/referensi'), 'hint' => 'Kelola Referensi'],
            ],
            'quickLinks' => [
                ['label' => 'Data Pelanggaran Siswa', 'url' => url('gtk/bk/pelanggaran')],
                ['label' => 'Catat Layanan Konseling', 'url' => url('gtk/bk/konseling')],
                ['label' => 'Kunjungan Rumah (Home Visit)', 'url' => url('gtk/bk/home_visit')],
                ['label' => 'Referensi Jenis & Poin Pelanggaran', 'url' => url('gtk/bk/referensi')],
            ],
            'recentTable' => [
                'title' => 'Pelanggaran Siswa Terbaru',
                'viewAllUrl' => url('gtk/bk/pelanggaran'),
                'rows' => $recentPelanggaran,
                'columns' => [
                    ['key' => 'tanggal', 'label' => 'Tanggal', 'type' => 'date'],
                    ['key' => 'nama_siswa', 'label' => 'Siswa', 'class' => 'font-semibold text-gray-800 dark:text-white'],
                    ['key' => 'jenis_pelanggaran', 'label' => 'Pelanggaran'],
                    ['key' => 'poin', 'label' => 'Poin', 'type' => 'badge', 'align' => 'text-center'],
                ],
            ],
            'secondaryTable' => [
                'title' => 'Layanan Konseling Terbaru',
                'viewAllUrl' => url('gtk/bk/konseling'),
                'rows' => $recentKonseling,
                'columns' => [
                    ['key' => 'tanggal', 'label' => 'Tanggal', 'type' => 'date'],
                    ['key' => 'nama_siswa', 'label' => 'Siswa', 'class' => 'font-semibold text-gray-800 dark:text-white'],
                    ['key' => 'jenis_layanan', 'label' => 'Layanan', 'type' => 'badge'],
                    ['key' => 'status', 'label' => 'Status', 'type' => 'badge'],
                ],
            ],
        ]);
    }

    private function studentOptions(): array
    {
        return DB::table('siswa')->where('status', 'Aktif')->orderBy('nama')->pluck('nama', 'id')->toArray();
    }

    public function pelanggaran(Request $request)
    {
        $query = DB::table('bk_pelanggaran')
            ->leftJoin('siswa', 'siswa.id', '=', 'bk_pelanggaran.siswa_id')
            ->select('bk_pelanggaran.*', 'siswa.nama as nama_siswa');

        if ($request->filled('keyword')) {
            $kw = trim($request->keyword);
            $query->where(fn ($q) => $q->where('siswa.nama', 'like', "%{$kw}%")->orWhere('bk_pelanggaran.jenis_pelanggaran', 'like', "%{$kw}%"));
        }
        if ($request->filled('status')) {
            $query->where('bk_pelanggaran.status', $request->status);
        }
        if ($request->filled('tgl_awal')) {
            $query->where('bk_pelanggaran.tanggal', '>=', $request->tgl_awal);
        }
        if ($request->filled('tgl_akhir')) {
            $query->where('bk_pelanggaran.tanggal', '<=', $request->tgl_akhir);
        }

        $rows = $query->orderBy('bk_pelanggaran.tanggal', 'desc')->orderByDesc('bk_pelanggaran.id')->paginate(10)->withQueryString();
        $refs = DB::table('bk_ref_pelanggaran')->orderBy('jenis')->get();
        $refOpts = $refs->pluck('jenis', 'jenis')->toArray();
        $poinMap = $refs->pluck('poin', 'jenis')->toArray();

        return view('pages.gtk.shared.crud_table', [
            'title' => 'Data Pelanggaran Siswa',
            'dateRangeFilter' => true,
            'filters' => [
                ['name' => 'status', 'placeholder' => '-- Semua Status --', 'options' => ['Baru' => 'Baru', 'Proses' => 'Proses', 'Selesai' => 'Selesai']],
            ],
            'rows' => $rows,
            'columns' => [
                ['key' => 'tanggal', 'label' => 'Tanggal', 'type' => 'date'],
                ['key' => 'nama_siswa', 'label' => 'Nama Siswa', 'class' => 'font-semibold text-gray-800 dark:text-white'],
                ['key' => 'jenis_pelanggaran', 'label' => 'Jenis Pelanggaran'],
                ['key' => 'poin', 'label' => 'Poin', 'align' => 'text-center', 'type' => 'badge'],
                ['key' => 'penanganan', 'label' => 'Penanganan'],
                ['key' => 'status', 'label' => 'Status', 'type' => 'badge'],
            ],
            'storeUrl' => url('gtk/bk/pelanggaran/store'),
            'updateUrlBase' => url('gtk/bk/pelanggaran/update'),
            'deleteUrlBase' => url('gtk/bk/pelanggaran/delete'),
            'addLabel' => 'Catat Pelanggaran',
            'fields' => [
                ['name' => 'siswa_id', 'label' => 'Siswa', 'type' => 'select', 'options' => $this->studentOptions(), 'required' => true],
                ['name' => 'tanggal', 'label' => 'Tanggal', 'type' => 'date', 'default' => date('Y-m-d'), 'required' => true],
                ['name' => 'jenis_pelanggaran', 'label' => 'Jenis Pelanggaran', 'type' => 'select', 'options' => $refOpts ?: ['Terlambat' => 'Terlambat'], 'autofillMap' => $poinMap, 'autofillTarget' => 'poin', 'required' => true],
                ['name' => 'poin', 'label' => 'Poin', 'type' => 'number', 'default' => 5],
                ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => ['Baru' => 'Baru', 'Proses' => 'Proses', 'Selesai' => 'Selesai'], 'default' => 'Proses'],
                ['name' => 'keterangan', 'label' => 'Keterangan', 'type' => 'textarea'],
                ['name' => 'penanganan', 'label' => 'Tindakan / Penanganan'],
            ],
        ]);
    }

    public function storePelanggaran(Request $request)
    {
        $request->validate(['siswa_id' => 'required|integer', 'tanggal' => 'required|date', 'jenis_pelanggaran' => 'required']);
        $ref = DB::table('bk_ref_pelanggaran')->where('jenis', $request->jenis_pelanggaran)->first();
        $poin = $request->filled('poin') ? (int) $request->poin : ($ref->poin ?? 5);
        $id = DB::table('bk_pelanggaran')->insertGetId([
            'siswa_id' => $request->siswa_id,
            'tanggal' => $request->tanggal,
            'jenis_pelanggaran' => $request->jenis_pelanggaran,
            'poin' => $poin,
            'keterangan' => $request->keterangan,
            'penanganan' => $request->penanganan,
            'status' => in_array($request->status, ['Baru', 'Proses', 'Selesai'], true) ? $request->status : 'Proses',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        \App\Services\PortalNotificationService::notifyStudentBySiswaId(
            (int) $request->siswa_id,
            'bk_pelanggaran_' . $id,
            'warning',
            'BK',
            'Catatan Tata Tertib (BK): ' . \Illuminate\Support\Str::limit((string) $request->jenis_pelanggaran, 60) . " (+{$poin} poin)",
            'Tanggal ' . format_tanggal_indo($request->tanggal) . ($request->penanganan ? ' • Penanganan: ' . \Illuminate\Support\Str::limit((string) $request->penanganan, 90) : ''),
            url('siswa/bimbingan?tab=bk')
        );
        return redirect()->back()->with('success', 'Catatan pelanggaran berhasil disimpan.');
    }

    public function deletePelanggaran($id)
    {
        DB::table('bk_pelanggaran')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Catatan pelanggaran dihapus.');
    }

    public function konseling(Request $request)
    {
        $query = DB::table('bk_konseling')
            ->leftJoin('siswa', 'siswa.id', '=', 'bk_konseling.siswa_id')
            ->select('bk_konseling.*', 'siswa.nama as nama_siswa')
            ->when($request->filled('keyword'), fn ($q) => $q->where('siswa.nama', 'like', '%' . trim($request->keyword) . '%')->orWhere('bk_konseling.permasalahan', 'like', '%' . trim($request->keyword) . '%'))
            ->when($request->filled('tgl_awal'), fn ($q) => $q->where('bk_konseling.tanggal', '>=', $request->tgl_awal))
            ->when($request->filled('tgl_akhir'), fn ($q) => $q->where('bk_konseling.tanggal', '<=', $request->tgl_akhir));

        $rows = $query->orderBy('bk_konseling.tanggal', 'desc')->paginate(10)->withQueryString();

        return view('pages.gtk.shared.crud_table', [
            'title' => 'Layanan Bimbingan & Konseling',
            'dateRangeFilter' => true,
            'rows' => $rows,
            'columns' => [
                ['key' => 'tanggal', 'label' => 'Tanggal'],
                ['key' => 'nama_siswa', 'label' => 'Nama Siswa', 'class' => 'font-semibold text-gray-800 dark:text-white'],
                ['key' => 'jenis_layanan', 'label' => 'Jenis Layanan', 'type' => 'badge'],
                ['key' => 'permasalahan', 'label' => 'Permasalahan'],
                ['key' => 'hasil', 'label' => 'Hasil / Tindak Lanjut'],
                ['key' => 'status', 'label' => 'Status', 'type' => 'badge'],
            ],
            'storeUrl' => url('gtk/bk/konseling/store'),
            'updateUrlBase' => url('gtk/bk/konseling/update'),
            'deleteUrlBase' => url('gtk/bk/konseling/delete'),
            'addLabel' => 'Catat Konseling',
            'fields' => [
                ['name' => 'siswa_id', 'label' => 'Siswa', 'type' => 'select', 'options' => $this->studentOptions(), 'required' => true],
                ['name' => 'tanggal', 'label' => 'Tanggal', 'type' => 'date', 'default' => date('Y-m-d'), 'required' => true],
                ['name' => 'jenis_layanan', 'label' => 'Jenis Layanan', 'type' => 'select', 'options' => ['Konseling Individu' => 'Konseling Individu', 'Konseling Kelompok' => 'Konseling Kelompok', 'Bimbingan Karir' => 'Bimbingan Karir', 'Mediasi' => 'Mediasi']],
                ['name' => 'permasalahan', 'label' => 'Permasalahan', 'type' => 'textarea', 'required' => true],
                ['name' => 'hasil', 'label' => 'Hasil / Solusi', 'type' => 'textarea'],
            ],
        ]);
    }

    public function storeKonseling(Request $request)
    {
        $request->validate(['siswa_id' => 'required|integer', 'tanggal' => 'required|date', 'permasalahan' => 'required']);
        $id = DB::table('bk_konseling')->insertGetId([
            'siswa_id' => $request->siswa_id,
            'gtk_id' => auth()->user()->id_gtk ?? null,
            'tanggal' => $request->tanggal,
            'jenis_layanan' => $request->jenis_layanan ?? 'Konseling Individu',
            'permasalahan' => $request->permasalahan,
            'hasil' => $request->hasil,
            'status' => 'Selesai',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        \App\Services\PortalNotificationService::notifyStudentBySiswaId(
            (int) $request->siswa_id,
            'bk_konseling_' . $id,
            'info',
            'BK',
            'Layanan Konseling BK: ' . ($request->jenis_layanan ?? 'Konseling Individu'),
            \Illuminate\Support\Str::limit((string) ($request->hasil ?: $request->permasalahan), 110),
            url('siswa/bimbingan?tab=bk')
        );
        return redirect()->back()->with('success', 'Data konseling berhasil disimpan.');
    }

    public function deleteKonseling($id)
    {
        DB::table('bk_konseling')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Data konseling dihapus.');
    }

    public function homeVisit(Request $request)
    {
        $query = DB::table('bk_home_visit')
            ->leftJoin('siswa', 'siswa.id', '=', 'bk_home_visit.siswa_id')
            ->select('bk_home_visit.*', 'siswa.nama as nama_siswa')
            ->when($request->filled('keyword'), fn ($q) => $q->where('siswa.nama', 'like', '%' . trim($request->keyword) . '%')->orWhere('bk_home_visit.alasan', 'like', '%' . trim($request->keyword) . '%'))
            ->when($request->filled('tgl_awal'), fn ($q) => $q->where('bk_home_visit.tanggal', '>=', $request->tgl_awal))
            ->when($request->filled('tgl_akhir'), fn ($q) => $q->where('bk_home_visit.tanggal', '<=', $request->tgl_akhir));

        $rows = $query->orderBy('bk_home_visit.tanggal', 'desc')->paginate(10)->withQueryString();

        return view('pages.gtk.shared.crud_table', [
            'title' => 'Data Home Visit (Kunjungan Rumah)',
            'dateRangeFilter' => true,
            'rows' => $rows,
            'columns' => [
                ['key' => 'tanggal', 'label' => 'Tanggal'],
                ['key' => 'nama_siswa', 'label' => 'Siswa', 'class' => 'font-semibold text-gray-800 dark:text-white'],
                ['key' => 'petugas', 'label' => 'Petugas BK'],
                ['key' => 'alasan', 'label' => 'Alasan Kunjungan'],
                ['key' => 'hasil', 'label' => 'Hasil Kunjungan'],
            ],
            'storeUrl' => url('gtk/bk/home_visit/store'),
            'updateUrlBase' => url('gtk/bk/home_visit/update'),
            'deleteUrlBase' => url('gtk/bk/home_visit/delete'),
            'addLabel' => 'Catat Home Visit',
            'fields' => [
                ['name' => 'siswa_id', 'label' => 'Siswa', 'type' => 'select', 'options' => $this->studentOptions(), 'required' => true],
                ['name' => 'tanggal', 'label' => 'Tanggal', 'type' => 'date', 'default' => date('Y-m-d'), 'required' => true],
                ['name' => 'petugas', 'label' => 'Petugas Kunjungan', 'required' => true],
                ['name' => 'alasan', 'label' => 'Alasan Kunjungan', 'type' => 'textarea', 'required' => true],
                ['name' => 'hasil', 'label' => 'Hasil Kunjungan', 'type' => 'textarea'],
            ],
        ]);
    }

    public function storeHomeVisit(Request $request)
    {
        $request->validate(['siswa_id' => 'required|integer', 'tanggal' => 'required|date', 'petugas' => 'required']);
        $id = DB::table('bk_home_visit')->insertGetId([
            'siswa_id' => $request->siswa_id,
            'tanggal' => $request->tanggal,
            'petugas' => $request->petugas,
            'alasan' => $request->alasan,
            'hasil' => $request->hasil,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        \App\Services\PortalNotificationService::notifyStudentBySiswaId(
            (int) $request->siswa_id,
            'bk_homevisit_' . $id,
            'info',
            'BK',
            'Catatan Home Visit BK (' . format_tanggal_indo($request->tanggal) . ')',
            \Illuminate\Support\Str::limit((string) ($request->hasil ?: $request->alasan), 110),
            url('siswa/bimbingan?tab=bk')
        );
        return redirect()->back()->with('success', 'Data home visit disimpan.');
    }

    public function deleteHomeVisit($id)
    {
        DB::table('bk_home_visit')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Data home visit dihapus.');
    }

    public function referensi()
    {
        return view('pages.gtk.shared.crud_table', [
            'title' => 'Referensi Jenis & Poin Pelanggaran BK',
            'rows' => DB::table('bk_ref_pelanggaran')->orderBy('poin', 'desc')->paginate(10),
            'columns' => [
                ['key' => 'jenis', 'label' => 'Jenis Pelanggaran', 'class' => 'font-semibold text-gray-800 dark:text-white'],
                ['key' => 'poin', 'label' => 'Bobot Poin', 'align' => 'text-center', 'type' => 'badge'],
            ],
            'storeUrl' => url('gtk/bk/referensi/store'),
            'updateUrlBase' => url('gtk/bk/referensi/update'),
            'deleteUrlBase' => url('gtk/bk/referensi/delete'),
            'addLabel' => 'Tambah Referensi',
            'fields' => [
                ['name' => 'jenis', 'label' => 'Jenis Pelanggaran', 'required' => true],
                ['name' => 'poin', 'label' => 'Poin', 'type' => 'number', 'default' => 10, 'required' => true],
            ],
        ]);
    }

    public function storeReferensi(Request $request)
    {
        $request->validate(['jenis' => 'required', 'poin' => 'required|integer']);
        DB::table('bk_ref_pelanggaran')->insert(['jenis' => $request->jenis, 'poin' => $request->poin, 'created_at' => now(), 'updated_at' => now()]);
        return redirect()->back()->with('success', 'Referensi pelanggaran ditambahkan.');
    }

    public function deleteReferensi($id)
    {
        DB::table('bk_ref_pelanggaran')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Referensi pelanggaran dihapus.');
    }

    public function updatePelanggaran(Request $request, $id)
    {
        $request->validate(['siswa_id' => 'required|integer', 'tanggal' => 'required|date', 'jenis_pelanggaran' => 'required']);
        DB::table('bk_pelanggaran')->where('id', $id)->update([
            'siswa_id' => $request->siswa_id,
            'tanggal' => $request->tanggal,
            'jenis_pelanggaran' => $request->jenis_pelanggaran,
            'poin' => (int) ($request->poin ?? 5),
            'keterangan' => $request->keterangan,
            'penanganan' => $request->penanganan,
            'updated_at' => now(),
        ]);
        return redirect()->back()->with('success', 'Catatan pelanggaran berhasil diperbarui.');
    }

    public function updateKonseling(Request $request, $id)
    {
        $request->validate(['siswa_id' => 'required|integer', 'tanggal' => 'required|date', 'permasalahan' => 'required']);
        DB::table('bk_konseling')->where('id', $id)->update([
            'siswa_id' => $request->siswa_id,
            'tanggal' => $request->tanggal,
            'jenis_layanan' => $request->jenis_layanan ?? 'Konseling Individu',
            'permasalahan' => $request->permasalahan,
            'hasil' => $request->hasil,
            'updated_at' => now(),
        ]);
        return redirect()->back()->with('success', 'Data konseling berhasil diperbarui.');
    }

    public function updateHomeVisit(Request $request, $id)
    {
        $request->validate(['siswa_id' => 'required|integer', 'tanggal' => 'required|date', 'petugas' => 'required']);
        DB::table('bk_home_visit')->where('id', $id)->update([
            'siswa_id' => $request->siswa_id,
            'tanggal' => $request->tanggal,
            'petugas' => $request->petugas,
            'alasan' => $request->alasan,
            'hasil' => $request->hasil,
            'updated_at' => now(),
        ]);
        return redirect()->back()->with('success', 'Data home visit berhasil diperbarui.');
    }

    public function updateReferensi(Request $request, $id)
    {
        $request->validate(['jenis' => 'required', 'poin' => 'required|integer']);
        DB::table('bk_ref_pelanggaran')->where('id', $id)->update([
            'jenis' => $request->jenis,
            'poin' => $request->poin,
            'updated_at' => now(),
        ]);
        return redirect()->back()->with('success', 'Referensi pelanggaran berhasil diperbarui.');
    }
}
