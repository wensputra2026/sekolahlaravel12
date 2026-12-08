<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\Alumni;

class AkademikController extends Controller
{
    // Pindah Kelas (Move class within current academic year)
    public function pindah_kelas(Request $request)
    {
        $id_kelas_asal = $request->query('id_kelas_asal');

        $activeYear = active_school_year();
        
        $kelasQuery = DB::table('kelas')->orderBy('nama', 'asc');
        if ($activeYear) {
            $kelasQuery->where('tahun_ajaran_id', $activeYear->id);
        }
        $kelas = $kelasQuery->get();

        $siswa = [];
        if ($id_kelas_asal) {
            $siswa = DB::table('siswa')
                ->where('id_kelas', $id_kelas_asal)
                ->where('status', 'Aktif')
                ->orderBy('nama', 'asc')
                ->get();
        }

        return view('pages.admin.akademik.pindah_kelas', [
            'title' => 'Pindah Kelas',
            'kelas' => $kelas,
            'siswa' => $siswa,
            'id_kelas_asal' => $id_kelas_asal,
            'activeYear' => $activeYear,
        ]);
    }

    public function process_pindah_kelas(Request $request)
    {
        $siswaIds = $request->input('siswa_ids', []);
        $id_kelas_tujuan = $request->input('id_kelas_tujuan');

        if (empty($siswaIds) || empty($id_kelas_tujuan)) {
            return redirect()->back()->with('error', 'Pilih minimal satu siswa dan kelas tujuan!');
        }

        $kelasTujuan = DB::table('kelas')->where('id', $id_kelas_tujuan)->first();
        if (!$kelasTujuan) {
            return redirect()->back()->with('error', 'Kelas tujuan tidak ditemukan!');
        }

        DB::table('siswa')
            ->whereIn('id', $siswaIds)
            ->update([
                'id_kelas' => $id_kelas_tujuan,
                'rombel_saat_ini' => $kelasTujuan->nama,
                'updated_at' => now(),
            ]);

        return redirect()->back()->with('success', count($siswaIds) . ' siswa berhasil dipindahkan ke kelas ' . $kelasTujuan->nama . '.');
    }

    // Kenaikan Kelas & Kelulusan
    public function kenaikan_kelas(Request $request)
    {
        $id_kelas_asal = $request->query('id_kelas_asal');

        $kelas = DB::table('kelas')
            ->leftJoin('school_years', 'school_years.id', '=', 'kelas.tahun_ajaran_id')
            ->select('kelas.*', 'school_years.year', 'school_years.semester', DB::raw('(SELECT COUNT(*) FROM siswa WHERE siswa.id_kelas = kelas.id AND siswa.status = "Aktif") as total_siswa'))
            ->orderBy('school_years.id', 'desc')
            ->orderBy('kelas.nama', 'asc')
            ->get();

        $tahun_ajaran = DB::table('school_years')->orderBy('year', 'desc')->get();

        $siswa = [];
        if (!empty($id_kelas_asal)) {
            $siswa = DB::table('siswa')
                ->where('id_kelas', $id_kelas_asal)
                ->where('status', 'Aktif')
                ->orderBy('nama', 'asc')
                ->get();
        }

        return view('pages.admin.akademik.kenaikan_kelas', [
            'title' => 'Kenaikan Kelas & Kelulusan',
            'kelas' => $kelas,
            'tahun_ajaran' => $tahun_ajaran,
            'siswa' => $siswa,
            'id_kelas_asal' => $id_kelas_asal,
        ]);
    }

    public function process_kenaikan_kelas(Request $request)
    {
        $siswaIds = $request->input('siswa_ids', []);
        $action = $request->input('action'); // 'naik', 'tinggal', 'lulus'
        $id_kelas_tujuan = $request->input('id_kelas_tujuan');
        $id_tahun_ajaran = $request->input('id_tahun_ajaran');

        if (empty($siswaIds)) {
            return redirect()->back()->with('error', 'Tidak ada siswa yang dipilih!');
        }

        $count = 0;

        if ($action === 'lulus') {
            foreach ($siswaIds as $id) {
                $siswa = DB::table('siswa')->where('id', $id)->first();
                if (!$siswa) continue;

                // Mark current siswa as Lulus
                DB::table('siswa')->where('id', $id)->update([
                    'status' => 'Lulus',
                    'updated_at' => now(),
                ]);
                if (\Illuminate\Support\Facades\Schema::hasTable('guru_wali_penugasan')) {
                    DB::table('guru_wali_penugasan')
                        ->where('siswa_id', $id)
                        ->where('status', 'aktif')
                        ->update([
                            'status' => 'lulus',
                            'tanggal_selesai' => now()->toDateString(),
                            'alasan_perubahan' => 'Peserta didik lulus',
                            'updated_at' => now(),
                        ]);
                }

                // Check or insert into alumni table
                $existingAlumni = DB::table('alumni')->where('nipd', $siswa->nipd)->first();
                if (!$existingAlumni) {
                    $alumniId = DB::table('alumni')->insertGetId([
                        'nipd' => $siswa->nipd,
                        'nisn' => $siswa->nisn,
                        'nama' => $siswa->nama,
                        'jk' => $siswa->jk,
                        'tempat_lahir' => $siswa->tempat_lahir,
                        'tanggal_lahir' => $siswa->tanggal_lahir,
                        'nik' => $siswa->nik,
                        'agama' => $siswa->agama,
                        'alamat' => $siswa->alamat,
                        'hp' => $siswa->no_telp ?? $siswa->hp ?? null,
                        'email' => $siswa->email,
                        'keluar_karena' => 'Lulus',
                        'tanggal_keluar' => now()->toDateString(),
                        'keterangan' => 'Lulus Tahun Ajaran ID ' . $id_tahun_ajaran,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    // Record history in alumni_kelas_history if available
                    if (DB::getSchemaBuilder()->hasTable('alumni_kelas_history')) {
                        $allHist = DB::table('siswa')
                            ->leftJoin('kelas', 'kelas.id', '=', 'siswa.id_kelas')
                            ->leftJoin('school_years', 'school_years.id', '=', 'siswa.school_year_id')
                            ->leftJoin('gtk', 'gtk.id', '=', 'kelas.wali_kelas_id')
                            ->where('siswa.nipd', $siswa->nipd)
                            ->select('siswa.id_kelas', 'kelas.nama as nama_kelas', 'siswa.school_year_id', 'school_years.year as tahun_ajaran', 'school_years.semester', 'gtk.nama as nama_wali', 'siswa.tingkat')
                            ->get();

                        foreach ($allHist as $sh) {
                            DB::table('alumni_kelas_history')->insert([
                                'alumni_id' => $alumniId,
                                'kelas_id' => $sh->id_kelas,
                                'nama_kelas' => $sh->nama_kelas ?? '-',
                                'tahun_ajaran_id' => $sh->school_year_id,
                                'tahun_ajaran' => $sh->tahun_ajaran ?? '-',
                                'tingkat' => $sh->tingkat ?? '-',
                                'semester' => $sh->semester ?? '1',
                                'wali_kelas' => $sh->nama_wali ?? '-',
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }
                $count++;
            }

            if ($id_tahun_ajaran) {
                $targetYearObj = TahunAjaran::find($id_tahun_ajaran);
                if ($targetYearObj) {
                    app(\App\Services\GuruWaliService::class)->inheritContinuityForYear($targetYearObj, auth()->id());
                }
            }
        } elseif ($action === 'naik' || $action === 'tinggal') {
            if (empty($id_kelas_tujuan)) {
                return redirect()->back()->with('error', 'Pilih kelas tujuan!');
            }

            $kelasTujuan = DB::table('kelas')->where('id', $id_kelas_tujuan)->first();
            if (!$kelasTujuan) {
                return redirect()->back()->with('error', 'Kelas tujuan tidak ditemukan!');
            }

            foreach ($siswaIds as $id) {
                $siswa = DB::table('siswa')->where('id', $id)->first();
                if (!$siswa) continue;

                // Check if already in target school year
                $exists = DB::table('siswa')
                    ->where('nipd', $siswa->nipd)
                    ->where('school_year_id', $id_tahun_ajaran)
                    ->first();

                if ($exists) {
                    DB::table('siswa')->where('id', $exists->id)->update([
                        'id_kelas' => $id_kelas_tujuan,
                        'rombel_saat_ini' => $kelasTujuan->nama,
                        'status' => 'Aktif',
                        'updated_at' => now(),
                    ]);
                } else {
                    $newData = (array)$siswa;
                    unset($newData['id']);
                    $newData['id_kelas'] = $id_kelas_tujuan;
                    $newData['rombel_saat_ini'] = $kelasTujuan->nama;
                    $newData['school_year_id'] = $id_tahun_ajaran;
                    $newData['status'] = 'Aktif';
                    $newData['created_at'] = now();
                    $newData['updated_at'] = now();

                    DB::table('siswa')->insert($newData);
                }
                $count++;
            }

            if ($id_tahun_ajaran) {
                $targetYearObj = TahunAjaran::find($id_tahun_ajaran);
                if ($targetYearObj) {
                    app(\App\Services\GuruWaliService::class)->inheritContinuityForYear($targetYearObj, auth()->id());
                }
            }
        }

        return redirect()->back()->with('success', $count . ' siswa berhasil diproses.');
    }
}
