<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

trait ResolvesPortalContext
{
    protected function activeYear(): ?object
    {
        return active_school_year();
    }

    protected function resolveGtk(?Request $request = null): ?object
    {
        $user = auth()->user();
        if ($request && $request->filled('preview_gtk_id')) {
            $g = DB::table('gtk')->where('id', $request->preview_gtk_id)->first();
            if ($g) return $g;
        }
        if ($user && !empty($user->id_gtk)) {
            $g = DB::table('gtk')->where('id', $user->id_gtk)->first();
            if ($g) return $g;
        }
        if ($user) {
            if (\Illuminate\Support\Facades\Schema::hasColumn('gtk', 'user_id')) {
                $g = DB::table('gtk')->where('user_id', $user->id)->first();
                if ($g) return $g;
            }
            if (!empty($user->email)) {
                $g = DB::table('gtk')->whereRaw('LOWER(email) = ?', [strtolower(trim((string) $user->email))])->first();
                if ($g) return $g;
            }
            if (!empty($user->name)) {
                $g = DB::table('gtk')->whereRaw('LOWER(nama) = ?', [strtolower(trim((string) $user->name))])->first();
                if ($g) return $g;
            }
        }
        if (!$user || $user->isAdmin()) {
            return DB::table('gtk')->orderBy('id', 'asc')->first();
        }
        return null;
    }

    protected function resolveWaliKelas(?Request $request = null): ?object
    {
        $activeYear = $this->activeYear();
        if ($request && $request->filled('kelas_id')) {
            $k = DB::table('kelas')->where('id', $request->kelas_id)->first();
            if ($k) return $k;
        }
        $gtk = $this->resolveGtk($request);
        if ($gtk) {
            $k = DB::table('kelas')
                ->where('wali_kelas_id', $gtk->id)
                ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
                ->first();
            if ($k) return $k;
        }
        return DB::table('kelas')
            ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->first() ?? DB::table('kelas')->first();
    }

    protected function resolveSiswa(?Request $request = null): ?object
    {
        $user = auth()->user();
        if ($request && $request->filled('preview_siswa_id')) {
            $s = DB::table('siswa')->where('id', $request->preview_siswa_id)->first();
            if ($s) return $s;
        }
        if ($user) {
            $s = \App\Services\PhotoSyncService::resolveActiveSiswaForUser($user);
            if ($s) return $s;
        }
        return DB::table('siswa')->where('status', 'Aktif')->orderBy('id', 'asc')->first()
            ?? DB::table('siswa')->first();
    }
}
