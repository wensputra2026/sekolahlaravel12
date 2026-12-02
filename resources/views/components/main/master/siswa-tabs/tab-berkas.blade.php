@props([
    'siswa' => null,
])

@php
    $docs = [
        'ijazah_sd' => 'Ijazah SD / Sederajat',
        'ijazah_smp' => 'Ijazah SMP / Sederajat',
        'ijazah_sma' => 'Ijazah SMA',
        'skl' => 'Surat Keterangan Lulus (SKL)',
        'e_ijazah' => 'Dokumen E-Ijazah',
        'file_kk' => 'Kartu Keluarga (KK)',
        'file_sktm' => 'Surat Keterangan Tidak Mampu (SKTM)',
        'file_slip_gaji' => 'Slip Gaji Orang Tua',
        'file_bansos' => 'Kartu Bantuan Sosial (KIP/PKH/KKS)',
    ];
@endphp

<div class="space-y-6">
    <div>
        <h4 class="text-xs font-bold text-brand-600 dark:text-brand-400 uppercase tracking-wider mb-4 border-b border-gray-100 dark:border-gray-800 pb-2">
            Arsip Dokumen &amp; Berkas Pendukung Siswa (PDF / Gambar)
        </h4>

        <div class="mb-5 max-w-md">
            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Jenis Bantuan Sosial (Jika Mengunggah Kartu Bansos)</label>
            <select name="jenis_bansos" class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white cursor-pointer">
                <option value="">-- Tidak Ada / Pilih Jenis Bansos --</option>
                @foreach(['KIP (Kartu Indonesia Pintar)', 'PKH (Program Keluarga Harapan)', 'KKS (Kartu Keluarga Sejahtera)', 'KPS (Kartu Perlindungan Sosial)', 'Lainnya'] as $jb)
                    <option value="{{ $jb }}" {{ old('jenis_bansos', $siswa->jenis_bansos ?? '') === $jb ? 'selected' : '' }}>{{ $jb }}</option>
                @endforeach
            </select>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($docs as $field => $label)
                @php $currentFile = $siswa?->{$field} ?? null; @endphp
                <div class="rounded-xl border border-gray-200 bg-gray-50/50 p-4 dark:border-gray-800 dark:bg-white/[0.02] flex flex-col justify-between gap-3">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <span class="text-xs font-bold text-gray-800 dark:text-white">{{ $label }}</span>
                            @if($currentFile)
                                <span class="inline-flex items-center rounded-full bg-success-50 px-2 py-0.5 text-[10px] font-semibold text-success-700 dark:bg-success-500/10 dark:text-success-400">Tersedia</span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-medium text-gray-500 dark:bg-gray-800 dark:text-gray-400">Belum Ada</span>
                            @endif
                        </div>
                        <p class="text-[11px] text-gray-400">Format: PDF, JPG, PNG (Maks 2MB)</p>
                    </div>

                    <div class="space-y-2">
                        <input type="file" name="{{ $field }}" accept=".pdf,.jpg,.jpeg,.png"
                            class="w-full rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 file:me-2 file:rounded file:border-0 file:bg-brand-50 file:px-2 file:py-1 file:text-[11px] file:font-semibold file:text-brand-700">

                        @if($currentFile)
                            <a href="{{ asset('uploads/siswa/' . $currentFile) }}" target="_blank"
                                class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-400">
                                <x-svg.eye class="size-3.5" />
                                <span>Lihat Berkas Saat Ini</span>
                            </a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
