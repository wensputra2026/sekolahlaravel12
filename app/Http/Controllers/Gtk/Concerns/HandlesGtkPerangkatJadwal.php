<?php

namespace App\Http\Controllers\Gtk\Concerns;

use App\Support\ExcelHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

trait HandlesGtkPerangkatJadwal
{
    public function perangkat(Request $request)
    {
        $gtk = $this->resolveGtk($request);
        $activeYear = $this->activeYear();
        $gtkId = $gtk->id ?? 0;

        $perangkat = DB::table('perangkat_pembelajaran')
            ->when($gtk && !auth()->user()?->isAdmin(), fn ($q) => $q->where('gtk_id', $gtkId))
            ->when($activeYear, fn ($q) => $q->where(fn ($sub) => $sub->where('tahun_ajaran_id', $activeYear->id)->orWhereNull('tahun_ajaran_id')))
            ->orderBy('id', 'desc')
            ->get();

        $pendukung = DB::table('perangkat_pendukung')
            ->when($gtk && !auth()->user()?->isAdmin(), fn ($q) => $q->where('gtk_id', $gtkId))
            ->when($activeYear, fn ($q) => $q->where(fn ($sub) => $sub->where('tahun_ajaran_id', $activeYear->id)->orWhereNull('tahun_ajaran_id')))
            ->orderBy('id', 'desc')
            ->get();

        $progress = $this->calculatePerangkatProgress($gtkId, $activeYear);

        return view('pages.gtk.perangkat', [
            'title' => 'Perangkat Pembelajaran & Pendukung',
            'gtk' => $gtk,
            'activeYear' => $activeYear,
            'perangkat' => $perangkat,
            'pendukung' => $pendukung,
            'progress' => $progress,
        ]);
    }

    public function storePerangkat(Request $request)
    {
        if ($request->filled('update_id')) {
            return $this->updatePerangkat($request, $request->input('update_id'));
        }

        $gtk = $this->resolveGtk($request);
        $activeYear = $this->activeYear();
        $v = $request->validate([
            'jenis_perangkat' => 'required|string|max:150',
            'link_drive' => 'nullable|string|max:500',
            'file_perangkat' => 'nullable|file|max:20480',
        ]);

        $filePath = null;
        if ($request->hasFile('file_perangkat') && $request->file('file_perangkat')->isValid()) {
            $dir = public_path('uploads/perangkat');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $cleanJenis = Str::slug($v['jenis_perangkat']);
            $name = time() . '_' . $cleanJenis . '.' . $request->file('file_perangkat')->getClientOriginalExtension();
            $request->file('file_perangkat')->move($dir, $name);
            $filePath = 'uploads/perangkat/' . $name;
        }

        if (!$filePath && empty($v['link_drive'])) {
            return redirect()->back()->with('error', 'Harap unggah file perangkat atau isi tautan Google Drive.');
        }

        DB::table('perangkat_pembelajaran')->insert([
            'gtk_id' => $gtk->id ?? null,
            'tahun_ajaran_id' => $activeYear->id ?? null,
            'jenis_perangkat' => $v['jenis_perangkat'],
            'link_drive' => $v['link_drive'] ?? null,
            'file_path' => $filePath,
            'status' => 'Pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->logGtkActivity('upload_perangkat', 'Mengunggah perangkat pembelajaran: ' . $v['jenis_perangkat']);

        return redirect()->back()->with('success', 'Perangkat pembelajaran berhasil diunggah.');
    }

    public function updatePerangkat(Request $request, $id)
    {
        $gtk = $this->resolveGtk($request);
        $row = DB::table('perangkat_pembelajaran')->where('id', $id)->first();

        if (!$row || ($gtk && !auth()->user()?->isAdmin() && (int) $row->gtk_id !== (int) $gtk->id)) {
            return redirect()->back()->with('error', 'Perangkat tidak ditemukan atau akses ditolak.');
        }

        $v = $request->validate([
            'jenis_perangkat' => 'required|string|max:150',
            'link_drive' => 'nullable|string|max:500',
            'file_perangkat' => 'nullable|file|max:20480',
        ]);

        $update = [
            'jenis_perangkat' => $v['jenis_perangkat'],
            'link_drive' => $v['link_drive'] ?? null,
            'status' => 'Pending',
            'updated_at' => now(),
        ];

        if ($request->hasFile('file_perangkat') && $request->file('file_perangkat')->isValid()) {
            $dir = public_path('uploads/perangkat');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $cleanJenis = Str::slug($v['jenis_perangkat']);
            $name = time() . '_' . $cleanJenis . '.' . $request->file('file_perangkat')->getClientOriginalExtension();
            $request->file('file_perangkat')->move($dir, $name);
            $update['file_path'] = 'uploads/perangkat/' . $name;
        }

        DB::table('perangkat_pembelajaran')->where('id', $id)->update($update);
        $this->logGtkActivity('update_perangkat', 'Memperbarui perangkat pembelajaran: ' . $v['jenis_perangkat']);

        return redirect()->back()->with('success', 'Perangkat pembelajaran berhasil diperbarui dan diajukan ulang.');
    }

    public function deletePerangkat(Request $request, $id)
    {
        $gtk = $this->resolveGtk($request);
        $row = DB::table('perangkat_pembelajaran')->where('id', $id)->first();

        if (!$row || ($gtk && !auth()->user()?->isAdmin() && (int) $row->gtk_id !== (int) $gtk->id)) {
            return redirect()->back()->with('error', 'Perangkat tidak ditemukan atau akses ditolak.');
        }

        if (in_array($row->status, ['Approved', 'Disetujui', 'Valid'], true)) {
            return redirect()->back()->with('error', 'Perangkat yang sudah disetujui tidak dapat dihapus.');
        }

        DB::table('perangkat_pembelajaran')->where('id', $id)->delete();
        $this->logGtkActivity('delete_perangkat', 'Menghapus perangkat pembelajaran: ' . $row->jenis_perangkat);

        return redirect()->back()->with('success', 'Perangkat pembelajaran berhasil dihapus.');
    }

    public function storePendukung(Request $request)
    {
        $gtk = $this->resolveGtk($request);
        $activeYear = $this->activeYear();
        $v = $request->validate([
            'nama' => 'required|string|max:200',
            'jenis' => 'required|string|max:100',
            'link_url' => 'nullable|string|max:500',
            'file_pendukung' => 'nullable|file|max:20480',
        ]);

        $filePath = null;
        if ($request->hasFile('file_pendukung') && $request->file('file_pendukung')->isValid()) {
            $gtkFolder = Str::slug($gtk->nama ?? 'gtk', '_');
            $relDir = 'uploads/perangkat_pendukung/' . $gtkFolder;
            $absDir = public_path($relDir);
            if (!is_dir($absDir)) {
                mkdir($absDir, 0755, true);
            }
            $name = time() . '_' . Str::random(8) . '.' . $request->file('file_pendukung')->getClientOriginalExtension();
            $request->file('file_pendukung')->move($absDir, $name);
            $filePath = $relDir . '/' . $name;
        }

        $insert = [
            'gtk_id' => $gtk->id ?? null,
            'tahun_ajaran_id' => $activeYear->id ?? null,
            'jenis' => $v['jenis'],
            'nama' => $v['nama'],
            'link_url' => $v['link_url'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('perangkat_pendukung', 'file_path')) {
            $insert['file_path'] = $filePath;
        }

        DB::table('perangkat_pendukung')->insert($insert);
        $this->logGtkActivity('upload_pendukung', 'Menambah dokumen pendukung: ' . $v['nama']);

        return redirect()->back()->with('success', 'Dokumen pendukung berhasil ditambahkan.');
    }

    public function deletePendukung(Request $request, $id)
    {
        $gtk = $this->resolveGtk($request);
        $row = DB::table('perangkat_pendukung')->where('id', $id)->first();

        if (!$row || ($gtk && !auth()->user()?->isAdmin() && (int) $row->gtk_id !== (int) $gtk->id)) {
            return redirect()->back()->with('error', 'Dokumen pendukung tidak ditemukan atau akses ditolak.');
        }

        DB::table('perangkat_pendukung')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Dokumen pendukung berhasil dihapus.');
    }

    public function jadwal(Request $request)
    {
        if ($request->get('export') === 'excel') {
            return $this->jadwalExportExcel($request);
        }
        if ($request->get('export') === 'pdf') {
            return $this->jadwalExportPdf($request);
        }

        $gtk = $this->resolveGtk($request);
        $activeYear = $this->activeYear();
        $jadwal = $this->queryGtkJadwal($gtk, $activeYear);

        $plottings = collect();
        if ($gtk) {
            $scheduledCounts = DB::table('jadwal_pelajaran')
                ->select('guru_mapel_id', DB::raw('COUNT(*) as total'))
                ->groupBy('guru_mapel_id')
                ->pluck('total', 'guru_mapel_id');

            $plottings = DB::table('guru_mapel')
                ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
                ->leftJoin('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
                ->where('guru_mapel.gtk_id', $gtk->id)
                ->when($activeYear, fn ($q) => $q->where('guru_mapel.tahun_ajaran_id', $activeYear->id))
                ->select('guru_mapel.id', 'mata_pelajaran.nama as nama_mapel', 'kelas.nama as nama_kelas')
                ->orderBy('kelas.nama')
                ->orderBy('mata_pelajaran.nama')
                ->get()
                ->map(function ($p) use ($scheduledCounts) {
                    $p->jadwal_count = (int) ($scheduledCounts[$p->id] ?? 0);
                    return $p;
                });
        }

        return view('pages.gtk.jadwal', [
            'title' => 'Jadwal Mengajar Saya',
            'gtk' => $gtk,
            'jadwal' => $jadwal,
            'plottings' => $plottings,
            'activeYear' => $activeYear,
            'isPrintMode' => $request->boolean('print'),
        ]);
    }

    public function jadwalExportExcel(Request $request)
    {
        $gtk = $this->resolveGtk($request);
        $activeYear = $this->activeYear();
        $jadwal = $this->queryGtkJadwal($gtk, $activeYear);

        $rows = $jadwal->map(fn ($j, $idx) => [
            $idx + 1,
            $j->hari,
            substr((string) $j->jam_mulai, 0, 5) . ' - ' . substr((string) $j->jam_selesai, 0, 5),
            $j->nama_kelas ?: '-',
            $j->kode_mapel ?: strtoupper(substr((string) $j->nama_mapel, 0, 3)),
            $j->nama_mapel ?: '-',
            $j->ruangan ?: 'Ruang Kelas',
        ])->all();

        return ExcelHelper::download(
            'jadwal_mengajar_' . Str::slug($gtk->nama ?? 'gtk') . '.xlsx',
            ['No', 'Hari', 'Waktu', 'Kelas', 'Kode Mapel', 'Mata Pelajaran', 'Ruangan'],
            $rows,
            'Jadwal Mengajar',
            'Jadwal Mengajar Guru: ' . ($gtk->nama ?? '-') . ' (' . ($activeYear->year ?? '-') . ')'
        );
    }

    public function jadwalExportPdf(Request $request)
    {
        $gtk = $this->resolveGtk($request);
        $activeYear = $this->activeYear();
        $jadwal = $this->queryGtkJadwal($gtk, $activeYear);
        $school = DB::table('school_identity')->first();

        return view('pages.gtk.jadwal', [
            'title' => 'Cetak Jadwal Mengajar — ' . ($gtk->nama ?? 'GTK'),
            'gtk' => $gtk,
            'school' => $school,
            'jadwal' => $jadwal,
            'activeYear' => $activeYear,
            'isPrintMode' => true,
        ]);
    }
}
