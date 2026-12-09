<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PortalNotificationService
{
    /**
     * Collect real-time contextual notifications for the logged-in user.
     *
     * Each item: [
     *   'type' => 'success'|'warning'|'error'|'info',
     *   'title' => string,
     *   'desc' => string,
     *   'tag' => string,
     *   'badge' => string,
     *   'url' => string,
     *   'action_label' => string,
     *   'time' => string,
     * ]
     */
    public function forCurrentUser(): array
    {
        $user = auth()->user();
        if (!$user) {
            return [];
        }

        $role = strtolower(session('current_role', $user->role ?? 'admin'));
        return $this->forUser($user, $role);
    }

    public function forUser($user, ?string $role = null): array
    {
        if (!$user) {
            return [];
        }

        $role = strtolower(trim((string) ($role ?? $user->role ?? 'admin')));
        $isAdmin = in_array($role, ['admin', 'operator', 'superadmin'], true);
        $isSiswa = ($role === 'siswa');
        $now = now();
        $today = $now->toDateString();
        $nowTime = $now->format('H:i:s');
        $hariMap = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
        $hariIni = $hariMap[(int) $now->format('N')] ?? 'Senin';
        $activeYear = function_exists('official_school_year') ? official_school_year() : null;
        $activeYearId = $activeYear?->id;

        $jamPulangMulai = '13:00:00';
        try {
            if (Schema::hasTable('absensi_settings')) {
                $absSetting = DB::table('absensi_settings')->orderByDesc('id')->first();
                if (!empty($absSetting->jam_pulang_mulai)) {
                    $jamPulangMulai = (string) $absSetting->jam_pulang_mulai;
                }
            }
        } catch (\Throwable) {
        }

        $items = [];

        try {
            // 1. Admin / Operator notifications
            if ($isAdmin) {
                if (Schema::hasTable('ppdb_registrations')) {
                    $cnt = DB::table('ppdb_registrations')->whereIn('status', ['Pending', 'Menunggu', 'Baru', 'Verifikasi'])->count();
                    if ($cnt > 0) {
                        $items[] = [
                            'type' => 'info',
                            'title' => "{$cnt} Pendaftar PPDB Menunggu Verifikasi",
                            'desc' => 'Terdapat berkas calon peserta didik baru yang perlu diverifikasi status seleksinya.',
                            'tag' => 'PPDB',
                            'badge' => 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400',
                            'url' => url('admin/ppdb/registrations'),
                            'action_label' => 'Verifikasi PPDB',
                            'time' => 'Hari ini',
                        ];
                    }
                }
                if (Schema::hasTable('perubahan_identitas_siswa')) {
                    $cnt = DB::table('perubahan_identitas_siswa')->whereIn('status', ['Menunggu', 'Pending'])->count();
                    if ($cnt > 0) {
                        $items[] = [
                            'type' => 'warning',
                            'title' => "{$cnt} Permintaan Perubahan Data Siswa",
                            'desc' => 'Pengajuan perbaikan identitas siswa dari wali kelas menunggu persetujuan.',
                            'tag' => 'Data Siswa',
                            'badge' => 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400',
                            'url' => url('admin/perubahan_data'),
                            'action_label' => 'Tinjau Pengajuan',
                            'time' => 'Perlu tindakan',
                        ];
                    }
                }
                if (Schema::hasTable('perangkat_pembelajaran')) {
                    $cnt = DB::table('perangkat_pembelajaran')->whereIn('status', ['Menunggu', 'Pending', 'Submitted'])->count();
                    if ($cnt > 0) {
                        $items[] = [
                            'type' => 'info',
                            'title' => "{$cnt} Perangkat Ajar Belum Diverifikasi",
                            'desc' => 'Dokumen perangkat pembelajaran guru menunggu review Wakasek Kurikulum.',
                            'tag' => 'Kurikulum',
                            'badge' => 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400',
                            'url' => url('admin/kurikulum/verifikasi_perangkat'),
                            'action_label' => 'Buka Verifikasi',
                            'time' => 'Menunggu',
                        ];
                    }
                }
                if (Schema::hasTable('contact_messages')) {
                    $cnt = DB::table('contact_messages')->whereRaw("LOWER(COALESCE(status,'')) IN ('unread','baru','belum dibaca','0','')")->count();
                    if ($cnt > 0) {
                        $items[] = [
                            'type' => 'error',
                            'title' => "{$cnt} Pesan Hubungi Kami Belum Dibaca",
                            'desc' => 'Pesan pengunjung dari halaman publik belum ditandai dibaca.',
                            'tag' => 'Kontak',
                            'badge' => 'bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-400',
                            'url' => url('admin/kontak'),
                            'action_label' => 'Baca Pesan',
                            'time' => 'Baru',
                        ];
                    }
                }
                if (Schema::hasTable('comments')) {
                    $cnt = DB::table('comments')->whereIn('status', ['Pending', 'Menunggu', 'Draft'])->count();
                    if ($cnt > 0) {
                        $items[] = [
                            'type' => 'info',
                            'title' => "{$cnt} Komentar Menunggu Moderasi",
                            'desc' => 'Komentar pengunjung pada artikel berita/blog menunggu persetujuan.',
                            'tag' => 'Publikasi',
                            'badge' => 'bg-theme-purple-500/10 text-theme-purple-500',
                            'url' => url('admin/komentar'),
                            'action_label' => 'Moderasi',
                            'time' => 'Menunggu',
                        ];
                    }
                }
            }

            // 2. GTK / Guru personal & tugas tambahan notifications
            if (!$isAdmin && !$isSiswa) {
                $gtk = $this->resolveGtkForUser($user);

                if ($gtk) {
                    $isDinasLuar = Schema::hasTable('dinas_luar')
                        && DB::table('dinas_luar')
                            ->where('id_gtk', $gtk->id)
                            ->where('tanggal_mulai', '<=', $today)
                            ->where('tanggal_selesai', '>=', $today)
                            ->exists();

                    // 2a. Pengingat Belum Absen Masuk & Pulang Hari Ini (Senin - Jumat, 5 hari sekolah)
                    if (Schema::hasTable('absensi') && !in_array($hariIni, ['Sabtu', 'Minggu'], true) && !$isDinasLuar) {
                        $hasAnyToday = DB::table('absensi')
                            ->where('id_gtk', $gtk->id)
                            ->where('tanggal', $today)
                            ->exists();

                        if (!$hasAnyToday) {
                            $items[] = [
                                'notif_key' => "gtk_absen_masuk_{$today}_{$gtk->id}",
                                'type' => 'warning',
                                'title' => 'Anda Belum Absen Masuk Hari Ini',
                                'desc' => 'Presensi masuk tanggal ' . format_tanggal_indo($today) . ' belum tercatat. Segera lakukan absensi mandiri.',
                                'tag' => 'Absensi',
                                'badge' => 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400',
                                'url' => url('gtk/absensi'),
                                'action_label' => 'Absen Sekarang',
                                'time' => 'Hari ini',
                            ];
                        } elseif ($nowTime >= $jamPulangMulai) {
                            $hasMasuk = DB::table('absensi')
                                ->where('id_gtk', $gtk->id)
                                ->where('tanggal', $today)
                                ->where('jenis', 'Masuk')
                                ->exists();
                            $hasPulang = DB::table('absensi')
                                ->where('id_gtk', $gtk->id)
                                ->where('tanggal', $today)
                                ->where('jenis', 'Pulang')
                                ->exists();
                            if ($hasMasuk && !$hasPulang) {
                                $items[] = [
                                    'notif_key' => "gtk_absen_pulang_{$today}_{$gtk->id}",
                                    'type' => 'warning',
                                    'title' => 'Pengingat Absen Pulang Hari Ini',
                                    'desc' => 'Jam kerja hari ini sudah memasuki waktu pulang. Jangan lupa melakukan presensi pulang sebelum meninggalkan sekolah.',
                                    'tag' => 'Absensi',
                                    'badge' => 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400',
                                    'url' => url('gtk/absensi'),
                                    'action_label' => 'Absen Pulang',
                                    'time' => 'Sore ini',
                                ];
                            }
                        }
                    }

                    // 2b. Pengingat Jadwal Mengajar Hari Ini & Jurnal Belum Diisi (difilter ke Tahun Ajaran aktif)
                    if (Schema::hasTable('jadwal_pelajaran') && Schema::hasTable('guru_mapel')) {
                        $todaySchedules = DB::table('jadwal_pelajaran')
                            ->join('guru_mapel', 'guru_mapel.id', '=', 'jadwal_pelajaran.guru_mapel_id')
                            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
                            ->leftJoin('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
                            ->where('guru_mapel.gtk_id', $gtk->id)
                            ->when($activeYearId && Schema::hasColumn('guru_mapel', 'tahun_ajaran_id'), fn ($q) => $q->where('guru_mapel.tahun_ajaran_id', $activeYearId))
                            ->where('jadwal_pelajaran.hari', $hariIni)
                            ->select('jadwal_pelajaran.id', 'jadwal_pelajaran.jam_mulai', 'jadwal_pelajaran.jam_selesai', 'mata_pelajaran.nama as nama_mapel', 'kelas.nama as nama_kelas')
                            ->orderBy('jadwal_pelajaran.jam_mulai')
                            ->get();

                        foreach ($todaySchedules->take(6) as $sch) {
                            $mulai = substr((string) ($sch->jam_mulai ?? ''), 0, 5);
                            $selesai = substr((string) ($sch->jam_selesai ?? ''), 0, 5);
                            $isOngoing = $nowTime >= ($sch->jam_mulai ?? '00:00:00') && $nowTime <= ($sch->jam_selesai ?? '23:59:59');
                            $isSoon = false;
                            if (!empty($sch->jam_mulai)) {
                                $startSec = strtotime($today . ' ' . $sch->jam_mulai);
                                $nowSec = strtotime($today . ' ' . $nowTime);
                                if ($startSec !== false && $nowSec !== false) {
                                    $diffMin = ($startSec - $nowSec) / 60;
                                    $isSoon = $diffMin > 0 && $diffMin <= 15;
                                }
                            }
                            $prefix = $isSoon
                                ? 'Segera Masuk Kelas: '
                                : ($isOngoing ? 'Sedang Berlangsung: ' : 'Jadwal Mengajar Hari Ini: ');
                            $items[] = [
                                'notif_key' => "gtk_jadwal_{$today}_{$sch->id}" . ($isSoon ? '_soon' : ($isOngoing ? '_live' : '')),
                                'type' => ($isOngoing || $isSoon) ? 'warning' : 'info',
                                'title' => $prefix . ($sch->nama_mapel ?: 'Mapel'),
                                'desc' => 'Anda dijadwalkan masuk mengajar di kelas ' . ($sch->nama_kelas ?: '-') . " pukul {$mulai} - {$selesai}.",
                                'tag' => 'Jadwal KBM',
                                'badge' => 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400',
                                'url' => url('gtk/jurnal/create'),
                                'action_label' => 'Isi Jurnal KBM',
                                'time' => "{$hariIni}, {$mulai}",
                            ];
                        }

                        if ($todaySchedules->isNotEmpty() && Schema::hasTable('jurnal_mengajar')) {
                            $jurnalToday = DB::table('jurnal_mengajar')
                                ->where('gtk_id', $gtk->id)
                                ->where('tanggal', $today)
                                ->count();
                            if ($jurnalToday === 0) {
                                $items[] = [
                                    'notif_key' => "gtk_jurnal_empty_{$today}_{$gtk->id}",
                                    'type' => 'warning',
                                    'title' => 'Jurnal Mengajar Hari Ini Belum Diisi',
                                    'desc' => 'Anda memiliki ' . $todaySchedules->count() . ' sesi mengajar hari ini (' . $hariIni . '), namun belum ada catatan jurnal KBM.',
                                    'tag' => 'Jurnal KBM',
                                    'badge' => 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400',
                                    'url' => url('gtk/jurnal/create'),
                                    'action_label' => 'Buat Jurnal',
                                    'time' => 'Hari ini',
                                ];
                            }
                        }
                    }

                    // 2c. Pemberitahuan Wakasek Kurikulum: Perangkat Ajar Diterima / Ditolak
                    if (Schema::hasTable('perangkat_pembelajaran')) {
                        $recentVerifications = DB::table('perangkat_pembelajaran')
                            ->where('gtk_id', $gtk->id)
                            ->whereIn('status', ['Approved', 'Disetujui', 'Valid', 'Rejected', 'Ditolak', 'Revisi'])
                            ->orderByDesc('updated_at')
                            ->limit(4)
                            ->get();

                        foreach ($recentVerifications as $pp) {
                            $isApproved = in_array($pp->status, ['Approved', 'Disetujui', 'Valid'], true);
                            $catatan = $pp->catatan_kurikulum ?? $pp->catatan_verifikasi ?? $pp->catatan ?? '';
                            $items[] = [
                                'type' => $isApproved ? 'success' : 'error',
                                'title' => 'Perangkat Ajar ' . ($isApproved ? 'Disetujui' : 'Perlu Revisi / Ditolak') . ' Wakasek Kurikulum',
                                'desc' => ($pp->jenis_perangkat ?: 'Perangkat Pembelajaran') . ($catatan ? ' — Catatan: ' . $catatan : ($isApproved ? ' telah diverifikasi dan disetujui.' : ' mohon segera diperbaiki dan diunggah ulang.')),
                                'tag' => 'Kurikulum',
                                'badge' => $isApproved
                                    ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400'
                                    : 'bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-400',
                                'url' => url('gtk/perangkat'),
                                'action_label' => 'Lihat Perangkat',
                                'time' => !empty($pp->updated_at) ? format_tanggal_indo($pp->updated_at) : 'Terbaru',
                            ];
                        }
                    }
                }

                // 2d. Tugas tambahan specific alerts
                if ($role === 'tata-usaha' && Schema::hasTable('perubahan_identitas_siswa')) {
                    $cnt = DB::table('perubahan_identitas_siswa')->whereIn('status', ['Menunggu', 'Pending'])->count();
                    if ($cnt > 0) {
                        $items[] = [
                            'type' => 'warning',
                            'title' => "{$cnt} Pengajuan Perubahan Data Siswa",
                            'desc' => 'Menunggu tindak lanjut dari Tata Usaha.',
                            'tag' => 'Tata Usaha',
                            'badge' => 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400',
                            'url' => url('gtk/tata-usaha/perubahan-data'),
                            'action_label' => 'Proses Data',
                            'time' => 'Menunggu',
                        ];
                    }
                }
                if (in_array($role, ['kurikulum', 'kepala-sekolah'], true) && Schema::hasTable('perangkat_pembelajaran')) {
                    $cnt = DB::table('perangkat_pembelajaran')->whereIn('status', ['Menunggu', 'Pending', 'Submitted'])->count();
                    if ($cnt > 0) {
                        $items[] = [
                            'type' => 'info',
                            'title' => "{$cnt} Perangkat Pembelajaran Menunggu Verifikasi",
                            'desc' => 'Perlu supervisi dan validasi dokumen perangkat ajar guru.',
                            'tag' => 'Kurikulum',
                            'badge' => 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400',
                            'url' => url($role === 'kepala-sekolah' ? 'gtk/kepala-sekolah/supervisi-akademik' : 'gtk/kurikulum/verifikasi_perangkat'),
                            'action_label' => 'Periksa Sekarang',
                            'time' => 'Menunggu',
                        ];
                    }
                }
            }

            // 3. Perpustakaan overdue books
            if (($isAdmin || $role === 'perpustakaan') && Schema::hasTable('perpus_peminjaman')) {
                $overdue = DB::table('perpus_peminjaman')
                    ->whereIn('status', ['Dipinjam', 'dipinjam', 'Active'])
                    ->whereDate('tgl_kembali_seharusnya', '<', $today)
                    ->count();
                if ($overdue > 0) {
                    $items[] = [
                        'type' => 'error',
                        'title' => "{$overdue} Buku Perpustakaan Lewat Jatuh Tempo",
                        'desc' => 'Peminjaman buku telah melewati batas waktu pengembalian.',
                        'tag' => 'Perpustakaan',
                        'badge' => 'bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-400',
                        'url' => url('gtk/perpustakaan/kembali'),
                        'action_label' => 'Lihat Pengembalian',
                        'time' => 'Jatuh tempo',
                    ];
                }
            }

            // 4. Siswa notifications
            if ($isSiswa) {
                $activeSiswa = \App\Services\PhotoSyncService::resolveActiveSiswaForUser($user);
                $siswaId = $activeSiswa?->id ?: (session('siswa_id') ?: ($user->id_siswa ?? ($user->siswa_id ?? null)));
                $candidateSiswaIds = $siswaId ? [(int) $siswaId] : [];
                if ($activeSiswa && !empty($activeSiswa->nisn) && Schema::hasTable('siswa')) {
                    $sameIds = DB::table('siswa')->where('nisn', $activeSiswa->nisn)->pluck('id')->map(fn ($v) => (int) $v)->all();
                    $candidateSiswaIds = array_values(array_unique(array_merge($candidateSiswaIds, $sameIds)));
                }

                if ($siswaId && Schema::hasTable('absensi') && !in_array($hariIni, ['Sabtu', 'Minggu'], true)) {
                    $hasAnyToday = DB::table('absensi')->where('id_siswa', $siswaId)->where('tanggal', $today)->exists();
                    if (!$hasAnyToday) {
                        $items[] = [
                            'notif_key' => "siswa_absen_masuk_{$today}_{$siswaId}",
                            'type' => 'warning',
                            'title' => 'Anda Belum Absen Masuk Hari Ini',
                            'desc' => 'Segera kirim presensi masuk agar kehadiran Anda hari ini tercatat.',
                            'tag' => 'Absensi',
                            'badge' => 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400',
                            'url' => url('siswa/absensi'),
                            'action_label' => 'Absen Sekarang',
                            'time' => 'Hari ini',
                        ];
                    } elseif ($nowTime >= $jamPulangMulai) {
                        $hasMasuk = DB::table('absensi')->where('id_siswa', $siswaId)->where('tanggal', $today)->where('jenis', 'Masuk')->exists();
                        $hasPulang = DB::table('absensi')->where('id_siswa', $siswaId)->where('tanggal', $today)->where('jenis', 'Pulang')->exists();
                        if ($hasMasuk && !$hasPulang) {
                            $items[] = [
                                'notif_key' => "siswa_absen_pulang_{$today}_{$siswaId}",
                                'type' => 'warning',
                                'title' => 'Pengingat Absen Pulang Sekolah',
                                'desc' => 'Sudah memasuki jam pulang sekolah. Lakukan absen pulang sebelum meninggalkan lingkungan sekolah.',
                                'tag' => 'Absensi',
                                'badge' => 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400',
                                'url' => url('siswa/absensi'),
                                'action_label' => 'Absen Pulang',
                                'time' => 'Sore ini',
                            ];
                        }
                    }
                }

                // 4a-bis. Jadwal Pelajaran Siswa Hari Ini (difilter ke kelas & TA aktif siswa)
                $siswaKelasId = (int) ($activeSiswa?->id_kelas ?? 0);
                if ($siswaKelasId > 0 && !in_array($hariIni, ['Sabtu', 'Minggu'], true) && Schema::hasTable('jadwal_pelajaran') && Schema::hasTable('guru_mapel')) {
                    $siswaSchedules = DB::table('jadwal_pelajaran as jp')
                        ->join('guru_mapel as gm', 'gm.id', '=', 'jp.guru_mapel_id')
                        ->leftJoin('mata_pelajaran as mp', 'mp.id', '=', 'gm.mata_pelajaran_id')
                        ->leftJoin('gtk', 'gtk.id', '=', 'gm.gtk_id')
                        ->where('gm.kelas_id', $siswaKelasId)
                        ->when($activeYearId && Schema::hasColumn('guru_mapel', 'tahun_ajaran_id'), fn ($q) => $q->where('gm.tahun_ajaran_id', $activeYearId))
                        ->where('jp.hari', $hariIni)
                        ->select('jp.id', 'jp.jam_mulai', 'jp.jam_selesai', 'mp.nama as nama_mapel', 'gtk.nama as nama_guru')
                        ->orderBy('jp.jam_mulai')
                        ->get();

                    foreach ($siswaSchedules->take(4) as $sc) {
                        $mulai = substr((string) ($sc->jam_mulai ?? ''), 0, 5);
                        $selesai = substr((string) ($sc->jam_selesai ?? ''), 0, 5);
                        $isOngoing = $nowTime >= ($sc->jam_mulai ?? '00:00:00') && $nowTime <= ($sc->jam_selesai ?? '23:59:59');
                        $isSoon = false;
                        if (!empty($sc->jam_mulai)) {
                            $startSec = strtotime($today . ' ' . $sc->jam_mulai);
                            $nowSec = strtotime($today . ' ' . $nowTime);
                            if ($startSec !== false && $nowSec !== false) {
                                $diffMin = ($startSec - $nowSec) / 60;
                                $isSoon = $diffMin > 0 && $diffMin <= 15;
                            }
                        }
                        $prefix = $isSoon
                            ? 'Pelajaran Segera Dimulai: '
                            : ($isOngoing ? 'Pelajaran Berlangsung: ' : 'Jadwal Hari Ini: ');
                        $items[] = [
                            'notif_key' => "siswa_jadwal_{$today}_{$sc->id}" . ($isSoon ? '_soon' : ($isOngoing ? '_live' : '')),
                            'type' => ($isSoon || $isOngoing) ? 'warning' : 'info',
                            'title' => $prefix . ($sc->nama_mapel ?: 'Mata Pelajaran'),
                            'desc' => "Pukul {$mulai} - {$selesai}" . (!empty($sc->nama_guru) ? " • Guru: {$sc->nama_guru}" : ''),
                            'tag' => 'Jadwal Pelajaran',
                            'badge' => 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400',
                            'url' => url('siswa/jadwal'),
                            'action_label' => 'Lihat Jadwal',
                            'time' => "{$hariIni}, {$mulai}",
                        ];
                    }
                }

                // 4b. Catatan Pendampingan Guru Wali (30 hari terakhir)
                if (!empty($candidateSiswaIds) && Schema::hasTable('catatan_pendampingan')) {
                    $gwNotes = DB::table('catatan_pendampingan')
                        ->leftJoin('gtk', 'gtk.id', '=', 'catatan_pendampingan.guru_wali_id')
                        ->whereIn('catatan_pendampingan.siswa_id', $candidateSiswaIds)
                        ->where('catatan_pendampingan.created_at', '>=', now()->subDays(30))
                        ->select('catatan_pendampingan.id', 'catatan_pendampingan.topik', 'catatan_pendampingan.tanggal', 'gtk.nama as nama_guru')
                        ->orderByDesc('catatan_pendampingan.id')
                        ->limit(5)
                        ->get();
                    foreach ($gwNotes as $gn) {
                        $items[] = [
                            'notif_key' => 'gw_catatan_' . $gn->id,
                            'type' => 'info',
                            'title' => 'Bimbingan Guru Wali: ' . \Illuminate\Support\Str::limit((string) $gn->topik, 70),
                            'desc' => 'Arahan baru dari ' . ($gn->nama_guru ?: 'Guru Wali') . ' (' . format_tanggal_indo($gn->tanggal) . '). Klik untuk membaca selengkapnya.',
                            'tag' => 'Guru Wali',
                            'badge' => 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300',
                            'url' => url('siswa/bimbingan?tab=guru_wali'),
                            'action_label' => 'Lihat Bimbingan',
                            'time' => format_tanggal_indo($gn->tanggal),
                        ];
                    }
                }

                // 4c. Catatan Pelanggaran & Konseling BK (30 hari terakhir)
                if (!empty($candidateSiswaIds) && Schema::hasTable('bk_pelanggaran')) {
                    $bkPel = DB::table('bk_pelanggaran')
                        ->whereIn('siswa_id', $candidateSiswaIds)
                        ->where('created_at', '>=', now()->subDays(30))
                        ->orderByDesc('id')
                        ->limit(5)
                        ->get();
                    foreach ($bkPel as $bp) {
                        $items[] = [
                            'notif_key' => 'bk_pelanggaran_' . $bp->id,
                            'type' => 'warning',
                            'title' => 'Catatan Tata Tertib (BK): ' . \Illuminate\Support\Str::limit((string) $bp->jenis_pelanggaran, 60) . ' (+' . (int) $bp->poin . ' poin)',
                            'desc' => 'Tanggal ' . format_tanggal_indo($bp->tanggal) . ($bp->penanganan ? ' • Penanganan: ' . \Illuminate\Support\Str::limit((string) $bp->penanganan, 90) : ''),
                            'tag' => 'BK',
                            'badge' => 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-300',
                            'url' => url('siswa/bimbingan?tab=bk'),
                            'action_label' => 'Lihat Catatan BK',
                            'time' => format_tanggal_indo($bp->tanggal),
                        ];
                    }
                }
                if (!empty($candidateSiswaIds) && Schema::hasTable('bk_konseling')) {
                    $bkKon = DB::table('bk_konseling')
                        ->whereIn('siswa_id', $candidateSiswaIds)
                        ->where('created_at', '>=', now()->subDays(30))
                        ->orderByDesc('id')
                        ->limit(5)
                        ->get();
                    foreach ($bkKon as $bk) {
                        $items[] = [
                            'notif_key' => 'bk_konseling_' . $bk->id,
                            'type' => 'info',
                            'title' => 'Layanan Konseling BK: ' . ($bk->jenis_layanan ?: 'Bimbingan Konseling'),
                            'desc' => \Illuminate\Support\Str::limit((string) ($bk->hasil ?: $bk->permasalahan), 110),
                            'tag' => 'BK',
                            'badge' => 'bg-blue-light-50 text-blue-light-700 dark:bg-blue-light-500/15 dark:text-blue-light-300',
                            'url' => url('siswa/bimbingan?tab=bk'),
                            'action_label' => 'Lihat Konseling',
                            'time' => format_tanggal_indo($bk->tanggal),
                        ];
                    }
                }

                if (Schema::hasTable('materi_belajar')) {
                    $materiCntQuery = DB::table('materi_belajar')
                        ->where('created_at', '>=', now()->subDays(7))
                        ->when($activeYearId && Schema::hasColumn('materi_belajar', 'tahun_ajaran_id'), fn ($q) => $q->where(fn ($w) => $w->where('tahun_ajaran_id', $activeYearId)->orWhereNull('tahun_ajaran_id')));
                    if ($siswaKelasId > 0) {
                        $allowedMapelIds = Schema::hasTable('guru_mapel')
                            ? DB::table('guru_mapel')
                                ->where('kelas_id', $siswaKelasId)
                                ->when($activeYearId && Schema::hasColumn('guru_mapel', 'tahun_ajaran_id'), fn ($q) => $q->where('tahun_ajaran_id', $activeYearId))
                                ->pluck('mata_pelajaran_id')
                                ->all()
                            : [];
                        $materiCntQuery->where(function ($q) use ($siswaKelasId, $allowedMapelIds) {
                            $q->where('kelas_id', $siswaKelasId)
                              ->orWhere(function ($sub) use ($allowedMapelIds) {
                                  $sub->whereNull('kelas_id');
                                  if (!empty($allowedMapelIds)) {
                                      $sub->whereIn('mata_pelajaran_id', $allowedMapelIds);
                                  }
                              });
                        });
                    }
                    $cnt = $materiCntQuery->count();
                    if ($cnt > 0) {
                        $items[] = [
                            'type' => 'info',
                            'title' => "{$cnt} Materi Belajar Baru Minggu Ini",
                            'desc' => 'Cek materi dan tugas terbaru dari guru mata pelajaran Anda.',
                            'tag' => 'LMS',
                            'badge' => 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400',
                            'url' => url('siswa/materi'),
                            'action_label' => 'Buka Materi',
                            'time' => '7 hari terakhir',
                        ];
                    }
                }
            }
        } catch (\Throwable $e) {
            // Safe fallback
        }

        return $this->syncWithCentralTable((int) $user->id, $items, $today);
    }

    /**
     * Persist active notifications into central `user_notifications` table
     * so read/unread status is synchronized across Web Portal and Mobile APK.
     */
    /**
     * Immediately push a notification directly into `user_notifications` for a student
     * (resolving by `users.id_siswa` or matching NISN) so APK polling delivers it right away.
     */
    public static function notifyStudentBySiswaId(
        int $siswaId,
        string $notifKey,
        string $type,
        string $tag,
        string $title,
        string $body,
        string $url
    ): void {
        try {
            if ($siswaId <= 0 || !Schema::hasTable('user_notifications') || !Schema::hasTable('users')) {
                return;
            }

            $userIds = DB::table('users')->where('id_siswa', $siswaId)->pluck('id')->map(fn ($v) => (int) $v)->all();
            if ($userIds === [] && Schema::hasTable('siswa')) {
                $nisn = trim((string) DB::table('siswa')->where('id', $siswaId)->value('nisn'));
                if ($nisn !== '') {
                    $sameIds = DB::table('siswa')->where('nisn', $nisn)->pluck('id')->all();
                    $userIds = DB::table('users')
                        ->whereIn('id_siswa', $sameIds)
                        ->orWhere('username', $nisn)
                        ->pluck('id')
                        ->map(fn ($v) => (int) $v)
                        ->unique()
                        ->values()
                        ->all();
                }
            }

            if ($userIds === []) {
                return;
            }

            $now = now();
            $rows = [];
            foreach ($userIds as $uid) {
                $rows[] = [
                    'user_id' => $uid,
                    'notif_key' => mb_substr($notifKey, 0, 100),
                    'type' => $type,
                    'tag' => mb_substr($tag, 0, 60),
                    'title' => mb_substr($title, 0, 255),
                    'body' => $body,
                    'url' => $url,
                    'is_read' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            DB::table('user_notifications')->insertOrIgnore($rows);
        } catch (\Throwable) {
            // Never block teacher/BK save on notification failure
        }
    }

    public function syncWithCentralTable(int $userId, array $items, ?string $dateScope = null): array
    {
        $scope = $dateScope ?: now()->toDateString();
        $hasTable = false;
        try {
            $hasTable = Schema::hasTable('user_notifications');
        } catch (\Throwable) {
            $hasTable = false;
        }

        $keys = [];
        foreach ($items as &$item) {
            $key = $item['notif_key'] ?? ('portal_' . substr(sha1($scope . '|' . ($item['tag'] ?? '') . '|' . ($item['title'] ?? '') . '|' . ($item['url'] ?? '')), 0, 32));
            $item['notif_key'] = $key;
            $item['is_read'] = false;
            $keys[] = $key;
        }
        unset($item);

        if (!$hasTable || empty($items)) {
            return $items;
        }

        try {
            $now = now();
            $rows = [];
            foreach ($items as $it) {
                $rows[] = [
                    'user_id' => $userId,
                    'notif_key' => $it['notif_key'],
                    'type' => (string) ($it['type'] ?? 'info'),
                    'tag' => (string) ($it['tag'] ?? 'Sistem'),
                    'title' => mb_substr((string) ($it['title'] ?? 'Pemberitahuan'), 0, 255),
                    'body' => (string) ($it['desc'] ?? ($it['body'] ?? '')),
                    'url' => (string) ($it['url'] ?? ''),
                    'is_read' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            DB::table('user_notifications')->insertOrIgnore($rows);

            $stored = DB::table('user_notifications')
                ->where('user_id', $userId)
                ->whereIn('notif_key', $keys)
                ->get(['id', 'notif_key', 'is_read'])
                ->keyBy('notif_key');

            foreach ($items as &$it) {
                $rec = $stored->get($it['notif_key']);
                if ($rec) {
                    $it['db_id'] = (int) $rec->id;
                    $it['is_read'] = (bool) $rec->is_read;
                }
            }
            unset($it);
        } catch (\Throwable) {
            // Keep portal resilient if DB unavailable
        }

        return $items;
    }

    public function markAsRead(int $userId, string $notifKeyOrId): void
    {
        if (!Schema::hasTable('user_notifications') || trim($notifKeyOrId) === '') {
            return;
        }

        DB::table('user_notifications')
            ->where('user_id', $userId)
            ->where(function ($q) use ($notifKeyOrId) {
                $q->where('notif_key', $notifKeyOrId);
                if (ctype_digit($notifKeyOrId)) {
                    $q->orWhere('id', (int) $notifKeyOrId);
                }
            })
            ->update([
                'is_read' => true,
                'read_at' => now(),
                'updated_at' => now(),
            ]);
    }

    public function markAllAsRead(int $userId): void
    {
        if (!Schema::hasTable('user_notifications')) {
            return;
        }

        DB::table('user_notifications')
            ->where('user_id', $userId)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
                'updated_at' => now(),
            ]);
    }

    private function resolveGtkForUser($user): ?object
    {
        if (!Schema::hasTable('gtk')) {
            return null;
        }
        $gtkId = session('gtk_id') ?: ($user->id_gtk ?? ($user->gtk_id ?? null));
        if ($gtkId) {
            $row = DB::table('gtk')->where('id', $gtkId)->first();
            if ($row) return $row;
        }
        if (!empty($user->email)) {
            $row = DB::table('gtk')->where('email', $user->email)->first();
            if ($row) return $row;
        }
        return null;
    }
}
