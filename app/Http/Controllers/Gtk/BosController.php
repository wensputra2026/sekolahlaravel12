<?php

namespace App\Http\Controllers\Gtk;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BosController extends Controller
{
    public function index()
    {
        $pemasukan = (float) DB::table('bos_transaksi')->whereRaw("LOWER(tipe) IN ('pemasukan','masuk','in')")->sum('jumlah');
        $pengeluaran = (float) DB::table('bos_transaksi')->whereRaw("LOWER(tipe) IN ('pengeluaran','keluar','out')")->sum('jumlah');
        $saldo = $pemasukan - $pengeluaran;

        $recentIn = DB::table('bos_transaksi')->whereRaw("LOWER(tipe) IN ('pemasukan','masuk','in')")->orderByDesc('tanggal')->orderByDesc('id')->limit(6)->get();
        $recentOut = DB::table('bos_transaksi')->whereRaw("LOWER(tipe) IN ('pengeluaran','keluar','out')")->orderByDesc('tanggal')->orderByDesc('id')->limit(6)->get();

        return view('pages.gtk.shared.dashboard', [
            'title' => 'Dashboard Bendahara BOS',
            'subtitle' => 'Pengelolaan transparansi pemasukan, belanja operasional sekolah, dan laporan realisasi dana BOS.',
            'cards' => [
                ['label' => 'Total Pemasukan BOS', 'value' => 'Rp ' . number_format($pemasukan, 0, ',', '.'), 'url' => url('gtk/bendahara-bos/pemasukan'), 'color' => 'text-success-600'],
                ['label' => 'Total Pengeluaran BOS', 'value' => 'Rp ' . number_format($pengeluaran, 0, ',', '.'), 'url' => url('gtk/bendahara-bos/pengeluaran'), 'color' => 'text-error-600'],
                ['label' => 'Saldo Tersedia', 'value' => 'Rp ' . number_format($saldo, 0, ',', '.'), 'url' => url('gtk/bendahara-bos/laporan'), 'color' => 'text-brand-600'],
                ['label' => 'Jumlah Transaksi', 'value' => DB::table('bos_transaksi')->count(), 'url' => url('gtk/bendahara-bos/laporan')],
            ],
            'quickLinks' => [
                ['label' => 'Catat Pemasukan BOS', 'url' => url('gtk/bendahara-bos/pemasukan')],
                ['label' => 'Catat Pengeluaran BOS', 'url' => url('gtk/bendahara-bos/pengeluaran')],
                ['label' => 'Laporan Keuangan BOS', 'url' => url('gtk/bendahara-bos/laporan')],
            ],
            'recentTable' => [
                'title' => 'Pemasukan BOS Terbaru',
                'viewAllUrl' => url('gtk/bendahara-bos/pemasukan'),
                'rows' => $recentIn,
                'columns' => [
                    ['key' => 'tanggal', 'label' => 'Tanggal', 'type' => 'date'],
                    ['key' => 'uraian', 'label' => 'Uraian', 'class' => 'font-semibold text-gray-800 dark:text-white'],
                    ['key' => 'jumlah', 'label' => 'Nominal', 'type' => 'money', 'align' => 'text-end'],
                ],
            ],
            'secondaryTable' => [
                'title' => 'Pengeluaran BOS Terbaru',
                'viewAllUrl' => url('gtk/bendahara-bos/pengeluaran'),
                'rows' => $recentOut,
                'columns' => [
                    ['key' => 'tanggal', 'label' => 'Tanggal', 'type' => 'date'],
                    ['key' => 'uraian', 'label' => 'Uraian', 'class' => 'font-semibold text-gray-800 dark:text-white'],
                    ['key' => 'jumlah', 'label' => 'Nominal', 'type' => 'money', 'align' => 'text-end'],
                ],
            ],
        ]);
    }

    public function listByType(Request $request, string $tipe)
    {
        $isMasuk = $tipe === 'pemasukan';
        $rows = DB::table('bos_transaksi')
            ->whereRaw($isMasuk ? "LOWER(tipe) IN ('pemasukan','masuk','in')" : "LOWER(tipe) IN ('pengeluaran','keluar','out')")
            ->when($request->filled('keyword'), fn ($q) => $q->where(fn ($sub) => $sub->where('uraian', 'like', '%' . trim($request->keyword) . '%')->orWhere('sumber_tujuan', 'like', '%' . trim($request->keyword) . '%')->orWhere('kategori', 'like', '%' . trim($request->keyword) . '%')))
            ->when($request->filled('tgl_awal'), fn ($q) => $q->where('tanggal', '>=', $request->tgl_awal))
            ->when($request->filled('tgl_akhir'), fn ($q) => $q->where('tanggal', '<=', $request->tgl_akhir))
            ->orderBy('tanggal', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(10)
            ->withQueryString();

        return view('pages.gtk.shared.crud_table', [
            'title' => $isMasuk ? 'Data Pemasukan Dana BOS' : 'Data Pengeluaran Dana BOS',
            'dateRangeFilter' => true,
            'rows' => $rows,
            'columns' => [
                ['key' => 'tanggal', 'label' => 'Tanggal'],
                ['key' => 'kategori', 'label' => 'Kategori', 'type' => 'badge'],
                ['key' => 'sumber_tujuan', 'label' => $isMasuk ? 'Sumber Dana' : 'Tujuan Belanja'],
                ['key' => 'uraian', 'label' => 'Uraian', 'class' => 'font-semibold text-gray-800 dark:text-white'],
                ['key' => 'jumlah', 'label' => 'Nominal', 'type' => 'money', 'align' => 'text-end'],
            ],
            'storeUrl' => url('gtk/bendahara-bos/store/' . $tipe),
            'updateUrlBase' => url('gtk/bendahara-bos/update'),
            'deleteUrlBase' => url('gtk/bendahara-bos/delete'),
            'addLabel' => $isMasuk ? 'Tambah Pemasukan' : 'Tambah Pengeluaran',
            'fields' => [
                ['name' => 'tanggal', 'label' => 'Tanggal', 'type' => 'date', 'default' => date('Y-m-d'), 'required' => true],
                ['name' => 'kategori', 'label' => 'Kategori', 'default' => $isMasuk ? 'BOS Reguler' : 'Operasional Sekolah', 'required' => true],
                ['name' => 'sumber_tujuan', 'label' => $isMasuk ? 'Sumber Dana' : 'Penerima / Tujuan', 'required' => true],
                ['name' => 'uraian', 'label' => 'Uraian Transaksi', 'type' => 'textarea', 'required' => true],
                ['name' => 'jumlah', 'label' => 'Nominal (Rp)', 'type' => 'number', 'required' => true],
            ],
        ]);
    }

    public function store(Request $request, string $tipe)
    {
        $request->validate(['tanggal' => 'required|date', 'uraian' => 'required', 'jumlah' => 'required|numeric|min:0']);
        DB::table('bos_transaksi')->insert([
            'tanggal' => $request->tanggal,
            'tipe' => $tipe === 'pemasukan' ? 'Pemasukan' : 'Pengeluaran',
            'kategori' => $request->kategori ?? 'BOS Reguler',
            'sumber_tujuan' => $request->sumber_tujuan,
            'uraian' => $request->uraian,
            'jumlah' => $request->jumlah,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return redirect()->back()->with('success', 'Transaksi BOS berhasil dicatat.');
    }

    public function update(Request $request, $id)
    {
        $request->validate(['tanggal' => 'required|date', 'uraian' => 'required', 'jumlah' => 'required|numeric|min:0']);
        DB::table('bos_transaksi')->where('id', $id)->update([
            'tanggal' => $request->tanggal,
            'kategori' => $request->kategori ?? 'BOS Reguler',
            'sumber_tujuan' => $request->sumber_tujuan,
            'uraian' => $request->uraian,
            'jumlah' => $request->jumlah,
            'updated_at' => now(),
        ]);
        return redirect()->back()->with('success', 'Transaksi BOS berhasil diperbarui.');
    }

    public function destroy($id)
    {
        DB::table('bos_transaksi')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Transaksi BOS dihapus.');
    }

    private function laporanQuery(Request $request)
    {
        return DB::table('bos_transaksi')
            ->when($request->filled('keyword'), fn ($q) => $q->where(fn ($sub) => $sub->where('uraian', 'like', '%' . trim($request->keyword) . '%')->orWhere('kategori', 'like', '%' . trim($request->keyword) . '%')))
            ->when($request->filled('tipe'), fn ($q) => $q->whereRaw('LOWER(tipe) = ?', [strtolower($request->tipe)]))
            ->when($request->filled('tgl_awal'), fn ($q) => $q->where('tanggal', '>=', $request->tgl_awal))
            ->when($request->filled('tgl_akhir'), fn ($q) => $q->where('tanggal', '<=', $request->tgl_akhir));
    }

    public function laporan(Request $request)
    {
        $base = $this->laporanQuery($request);
        $all = (clone $base)->get();
        $pemasukan = (float) $all->filter(fn ($r) => in_array(strtolower((string) $r->tipe), ['pemasukan', 'masuk', 'in'], true))->sum('jumlah');
        $pengeluaran = (float) $all->filter(fn ($r) => in_array(strtolower((string) $r->tipe), ['pengeluaran', 'keluar', 'out'], true))->sum('jumlah');
        $qs = $request->getQueryString() ? ('?' . $request->getQueryString()) : '';

        return view('pages.gtk.shared.crud_table', [
            'title' => 'Laporan Buku Kas Umum BOS',
            'dateRangeFilter' => true,
            'filters' => [
                ['name' => 'tipe', 'placeholder' => '-- Semua Jenis --', 'options' => ['Pemasukan' => 'Pemasukan', 'Pengeluaran' => 'Pengeluaran']],
            ],
            'headerActions' => [
                ['label' => 'Export Excel', 'url' => url('gtk/bendahara-bos/laporan/excel') . $qs],
                ['label' => 'Cetak Laporan (PDF)', 'url' => url('gtk/bendahara-bos/laporan/print') . $qs, 'target' => '_blank'],
            ],
            'summaryCards' => [
                ['label' => 'Total Pemasukan', 'value' => 'Rp ' . number_format($pemasukan, 0, ',', '.'), 'color' => 'text-success-600'],
                ['label' => 'Total Pengeluaran', 'value' => 'Rp ' . number_format($pengeluaran, 0, ',', '.'), 'color' => 'text-error-600'],
                ['label' => 'Saldo Akhir', 'value' => 'Rp ' . number_format($pemasukan - $pengeluaran, 0, ',', '.'), 'color' => 'text-brand-600'],
            ],
            'rows' => $base->orderBy('tanggal', 'desc')->orderBy('id', 'desc')->paginate(10)->withQueryString(),
            'columns' => [
                ['key' => 'tanggal', 'label' => 'Tanggal', 'type' => 'date'],
                ['key' => 'tipe', 'label' => 'Jenis', 'type' => 'badge'],
                ['key' => 'kategori', 'label' => 'Kategori'],
                ['key' => 'uraian', 'label' => 'Uraian', 'class' => 'font-semibold text-gray-800 dark:text-white'],
                ['key' => 'jumlah', 'label' => 'Nominal', 'type' => 'money', 'align' => 'text-end'],
            ],
        ]);
    }

    public function laporanPrint(Request $request)
    {
        $rows = $this->laporanQuery($request)->orderBy('tanggal', 'desc')->orderBy('id', 'desc')->get();
        $pemasukan = (float) $rows->filter(fn ($r) => in_array(strtolower((string) $r->tipe), ['pemasukan', 'masuk', 'in'], true))->sum('jumlah');
        $pengeluaran = (float) $rows->filter(fn ($r) => in_array(strtolower((string) $r->tipe), ['pengeluaran', 'keluar', 'out'], true))->sum('jumlah');

        return view('pages.shared.print_report', [
            'title' => 'Laporan Buku Kas Umum Dana BOS',
            'subtitle' => 'Rekapitulasi Pemasukan & Pengeluaran Dana BOS',
            'summary' => [
                ['label' => 'Total Pemasukan', 'value' => 'Rp ' . number_format($pemasukan, 0, ',', '.')],
                ['label' => 'Total Pengeluaran', 'value' => 'Rp ' . number_format($pengeluaran, 0, ',', '.')],
                ['label' => 'Saldo Akhir', 'value' => 'Rp ' . number_format($pemasukan - $pengeluaran, 0, ',', '.')],
            ],
            'rows' => $rows,
            'columns' => [
                ['key' => 'tanggal', 'label' => 'Tanggal', 'type' => 'date'],
                ['key' => 'tipe', 'label' => 'Jenis', 'align' => 'text-center'],
                ['key' => 'kategori', 'label' => 'Kategori'],
                ['key' => 'sumber_tujuan', 'label' => 'Sumber / Tujuan'],
                ['key' => 'uraian', 'label' => 'Uraian'],
                ['key' => 'jumlah', 'label' => 'Nominal', 'type' => 'money', 'align' => 'text-end'],
            ],
        ]);
    }

    public function laporanExcel(Request $request)
    {
        $rows = $this->laporanQuery($request)->orderBy('tanggal', 'desc')->orderBy('id', 'desc')->get();
        $data = $rows->map(fn ($r) => [
            format_tanggal_indo($r->tanggal),
            $r->tipe,
            $r->kategori ?: '-',
            $r->sumber_tujuan ?: '-',
            $r->uraian,
            (float) $r->jumlah,
        ])->all();

        return \App\Support\ExcelHelper::download(
            'laporan_kas_bos.xlsx',
            ['Tanggal', 'Jenis', 'Kategori', 'Sumber / Tujuan', 'Uraian', 'Nominal (Rp)'],
            $data,
            'Laporan BOS',
            'Laporan Buku Kas Umum Dana BOS'
        );
    }
}
