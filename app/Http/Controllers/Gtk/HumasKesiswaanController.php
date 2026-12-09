<?php

namespace App\Http\Controllers\Gtk;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HumasKesiswaanController extends Controller
{
    public function humasIndex()
    {
        return view('pages.gtk.shared.dashboard', [
            'title' => 'Dashboard Hubungan Masyarakat (Humas)',
            'subtitle' => 'Pengelolaan program kerja humas, publikasi prestasi, agenda, dan dokumentasi galeri sekolah.',
            'cards' => [
                ['label' => 'Program Kerja Humas', 'value' => DB::table('pk_humas')->when(function_exists('active_school_year') && active_school_year() && \Illuminate\Support\Facades\Schema::hasColumn('pk_humas', 'tahun_ajaran_id'), fn ($q) => $q->where(fn ($w) => $w->where('tahun_ajaran_id', active_school_year()->id)->orWhereNull('tahun_ajaran_id')))->count(), 'url' => url('gtk/humas/program'), 'hint' => 'Kelola Program'],
                ['label' => 'Agenda Sekolah', 'value' => DB::table('events')->count(), 'url' => url('gtk/humas/agenda'), 'hint' => 'Kelola Agenda'],
                ['label' => 'Prestasi Tercatat', 'value' => DB::table('achievements')->count(), 'url' => url('gtk/humas/prestasi'), 'hint' => 'Kelola Prestasi'],
                ['label' => 'Album Galeri', 'value' => DB::table('albums')->count(), 'url' => url('gtk/humas/galeri/foto'), 'color' => 'text-brand-600'],
            ],
            'quickLinks' => [
                ['label' => 'Program Kerja Humas', 'url' => url('gtk/humas/program')],
                ['label' => 'Publikasi Prestasi', 'url' => url('gtk/humas/prestasi')],
                ['label' => 'Agenda Kegiatan', 'url' => url('gtk/humas/agenda')],
                ['label' => 'Galeri Foto & Video', 'url' => url('gtk/humas/galeri/foto')],
            ],
            'recentTable' => [
                'title' => 'Program Kerja Humas Terbaru',
                'viewAllUrl' => url('gtk/humas/program'),
                'rows' => DB::table('pk_humas')
                    ->when(function_exists('active_school_year') && active_school_year() && \Illuminate\Support\Facades\Schema::hasColumn('pk_humas', 'tahun_ajaran_id'), fn ($q) => $q->where(fn ($w) => $w->where('tahun_ajaran_id', active_school_year()->id)->orWhereNull('tahun_ajaran_id')))
                    ->orderByDesc('id')->limit(6)->get(),
                'columns' => [
                    ['key' => 'nama_program', 'label' => 'Program', 'class' => 'font-semibold text-gray-800 dark:text-white'],
                    ['key' => 'waktu', 'label' => 'Waktu'],
                    ['key' => 'status', 'label' => 'Status', 'type' => 'badge'],
                ],
            ],
            'secondaryTable' => [
                'title' => 'Agenda Sekolah Terbaru',
                'viewAllUrl' => url('gtk/humas/agenda'),
                'rows' => DB::table('events')->orderByDesc('id')->limit(6)->get(),
                'columns' => [
                    ['key' => 'title', 'label' => 'Judul Agenda', 'class' => 'font-semibold text-gray-800 dark:text-white'],
                    ['key' => 'start_date', 'label' => 'Tanggal', 'type' => 'date'],
                    ['key' => 'status', 'label' => 'Status', 'type' => 'badge'],
                ],
            ],
        ]);
    }

    public function humasProgram(Request $request)
    {
        $activeYearId = function_exists('active_school_year') ? active_school_year()?->id : null;
        $rows = DB::table('pk_humas')
            ->when($activeYearId && \Illuminate\Support\Facades\Schema::hasColumn('pk_humas', 'tahun_ajaran_id'), fn ($q) => $q->where(fn ($w) => $w->where('tahun_ajaran_id', $activeYearId)->orWhereNull('tahun_ajaran_id')))
            ->when($request->filled('keyword'), fn ($q) => $q->where(fn ($w) => $w->where('nama_program', 'like', '%' . trim($request->keyword) . '%')->orWhere('kategori', 'like', '%' . trim($request->keyword) . '%')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->orderBy('id', 'desc')
            ->paginate(10)
            ->withQueryString();

        return view('pages.gtk.shared.crud_table', [
            'title' => 'Program Kerja Humas',
            'filters' => [
                ['name' => 'status', 'placeholder' => '-- Semua Status --', 'options' => ['Draft' => 'Draft', 'Pending' => 'Pending', 'Approved' => 'Approved', 'Rejected' => 'Rejected']],
            ],
            'rows' => $rows,
            'columns' => [
                ['key' => 'nama_program', 'label' => 'Nama Program', 'class' => 'font-semibold text-gray-800 dark:text-white'],
                ['key' => 'kategori', 'label' => 'Kategori', 'type' => 'badge'],
                ['key' => 'waktu', 'label' => 'Waktu'],
                ['key' => 'penanggung_jawab', 'label' => 'Penanggung Jawab'],
                ['key' => 'status', 'label' => 'Status', 'type' => 'badge'],
            ],
            'storeUrl' => url('gtk/humas/program/store'),
            'updateUrlBase' => url('gtk/humas/program/update'),
            'deleteUrlBase' => url('gtk/humas/program/delete'),
            'addLabel' => 'Tambah Program Humas',
            'fields' => [
                ['name' => 'nama_program', 'label' => 'Nama Program', 'required' => true],
                ['name' => 'kategori', 'label' => 'Kategori', 'default' => 'Kemitraan & Publikasi'],
                ['name' => 'uraian_kegiatan', 'label' => 'Uraian Kegiatan', 'type' => 'textarea'],
                ['name' => 'waktu', 'label' => 'Waktu Pelaksanaan'],
                ['name' => 'penanggung_jawab', 'label' => 'Penanggung Jawab', 'default' => 'Wakasek Humas'],
            ],
        ]);
    }

    public function storeHumasProgram(Request $request)
    {
        $request->validate(['nama_program' => 'required']);
        $activeYear = active_school_year();
        DB::table('pk_humas')->insert([
            'kategori' => $request->kategori ?? 'Humas',
            'nama_program' => $request->nama_program,
            'uraian_kegiatan' => $request->uraian_kegiatan,
            'waktu' => $request->waktu,
            'penanggung_jawab' => $request->penanggung_jawab ?? 'Wakasek Humas',
            'tahun_ajaran_id' => $activeYear->id ?? null,
            'created_by' => auth()->id(),
            'status' => in_array($request->status, ['Draft', 'Pending', 'Approved', 'Rejected'], true) ? $request->status : 'Draft',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return redirect()->back()->with('success', 'Program kerja humas ditambahkan.');
    }

    public function updateHumasProgram(Request $request, $id)
    {
        $request->validate(['nama_program' => 'required']);
        DB::table('pk_humas')->where('id', $id)->update([
            'kategori' => $request->kategori ?? 'Humas',
            'nama_program' => $request->nama_program,
            'uraian_kegiatan' => $request->uraian_kegiatan,
            'waktu' => $request->waktu,
            'penanggung_jawab' => $request->penanggung_jawab ?? 'Wakasek Humas',
            'updated_at' => now(),
        ]);
        return redirect()->back()->with('success', 'Program kerja humas berhasil diperbarui.');
    }

    public function deleteHumasProgram($id)
    {
        DB::table('pk_humas')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Program kerja humas dihapus.');
    }

    public function kesiswaanIndex()
    {
        return view('pages.gtk.shared.dashboard', [
            'title' => 'Dashboard Bidang Kesiswaan',
            'subtitle' => 'Pembinaan OSIS, ekstrakurikuler, prestasi peserta didik, dan kegiatan kesiswaan.',
            'cards' => [
                ['label' => 'Siswa Aktif', 'value' => DB::table('siswa')->where('status', 'Aktif')->count(), 'url' => url('admin/master/siswa'), 'color' => 'text-brand-600'],
                ['label' => 'Ekstrakurikuler', 'value' => DB::table('extracurriculars')->count(), 'url' => url('gtk/kesiswaan/ekskul'), 'hint' => 'Kelola Ekskul'],
                ['label' => 'Prestasi Siswa', 'value' => DB::table('achievements')->count(), 'url' => url('gtk/kesiswaan/prestasi'), 'hint' => 'Kelola Prestasi'],
                ['label' => 'Agenda Kegiatan', 'value' => DB::table('events')->count(), 'url' => url('gtk/kesiswaan/program'), 'hint' => 'Lihat Program'],
            ],
            'quickLinks' => [
                ['label' => 'Program Kesiswaan', 'url' => url('gtk/kesiswaan/program')],
                ['label' => 'Ekstrakurikuler Sekolah', 'url' => url('gtk/kesiswaan/ekskul')],
                ['label' => 'Prestasi Peserta Didik', 'url' => url('gtk/kesiswaan/prestasi')],
            ],
            'recentTable' => [
                'title' => 'Ekstrakurikuler Sekolah',
                'viewAllUrl' => url('gtk/kesiswaan/ekskul'),
                'rows' => DB::table('extracurriculars')->orderByDesc('id')->limit(6)->get(),
                'columns' => [
                    ['key' => 'name', 'label' => 'Nama Ekskul', 'class' => 'font-semibold text-gray-800 dark:text-white'],
                    ['key' => 'coach', 'label' => 'Pembina'],
                    ['key' => 'schedule', 'label' => 'Jadwal'],
                ],
            ],
            'secondaryTable' => [
                'title' => 'Prestasi Peserta Didik Terbaru',
                'viewAllUrl' => url('gtk/kesiswaan/prestasi'),
                'rows' => DB::table('achievements')->orderByDesc('id')->limit(6)->get(),
                'columns' => [
                    ['key' => 'title', 'label' => 'Prestasi', 'class' => 'font-semibold text-gray-800 dark:text-white'],
                    ['key' => 'level', 'label' => 'Tingkat', 'type' => 'badge'],
                    ['key' => 'year', 'label' => 'Tahun'],
                ],
            ],
        ]);
    }
}
