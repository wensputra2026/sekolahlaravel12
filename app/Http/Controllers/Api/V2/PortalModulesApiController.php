<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Api\V2\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Native Mobile 2.0 endpoints for daily academic, profile, activity, article reader,
 * and administrative monitoring screens — eliminating unnecessary WebView fallbacks.
 */
class PortalModulesApiController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/v2/activity — Strictly self-scoped activity log for the authenticated user.
     */
    public function activity(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $category = strtolower(trim((string) $request->query('category', '')));
        $q = trim((string) $request->query('q', ''));

        if (!Schema::hasTable('activity_logs')) {
            return $this->ok([
                'total' => 0,
                'today' => 0,
                'items' => [],
            ]);
        }

        $base = DB::table('activity_logs')->where('user_id', (int) $user->id);
        $total = (clone $base)->count();
        $today = (clone $base)->whereDate('created_at', now()->toDateString())->count();

        $query = clone $base;
        if ($category === 'auth') {
            $query->whereIn('action', ['login', 'logout', 'ganti_peran_api']);
        } elseif ($category === 'absensi') {
            $query->where('action', 'like', '%absensi%');
        } elseif ($category === 'pembelajaran') {
            $query->where(function ($sub) {
                $sub->where('action', 'like', '%jurnal%')
                    ->orWhere('action', 'like', '%materi%')
                    ->orWhere('action', 'like', '%jadwal%')
                    ->orWhere('action', 'like', '%nilai%')
                    ->orWhere('action', 'like', '%guru_wali%')
                    ->orWhere('action', 'like', '%bimbingan%');
            });
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('action', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%");
            });
        }

        $rows = $query->orderByDesc('id')->limit(60)->get(['id', 'action', 'description', 'ip_address', 'created_at']);

        return $this->ok([
            'total' => $total,
            'today' => $today,
            'items' => $rows->map(fn ($r) => [
                'id' => (int) $r->id,
                'action' => (string) ($r->action ?? ''),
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

        $rawImg = trim((string) ($post->image ?? $post->thumbnail ?? $post->featured_image ?? ''));
        $imageUrl = null;
        if ($rawImg !== '') {
            $imageUrl = (str_starts_with($rawImg, 'http://') || str_starts_with($rawImg, 'https://'))
                ? $rawImg
                : url(ltrim($rawImg, '/'));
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
            'image_url' => $imageUrl,
            'content_text' => $plain,
            'url' => $webUrl,
        ]);
    }

    /**
     * GET /api/v2/jurnal — GTK teaching & daily journals + active guru_mapel options.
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

            if ($gtkId > 0 && !$user->isAdmin()) {
                $q->where('jm.gtk_id', $gtkId);
            }

            $rows = $q->orderByDesc('jm.tanggal')
                ->orderByDesc('jm.id')
                ->limit(40)
                ->get([
                    'jm.id', 'jm.tanggal', 'jm.jam_mulai', 'jm.jam_selesai',
                    'jm.tempat_kegiatan', 'jm.materi', 'jm.metode', 'jm.catatan',
                    'mp.nama as nama_mapel', 'kelas.nama as nama_kelas', 'gtk.nama as nama_guru',
                ]);

            $items = $rows->map(fn ($r) => [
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
            ])->values()->all();
        }

        if ($gtkId > 0 && Schema::hasTable('guru_mapel')) {
            $guruMapelOptions = DB::table('guru_mapel as gm')
                ->leftJoin('mata_pelajaran as mp', 'mp.id', '=', 'gm.mata_pelajaran_id')
                ->leftJoin('kelas', 'kelas.id', '=', 'gm.kelas_id')
                ->where('gm.gtk_id', $gtkId)
                ->when($activeYear && Schema::hasColumn('guru_mapel', 'tahun_ajaran_id'), fn ($q) => $q->where('gm.tahun_ajaran_id', $activeYear->id))
                ->orderBy('kelas.nama')
                ->orderBy('mp.nama')
                ->get(['gm.id', 'mp.nama as mapel', 'kelas.nama as kelas'])
                ->map(fn ($gm) => [
                    'id' => (int) $gm->id,
                    'label' => trim(($gm->kelas ?: '-') . ' • ' . ($gm->mapel ?: 'Mapel')),
                ])->values()->all();
        }

        return $this->ok([
            'items' => $items,
            'guru_mapel_options' => $guruMapelOptions,
        ]);
    }

    /**
     * POST /api/v2/jurnal — Store new GTK teaching/daily journal natively.
     */
    public function jurnalStore(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $gtkId = (int) ($user->getGtkId() ?? 0);
        if (!$gtkId) {
            return $this->fail('Akun Anda tidak terhubung dengan profil GTK.', 403);
        }

        $v = $request->validate([
            'guru_mapel_id' => 'nullable|integer|min:1',
            'tanggal' => 'required|date',
            'jam_mulai' => 'nullable|string|max:20',
            'jam_selesai' => 'nullable|string|max:20',
            'tempat_kegiatan' => 'required|string|max:150',
            'materi' => 'required|string|max:4000',
            'metode' => 'nullable|string|max:150',
            'catatan' => 'nullable|string|max:2000',
        ]);

        $gmId = !empty($v['guru_mapel_id']) ? (int) $v['guru_mapel_id'] : null;
        if ($gmId !== null) {
            $ownsGm = DB::table('guru_mapel')->where('id', $gmId)->where('gtk_id', $gtkId)->exists();
            if (!$ownsGm) {
                return $this->fail('Kelas / mata pelajaran yang dipilih bukan ampu Anda.', 403);
            }
        }

        $id = DB::table('jurnal_mengajar')->insertGetId([
            'gtk_id' => $gtkId,
            'guru_mapel_id' => $gmId,
            'tanggal' => $v['tanggal'],
            'jam_mulai' => $v['jam_mulai'] ?? null,
            'jam_selesai' => $v['jam_selesai'] ?? null,
            'tempat_kegiatan' => trim($v['tempat_kegiatan']),
            'materi' => trim($v['materi']),
            'metode' => trim((string) ($v['metode'] ?? 'Diskusi & Penugasan')),
            'catatan' => !empty($v['catatan']) ? trim($v['catatan']) : null,
            'foto_kegiatan' => null,
            'kehadiran_json' => json_encode([]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        ActivityLogService::log('tambah_jurnal_mobile_v2', 'Menambah jurnal mengajar: ' . Str::limit($v['materi'], 60), $user, $request);

        return $this->ok(['id' => $id], 'Jurnal mengajar berhasil disimpan.', [], 201);
    }

    /**
     * GET /api/v2/materi — Learning Materials (LMS) for Siswa & GTK.
     */
    public function materi(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $q = trim((string) $request->query('q', ''));
        $activeYear = TahunAjaran::current();

        if (!Schema::hasTable('materi_belajar')) {
            return $this->ok(['items' => []]);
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

        return $this->ok([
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

        $rows = DB::table('penilaian_siswa as ps')
            ->leftJoin('guru_mapel as gm', 'gm.id', '=', 'ps.guru_mapel_id')
            ->leftJoin('mata_pelajaran as mp', 'mp.id', '=', 'gm.mata_pelajaran_id')
            ->leftJoin('gtk', 'gtk.id', '=', 'ps.gtk_id')
            ->leftJoin('tujuan_pembelajaran as tp', 'tp.id', '=', 'ps.tujuan_pembelajaran_id')
            ->where('ps.siswa_id', $siswaId)
            ->when($activeYear, fn ($q) => $q->where(function ($w) use ($activeYear) {
                $w->where('gm.tahun_ajaran_id', $activeYear->id)->orWhereNull('gm.tahun_ajaran_id');
            }))
            ->orderByDesc('ps.tanggal_asesmen')
            ->orderByDesc('ps.id')
            ->limit(80)
            ->get([
                'ps.id', 'ps.judul_asesmen', 'ps.jenis_asesmen', 'ps.nilai', 'ps.status_ikut',
                'ps.tanggal_asesmen', 'ps.catatan',
                'mp.nama as mapel', 'gtk.nama as guru', 'tp.kode_tp',
            ]);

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
            return [
                'id' => (int) $r->id,
                'mapel' => (string) ($r->mapel ?? 'Mata Pelajaran'),
                'judul' => (string) ($r->judul_asesmen ?? $r->jenis_asesmen ?? 'Asesmen'),
                'jenis' => (string) ($r->jenis_asesmen ?? 'Formatif'),
                'nilai' => $nilai,
                'status' => (string) ($r->status_ikut ?? ($nilai !== null ? 'Sudah Dinilai' : 'Menunggu')),
                'tanggal' => (string) ($r->tanggal_asesmen ?? ''),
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
