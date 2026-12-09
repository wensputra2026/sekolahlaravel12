<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JadwalPelajaran;
use App\Models\GuruMapel;
use App\Models\Kelas;
use App\Models\Gtk;
use App\Models\MataPelajaran;
use App\Models\TahunAjaran;
use App\Services\JadwalConflictService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class JadwalController extends Controller
{
    private const HARI_LIST = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];

    private const SLOT_PRESETS = [
        ['label' => 'JP 1 (07:15–08:00)', 'mulai' => '07:15', 'selesai' => '08:00'],
        ['label' => 'JP 1–2 (07:15–08:45)', 'mulai' => '07:15', 'selesai' => '08:45'],
        ['label' => 'JP 3–4 (08:45–10:15)', 'mulai' => '08:45', 'selesai' => '10:15'],
        ['label' => 'JP 5–6 (10:30–12:00)', 'mulai' => '10:30', 'selesai' => '12:00'],
        ['label' => 'JP 7–8 (12:15–13:45)', 'mulai' => '12:15', 'selesai' => '13:45'],
        ['label' => 'JP 9–10 (13:45–15:15)', 'mulai' => '13:45', 'selesai' => '15:15'],
    ];

    public function __construct(private readonly JadwalConflictService $conflictService)
    {
    }

    public function index(Request $request)
    {
        $activeYear = TahunAjaran::current();

        $allYearJadwal = JadwalPelajaran::query()
            ->with(['guruMapel.gtk', 'guruMapel.mataPelajaran', 'guruMapel.kelas'])
            ->when($activeYear, fn ($q) => $q->whereHas('guruMapel', fn ($sub) => $sub->where('tahun_ajaran_id', $activeYear->id)))
            ->orderByRaw("FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat')")
            ->orderBy('jam_mulai', 'asc')
            ->get();

        $selectedTingkat = strtoupper(trim((string) $request->get('tingkat', '')));
        if (!in_array($selectedTingkat, ['X', 'XI', 'XII'], true)) {
            $selectedTingkat = '';
        }

        $filteredBase = $allYearJadwal->filter(function ($item) use ($request, $selectedTingkat) {
            if ($request->filled('hari') && $item->hari !== $request->hari) return false;
            if ($request->filled('kelas_id') && (int) ($item->guruMapel?->kelas_id) !== (int) $request->kelas_id) return false;
            if ($selectedTingkat !== '' && $this->normalizeTingkat($item->guruMapel?->kelas?->tingkat, $item->guruMapel?->kelas?->nama) !== $selectedTingkat) return false;
            if ($request->filled('gtk_id') && (int) ($item->guruMapel?->gtk_id) !== (int) $request->gtk_id) return false;
            if ($request->filled('mapel_id') && (int) ($item->guruMapel?->mata_pelajaran_id) !== (int) $request->mapel_id) return false;
            return true;
        })->values();

        $analyzed = $this->conflictService->analyzeCollection($filteredBase, $allYearJadwal);
        $summary = $this->conflictService->buildSummary($analyzed);
        $afterStatus = $this->conflictService->applyStatusFilter($analyzed, $request->status);

        $perPageRaw = $request->get('per_page', 15);
        $perPage = ($perPageRaw === 'all') ? max(1, $afterStatus->count()) : max(10, (int) $perPageRaw);
        $page = max(1, (int) $request->get('page', 1));
        $jadwal = (new LengthAwarePaginator(
            $afterStatus->forPage($page, $perPage)->values(),
            $afterStatus->count(),
            $perPage,
            $page,
            ['path' => $request->url()]
        ))->appends($request->query());

        $hasKelasStatus = \Illuminate\Support\Facades\Schema::hasColumn('kelas', 'status');
        $kelasList = Kelas::query()
            ->when($hasKelasStatus, fn ($q) => $q->whereRaw("LOWER(COALESCE(status, 'aktif')) IN ('aktif', 'active')"))
            ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
            ->orderBy('nama', 'asc')
            ->get();

        $gtkList = Gtk::orderBy('nama', 'asc')->get();
        $mapelList = MataPelajaran::orderBy('nama', 'asc')->get();
        $otherYears = TahunAjaran::query()
            ->when($activeYear, fn ($q) => $q->where('id', '!=', $activeYear->id))
            ->orderBy('id', 'desc')
            ->get();

        // Plotting Guru Mapel otomatis dari Data GTK / Dapodik untuk TA aktif (tinggal tetapkan Hari & Jam)
        $allYearPlottings = GuruMapel::query()
            ->with(['gtk', 'mataPelajaran', 'kelas'])
            ->withCount('jadwalPelajaran')
            ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
            ->when($hasKelasStatus, fn ($q) => $q->whereHas('kelas', fn ($kq) => $kq->whereRaw("LOWER(COALESCE(status, 'aktif')) IN ('aktif', 'active')")))
            ->get();

        $jadwalByKelas = $allYearJadwal->groupBy(fn ($item) => (int) ($item->guruMapel?->kelas_id ?? 0));
        $plottingByKelas = $allYearPlottings->groupBy(fn ($gm) => (int) ($gm->kelas_id ?? 0));

        $kelasSummary = $kelasList->map(function ($k) use ($jadwalByKelas, $plottingByKelas) {
            $kid = (int) $k->id;
            $plts = $plottingByKelas->get($kid, collect());
            $jCount = $jadwalByKelas->get($kid, collect())->count();
            $pCount = $plts->count();
            $uCount = $plts->where('jadwal_pelajaran_count', 0)->count();
            return [
                'id' => $kid,
                'nama' => (string) $k->nama,
                'tingkat' => $this->normalizeTingkat($k->tingkat ?? null, $k->nama ?? null),
                'jadwal_count' => $jCount,
                'plotting_count' => $pCount,
                'unscheduled_count' => $uCount,
            ];
        })->sortBy(function ($item) {
            $rank = match ($item['tingkat']) {
                'X' => '1',
                'XI' => '2',
                'XII' => '3',
                default => '9',
            };
            return $rank . '_' . strtolower($item['nama']);
        })->values();

        $requestedView = (string) $request->get('view', '');
        if ($requestedView === '' && $allYearJadwal->isEmpty() && $allYearPlottings->isNotEmpty()) {
            $viewMode = 'plotting';
        } elseif (in_array($requestedView, ['table', 'grid', 'plotting'], true)) {
            $viewMode = $requestedView;
        } else {
            $viewMode = 'table';
        }

        $allPlottings = $allYearPlottings->filter(function ($gm) use ($request, $selectedTingkat, $viewMode) {
            // In plotting view, kelas & tingkat are filtered interactively in-memory so switching X/XI/XII is instant
            if ($viewMode !== 'plotting') {
                if ($request->filled('kelas_id') && (int) $gm->kelas_id !== (int) $request->kelas_id) return false;
                if ($selectedTingkat !== '' && $this->normalizeTingkat($gm->kelas?->tingkat, $gm->kelas?->nama) !== $selectedTingkat) return false;
            }
            if ($request->filled('gtk_id') && (int) $gm->gtk_id !== (int) $request->gtk_id) return false;
            if ($request->filled('mapel_id') && (int) $gm->mata_pelajaran_id !== (int) $request->mapel_id) return false;
            return true;
        })
            ->sortBy(fn ($gm) => sprintf('%s|%s|%s', strtolower($gm->kelas?->nama ?? ''), strtolower($gm->mataPelajaran?->nama ?? ''), strtolower($gm->gtk?->nama ?? '')))
            ->values();

        $unscheduledCount = $allPlottings->where('jadwal_pelajaran_count', 0)->count();

        // Lookup plotting Guru-Mapel-Kelas TA aktif untuk auto-fill cepat di modal Tambah Jadwal
        $plottingLookup = $allYearPlottings
            ->sortBy(fn ($gm) => sprintf('%s|%s|%s', strtolower($gm->kelas?->nama ?? ''), strtolower($gm->mataPelajaran?->nama ?? ''), strtolower($gm->gtk?->nama ?? '')))
            ->map(fn ($gm) => [
                'id' => (int) $gm->id,
                'kelas_id' => (string) ($gm->kelas_id ?? ''),
                'kelas_nama' => (string) ($gm->kelas?->nama ?? ''),
                'tingkat' => $this->normalizeTingkat($gm->kelas?->tingkat ?? null, $gm->kelas?->nama ?? null),
                'mapel_id' => (string) ($gm->mata_pelajaran_id ?? ''),
                'mapel_nama' => (string) ($gm->mataPelajaran?->nama ?? ''),
                'gtk_id' => (string) ($gm->gtk_id ?? ''),
                'gtk_nama' => (string) ($gm->gtk?->nama ?? ''),
            ])
            ->values()
            ->all();

        // Resolve matching endpoint prefix so both Admin & Tata Usaha can save/update/delete schedules
        $path = trim($request->path(), '/');
        if (str_starts_with($path, 'gtk/tata-usaha/jadwal')) {
            $jadwalBaseUrl = url('gtk/tata-usaha/jadwal');
        } elseif (str_starts_with($path, 'gtk/tata_usaha/jadwal')) {
            $jadwalBaseUrl = url('gtk/tata_usaha/jadwal');
        } else {
            $jadwalBaseUrl = url('admin/master/jadwal');
        }

        return view('pages.admin.master.jadwal.index', [
            'title' => 'Jadwal Pelajaran',
            'jadwal' => $jadwal,
            'gridItems' => $afterStatus,
            'view_mode' => $viewMode,
            'summary' => $summary,
            'kelasList' => $kelasList,
            'kelasSummary' => $kelasSummary,
            'gtkList' => $gtkList,
            'mapelList' => $mapelList,
            'otherYears' => $otherYears,
            'allPlottings' => $allPlottings,
            'plottingLookup' => $plottingLookup,
            'unscheduledCount' => $unscheduledCount,
            'jadwalBaseUrl' => $jadwalBaseUrl,
            'slotPresets' => self::SLOT_PRESETS,
            'hariList' => self::HARI_LIST,
            'active_year' => $activeYear,
            'selected_hari' => $request->hari,
            'selected_kelas' => $request->kelas_id,
            'selected_tingkat' => $selectedTingkat,
            'selected_gtk' => $request->gtk_id,
            'selected_mapel' => $request->mapel_id,
            'selected_status' => $request->status,
            'selected_per_page' => $perPageRaw,
        ]);
    }

    public function create()
    {
        $activeYear = TahunAjaran::current();
        $guruMapel = GuruMapel::with(['gtk', 'mataPelajaran', 'kelas'])
            ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
            ->get()
            ->sortBy(fn ($gm) => strtolower($gm->gtk?->nama ?? ''))
            ->values();

        return view('pages.admin.master.jadwal.form', [
            'title' => 'Tambah Jadwal Pelajaran',
            'guruMapel' => $guruMapel,
            'hariList' => self::HARI_LIST,
            'active_year' => $activeYear,
        ]);
    }

    public function checkConflictAjax(Request $request)
    {
        $activeYear = TahunAjaran::current();
        $kelasId = (int) $request->input('kelas_id');
        $mapelId = (int) $request->input('mata_pelajaran_id');
        $gtkId = (int) $request->input('gtk_id');
        $hari = (string) $request->input('hari');
        $jamMulai = substr((string) $request->input('jam_mulai'), 0, 5);
        $jamSelesai = substr((string) $request->input('jam_selesai'), 0, 5);
        $ignoreId = $request->input('ignore_id') ?: null;

        if (!$kelasId || !$mapelId || !$gtkId || !in_array($hari, self::HARI_LIST, true) || !preg_match('/^\d{2}:\d{2}$/', $jamMulai) || !preg_match('/^\d{2}:\d{2}$/', $jamSelesai)) {
            return response()->json(['status' => 'incomplete']);
        }

        $inspection = $this->conflictService->inspectConflictByTuple(
            $kelasId,
            $mapelId,
            $gtkId,
            $activeYear?->id,
            $hari,
            $jamMulai,
            $jamSelesai,
            $ignoreId
        );

        $conflict = $inspection['conflict'];
        $parallelPeers = $inspection['parallel_agama'];
        $okMessage = !empty($parallelPeers)
            ? 'Slot Paralel Agama valid: bersamaan dengan ' . implode(', ', $parallelPeers) . ' (guru berbeda, aman disimpan).'
            : 'Slot tersedia dan aman (tidak ada bentrok kelas maupun guru).';

        return response()->json([
            'status' => $conflict ? 'conflict' : 'ok',
            'is_parallel_agama' => !$conflict && !empty($parallelPeers),
            'parallel_peers' => $parallelPeers,
            'message' => $conflict ?: $okMessage,
        ]);
    }

    private function resolveOrValidatePayload(Request $request, ?int $ignoreId = null): array
    {
        $request->merge([
            'jam_mulai' => substr((string) $request->jam_mulai, 0, 5),
            'jam_selesai' => substr((string) $request->jam_selesai, 0, 5),
        ]);

        $validated = $request->validate([
            'guru_mapel_id' => 'nullable|integer',
            'kelas_id' => 'required_without:guru_mapel_id|nullable|integer',
            'mata_pelajaran_id' => 'required_without:guru_mapel_id|nullable|integer',
            'gtk_id' => 'required_without:guru_mapel_id|nullable|integer',
            'hari' => 'required|string|in:Senin,Selasa,Rabu,Kamis,Jumat',
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i',
            'ruangan' => 'nullable|string|max:50',
        ]);

        $activeYear = TahunAjaran::current();
        if (!empty($validated['kelas_id']) && !empty($validated['mata_pelajaran_id']) && !empty($validated['gtk_id'])) {
            $gm = GuruMapel::firstOrCreate([
                'kelas_id' => (int) $validated['kelas_id'],
                'mata_pelajaran_id' => (int) $validated['mata_pelajaran_id'],
                'gtk_id' => (int) $validated['gtk_id'],
                'tahun_ajaran_id' => $activeYear?->id,
            ]);
            $guruMapelId = $gm->id;
        } else {
            $guruMapelId = (int) $validated['guru_mapel_id'];
        }

        if ($timeError = $this->conflictService->validateTimeRange($validated['jam_mulai'], $validated['jam_selesai'])) {
            return ['error' => $timeError];
        }

        if ($conflict = $this->conflictService->checkConflict(
            $guruMapelId,
            $validated['hari'],
            $validated['jam_mulai'],
            $validated['jam_selesai'],
            $ignoreId
        )) {
            return ['error' => $conflict];
        }

        $ruangan = trim((string) ($validated['ruangan'] ?? ''));
        if ($ruangan === '') {
            $gmDetail = $this->conflictService->getGuruMapelDetail($guruMapelId);
            $ruangan = $gmDetail->nama_kelas ?? '';
        }

        return [
            'data' => [
                'guru_mapel_id' => $guruMapelId,
                'hari' => $validated['hari'],
                'jam_mulai' => $validated['jam_mulai'],
                'jam_selesai' => $validated['jam_selesai'],
                'ruangan' => $ruangan,
            ],
        ];
    }

    public function store(Request $request)
    {
        $res = $this->resolveOrValidatePayload($request);
        if (isset($res['error'])) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['status' => 'error', 'message' => $res['error']], 422);
            }
            return redirect()->back()->withInput()->with('error', $res['error']);
        }

        JadwalPelajaran::create($res['data']);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['status' => 'ok', 'message' => 'Jadwal pelajaran berhasil ditambahkan.']);
        }
        return redirect()->back()->with('success', 'Jadwal pelajaran berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $jadwal = JadwalPelajaran::findOrFail($id);
        $activeYear = TahunAjaran::current();
        $guruMapel = GuruMapel::with(['gtk', 'mataPelajaran', 'kelas'])
            ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
            ->get()
            ->sortBy(fn ($gm) => strtolower($gm->gtk?->nama ?? ''))
            ->values();

        return view('pages.admin.master.jadwal.form', [
            'title' => 'Edit Jadwal Pelajaran',
            'jadwal' => $jadwal,
            'guruMapel' => $guruMapel,
            'hariList' => self::HARI_LIST,
            'active_year' => $activeYear,
        ]);
    }

    public function update(Request $request, $id)
    {
        $jadwal = JadwalPelajaran::findOrFail($id);
        $res = $this->resolveOrValidatePayload($request, (int) $id);
        if (isset($res['error'])) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['status' => 'error', 'message' => $res['error']], 422);
            }
            return redirect()->back()->withInput()->with('error', $res['error']);
        }

        $jadwal->update($res['data']);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['status' => 'ok', 'message' => 'Jadwal pelajaran berhasil diperbarui.']);
        }
        return redirect()->back()->with('success', 'Jadwal pelajaran berhasil diperbarui.');
    }

    public function destroy(Request $request, $id)
    {
        JadwalPelajaran::findOrFail($id)->delete();
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['status' => 'ok', 'message' => 'Jadwal pelajaran berhasil dihapus.']);
        }
        return redirect()->back()->with('success', 'Jadwal pelajaran berhasil dihapus.');
    }

    public function copyFromYear(Request $request)
    {
        $request->validate(['source_year_id' => 'required|integer']);
        $activeYear = TahunAjaran::current();
        if (!$activeYear) {
            return redirect()->back()->with('error', 'Tahun ajaran aktif tidak ditemukan.');
        }

        $sourceSchedules = JadwalPelajaran::with(['guruMapel.kelas'])
            ->whereHas('guruMapel', fn ($q) => $q->where('tahun_ajaran_id', (int) $request->source_year_id))
            ->get();

        $targetClasses = Kelas::where('tahun_ajaran_id', $activeYear->id)->get()
            ->keyBy(fn ($k) => strtolower(trim((string) $k->nama)));

        $copied = 0;
        $skipped = 0;

        foreach ($sourceSchedules as $item) {
            $gmSrc = $item->guruMapel;
            $srcClassName = strtolower(trim((string) ($gmSrc?->kelas?->nama ?? '')));
            $targetKelas = $targetClasses->get($srcClassName);
            if (!$gmSrc || !$targetKelas || !$gmSrc->gtk_id || !$gmSrc->mata_pelajaran_id) {
                $skipped++;
                continue;
            }

            $gmTarget = GuruMapel::firstOrCreate([
                'kelas_id' => $targetKelas->id,
                'mata_pelajaran_id' => $gmSrc->mata_pelajaran_id,
                'gtk_id' => $gmSrc->gtk_id,
                'tahun_ajaran_id' => $activeYear->id,
            ]);

            $jamMulai = substr((string) $item->jam_mulai, 0, 5);
            $jamSelesai = substr((string) $item->jam_selesai, 0, 5);
            if ($this->conflictService->checkConflict($gmTarget->id, $item->hari, $jamMulai, $jamSelesai)) {
                $skipped++;
                continue;
            }

            JadwalPelajaran::create([
                'guru_mapel_id' => $gmTarget->id,
                'hari' => $item->hari,
                'jam_mulai' => $jamMulai,
                'jam_selesai' => $jamSelesai,
                'ruangan' => $item->ruangan ?: $targetKelas->nama,
            ]);
            $copied++;
        }

        return redirect()->back()->with('success', "Salin jadwal selesai: {$copied} jadwal berhasil disalin, {$skipped} dilewati (kelas belum ada atau bentrok).");
    }

    public function exportExcel(Request $request)
    {
        $activeYear = TahunAjaran::current();
        $rows = JadwalPelajaran::with(['guruMapel.gtk', 'guruMapel.mataPelajaran', 'guruMapel.kelas'])
            ->when($activeYear, fn ($q) => $q->whereHas('guruMapel', fn ($sub) => $sub->where('tahun_ajaran_id', $activeYear->id)))
            ->when($request->filled('hari'), fn ($q) => $q->where('hari', $request->hari))
            ->when($request->filled('kelas_id'), fn ($q) => $q->whereHas('guruMapel', fn ($sub) => $sub->where('kelas_id', $request->kelas_id)))
            ->orderByRaw("FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat')")
            ->orderBy('jam_mulai')
            ->get();

        $data = $rows->map(fn ($r) => [
            $r->hari,
            substr((string) $r->jam_mulai, 0, 5),
            substr((string) $r->jam_selesai, 0, 5),
            $r->guruMapel?->kelas?->nama ?? '-',
            $r->guruMapel?->mataPelajaran?->nama ?? '-',
            $r->guruMapel?->gtk?->nama ?? '-',
            $r->ruangan ?: 'Ruang Kelas',
        ])->all();

        return \App\Support\ExcelHelper::download(
            'jadwal_pelajaran.xlsx',
            ['Hari', 'Jam Mulai', 'Jam Selesai', 'Kelas', 'Mata Pelajaran', 'Guru Pengampu', 'Ruangan'],
            $data,
            'Jadwal Pelajaran',
            'Jadwal Pelajaran' . ($activeYear ? ' — TA ' . $activeYear->year . ' (' . $activeYear->semester . ')' : '')
        );
    }

    public function exportPdf(Request $request)
    {
        $activeYear = TahunAjaran::current();
        $jadwal = JadwalPelajaran::with(['guruMapel.gtk', 'guruMapel.mataPelajaran', 'guruMapel.kelas'])
            ->when($activeYear, fn ($q) => $q->whereHas('guruMapel', fn ($sub) => $sub->where('tahun_ajaran_id', $activeYear->id)))
            ->when($request->filled('hari'), fn ($q) => $q->where('hari', $request->hari))
            ->when($request->filled('kelas_id'), fn ($q) => $q->whereHas('guruMapel', fn ($sub) => $sub->where('kelas_id', $request->kelas_id)))
            ->orderByRaw("FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat')")
            ->orderBy('jam_mulai')
            ->get();

        return view('pages.admin.master.jadwal.print', [
            'title' => 'Cetak Jadwal Pelajaran',
            'jadwal' => $jadwal,
            'active_year' => $activeYear,
            'school' => DB::table('school_identity')->first(),
        ]);
    }

    public function import_view()
    {
        return view('pages.admin.master.shared.import', [
            'title' => 'Import Jadwal Pelajaran',
            'subtitle' => 'Impor jadwal KBM secara massal melalui file Excel (.xlsx) dengan deteksi bentrok otomatis.',
            'moduleLabel' => 'Jadwal Pelajaran',
            'backUrl' => route('admin.master.jadwal.index'),
            'templateUrl' => route('admin.master.jadwal.download_template'),
            'importUrl' => route('admin.master.jadwal.import'),
            'headers' => ['Hari (Senin-Jumat)', 'Jam Mulai (HH:MM)', 'Jam Selesai (HH:MM)', 'Nama Kelas', 'Nama Mata Pelajaran', 'Nama Guru', 'Ruangan'],
            'notes' => [
                'Nama Kelas, Mata Pelajaran, dan Guru harus sesuai dengan data Master Data.',
                'Relasi Guru-Mapel-Kelas akan otomatis dibuat untuk Tahun Ajaran aktif jika belum ada.',
                'Baris yang bentrok jam kelas/guru akan dilewati secara otomatis.',
            ],
        ]);
    }

    public function download_template()
    {
        return \App\Support\ExcelHelper::download(
            'template_jadwal.xlsx',
            ['Hari', 'Jam Mulai', 'Jam Selesai', 'Nama Kelas', 'Nama Mata Pelajaran', 'Nama Guru', 'Ruangan'],
            [['Senin', '07:15', '08:45', 'X-A', 'Bahasa Indonesia', 'Nama Guru', 'R-01']],
            'Template Jadwal'
        );
    }

    public function import(Request $request)
    {
        $request->validate(['file_excel' => 'required|file|max:10240']);
        $activeYear = TahunAjaran::current();
        $imported = 0;
        $skipped = 0;

        $file = $request->file('file_excel');
        $allRows = \App\Support\ExcelHelper::readRows($file->getRealPath(), $file->getClientOriginalExtension());
        foreach (array_slice($allRows, 1) as $row) {
            $hari = trim((string) ($row[0] ?? ''));
            $jamMulai = substr(trim((string) ($row[1] ?? '')), 0, 5);
            $jamSelesai = substr(trim((string) ($row[2] ?? '')), 0, 5);
            $kelasNama = trim((string) ($row[3] ?? ''));
            $mapelNama = trim((string) ($row[4] ?? ''));
            $guruNama = trim((string) ($row[5] ?? ''));
            $ruangan = trim((string) ($row[6] ?? '')) ?: $kelasNama;

            if (!$hari || !in_array($hari, self::HARI_LIST, true) || !$jamMulai || !$jamSelesai || $this->conflictService->validateTimeRange($jamMulai, $jamSelesai)) {
                $skipped++;
                continue;
            }

            $kelas = Kelas::whereRaw('LOWER(nama) = ?', [strtolower($kelasNama)])
                ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
                ->first();
            $mapel = MataPelajaran::whereRaw('LOWER(nama) = ?', [strtolower($mapelNama)])->first();
            $guru = Gtk::whereRaw('LOWER(nama) LIKE ?', ['%' . strtolower($guruNama) . '%'])->first();

            if (!$kelas || !$mapel || !$guru) {
                $skipped++;
                continue;
            }

            $gm = GuruMapel::firstOrCreate([
                'gtk_id' => $guru->id,
                'mata_pelajaran_id' => $mapel->id,
                'kelas_id' => $kelas->id,
                'tahun_ajaran_id' => $activeYear?->id,
            ]);

            if ($this->conflictService->checkConflict($gm->id, $hari, $jamMulai, $jamSelesai)) {
                $skipped++;
                continue;
            }

            JadwalPelajaran::create([
                'guru_mapel_id' => $gm->id,
                'hari' => $hari,
                'jam_mulai' => $jamMulai,
                'jam_selesai' => $jamSelesai,
                'ruangan' => $ruangan,
            ]);
            $imported++;
        }

        $msg = "Berhasil mengimpor {$imported} jadwal pelajaran." . ($skipped > 0 ? " ({$skipped} baris dilewati karena tidak cocok/bentrok)." : '');
        return redirect()->route('admin.master.jadwal.index')->with('success', $msg);
    }

    private function normalizeTingkat(?string $raw, ?string $kelasNama = null): string
    {
        $t = strtoupper(trim((string) $raw));
        if ($t === '10' || $t === 'X') {
            return 'X';
        }
        if ($t === '11' || $t === 'XI') {
            return 'XI';
        }
        if ($t === '12' || $t === 'XII') {
            return 'XII';
        }
        $n = strtoupper(trim((string) $kelasNama));
        if (str_starts_with($n, 'XII') || str_starts_with($n, '12')) {
            return 'XII';
        }
        if (str_starts_with($n, 'XI') || str_starts_with($n, '11')) {
            return 'XI';
        }
        if (str_starts_with($n, 'X') || str_starts_with($n, '10')) {
            return 'X';
        }
        return 'LAIN';
    }
}
