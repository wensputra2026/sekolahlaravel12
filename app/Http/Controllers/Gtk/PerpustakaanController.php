<?php

namespace App\Http\Controllers\Gtk;

use App\Http\Controllers\Controller;
use App\Support\ExcelHelper;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PerpustakaanController extends Controller
{
    private function getSettings(): object
    {
        $school = DB::table('school_identity')->first();
        $defaultLibName = 'Perpustakaan ' . ($school->nama_sekolah ?? 'SMA Negeri Benlutu');
        $cfg = DB::table('perpus_pengaturan')->first();
        if (!$cfg) {
            return (object) [
                'id' => null,
                'nama_perpustakaan' => $defaultLibName,
                'kepala_perpustakaan' => '',
                'nip_kepala_perpustakaan' => '',
                'maks_buku_pinjam' => 3,
                'lama_pinjam' => 7,
                'denda_per_hari' => 500,
                'bg_kartu_depan' => null,
                'bg_kartu_belakang' => null,
            ];
        }
        $curName = trim((string) ($cfg->nama_perpustakaan ?? ''));
        if ($curName === '' || stripos($curName, 'bengkulu') !== false) {
            $cfg->nama_perpustakaan = $defaultLibName;
        }
        return $cfg;
    }

    private function calculateDenda(?string $dueDate, int $dendaPerHari): array
    {
        if (!$dueDate) {
            return ['days' => 0, 'denda' => 0];
        }
        $today = Carbon::today();
        $due = Carbon::parse($dueDate)->startOfDay();
        if ($today->gt($due)) {
            $days = $due->diffInDays($today);
            return ['days' => $days, 'denda' => $days * $dendaPerHari];
        }
        return ['days' => 0, 'denda' => 0];
    }

    public function index()
    {
        $cfg = $this->getSettings();
        $dendaPerHari = (int) ($cfg->denda_per_hari ?? 500);
        $today = now()->toDateString();

        $activeLoans = DB::table('perpus_peminjaman')
            ->leftJoin('perpus_buku', 'perpus_buku.id', '=', 'perpus_peminjaman.buku_id')
            ->leftJoin('perpus_anggota', 'perpus_anggota.id', '=', 'perpus_peminjaman.anggota_id')
            ->whereIn('perpus_peminjaman.status', ['Dipinjam', 'dipinjam', 'Active', 'terlambat', 'Terlambat'])
            ->select(
                'perpus_peminjaman.*',
                'perpus_buku.judul as judul_buku',
                'perpus_buku.kode_buku',
                'perpus_anggota.nama as nama_anggota',
                'perpus_anggota.nomor_anggota'
            )
            ->orderBy('perpus_peminjaman.tgl_kembali_seharusnya', 'asc')
            ->get();

        $totalDendaBerjalan = 0;
        $overdueList = collect();
        foreach ($activeLoans as $loan) {
            $calc = $this->calculateDenda($loan->tgl_kembali_seharusnya, $dendaPerHari);
            $loan->hari_terlambat = $calc['days'];
            $loan->estimasi_denda = $calc['denda'];
            if ($calc['days'] > 0) {
                $totalDendaBerjalan += $calc['denda'];
                $overdueList->push($loan);
            }
        }

        $recentLoans = DB::table('perpus_peminjaman')
            ->leftJoin('perpus_buku', 'perpus_buku.id', '=', 'perpus_peminjaman.buku_id')
            ->leftJoin('perpus_anggota', 'perpus_anggota.id', '=', 'perpus_peminjaman.anggota_id')
            ->select('perpus_peminjaman.*', 'perpus_buku.judul as judul_buku', 'perpus_anggota.nama as nama_anggota')
            ->orderByDesc('perpus_peminjaman.id')
            ->limit(8)
            ->get();

        return view('pages.gtk.perpustakaan.index', [
            'title' => 'Dashboard Perpustakaan',
            'cfg' => $cfg,
            'stats' => [
                'total_judul' => DB::table('perpus_buku')->count(),
                'total_eksemplar' => (int) DB::table('perpus_buku')->sum('stok'),
                'anggota_aktif' => DB::table('perpus_anggota')->where('is_active', 1)->count(),
                'sedang_dipinjam' => $activeLoans->count(),
                'buku_terlambat' => $overdueList->count(),
                'denda_berjalan' => $totalDendaBerjalan,
            ],
            'overdueList' => $overdueList->take(10),
            'recentLoans' => $recentLoans,
            'today' => $today,
        ]);
    }

    public function buku(Request $request)
    {
        $query = DB::table('perpus_buku')
            ->leftJoin('perpus_kategori', 'perpus_kategori.id', '=', 'perpus_buku.kategori_id')
            ->select('perpus_buku.*', 'perpus_kategori.nama_kategori');

        if ($request->filled('keyword')) {
            $kw = trim($request->keyword);
            $query->where(fn ($q) => $q
                ->where('perpus_buku.judul', 'like', "%{$kw}%")
                ->orWhere('perpus_buku.kode_buku', 'like', "%{$kw}%")
                ->orWhere('perpus_buku.penulis', 'like', "%{$kw}%")
                ->orWhere('perpus_buku.isbn', 'like', "%{$kw}%"));
        }

        if ($request->filled('kategori_id')) {
            $query->where('perpus_buku.kategori_id', $request->kategori_id);
        }

        if ($request->filled('kondisi')) {
            $query->where('perpus_buku.kondisi', $request->kondisi);
        }

        return view('pages.gtk.perpustakaan.buku', [
            'title' => 'Katalog Data Buku',
            'buku' => $query->orderByDesc('perpus_buku.id')->paginate(10)->withQueryString(),
            'kategoriList' => DB::table('perpus_kategori')->orderBy('nama_kategori')->get(),
            'keyword' => $request->keyword,
            'selectedKategori' => $request->kategori_id,
            'selectedKondisi' => $request->kondisi,
        ]);
    }

    public function storeBuku(Request $request)
    {
        $v = $request->validate([
            'kode_buku' => 'required|string|max:100',
            'judul' => 'required|string|max:255',
            'stok' => 'required|integer|min:0',
            'cover' => 'nullable|image|max:2048',
        ]);

        $coverName = null;
        if ($request->hasFile('cover') && $request->file('cover')->isValid()) {
            $dir = public_path('uploads/perpustakaan');
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $coverName = time() . '_' . Str::random(8) . '.' . $request->file('cover')->getClientOriginalExtension();
            $request->file('cover')->move($dir, $coverName);
        }

        DB::table('perpus_buku')->insert([
            'kategori_id' => $request->kategori_id ?: null,
            'kode_buku' => $v['kode_buku'],
            'judul' => $v['judul'],
            'penulis' => $request->penulis,
            'penerbit' => $request->penerbit,
            'tahun_terbit' => $request->tahun_terbit,
            'isbn' => $request->isbn,
            'stok' => (int) $v['stok'],
            'kondisi' => $request->kondisi ?: 'Baik',
            'rak' => $request->rak,
            'deskripsi' => $request->deskripsi,
            'cover' => $coverName,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Buku berhasil ditambahkan ke katalog.');
    }

    public function updateBuku(Request $request, $id)
    {
        $v = $request->validate([
            'kode_buku' => 'required|string|max:100',
            'judul' => 'required|string|max:255',
            'stok' => 'required|integer|min:0',
            'cover' => 'nullable|image|max:2048',
        ]);

        $payload = [
            'kategori_id' => $request->kategori_id ?: null,
            'kode_buku' => $v['kode_buku'],
            'judul' => $v['judul'],
            'penulis' => $request->penulis,
            'penerbit' => $request->penerbit,
            'tahun_terbit' => $request->tahun_terbit,
            'isbn' => $request->isbn,
            'stok' => (int) $v['stok'],
            'kondisi' => $request->kondisi ?: 'Baik',
            'rak' => $request->rak,
            'deskripsi' => $request->deskripsi,
            'updated_at' => now(),
        ];

        if ($request->hasFile('cover') && $request->file('cover')->isValid()) {
            $dir = public_path('uploads/perpustakaan');
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $coverName = time() . '_' . Str::random(8) . '.' . $request->file('cover')->getClientOriginalExtension();
            $request->file('cover')->move($dir, $coverName);
            $payload['cover'] = $coverName;
        }

        DB::table('perpus_buku')->where('id', $id)->update($payload);

        return redirect()->back()->with('success', 'Data buku berhasil diperbarui.');
    }

    public function deleteBuku($id)
    {
        DB::table('perpus_buku')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Data buku berhasil dihapus.');
    }

    public function downloadTemplateBuku()
    {
        return ExcelHelper::download(
            'template_buku_perpustakaan.xlsx',
            ['Kode Buku', 'Judul', 'Pengarang', 'Penerbit', 'Tahun Terbit', 'ISBN', 'Jumlah', 'Kondisi', 'Nama Kategori', 'Keterangan'],
            [['B108', 'Matematika SMA Kelas X', 'Tim Penyusun', 'Kemendikbud', (string) date('Y'), '978-602-000-001', 10, 'Baik', 'Pelajaran', 'Rak A1']],
            'Template Buku'
        );
    }

    public function importBuku(Request $request)
    {
        $request->validate(['file' => 'required|file|max:10240']);
        $file = $request->file('file');
        $rows = ExcelHelper::readRows($file->getRealPath(), $file->getClientOriginalExtension());
        $katCache = DB::table('perpus_kategori')->pluck('id', 'nama_kategori')
            ->mapWithKeys(fn ($id, $name) => [mb_strtolower(trim($name)) => $id])
            ->all();

        $imported = 0;
        $updated = 0;
        foreach (array_slice($rows, 1) as $row) {
            $judul = trim((string) ($row[1] ?? ''));
            if ($judul === '') continue;

            $kode = trim((string) ($row[0] ?? '')) ?: ('BK-' . time() . $imported);
            $kondisi = trim((string) ($row[7] ?? '')) ?: 'Baik';
            $katName = trim((string) ($row[8] ?? ''));
            $keterangan = trim((string) ($row[9] ?? '')) ?: null;

            $katId = null;
            if ($katName !== '') {
                $katKey = mb_strtolower($katName);
                if (!isset($katCache[$katKey])) {
                    $katCache[$katKey] = DB::table('perpus_kategori')->insertGetId([
                        'nama_kategori' => $katName,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
                $katId = $katCache[$katKey];
            }

            $existing = DB::table('perpus_buku')->where('kode_buku', $kode)->first();
            $payload = [
                'kategori_id' => $katId ?? ($existing->kategori_id ?? null),
                'kode_buku' => $kode,
                'judul' => $judul,
                'penulis' => trim((string) ($row[2] ?? '')) ?: null,
                'penerbit' => trim((string) ($row[3] ?? '')) ?: null,
                'tahun_terbit' => trim((string) ($row[4] ?? date('Y'))),
                'isbn' => trim((string) ($row[5] ?? '')) ?: null,
                'stok' => max(0, (int) ($row[6] ?? 1)),
                'kondisi' => in_array($kondisi, ['Baik', 'Rusak Ringan', 'Rusak Berat', 'Hilang'], true) ? $kondisi : 'Baik',
                'deskripsi' => $keterangan,
                'updated_at' => now(),
            ];

            if ($existing) {
                DB::table('perpus_buku')->where('id', $existing->id)->update($payload);
                $updated++;
            } else {
                $payload['created_at'] = now();
                DB::table('perpus_buku')->insert($payload);
                $imported++;
            }
        }

        return redirect()->back()->with('success', "Import buku selesai: {$imported} buku baru, {$updated} diperbarui.");
    }

    public function kategori()
    {
        $rows = DB::table('perpus_kategori')
            ->leftJoin('perpus_buku', 'perpus_buku.kategori_id', '=', 'perpus_kategori.id')
            ->select('perpus_kategori.*', DB::raw('COUNT(perpus_buku.id) as jumlah_buku'))
            ->groupBy('perpus_kategori.id', 'perpus_kategori.nama_kategori', 'perpus_kategori.created_at', 'perpus_kategori.updated_at')
            ->orderBy('perpus_kategori.nama_kategori')
            ->paginate(10);

        return view('pages.gtk.perpustakaan.kategori', [
            'title' => 'Kategori Buku Perpustakaan',
            'kategori' => $rows,
        ]);
    }

    public function storeKategori(Request $request)
    {
        $request->validate(['nama_kategori' => 'required|string|max:150']);
        DB::table('perpus_kategori')->insert([
            'nama_kategori' => $request->nama_kategori,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return redirect()->back()->with('success', 'Kategori buku ditambahkan.');
    }

    public function updateKategori(Request $request, $id)
    {
        $request->validate(['nama_kategori' => 'required|string|max:150']);
        DB::table('perpus_kategori')->where('id', $id)->update([
            'nama_kategori' => $request->nama_kategori,
            'updated_at' => now(),
        ]);
        return redirect()->back()->with('success', 'Kategori buku berhasil diperbarui.');
    }

    public function deleteKategori($id)
    {
        DB::table('perpus_kategori')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Kategori buku dihapus.');
    }

    public function anggota(Request $request)
    {
        $query = DB::table('perpus_anggota');
        if ($request->filled('keyword')) {
            $kw = trim($request->keyword);
            $query->where(fn ($q) => $q->where('nama', 'like', "%{$kw}%")->orWhere('nomor_anggota', 'like', "%{$kw}%"));
        }
        if ($request->filled('tipe')) {
            $query->where('tipe_anggota', $request->tipe);
        }

        return view('pages.gtk.perpustakaan.anggota', [
            'title' => 'Data Anggota & Kartu Perpustakaan',
            'anggota' => $query->orderByDesc('id')->paginate(10)->withQueryString(),
            'keyword' => $request->keyword,
            'selectedTipe' => $request->tipe,
        ]);
    }

    public function storeAnggota(Request $request)
    {
        $request->validate(['nomor_anggota' => 'required|string|max:100', 'nama' => 'required|string|max:150']);
        DB::table('perpus_anggota')->insert([
            'nomor_anggota' => $request->nomor_anggota,
            'nama' => $request->nama,
            'tipe_anggota' => $request->tipe_anggota ?? 'Siswa',
            'alamat' => $request->alamat,
            'telepon' => $request->telepon,
            'is_active' => $request->boolean('is_active', true) ? 1 : 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return redirect()->back()->with('success', 'Anggota perpustakaan ditambahkan.');
    }

    public function updateAnggota(Request $request, $id)
    {
        $request->validate(['nomor_anggota' => 'required|string|max:100', 'nama' => 'required|string|max:150']);
        DB::table('perpus_anggota')->where('id', $id)->update([
            'nomor_anggota' => $request->nomor_anggota,
            'nama' => $request->nama,
            'tipe_anggota' => $request->tipe_anggota ?? 'Siswa',
            'alamat' => $request->alamat,
            'telepon' => $request->telepon,
            'is_active' => $request->boolean('is_active', true) ? 1 : 0,
            'updated_at' => now(),
        ]);
        return redirect()->back()->with('success', 'Data anggota perpustakaan berhasil diperbarui.');
    }

    public function deleteAnggota($id)
    {
        DB::table('perpus_anggota')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Anggota perpustakaan dihapus.');
    }

    public function syncAnggota()
    {
        $added = 0;
        $existingSet = array_flip(DB::table('perpus_anggota')->pluck('nomor_anggota')->all());

        foreach (DB::table('siswa')->where('status', 'Aktif')->get(['id', 'nama', 'nisn', 'nipd', 'hp', 'alamat']) as $s) {
            $no = 'SIS-' . ($s->nisn ?: ($s->nipd ?: $s->id));
            if (isset($existingSet[$no])) continue;
            DB::table('perpus_anggota')->insert([
                'nomor_anggota' => $no,
                'nama' => $s->nama,
                'tipe_anggota' => 'Siswa',
                'alamat' => $s->alamat ?? null,
                'telepon' => $s->hp ?? null,
                'is_active' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $existingSet[$no] = true;
            $added++;
        }

        foreach (DB::table('gtk')->get(['id', 'nama', 'nip', 'hp', 'alamat_jalan']) as $g) {
            $no = 'GTK-' . ($g->nip ?: $g->id);
            if (isset($existingSet[$no])) continue;
            DB::table('perpus_anggota')->insert([
                'nomor_anggota' => $no,
                'nama' => $g->nama,
                'tipe_anggota' => 'GTK',
                'alamat' => $g->alamat_jalan ?? null,
                'telepon' => $g->hp ?? null,
                'is_active' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $existingSet[$no] = true;
            $added++;
        }

        return redirect()->back()->with('success', "Sinkronisasi selesai: {$added} anggota baru (Siswa & GTK) berhasil ditambahkan.");
    }

    public function cardAnggota($id)
    {
        $anggota = DB::table('perpus_anggota')->where('id', $id)->first();
        if (!$anggota) abort(404);
        return view('pages.gtk.perpustakaan.card', [
            'anggota' => $anggota,
            'cfg' => $this->getSettings(),
            'school' => DB::table('school_identity')->first(),
        ]);
    }

    public function pinjam(Request $request)
    {
        $cfg = $this->getSettings();
        $dendaPerHari = (int) ($cfg->denda_per_hari ?? 500);
        $lamaPinjam = max(1, (int) ($cfg->lama_pinjam ?? 7));

        $query = DB::table('perpus_peminjaman')
            ->leftJoin('perpus_buku', 'perpus_buku.id', '=', 'perpus_peminjaman.buku_id')
            ->leftJoin('perpus_anggota', 'perpus_anggota.id', '=', 'perpus_peminjaman.anggota_id')
            ->select(
                'perpus_peminjaman.*',
                'perpus_buku.judul as judul_buku',
                'perpus_buku.kode_buku',
                'perpus_anggota.nama as nama_anggota',
                'perpus_anggota.nomor_anggota'
            );

        if ($request->filled('status')) {
            $query->where('perpus_peminjaman.status', $request->status);
        }

        $rows = $query->orderByDesc('perpus_peminjaman.id')->paginate(10)->withQueryString();
        $rows->getCollection()->transform(function ($row) use ($dendaPerHari) {
            if (strtolower((string) $row->status) !== 'dikembalikan') {
                $calc = $this->calculateDenda($row->tgl_kembali_seharusnya, $dendaPerHari);
                $row->hari_terlambat = $calc['days'];
                $row->estimasi_denda = $calc['denda'];
            } else {
                $row->hari_terlambat = 0;
                $row->estimasi_denda = (int) ($row->denda ?? 0);
            }
            return $row;
        });

        $anggotaList = DB::table('perpus_anggota')
            ->where('is_active', 1)
            ->orderBy('nama')
            ->get()
            ->map(fn ($a) => ['value' => (string) $a->id, 'label' => "{$a->nomor_anggota} â€” {$a->nama} ({$a->tipe_anggota})"])
            ->all();

        $bukuList = DB::table('perpus_buku')
            ->where('stok', '>', 0)
            ->orderBy('judul')
            ->get()
            ->map(fn ($b) => ['value' => (string) $b->id, 'label' => "{$b->kode_buku} â€” {$b->judul} (Stok: {$b->stok})"])
            ->all();

        return view('pages.gtk.perpustakaan.pinjam', [
            'title' => 'Sirkulasi Peminjaman Buku',
            'peminjaman' => $rows,
            'anggotaList' => $anggotaList,
            'bukuList' => $bukuList,
            'cfg' => $cfg,
            'defaultDueDate' => now()->addDays($lamaPinjam)->toDateString(),
            'selectedStatus' => $request->status,
        ]);
    }

    public function storePinjam(Request $request)
    {
        $request->validate([
            'anggota_id' => 'required|integer',
            'buku_id' => 'required|integer',
            'tgl_pinjam' => 'required|date',
        ]);

        $cfg = $this->getSettings();
        $maksBuku = max(1, (int) ($cfg->maks_buku_pinjam ?? 3));
        $lamaPinjam = max(1, (int) ($cfg->lama_pinjam ?? 7));

        $buku = DB::table('perpus_buku')->where('id', $request->buku_id)->first();
        if (!$buku || (int) $buku->stok <= 0) {
            return redirect()->back()->withInput()->with('error', 'Stok buku tidak tersedia / habis.');
        }

        $activeCount = DB::table('perpus_peminjaman')
            ->where('anggota_id', $request->anggota_id)
            ->whereIn('status', ['Dipinjam', 'dipinjam', 'Active', 'terlambat', 'Terlambat'])
            ->count();

        if ($activeCount >= $maksBuku) {
            return redirect()->back()->withInput()->with('error', "Batas maksimal peminjaman tercapai ({$maksBuku} buku aktif per anggota).");
        }

        $dueDate = $request->tgl_kembali_seharusnya ?: Carbon::parse($request->tgl_pinjam)->addDays($lamaPinjam)->toDateString();

        DB::table('perpus_peminjaman')->insert([
            'buku_id' => $request->buku_id,
            'anggota_id' => $request->anggota_id,
            'tgl_pinjam' => $request->tgl_pinjam,
            'tgl_kembali_seharusnya' => $dueDate,
            'status' => 'Dipinjam',
            'denda' => 0,
            'catatan' => $request->catatan,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('perpus_buku')->where('id', $request->buku_id)->where('stok', '>', 0)->decrement('stok');

        return redirect()->back()->with('success', "Peminjaman buku \"{$buku->judul}\" berhasil dicatat.");
    }

    public function deletePinjam($id)
    {
        $p = DB::table('perpus_peminjaman')->where('id', $id)->first();
        if ($p && strtolower((string) $p->status) !== 'dikembalikan' && $p->buku_id) {
            DB::table('perpus_buku')->where('id', $p->buku_id)->increment('stok');
        }
        DB::table('perpus_peminjaman')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Data peminjaman dihapus.');
    }

    public function kembali(Request $request)
    {
        $cfg = $this->getSettings();
        $dendaPerHari = (int) ($cfg->denda_per_hari ?? 500);

        $query = DB::table('perpus_peminjaman')
            ->leftJoin('perpus_buku', 'perpus_buku.id', '=', 'perpus_peminjaman.buku_id')
            ->leftJoin('perpus_anggota', 'perpus_anggota.id', '=', 'perpus_peminjaman.anggota_id')
            ->whereIn('perpus_peminjaman.status', ['Dipinjam', 'dipinjam', 'Active', 'terlambat', 'Terlambat'])
            ->select(
                'perpus_peminjaman.*',
                'perpus_buku.judul as judul_buku',
                'perpus_buku.kode_buku',
                'perpus_anggota.nama as nama_anggota',
                'perpus_anggota.nomor_anggota'
            );

        if ($request->filled('keyword')) {
            $kw = trim($request->keyword);
            $query->where(fn ($q) => $q
                ->where('perpus_anggota.nama', 'like', "%{$kw}%")
                ->orWhere('perpus_anggota.nomor_anggota', 'like', "%{$kw}%")
                ->orWhere('perpus_buku.judul', 'like', "%{$kw}%")
                ->orWhere('perpus_buku.kode_buku', 'like', "%{$kw}%"));
        }

        $rows = $query->orderBy('perpus_peminjaman.tgl_kembali_seharusnya', 'asc')->paginate(10)->withQueryString();
        $rows->getCollection()->transform(function ($row) use ($dendaPerHari) {
            $calc = $this->calculateDenda($row->tgl_kembali_seharusnya, $dendaPerHari);
            $row->hari_terlambat = $calc['days'];
            $row->estimasi_denda = $calc['denda'];
            return $row;
        });

        return view('pages.gtk.perpustakaan.kembali', [
            'title' => 'Pengembalian Buku & Denda',
            'peminjaman' => $rows,
            'cfg' => $cfg,
            'keyword' => $request->keyword,
        ]);
    }

    public function prosesKembali($id)
    {
        $p = DB::table('perpus_peminjaman')->where('id', $id)->first();
        if ($p && strtolower((string) ($p->status ?? '')) !== 'dikembalikan') {
            $cfg = $this->getSettings();
            $calc = $this->calculateDenda($p->tgl_kembali_seharusnya, (int) ($cfg->denda_per_hari ?? 500));

            DB::table('perpus_peminjaman')->where('id', $id)->update([
                'status' => 'Dikembalikan',
                'tgl_kembali_aktual' => now()->toDateString(),
                'denda' => $calc['denda'],
                'updated_at' => now(),
            ]);

            if ($p->buku_id) {
                DB::table('perpus_buku')->where('id', $p->buku_id)->increment('stok');
            }

            $msg = 'Pengembalian buku berhasil diproses dan stok diperbarui.';
            if ($calc['denda'] > 0) {
                $msg .= ' Denda keterlambatan (' . $calc['days'] . ' hari): Rp ' . number_format($calc['denda'], 0, ',', '.');
            }
            return redirect()->back()->with('success', $msg);
        }

        return redirect()->back()->with('error', 'Transaksi peminjaman tidak ditemukan atau sudah dikembalikan.');
    }

    public function stockOpname()
    {
        $rows = DB::table('perpus_stock_opname')
            ->leftJoin('perpus_buku', 'perpus_buku.id', '=', 'perpus_stock_opname.buku_id')
            ->select('perpus_stock_opname.*', 'perpus_buku.judul as judul_buku', 'perpus_buku.kode_buku')
            ->orderByDesc('perpus_stock_opname.id')
            ->paginate(10);

        $books = DB::table('perpus_buku')->orderBy('judul')->get(['id', 'kode_buku', 'judul', 'stok']);
        $bukuOpts = $books->map(fn ($b) => ['value' => (string) $b->id, 'label' => "{$b->kode_buku} â€” {$b->judul} (Stok Sistem: {$b->stok})"])->all();
        $stokMap = $books->pluck('stok', 'id')->all();

        return view('pages.gtk.perpustakaan.stock_opname', [
            'title' => 'Stock Opname Perpustakaan',
            'opname' => $rows,
            'bukuOpts' => $bukuOpts,
            'stokMap' => $stokMap,
        ]);
    }

    public function storeStockOpname(Request $request)
    {
        $request->validate(['buku_id' => 'required|integer', 'stok_fisik' => 'required|integer|min:0']);
        $buku = DB::table('perpus_buku')->where('id', $request->buku_id)->first();
        $sistem = (int) ($buku->stok ?? 0);
        $fisik = (int) $request->stok_fisik;

        DB::table('perpus_stock_opname')->insert([
            'buku_id' => $request->buku_id,
            'stok_sistem' => $sistem,
            'stok_fisik' => $fisik,
            'selisih' => $fisik - $sistem,
            'tgl_check' => $request->tgl_check ?? now()->toDateString(),
            'keterangan' => $request->keterangan,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($request->boolean('sync_stok')) {
            DB::table('perpus_buku')->where('id', $request->buku_id)->update(['stok' => $fisik, 'updated_at' => now()]);
        }

        return redirect()->back()->with('success', 'Data stock opname berhasil disimpan.');
    }

    public function deleteStockOpname($id)
    {
        DB::table('perpus_stock_opname')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Data stock opname dihapus.');
    }

    public function serialControl()
    {
        return view('pages.gtk.perpustakaan.serial_control', [
            'title' => 'Serial Control (Terbitan Berkala)',
            'serials' => DB::table('perpus_serial_control')->orderByDesc('id')->paginate(10),
        ]);
    }

    public function storeSerial(Request $request)
    {
        $request->validate(['nama_serial' => 'required|string|max:200']);
        DB::table('perpus_serial_control')->insert([
            'nama_serial' => $request->nama_serial,
            'issn' => $request->issn,
            'frekuensi' => $request->frekuensi ?: 'Bulanan',
            'tgl_terbit' => $request->tgl_terbit,
            'edisi_nomor' => $request->edisi_nomor,
            'stok' => (int) ($request->stok ?? 1),
            'keterangan' => $request->keterangan,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return redirect()->back()->with('success', 'Data serial berhasil ditambahkan.');
    }

    public function updateSerial(Request $request, $id)
    {
        $request->validate(['nama_serial' => 'required|string|max:200']);
        DB::table('perpus_serial_control')->where('id', $id)->update([
            'nama_serial' => $request->nama_serial,
            'issn' => $request->issn,
            'frekuensi' => $request->frekuensi ?: 'Bulanan',
            'tgl_terbit' => $request->tgl_terbit,
            'edisi_nomor' => $request->edisi_nomor,
            'stok' => (int) ($request->stok ?? 1),
            'keterangan' => $request->keterangan,
            'updated_at' => now(),
        ]);
        return redirect()->back()->with('success', 'Data serial berhasil diperbarui.');
    }

    public function deleteSerial($id)
    {
        DB::table('perpus_serial_control')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Data serial dihapus.');
    }

    private function buildLaporanQuery(Request $request)
    {
        return DB::table('perpus_peminjaman')
            ->leftJoin('perpus_buku', 'perpus_buku.id', '=', 'perpus_peminjaman.buku_id')
            ->leftJoin('perpus_anggota', 'perpus_anggota.id', '=', 'perpus_peminjaman.anggota_id')
            ->select(
                'perpus_peminjaman.*',
                'perpus_buku.judul as judul_buku',
                'perpus_buku.kode_buku',
                'perpus_anggota.nama as nama_anggota',
                'perpus_anggota.nomor_anggota'
            )
            ->when($request->filled('tgl_awal'), fn ($q) => $q->where('perpus_peminjaman.tgl_pinjam', '>=', $request->tgl_awal))
            ->when($request->filled('tgl_akhir'), fn ($q) => $q->where('perpus_peminjaman.tgl_pinjam', '<=', $request->tgl_akhir))
            ->when($request->filled('status'), fn ($q) => $q->where('perpus_peminjaman.status', $request->status));
    }

    public function laporan(Request $request)
    {
        $base = $this->buildLaporanQuery($request);
        $all = (clone $base)->get();

        return view('pages.gtk.perpustakaan.laporan', [
            'title' => 'Laporan Sirkulasi Perpustakaan',
            'rows' => $base->orderByDesc('perpus_peminjaman.id')->paginate(10)->withQueryString(),
            'summary' => [
                'total_judul' => DB::table('perpus_buku')->count(),
                'total_transaksi' => $all->count(),
                'sudah_kembali' => $all->filter(fn ($r) => strtolower((string) $r->status) === 'dikembalikan')->count(),
                'total_denda' => (float) $all->sum('denda'),
            ],
            'tglAwal' => $request->tgl_awal,
            'tglAkhir' => $request->tgl_akhir,
            'selectedStatus' => $request->status,
        ]);
    }

    public function laporanExcel(Request $request)
    {
        $rows = $this->buildLaporanQuery($request)->orderByDesc('perpus_peminjaman.id')->get();

        $data = $rows->map(fn ($r) => [
            format_tanggal_indo($r->tgl_pinjam),
            $r->nomor_anggota ?: '-',
            $r->nama_anggota ?: '-',
            $r->kode_buku ?: '-',
            $r->judul_buku ?: '-',
            $r->tgl_kembali_seharusnya ? format_tanggal_indo($r->tgl_kembali_seharusnya) : '-',
            $r->tgl_kembali_aktual ? format_tanggal_indo($r->tgl_kembali_aktual) : '-',
            $r->status ?: '-',
            (float) ($r->denda ?? 0),
        ])->all();

        return ExcelHelper::download(
            'laporan_sirkulasi_perpustakaan.xlsx',
            ['Tanggal Pinjam', 'No. Anggota', 'Nama Anggota', 'Kode Buku', 'Judul Buku', 'Jatuh Tempo', 'Tanggal Kembali', 'Status', 'Denda (Rp)'],
            $data,
            'Laporan Sirkulasi',
            'Laporan Sirkulasi Perpustakaan'
        );
    }

    public function pengaturan()
    {
        return view('pages.gtk.perpustakaan.pengaturan', [
            'title' => 'Pengaturan Perpustakaan',
            'cfg' => $this->getSettings(),
        ]);
    }

    public function savePengaturan(Request $request)
    {
        $payload = [
            'nama_perpustakaan' => $request->nama_perpustakaan,
            'kepala_perpustakaan' => $request->kepala_perpustakaan,
            'nip_kepala_perpustakaan' => $request->nip_kepala_perpustakaan,
            'maks_buku_pinjam' => max(1, (int) ($request->maks_buku_pinjam ?? 3)),
            'lama_pinjam' => max(1, (int) ($request->lama_pinjam ?? 7)),
            'denda_per_hari' => max(0, (int) ($request->denda_per_hari ?? 500)),
            'updated_at' => now(),
        ];

        $dir = public_path('uploads/kartu_perpustakaan');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        foreach (['bg_kartu_depan', 'bg_kartu_belakang'] as $imgField) {
            if ($request->hasFile($imgField) && $request->file($imgField)->isValid()) {
                $file = $request->file($imgField);
                $name = $imgField . '_' . time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
                $file->move($dir, $name);
                $payload[$imgField] = $name;
            }
        }

        $existing = DB::table('perpus_pengaturan')->first();
        if ($existing) {
            DB::table('perpus_pengaturan')->where('id', $existing->id)->update($payload);
        } else {
            $payload['created_at'] = now();
            DB::table('perpus_pengaturan')->insert($payload);
        }

        return redirect()->back()->with('success', 'Pengaturan perpustakaan berhasil disimpan.');
    }

    public function scan()
    {
        return view('pages.gtk.perpustakaan.scan', [
            'title' => 'Scan Cepat Sirkulasi Perpustakaan',
        ]);
    }

    public function scanLookup(Request $request)
    {
        $anggota = null;
        if ($request->filled('kode_anggota')) {
            $ka = trim($request->kode_anggota);
            $anggota = DB::table('perpus_anggota')
                ->where('nomor_anggota', $ka)
                ->orWhere('nama', 'like', "%{$ka}%")
                ->first();
        }
        $buku = null;
        if ($request->filled('kode_buku')) {
            $kb = trim($request->kode_buku);
            $buku = DB::table('perpus_buku')
                ->where('kode_buku', $kb)
                ->orWhere('isbn', $kb)
                ->orWhere('judul', 'like', "%{$kb}%")
                ->first();
        }

        return response()->json(['anggota' => $anggota, 'buku' => $buku]);
    }

    public function scanStore(Request $request)
    {
        $request->validate([
            'mode' => 'required|in:pinjam,kembali',
            'kode_anggota' => 'required|string',
            'kode_buku' => 'required|string',
        ]);

        $ka = trim($request->kode_anggota);
        $kb = trim($request->kode_buku);

        $anggota = DB::table('perpus_anggota')
            ->where('nomor_anggota', $ka)
            ->orWhere('nama', 'like', "%{$ka}%")
            ->first();
        if (!$anggota) {
            return redirect()->back()->withInput()->with('error', "Anggota dengan kode \"{$ka}\" tidak ditemukan.");
        }

        $buku = DB::table('perpus_buku')
            ->where('kode_buku', $kb)
            ->orWhere('isbn', $kb)
            ->first();
        if (!$buku) {
            return redirect()->back()->withInput()->with('error', "Buku dengan kode/ISBN \"{$kb}\" tidak ditemukan.");
        }

        $cfg = $this->getSettings();

        if ($request->mode === 'pinjam') {
            if ((int) ($buku->stok ?? 0) <= 0) {
                return redirect()->back()->withInput()->with('error', "Stok buku \"{$buku->judul}\" sedang kosong.");
            }
            $lamaPinjam = max(1, (int) ($cfg->lama_pinjam ?? 7));
            DB::table('perpus_peminjaman')->insert([
                'buku_id' => $buku->id,
                'anggota_id' => $anggota->id,
                'tgl_pinjam' => now()->toDateString(),
                'tgl_kembali_seharusnya' => now()->addDays($lamaPinjam)->toDateString(),
                'status' => 'Dipinjam',
                'denda' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('perpus_buku')->where('id', $buku->id)->decrement('stok');
            return redirect()->back()->with('success', "Peminjaman buku \"{$buku->judul}\" oleh {$anggota->nama} berhasil dicatat.");
        }

        $loan = DB::table('perpus_peminjaman')
            ->where('anggota_id', $anggota->id)
            ->where('buku_id', $buku->id)
            ->whereIn('status', ['Dipinjam', 'dipinjam', 'Active', 'terlambat', 'Terlambat'])
            ->orderByDesc('id')
            ->first();

        if (!$loan) {
            return redirect()->back()->withInput()->with('error', "Tidak ditemukan pinjaman aktif buku \"{$buku->judul}\" oleh {$anggota->nama}.");
        }

        $calc = $this->calculateDenda($loan->tgl_kembali_seharusnya, (int) ($cfg->denda_per_hari ?? 500));
        DB::table('perpus_peminjaman')->where('id', $loan->id)->update([
            'status' => 'Dikembalikan',
            'tgl_kembali_aktual' => now()->toDateString(),
            'denda' => $calc['denda'],
            'updated_at' => now(),
        ]);
        DB::table('perpus_buku')->where('id', $buku->id)->increment('stok');

        $msg = "Pengembalian buku \"{$buku->judul}\" dari {$anggota->nama} berhasil diproses.";
        if ($calc['denda'] > 0) {
            $msg .= ' Denda: Rp ' . number_format($calc['denda'], 0, ',', '.');
        }
        return redirect()->back()->with('success', $msg);
    }
}
