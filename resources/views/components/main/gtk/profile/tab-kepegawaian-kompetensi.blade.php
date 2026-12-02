@props([
    'gtk' => null,
    'statusPegawaiList' => collect(),
    'jenisPtkList' => collect(),
    'lembagaAngkatList' => collect(),
    'pangkatGolonganList' => collect(),
    'sumberGajiList' => collect(),
    'bankList' => collect(),
    'kebutuhanKhususList' => collect(),
    'tugasTambahanList' => collect(),
    'assignedTasks' => [],
    'isAdmin' => false,
])

@php
    $dateVal = static fn (?string $d) => ($d && $d !== '0000-00-00') ? $d : '';
    $inputCls = 'h-10.5 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white';
    $labelCls = 'block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5';
    $selectedMampu = old('mampu_menangani_kebutuhan_khusus');
    if ($selectedMampu === null) {
        $selectedMampu = !empty($gtk->mampu_menangani_kebutuhan_khusus)
            ? array_map('trim', explode(',', $gtk->mampu_menangani_kebutuhan_khusus))
            : [];
    }
    $selectedTasks = old('tugas_tambahan', $assignedTasks);
@endphp

{{-- TAB: KEPEGAWAIAN & BANK --}}
<div x-show="activeTab === 'kepegawaian'" x-cloak class="space-y-6">
    <div class="border-b border-gray-100 pb-3 dark:border-gray-800">
        <h4 class="text-sm font-bold uppercase tracking-wide text-brand-600 dark:text-brand-400">Data Kepegawaian &amp; Rekening Bank</h4>
        <p class="text-xs text-gray-500 dark:text-gray-400">Informasi SK pengangkatan, golongan, status PTK, KARPEG, dan rekening gaji/tunjangan.</p>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <div>
            <label class="{{ $labelCls }}">Status Kepegawaian</label>
            <x-ui.searchable-select
                name="status_kepegawaian"
                :options="$statusPegawaiList->map(fn($r) => ['value' => $r->nama, 'label' => $r->nama])->all()"
                :selected="old('status_kepegawaian', $gtk->status_kepegawaian ?? '')"
                placeholder="-- Pilih Status Kepegawaian --"
                searchPlaceholder="Cari status..." />
        </div>
        <div>
            <label class="{{ $labelCls }}">Jenis PTK <span class="text-error-500">*</span></label>
            <x-ui.searchable-select
                name="jenis_ptk"
                :options="$jenisPtkList->map(fn($r) => ['value' => $r->nama, 'label' => $r->nama])->all()"
                :selected="old('jenis_ptk', $gtk->jenis_ptk ?? '')"
                :required="true"
                placeholder="-- Pilih Jenis PTK --"
                searchPlaceholder="Cari jenis PTK..." />
        </div>
        <div>
            <label class="{{ $labelCls }}">NIP</label>
            <input type="text" name="nip"
                   oninput="const el = document.getElementById('gtkPreviewNip'); if (el) el.textContent = 'NIP: ' + (this.value || '-');"
                   value="{{ old('nip', $gtk->nip ?? '') }}" class="{{ $inputCls }}">
        </div>
        <div>
            <label class="{{ $labelCls }}">NIY / NIGK</label>
            <input type="text" name="niy_nigk" value="{{ old('niy_nigk', $gtk->niy_nigk ?? '') }}" class="{{ $inputCls }}">
        </div>
        <div>
            <label class="{{ $labelCls }}">Pangkat / Golongan</label>
            <x-ui.searchable-select
                name="pangkat_golongan"
                :options="$pangkatGolonganList->map(fn($r) => ['value' => $r->nama, 'label' => $r->nama])->all()"
                :selected="old('pangkat_golongan', $gtk->pangkat_golongan ?? '')"
                placeholder="-- Pilih Pangkat/Gol --"
                searchPlaceholder="Ketik golongan..." />
        </div>
        <div>
            <label class="{{ $labelCls }}">Lembaga Pengangkatan</label>
            <x-ui.searchable-select
                name="lembaga_pengangkatan"
                :options="$lembagaAngkatList->map(fn($r) => ['value' => $r->nama, 'label' => $r->nama])->all()"
                :selected="old('lembaga_pengangkatan', $gtk->lembaga_pengangkatan ?? '')"
                placeholder="-- Pilih Lembaga --"
                searchPlaceholder="Cari lembaga..." />
        </div>
        <div>
            <label class="{{ $labelCls }}">SK Pengangkatan</label>
            <input type="text" name="sk_pengangkatan" value="{{ old('sk_pengangkatan', $gtk->sk_pengangkatan ?? '') }}" class="{{ $inputCls }}">
        </div>
        <div>
            <label class="{{ $labelCls }}">TMT Pengangkatan</label>
            <input type="date" name="tmt_pengangkatan" value="{{ old('tmt_pengangkatan', $dateVal($gtk->tmt_pengangkatan ?? null)) }}" class="{{ $inputCls }}">
        </div>
        <div>
            <label class="{{ $labelCls }}">Sumber Gaji</label>
            <x-ui.searchable-select
                name="sumber_gaji"
                :options="$sumberGajiList->map(fn($r) => ['value' => $r->nama, 'label' => $r->nama])->all()"
                :selected="old('sumber_gaji', $gtk->sumber_gaji ?? '')"
                placeholder="-- Pilih Sumber Gaji --"
                searchPlaceholder="Cari sumber gaji..." />
        </div>
        <div>
            <label class="{{ $labelCls }}">SK CPNS</label>
            <input type="text" name="sk_cpns" value="{{ old('sk_cpns', $gtk->sk_cpns ?? '') }}" class="{{ $inputCls }}">
        </div>
        <div>
            <label class="{{ $labelCls }}">Tanggal CPNS</label>
            <input type="date" name="tanggal_cpns" value="{{ old('tanggal_cpns', $dateVal($gtk->tanggal_cpns ?? null)) }}" class="{{ $inputCls }}">
        </div>
        <div>
            <label class="{{ $labelCls }}">TMT PNS</label>
            <input type="date" name="tmt_pns" value="{{ old('tmt_pns', $dateVal($gtk->tmt_pns ?? null)) }}" class="{{ $inputCls }}">
        </div>
        <div>
            <label class="{{ $labelCls }}">No. KARPEG</label>
            <input type="text" name="karpeg" value="{{ old('karpeg', $gtk->karpeg ?? '') }}" class="{{ $inputCls }}">
        </div>
        <div>
            <label class="{{ $labelCls }}">No. KARIS / KARSU</label>
            <input type="text" name="karis_karsu" value="{{ old('karis_karsu', $gtk->karis_karsu ?? '') }}" class="{{ $inputCls }}">
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3 border-t border-gray-100 pt-5 dark:border-gray-800">
        <div>
            <label class="{{ $labelCls }}">Nama Bank</label>
            <x-ui.searchable-select
                name="bank"
                :options="$bankList->map(fn($r) => ['value' => $r->nama, 'label' => $r->nama])->all()"
                :selected="old('bank', $gtk->bank ?? '')"
                placeholder="-- Pilih Bank --"
                searchPlaceholder="Ketik nama bank..." />
        </div>
        <div>
            <label class="{{ $labelCls }}">Nomor Rekening Bank</label>
            <input type="text" name="nomor_rekening_bank" value="{{ old('nomor_rekening_bank', $gtk->nomor_rekening_bank ?? '') }}" class="{{ $inputCls }}">
        </div>
        <div>
            <label class="{{ $labelCls }}">Rekening Atas Nama</label>
            <input type="text" name="rekening_atas_nama" value="{{ old('rekening_atas_nama', $gtk->rekening_atas_nama ?? '') }}" class="{{ $inputCls }}">
        </div>
    </div>
</div>

{{-- TAB: KOMPETENSI & PENUGASAN --}}
<div x-show="activeTab === 'kompetensi'" x-cloak class="space-y-6">
    <div class="border-b border-gray-100 pb-3 dark:border-gray-800">
        <h4 class="text-sm font-bold uppercase tracking-wide text-brand-600 dark:text-brand-400">Kompetensi Khusus &amp; Penugasan</h4>
        <p class="text-xs text-gray-500 dark:text-gray-400">Keahlian khusus, lisensi kepala sekolah, surat tugas, serta tugas tambahan GTK.</p>
    </div>

    @if($isAdmin)
        <input type="hidden" name="tugas_tambahan_present" value="1">
        <div class="rounded-xl border border-brand-100 bg-brand-50/40 p-4 dark:border-brand-500/20 dark:bg-brand-500/[0.06]">
            <label class="{{ $labelCls }}">Tugas Tambahan (Multi-Pilih) — Tahun Ajaran Aktif</label>
            <x-ui.searchable-select
                name="tugas_tambahan"
                :options="$tugasTambahanList"
                :selected="$selectedTasks"
                :multiple="true"
                placeholder="-- Pilih Tugas Tambahan --"
                searchPlaceholder="Ketik tugas tambahan (Kurikulum, Wali Kelas, Sarpras...)" />
            <p class="mt-1.5 text-[11px] text-gray-500 dark:text-gray-400">
                Hak akses menu tambahan di Portal GTK otomatis mengikuti tugas tambahan yang dipilih di sini.
            </p>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="space-y-4">
            <h5 class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 border-b border-gray-100 pb-2 dark:border-gray-800">Kompetensi</h5>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label class="{{ $labelCls }}">Lisensi Kepala Sekolah</label>
                    <x-ui.searchable-select
                        name="sudah_lisensi_kepala_sekolah"
                        :options="['Tidak' => 'Tidak', 'Ya' => 'Ya']"
                        :selected="old('sudah_lisensi_kepala_sekolah', $gtk->sudah_lisensi_kepala_sekolah ?? 'Tidak')"
                        :clearable="false" />
                </div>
                <div>
                    <label class="{{ $labelCls }}">Pernah Diklat Kepengawasan</label>
                    <x-ui.searchable-select
                        name="pernah_diklat_kepengawasan"
                        :options="['Tidak' => 'Tidak', 'Ya' => 'Ya']"
                        :selected="old('pernah_diklat_kepengawasan', $gtk->pernah_diklat_kepengawasan ?? 'Tidak')"
                        :clearable="false" />
                </div>
                <div>
                    <label class="{{ $labelCls }}">NUKS</label>
                    <input type="text" name="nuks" value="{{ old('nuks', $gtk->nuks ?? '') }}" class="{{ $inputCls }}">
                </div>
                <div>
                    <label class="{{ $labelCls }}">Keahlian Laboratorium</label>
                    <input type="text" name="keahlian_laboratorium" value="{{ old('keahlian_laboratorium', $gtk->keahlian_laboratorium ?? '') }}" class="{{ $inputCls }}">
                </div>
                <div class="sm:col-span-2">
                    <label class="{{ $labelCls }}">Mampu Menangani Kebutuhan Khusus</label>
                    <x-ui.searchable-select
                        name="mampu_menangani_kebutuhan_khusus"
                        :options="$kebutuhanKhususList->map(fn($r) => ['value' => $r->nama, 'label' => $r->nama])->all()"
                        :selected="$selectedMampu"
                        :multiple="true"
                        placeholder="-- Pilih Kebutuhan Khusus --"
                        searchPlaceholder="Cari kebutuhan khusus..." />
                </div>
                <div>
                    <label class="{{ $labelCls }}">Keahlian Braille?</label>
                    <x-ui.searchable-select
                        name="keahlian_braille"
                        :options="['Tidak' => 'Tidak', 'Ya' => 'Ya']"
                        :selected="old('keahlian_braille', $gtk->keahlian_braille ?? 'Tidak')"
                        :clearable="false" />
                </div>
                <div>
                    <label class="{{ $labelCls }}">Keahlian Bahasa Isyarat?</label>
                    <x-ui.searchable-select
                        name="keahlian_bahasa_isyarat"
                        :options="['Tidak' => 'Tidak', 'Ya' => 'Ya']"
                        :selected="old('keahlian_bahasa_isyarat', $gtk->keahlian_bahasa_isyarat ?? 'Tidak')"
                        :clearable="false" />
                </div>
            </div>
        </div>

        <div class="space-y-4">
            <h5 class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 border-b border-gray-100 pb-2 dark:border-gray-800">Penugasan</h5>
            <div class="space-y-4">
                <div>
                    <label class="{{ $labelCls }}">No. Surat Tugas</label>
                    <input type="text" name="no_surat_tugas" value="{{ old('no_surat_tugas', $gtk->no_surat_tugas ?? '') }}" class="{{ $inputCls }}">
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="{{ $labelCls }}">Tanggal Surat Tugas</label>
                        <input type="date" name="tanggal_surat_tugas" value="{{ old('tanggal_surat_tugas', $dateVal($gtk->tanggal_surat_tugas ?? null)) }}" class="{{ $inputCls }}">
                    </div>
                    <div>
                        <label class="{{ $labelCls }}">TMT Tugas</label>
                        <input type="date" name="tmt_tugas" value="{{ old('tmt_tugas', $dateVal($gtk->tmt_tugas ?? null)) }}" class="{{ $inputCls }}">
                    </div>
                </div>
                <div>
                    <label class="{{ $labelCls }}">Status Sekolah Induk?</label>
                    <x-ui.searchable-select
                        name="status_sekolah_induk"
                        :options="['Ya' => 'Ya', 'Tidak' => 'Tidak']"
                        :selected="old('status_sekolah_induk', $gtk->status_sekolah_induk ?? 'Ya')"
                        :clearable="false" />
                </div>
            </div>
        </div>
    </div>
</div>
