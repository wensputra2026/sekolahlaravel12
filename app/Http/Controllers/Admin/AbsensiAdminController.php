<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AbsensiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AbsensiAdminController extends Controller
{
    public function __construct(private readonly AbsensiService $absensiService)
    {
    }

    public function settings()
    {
        $settings = $this->absensiService->getSettings();

        $gtkList = DB::table('gtk')
            ->where(fn ($q) => $q->whereNull('status_kepegawaian')->orWhere('status_kepegawaian', '!=', 'Pensiun'))
            ->orderBy('nama')
            ->get(['id', 'nama', 'nip', 'hp', 'allow_outside_attendance']);

        $activeYear = active_school_year();
        $siswaList = DB::table('siswa')
            ->where('status', 'Aktif')
            ->when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))
            ->orderBy('nama')
            ->get(['id', 'nama', 'nisn', 'no_wa_ortu']);

        $dinasLuarList = DB::table('dinas_luar')
            ->join('gtk', 'gtk.id', '=', 'dinas_luar.id_gtk')
            ->select('dinas_luar.*', 'gtk.nama as nama_gtk')
            ->orderBy('dinas_luar.tanggal_mulai', 'desc')
            ->get();

        return view('pages.admin.absensi.settings', [
            'title' => 'Pengaturan Absensi',
            'settings' => $settings,
            'waReminders' => $this->absensiService->getWaReminderSettings(),
            'waLastGroupStatus' => $this->absensiService->getLastGroupWaStatus(),
            'gtkList' => $gtkList,
            'siswaList' => $siswaList,
            'dinasLuarList' => $dinasLuarList,
        ]);
    }

    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'latitude' => 'required|string',
            'longitude' => 'required|string',
            'radius' => 'required|numeric|min:10',
            'fonnte_token' => 'nullable|string',
            'fonnte_group_target' => 'nullable|string',
            'jam_masuk_mulai' => 'required|string',
            'jam_masuk_selesai' => 'required|string',
            'jam_pulang_mulai' => 'required|string',
            'jam_pulang_selesai' => 'required|string',
            'jam_pulang_jumat_mulai' => 'nullable|string',
            'jam_pulang_jumat_selesai' => 'nullable|string',
            'face_threshold' => 'nullable|numeric|min:0.35|max:0.70',
        ]);

        $rawGroupTarget = trim((string) ($validated['fonnte_group_target'] ?? ''));
        $cleanGroupTarget = $rawGroupTarget !== '' ? $this->absensiService->normalizePhone($rawGroupTarget) : '';
        $strictSchoolOnly = $request->has('strict_school_location');

        $data = [
            'latitude' => trim($validated['latitude']),
            'longitude' => trim($validated['longitude']),
            'radius' => (int) $validated['radius'],
            'fonnte_token' => trim((string) ($validated['fonnte_token'] ?? '')),
            'fonnte_group_target' => $cleanGroupTarget,
            'allow_outside_siswa' => (!$strictSchoolOnly && $request->has('allow_outside_siswa')) ? 1 : 0,
            'jam_masuk_mulai' => $this->absensiService->normalizeTime($validated['jam_masuk_mulai'], '06:00:00'),
            'jam_masuk_selesai' => $this->absensiService->normalizeTime($validated['jam_masuk_selesai'], '07:30:00'),
            'jam_pulang_mulai' => $this->absensiService->normalizeTime($validated['jam_pulang_mulai'], '14:00:00'),
            'jam_pulang_selesai' => $this->absensiService->normalizeTime($validated['jam_pulang_selesai'], '17:00:00'),
            'jam_pulang_jumat_mulai' => $this->absensiService->normalizeTime($validated['jam_pulang_jumat_mulai'] ?? '11:00', '11:00:00'),
            'jam_pulang_jumat_selesai' => $this->absensiService->normalizeTime($validated['jam_pulang_jumat_selesai'] ?? '14:00', '14:00:00'),
            'updated_at' => now(),
        ];

        if (\Illuminate\Support\Facades\Schema::hasColumn('absensi_settings', 'face_recognition_enabled')) {
            $data['face_recognition_enabled'] = $request->has('face_recognition_enabled') ? 1 : 0;
            $data['face_liveness_enabled'] = $request->has('face_liveness_enabled') ? 1 : 0;
            $data['face_threshold'] = round((float) ($validated['face_threshold'] ?? 0.50), 2);
        }

        $existing = DB::table('absensi_settings')->first();
        if ($existing) {
            DB::table('absensi_settings')->where('id', $existing->id)->update($data);
        } else {
            $data['created_at'] = now();
            DB::table('absensi_settings')->insert($data);
        }

        // Sync GTK Outside Attendance Permissions (strict school mode forces all GTK inside school radius)
        DB::table('gtk')->update(['allow_outside_attendance' => 0]);
        if (!$strictSchoolOnly) {
            $allowedGtkIds = array_filter(array_map('intval', (array) $request->input('allowed_gtk', [])));
            if (!empty($allowedGtkIds)) {
                DB::table('gtk')->whereIn('id', $allowedGtkIds)->update(['allow_outside_attendance' => 1]);
            }
        }

        // Persist automated Fonnte WA Reminder scheduler settings
        $siswaMode = in_array($request->input('wa_reminder_siswa_mode'), ['wali_kelas', 'ortu', 'both'], true)
            ? $request->input('wa_reminder_siswa_mode')
            : 'wali_kelas';
        $parentEvents = in_array($request->input('wa_parent_notify_events'), ['all', 'alert_only'], true)
            ? $request->input('wa_parent_notify_events')
            : 'all';
        $this->absensiService->saveWaReminderSettings([
            'wa_reminder_schedule_enabled' => $request->has('wa_reminder_schedule_enabled') ? '1' : '0',
            'wa_reminder_schedule_minutes' => (string) max(5, min(60, (int) $request->input('wa_reminder_schedule_minutes', 15))),
            'wa_reminder_gtk_unattended_enabled' => $request->has('wa_reminder_gtk_unattended_enabled') ? '1' : '0',
            'wa_reminder_gtk_time' => substr($this->absensiService->normalizeTime($request->input('wa_reminder_gtk_time'), '07:35:00'), 0, 5),
            'wa_reminder_siswa_unattended_enabled' => $request->has('wa_reminder_siswa_unattended_enabled') ? '1' : '0',
            'wa_reminder_siswa_time' => substr($this->absensiService->normalizeTime($request->input('wa_reminder_siswa_time'), '07:45:00'), 0, 5),
            'wa_reminder_siswa_mode' => $siswaMode,
            'wa_parent_notify_enabled' => $request->has('wa_parent_notify_enabled') ? '1' : '0',
            'wa_parent_notify_events' => $parentEvents,
            'wa_birthday_gtk_enabled' => $request->has('wa_birthday_gtk_enabled') ? '1' : '0',
            'wa_group_gtk_absen_enabled' => $request->has('wa_group_gtk_absen_enabled') ? '1' : '0',
            'wa_daily_limit' => (string) max(20, min(1000, (int) $request->input('wa_daily_limit', 150))),
            'strict_school_location' => $strictSchoolOnly ? '1' : '0',
        ]);

        return redirect()->route('admin.absensi.settings')->with('success', 'Pengaturan absensi, jam kerja, dan pengingat WA Fonnte berhasil diperbarui.');
    }

    public function logs(Request $request)
    {
        $month = (int) ($request->get('month') ?: date('n'));
        $year = (int) ($request->get('year') ?: date('Y'));
        $tanggal = $request->get('tanggal');

        $startDate = sprintf('%04d-%02d-01', $year, $month);
        $endDate = date('Y-m-t', strtotime($startDate));

        $query = DB::table('absensi')
            ->leftJoin('gtk', 'gtk.id', '=', 'absensi.id_gtk')
            ->leftJoin('siswa', 'siswa.id', '=', 'absensi.id_siswa')
            ->select(
                'absensi.*',
                'gtk.nama as nama_gtk',
                'gtk.nip as nip_gtk',
                'siswa.nama as nama_siswa',
                'siswa.nisn as nisn_siswa',
                DB::raw('COALESCE(gtk.nama, siswa.nama) as nama_lengkap'),
                DB::raw('COALESCE(gtk.nip, siswa.nisn) as nomor_induk'),
                DB::raw('CASE WHEN absensi.id_gtk IS NOT NULL THEN "GTK" ELSE "Siswa" END as peran')
            );

        if ($request->filled('tanggal')) {
            $query->where('absensi.tanggal', $tanggal);
        } else {
            $query->whereBetween('absensi.tanggal', [$startDate, $endDate]);
        }

        if ($request->filled('peran')) {
            if ($request->peran === 'GTK') {
                $query->whereNotNull('absensi.id_gtk');
            } elseif ($request->peran === 'Siswa') {
                $query->whereNotNull('absensi.id_siswa');
            }
        }

        if ($request->filled('status')) {
            $query->where('absensi.status', $request->status);
        }

        $logs = $query->orderBy('absensi.tanggal', 'desc')
            ->orderBy('absensi.jam', 'desc')
            ->paginate(10)
            ->withQueryString();

        if ($request->boolean('partial')) {
            return response()->json([
                'html' => view('components.main.absensi.split-logs-cards', ['logs' => $logs])->render(),
                'updated_at' => now()->format('H:i:s'),
            ]);
        }

        $activeYear = active_school_year();
        $gtkList = DB::table('gtk')->orderBy('nama')->get(['id', 'nama', 'nip']);
        $siswaList = DB::table('siswa')
            ->where('status', 'Aktif')
            ->when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))
            ->orderBy('nama')
            ->get(['id', 'nama', 'nisn']);
        $dinasLuar = DB::table('dinas_luar')
            ->leftJoin('gtk', 'gtk.id', '=', 'dinas_luar.id_gtk')
            ->select('dinas_luar.*', 'gtk.nama as nama_gtk')
            ->orderBy('dinas_luar.tanggal_mulai', 'desc')
            ->limit(30)
            ->get();

        return view('pages.admin.absensi.logs', [
            'title' => 'Log & Rekap Absensi GTK & Siswa',
            'logs' => $logs,
            'month' => $month,
            'year' => $year,
            'tanggal' => $tanggal,
            'peran' => $request->peran,
            'status' => $request->status,
            'gtkList' => $gtkList,
            'siswaList' => $siswaList,
            'dinasLuar' => $dinasLuar,
        ]);
    }

    public function storeManual(Request $request)
    {
        $type = $request->input('type') ?: $request->input('peran', 'GTK');
        $targetGtk = $request->input('target_id_gtk') ?: $request->input('id_gtk');
        $targetSiswa = $request->input('target_id_siswa') ?: $request->input('id_siswa');
        $tanggal = $request->input('tanggal', now()->toDateString());
        $jam = $request->input('jam', now()->format('H:i:s'));
        $jenis = $request->input('jenis', 'Masuk');
        $status = $request->input('status', 'Izin');
        $keterangan = trim((string) $request->input('keterangan', ''));

        $isGtk = strtoupper($type) === 'GTK';
        $targetId = $isGtk ? $targetGtk : $targetSiswa;

        if (!$targetId) {
            return redirect()->back()->with('error', 'Data tidak lengkap. Silakan pilih nama ' . ($isGtk ? 'GTK' : 'Siswa') . '.');
        }

        $lampiranName = null;
        if ($request->hasFile('lampiran')) {
            $dir = public_path('uploads/absensi');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $file = $request->file('lampiran');
            $lampiranName = 'manual_' . time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
            $file->move($dir, $lampiranName);
        }

        $userId = 0;
        if ($isGtk) {
            $u = DB::table('users')->where('id_gtk', $targetId)->first();
            if ($u) $userId = $u->id;
        } else {
            $u = DB::table('users')->where('id_siswa', $targetId)->first();
            if ($u) $userId = $u->id;
        }

        $settings = $this->absensiService->getSettings();

        DB::table('absensi')->insert([
            'user_id' => $userId ?: (auth()->id() ?? 0),
            'id_gtk' => $isGtk ? (int) $targetId : null,
            'id_siswa' => !$isGtk ? (int) $targetId : null,
            'tanggal' => $tanggal,
            'jam' => strlen($jam) === 5 ? $jam . ':00' : $jam,
            'jenis' => $jenis,
            'status' => $status,
            'status_konfirmasi' => 'Disetujui',
            'konfirmasi_oleh' => auth()->id() ?? 1,
            'konfirmasi_at' => now(),
            'latitude' => (string) ($settings->latitude ?? '-9.892500'),
            'longitude' => (string) ($settings->longitude ?? '124.217100'),
            'foto' => '-',
            'lampiran' => $lampiranName,
            'jarak' => 0,
            'device_info' => 'Admin Manual: ' . ($keterangan ?: $status),
            'keterangan' => $keterangan ?: 'Input manual admin',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Optional WhatsApp Notification (matching CI4)
        if (!$isGtk) {
            $student = DB::table('siswa')->where('id', $targetId)->first();
            if ($student && !empty($student->no_wa_ortu)) {
                $msg = "Shalom, Salve,\nYth. Bapak/Ibu Orang Tua/Wali dari *{$student->nama}*.\n\n"
                    . "Laporan ketidakhadiran (*{$status}*) putra/putri Bapak/Ibu telah dicatat oleh Admin pada:\n"
                    . "Tanggal: " . format_tanggal_indo($tanggal) . "\n"
                    . "Keterangan: " . ($keterangan ?: '-') . "\n\nTerima kasih.";
                $this->absensiService->sendFonnte($student->no_wa_ortu, $msg);
            }
        } elseif (!empty($settings->fonnte_group_target)) {
            $gtk = DB::table('gtk')->where('id', $targetId)->first();
            if ($gtk) {
                $msg = "*Laporan Ketidakhadiran GTK (Admin)*\n\n"
                    . "Bapak/Ibu *{$gtk->nama}* tercatat status *{$status}* oleh Admin.\n"
                    . "Tanggal: " . format_tanggal_indo($tanggal) . "\n"
                    . "Keterangan: " . ($keterangan ?: '-');
                $this->absensiService->sendFonnte($settings->fonnte_group_target, $msg);
            }
        }

        return redirect()->back()->with('success', 'Konfirmasi ketidakhadiran / absensi manual berhasil dicatat.');
    }

    public function storeDinasLuar(Request $request)
    {
        $v = $request->validate([
            'id_gtk' => 'required|integer',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date',
            'nomor_surat' => 'nullable|string|max:120',
            'keterangan' => 'nullable|string',
        ]);

        DB::table('dinas_luar')->insert([
            'id_gtk' => $v['id_gtk'],
            'tanggal_mulai' => $v['tanggal_mulai'],
            'tanggal_selesai' => $v['tanggal_selesai'],
            'nomor_surat' => $v['nomor_surat'] ?? null,
            'keterangan' => $v['keterangan'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $settings = $this->absensiService->getSettings();
        if (!empty($settings->fonnte_group_target)) {
            $gtk = DB::table('gtk')->where('id', $v['id_gtk'])->first();
            if ($gtk) {
                $msg = "*Penugasan Dinas Luar GTK*\n\n"
                    . "Bapak/Ibu *{$gtk->nama}* ditugaskan *Dinas Luar*.\n"
                    . "Periode: " . format_tanggal_indo($v['tanggal_mulai']) . " s.d " . format_tanggal_indo($v['tanggal_selesai']) . "\n"
                    . "Keterangan: " . ($v['keterangan'] ?? '-') . "\n"
                    . "No. Surat: " . ($v['nomor_surat'] ?: '-');
                $this->absensiService->sendFonnte($settings->fonnte_group_target, $msg);
            }
        }

        return redirect()->back()->with('success', 'Data Dinas Luar berhasil ditambahkan.');
    }

    public function deleteDinasLuar($id)
    {
        DB::table('dinas_luar')->where('id', $id)->delete();
        return redirect()->back()->with('success', 'Data Dinas Luar berhasil dihapus.');
    }

    public function exportExcel(Request $request)
    {
        $month = (int) ($request->get('month') ?: date('n'));
        $year = (int) ($request->get('year') ?: date('Y'));
        $months = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        if ($request->filled('tanggal')) {
            $startDate = $request->tanggal;
            $endDate = $request->tanggal;
            $periodLabel = formatTanggalIndonesia($request->tanggal);
            $fileSuffix = $request->tanggal;
        } else {
            $startDate = sprintf('%04d-%02d-01', $year, $month);
            $endDate = date('Y-m-t', strtotime($startDate));
            $periodLabel = ($months[$month] ?? $month) . ' ' . $year;
            $fileSuffix = ($months[$month] ?? $month) . '_' . $year;
        }

        $merged = $this->absensiService->getMergedLogsForPeriod($startDate, $endDate, $request->peran, $request->status);

        $data = [];
        foreach ($merged as $idx => $r) {
            $data[] = [
                $idx + 1,
                format_tanggal_indo($r['tanggal']),
                $r['jam'],
                $r['nama_lengkap'] ?: '-',
                (string) ($r['nomor_induk'] ?: '-'),
                $r['peran'],
                $r['jenis'],
                $r['status'],
                round((float) ($r['jarak'] ?? 0)),
                $r['status_konfirmasi'] ?? 'Disetujui',
                $r['device_info'] ?: ($r['keterangan'] ?: '-'),
            ];
        }

        return \App\Support\ExcelHelper::download(
            'rekap_absensi_' . strtolower($fileSuffix) . '.xlsx',
            ['No', 'Tanggal', 'Jam', 'Nama Lengkap', 'NIP / NISN', 'Peran', 'Jenis', 'Status', 'Jarak (m)', 'Verifikasi', 'Keterangan / Device'],
            $data,
            'Rekap Absensi',
            'Rekapitulasi Kehadiran GTK & Siswa — Periode ' . $periodLabel
        );
    }

    public function exportPdf(Request $request)
    {
        $month = (int) ($request->get('month') ?: date('n'));
        $year = (int) ($request->get('year') ?: date('Y'));
        $months = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        if ($request->filled('tanggal')) {
            $startDate = $request->tanggal;
            $endDate = $request->tanggal;
            $periodLabel = formatTanggalIndonesia($request->tanggal);
        } else {
            $startDate = sprintf('%04d-%02d-01', $year, $month);
            $endDate = date('Y-m-t', strtotime($startDate));
            $periodLabel = ($months[$month] ?? $month) . ' ' . $year;
        }

        $logs = $this->absensiService->getMergedLogsForPeriod($startDate, $endDate, $request->peran, $request->status);
        $school = DB::table('school_identity')->first();

        return view('pages.admin.absensi.export_pdf', [
            'title' => 'Rekapitulasi Kehadiran GTK & Siswa',
            'period_label' => $periodLabel,
            'logs' => $logs,
            'school' => $school,
        ]);
    }

    public function testWa(Request $request)
    {
        $phone = $request->input('phone') ?: $request->input('target');
        $token = $request->input('token');
        $message = $request->input('message') ?: ('Halo! Ini adalah pesan uji coba notifikasi absensi dari ' . school_name('SMA Negeri Benlutu') . '.');

        if (!$phone) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['status' => false, 'message' => 'Nomor WhatsApp tujuan wajib diisi.']);
            }
            return redirect()->back()->with('error', 'Nomor WhatsApp tujuan wajib diisi.');
        }

        $result = $this->absensiService->sendFonnte((string) $phone, (string) $message, $token, true);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($result);
        }

        if (!empty($result['status'])) {
            return redirect()->back()->with('success', 'Pesan uji coba WhatsApp berhasil dikirim ke ' . $phone . '.');
        }

        return redirect()->back()->with('error', 'Gagal mengirim pesan WhatsApp: ' . ($result['detail'] ?? $result['message'] ?? 'Periksa Token Fonnte.'));
    }

    public function testWaSend(Request $request)
    {
        $target = $request->get('target');
        if (!$target) {
            return response()->json(['status' => false, 'message' => 'Nomor tujuan tidak ditemukan. Tambahkan ?target=08xxxx di URL.']);
        }
        $msg = 'Ini adalah pesan tes dari Sistem Informasi Sekolah ' . school_name('SMAN Benlutu') . '. Integrasi WhatsApp Gateway BERHASIL.';
        return response()->json($this->absensiService->sendFonnte((string) $target, $msg, null, true));
    }

    public function testScheduleWa(Request $request)
    {
        $gtkId = $request->get('gtk_id');
        if (!$gtkId) {
            return response()->json(['status' => false, 'message' => 'Pilih Guru (GTK) terlebih dahulu.']);
        }

        $gtk = DB::table('gtk')->where('id', $gtkId)->first();
        if (!$gtk) {
            return response()->json(['status' => false, 'message' => 'Data GTK tidak ditemukan.']);
        }

        $phone = trim((string) ($gtk->hp ?? ''));
        if ($phone === '') {
            return response()->json(['status' => false, 'message' => "GTK ({$gtk->nama}) belum memiliki Nomor HP pada profil."]);
        }

        $days = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
        $dayName = $days[(int) date('N')] ?? 'Senin';

        $jadwal = DB::table('jadwal_pelajaran')
            ->join('guru_mapel', 'guru_mapel.id', '=', 'jadwal_pelajaran.guru_mapel_id')
            ->join('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->join('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
            ->where('guru_mapel.gtk_id', $gtkId)
            ->orderBy('jadwal_pelajaran.jam_mulai')
            ->select('mata_pelajaran.nama as mapel', 'kelas.nama as kelas', 'jadwal_pelajaran.hari', 'jadwal_pelajaran.jam_mulai', 'jadwal_pelajaran.jam_selesai')
            ->get();

        $todayJadwal = $jadwal->where('hari', $dayName);
        $listToUse = $todayJadwal->isNotEmpty() ? $todayJadwal : $jadwal->take(5);
        $labelHari = $todayJadwal->isNotEmpty() ? $dayName : ($dayName . ' - Simulasi Jadwal Mingguan');

        $currentTime = date('H:i');
        $msg = "[TESTING SIMULASI]\nShalom, Salve, {$gtk->nama}.\n\n"
            . "Terima kasih telah melakukan absensi masuk pada pukul {$currentTime}.\n\n"
            . "*Jadwal Mengajar Anda ({$labelHari}):*\n";

        if ($listToUse->isEmpty()) {
            $msg .= "• Belum ada jadwal pelajaran terdaftar pada semester aktif.\n";
        } else {
            $i = 1;
            foreach ($listToUse as $j) {
                $start = substr((string) $j->jam_mulai, 0, 5);
                $end = substr((string) $j->jam_selesai, 0, 5);
                $msg .= "• Jam ke-{$i} ({$start} - {$end}) : {$j->mapel} di kelas {$j->kelas}\n";
                $i++;
            }
        }
        $msg .= "\nSemangat mengajar!\n> Sent via " . school_name('SMAN Benlutu');

        $res = $this->absensiService->sendFonnte($phone, $msg);
        $res['message'] = !empty($res['status'])
            ? "Simulasi jadwal berhasil dikirim ke {$gtk->nama} ({$res['target']})."
            : ($res['detail'] ?? $res['message'] ?? 'Gagal mengirim pesan.');

        return response()->json($res);
    }

    public function testNotificationSiswa(Request $request)
    {
        $siswaId = $request->get('siswa_id');
        $type = strtolower((string) $request->get('type', 'hadir'));

        if (!$siswaId) {
            return response()->json(['status' => false, 'message' => 'Pilih Siswa terlebih dahulu.']);
        }

        $siswa = DB::table('siswa')->where('id', $siswaId)->first();
        if (!$siswa) {
            return response()->json(['status' => false, 'message' => 'Data siswa tidak ditemukan.']);
        }

        $phone = trim((string) ($siswa->no_wa_ortu ?? $siswa->hp ?? ''));
        if ($phone === '') {
            return response()->json(['status' => false, 'message' => "Siswa ({$siswa->nama}) belum memiliki Nomor WA Orang Tua."]);
        }

        $currentTime = date('H:i');
        if ($type === 'hadir') {
            $msg = "[TESTING SIMULASI]\nShalom, Salve,\nInformasi Akademik " . school_name('SMAN Benlutu') . ":\n\n"
                . "Putra/Putri Anda *{$siswa->nama}* telah TERPANTAU HADIR di sekolah pada pukul {$currentTime}.\n\nTerima kasih.";
        } else {
            $msg = "[TESTING SIMULASI]\nShalom, Salve,\nPemberitahuan Akademik " . school_name('SMAN Benlutu') . ":\n\n"
                . "Putra/Putri Anda *{$siswa->nama}* tercatat TIDAK HADIR (Alpha) pada hari ini.\n"
                . "Mohon konfirmasi ke pihak sekolah jika ada kesalahan.\n\nTerima kasih.";
        }

        $res = $this->absensiService->sendFonnte($phone, $msg);
        $res['message'] = !empty($res['status'])
            ? "Notifikasi simulasi ({$type}) dikirim ke Orang Tua {$siswa->nama} ({$res['target']})."
            : ($res['detail'] ?? $res['message'] ?? 'Gagal mengirim notifikasi.');

        return response()->json($res);
    }

    public function getSiswaList(Request $request)
    {
        $search = trim((string) $request->get('search'));
        $query = DB::table('siswa')
            ->leftJoin('kelas', 'kelas.id', '=', 'siswa.id_kelas')
            ->select('siswa.id', 'siswa.nama', 'siswa.nisn', 'kelas.nama as nama_kelas');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('siswa.nama', 'like', "%{$search}%")
                  ->orWhere('siswa.nisn', 'like', "%{$search}%");
            });
        }

        $rows = $query->orderBy('siswa.nama')->limit(25)->get();
        $results = $rows->map(fn ($s) => [
            'id' => $s->id,
            'nama' => $s->nama,
            'nisn' => $s->nisn,
            'text' => $s->nama . ($s->nama_kelas ? ' - ' . $s->nama_kelas : '') . ($s->nisn ? ' (' . $s->nisn . ')' : ''),
        ])->values()->all();

        return response()->json(['results' => $results]);
    }

    public function getGtkList(Request $request)
    {
        $search = trim((string) $request->get('search'));
        $query = DB::table('gtk')->select('id', 'nama', 'nip');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('nip', 'like', "%{$search}%");
            });
        }

        $rows = $query->orderBy('nama')->limit(25)->get();
        $results = $rows->map(fn ($g) => [
            'id' => $g->id,
            'nama' => $g->nama,
            'nip' => $g->nip,
            'text' => $g->nama . ($g->nip ? ' (' . $g->nip . ')' : ''),
        ])->values()->all();

        return response()->json(['results' => $results]);
    }

    public function confirm($id)
    {
        $log = DB::table('absensi')->where('id', $id)->first();
        if (!$log) {
            return redirect()->back()->with('error', 'Data absensi tidak ditemukan.');
        }

        DB::table('absensi')->where('id', $id)->update([
            'status_konfirmasi' => 'Disetujui',
            'konfirmasi_oleh' => auth()->id() ?? 1,
            'konfirmasi_at' => now(),
            'updated_at' => now(),
        ]);

        // Send verification WA notification
        $target = null;
        $name = '';
        if (!empty($log->id_siswa)) {
            $s = DB::table('siswa')->where('id', $log->id_siswa)->first();
            $target = $s->no_wa_ortu ?? null;
            $name = $s->nama ?? '';
        } elseif (!empty($log->id_gtk)) {
            $g = DB::table('gtk')->where('id', $log->id_gtk)->first();
            $target = $g->hp ?? null;
            $name = $g->nama ?? '';
        }
        if ($target) {
            $msg = "*NOTIFIKASI VERIFIKASI KEHADIRAN (ADMIN)*\n\nShalom, Salve,\n"
                . "Permohonan *{$log->status}* atas nama:\nNama: *{$name}*\n"
                . "Tanggal: " . format_tanggal_indo($log->tanggal) . "\n"
                . "Status: *DISETUJUI (Izin Sah)*\n\nTerima kasih.";
            $this->absensiService->sendFonnte($target, $msg);
        }

        return redirect()->back()->with('success', 'Kehadiran telah disetujui.');
    }

    public function reject($id)
    {
        $log = DB::table('absensi')->where('id', $id)->first();
        if (!$log) {
            return redirect()->back()->with('error', 'Data absensi tidak ditemukan.');
        }

        DB::table('absensi')->where('id', $id)->update([
            'status_konfirmasi' => 'Ditolak',
            'konfirmasi_oleh' => auth()->id() ?? 1,
            'konfirmasi_at' => now(),
            'updated_at' => now(),
        ]);

        $target = null;
        $name = '';
        if (!empty($log->id_siswa)) {
            $s = DB::table('siswa')->where('id', $log->id_siswa)->first();
            $target = $s->no_wa_ortu ?? null;
            $name = $s->nama ?? '';
        } elseif (!empty($log->id_gtk)) {
            $g = DB::table('gtk')->where('id', $log->id_gtk)->first();
            $target = $g->hp ?? null;
            $name = $g->nama ?? '';
        }
        if ($target) {
            $msg = "*NOTIFIKASI VERIFIKASI KEHADIRAN (ADMIN)*\n\nShalom, Salve,\n"
                . "Permohonan *{$log->status}* atas nama:\nNama: *{$name}*\n"
                . "Tanggal: " . format_tanggal_indo($log->tanggal) . "\n"
                . "Status: *DITOLAK (Izin Tidak Sah)*\n\nSilakan hubungi pihak sekolah.";
            $this->absensiService->sendFonnte($target, $msg);
        }

        return redirect()->back()->with('success', 'Kehadiran telah ditolak.');
    }
}
