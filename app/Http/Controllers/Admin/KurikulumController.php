<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\KurikulumService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class KurikulumController extends Controller
{
    public function __construct(private readonly KurikulumService $kurikulumService)
    {
    }

    public function index(Request $request)
    {
        $activeYear = $this->kurikulumService->getActiveYear();
        $tahunAjaranId = $activeYear?->id;

        $pkCount = DB::table('pk_kurikulum')
            ->when($tahunAjaranId, fn ($q) => $q->where(fn ($sq) => $sq->where('tahun_ajaran_id', $tahunAjaranId)->orWhereNull('tahun_ajaran_id')))
            ->count();
        if ($pkCount === 0) {
            $pkCount = DB::table('pk_kurikulum')->count();
        }

        $dokumenCount = DB::table('dokumen_ktsp')
            ->when($tahunAjaranId, fn ($q) => $q->where(fn ($sq) => $sq->where('tahun_ajaran_id', $tahunAjaranId)->orWhereNull('tahun_ajaran_id')))
            ->count();
        if ($dokumenCount === 0) {
            $dokumenCount = DB::table('dokumen_ktsp')->count();
        }

        $stats = [
            'pk' => $pkCount,
            'dokumen' => $dokumenCount,
            'perangkat_total' => DB::table('perangkat_pembelajaran')
                ->when($tahunAjaranId, fn ($q) => $q->where(fn ($sq) => $sq->where('tahun_ajaran_id', $tahunAjaranId)->orWhereNull('tahun_ajaran_id')))
                ->count(),
            'perangkat_pending' => DB::table('perangkat_pembelajaran')
                ->when($tahunAjaranId, fn ($q) => $q->where(fn ($sq) => $sq->where('tahun_ajaran_id', $tahunAjaranId)->orWhereNull('tahun_ajaran_id')))
                ->whereIn('status', ['Pending', 'Menunggu', 'Draft', 'Submitted'])
                ->count(),
            'perangkat_approved' => DB::table('perangkat_pembelajaran')
                ->when($tahunAjaranId, fn ($q) => $q->where(fn ($sq) => $sq->where('tahun_ajaran_id', $tahunAjaranId)->orWhereNull('tahun_ajaran_id')))
                ->whereIn('status', ['Disetujui', 'Approved', 'Valid'])
                ->count(),
            'mapel' => DB::table('mata_pelajaran')->whereRaw("LOWER(status) IN ('aktif','active')")->count(),
            'jurnal_total' => DB::table('jurnal_mengajar')
                ->when($tahunAjaranId, fn ($q) => $q
                    ->leftJoin('guru_mapel', 'guru_mapel.id', '=', 'jurnal_mengajar.guru_mapel_id')
                    ->where(fn ($sq) => $sq->where('guru_mapel.tahun_ajaran_id', $tahunAjaranId)->orWhereNull('guru_mapel.tahun_ajaran_id')))
                ->count(),
        ];

        $teacherProgress = $this->kurikulumService->getTeacherProgressMatrix($tahunAjaranId);

        // Monthly Attendance Logs (matching smanben1 Gtk\KurikulumController::index)
        $month = (int) ($request->get('month') ?: date('n'));
        $year = (int) ($request->get('year') ?: date('Y'));
        $startDate = sprintf('%04d-%02d-01', $year, $month);
        $endDate = date('Y-m-t', strtotime($startDate));

        $logs = DB::table('absensi')
            ->leftJoin('gtk', 'gtk.id', '=', 'absensi.id_gtk')
            ->leftJoin('siswa', 'siswa.id', '=', 'absensi.id_siswa')
            ->select(
                'absensi.*',
                'gtk.nama as nama_gtk',
                'siswa.nama as nama_siswa',
                DB::raw('COALESCE(gtk.nama, siswa.nama) as nama_lengkap')
            )
            ->whereBetween('absensi.tanggal', [$startDate, $endDate])
            ->orderBy('absensi.tanggal', 'desc')
            ->orderBy('absensi.jam', 'desc')
            ->paginate(10)
            ->withQueryString();

        $recentPerangkat = DB::table('perangkat_pembelajaran')
            ->leftJoin('gtk', 'gtk.id', '=', 'perangkat_pembelajaran.gtk_id')
            ->when($tahunAjaranId, fn ($q) => $q->where(fn ($sq) => $sq->where('perangkat_pembelajaran.tahun_ajaran_id', $tahunAjaranId)->orWhereNull('perangkat_pembelajaran.tahun_ajaran_id')))
            ->select('perangkat_pembelajaran.*', 'gtk.nama as nama_guru')
            ->orderBy('perangkat_pembelajaran.id', 'desc')
            ->limit(10)
            ->get();

        $isGtkContext = str_starts_with($request->path(), 'gtk/');

        return view('pages.admin.kurikulum.index', [
            'title' => 'Manajemen Bidang Kurikulum',
            'stats' => $stats,
            'teacherProgress' => $teacherProgress,
            'logs' => $logs,
            'month' => $month,
            'year' => $year,
            'activeYear' => $activeYear,
            'recentPerangkat' => $recentPerangkat,
            'isGtkContext' => $isGtkContext,
        ]);
    }

    public function pk(Request $request)
    {
        $activeYear = $this->kurikulumService->getActiveYear();
        $selectedYearParam = $request->get('tahun_ajaran_id');
        $tahunAjaranId = ($selectedYearParam === 'all') ? null : ($selectedYearParam ?: $activeYear?->id);

        $programs = DB::table('pk_kurikulum')
            ->leftJoin('school_years', 'school_years.id', '=', 'pk_kurikulum.tahun_ajaran_id')
            ->select('pk_kurikulum.*', 'school_years.year as tahun_ajaran', 'school_years.semester as semester_ajaran')
            ->when($tahunAjaranId, fn ($q) => $q->where(fn ($sq) => $sq->where('pk_kurikulum.tahun_ajaran_id', $tahunAjaranId)->orWhereNull('pk_kurikulum.tahun_ajaran_id')))
            ->orderBy('pk_kurikulum.kategori')
            ->orderBy('pk_kurikulum.id')
            ->get();

        // Fallback to all years when active year has no PK entries yet
        if ($programs->isEmpty() && !$selectedYearParam && $tahunAjaranId) {
            $programs = DB::table('pk_kurikulum')
                ->leftJoin('school_years', 'school_years.id', '=', 'pk_kurikulum.tahun_ajaran_id')
                ->select('pk_kurikulum.*', 'school_years.year as tahun_ajaran', 'school_years.semester as semester_ajaran')
                ->orderBy('pk_kurikulum.kategori')
                ->orderBy('pk_kurikulum.id')
                ->get();
        }

        $groupedPrograms = $programs->groupBy(fn ($item) => $item->kategori ?: 'Lainnya');
        $isGtkContext = str_starts_with($request->path(), 'gtk/');

        return view('pages.admin.kurikulum.pk', [
            'title' => 'Program Kerja Kurikulum',
            'items' => $programs,
            'groupedPrograms' => $groupedPrograms,
            'snpCategories' => KurikulumService::SNP_CATEGORIES,
            'activeYear' => $activeYear,
            'isGtkContext' => $isGtkContext,
        ]);
    }

    public function storePk(Request $request)
    {
        $v = $request->validate([
            'nama_program' => 'required|string|max:255',
            'kategori' => 'required|string|max:150',
            'uraian_kegiatan' => 'nullable|string',
            'tujuan_kegiatan' => 'nullable|string',
            'indikator_ketercapaian' => 'nullable|string',
            'unsur_terlibat' => 'nullable|string|max:255',
            'penanggung_jawab' => 'nullable|string|max:150',
            'waktu' => 'nullable|string|max:100',
            'keterangan' => 'nullable|string',
            'status' => 'nullable|string|max:50',
            'file_path' => 'nullable|file|max:10240',
        ]);

        $filePath = null;
        if ($request->hasFile('file_path')) {
            $dir = public_path('uploads/kurikulum/pk');
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $name = time() . '_' . Str::random(6) . '.' . $request->file('file_path')->getClientOriginalExtension();
            $request->file('file_path')->move($dir, $name);
            $filePath = 'uploads/kurikulum/pk/' . $name;
        }

        $activeYear = $this->kurikulumService->getActiveYear();

        DB::table('pk_kurikulum')->insert([
            'kategori' => $v['kategori'],
            'nama_program' => $v['nama_program'],
            'uraian_kegiatan' => $v['uraian_kegiatan'] ?? null,
            'tujuan_kegiatan' => $v['tujuan_kegiatan'] ?? null,
            'indikator_ketercapaian' => $v['indikator_ketercapaian'] ?? null,
            'unsur_terlibat' => $v['unsur_terlibat'] ?? null,
            'penanggung_jawab' => $v['penanggung_jawab'] ?? 'Wakasek Kurikulum',
            'waktu' => $v['waktu'] ?? null,
            'keterangan' => $v['keterangan'] ?? null,
            'deskripsi' => $v['uraian_kegiatan'] ?? null,
            'file_path' => $filePath,
            'tahun_ajaran_id' => $activeYear?->id,
            'created_by' => auth()->id(),
            'status' => $v['status'] ?? 'Approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Program kerja kurikulum berhasil ditambahkan.');
    }

    public function updatePk(Request $request, $id)
    {
        $existing = DB::table('pk_kurikulum')->where('id', $id)->first();
        if (!$existing) {
            return redirect()->back()->with('error', 'Data program kerja tidak ditemukan.');
        }

        $v = $request->validate([
            'nama_program' => 'required|string|max:255',
            'kategori' => 'required|string|max:150',
            'uraian_kegiatan' => 'nullable|string',
            'tujuan_kegiatan' => 'nullable|string',
            'indikator_ketercapaian' => 'nullable|string',
            'unsur_terlibat' => 'nullable|string|max:255',
            'penanggung_jawab' => 'nullable|string|max:150',
            'waktu' => 'nullable|string|max:100',
            'keterangan' => 'nullable|string',
            'status' => 'nullable|string|max:50',
            'file_path' => 'nullable|file|max:10240',
        ]);

        $payload = [
            'kategori' => $v['kategori'],
            'nama_program' => $v['nama_program'],
            'uraian_kegiatan' => $v['uraian_kegiatan'] ?? null,
            'tujuan_kegiatan' => $v['tujuan_kegiatan'] ?? null,
            'indikator_ketercapaian' => $v['indikator_ketercapaian'] ?? null,
            'unsur_terlibat' => $v['unsur_terlibat'] ?? null,
            'penanggung_jawab' => $v['penanggung_jawab'] ?? 'Wakasek Kurikulum',
            'waktu' => $v['waktu'] ?? null,
            'keterangan' => $v['keterangan'] ?? null,
            'deskripsi' => $v['uraian_kegiatan'] ?? null,
            'status' => $v['status'] ?? ($existing->status ?: 'Approved'),
            'updated_at' => now(),
        ];

        if ($request->hasFile('file_path')) {
            $dir = public_path('uploads/kurikulum/pk');
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $name = time() . '_' . Str::random(6) . '.' . $request->file('file_path')->getClientOriginalExtension();
            $request->file('file_path')->move($dir, $name);
            $payload['file_path'] = 'uploads/kurikulum/pk/' . $name;

            if (!empty($existing->file_path) && is_file(public_path($existing->file_path))) {
                @unlink(public_path($existing->file_path));
            }
        }

        DB::table('pk_kurikulum')->where('id', $id)->update($payload);

        return redirect()->back()->with('success', 'Program kerja kurikulum berhasil diperbarui.');
    }

    public function deletePk($id)
    {
        $existing = DB::table('pk_kurikulum')->where('id', $id)->first();
        if ($existing && !empty($existing->file_path) && is_file(public_path($existing->file_path))) {
            @unlink(public_path($existing->file_path));
        }
        DB::table('pk_kurikulum')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Program kerja kurikulum berhasil dihapus.');
    }

    public function dokumen(Request $request)
    {
        $activeYear = $this->kurikulumService->getActiveYear();
        $allYears = DB::table('school_years')->orderByDesc('year')->orderByDesc('id')->get();
        $selectedYearParam = $request->get('tahun_ajaran_id');
        $tahunAjaranId = ($selectedYearParam === 'all') ? null : ($selectedYearParam ?: $activeYear?->id);

        $baseQuery = fn (?int $filterYearId) => DB::table('dokumen_ktsp')
            ->leftJoin('school_years', 'school_years.id', '=', 'dokumen_ktsp.tahun_ajaran_id')
            ->select('dokumen_ktsp.*', 'school_years.year as tahun_ajaran', 'school_years.semester as semester_ajaran')
            ->when($filterYearId, fn ($q) => $q->where(fn ($sq) => $sq->where('dokumen_ktsp.tahun_ajaran_id', $filterYearId)->orWhereNull('dokumen_ktsp.tahun_ajaran_id')))
            ->orderBy('dokumen_ktsp.id', 'desc');

        $docs = $baseQuery($tahunAjaranId ? (int) $tahunAjaranId : null)->paginate(10)->withQueryString();
        $showingArchiveFallback = false;

        // If active year has no KTSP documents yet, automatically display archived KTSP documents
        if ($docs->isEmpty() && !$selectedYearParam && $tahunAjaranId) {
            $docs = $baseQuery(null)->paginate(10)->withQueryString();
            $showingArchiveFallback = $docs->isNotEmpty();
        }

        $isGtkContext = str_starts_with($request->path(), 'gtk/');

        return view('pages.admin.kurikulum.dokumen', [
            'title' => 'Dokumen KOSP / KTSP & Kurikulum',
            'docs' => $docs,
            'ktspCategories' => KurikulumService::KTSP_CATEGORIES,
            'activeYear' => $activeYear,
            'allYears' => $allYears,
            'selectedYearParam' => $selectedYearParam ?: ($showingArchiveFallback ? 'all' : $activeYear?->id),
            'showingArchiveFallback' => $showingArchiveFallback,
            'isGtkContext' => $isGtkContext,
        ]);
    }

    public function storeDokumen(Request $request)
    {
        $v = $request->validate([
            'nama_dokumen' => 'required|string|max:255',
            'kategori' => 'required|string|max:100',
            'file_dokumen' => 'nullable|file|max:20480',
            'file_path' => 'nullable|file|max:20480',
        ]);

        $filePath = null;
        $uploadedFile = $request->file('file_dokumen') ?: $request->file('file_path');
        if ($uploadedFile) {
            $dir = public_path('uploads/kurikulum/dokumen');
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $name = time() . '_' . Str::random(6) . '.' . $uploadedFile->getClientOriginalExtension();
            $uploadedFile->move($dir, $name);
            $filePath = 'uploads/kurikulum/dokumen/' . $name;
        }

        $activeYear = $this->kurikulumService->getActiveYear();

        DB::table('dokumen_ktsp')->insert([
            'nama_dokumen' => $v['nama_dokumen'],
            'kategori' => $v['kategori'],
            'file_path' => $filePath,
            'tahun_ajaran_id' => $activeYear?->id,
            'uploaded_by' => auth()->id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Dokumen kurikulum berhasil disimpan.');
    }

    public function updateDokumen(Request $request, $id)
    {
        $doc = DB::table('dokumen_ktsp')->where('id', $id)->first();
        if (!$doc) {
            return redirect()->back()->with('error', 'Dokumen tidak ditemukan.');
        }

        $v = $request->validate([
            'nama_dokumen' => 'required|string|max:255',
            'kategori' => 'required|string|max:100',
            'file_dokumen' => 'nullable|file|max:20480',
            'file_path' => 'nullable|file|max:20480',
        ]);

        $payload = [
            'nama_dokumen' => $v['nama_dokumen'],
            'kategori' => $v['kategori'],
            'updated_at' => now(),
        ];

        $uploadedFile = $request->file('file_dokumen') ?: $request->file('file_path');
        if ($uploadedFile) {
            $dir = public_path('uploads/kurikulum/dokumen');
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $name = time() . '_' . Str::random(6) . '.' . $uploadedFile->getClientOriginalExtension();
            $uploadedFile->move($dir, $name);
            $payload['file_path'] = 'uploads/kurikulum/dokumen/' . $name;

            if (!empty($doc->file_path) && is_file(public_path($doc->file_path))) {
                @unlink(public_path($doc->file_path));
            }
        }

        DB::table('dokumen_ktsp')->where('id', $id)->update($payload);

        return redirect()->back()->with('success', 'Dokumen KOSP/KTSP berhasil diperbarui.');
    }

    public function deleteDokumen($id)
    {
        $doc = DB::table('dokumen_ktsp')->where('id', $id)->first();
        if ($doc && !empty($doc->file_path) && is_file(public_path($doc->file_path))) {
            @unlink(public_path($doc->file_path));
        }
        DB::table('dokumen_ktsp')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Dokumen kurikulum berhasil dihapus.');
    }

    public function verifikasiPerangkat(Request $request)
    {
        $activeYear = $this->kurikulumService->getActiveYear();
        $tahunAjaranId = $activeYear?->id;

        $query = DB::table('perangkat_pembelajaran')
            ->leftJoin('gtk', 'gtk.id', '=', 'perangkat_pembelajaran.gtk_id')
            ->select('perangkat_pembelajaran.*', 'gtk.nama as nama_guru', 'gtk.nip', 'gtk.nuptk');

        if ($request->filled('status')) {
            $st = $request->status;
            if ($st === 'Approved') {
                $query->whereIn('perangkat_pembelajaran.status', ['Approved', 'Disetujui', 'Valid']);
            } elseif ($st === 'Rejected') {
                $query->whereIn('perangkat_pembelajaran.status', ['Rejected', 'Revisi', 'Ditolak']);
            } elseif ($st === 'Pending') {
                $query->whereIn('perangkat_pembelajaran.status', ['Pending', 'Menunggu', 'Draft', 'Submitted']);
            } else {
                $query->where('perangkat_pembelajaran.status', $st);
            }
        }

        $items = $query->orderBy('perangkat_pembelajaran.id', 'desc')->paginate(10)->withQueryString();
        $teacherProgress = $this->kurikulumService->getTeacherProgressMatrix($tahunAjaranId);
        $isGtkContext = str_starts_with($request->path(), 'gtk/');

        return view('pages.admin.kurikulum.verifikasi_perangkat', [
            'title' => 'Verifikasi Perangkat Pembelajaran Guru',
            'items' => $items,
            'teacherProgress' => $teacherProgress,
            'activeYear' => $activeYear,
            'selectedStatus' => $request->status,
            'isGtkContext' => $isGtkContext,
        ]);
    }

    public function updateVerifikasi(Request $request, $id)
    {
        $statusInput = $request->input('status', 'Approved');
        $normalizedStatus = in_array($statusInput, ['Disetujui', 'Approved', 'Valid'], true)
            ? 'Approved'
            : (in_array($statusInput, ['Revisi', 'Rejected', 'Ditolak'], true) ? 'Rejected' : $statusInput);

        if ($normalizedStatus === 'Rejected' && !$request->filled('catatan_kurikulum')) {
            return redirect()->back()->with('error', 'Catatan penolakan / revisi wajib diisi.');
        }

        DB::table('perangkat_pembelajaran')->where('id', $id)->update([
            'status' => $normalizedStatus,
            'catatan_kurikulum' => $request->input('catatan_kurikulum'),
            'verified_by' => auth()->id(),
            'verified_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', $normalizedStatus === 'Approved'
            ? 'Perangkat pembelajaran berhasil disetujui.'
            : 'Perangkat pembelajaran ditolak dan catatan revisi telah disimpan.');
    }

    public function approvePerangkat(Request $request, $id)
    {
        $request->merge(['status' => 'Approved']);
        return $this->updateVerifikasi($request, $id);
    }

    public function rejectPerangkat(Request $request, $id)
    {
        $request->merge(['status' => 'Rejected']);
        return $this->updateVerifikasi($request, $id);
    }
}
