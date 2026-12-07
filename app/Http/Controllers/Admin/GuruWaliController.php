<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gtk;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GuruWaliController extends Controller
{
    public function index(Request $request)
    {
        $activeYear = TahunAjaran::current();

        $query = Gtk::query()
            ->where('jenis_ptk', 'Guru')
            ->withCount(['anakWali' => function ($q) use ($activeYear) {
                $q->where('status', 'Aktif');
                if ($activeYear) {
                    $q->where('school_year_id', $activeYear->id);
                }
            }]);

        if ($request->filled('keyword')) {
            $keyword = $request->keyword;
            $query->where(function ($q) use ($keyword) {
                $q->where('nama', 'like', "%{$keyword}%")
                  ->orWhere('nip', 'like', "%{$keyword}%");
            });
        }

        $gtk_list = $query->orderBy('nama', 'asc')->get();

        return view('pages.admin.master.guru_wali.index', [
            'title' => 'Manajemen Guru Wali',
            'gtk_list' => $gtk_list,
            'active_year' => $activeYear,
            'keyword' => $request->keyword,
        ]);
    }

    public function studentsJson($id_gtk)
    {
        $gtk = Gtk::findOrFail($id_gtk);
        $activeYear = TahunAjaran::current();
        $students = Siswa::with('kelas')
            ->where('status', 'Aktif')
            ->when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))
            ->orderBy('nama', 'asc')
            ->get()
            ->map(fn ($s) => [
                'id' => (int) $s->id,
                'nama' => $s->nama,
                'nisn' => $s->nisn ?: '-',
                'kelas' => $s->kelas?->nama ?: '-',
                'guru_wali_id' => $s->guru_wali_id ? (int) $s->guru_wali_id : null,
            ])
            ->values();

        return response()->json([
            'status' => 'ok',
            'guru' => ['id' => $gtk->id, 'nama' => $gtk->nama],
            'selected_ids' => $students->where('guru_wali_id', (int) $id_gtk)->pluck('id')->values(),
            'students' => $students,
        ]);
    }

    public function input($id_gtk)
    {
        $gtk = Gtk::findOrFail($id_gtk);
        $activeYear = TahunAjaran::current();

        // Students currently assigned to THIS Guru Wali (strictly active academic year)
        $students_in_wali = Siswa::with('kelas')
            ->where('guru_wali_id', $id_gtk)
            ->where('status', 'Aktif')
            ->when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))
            ->orderBy('nama', 'asc')
            ->get();

        // Students available (either have no guru wali or different guru wali)
        $students_available = Siswa::with('kelas')
            ->where('status', 'Aktif')
            ->when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))
            ->where(function ($q) use ($id_gtk) {
                $q->whereNull('guru_wali_id')
                  ->orWhere('guru_wali_id', '!=', $id_gtk);
            })
            ->orderBy('nama', 'asc')
            ->get();

        return view('pages.admin.master.guru_wali.form', [
            'title' => 'Atur Anak Wali - ' . $gtk->nama,
            'gtk' => $gtk,
            'active_year' => $activeYear,
            'students_in_wali' => $students_in_wali,
            'students_available' => $students_available,
        ]);
    }

    public function save(Request $request, $id_gtk)
    {
        $gtk = Gtk::findOrFail($id_gtk);
        $activeYear = TahunAjaran::current();
        $selectedStudentIds = $request->input('student_ids', []);

        // 1. Remove students in active year who were previously assigned to this guru wali but not selected now
        Siswa::where('guru_wali_id', $id_gtk)
            ->when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))
            ->whereNotIn('id', $selectedStudentIds)
            ->update(['guru_wali_id' => null]);

        // 2. Assign selected students in active year to this guru wali
        if (!empty($selectedStudentIds)) {
            Siswa::whereIn('id', $selectedStudentIds)
                ->when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))
                ->update(['guru_wali_id' => $id_gtk]);
        }

        return redirect()->route('admin.master.guru_wali.index')->with('success', 'Data Anak Wali untuk ' . $gtk->nama . ' berhasil diperbarui.');
    }
}
