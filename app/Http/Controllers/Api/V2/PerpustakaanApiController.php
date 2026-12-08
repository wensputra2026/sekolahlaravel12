<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Api\V2\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Services\ActivityLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PerpustakaanApiController extends Controller
{
    use ApiResponse;

    public function lookup(Request $request): JsonResponse
    {
        $code = trim((string) ($request->input('code') ?: $request->input('kode') ?: ''));
        if ($code === '') {
            return $this->fail('Kode barcode / QR tidak boleh kosong.', 422);
        }

        $buku = Schema::hasTable('perpus_buku')
            ? DB::table('perpus_buku')
                ->where('kode_buku', $code)
                ->orWhere('isbn', $code)
                ->orWhere('judul', 'like', "%{$code}%")
                ->first()
            : null;

        $anggota = Schema::hasTable('perpus_anggota')
            ? DB::table('perpus_anggota')
                ->where('nomor_anggota', $code)
                ->orWhere('nama', 'like', "%{$code}%")
                ->first()
            : null;

        if (!$buku && !$anggota) {
            return $this->fail("Barcode \"{$code}\" tidak ditemukan pada katalog buku atau data anggota perpustakaan.", 404);
        }

        return $this->ok([
            'code' => $code,
            'buku' => $buku ? [
                'id' => (int) $buku->id,
                'kode_buku' => (string) ($buku->kode_buku ?? ''),
                'isbn' => $buku->isbn ?? null,
                'judul' => (string) ($buku->judul ?? ''),
                'pengarang' => $buku->pengarang ?? null,
                'stok' => (int) ($buku->stok ?? 0),
            ] : null,
            'anggota' => $anggota ? [
                'id' => (int) $anggota->id,
                'nomor_anggota' => (string) ($anggota->nomor_anggota ?? ''),
                'nama' => (string) ($anggota->nama ?? ''),
                'jenis' => $anggota->jenis ?? null,
            ] : null,
        ]);
    }

    public function transaksi(Request $request): JsonResponse
    {
        $v = $request->validate([
            'mode' => 'required|in:pinjam,kembali',
            'kode_anggota' => 'required|string|max:100',
            'kode_buku' => 'required|string|max:100',
        ]);

        if (!Schema::hasTable('perpus_anggota') || !Schema::hasTable('perpus_buku') || !Schema::hasTable('perpus_peminjaman')) {
            return $this->fail('Modul perpustakaan belum siap di database.', 500);
        }

        $ka = trim($v['kode_anggota']);
        $kb = trim($v['kode_buku']);

        $anggota = DB::table('perpus_anggota')
            ->where('nomor_anggota', $ka)
            ->orWhere('nama', 'like', "%{$ka}%")
            ->first();
        if (!$anggota) {
            return $this->fail("Anggota dengan kode \"{$ka}\" tidak ditemukan.", 404);
        }

        $buku = DB::table('perpus_buku')
            ->where('kode_buku', $kb)
            ->orWhere('isbn', $kb)
            ->first();
        if (!$buku) {
            return $this->fail("Buku dengan kode/ISBN \"{$kb}\" tidak ditemukan.", 404);
        }

        $cfg = Schema::hasTable('perpus_pengaturan') ? DB::table('perpus_pengaturan')->first() : null;

        if ($v['mode'] === 'pinjam') {
            if ((int) ($buku->stok ?? 0) <= 0) {
                return $this->fail("Stok buku \"{$buku->judul}\" sedang kosong.", 422);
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

            ActivityLogService::log('perpus_pinjam_mobile', "Meminjamkan {$buku->judul} ke {$anggota->nama}", $request->user(), $request);

            return $this->ok(null, "Peminjaman buku \"{$buku->judul}\" oleh {$anggota->nama} berhasil dicatat.");
        }

        $loan = DB::table('perpus_peminjaman')
            ->where('anggota_id', $anggota->id)
            ->where('buku_id', $buku->id)
            ->whereIn('status', ['Dipinjam', 'dipinjam', 'Active', 'terlambat', 'Terlambat'])
            ->orderByDesc('id')
            ->first();

        if (!$loan) {
            return $this->fail("Tidak ditemukan pinjaman aktif buku \"{$buku->judul}\" oleh {$anggota->nama}.", 404);
        }

        $dueDate = \Carbon\Carbon::parse($loan->tgl_kembali_seharusnya)->startOfDay();
        $today = now()->startOfDay();
        $lateDays = $today->gt($dueDate) ? $dueDate->diffInDays($today) : 0;
        $denda = $lateDays * max(0, (int) ($cfg->denda_per_hari ?? 500));

        DB::table('perpus_peminjaman')->where('id', $loan->id)->update([
            'status' => 'Dikembalikan',
            'tgl_kembali_aktual' => now()->toDateString(),
            'denda' => $denda,
            'updated_at' => now(),
        ]);
        DB::table('perpus_buku')->where('id', $buku->id)->increment('stok');

        $msg = "Pengembalian buku \"{$buku->judul}\" dari {$anggota->nama} berhasil diproses.";
        if ($denda > 0) {
            $msg .= ' Denda: Rp ' . number_format($denda, 0, ',', '.');
        }

        ActivityLogService::log('perpus_kembali_mobile', $msg, $request->user(), $request);

        return $this->ok(['denda' => $denda], $msg);
    }
}
