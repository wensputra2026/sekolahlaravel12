<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TahunAjaranController extends Controller
{
    public function index()
    {
        $tahun_ajaran = TahunAjaran::orderBy('year', 'desc')->orderBy('semester', 'asc')->get();

        return view('pages.admin.master.tahun_ajaran.index', [
            'title' => 'Tahun Ajaran',
            'tahun_ajaran' => $tahun_ajaran,
        ]);
    }

    public function create()
    {
        return view('pages.admin.master.tahun_ajaran.form', [
            'title' => 'Tambah Tahun Ajaran',
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'year' => 'required|string|max:50',
            'semester' => 'required|string|max:50',
            'status' => 'required|in:Active,Inactive',
        ]);

        if ($validated['status'] === 'Active') {
            TahunAjaran::query()->update(['status' => 'Inactive']);
        }

        TahunAjaran::create($validated);

        return redirect()->route('admin.master.tahun_ajaran.index')->with('success', 'Tahun Ajaran berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $tahun = TahunAjaran::findOrFail($id);

        return view('pages.admin.master.tahun_ajaran.form', [
            'title' => 'Edit Tahun Ajaran',
            'tahun' => $tahun,
        ]);
    }

    public function update(Request $request, $id)
    {
        $tahun = TahunAjaran::findOrFail($id);

        $validated = $request->validate([
            'year' => 'required|string|max:50',
            'semester' => 'required|string|max:50',
            'status' => 'required|in:Active,Inactive',
        ]);

        if ($validated['status'] === 'Active') {
            TahunAjaran::where('id', '!=', $id)->update(['status' => 'Inactive']);
        }

        $tahun->update($validated);

        return redirect()->route('admin.master.tahun_ajaran.index')->with('success', 'Tahun Ajaran berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $tahun = TahunAjaran::findOrFail($id);
        $tahun->delete();

        return redirect()->route('admin.master.tahun_ajaran.index')->with('success', 'Tahun Ajaran berhasil dihapus.');
    }

    public function setActive($id)
    {
        TahunAjaran::query()->update(['status' => 'Inactive']);
        TahunAjaran::where('id', $id)->update(['status' => 'Active']);
        session()->forget('active_tahun_ajaran_id');

        $unlocked = array_values(array_filter(unlocked_archive_year_ids(), fn ($uid) => $uid !== (int) $id));
        DB::table('settings')->updateOrInsert(
            ['setting_key' => 'unlocked_archive_year_ids'],
            ['value' => json_encode($unlocked), 'updated_at' => now()]
        );

        return redirect()->route('admin.master.tahun_ajaran.index')->with('success', 'Tahun Ajaran aktif berhasil diperbarui.');
    }

    public function toggleLock($id)
    {
        if (!auth()->user()?->isAdmin()) {
            return redirect()->back()->with('error', 'Hanya Administrator yang dapat membuka atau mengunci Tahun Ajaran arsip.');
        }

        $year = TahunAjaran::findOrFail($id);
        $official = official_school_year();
        if ($official && (int) $official->id === (int) $year->id) {
            return redirect()->back()->with('error', 'Tahun Ajaran Aktif tidak perlu dikunci.');
        }

        $unlocked = unlocked_archive_year_ids();
        $yearId = (int) $year->id;
        if (in_array($yearId, $unlocked, true)) {
            $unlocked = array_values(array_filter($unlocked, fn ($uid) => $uid !== $yearId));
            $msg = "Tahun Ajaran arsip {$year->year} ({$year->semester}) berhasil DIKUNCI kembali (hanya baca).";
        } else {
            $unlocked[] = $yearId;
            $unlocked = array_values(array_unique($unlocked));
            $msg = "Kunci Tahun Ajaran arsip {$year->year} ({$year->semester}) DIBUKA SEMENTARA oleh Admin.";
        }

        DB::table('settings')->updateOrInsert(
            ['setting_key' => 'unlocked_archive_year_ids'],
            ['value' => json_encode($unlocked), 'updated_at' => now()]
        );

        return redirect()->back()->with('success', $msg);
    }

    public function switchYear(Request $request)
    {
        $user = auth()->user();
        $currentRole = strtolower((string) session('current_role', $user?->role ?? ''));
        if (($user && strtolower((string) $user->role) === 'siswa') || $currentRole === 'siswa') {
            return redirect()->back()->with('error', 'Siswa otomatis mengikuti Tahun Ajaran Aktif sekolah.');
        }

        if ($request->boolean('reset')) {
            session()->forget('active_tahun_ajaran_id');
            return redirect()->back()->with('success', 'Kembali ke Tahun Ajaran Aktif.');
        }

        $id = $request->input('tahun_ajaran_id') ?? $request->input('id');
        if (!$id) {
            return redirect()->back()->with('error', 'Tahun ajaran tidak dipilih.');
        }

        $year = TahunAjaran::find($id);
        if (!$year) {
            return redirect()->back()->with('error', 'Tahun ajaran tidak ditemukan.');
        }

        $official = official_school_year();
        if ($official && (int) $official->id === (int) $year->id) {
            session()->forget('active_tahun_ajaran_id');
            return redirect()->back()->with('success', "Menampilkan Tahun Ajaran Aktif: {$year->year} ({$year->semester}).");
        }

        session(['active_tahun_ajaran_id' => (int) $year->id]);

        return redirect()->back()->with('success', "Mode Arsip aktif: menampilkan data T.A. {$year->year} ({$year->semester}).");
    }
}
