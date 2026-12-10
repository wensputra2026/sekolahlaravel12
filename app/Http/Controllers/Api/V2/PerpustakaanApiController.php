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
        if ($code === '' || strlen($code) > 100) {
            return $this->fail('Kode barcode / QR tidak valid (maksimal 100 karakter).', 422);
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
        $user = $request->user();
        $allowedRoles = array_column($user->getAvailableRoles(), 'slug');
        $canManageLibrary = $user->isAdmin()
            || in_array('perpustakaan', $allowedRoles, true)
            || in_array('tata-usaha', $allowedRoles, true)
            || in_array('kepala-sekolah', $allowedRoles, true);

        if (!$canManageLibrary) {
            ActivityLogService::log('perpus_akses_ditolak', "Upaya transaksi perpustakaan tanpa hak akses oleh {$user->name}", $user, $request);
            return $this->fail('Anda tidak memiliki izin petugas perpustakaan untuk memproses sirkulasi buku.', 403);
        }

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

        $cfg = Schema::hasTable('perpus_pengaturan') ? DB::table('perpus_pengaturan')->first() : null;

        // Atomic transaction with pessimistic row lock prevents race conditions & negative stock
        $txResult = DB::transaction(function () use ($v, $kb, $anggota, $cfg) {
            $buku = DB::table('perpus_buku')
                ->where('kode_buku', $kb)
                ->orWhere('isbn', $kb)
                ->lockForUpdate()
                ->first();

            if (!$buku) {
                return ['ok' => false, 'status' => 404, 'message' => "Buku dengan kode/ISBN \"{$kb}\" tidak ditemukan."];
            }

            if ($v['mode'] === 'pinjam') {
                if ((int) ($buku->stok ?? 0) <= 0) {
                    return ['ok' => false, 'status' => 422, 'message' => "Stok buku \"{$buku->judul}\" sedang kosong."];
                }

                $alreadyBorrowed = DB::table('perpus_peminjaman')
                    ->where('anggota_id', $anggota->id)
                    ->where('buku_id', $buku->id)
                    ->whereIn('status', ['Dipinjam', 'dipinjam', 'Active', 'terlambat', 'Terlambat'])
                    ->exists();

                if ($alreadyBorrowed) {
                    return ['ok' => false, 'status' => 422, 'message' => "{$anggota->nama} masih memiliki pinjaman aktif untuk buku \"{$buku->judul}\"."];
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

                return [
                    'ok' => true,
                    'mode' => 'pinjam',
                    'buku_judul' => (string) $buku->judul,
                    'message' => "Peminjaman buku \"{$buku->judul}\" oleh {$anggota->nama} berhasil dicatat.",
                ];
            }

            $loan = DB::table('perpus_peminjaman')
                ->where('anggota_id', $anggota->id)
                ->where('buku_id', $buku->id)
                ->whereIn('status', ['Dipinjam', 'dipinjam', 'Active', 'terlambat', 'Terlambat'])
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if (!$loan) {
                return ['ok' => false, 'status' => 404, 'message' => "Tidak ditemukan pinjaman aktif buku \"{$buku->judul}\" oleh {$anggota->nama}."];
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

            return [
                'ok' => true,
                'mode' => 'kembali',
                'denda' => $denda,
                'buku_judul' => (string) $buku->judul,
                'message' => $msg,
            ];
        });

        if (!$txResult['ok']) {
            return $this->fail($txResult['message'], (int) $txResult['status']);
        }

        if ($txResult['mode'] === 'pinjam') {
            ActivityLogService::log('perpus_pinjam_mobile', "Meminjamkan {$txResult['buku_judul']} ke {$anggota->nama}", $user, $request);
            return $this->ok(null, $txResult['message']);
        }

        ActivityLogService::log('perpus_kembali_mobile', $txResult['message'], $user, $request);
        return $this->ok(['denda' => $txResult['denda']], $txResult['message']);
    }
}
