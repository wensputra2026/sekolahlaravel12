<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\BenlutuDataCenterSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class UserController extends Controller
{
    public function index(Request $request, string $group = 'admin')
    {
        $group = strtolower($group);
        $perPageRaw = (int) $request->get('per_page', 20);
        $perPage = in_array($perPageRaw, [10, 15, 20, 30, 60, 100], true) ? $perPageRaw : 20;

        $query = DB::table('users')
            ->leftJoin('gtk', 'gtk.id', '=', 'users.id_gtk')
            ->leftJoin('siswa', 'siswa.id', '=', 'users.id_siswa')
            ->leftJoin('kelas', 'kelas.id', '=', 'siswa.id_kelas')
            ->select(
                'users.*',
                'gtk.nama as gtk_nama',
                'gtk.nip as gtk_nip',
                'siswa.nama as siswa_nama',
                'siswa.nisn as siswa_nisn',
                'kelas.nama as nama_kelas'
            );

        if ($group === 'admin') {
            $query->whereRaw("LOWER(users.role) IN ('admin', 'superadmin', 'operator')");
        } elseif ($group === 'gtk') {
            $query->whereRaw("LOWER(users.role) = 'gtk'");
        } elseif ($group === 'siswa') {
            $query->whereRaw("LOWER(users.role) = 'siswa'");
        }

        if ($request->filled('keyword')) {
            $kw = trim((string) $request->keyword);
            $query->where(function ($q) use ($kw) {
                $q->where('users.name', 'like', "%{$kw}%")
                    ->orWhere('users.email', 'like', "%{$kw}%")
                    ->orWhere('gtk.nama', 'like', "%{$kw}%")
                    ->orWhere('siswa.nama', 'like', "%{$kw}%")
                    ->orWhere('siswa.nisn', 'like', "%{$kw}%")
                    ->orWhere('kelas.nama', 'like', "%{$kw}%");
            });
        }

        $users = $query->orderBy('users.name', 'asc')->paginate($perPage)->withQueryString();

        // Fetch assigned Tugas Tambahan for GTK users on current page
        $userTasks = [];
        $userTaskIds = [];
        $tugasTambahanList = collect();
        if ($group === 'gtk' && Schema::hasTable('gtk_tugas') && Schema::hasTable('tugas_tambahan')) {
            $tugasTambahanList = DB::table('tugas_tambahan')->orderBy('nama_tugas')->get();
            $gtkIds = $users->getCollection()->pluck('id_gtk')->filter()->unique()->all();
            if (!empty($gtkIds)) {
                $rows = DB::table('gtk_tugas')
                    ->join('tugas_tambahan', 'tugas_tambahan.id', '=', 'gtk_tugas.tugas_tambahan_id')
                    ->whereIn('gtk_tugas.gtk_id', $gtkIds)
                    ->select('gtk_tugas.gtk_id', 'tugas_tambahan.id as tugas_id', 'tugas_tambahan.nama_tugas')
                    ->get();
                foreach ($rows as $r) {
                    $userTasks[$r->gtk_id][] = $r->nama_tugas;
                    $userTaskIds[$r->gtk_id][] = (int) $r->tugas_id;
                }
            }
        }

        // Unassigned GTK list for Tambah User (GTK)
        $availableGtk = collect();
        if (Schema::hasTable('gtk')) {
            $assignedGtkIds = DB::table('users')->whereNotNull('id_gtk')->pluck('id_gtk')->all();
            $availableGtk = DB::table('gtk')
                ->when(!empty($assignedGtkIds), fn ($q) => $q->whereNotIn('id', $assignedGtkIds))
                ->select('id', 'nama', 'email')
                ->orderBy('nama')
                ->get();
        }

        $activeYear = active_school_year();
        $kelasList = DB::table('kelas')
            ->when($activeYear && Schema::hasColumn('kelas', 'tahun_ajaran_id'), fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get();

        $titles = [
            'admin' => 'Data Pengguna: Admin',
            'gtk' => 'Data Pengguna: GTK',
            'siswa' => 'Data Pengguna: Siswa',
        ];

        return view('pages.admin.system.users', [
            'title' => $titles[$group] ?? 'Manajemen Pengguna',
            'group' => $group,
            'users' => $users,
            'kelasList' => $kelasList,
            'availableGtk' => $availableGtk,
            'tugasTambahanList' => $tugasTambahanList,
            'userTasks' => $userTasks,
            'userTaskIds' => $userTaskIds,
            'keyword' => $request->keyword,
            'perPage' => $perPage,
        ]);
    }

    public function roles()
    {
        $roleStats = DB::table('users')
            ->select('role', DB::raw('COUNT(*) as total'))
            ->groupBy('role')
            ->orderBy('role')
            ->get();

        $tugasStats = DB::table('gtk')
            ->whereNotNull('tugas_tambahan')
            ->where('tugas_tambahan', '!=', '')
            ->select('tugas_tambahan', DB::raw('COUNT(*) as total'))
            ->groupBy('tugas_tambahan')
            ->orderBy('tugas_tambahan')
            ->get();

        return view('pages.admin.system.roles', [
            'title' => 'Manajemen Role & Hak Akses',
            'roleStats' => $roleStats,
            'tugasStats' => $tugasStats,
        ]);
    }

    public function store(Request $request)
    {
        $v = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|string|max:150|unique:users,email',
            'password' => 'required|string|min:5',
            'role' => 'required|string|max:50',
            'id_gtk' => 'nullable|integer',
        ]);

        $payload = [
            'name' => $v['name'],
            'email' => $v['email'],
            'password' => Hash::make($v['password']),
            'role' => $v['role'],
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('users', 'password_plain')) {
            $payload['password_plain'] = $v['password'];
        }
        if (Schema::hasColumn('users', 'must_change_password') && strtolower((string) $v['role']) === 'siswa') {
            $payload['must_change_password'] = 1;
        }
        if (!empty($v['id_gtk']) && Schema::hasColumn('users', 'id_gtk')) {
            $payload['id_gtk'] = (int) $v['id_gtk'];
        }

        DB::table('users')->insert($payload);

        return redirect()->back()->with('success', 'Pengguna baru berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $v = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|string|max:150|unique:users,email,' . $id,
            'role' => 'required|string|max:50',
            'password' => 'nullable|string|min:5',
            'tugas_tambahan_ids' => 'nullable|array',
            'tugas_tambahan_ids.*' => 'integer',
        ]);

        $existing = DB::table('users')->where('id', $id)->first();
        if (!$existing) {
            return redirect()->back()->with('error', 'User tidak ditemukan.');
        }

        $payload = [
            'name' => $v['name'],
            'email' => $v['email'],
            'role' => $v['role'],
            'updated_at' => now(),
        ];

        if (!empty($v['password'])) {
            $hashed = Hash::make($v['password']);
            $payload['password'] = $hashed;
            if (Schema::hasColumn('users', 'password_plain')) {
                $payload['password_plain'] = $v['password'];
            }
            if (!empty($existing->id_gtk) && Schema::hasColumn('gtk', 'password')) {
                DB::table('gtk')->where('id', $existing->id_gtk)->update(['password' => $hashed]);
            }
        }

        DB::table('users')->where('id', $id)->update($payload);

        // Sync Tugas Tambahan for GTK users if submitted from Edit modal
        if ($request->has('sync_tugas_tambahan') && !empty($existing->id_gtk) && Schema::hasTable('gtk_tugas')) {
            $taskIds = array_unique(array_map('intval', $request->input('tugas_tambahan_ids', [])));
            DB::table('gtk_tugas')->where('gtk_id', $existing->id_gtk)->delete();
            foreach ($taskIds as $tid) {
                DB::table('gtk_tugas')->insert([
                    'gtk_id' => $existing->id_gtk,
                    'tugas_tambahan_id' => $tid,
                ]);
            }
        }

        return redirect()->back()->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy($id)
    {
        if (auth()->id() == $id) {
            return redirect()->back()->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
        }
        DB::table('users')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Akun pengguna berhasil dihapus.');
    }

    public function resetPassword($id)
    {
        $user = DB::table('users')->where('id', $id)->first();
        if (!$user) {
            return redirect()->back()->with('error', 'Pengguna tidak ditemukan.');
        }

        $isSiswa = strtolower((string) ($user->role ?? '')) === 'siswa';
        $defaultPass = '123456';
        if ($isSiswa && Schema::hasTable('siswa')) {
            $siswa = DB::table('siswa')
                ->where(function ($q) use ($user) {
                    if (!empty($user->id_siswa)) {
                        $q->where('id', $user->id_siswa);
                    }
                    if (Schema::hasColumn('siswa', 'user_id')) {
                        $q->orWhere('user_id', $user->id);
                    }
                })
                ->first(['nisn', 'nipd']);
            $nisn = trim((string) ($siswa->nisn ?? $siswa->nipd ?? ''));
            if ($nisn !== '') {
                $defaultPass = $nisn;
            }
        }

        $hashed = Hash::make($defaultPass);
        $payload = [
            'password' => $hashed,
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('users', 'password_plain')) {
            $payload['password_plain'] = $defaultPass;
        }
        if (Schema::hasColumn('users', 'must_change_password')) {
            $payload['must_change_password'] = $isSiswa ? 1 : 0;
        }
        DB::table('users')->where('id', $id)->update($payload);

        if (!empty($user->id_gtk) && Schema::hasColumn('gtk', 'password')) {
            DB::table('gtk')->where('id', $user->id_gtk)->update(['password' => $hashed]);
        }

        $msg = $isSiswa
            ? "Kata sandi {$user->name} berhasil direset ke NISN ({$defaultPass}). Siswa wajib ganti sandi saat login berikutnya."
            : "Kata sandi {$user->name} berhasil direset ke: {$defaultPass}";

        return redirect()->back()->with('success', $msg);
    }

    public function toggleStatus($id)
    {
        if (auth()->id() == $id) {
            return redirect()->back()->with('error', 'Anda tidak dapat menonaktifkan akun yang sedang Anda gunakan.');
        }

        $user = DB::table('users')->where('id', $id)->first();
        if ($user) {
            $next = strtolower($user->status ?? 'active') === 'active' ? 'inactive' : 'active';
            $label = $next === 'active' ? 'diaktifkan' : 'dinonaktifkan';
            DB::table('users')->where('id', $id)->update(['status' => $next, 'updated_at' => now()]);
            return redirect()->back()->with('success', "Akun {$user->name} berhasil {$label}.");
        }

        return redirect()->back()->with('error', 'Pengguna tidak ditemukan.');
    }

    public function generateClassUsers(Request $request)
    {
        $kelasId = $request->input('kelas_id');
        $students = DB::table('siswa')
            ->where('status', 'Aktif')
            ->when($kelasId, fn ($q) => $q->where('id_kelas', $kelasId))
            ->get();

        $created = 0;
        foreach ($students as $st) {
            if (DB::table('users')->where('id_siswa', $st->id)->exists()) {
                continue;
            }
            $identifier = $st->nisn ?: ($st->nipd ?: 'siswa' . $st->id);
            $email = $identifier . '@smanben.sch.id';
            if (DB::table('users')->where('email', $email)->exists()) {
                continue;
            }

            $payload = [
                'id_siswa' => $st->id,
                'name' => $st->nama,
                'email' => $email,
                'password' => Hash::make($identifier),
                'role' => 'Siswa',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ];
            if (Schema::hasColumn('users', 'password_plain')) {
                $payload['password_plain'] = $identifier;
            }
            if (Schema::hasColumn('users', 'must_change_password')) {
                $payload['must_change_password'] = 1;
            }
            DB::table('users')->insert($payload);
            $created++;
        }

        return redirect()->back()->with('success', "Berhasil membuat {$created} akun siswa baru.");
    }

    public function generateGtkUsers()
    {
        $gtks = DB::table('gtk')->get();
        $created = 0;
        foreach ($gtks as $g) {
            if (DB::table('users')->where('id_gtk', $g->id)->exists()) {
                continue;
            }
            $email = $g->email ?: (($g->nip ?: 'gtk' . $g->id) . '@smanben.sch.id');
            if (DB::table('users')->where('email', $email)->exists()) {
                continue;
            }
            $pass = $g->nip ?: '123456';

            $payload = [
                'id_gtk' => $g->id,
                'name' => $g->nama,
                'email' => $email,
                'password' => Hash::make($pass),
                'role' => 'GTK',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ];
            if (Schema::hasColumn('users', 'password_plain')) {
                $payload['password_plain'] = $pass;
            }
            DB::table('users')->insert($payload);
            $created++;
        }

        return redirect()->back()->with('success', "Berhasil membuat {$created} akun GTK baru.");
    }

    public function syncSsoGtk(BenlutuDataCenterSyncService $bdcSync)
    {
        try {
            $report = $bdcSync->syncAll(['sso_gtk']);
            $st = $report['entities']['sso_gtk'] ?? null;
            if (!empty($report['errors'])) {
                return redirect()->back()->with('error', 'Sinkronisasi SSO / User Login GTK gagal: ' . implode(' | ', $report['errors']));
            }

            $msg = sprintf(
                'Sinkronisasi SSO / User Login GTK berhasil: %d diambil, %d akun baru dibuat, %d diperbarui, %d tetap sama%s.',
                (int) ($st['fetched'] ?? 0),
                (int) ($st['created'] ?? 0),
                (int) ($st['updated'] ?? 0),
                (int) ($st['unchanged'] ?? 0),
                !empty($st['skipped']) ? ", {$st['skipped']} dilewati" : ''
            );

            return redirect()->back()->with('success', $msg);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Gagal menarik SSO / User Login GTK: ' . $e->getMessage());
        }
    }
}
