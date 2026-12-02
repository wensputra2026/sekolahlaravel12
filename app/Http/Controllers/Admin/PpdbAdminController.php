<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PpdbAdminController extends Controller
{
    public function settings()
    {
        $settings = DB::table('ppdb_settings')->first();
        return view('pages.admin.ppdb.settings', [
            'title' => 'Pengaturan PPDB Online',
            'settings' => $settings,
        ]);
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'year' => 'required',
            'info_text' => 'nullable|string',
            'is_active' => 'nullable|boolean',
            'show_announcement' => 'nullable|boolean',
        ]);

        $data['is_active'] = $request->has('is_active') ? 1 : 0;
        $data['show_announcement'] = $request->has('show_announcement') ? 1 : 0;
        $data['updated_at'] = now();

        $existing = DB::table('ppdb_settings')->first();
        if ($existing) {
            DB::table('ppdb_settings')->where('id', $existing->id)->update($data);
        } else {
            DB::table('ppdb_settings')->insert($data);
        }

        return redirect()->back()->with('success', 'Pengaturan PPDB berhasil disimpan.');
    }

    public function registrations(Request $request, $filter = null)
    {
        $query = DB::table('ppdb_registrations');

        if ($filter === 'selection') {
            $query->whereIn('status', ['Menunggu', 'Terverifikasi', 'Proses', 'Pending', 'Verified']);
        } elseif ($filter === 'accepted') {
            $query->whereIn('status', ['Diterima', 'Accepted']);
        } elseif ($filter === 'rejected') {
            $query->whereIn('status', ['Tidak Diterima', 'Rejected']);
        }

        if ($request->filled('keyword')) {
            $kw = $request->keyword;
            $query->where(function ($q) use ($kw) {
                $q->where('full_name', 'like', "%{$kw}%")
                  ->orWhere('registration_number', 'like', "%{$kw}%")
                  ->orWhere('nisn', 'like', "%{$kw}%");
            });
        }

        $registrations = $query->orderBy('id', 'desc')->paginate(10)->withQueryString();

        $titles = [
            'selection' => 'Proses Seleksi PPDB',
            'accepted' => 'Calon Peserta Didik Diterima',
            'rejected' => 'Calon Peserta Didik Tidak Diterima',
        ];

        return view('pages.admin.ppdb.registrations', [
            'title' => $titles[$filter] ?? 'Data Pendaftar PPDB Online',
            'registrations' => $registrations,
            'filter' => $filter,
            'keyword' => $request->keyword,
        ]);
    }

    public function detail($id)
    {
        $reg = DB::table('ppdb_registrations')->where('id', $id)->first();
        if (!$reg) abort(404);
        return response()->json($reg);
    }

    public function updateStatus(Request $request, $id)
    {
        $status = $request->input('status', 'Menunggu');
        DB::table('ppdb_registrations')->where('id', $id)->update([
            'status' => $status,
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Status pendaftar berhasil diperbarui.');
    }

    public function destroyRegistration($id)
    {
        DB::table('ppdb_registrations')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Data pendaftar PPDB berhasil dihapus.');
    }

    private function filteredRegistrationsQuery(Request $request)
    {
        $filter = $request->get('filter');
        $query = DB::table('ppdb_registrations');
        if ($filter === 'selection') {
            $query->whereIn('status', ['Menunggu', 'Terverifikasi', 'Proses', 'Pending', 'Verified']);
        } elseif ($filter === 'accepted') {
            $query->whereIn('status', ['Diterima', 'Accepted']);
        } elseif ($filter === 'rejected') {
            $query->whereIn('status', ['Tidak Diterima', 'Rejected']);
        }
        if ($request->filled('keyword')) {
            $kw = $request->keyword;
            $query->where(fn ($q) => $q->where('full_name', 'like', "%{$kw}%")->orWhere('registration_number', 'like', "%{$kw}%")->orWhere('nisn', 'like', "%{$kw}%"));
        }
        return $query->orderBy('id', 'desc');
    }

    public function exportExcel(Request $request)
    {
        $rows = $this->filteredRegistrationsQuery($request)->get();
        $school = DB::table('school_identity')->first();
        $data = $rows->values()->map(fn ($r, $i) => [
            $i + 1,
            $r->registration_number ?? '-',
            $r->nisn ?? '-',
            $r->full_name ?? '-',
            ($r->gender ?? '') === 'L' ? 'Laki-laki' : 'Perempuan',
            $r->school_origin ?? '-',
            $r->major_choice ?? '-',
            $r->status ?: 'Menunggu',
        ])->all();

        $kopLines = array_filter([
            strtoupper((string) ($school->nama_sekolah ?? 'SMA NEGERI BENLUTU')),
            trim(($school->alamat ?? '') . (!empty($school->telepon) ? ' | Telp: ' . $school->telepon : '')),
        ]);

        return \App\Support\ExcelHelper::download(
            'data_pendaftar_ppdb_' . date('Ymd') . '.xlsx',
            ['No', 'No. Pendaftaran', 'NISN', 'Nama Lengkap', 'Jenis Kelamin', 'Asal Sekolah', 'Pilihan Jurusan', 'Status'],
            $data,
            'Pendaftar PPDB',
            'DATA PENDAFTAR PPDB ONLINE',
            $kopLines
        );
    }

    public function exportPdf(Request $request)
    {
        $rows = $this->filteredRegistrationsQuery($request)->get();
        return view('pages.shared.print_report', [
            'title' => 'Data Pendaftar PPDB Online',
            'subtitle' => 'Total Pendaftar: ' . $rows->count() . ' calon peserta didik',
            'rows' => $rows,
            'columns' => [
                ['key' => 'registration_number', 'label' => 'No. Daftar'],
                ['key' => 'nisn', 'label' => 'NISN'],
                ['key' => 'full_name', 'label' => 'Nama Lengkap'],
                ['key' => 'school_origin', 'label' => 'Asal Sekolah'],
                ['key' => 'major_choice', 'label' => 'Jurusan'],
                ['key' => 'status', 'label' => 'Status', 'align' => 'text-center'],
            ],
        ]);
    }

    public function waves()
    {
        $waves = DB::table('ppdb_waves')->orderBy('id', 'asc')->get();
        return view('pages.admin.ppdb.waves', [
            'title' => 'Gelombang Pendaftaran PPDB',
            'waves' => $waves,
        ]);
    }

    public function storeWave(Request $request)
    {
        $v = $request->validate([
            'phase_name' => 'required|string|max:150',
            'start_date' => 'required|date',
            'end_date' => 'required|date',
        ]);

        DB::table('ppdb_waves')->insert([
            'phase_name' => $v['phase_name'],
            'start_date' => $v['start_date'],
            'end_date' => $v['end_date'],
            'is_active' => $request->boolean('is_active', true) ? 1 : 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Gelombang pendaftaran berhasil ditambahkan.');
    }

    public function updateWave(Request $request, $id)
    {
        $v = $request->validate([
            'phase_name' => 'required|string|max:150',
            'start_date' => 'required|date',
            'end_date' => 'required|date',
        ]);

        DB::table('ppdb_waves')->where('id', $id)->update([
            'phase_name' => $v['phase_name'],
            'start_date' => $v['start_date'],
            'end_date' => $v['end_date'],
            'is_active' => $request->has('is_active') ? 1 : 0,
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Gelombang pendaftaran berhasil diperbarui.');
    }

    public function deleteWave($id)
    {
        DB::table('ppdb_waves')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Gelombang pendaftaran berhasil dihapus.');
    }

    public function quotas()
    {
        $quotas = DB::table('ppdb_quotas')
            ->leftJoin('ppdb_paths', 'ppdb_paths.id', '=', 'ppdb_quotas.path_id')
            ->leftJoin('majors', 'majors.id', '=', 'ppdb_quotas.major_id')
            ->select('ppdb_quotas.*', 'ppdb_paths.name as path_name', 'majors.name as major_name')
            ->get();

        $paths = DB::table('ppdb_paths')->orderBy('name', 'asc')->get();
        $majors = DB::table('majors')->orderBy('name', 'asc')->get();

        return view('pages.admin.ppdb.quotas', [
            'title' => 'Kuota Penerimaan PPDB',
            'quotas' => $quotas,
            'paths' => $paths,
            'majors' => $majors,
        ]);
    }

    public function storeQuota(Request $request)
    {
        $v = $request->validate([
            'path_id' => 'nullable|integer',
            'major_id' => 'nullable|integer',
            'quota' => 'required|integer|min:1',
            'year' => 'nullable|string|max:20',
        ]);

        DB::table('ppdb_quotas')->insert([
            'path_id' => $v['path_id'] ?? null,
            'major_id' => $v['major_id'] ?? null,
            'quota' => $v['quota'],
            'year' => $v['year'] ?: date('Y'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Kuota penerimaan berhasil ditambahkan.');
    }

    public function updateQuota(Request $request, $id)
    {
        $v = $request->validate([
            'path_id' => 'nullable|integer',
            'major_id' => 'nullable|integer',
            'quota' => 'required|integer|min:1',
            'year' => 'nullable|string|max:20',
        ]);

        DB::table('ppdb_quotas')->where('id', $id)->update([
            'path_id' => $v['path_id'] ?? null,
            'major_id' => $v['major_id'] ?? null,
            'quota' => $v['quota'],
            'year' => $v['year'] ?: date('Y'),
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Kuota penerimaan berhasil diperbarui.');
    }

    public function deleteQuota($id)
    {
        DB::table('ppdb_quotas')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Kuota penerimaan berhasil dihapus.');
    }

    public function paths()
    {
        $paths = DB::table('ppdb_paths')->orderBy('id', 'asc')->get();
        return view('pages.admin.ppdb.paths', [
            'title' => 'Jalur Pendaftaran PPDB',
            'paths' => $paths,
        ]);
    }

    public function storePath(Request $request)
    {
        $v = $request->validate([
            'name' => 'required|string|max:150',
            'code' => 'nullable|string|max:50',
            'description' => 'nullable|string',
        ]);

        DB::table('ppdb_paths')->insert([
            'name' => $v['name'],
            'code' => $v['code'] ?: strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $v['name']), 0, 5)),
            'description' => $v['description'] ?? null,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Jalur pendaftaran berhasil ditambahkan.');
    }

    public function updatePath(Request $request, $id)
    {
        $v = $request->validate([
            'name' => 'required|string|max:150',
            'code' => 'nullable|string|max:50',
            'description' => 'nullable|string',
        ]);

        DB::table('ppdb_paths')->where('id', $id)->update([
            'name' => $v['name'],
            'code' => $v['code'] ?: strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $v['name']), 0, 5)),
            'description' => $v['description'] ?? null,
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Jalur pendaftaran berhasil diperbarui.');
    }

    public function deletePath($id)
    {
        DB::table('ppdb_paths')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Jalur pendaftaran berhasil dihapus.');
    }
}
