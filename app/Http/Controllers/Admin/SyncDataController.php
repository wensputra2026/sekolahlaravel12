<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Services\BenlutuDataCenterSyncService;
use App\Services\DapodikImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SyncDataController extends Controller
{
    public function __construct(
        private readonly DapodikImportService $dapodik,
        private readonly BenlutuDataCenterSyncService $bdcSync,
    ) {
    }

    public function index()
    {
        $activeYear = TahunAjaran::current();
        $years = TahunAjaran::orderByDesc('id')->get();
        $stats = [
            'gtk'     => DB::table('gtk')->count(),
            'siswa'   => DB::table('siswa')
                ->where('status', 'Aktif')
                ->when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))
                ->count(),
            'kelas'   => DB::table('kelas')
                ->when(Schema::hasColumn('kelas', 'status'), fn ($q) => $q->where('status', 'aktif'))
                ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
                ->count(),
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
            'bdcConfig'  => $this->bdcSync->getConfig(),
            'bdcReport'  => session('bdc_report'),
        ]);
    }

    public function saveBdcConfig(Request $request)
    {
        $validated = $request->validate([
            'bdc_api_url'        => 'required|url|max:255',
            'bdc_api_token'      => 'nullable|string|max:255',
            'bdc_api_timeout'    => 'nullable|integer|min:5|max:180',
            'bdc_api_verify_ssl' => 'nullable|boolean',
        ]);

        try {
            $this->bdcSync->saveConfig(
                (string) $validated['bdc_api_url'],
                $validated['bdc_api_token'] ?? null,
                (int) ($validated['bdc_api_timeout'] ?? 30),
                $request->boolean('bdc_api_verify_ssl', true),
            );

            return redirect()
                ->route('admin.utility.dapodik')
                ->with('success', 'Konfigurasi API BENLUTU DATA CENTER berhasil disimpan (token terenkripsi aman).');
        } catch (\Throwable $e) {
            return redirect()
                ->route('admin.utility.dapodik')
                ->with('error', 'Gagal menyimpan konfigurasi API: ' . $e->getMessage());
        }
    }

    public function testBdcConnection(Request $request)
    {
        $res = $this->bdcSync->testConnection(
            $request->input('bdc_api_url') ?: null,
            $request->input('bdc_api_token') ?: null
        );

        return redirect()
            ->route('admin.utility.dapodik')
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function pullFromBdc(Request $request)
    {
        $request->validate([
            'entities'       => 'nullable|array',
            'entities.*'     => 'in:school,subjects,gtk,sso_gtk,rombels,siswa,guru_wali,ekstrakurikuler,alumni,sarpras',
            'school_year_id' => 'nullable|integer|exists:school_years,id',
            'action_mode'    => 'nullable|in:commit,preview',
        ]);

        $entities = $request->input('entities');
        if (!is_array($entities) || $entities === []) {
            $entities = BenlutuDataCenterSyncService::VALID_ENTITIES;
        }
        $isPreview = $request->input('action_mode') === 'preview';

        try {
            $report = $this->bdcSync->syncAll($entities, [
                'dry_run'          => $isPreview,
                'school_year_id'   => $request->input('school_year_id') ?: null,
                'sync_gtk_details' => $request->boolean('sync_gtk_details', true),
            ]);

            $t = $report['totals'];
            $verb = $isPreview ? 'Simulasi Preview (TIDAK mengubah database)' : 'Tarik Data dari BENLUTU DATA CENTER selesai';
            $msg = "{$verb}: {$t['fetched']} diambil, {$t['created']} baru, {$t['updated']} diperbarui, {$t['unchanged']} tidak berubah.";

            $redirect = redirect()->route('admin.utility.dapodik')->with('bdc_report', $report);
            return !empty($report['errors'])
                ? $redirect->with('error', $msg . ' Catatan error: ' . implode(' | ', $report['errors']))
                : $redirect->with('success', $msg);
        } catch (\Throwable $e) {
            return redirect()
                ->route('admin.utility.dapodik')
                ->with('error', 'Gagal menarik data dari BENLUTU DATA CENTER: ' . $e->getMessage());
        }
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
