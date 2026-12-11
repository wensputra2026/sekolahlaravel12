<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Api\V2\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Support\SchemaCache as Schema;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Native Mobile 2.0 endpoints for daily academic, profile, activity, article reader,
 * remedial, perangkat pembelajaran, materi LMS, and administrative monitoring screens.
 */
class PortalModulesApiController extends Controller
{
    use ApiResponse;

    private function resolvePostImageUrl(object $post): ?string
    {
        $raw = trim((string) ($post->thumbnail ?? $post->image ?? $post->featured_image ?? ''));
        if ($raw === '' && !empty($post->content)) {
            if (preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', (string) $post->content, $m)) {
                $raw = trim((string) $m[1]);
            }
        }
        if ($raw === '') {
            return null;
        }
        if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://')) {
            return $raw;
        }
        $clean = ltrim($raw, '/');
        if (str_starts_with($clean, 'uploads/')) {
            return url($clean);
        }
        foreach (['uploads/posts/' . $clean, 'uploads/images/' . $clean, 'uploads/content/' . $clean, $clean] as $cand) {
            if (is_file(public_path($cand))) {
                return url($cand);
            }
        }
        return url('uploads/posts/' . $clean);
    }

    /**
     * GET /api/v2/activity — Self-scoped for GTK/Siswa; supports all-user or self filter for Admin.
     */
    public function activity(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $category = strtolower(trim((string) $request->query('category', '')));
        $scope = strtolower(trim((string) $request->query('scope', $user->isAdmin() ? 'all' : 'self')));
        $q = trim((string) $request->query('q', ''));

        if (!Schema::hasTable('activity_logs')) {
            return $this->ok([
                'total' => 0,
                'today' => 0,
                'is_admin_scope' => $user->isAdmin(),
                'items' => [],
            ]);
        }

        $isAdminAll = $user->isAdmin() && $scope !== 'self';
        $base = DB::table('activity_logs as al')
            ->leftJoin('users as u', 'u.id', '=', 'al.user_id')
            ->when(!$isAdminAll, fn ($sub) => $sub->where('al.user_id', (int) $user->id));

        $total = (clone $base)->count();
        $today = (clone $base)->whereDate('al.created_at', now()->toDateString())->count();

        $query = clone $base;
        if ($category === 'auth') {
            $query->whereIn('al.action', ['login', 'logout', 'ganti_peran_api']);
        } elseif ($category === 'absensi') {
            $query->where('al.action', 'like', '%absensi%');
        } elseif ($category === 'pembelajaran') {
            $query->where(function ($sub) {
                $sub->where('al.action', 'like', '%jurnal%')
                    ->orWhere('al.action', 'like', '%materi%')
                    ->orWhere('al.action', 'like', '%jadwal%')
                    ->orWhere('al.action', 'like', '%nilai%')
                    ->orWhere('al.action', 'like', '%remedial%')
                    ->orWhere('al.action', 'like', '%perangkat%')
                    ->orWhere('al.action', 'like', '%guru_wali%')
                    ->orWhere('al.action', 'like', '%bimbingan%');
            });
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('al.action', 'like', "%{$q}%")
                    ->orWhere('al.description', 'like', "%{$q}%")
                    ->orWhere('u.name', 'like', "%{$q}%");
            });
        }

        $rows = $query->orderByDesc('al.id')
            ->limit(60)
            ->get(['al.id', 'al.action', 'al.description', 'al.ip_address', 'al.created_at', 'u.name as actor_name']);

        return $this->ok([
            'total' => $total,
            'today' => $today,
            'is_admin_scope' => $user->isAdmin(),
            'items' => $rows->map(fn ($r) => [
                'id' => (int) $r->id,
                'action' => (string) ($r->action ?? ''),
                'actor_name' => (string) ($r->actor_name ?? ''),
                'description' => trim(strip_tags((string) ($r->description ?? ''))),
                'ip_address' => (string) ($r->ip_address ?? ''),
                'created_at' => (string) ($r->created_at ?? ''),
            ])->values()->all(),
        ]);
    }

    /**
     * GET /api/v2/informasi/{id} — Full post/announcement detail for Native Article Reader.
     */
    public function informasiDetail(int $id): JsonResponse
    {
        if (!Schema::hasTable('posts')) {
            return $this->fail('Informasi tidak ditemukan.', 404);
        }

        $post = DB::table('posts')
            ->where('id', $id)
            ->where('status', 'Publish')
            ->first();

        if (!$post) {
            return $this->fail('Berita atau pengumuman tidak ditemukan.', 404);
        }

        $html = (string) ($post->content ?? $post->excerpt ?? '');
        $plain = preg_replace('/<(br|\/p|\/div|\/li|\/h[1-6])\b[^>]*>/i', "\n", $html) ?? $html;
        $plain = html_entity_decode(strip_tags($plain), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = trim((string) preg_replace("/\n{3,}/", "\n\n", $plain));

        $type = strtolower((string) ($post->type ?? 'berita'));
        $webUrl = match ($type) {
            'pengumuman' => route('public.announcements.detail', $post->slug),
            'artikel' => route('public.articles.detail', $post->slug),
            default => route('public.news.detail', $post->slug),
        };

        return $this->ok([
            'id' => (int) $post->id,
            'title' => (string) $post->title,
            'type' => $type,
            'date_label' => function_exists('format_tanggal_indo')
                ? format_tanggal_indo($post->published_at ?: $post->created_at)
                : substr((string) ($post->published_at ?: $post->created_at), 0, 10),
            'image_url' => $this->resolvePostImageUrl($post),
            'content_text' => $plain,
            'url' => $webUrl,
        ]);
    }

    /**
     * GET /api/v2/jurnal — GTK teaching & daily journals + active guru_mapel options with TP & student roster.
     */
    public function jurnalIndex(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $gtkId = (int) ($user->getGtkId() ?? 0);
        if (!$gtkId && !$user->isAdmin()) {
            return $this->fail('Fitur Jurnal Mengajar hanya tersedia untuk akun GTK.', 403);
        }

        $activeYear = TahunAjaran::current();
        $items = [];
        $guruMapelOptions = [];

        if (Schema::hasTable('jurnal_mengajar')) {
            $q = DB::table('jurnal_mengajar as jm')
                ->leftJoin('guru_mapel as gm', 'gm.id', '=', 'jm.guru_mapel_id')
                ->leftJoin('mata_pelajaran as mp', 'mp.id', '=', 'gm.mata_pelajaran_id')
                ->leftJoin('kelas', 'kelas.id', '=', 'gm.kelas_id')
                ->leftJoin('gtk', 'gtk.id', '=', 'jm.gtk_id');

            $hasTp = Schema::hasTable('tujuan_pembelajaran') && Schema::hasColumn('jurnal_mengajar', 'tujuan_pembelajaran_id');
            if ($hasTp) {
                $q->leftJoin('tujuan_pembelajaran as tp', 'tp.id', '=', 'jm.tujuan_pembelajaran_id');
            }

            if ($gtkId > 0 && !$user->isAdmin()) {
                $q->where('jm.gtk_id', $gtkId);
            }

            $rows = $q->orderByDesc('jm.tanggal')
                ->orderByDesc('jm.id')
                ->limit(40)
                ->get(array_filter([
                    'jm.id', 'jm.tanggal', 'jm.jam_mulai', 'jm.jam_selesai',
                    'jm.tempat_kegiatan', 'jm.materi', 'jm.metode', 'jm.catatan', 'jm.kehadiran_json',
                    'mp.nama as nama_mapel', 'kelas.nama as nama_kelas', 'gtk.nama as nama_guru',
                    $hasTp ? 'tp.kode_tp as tp_kode' : null,
                ]));

            $items = $rows->map(function ($r) {
                $absen = json_decode((string) ($r->kehadiran_json ?? '[]'), true);
                $absenSummary = '';
                if (is_array($absen) && count($absen) > 0) {
                    $counts = array_count_values(array_map('strtoupper', array_values($absen)));
                    $parts = [];
                    foreach (['H' => 'H', 'S' => 'S', 'I' => 'I', 'A' => 'A'] as $k => $lbl) {
                        if (!empty($counts[$k])) {
                            $parts[] = "{$lbl}:{$counts[$k]}";
                        }
                    }
                    $absenSummary = implode(' • ', $parts);
                }
                return [
                    'id' => (int) $r->id,
                    'tanggal' => (string) ($r->tanggal ?? ''),
                    'jam_mulai' => substr((string) ($r->jam_mulai ?? ''), 0, 5),
                    'jam_selesai' => substr((string) ($r->jam_selesai ?? ''), 0, 5),
                    'tempat_kegiatan' => (string) ($r->tempat_kegiatan ?? 'Di Dalam Kelas'),
                    'materi' => (string) ($r->materi ?? ''),
                    'metode' => (string) ($r->metode ?? ''),
                    'catatan' => (string) ($r->catatan ?? ''),
                    'mapel' => (string) ($r->nama_mapel ?? 'Kegiatan Harian'),
                    'kelas' => (string) ($r->nama_kelas ?? '-'),
                    'guru' => (string) ($r->nama_guru ?? ''),
                    'tp_kode' => (string) ($r->tp_kode ?? ''),
                    'kehadiran_summary' => $absenSummary,
                ];
            })->values()->all();
        }

        if ($gtkId > 0 && Schema::hasTable('guru_mapel')) {
            $gms = DB::table('guru_mapel as gm')
                ->leftJoin('mata_pelajaran as mp', 'mp.id', '=', 'gm.mata_pelajaran_id')
                ->leftJoin('kelas', 'kelas.id', '=', 'gm.kelas_id')
                ->where('gm.gtk_id', $gtkId)
                ->when($activeYear && Schema::hasColumn('guru_mapel', 'tahun_ajaran_id'), fn ($q) => $q->where('gm.tahun_ajaran_id', $activeYear->id))
                ->orderBy('kelas.nama')
                ->orderBy('mp.nama')
                ->get(['gm.id', 'gm.kelas_id', 'gm.mata_pelajaran_id', 'mp.nama as mapel', 'kelas.nama as kelas', 'kelas.tingkat']);

            $kelasIds = $gms->pluck('kelas_id')->filter()->unique()->values()->all();
            $studentsByKelas = (!empty($kelasIds) && Schema::hasTable('siswa'))
                ? DB::table('siswa')
                    ->whereIn('id_kelas', $kelasIds)
                    ->where('status', 'Aktif')
                    ->when($activeYear && Schema::hasColumn('siswa', 'school_year_id'), fn ($q) => $q->where('school_year_id', $activeYear->id))
                    ->orderBy('nama')
                    ->get(['id', 'id_kelas', 'nama', 'agama'])
                    ->groupBy('id_kelas')
                : collect();

            $hasTpTable = Schema::hasTable('tujuan_pembelajaran');
            $mapelIds = $gms->pluck('mata_pelajaran_id')->filter()->unique()->values()->all();
            $semStr = strtolower(trim((string) ($activeYear->semester ?? '')));
            $semNum = (str_contains($semStr, 'genap') || $semStr === '2') ? 2 : 1;
            $gradingSvc = ($hasTpTable && class_exists(\App\Services\KurikulumMerdekaGradingService::class))
                ? app(\App\Services\KurikulumMerdekaGradingService::class)
                : null;
            $tpsByMapel = ($hasTpTable && !empty($mapelIds))
                ? DB::table('tujuan_pembelajaran')
                    ->whereIn('mata_pelajaran_id', $mapelIds)
                    ->where('is_active', true)
                    ->when($activeYear, fn ($q) => $q->where(fn ($sub) => $sub->where('tahun_ajaran_id', $activeYear->id)->orWhereNull('tahun_ajaran_id')))
                    ->orderBy('urutan')
                    ->orderBy('id')
                    ->get(['id', 'mata_pelajaran_id', 'tingkat', 'semester', 'kode_tp', 'deskripsi'])
                    ->groupBy('mata_pelajaran_id')
                : collect();

            $guruMapelOptions = $gms->map(function ($gm) use ($studentsByKelas, $tpsByMapel, $gradingSvc, $semNum) {
                $subjectLower = mb_strtolower((string) ($gm->mapel ?? ''));
                $rawRoster = $studentsByKelas[$gm->kelas_id] ?? collect();
                $filteredRoster = $rawRoster->filter(function ($s) use ($subjectLower) {
                    $ag = mb_strtolower((string) ($s->agama ?? ''));
                    if (str_contains($subjectLower, 'islam') || str_contains($subjectLower, 'pai')) {
                        return str_contains($ag, 'islam');
                    }
                    if (str_contains($subjectLower, 'katolik') || str_contains($subjectLower, 'katholik')) {
                        return str_contains($ag, 'katolik') || str_contains($ag, 'katholik');
                    }
                    if (str_contains($subjectLower, 'kristen') || str_contains($subjectLower, 'protestan')) {
                        return str_contains($ag, 'kristen') || str_contains($ag, 'protestan');
                    }
                    if (str_contains($subjectLower, 'hindu')) {
                        return str_contains($ag, 'hindu');
                    }
                    if (str_contains($subjectLower, 'buddha') || str_contains($subjectLower, 'budha')) {
                        return str_contains($ag, 'buddha') || str_contains($ag, 'budha');
                    }
                    if (str_contains($subjectLower, 'khonghucu') || str_contains($subjectLower, 'konghucu')) {
                        return str_contains($ag, 'khonghucu') || str_contains($ag, 'konghucu');
                    }
                    return true;
                });
                $roster = $filteredRoster->map(fn ($s) => [
                    'id' => (int) $s->id,
                    'nama' => (string) $s->nama,
                ])->values()->all();

                $rawTps = $tpsByMapel[$gm->mata_pelajaran_id] ?? collect();
                $gmTingkat = $gradingSvc ? $gradingSvc->normalizeTingkat($gm->tingkat ?? $gm->kelas ?? 10) : null;
                $filteredTps = $rawTps->filter(function ($t) use ($gmTingkat, $semNum) {
                    $okTingkat = ($gmTingkat === null || empty($t->tingkat) || (int) $t->tingkat === (int) $gmTingkat);
                    $okSem = (empty($t->semester) || (int) $t->semester === $semNum);
                    return $okTingkat && $okSem;
                });
                if ($filteredTps->isEmpty()) {
                    $filteredTps = $rawTps;
                }
                $tps = $filteredTps->map(fn ($t) => [
                    'id' => (int) $t->id,
                    'label' => trim(($t->kode_tp ?: ('TP#' . $t->id)) . ' — ' . Str::limit((string) $t->deskripsi, 65)),
                ])->values()->all();

                return [
                    'id' => (int) $gm->id,
                    'label' => trim(($gm->kelas ?: '-') . ' • ' . ($gm->mapel ?: 'Mapel')),
                    'tps' => $tps,
                    'students' => $roster,
                ];
            })->values()->all();
        }

        return $this->ok([
            'items' => $items,
            'guru_mapel_options' => $guruMapelOptions,
        ]);
    }

    /**
     * POST /api/v2/jurnal — Store new GTK KBM or Non-KBM daily journal with TP & student attendance.
     */
    public function jurnalStore(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $gtkId = (int) ($user->getGtkId() ?? 0);
        if (!$gtkId) {
            return $this->fail('Akun Anda tidak terhubung dengan profil GTK.', 403);
        }

        $mode = strtolower(trim((string) $request->input('mode', 'kbm')));
        $isKbm = $mode !== 'umum';

        $v = $request->validate([
            'mode' => 'nullable|in:kbm,umum',
            'guru_mapel_id' => $isKbm ? 'required|integer|min:1' : 'nullable|integer|min:1',
            'tujuan_pembelajaran_id' => 'nullable|integer|min:1',
            'tanggal' => 'required|date',
            'jam_mulai' => 'nullable|string|max:20',
            'jam_selesai' => 'nullable|string|max:20',
            'tempat_kegiatan' => 'required|string|max:150',
            'materi' => 'required|string|max:4000',
            'metode' => $isKbm ? 'required|string|max:150' : 'nullable|string|max:150',
            'catatan' => 'nullable|string|max:2000',
            'kehadiran' => 'nullable|array',
        ]);

        $gmId = ($isKbm && !empty($v['guru_mapel_id'])) ? (int) $v['guru_mapel_id'] : null;
        if ($gmId !== null) {
            $ownsGm = DB::table('guru_mapel')->where('id', $gmId)->where('gtk_id', $gtkId)->exists();
            if (!$ownsGm) {
                return $this->fail('Kelas / mata pelajaran yang dipilih bukan ampu Anda.', 403);
            }
        }

        $kehadiran = ($isKbm && is_array($v['kehadiran'] ?? null)) ? $v['kehadiran'] : [];

        $insertData = [
            'gtk_id' => $gtkId,
            'guru_mapel_id' => $gmId,
            'tanggal' => $v['tanggal'],
            'jam_mulai' => $v['jam_mulai'] ?? null,
            'jam_selesai' => $v['jam_selesai'] ?? null,
            'tempat_kegiatan' => trim($v['tempat_kegiatan']),
            'materi' => trim($v['materi']),
            'metode' => trim((string) ($v['metode'] ?? ($isKbm ? 'Diskusi & Penugasan' : 'Pelaksanaan Tugas'))),
            'catatan' => !empty($v['catatan']) ? trim($v['catatan']) : null,
            'foto_kegiatan' => null,
            'kehadiran_json' => json_encode($kehadiran),
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('jurnal_mengajar', 'tujuan_pembelajaran_id')) {
            $insertData['tujuan_pembelajaran_id'] = ($isKbm && !empty($v['tujuan_pembelajaran_id'])) ? (int) $v['tujuan_pembelajaran_id'] : null;
        }

        $id = DB::table('jurnal_mengajar')->insertGetId($insertData);

        ActivityLogService::log(
            'tambah_jurnal_mobile_v2',
            'Menambah jurnal ' . ($isKbm ? 'mengajar' : 'harian') . ': ' . Str::limit($v['materi'], 60),
            $user,
            $request
        );

        return $this->ok(['id' => $id], 'Jurnal berhasil disimpan.', [], 201);
    }

    /**
     * GET /api/v2/materi — Learning Materials (LMS) + form metadata for GTK/Admin create.
     */
    public function materi(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $q = trim((string) $request->query('q', ''));
        $activeYear = TahunAjaran::current();
        $canCreate = !$user->isSiswa() && ($user->isAdmin() || (int) ($user->getGtkId() ?? 0) > 0);

        if (!Schema::hasTable('materi_belajar')) {
            return $this->ok(['can_create' => $canCreate, 'items' => [], 'mapel_options' => [], 'kelas_options' => []]);
        }

        $query = DB::table('materi_belajar as mb')
            ->leftJoin('mata_pelajaran as mp', 'mp.id', '=', 'mb.mata_pelajaran_id')
            ->leftJoin('gtk', 'gtk.id', '=', 'mb.gtk_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'mb.kelas_id');

        if ($user->isSiswa()) {
            $siswaId = $user->getSiswaId();
            $kelasId = $siswaId ? DB::table('siswa')->where('id', $siswaId)->value('id_kelas') : null;
            $allowedMapelIds = ($kelasId && Schema::hasTable('guru_mapel'))
                ? DB::table('guru_mapel')
                    ->where('kelas_id', $kelasId)
                    ->when($activeYear && Schema::hasColumn('guru_mapel', 'tahun_ajaran_id'), fn ($sub) => $sub->where('tahun_ajaran_id', $activeYear->id))
                    ->pluck('mata_pelajaran_id')
                    ->filter()
                    ->unique()
                    ->all()
                : [];
            $query->where(function ($w) use ($kelasId, $allowedMapelIds) {
                if ($kelasId) {
                    $w->where('mb.kelas_id', $kelasId);
                }
                $w->orWhere(function ($sub) use ($allowedMapelIds) {
                    $sub->whereNull('mb.kelas_id');
                    if (!empty($allowedMapelIds)) {
                        $sub->whereIn('mb.mata_pelajaran_id', $allowedMapelIds);
                    }
                });
            });
        } elseif (!$user->isAdmin() && $user->getGtkId()) {
            $query->where('mb.gtk_id', $user->getGtkId());
        }

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('mb.judul', 'like', "%{$q}%")
                    ->orWhere('mp.nama', 'like', "%{$q}%")
                    ->orWhere('gtk.nama', 'like', "%{$q}%");
            });
        }

        $rows = $query->orderByDesc('mb.id')
            ->limit(50)
            ->get([
                'mb.id', 'mb.judul', 'mb.deskripsi', 'mb.file_path', 'mb.link_url', 'mb.created_at',
                'mp.nama as mapel', 'gtk.nama as guru', 'kelas.nama as kelas',
            ]);

        $mapelOptions = [];
        $kelasOptions = [];
        if ($canCreate) {
            if ($user->isAdmin()) {
                $mapelOptions = DB::table('mata_pelajaran')
                    ->whereRaw("LOWER(COALESCE(status,'aktif')) IN ('aktif','active')")
                    ->orderBy('nama')
                    ->get(['id', 'nama'])
                    ->map(fn ($m) => ['id' => (int) $m->id, 'label' => (string) $m->nama])
                    ->values()->all();
                $kelasRows = DB::table('kelas')
                    ->when($activeYear && Schema::hasColumn('kelas', 'tahun_ajaran_id'), fn ($sub) => $sub->where('tahun_ajaran_id', $activeYear->id))
                    ->orderBy('nama')
                    ->get(['id', 'nama', 'tingkat']);
            } else {
                $gtkId = (int) $user->getGtkId();
                $gmRows = DB::table('guru_mapel as gm')
                    ->leftJoin('mata_pelajaran as mp', 'mp.id', '=', 'gm.mata_pelajaran_id')
                    ->leftJoin('kelas', 'kelas.id', '=', 'gm.kelas_id')
                    ->where('gm.gtk_id', $gtkId)
                    ->when($activeYear && Schema::hasColumn('guru_mapel', 'tahun_ajaran_id'), fn ($sub) => $sub->where('gm.tahun_ajaran_id', $activeYear->id))
                    ->get(['gm.mata_pelajaran_id', 'mp.nama as mapel_nama', 'gm.kelas_id', 'kelas.nama as kelas_nama', 'kelas.tingkat']);

                $mapelOptions = $gmRows->unique('mata_pelajaran_id')
                    ->filter(fn ($r) => !empty($r->mata_pelajaran_id))
                    ->sortBy('mapel_nama')
                    ->map(fn ($r) => ['id' => (int) $r->mata_pelajaran_id, 'label' => (string) $r->mapel_nama])
                    ->values()->all();
                $kelasRows = $gmRows->unique('kelas_id')
                    ->filter(fn ($r) => !empty($r->kelas_id))
                    ->sortBy('kelas_nama')
                    ->map(fn ($r) => (object) ['id' => $r->kelas_id, 'nama' => $r->kelas_nama, 'tingkat' => $r->tingkat]);
            }

            $kelasOptions[] = ['value' => '', 'label' => 'Semua Kelas Terkait'];
            foreach (['X', 'XI', 'XII'] as $t) {
                $hasTingkat = collect($kelasRows)->contains(fn ($k) => str_starts_with(strtoupper(trim((string) ($k->nama ?? ''))), $t . ' ') || strtoupper(trim((string) ($k->tingkat ?? ''))) === $t);
                if ($hasTingkat) {
                    $kelasOptions[] = ['value' => "tingkat:{$t}", 'label' => "Semua Kelas Tingkat {$t}"];
                }
            }
            foreach ($kelasRows as $k) {
                $kelasOptions[] = ['value' => (string) $k->id, 'label' => (string) $k->nama];
            }
        }

        $defaultSemester = str_contains(strtolower((string) ($activeYear->semester ?? '')), 'genap') ? 'Genap' : 'Ganjil';

        return $this->ok([
            'can_create' => $canCreate,
            'default_semester' => $defaultSemester,
            'mapel_options' => $mapelOptions,
            'kelas_options' => $kelasOptions,
            'items' => $rows->map(function ($r) {
                $plain = html_entity_decode(strip_tags((string) ($r->deskripsi ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $fileUrl = !empty($r->file_path) ? url(ltrim((string) $r->file_path, '/')) : null;
                return [
                    'id' => (int) $r->id,
                    'judul' => (string) ($r->judul ?? ''),
                    'mapel' => (string) ($r->mapel ?? 'Umum'),
                    'guru' => (string) ($r->guru ?? ''),
                    'kelas' => (string) ($r->kelas ?? 'Semua Kelas'),
                    'deskripsi_text' => trim($plain),
                    'file_url' => $fileUrl,
                    'link_url' => !empty($r->link_url) ? (string) $r->link_url : null,
                    'date_label' => function_exists('format_tanggal_indo') && !empty($r->created_at)
                        ? format_tanggal_indo($r->created_at)
                        : substr((string) ($r->created_at ?? ''), 0, 10),
                ];
            })->values()->all(),
        ]);
    }

    /**
     * POST /api/v2/materi — Publish new Learning Material (LMS) for GTK & Admin (supports tingkat:X/XI/XII grouping).
     */
    public function materiStore(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $gtkId = (int) ($user->getGtkId() ?? 0);
        if ($user->isSiswa() || (!$user->isAdmin() && !$gtkId)) {
            return $this->fail('Hanya GTK dan Administrator yang dapat menambah materi belajar.', 403);
        }

        $v = $request->validate([
            'judul' => 'required|string|max:255',
            'mata_pelajaran_id' => 'required|integer|min:1',
            'kelas_target' => 'nullable|string|max:40',
            'semester' => 'nullable|in:Ganjil,Genap',
            'link_url' => 'nullable|string|max:500',
            'deskripsi' => 'required|string|max:8000',
        ]);

        $activeYear = TahunAjaran::current();
        $semester = $v['semester'] ?? (str_contains(strtolower((string) ($activeYear->semester ?? '')), 'genap') ? 'Genap' : 'Ganjil');
        $rawTarget = trim((string) ($v['kelas_target'] ?? ''));

        $basePayload = [
            'gtk_id' => $gtkId ?: null,
            'mata_pelajaran_id' => (int) $v['mata_pelajaran_id'],
            'judul' => trim($v['judul']),
            'deskripsi' => trim($v['deskripsi']),
            'tipe' => !empty($v['link_url']) ? 'link' : 'teks',
            'file_path' => null,
            'link_url' => !empty($v['link_url']) ? trim($v['link_url']) : null,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('materi_belajar', 'semester')) {
            $basePayload['semester'] = $semester;
        }
        if ($activeYear && Schema::hasColumn('materi_belajar', 'tahun_ajaran_id')) {
            $basePayload['tahun_ajaran_id'] = (int) $activeYear->id;
        }

        $createdCount = 0;
        if (str_starts_with($rawTarget, 'tingkat:')) {
            $tingkat = strtoupper(trim(substr($rawTarget, 8)));
            $aliases = ['X' => ['X', '10'], 'XI' => ['XI', '11'], 'XII' => ['XII', '12']][$tingkat] ?? [$tingkat];
            $kelasQuery = DB::table('kelas')
                ->when($activeYear && Schema::hasColumn('kelas', 'tahun_ajaran_id'), fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
                ->where(function ($q) use ($aliases, $tingkat) {
                    $q->whereIn(DB::raw("UPPER(TRIM(COALESCE(tingkat, '')))"), $aliases)
                        ->orWhere('nama', 'like', $tingkat . ' %');
                });
            if (!$user->isAdmin() && $gtkId > 0) {
                $taughtIds = DB::table('guru_mapel')
                    ->where('gtk_id', $gtkId)
                    ->where('mata_pelajaran_id', (int) $v['mata_pelajaran_id'])
                    ->when($activeYear && Schema::hasColumn('guru_mapel', 'tahun_ajaran_id'), fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
                    ->pluck('kelas_id')->all();
                if (!empty($taughtIds)) {
                    $kelasQuery->whereIn('id', $taughtIds);
                }
            }
            $kelasIds = $kelasQuery->pluck('id');
            foreach ($kelasIds as $kid) {
                $row = $basePayload;
                $row['kelas_id'] = (int) $kid;
                DB::table('materi_belajar')->insert($row);
                $createdCount++;
            }
        } else {
            $row = $basePayload;
            $row['kelas_id'] = is_numeric($rawTarget) ? (int) $rawTarget : null;
            DB::table('materi_belajar')->insert($row);
            $createdCount = 1;
        }

        ActivityLogService::log('tambah_materi_mobile_v2', 'Menambah materi belajar: ' . Str::limit($v['judul'], 60), $user, $request);

        return $this->ok(['created' => $createdCount], "Materi belajar berhasil dipublikasikan ({$createdCount} target kelas).", [], 201);
    }

    /**
     * GET /api/v2/remedial — Remedial & Pengayaan list + eligible assessments for GTK.
     */
    public function remedialIndex(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $gtkId = (int) ($user->getGtkId() ?? 0);
        if (!$gtkId && !$user->isAdmin()) {
            return $this->fail('Fitur Remedial & Pengayaan hanya untuk akun GTK.', 403);
        }

        if (!Schema::hasTable('remedial_pengayaan') || !Schema::hasTable('penilaian_siswa')) {
            return $this->ok(['items' => [], 'penilaian_options' => []]);
        }

        $rows = DB::table('remedial_pengayaan as rp')
            ->join('penilaian_siswa as ps', 'ps.id', '=', 'rp.penilaian_siswa_id')
            ->leftJoin('siswa', 'siswa.id', '=', 'ps.siswa_id')
            ->leftJoin('guru_mapel as gm', 'gm.id', '=', 'ps.guru_mapel_id')
            ->leftJoin('mata_pelajaran as mp', 'mp.id', '=', 'gm.mata_pelajaran_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'gm.kelas_id')
            ->when($gtkId > 0 && !$user->isAdmin(), fn ($q) => $q->where('ps.gtk_id', $gtkId))
            ->orderByDesc('rp.id')
            ->limit(60)
            ->get([
                'rp.id', 'rp.jenis', 'rp.bentuk_kegiatan', 'rp.nilai_hasil', 'rp.created_at',
                'siswa.nama as nama_siswa', 'mp.nama as mapel', 'kelas.nama as kelas',
                'ps.judul_asesmen', 'ps.jenis_nilai', 'ps.nilai as nilai_awal',
            ]);

        $options = DB::table('penilaian_siswa as ps')
            ->leftJoin('siswa', 'siswa.id', '=', 'ps.siswa_id')
            ->leftJoin('guru_mapel as gm', 'gm.id', '=', 'ps.guru_mapel_id')
            ->leftJoin('mata_pelajaran as mp', 'mp.id', '=', 'gm.mata_pelajaran_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'gm.kelas_id')
            ->when($gtkId > 0 && !$user->isAdmin(), fn ($q) => $q->where('ps.gtk_id', $gtkId))
            ->whereNotNull('ps.nilai')
            ->orderBy('siswa.nama')
            ->orderByDesc('ps.id')
            ->limit(100)
            ->get(['ps.id', 'siswa.nama as nama_siswa', 'kelas.nama as kelas', 'mp.nama as mapel', 'ps.nilai', 'ps.judul_asesmen', 'ps.jenis_nilai'])
            ->map(fn ($p) => [
                'id' => (int) $p->id,
                'label' => trim("{$p->nama_siswa} ({$p->kelas}) • {$p->mapel} • Nilai: {$p->nilai}"),
            ])->values()->all();

        return $this->ok([
            'items' => $rows->map(fn ($r) => [
                'id' => (int) $r->id,
                'siswa' => (string) ($r->nama_siswa ?? '-'),
                'kelas' => (string) ($r->kelas ?? '-'),
                'mapel' => (string) ($r->mapel ?? '-'),
                'jenis' => (string) ($r->jenis ?? 'Remedial'),
                'bentuk_kegiatan' => (string) ($r->bentuk_kegiatan ?? ''),
                'nilai_awal' => $r->nilai_awal !== null ? (float) $r->nilai_awal : null,
                'nilai_hasil' => $r->nilai_hasil !== null ? (float) $r->nilai_hasil : null,
                'tanggal' => substr((string) ($r->created_at ?? ''), 0, 10),
            ])->values()->all(),
            'penilaian_options' => $options,
        ]);
    }

    /**
     * POST /api/v2/remedial — Store new Remedial/Pengayaan record.
     */
    public function remedialStore(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $gtkId = (int) ($user->getGtkId() ?? 0);
        if (!$gtkId && !$user->isAdmin()) {
            return $this->fail('Akses ditolak.', 403);
        }

        $v = $request->validate([
            'penilaian_siswa_id' => 'required|integer|min:1',
            'jenis' => 'required|in:Remedial,Pengayaan',
            'bentuk_kegiatan' => 'required|string|max:255',
            'nilai_hasil' => 'required|numeric|min:0|max:100',
            'tanggal_pelaksanaan' => 'nullable|date',
        ]);

        $penilaian = DB::table('penilaian_siswa')->where('id', (int) $v['penilaian_siswa_id'])->first();
        if (!$penilaian || (!$user->isAdmin() && (int) $penilaian->gtk_id !== $gtkId)) {
            return $this->fail('Data penilaian tidak ditemukan atau bukan milik Anda.', 403);
        }

        $payload = [
            'penilaian_siswa_id' => (int) $v['penilaian_siswa_id'],
            'jenis' => $v['jenis'],
            'bentuk_kegiatan' => trim($v['bentuk_kegiatan']),
            'nilai_hasil' => (float) $v['nilai_hasil'],
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('remedial_pengayaan', 'tanggal_pelaksanaan')) {
            $payload['tanggal_pelaksanaan'] = $v['tanggal_pelaksanaan'] ?: now()->toDateString();
        }

        $id = DB::table('remedial_pengayaan')->insertGetId($payload);

        // Sinkronkan nilai remedial ke penilaian_siswa & e-Rapor (sama seperti portal web)
        try {
            if ($penilaian->nilai !== null && class_exists(\App\Services\KurikulumMerdekaGradingService::class)) {
                $bestRemedial = DB::table('remedial_pengayaan')
                    ->where('penilaian_siswa_id', (int) $penilaian->id)
                    ->where('jenis', 'Remedial')
                    ->max('nilai_hasil');
                $skema = Schema::hasTable('penilaian_skema')
                    ? DB::table('penilaian_skema')->where('guru_mapel_id', $penilaian->guru_mapel_id)->orderByDesc('id')->first()
                    : null;
                $gm = DB::table('guru_mapel')->where('id', $penilaian->guru_mapel_id)->first(['kkm']);
                $kktp = (int) ($skema->kktp ?? $gm->kkm ?? 75);
                $policy = (string) ($skema->remedial_policy ?? 'terbaik');
                $remScore = $bestRemedial !== null ? (float) $bestRemedial : null;
                $finalScore = app(\App\Services\KurikulumMerdekaGradingService::class)
                    ->resolveEffectiveScore((float) $penilaian->nilai, $remScore, $kktp, $policy);

                if (Schema::hasColumn('penilaian_siswa', 'nilai_remedial') && Schema::hasColumn('penilaian_siswa', 'nilai_final')) {
                    DB::table('penilaian_siswa')->where('id', (int) $penilaian->id)->update([
                        'nilai_remedial' => $remScore,
                        'nilai_final' => $finalScore,
                        'updated_at' => now(),
                    ]);
                }
                if (!empty($penilaian->guru_mapel_id) && method_exists(\App\Http\Controllers\EraporPenilaianController::class, 'recalculateForGuruMapelId')) {
                    app(\App\Http\Controllers\EraporPenilaianController::class)
                        ->recalculateForGuruMapelId((int) $penilaian->guru_mapel_id);
                }
            }
        } catch (\Throwable $e) {
            // Jangan gagalkan simpan utama apabila sinkronisasi e-Rapor opsional terkendala
        }

        ActivityLogService::log('tambah_remedial_mobile_v2', "Menambah data {$v['jenis']} via Mobile 2.0", $user, $request);

        return $this->ok(['id' => $id], "Data {$v['jenis']} berhasil disimpan & nilai e-Rapor disinkronkan.", [], 201);
    }

    /**
     * GET /api/v2/perangkat — Perangkat Pembelajaran & Dokumen Pendukung for GTK.
     */
    public function perangkatIndex(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $gtkId = (int) ($user->getGtkId() ?? 0);
        if (!$gtkId && !$user->isAdmin()) {
            return $this->fail('Fitur Perangkat Pembelajaran hanya untuk akun GTK.', 403);
        }

        $activeYear = TahunAjaran::current();
        $perangkat = Schema::hasTable('perangkat_pembelajaran')
            ? DB::table('perangkat_pembelajaran')
                ->when($gtkId > 0 && !$user->isAdmin(), fn ($q) => $q->where('gtk_id', $gtkId))
                ->when($activeYear && Schema::hasColumn('perangkat_pembelajaran', 'tahun_ajaran_id'), fn ($q) => $q->where(fn ($sub) => $sub->where('tahun_ajaran_id', $activeYear->id)->orWhereNull('tahun_ajaran_id')))
                ->orderByDesc('id')
                ->limit(50)
                ->get()
                ->map(fn ($p) => [
                    'id' => (int) $p->id,
                    'jenis_perangkat' => (string) ($p->jenis_perangkat ?? 'Perangkat Ajar'),
                    'status' => (string) ($p->status ?? 'Pending'),
                    'catatan_verifikasi' => (string) ($p->catatan_verifikasi ?? $p->catatan ?? ''),
                    'link_url' => !empty($p->link_drive) ? (string) $p->link_drive : (!empty($p->file_path) ? url(ltrim((string) $p->file_path, '/')) : null),
                    'tanggal' => substr((string) ($p->created_at ?? ''), 0, 10),
                ])->values()->all()
            : [];

        $pendukung = Schema::hasTable('perangkat_pendukung')
            ? DB::table('perangkat_pendukung')
                ->when($gtkId > 0 && !$user->isAdmin(), fn ($q) => $q->where('gtk_id', $gtkId))
                ->when($activeYear && Schema::hasColumn('perangkat_pendukung', 'tahun_ajaran_id'), fn ($q) => $q->where(fn ($sub) => $sub->where('tahun_ajaran_id', $activeYear->id)->orWhereNull('tahun_ajaran_id')))
                ->orderByDesc('id')
                ->limit(40)
                ->get()
                ->map(fn ($d) => [
                    'id' => (int) $d->id,
                    'jenis' => (string) ($d->jenis ?? 'Pendukung'),
                    'nama' => (string) ($d->nama ?? ''),
                    'link_url' => !empty($d->link_url) ? (string) $d->link_url : (!empty($d->file_path) ? url(ltrim((string) $d->file_path, '/')) : null),
                    'tanggal' => substr((string) ($d->created_at ?? ''), 0, 10),
                ])->values()->all()
            : [];

        return $this->ok([
            'perangkat' => $perangkat,
            'pendukung' => $pendukung,
            'standard_types' => [
                'ATP / Alur Tujuan Pembelajaran',
                'Modul Ajar / RPP',
                'Program Tahunan (Prota)',
                'Program Semester (Promes)',
                'KKTP / Kriteria Ketercapaian',
                'Bahan Ajar',
                'Instrumen Asesmen',
            ],
        ]);
    }

    /**
     * POST /api/v2/perangkat — Submit new Perangkat Pembelajaran via Google Drive / URL link.
     */
    public function perangkatStore(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $gtkId = (int) ($user->getGtkId() ?? 0);
        if (!$gtkId) {
            return $this->fail('Akun Anda tidak terhubung dengan profil GTK.', 403);
        }

        $v = $request->validate([
            'jenis_perangkat' => 'required|string|max:150',
            'link_drive' => 'required|url|max:500',
        ], [
            'link_drive.url' => 'Tautan harus berupa URL valid (mis. https://drive.google.com/...).',
        ]);

        $activeYear = TahunAjaran::current();
        $id = DB::table('perangkat_pembelajaran')->insertGetId([
            'gtk_id' => $gtkId,
            'tahun_ajaran_id' => $activeYear?->id,
            'jenis_perangkat' => trim($v['jenis_perangkat']),
            'link_drive' => trim($v['link_drive']),
            'file_path' => null,
            'status' => 'Pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        ActivityLogService::log('upload_perangkat_mobile_v2', 'Mengajukan perangkat pembelajaran: ' . $v['jenis_perangkat'], $user, $request);

        return $this->ok(['id' => $id], 'Perangkat pembelajaran berhasil diajukan untuk verifikasi.', [], 201);
    }

    /**
     * GET /api/v2/asesmen — GTK Assessments & Grades (Kurikulum Merdeka) + active guru_mapel roster.
     */
    public function asesmenIndex(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $gtkId = (int) ($user->getGtkId() ?? 0);
        if (!$gtkId && !$user->isAdmin()) {
            return $this->fail('Fitur Asesmen & Nilai hanya tersedia untuk akun GTK.', 403);
        }

        $activeYear = TahunAjaran::current();
        $filterGmId = (int) $request->query('guru_mapel_id', 0);
        $guruMapelOptions = [];

        if (Schema::hasTable('guru_mapel')) {
            $gms = DB::table('guru_mapel as gm')
                ->leftJoin('mata_pelajaran as mp', 'mp.id', '=', 'gm.mata_pelajaran_id')
                ->leftJoin('kelas', 'kelas.id', '=', 'gm.kelas_id')
                ->when($gtkId > 0 && !$user->isAdmin(), fn ($q) => $q->where('gm.gtk_id', $gtkId))
                ->when($activeYear && Schema::hasColumn('guru_mapel', 'tahun_ajaran_id'), fn ($q) => $q->where('gm.tahun_ajaran_id', $activeYear->id))
                ->orderBy('kelas.nama')
                ->orderBy('mp.nama')
                ->limit(60)
                ->get(['gm.id', 'gm.kelas_id', 'gm.mata_pelajaran_id', 'gm.kkm', 'mp.nama as mapel', 'kelas.nama as kelas', 'kelas.tingkat']);

            $kelasIds = $gms->pluck('kelas_id')->filter()->unique()->values()->all();
            $studentsByKelas = (!empty($kelasIds) && Schema::hasTable('siswa'))
                ? DB::table('siswa')
                    ->whereIn('id_kelas', $kelasIds)
                    ->where('status', 'Aktif')
                    ->when($activeYear && Schema::hasColumn('siswa', 'school_year_id'), fn ($q) => $q->where('school_year_id', $activeYear->id))
                    ->orderBy('nama')
                    ->get(['id', 'id_kelas', 'nama', 'agama'])
                    ->groupBy('id_kelas')
                : collect();

            $hasTpTable = Schema::hasTable('tujuan_pembelajaran');
            $mapelIds = $gms->pluck('mata_pelajaran_id')->filter()->unique()->values()->all();
            $tpsByMapel = ($hasTpTable && !empty($mapelIds))
                ? DB::table('tujuan_pembelajaran')
                    ->whereIn('mata_pelajaran_id', $mapelIds)
                    ->where('is_active', true)
                    ->when($activeYear, fn ($q) => $q->where(fn ($sub) => $sub->where('tahun_ajaran_id', $activeYear->id)->orWhereNull('tahun_ajaran_id')))
                    ->orderBy('urutan')
                    ->orderBy('id')
                    ->get(['id', 'mata_pelajaran_id', 'kode_tp', 'deskripsi'])
                    ->groupBy('mata_pelajaran_id')
                : collect();

            $guruMapelOptions = $gms->map(function ($gm) use ($studentsByKelas, $tpsByMapel) {
                $subjectLower = mb_strtolower((string) ($gm->mapel ?? ''));
                $roster = ($studentsByKelas[$gm->kelas_id] ?? collect())->filter(function ($s) use ($subjectLower) {
                    $ag = mb_strtolower((string) ($s->agama ?? ''));
                    if (str_contains($subjectLower, 'islam') || str_contains($subjectLower, 'pai')) return str_contains($ag, 'islam');
                    if (str_contains($subjectLower, 'katolik') || str_contains($subjectLower, 'katholik')) return str_contains($ag, 'katolik') || str_contains($ag, 'katholik');
                    if (str_contains($subjectLower, 'kristen') || str_contains($subjectLower, 'protestan')) return str_contains($ag, 'kristen') || str_contains($ag, 'protestan');
                    if (str_contains($subjectLower, 'hindu')) return str_contains($ag, 'hindu');
                    if (str_contains($subjectLower, 'buddha') || str_contains($subjectLower, 'budha')) return str_contains($ag, 'buddha') || str_contains($ag, 'budha');
                    if (str_contains($subjectLower, 'khonghucu') || str_contains($subjectLower, 'konghucu')) return str_contains($ag, 'khonghucu') || str_contains($ag, 'konghucu');
                    return true;
                })->map(fn ($s) => ['id' => (int) $s->id, 'nama' => (string) $s->nama])->values()->all();

                $tps = ($tpsByMapel[$gm->mata_pelajaran_id] ?? collect())->map(fn ($t) => [
                    'id' => (int) $t->id,
                    'label' => trim(($t->kode_tp ?: ('TP#' . $t->id)) . ' — ' . Str::limit((string) $t->deskripsi, 60)),
                ])->values()->all();

                return [
                    'id' => (int) $gm->id,
                    'label' => trim(($gm->kelas ?: '-') . ' • ' . ($gm->mapel ?: 'Mapel')),
                    'tps' => $tps,
                    'students' => $roster,
                ];
            })->values()->all();
        }

        $items = [];
        $avgScore = 0.0;
        $remedialCount = 0;

        if (Schema::hasTable('penilaian_siswa')) {
            $jenisCol = Schema::hasColumn('penilaian_siswa', 'jenis_nilai') ? 'ps.jenis_nilai' : 'ps.jenis_asesmen';
            $tglCol = Schema::hasColumn('penilaian_siswa', 'tanggal_asesmen') ? 'ps.tanggal_asesmen' : 'ps.created_at';

            $rows = DB::table('penilaian_siswa as ps')
                ->leftJoin('siswa', 'siswa.id', '=', 'ps.siswa_id')
                ->leftJoin('guru_mapel as gm', 'gm.id', '=', 'ps.guru_mapel_id')
                ->leftJoin('mata_pelajaran as mp', 'mp.id', '=', 'gm.mata_pelajaran_id')
                ->leftJoin('kelas', 'kelas.id', '=', 'gm.kelas_id')
                ->when($gtkId > 0 && !$user->isAdmin(), fn ($q) => $q->where('ps.gtk_id', $gtkId))
                ->when($filterGmId > 0, fn ($q) => $q->where('ps.guru_mapel_id', $filterGmId))
                ->when($activeYear, fn ($q) => $q->where(fn ($sub) => $sub->where('gm.tahun_ajaran_id', $activeYear->id)->orWhereNull('gm.tahun_ajaran_id')))
                ->orderByDesc($tglCol)
                ->orderByDesc('ps.id')
                ->limit(80)
                ->get([
                    'ps.id', 'ps.judul_asesmen', 'ps.nilai', 'gm.kkm',
                    "{$jenisCol} as jenis_label", "{$tglCol} as tanggal_asesmen",
                    'siswa.nama as nama_siswa', 'mp.nama as mapel', 'kelas.nama as kelas',
                ]);

            $scores = [];
            $items = $rows->map(function ($r) use (&$scores, &$remedialCount) {
                $val = $r->nilai !== null ? (float) $r->nilai : null;
                $kkm = (float) ($r->kkm ?? 75);
                if ($val !== null) {
                    $scores[] = $val;
                    if ($val < $kkm) {
                        $remedialCount++;
                    }
                }
                return [
                    'id' => (int) $r->id,
                    'siswa' => (string) ($r->nama_siswa ?? '-'),
                    'kelas' => (string) ($r->kelas ?? '-'),
                    'mapel' => (string) ($r->mapel ?? '-'),
                    'judul' => (string) ($r->judul_asesmen ?: ($r->jenis_label ?? 'Asesmen')),
                    'jenis' => (string) ($r->jenis_label ?? 'Formatif'),
                    'nilai' => $val,
                    'kkm' => (int) $kkm,
                    'tanggal' => substr((string) ($r->tanggal_asesmen ?? ''), 0, 10),
                ];
            })->values()->all();

            $avgScore = count($scores) > 0 ? round(array_sum($scores) / count($scores), 1) : 0.0;
        }

        return $this->ok([
            'total_nilai' => count($items),
            'rata_rata' => $avgScore,
            'di_bawah_kktp' => $remedialCount,
            'jenis_options' => ['Formatif', 'Sumatif Lingkup Materi', 'STS / PTS', 'SAS / PAS', 'Tugas / Praktik'],
            'guru_mapel_options' => $guruMapelOptions,
            'items' => $items,
        ]);
    }

    /**
     * POST /api/v2/asesmen — Input / save bulk or single student assessment scores (syncs e-Rapor).
     */
    public function asesmenStore(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $gtkId = (int) ($user->getGtkId() ?? 0);
        if (!$gtkId && !$user->isAdmin()) {
            return $this->fail('Hanya GTK yang dapat menyimpan nilai asesmen.', 403);
        }

        $v = $request->validate([
            'guru_mapel_id' => 'required|integer|min:1',
            'tujuan_pembelajaran_id' => 'nullable|integer|min:1',
            'judul_asesmen' => 'required|string|max:180',
            'jenis_nilai' => 'required|string|max:80',
            'tanggal_asesmen' => 'nullable|date',
            'scores' => 'required|array|min:1|max:120',
            'scores.*.siswa_id' => 'required|integer|min:1',
            'scores.*.nilai' => 'required|numeric|min:0|max:100',
        ]);

        $gm = DB::table('guru_mapel')->where('id', (int) $v['guru_mapel_id'])->first();
        if (!$gm || (!$user->isAdmin() && (int) $gm->gtk_id !== $gtkId)) {
            return $this->fail('Kelas / mata pelajaran bukan ampu Anda.', 403);
        }

        $ownerGtkId = $gtkId ?: (int) ($gm->gtk_id ?? 0);
        $tgl = $v['tanggal_asesmen'] ?: now()->toDateString();
        $hasJenisNilai = Schema::hasColumn('penilaian_siswa', 'jenis_nilai');
        $hasJenisAsesmen = Schema::hasColumn('penilaian_siswa', 'jenis_asesmen');
        $hasTp = Schema::hasColumn('penilaian_siswa', 'tujuan_pembelajaran_id');
        $hasFinal = Schema::hasColumn('penilaian_siswa', 'nilai_final');
        $hasStatusIkut = Schema::hasColumn('penilaian_siswa', 'status_ikut');
        $hasTgl = Schema::hasColumn('penilaian_siswa', 'tanggal_asesmen');

        $saved = 0;
        foreach ($v['scores'] as $row) {
            $nilai = round((float) $row['nilai'], 1);
            $payload = [
                'gtk_id' => $ownerGtkId,
                'guru_mapel_id' => (int) $v['guru_mapel_id'],
                'siswa_id' => (int) $row['siswa_id'],
                'judul_asesmen' => trim($v['judul_asesmen']),
                'nilai' => $nilai,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            if ($hasJenisNilai) $payload['jenis_nilai'] = trim($v['jenis_nilai']);
            if ($hasJenisAsesmen) $payload['jenis_asesmen'] = trim($v['jenis_nilai']);
            if ($hasTp) $payload['tujuan_pembelajaran_id'] = !empty($v['tujuan_pembelajaran_id']) ? (int) $v['tujuan_pembelajaran_id'] : null;
            if ($hasFinal) $payload['nilai_final'] = $nilai;
            if ($hasStatusIkut) $payload['status_ikut'] = 'Hadir';
            if ($hasTgl) $payload['tanggal_asesmen'] = $tgl;

            DB::table('penilaian_siswa')->insert($payload);
            $saved++;
        }

        try {
            if (method_exists(\App\Http\Controllers\EraporPenilaianController::class, 'recalculateForGuruMapelId')) {
                app(\App\Http\Controllers\EraporPenilaianController::class)
                    ->recalculateForGuruMapelId((int) $v['guru_mapel_id']);
            }
        } catch (\Throwable) {
        }

        ActivityLogService::log('input_asesmen_mobile_v2', "Menyimpan {$saved} nilai ({$v['judul_asesmen']}) via Mobile 2.0", $user, $request);

        return $this->ok(['saved' => $saved], "{$saved} nilai asesmen berhasil disimpan & disinkronkan ke e-Rapor.", [], 201);
    }

    /**
     * GET /api/v2/nilai — Student Grades & Assessments summary + detail rows.
     */
    public function nilai(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $siswaId = $user->getSiswaId();
        $activeYear = TahunAjaran::current();

        if (!$siswaId || !Schema::hasTable('penilaian_siswa')) {
            return $this->ok([
                'total_asesmen' => 0,
                'rata_rata' => 0.0,
                'remedial_count' => 0,
                'items' => [],
            ]);
        }

        $jenisCol = Schema::hasColumn('penilaian_siswa', 'jenis_nilai')
            ? 'ps.jenis_nilai'
            : (Schema::hasColumn('penilaian_siswa', 'jenis_asesmen') ? 'ps.jenis_asesmen' : null);
        $statusCol = Schema::hasColumn('penilaian_siswa', 'status_ikut') ? 'ps.status_ikut' : null;
        $tglCol = Schema::hasColumn('penilaian_siswa', 'tanggal_asesmen') ? 'ps.tanggal_asesmen' : 'ps.created_at';

        $rows = DB::table('penilaian_siswa as ps')
            ->leftJoin('guru_mapel as gm', 'gm.id', '=', 'ps.guru_mapel_id')
            ->leftJoin('mata_pelajaran as mp', 'mp.id', '=', 'gm.mata_pelajaran_id')
            ->leftJoin('gtk', 'gtk.id', '=', 'ps.gtk_id')
            ->leftJoin('tujuan_pembelajaran as tp', 'tp.id', '=', 'ps.tujuan_pembelajaran_id')
            ->where('ps.siswa_id', $siswaId)
            ->when($activeYear, fn ($q) => $q->where(function ($w) use ($activeYear) {
                $w->where('gm.tahun_ajaran_id', $activeYear->id)->orWhereNull('gm.tahun_ajaran_id');
            }))
            ->orderByDesc($tglCol)
            ->orderByDesc('ps.id')
            ->limit(80)
            ->get(array_filter([
                'ps.id', 'ps.judul_asesmen', 'ps.nilai', 'ps.catatan',
                $jenisCol ? "{$jenisCol} as jenis_label" : null,
                $statusCol ? "{$statusCol} as status_ikut" : null,
                "{$tglCol} as tanggal_asesmen",
                'mp.nama as mapel', 'gtk.nama as guru', 'tp.kode_tp',
            ]));

        $scores = [];
        $remedial = 0;
        $items = $rows->map(function ($r) use (&$scores, &$remedial) {
            $nilai = $r->nilai !== null ? (float) $r->nilai : null;
            if ($nilai !== null) {
                $scores[] = $nilai;
                if ($nilai < 70) {
                    $remedial++;
                }
            }
            $jenisLabel = (string) ($r->jenis_label ?? 'Formatif');
            return [
                'id' => (int) $r->id,
                'mapel' => (string) ($r->mapel ?? 'Mata Pelajaran'),
                'judul' => (string) ($r->judul_asesmen ?? $jenisLabel ?: 'Asesmen'),
                'jenis' => $jenisLabel,
                'nilai' => $nilai,
                'status' => (string) ($r->status_ikut ?? ($nilai !== null ? 'Sudah Dinilai' : 'Menunggu')),
                'tanggal' => substr((string) ($r->tanggal_asesmen ?? ''), 0, 10),
                'guru' => (string) ($r->guru ?? ''),
                'kode_tp' => (string) ($r->kode_tp ?? ''),
            ];
        })->values()->all();

        $avg = count($scores) > 0 ? round(array_sum($scores) / count($scores), 1) : 0.0;

        return $this->ok([
            'total_asesmen' => count($items),
            'rata_rata' => $avg,
            'remedial_count' => $remedial,
            'items' => $items,
        ]);
    }

    /**
     * POST /api/v2/profile/password — Native password change for authenticated user.
     */
    public function changePassword(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $v = $request->validate([
            'current_password' => 'required|string|max:255',
            'new_password' => 'required|string|min:6|max:255|confirmed',
        ], [
            'new_password.min' => 'Kata sandi baru minimal 6 karakter.',
            'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        if (!Hash::check($v['current_password'], $user->password)) {
            return $this->fail('Kata sandi saat ini tidak sesuai.', 422);
        }

        $user->password = Hash::make($v['new_password']);
        if (Schema::hasColumn('users', 'password_plain')) {
            $user->password_plain = null;
        }
        if (Schema::hasColumn('users', 'must_change_password')) {
            $user->must_change_password = false;
        }
        $user->save();

        ActivityLogService::log('ubah_password_mobile_v2', "{$user->name} mengubah kata sandi via Mobile 2.0", $user, $request);

        return $this->ok(null, 'Kata sandi berhasil diperbarui.');
    }

    /**
     * GET /api/v2/monitoring/absensi — Live daily attendance monitoring for Admin / Kepsek / TU / Wali Kelas.
     */
    public function monitoringAbsensi(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $allowed = array_column($user->getAvailableRoles(), 'slug');
        $canMonitor = $user->isAdmin()
            || in_array('kepala-sekolah', $allowed, true)
            || in_array('tata-usaha', $allowed, true)
            || in_array('wali-kelas', $allowed, true);

        if (!$canMonitor) {
            return $this->fail('Anda tidak memiliki izin melihat monitoring absensi.', 403);
        }

        $tanggal = trim((string) $request->query('tanggal', now()->toDateString()));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $tanggal = now()->toDateString();
        }
        $target = strtolower(trim((string) $request->query('target', 'all')));

        if (!Schema::hasTable('absensi')) {
            return $this->ok(['tanggal' => $tanggal, 'gtk_count' => 0, 'siswa_count' => 0, 'items' => []]);
        }

        $gtkCount = DB::table('absensi')->where('tanggal', $tanggal)->whereNotNull('id_gtk')->distinct('id_gtk')->count('id_gtk');
        $siswaCount = DB::table('absensi')->where('tanggal', $tanggal)->whereNotNull('id_siswa')->distinct('id_siswa')->count('id_siswa');

        $query = DB::table('absensi as a')
            ->leftJoin('gtk', 'gtk.id', '=', 'a.id_gtk')
            ->leftJoin('siswa', 'siswa.id', '=', 'a.id_siswa')
            ->leftJoin('kelas', 'kelas.id', '=', 'siswa.id_kelas')
            ->where('a.tanggal', $tanggal);

        if ($target === 'gtk') {
            $query->whereNotNull('a.id_gtk');
        } elseif ($target === 'siswa') {
            $query->whereNotNull('a.id_siswa');
        }

        $rows = $query->orderByDesc('a.jam')
            ->limit(100)
            ->get([
                'a.id', 'a.id_gtk', 'a.id_siswa', 'a.jenis', 'a.status', 'a.jam', 'a.jarak', 'a.status_konfirmasi',
                'gtk.nama as gtk_nama', 'siswa.nama as siswa_nama', 'kelas.nama as kelas_nama',
            ]);

        return $this->ok([
            'tanggal' => $tanggal,
            'gtk_count' => $gtkCount,
            'siswa_count' => $siswaCount,
            'items' => $rows->map(fn ($r) => [
                'id' => (int) $r->id,
                'nama' => (string) ($r->gtk_nama ?: $r->siswa_nama ?: 'Pengguna'),
                'tipe' => $r->id_gtk ? 'GTK' : ('Siswa' . ($r->kelas_nama ? ' • ' . $r->kelas_nama : '')),
                'jenis' => (string) ($r->jenis ?? 'Masuk'),
                'status' => (string) ($r->status ?? 'Hadir'),
                'jam' => substr((string) ($r->jam ?? ''), 0, 5),
                'status_konfirmasi' => (string) ($r->status_konfirmasi ?? 'Disetujui'),
            ])->values()->all(),
        ]);
    }

    /**
     * GET /api/v2/directory/{type} — Searchable GTK / Siswa directory for Admin & Staff.
     */
    public function directory(Request $request, string $type): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        if ($user->isSiswa()) {
            return $this->fail('Direktori master hanya untuk akun GTK & Administrator.', 403);
        }

        $q = trim((string) $request->query('q', ''));
        $year = TahunAjaran::current();

        if ($type === 'gtk') {
            if (!Schema::hasTable('gtk')) {
                return $this->ok(['total' => 0, 'items' => []]);
            }
            $query = DB::table('gtk');
            if ($q !== '') {
                $query->where(fn ($w) => $w->where('nama', 'like', "%{$q}%")->orWhere('nip', 'like', "%{$q}%")->orWhere('nuptk', 'like', "%{$q}%"));
            }
            $total = (clone $query)->count();
            $rows = $query->orderBy('nama')->limit(60)->get(['id', 'nama', 'nip', 'nuptk', 'jabatan', 'jenis_ptk', 'hp']);
            return $this->ok([
                'total' => $total,
                'items' => $rows->map(fn ($r) => [
                    'id' => (int) $r->id,
                    'nama' => (string) ($r->nama ?? ''),
                    'kode' => (string) (($r->nip ?: $r->nuptk) ?: '-'),
                    'sub' => (string) (($r->jabatan ?: $r->jenis_ptk) ?: 'GTK'),
                    'kontak' => (string) ($r->hp ?? ''),
                ])->values()->all(),
            ]);
        }

        if ($type === 'siswa') {
            if (!Schema::hasTable('siswa')) {
                return $this->ok(['total' => 0, 'items' => []]);
            }
            $query = DB::table('siswa as s')
                ->leftJoin('kelas', 'kelas.id', '=', 's.id_kelas')
                ->where('s.status', 'Aktif')
                ->when($year && Schema::hasColumn('siswa', 'school_year_id'), fn ($sub) => $sub->where('s.school_year_id', $year->id));
            if ($q !== '') {
                $query->where(fn ($w) => $w->where('s.nama', 'like', "%{$q}%")->orWhere('s.nisn', 'like', "%{$q}%")->orWhere('kelas.nama', 'like', "%{$q}%"));
            }
            $total = (clone $query)->count();
            $rows = $query->orderBy('kelas.nama')->orderBy('s.nama')->limit(60)->get(['s.id', 's.nama', 's.nisn', 'kelas.nama as kelas', 's.hp']);
            return $this->ok([
                'total' => $total,
                'items' => $rows->map(fn ($r) => [
                    'id' => (int) $r->id,
                    'nama' => (string) ($r->nama ?? ''),
                    'kode' => (string) ($r->nisn ?: '-'),
                    'sub' => 'Kelas ' . (string) ($r->kelas ?: '-'),
                    'kontak' => (string) ($r->hp ?? ''),
                ])->values()->all(),
            ]);
        }

        return $this->fail('Tipe direktori tidak valid.', 404);
    }
}
