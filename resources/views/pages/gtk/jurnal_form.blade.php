@extends('layouts.app')

@section('content')
@php
    $isEdit = isset($editItem) && $editItem !== null;
    $standardKats = ['Di Dalam Kelas', 'Lab Komputer', 'Lab IPA', 'Perpustakaan'];
    $currentRoleSlug = strtolower((string) session('current_role', ''));
    $preferDailyMode = !$isEdit && ($guruMapel->isEmpty() || in_array($currentRoleSlug, ['tata-usaha', 'tata_usaha', 'tu'], true));
    $defaultDailyKat = in_array($currentRoleSlug, ['tata-usaha', 'tata_usaha', 'tu'], true) ? 'Ruang Tata Usaha' : 'Di Luar Kelas';
    $initialTempat = old('tempat_kegiatan', $editItem->tempat_kegiatan ?? ($preselectedJadwal->ruangan ?? ($preferDailyMode ? $defaultDailyKat : 'Di Dalam Kelas')));
    $initialMode = old('mode', ($isEdit
        ? (empty($editItem->guru_mapel_id) ? 'umum' : 'kbm')
        : ($preferDailyMode ? 'umum' : 'kbm')));
    $initialGmid = (string) old('guru_mapel_id', $editItem->guru_mapel_id ?? ($preselectedJadwal->guru_mapel_id ?? ''));
    $initialKehadiran = old('kehadiran', $editItem && !empty($editItem->kehadiran_json) ? (json_decode($editItem->kehadiran_json, true) ?: []) : []);
    $gmOptions = $guruMapel->map(fn ($gm) => [
        'value' => (string) $gm->id,
        'label' => "{$gm->nama_kelas} — {$gm->nama_mapel}",
    ])->values()->all();
    $umumKats = ['Ruang Tata Usaha', 'Di Luar Kelas', 'Perpustakaan / Lab (Non-KBM)', 'Lainnya'];
@endphp

<div class="w-full max-w-full min-w-0 space-y-6"
     x-data="{
        mode: @js($initialMode),
        katKbm: @js(in_array($initialTempat, $standardKats, true) ? $initialTempat : 'Di Dalam Kelas'),
        katUmum: @js(in_array($initialTempat, $umumKats, true) ? $initialTempat : $defaultDailyKat),
        spesifikUmum: @js((!in_array($initialTempat, $standardKats, true) && !in_array($initialTempat, $umumKats, true)) ? $initialTempat : ''),
        selectedGmid: @js($initialGmid),
        selectedTpId: @js((string) old('tujuan_pembelajaran_id', $editItem->tujuan_pembelajaran_id ?? '')),
        tanggal: @js(old('tanggal', $editItem->tanggal ?? date('Y-m-d'))),
        jamMulai: @js(old('jam_mulai', $editItem?->jam_mulai ? substr($editItem->jam_mulai, 0, 5) : ($preselectedJadwal?->jam_mulai ? substr($preselectedJadwal->jam_mulai, 0, 5) : date('H:i')))),
        jamSelesai: @js(old('jam_selesai', $editItem?->jam_selesai ? substr($editItem->jam_selesai, 0, 5) : ($preselectedJadwal?->jam_selesai ? substr($preselectedJadwal->jam_selesai, 0, 5) : ''))),
        materiKbm: @js(old('materi', $editItem->materi ?? '')),
        metodeKbm: @js(old('metode', $editItem->metode ?? '')),
        materiUmum: @js(old('materi', $editItem->materi ?? '')),
        metodeUmum: @js(old('metode', $editItem->metode ?? '')),
        studentsByGm: @js($studentsByGuruMapel),
        tpsByGm: @js($tpsByGuruMapel ?? []),
        allJadwal: @js($allJadwal),
        kehadiran: @js($initialKehadiran),
        get currentStudents() {
            return this.studentsByGm[this.selectedGmid] || [];
        },
        get currentTps() {
            return this.tpsByGm[this.selectedGmid] || [];
        },
        get finalTempat() {
            if (this.mode === 'kbm') return this.katKbm;
            return this.spesifikUmum.trim() !== '' ? this.spesifikUmum.trim() : this.katUmum;
        },
        selectTodaySchedule(gmid, start, end, room) {
            this.mode = 'kbm';
            this.selectedGmid = String(gmid);
            if (start) this.jamMulai = start.substring(0, 5);
            if (end) this.jamSelesai = end.substring(0, 5);
            if (['Di Dalam Kelas', 'Lab Komputer', 'Lab IPA', 'Perpustakaan'].includes(room)) {
                this.katKbm = room;
            }
        },
        setAllHadir() {
            const list = this.currentStudents;
            const next = Object.assign({}, this.kehadiran);
            list.forEach(s => { next[s.id] = 'H'; });
            this.kehadiran = next;
        },
        statusOf(studentId) {
            return this.kehadiran[studentId] || 'H';
        },
        setStatus(studentId, val) {
            this.kehadiran[studentId] = val;
        }
     }">

    <!-- Header & Breadcrumb -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-gray-900 sm:text-2xl dark:text-white">{{ $title }}</h1>
            <p class="mt-1 text-xs text-gray-500 sm:text-sm dark:text-gray-400">
                Pilih jadwal KBM untuk Jurnal Mengajar Guru, atau gunakan tab Jurnal Harian untuk pekerjaan Tata Usaha / Tenaga Kependidikan / Dinas.
            </p>
        </div>
        <a href="{{ route('gtk.jurnal') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
            <x-svg.chevron-left class="size-4 rtl:rotate-180" />
            <span>Kembali ke Daftar</span>
        </a>
    </div>

    @if(isset($errors) && $errors->any())
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">
            <div class="font-bold mb-1">Periksa kembali isian formulir:</div>
            <ul class="list-disc ps-5 text-xs space-y-0.5">
                @foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form action="{{ $isEdit ? route('gtk.jurnal.update', $editItem->id) : route('gtk.jurnal.store') }}"
          method="POST"
          enctype="multipart/form-data"
          class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-visible">
        @csrf

        <input type="hidden" name="mode" :value="mode">
        <input type="hidden" name="tempat_kegiatan" :value="finalTempat">
        <input type="hidden" name="materi" :value="mode === 'kbm' ? materiKbm : materiUmum">
        <input type="hidden" name="metode" :value="mode === 'kbm' ? metodeKbm : metodeUmum">

        <!-- 2 Mode Tabs -->
        <div class="grid grid-cols-2 border-b border-gray-100 bg-gray-50/70 dark:border-gray-800 dark:bg-gray-900/50 rounded-t-2xl overflow-hidden">
            <button type="button" @click="mode = 'kbm'"
                    :class="mode === 'kbm' ? 'bg-white text-brand-600 border-b-2 border-brand-500 dark:bg-gray-900 dark:text-brand-400' : 'text-gray-500 hover:text-gray-700 dark:text-gray-400'"
                    class="py-3.5 px-4 text-xs sm:text-sm font-bold uppercase tracking-wide transition cursor-pointer">
                Jurnal Mengajar (KBM)
            </button>
            <button type="button" @click="mode = 'umum'"
                    :class="mode === 'umum' ? 'bg-white text-brand-600 border-b-2 border-brand-500 dark:bg-gray-900 dark:text-brand-400' : 'text-gray-500 hover:text-gray-700 dark:text-gray-400'"
                    class="py-3.5 px-4 text-xs sm:text-sm font-bold uppercase tracking-wide transition cursor-pointer">
                Jurnal Harian (TU / Non-KBM / Dinas)
            </button>
        </div>

        <div class="p-5 sm:p-6 space-y-6">
            <!-- TAB 1: KBM -->
            <div x-show="mode === 'kbm'" x-cloak class="space-y-5">
                @if($jadwalHariIni->isNotEmpty())
                    <div>
                        <h4 class="text-xs font-bold uppercase tracking-wider text-brand-600 dark:text-brand-400 mb-3">
                            Jadwal Anda Hari Ini ({{ $jadwalHariIni->first()->hari }}) — Klik Kartu untuk Isi Cepat
                        </h4>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach($jadwalHariIni as $jd)
                                <button type="button"
                                        @click="selectTodaySchedule('{{ $jd->guru_mapel_id }}', '{{ $jd->jam_mulai }}', '{{ $jd->jam_selesai }}', '{{ addslashes($jd->ruangan ?? '') }}')"
                                        :class="selectedGmid === '{{ $jd->guru_mapel_id }}' && jamMulai === '{{ substr($jd->jam_mulai, 0, 5) }}'
                                            ? 'border-brand-500 bg-brand-50/70 ring-2 ring-brand-500/20 dark:bg-brand-500/15'
                                            : 'border-gray-200 bg-white hover:border-brand-300 dark:border-gray-800 dark:bg-gray-900/40'"
                                        class="rounded-xl border p-3.5 text-start transition cursor-pointer">
                                    <div class="flex items-center justify-between gap-2 mb-1.5">
                                        <span class="rounded-md bg-brand-500 px-2 py-0.5 text-[11px] font-bold text-white">
                                            {{ substr($jd->jam_mulai, 0, 5) }} - {{ substr($jd->jam_selesai, 0, 5) }}
                                        </span>
                                        <span class="text-[11px] text-gray-400">{{ $jd->ruangan ?: 'Ruang Kelas' }}</span>
                                    </div>
                                    <div class="font-bold text-xs sm:text-sm text-gray-900 dark:text-white truncate">{{ $jd->nama_mapel }}</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">{{ $jd->nama_kelas }}</div>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Kategori Tempat KBM <span class="text-error-500">*</span></label>
                        <select x-model="katKbm" class="h-10.5 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            <option value="Di Dalam Kelas">Di Dalam Kelas (KBM)</option>
                            <option value="Lab Komputer">Lab Komputer (KBM)</option>
                            <option value="Lab IPA">Lab IPA (KBM)</option>
                            <option value="Perpustakaan">Perpustakaan (KBM)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Pilih Kelas &amp; Mata Pelajaran <span class="text-error-500">*</span></label>
                        <select name="guru_mapel_id" x-model="selectedGmid" :required="mode === 'kbm'"
                                class="h-10.5 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            <option value="">-- Pilih Kelas &amp; Mapel --</option>
                            @foreach($guruMapel as $gm)
                                <option value="{{ $gm->id }}">{{ $gm->nama_kelas }} — {{ $gm->nama_mapel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Tujuan Pembelajaran (TP) yang Diajarkan (Opsional — Terhubung ke Penilaian)</label>
                    <select name="tujuan_pembelajaran_id" x-model="selectedTpId"
                            class="h-10.5 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        <option value="">-- Pilih TP (jika pertemuan ini membahas TP tertentu) --</option>
                        <template x-for="tp in currentTps" :key="tp.id">
                            <option :value="String(tp.id)" x-text="tp.label" :selected="String(tp.id) === String(selectedTpId)"></option>
                        </template>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Materi yang Diajarkan <span class="text-error-500">*</span></label>
                    <textarea x-model="materiKbm" rows="3" placeholder="Tuliskan materi pembelajaran hari ini..."
                              class="w-full rounded-xl border border-gray-200 bg-white p-3.5 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Metode Pembelajaran <span class="text-error-500">*</span></label>
                    <input type="text" x-model="metodeKbm" placeholder="Contoh: Ceramah, Diskusi Kelompok, Praktikum..."
                           class="h-10.5 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                </div>
            </div>

            <!-- TAB 2: UMUM / DINAS -->
            <div x-show="mode === 'umum'" x-cloak class="space-y-5">
                <div class="rounded-xl border border-warning-200 bg-warning-50/80 p-3.5 text-xs text-warning-800 dark:border-warning-500/20 dark:bg-warning-500/10 dark:text-warning-300">
                    Gunakan tab ini untuk mengisi <strong>Jurnal Harian Tata Usaha / Tenaga Kependidikan</strong> (administrasi, persuratan, layanan siswa, arsip, perpustakaan, laboratorium) maupun kegiatan dinas/rapat di luar KBM rutin.
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Kategori / Unit Kegiatan</label>
                        <select x-model="katUmum" class="h-10.5 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            <option value="Ruang Tata Usaha">Ruang Tata Usaha / Administrasi</option>
                            <option value="Di Luar Kelas">Di Luar Kelas (Non-KBM / Dinas)</option>
                            <option value="Perpustakaan / Lab (Non-KBM)">Perpustakaan / Lab (Non-KBM)</option>
                            <option value="Lainnya">Lainnya (Kegiatan Harian)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Lokasi Spesifik / Nama Tempat (Opsional)</label>
                        <input type="text" x-model="spesifikUmum" placeholder="Contoh: Ruang TU, Aula, Ruang Guru, Bank BNI..."
                               class="h-10.5 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Nama Kegiatan / Uraian Tugas <span class="text-error-500">*</span></label>
                    <textarea x-model="materiUmum" rows="3" placeholder="Tuliskan rincian kegiatan atau tugas..."
                              class="w-full rounded-xl border border-gray-200 bg-white p-3.5 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Keterangan / Hasil Kegiatan</label>
                    <input type="text" x-model="metodeUmum" placeholder="Hasil atau metode pelaksanaan kegiatan..."
                           class="h-10.5 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                </div>
            </div>

            <!-- Shared Fields -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3 border-t border-gray-100 pt-5 dark:border-gray-800">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Tanggal Kegiatan <span class="text-error-500">*</span></label>
                    <input type="date" name="tanggal" x-model="tanggal" required
                           class="h-10.5 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Jam Mulai</label>
                    <input type="time" name="jam_mulai" x-model="jamMulai"
                           class="h-10.5 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Jam Selesai</label>
                    <input type="time" name="jam_selesai" x-model="jamSelesai"
                           class="h-10.5 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Catatan Tambahan (Opsional)</label>
                    <textarea name="catatan" rows="2" placeholder="Catatan khusus jika diperlukan..."
                              class="w-full rounded-xl border border-gray-200 bg-white p-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">{{ old('catatan', $editItem->catatan ?? '') }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Foto Dokumentasi (JPG/PNG, Maks 4MB)</label>
                    <input type="file" name="foto_kegiatan" accept="image/*"
                           class="block w-full rounded-xl border border-gray-200 p-2 text-xs text-gray-500 file:me-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-brand-600 dark:border-gray-700 dark:text-gray-300">
                    @if($isEdit && !empty($editItem->foto_kegiatan))
                        @php
                            $cleanEditFoto = ltrim((string) $editItem->foto_kegiatan, '/');
                            $editFotoUrl = asset('uploads/jurnal/' . $cleanEditFoto);
                            foreach (['uploads/jurnal/' . $cleanEditFoto, 'uploads/' . $cleanEditFoto, $cleanEditFoto] as $cand) {
                                if (file_exists(public_path($cand))) {
                                    $editFotoUrl = asset($cand);
                                    break;
                                }
                            }
                        @endphp
                        <div class="mt-2.5 flex items-center gap-3">
                            <a href="{{ $editFotoUrl }}" target="_blank" class="block overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700 shadow-theme-xs">
                                <img src="{{ $editFotoUrl }}" alt="Foto kegiatan sebelumnya" class="h-20 w-28 object-cover hover:scale-105 transition">
                            </a>
                            <a href="{{ $editFotoUrl }}" target="_blank" class="inline-flex items-center gap-1 text-xs font-medium text-brand-500 hover:underline">
                                <x-svg.eye class="size-3.5" /> Buka Foto Ukuran Penuh
                            </a>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Kehadiran Siswa (KBM Only) -->
            <div x-show="mode === 'kbm'" x-cloak class="rounded-2xl border border-gray-200 bg-gray-50/40 p-4 dark:border-gray-800 dark:bg-gray-900/30">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Kehadiran Siswa (Absensi Pertemuan)</h4>
                        <p class="text-[11px] text-gray-500">H = Hadir, S = Sakit, I = Izin, A = Alfa (otomatis terfilter sesuai mapel agama jika berlaku).</p>
                    </div>
                    <button type="button" x-show="currentStudents.length > 0" @click="setAllHadir()"
                            class="rounded-lg border border-success-200 bg-success-50 px-3 py-1.5 text-xs font-semibold text-success-700 hover:bg-success-100 cursor-pointer">
                        Tandai Hadir Semua (H)
                    </button>
                </div>

                <template x-if="currentStudents.length > 0">
                    <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
                        <table class="w-full text-start text-xs">
                            <thead>
                                <tr class="border-b border-gray-100 bg-gray-50 text-gray-500 dark:border-gray-800 dark:bg-gray-800/50">
                                    <th class="px-3 py-2.5 text-center w-10">No</th>
                                    <th class="px-3 py-2.5 text-start">Nama Siswa</th>
                                    <th class="px-3 py-2.5 text-center w-56">Status Kehadiran</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                <template x-for="(s, idx) in currentStudents" :key="s.id">
                                    <tr>
                                        <td class="px-3 py-2 text-center text-gray-400" x-text="idx + 1"></td>
                                        <td class="px-3 py-2 font-medium text-gray-800 dark:text-white" x-text="s.nama"></td>
                                        <td class="px-3 py-2">
                                            <div class="grid grid-cols-4 gap-1">
                                                <template x-for="st in ['H', 'S', 'I', 'A']" :key="st">
                                                    <label class="flex items-center justify-center rounded-lg border py-1 text-[11px] font-bold cursor-pointer transition"
                                                           :class="statusOf(s.id) === st
                                                               ? (st === 'H' ? 'border-success-500 bg-success-500 text-white' : (st === 'S' ? 'border-warning-500 bg-warning-500 text-white' : (st === 'I' ? 'border-blue-light-500 bg-blue-light-500 text-white' : 'border-error-500 bg-error-500 text-white')))
                                                               : 'border-gray-200 text-gray-500 dark:border-gray-700'">
                                                        <input type="radio" :name="'kehadiran[' + s.id + ']'" :value="st" :checked="statusOf(s.id) === st" @change="setStatus(s.id, st)" class="hidden">
                                                        <span x-text="st"></span>
                                                    </label>
                                                </template>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </template>
                <template x-if="currentStudents.length === 0">
                    <div class="py-6 text-center text-xs text-gray-400">
                        Pilih Kelas &amp; Mata Pelajaran terlebih dahulu untuk menampilkan daftar absensi siswa.
                    </div>
                </template>
            </div>

            <!-- Actions -->
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 pt-4 dark:border-gray-800">
                <a href="{{ route('gtk.jurnal') }}" class="rounded-xl border border-gray-200 px-4 py-2.5 text-xs sm:text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Batal</a>
                <div class="flex flex-wrap items-center gap-2.5">
                    <button type="submit" name="lanjut_asesmen" value="1" x-show="mode === 'kbm'" x-cloak
                            class="inline-flex items-center gap-2 rounded-xl border border-brand-500 bg-brand-50 px-4 py-2.5 text-xs sm:text-sm font-semibold text-brand-700 hover:bg-brand-100 dark:border-brand-500/40 dark:bg-brand-500/15 dark:text-brand-300 transition cursor-pointer">
                        <span>Simpan &amp; Input Nilai Pertemuan Ini</span>
                    </button>
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-6 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-theme-xs hover:bg-brand-600 cursor-pointer">
                        <x-svg.check class="size-4" />
                        <span>{{ $isEdit ? 'Perbarui Jurnal' : 'Simpan Jurnal' }}</span>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
