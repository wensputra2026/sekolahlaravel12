@props([
    'actionUrl',
    'years' => collect(),
    'activeYear' => null,
])

<div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
    <div class="flex flex-col gap-1 border-b border-gray-100 pb-4 dark:border-gray-800">
        <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Upload Excel Export Dapodik (Mode Update / Upsert)</h3>
        <p class="text-xs text-gray-500 dark:text-gray-400">
            Mendukung langsung file export resmi Dapodik: <code>daftar-guru-*.xlsx</code>, <code>daftar_pd-*.xlsx</code> (header 2 baris Ayah/Ibu/Wali), <code>profil-*.xlsx</code>, dan <code>Daftar Peserta Didik Keluar *.xls</code>.
            Data yang sudah ada diperbarui secara non-destruktif tanpa menghapus foto, berkas unggahan, atau akun login.
        </p>
    </div>

    <form action="{{ $actionUrl }}" method="POST" enctype="multipart/form-data" class="mt-5 space-y-5">
        @csrf
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div class="md:col-span-2">
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">File Excel Dapodik (.xlsx / .xls)</label>
                <input type="file" name="file_excel" accept=".xlsx,.xls,.csv" required
                       class="block w-full rounded-lg border border-gray-300 bg-transparent px-3 py-2 text-sm text-gray-800 file:me-3 file:rounded-md file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-brand-600 hover:file:bg-brand-100 dark:border-gray-700 dark:text-white/90 dark:file:bg-brand-500/20 dark:file:text-brand-300">
            </div>

            <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Jenis Data</label>
                <select name="mode" class="h-10.5 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                    <option value="auto" selected>Deteksi Otomatis (Disarankan)</option>
                    <option value="gtk">Daftar Guru / PTK (daftar-guru-*.xlsx)</option>
                    <option value="formulir_ptk">Formulir Individu PTK (formulir_ptk_*.xlsx)</option>
                    <option value="siswa">Daftar Peserta Didik (daftar_pd-*.xlsx)</option>
                    <option value="profil_sekolah">Profil Sekolah Multi-Sheet (profil-*.xlsx)</option>
                    <option value="siswa_keluar">Peserta Didik Keluar / Alumni (*.xls / .xlsx)</option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300">Target Tahun Ajaran (Peserta Didik & Rombel)</label>
                <select name="school_year_id" class="h-10.5 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                    @foreach($years as $y)
                        <option value="{{ $y->id }}" @selected(($activeYear?->id ?? null) == $y->id)>
                            {{ $y->year }} ({{ $y->semester }}){{ $y->status === 'Active' ? ' — Aktif' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex flex-col justify-end gap-2 pb-1">
                <label class="inline-flex items-center gap-2 text-xs text-gray-700 dark:text-gray-300">
                    <input type="checkbox" name="auto_create_kelas" value="1" checked class="size-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500">
                    <span>Otomatis buat / sinkronkan Rombel Kelas dari kolom <strong>Rombel Saat Ini</strong></span>
                </label>
                <label class="inline-flex items-center gap-2 text-xs text-gray-700 dark:text-gray-300">
                    <input type="checkbox" name="create_users" value="1" class="size-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500">
                    <span>Otomatis buatkan akun login GTK / Siswa yang belum memiliki akun</span>
                </label>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3 pt-2">
            <button type="submit" name="action_mode" value="preview"
                    class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                <x-svg.search class="size-4" />
                <span>Simulasi Preview (Dry-Run)</span>
            </button>
            <button type="submit" name="action_mode" value="commit"
                    class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-600 shadow-theme-xs">
                <x-svg.check-circle class="size-4" />
                <span>Jalankan Update-Import Dapodik</span>
            </button>
        </div>
    </form>
</div>
