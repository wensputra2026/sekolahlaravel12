{{-- Plotting Guru Mapel Otomatis dari Data GTK / Dapodik: Admin & Tata Usaha tinggal tetapkan Hari & Jam --}}
<div x-data="{
    onlyUnscheduled: {{ $unscheduledCount > 0 ? 'true' : 'false' }},
    quickSearch: '',
    rows: @js($allPlottings->map(fn ($gm) => [
        'id'            => (int) $gm->id,
        'kelas_id'      => (string) ($gm->kelas_id ?? ''),
        'kelas_nama'    => (string) ($gm->kelas?->nama ?? '-'),
        'mapel_id'      => (string) ($gm->mata_pelajaran_id ?? ''),
        'mapel_nama'    => (string) ($gm->mataPelajaran?->nama ?? '-'),
        'gtk_id'        => (string) ($gm->gtk_id ?? ''),
        'gtk_nama'      => (string) ($gm->gtk?->nama ?? '-'),
        'scheduled_cnt' => (int) ($gm->jadwal_pelajaran_count ?? 0),
        'hari'          => (string) ($selected_hari ?: 'Senin'),
        'jam_mulai'     => '07:15',
        'jam_selesai'   => '08:45',
        'ruangan'       => (string) ($gm->kelas?->nama ?? ''),
        'saving'        => false,
        'error'         => '',
        'saved_msg'     => '',
    ])->values()->all()),
    filteredRows() {
        const q = (this.quickSearch || '').trim().toLowerCase();
        return this.rows.filter((r) => {
            if (this.onlyUnscheduled && r.scheduled_cnt > 0) return false;
            if (!q) return true;
            return r.kelas_nama.toLowerCase().includes(q)
                || r.mapel_nama.toLowerCase().includes(q)
                || r.gtk_nama.toLowerCase().includes(q);
        });
    },
    applyRowPreset(r, val) {
        if (!val || !val.includes('|')) return;
        const [m, s] = val.split('|');
        r.jam_mulai = m;
        r.jam_selesai = s;
        r.error = '';
    },
    async saveRow(r) {
        if (!r.hari || !r.jam_mulai || !r.jam_selesai) {
            r.error = 'Hari, Jam Mulai, dan Jam Selesai wajib diisi.';
            return;
        }
        r.saving = true;
        r.error = '';
        r.saved_msg = '';
        try {
            const csrf = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
            const body = new FormData();
            body.append('_token', csrf);
            body.append('guru_mapel_id', String(r.id));
            body.append('kelas_id', r.kelas_id);
            body.append('mata_pelajaran_id', r.mapel_id);
            body.append('gtk_id', r.gtk_id);
            body.append('hari', r.hari);
            body.append('jam_mulai', r.jam_mulai);
            body.append('jam_selesai', r.jam_selesai);
            body.append('ruangan', r.ruangan || r.kelas_nama);

            const res = await fetch(@js($jadwalBaseUrl . '/store'), {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf },
                body
            });
            const d = await res.json();
            if (!res.ok || d.status !== 'ok') {
                r.error = d.message || 'Bentrok atau gagal menyimpan jadwal.';
            } else {
                r.scheduled_cnt++;
                r.saved_msg = 'Tersimpan (' + r.hari + ' ' + r.jam_mulai + '–' + r.jam_selesai + ')';
            }
        } catch (_) {
            r.error = 'Kesalahan jaringan saat menyimpan jadwal.';
        }
        r.saving = false;
    }
}">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 bg-brand-50/40 px-4 py-3.5 sm:px-6 dark:border-gray-800 dark:bg-brand-500/5">
        <div>
            <div class="text-xs font-bold text-gray-900 dark:text-white">
                Plotting Otomatis dari Data GTK / Dapodik (TA {{ $active_year?->year }} {{ $active_year?->semester }})
            </div>
            <p class="text-[11px] text-gray-500 dark:text-gray-400">
                Guru Pengampu, Mata Pelajaran, dan Kelas sudah terisi otomatis. Admin / Tata Usaha cukup pilih <strong>Hari</strong> &amp; <strong>Jam</strong> lalu klik <strong>Simpan</strong> (otomatis cek bentrok).
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <input type="text" x-model="quickSearch" placeholder="Cari cepat guru / mapel / kelas..."
                class="h-9 w-56 rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 placeholder:text-gray-400 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white">
            <label class="inline-flex h-9 items-center gap-2 rounded-xl border border-gray-200 bg-white px-3 text-xs font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 cursor-pointer">
                <input type="checkbox" x-model="onlyUnscheduled" class="rounded border-gray-300 text-brand-600">
                <span>Hanya yang belum dijadwalkan</span>
            </label>
        </div>
    </div>

    <div class="max-w-full overflow-x-auto">
        <table class="w-full text-start border-collapse">
            <thead>
                <tr class="border-b border-gray-100 bg-gray-50/75 text-start text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:border-gray-800 dark:bg-gray-900/50 dark:text-gray-400">
                    <th class="px-4 py-3 w-10">#</th>
                    <th class="px-3 py-3">Kelas</th>
                    <th class="px-3 py-3">Mata Pelajaran &amp; Guru (Otomatis)</th>
                    <th class="px-3 py-3 w-32">Hari</th>
                    <th class="px-3 py-3">Jam Pelajaran (Preset / Mulai–Selesai)</th>
                    <th class="px-3 py-3 w-36">Ruangan</th>
                    <th class="px-4 py-3 text-end w-32">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 text-xs dark:divide-gray-800">
                <template x-for="(r, idx) in filteredRows()" :key="r.id">
                    <tr class="hover:bg-gray-50/60 dark:hover:bg-white/[0.02]" :class="r.error ? 'bg-error-50/40 dark:bg-error-500/[0.05]' : ''">
                        <td class="px-4 py-3 text-gray-400" x-text="idx + 1"></td>
                        <td class="px-3 py-3 whitespace-nowrap">
                            <span class="rounded-lg border border-gray-200 bg-gray-50 px-2 py-0.5 text-xs font-semibold text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200" x-text="r.kelas_nama"></span>
                            <div class="mt-1">
                                <span x-show="r.scheduled_cnt > 0" class="inline-flex items-center rounded-full bg-success-50 px-2 py-0.5 text-[10px] font-semibold text-success-700 dark:bg-success-500/15 dark:text-success-300" x-text="r.scheduled_cnt + ' sesi terjadwal'"></span>
                                <span x-show="r.scheduled_cnt === 0" class="inline-flex items-center rounded-full bg-warning-50 px-2 py-0.5 text-[10px] font-semibold text-warning-700 dark:bg-warning-500/15 dark:text-warning-300">Belum diatur</span>
                            </div>
                        </td>
                        <td class="px-3 py-3 min-w-[200px]">
                            <div class="font-semibold text-gray-900 dark:text-white" x-text="r.mapel_nama"></div>
                            <div class="text-[11px] text-gray-500 dark:text-gray-400" x-text="r.gtk_nama"></div>
                            <div x-show="r.error" x-cloak class="mt-1 text-[11px] font-medium text-error-600 dark:text-error-400" x-text="r.error"></div>
                            <div x-show="r.saved_msg" x-cloak class="mt-1 text-[11px] font-medium text-success-600 dark:text-success-400" x-text="r.saved_msg"></div>
                        </td>
                        <td class="px-3 py-3">
                            <select x-model="r.hari" @change="r.error = ''"
                                class="h-9 w-full rounded-lg border border-gray-200 bg-white px-2 text-xs font-medium text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                                @foreach($hariList as $h)
                                    <option value="{{ $h }}">{{ $h }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td class="px-3 py-3">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <select @change="applyRowPreset(r, $event.target.value)"
                                    class="h-9 rounded-lg border border-gray-200 bg-gray-50 px-2 text-[11px] font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                                    <option value="">Preset JP...</option>
                                    @foreach($slotPresets as $p)
                                        <option value="{{ $p['mulai'] }}|{{ $p['selesai'] }}">{{ $p['label'] }}</option>
                                    @endforeach
                                </select>
                                <input type="time" x-model="r.jam_mulai" @change="r.error = ''"
                                    class="h-9 w-24 rounded-lg border border-gray-200 bg-white px-2 text-xs font-mono text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                                <span class="text-gray-400">–</span>
                                <input type="time" x-model="r.jam_selesai" @change="r.error = ''"
                                    class="h-9 w-24 rounded-lg border border-gray-200 bg-white px-2 text-xs font-mono text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                            </div>
                        </td>
                        <td class="px-3 py-3">
                            <input type="text" x-model="r.ruangan" :placeholder="r.kelas_nama"
                                class="h-9 w-full rounded-lg border border-gray-200 bg-white px-2.5 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                        </td>
                        <td class="px-4 py-3 text-end whitespace-nowrap">
                            <button type="button" @click="saveRow(r)" :disabled="r.saving"
                                class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg bg-brand-600 px-3 text-xs font-semibold text-white hover:bg-brand-700 disabled:opacity-50 transition cursor-pointer">
                                <span x-text="r.saving ? 'Menyimpan...' : (r.scheduled_cnt > 0 ? '+ Sesi' : 'Simpan')"></span>
                            </button>
                        </td>
                    </tr>
                </template>
                <tr x-show="filteredRows().length === 0">
                    <td colspan="7" class="px-5 py-10 text-center text-xs text-gray-400">
                        <span x-show="rows.length === 0">Belum ada data plotting Guru Mapel di TA aktif. Jalankan sinkronisasi Dapodik terlebih dahulu di menu Sinkronisasi Dapodik.</span>
                        <span x-show="rows.length > 0">Semua plotting Guru Mapel sesuai filter sudah terjadwal! Klik tab <strong>Tabel</strong> atau <strong>Grid Mingguan</strong> untuk melihat hasil jadwal.</span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
