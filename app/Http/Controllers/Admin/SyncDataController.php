<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Services\DapodikImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SyncDataController extends Controller
{
    public function __construct(private readonly DapodikImportService $dapodik)
    {
    }

    public function index()
    {
        $activeYear = TahunAjaran::current();
        $years = TahunAjaran::orderByDesc('id')->get();
        $stats = [
            'gtk'     => DB::table('gtk')->count(),
            'siswa'   => DB::table('siswa')->when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))->count(),
            'kelas'   => DB::table('kelas')->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))->count(),
            'alumni'  => Schema::hasTable('alumni') ? DB::table('alumni')->count() : 0,
            'unlinked_siswa' => DB::table('siswa')
                ->where('status', 'Aktif')
                ->where(function ($q) {
                    $q->whereNull('id_kelas')->orWhereNull('school_year_id');
                })
                ->count(),
        ];

        $classes = Kelas::when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
            ->orderBy('nama')
            ->get();

        return view('pages.admin.system.dapodik', [
            'title'      => 'Sinkronisasi & Update Data Dapodik',
            'activeYear' => $activeYear,
            'years'      => $years,
            'stats'      => $stats,
            'classes'    => $classes,
        ]);
    }

    public function syncDapodik(Request $request)
    {
        $request->validate([
            'file_excel'     => 'required|file|max:20480',
            'mode'           => 'nullable|in:auto,gtk,formulir_ptk,siswa,siswa_keluar,profil_sekolah',
            'school_year_id' => 'nullable|integer|exists:school_years,id',
            'action_mode'    => 'nullable|in:commit,preview',
        ]);

        $file = $request->file('file_excel');
        $mode = (string) $request->input('mode', 'auto');
        $isPreview = $request->input('action_mode') === 'preview';

        try {
            $result = $this->dapodik->run(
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

            $verb = $isPreview ? 'Simulasi Preview (belum disimpan)' : 'Sinkronisasi Update-Import berhasil dijalankan';
            $msg = "{$verb} [{$result['label']}]: {$result['created']} baru, {$result['updated']} diperbarui, {$result['unchanged']} tidak berubah, {$result['skipped']} dilewati.";

            return redirect()
                ->route('admin.utility.dapodik')
                ->with('dapodik_result', $result)
                ->with('success', $msg);
        } catch (\Throwable $e) {
            return redirect()
                ->route('admin.utility.dapodik')
                ->with('error', 'Gagal memproses file Excel Dapodik: ' . $e->getMessage());
        }
    }

    public function syncClasses(Request $request)
    {
        try {
            $res = $this->dapodik->syncClassesFromSiswa($request->input('school_year_id') ?: null);
            return redirect()
                ->route('admin.utility.dapodik')
                ->with('success', "Sinkronisasi Rombel selesai (TA {$res['year']}): {$res['classes_created']} kelas baru dibuat, {$res['students_linked']} siswa ditautkan ke kelas.");
        } catch (\Throwable $e) {
            return redirect()
                ->route('admin.utility.dapodik')
                ->with('error', $e->getMessage());
        }
    }
}
