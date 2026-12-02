@extends('layouts.app')

@section('content')
@php
    $berkas = [
        ['id' => 'ijazah_sd', 'label' => 'Ijazah SD', 'value' => $siswa->ijazah_sd ?? '', 'type' => 'pdf'],
        ['id' => 'ijazah_smp', 'label' => 'Ijazah SMP', 'value' => $siswa->ijazah_smp ?? '', 'type' => 'pdf'],
        ['id' => 'ijazah_sma', 'label' => 'Ijazah SMA', 'value' => $siswa->ijazah_sma ?? '', 'type' => 'pdf'],
        ['id' => 'skl', 'label' => 'SKL (Surat Ket. Lulus)', 'value' => $siswa->skl ?? '', 'type' => 'pdf'],
        ['id' => 'e_ijazah', 'label' => 'e-Ijazah', 'value' => $siswa->e_ijazah ?? '', 'type' => 'pdf'],
        ['id' => 'file_sktm', 'label' => 'SKTM', 'value' => $siswa->file_sktm ?? '', 'type' => 'all'],
        ['id' => 'file_slip_gaji', 'label' => 'Slip Gaji', 'value' => $siswa->file_slip_gaji ?? '', 'type' => 'all'],
        ['id' => 'file_bansos', 'label' => 'Kartu Bansos', 'value' => $siswa->file_bansos ?? '', 'type' => 'all'],
    ];
@endphp
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Pengajuan Perubahan Data &amp; Berkas Siswa</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Siswa: <strong class="text-brand-600 dark:text-brand-400">{{ $siswa->nama }}</strong> ({{ $siswa->nisn ?: '-' }})</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ url('gtk/wali-kelas/riwayat-perubahan') }}" class="rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">Riwayat Pengajuan</a>
            <a href="{{ url('gtk/wali-kelas') }}" class="rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">&larr; Kembali</a>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-xs sm:text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">
            <ul class="list-disc ps-5 space-y-1">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="rounded-2xl border border-brand-200 bg-brand-50/60 p-4 text-xs sm:text-sm text-brand-800 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-200">
        <strong>Catatan Penting:</strong> Wali Kelas hanya dapat mengajukan permintaan perubahan identitas ke Admin/TU. Perubahan berlaku setelah disetujui oleh Admin/Operator Sekolah. Harap unggah lampiran berupa <strong>Foto/Scan Kartu Keluarga (KK)</strong> sebagai bukti valid.
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left: Berkas Dokumen Siswa -->
        <div class="lg:col-span-5 rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="text-sm font-bold text-success-700 dark:text-success-400 mb-4 flex items-center gap-2">
                <x-svg.file class="size-4" />
                <span>Berkas Dokumen Siswa</span>
            </h3>

            <form method="POST" action="{{ route('gtk.wali_kelas.upload_ijazah') }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <input type="hidden" name="siswa_id" value="{{ $siswa->id }}">

                @foreach($berkas as $b)
                    @php
                        $fileUrl = !empty($b['value']) ? asset('uploads/siswa/' . $b['value']) : null;
                        $isPdf = !empty($b['value']) && strtolower(pathinfo($b['value'], PATHINFO_EXTENSION)) === 'pdf';
                    @endphp
                    <div x-data="{ showPreview: false }" class="rounded-xl border border-gray-200 bg-gray-50/70 p-3 dark:border-gray-800 dark:bg-white/[0.02]">
                        <div class="flex items-center justify-between gap-2 mb-1.5">
                            <label class="text-xs font-bold text-gray-700 dark:text-gray-200">{{ $b['label'] }}</label>
                            @if($fileUrl)
                                <div class="flex items-center gap-2">
                                    <button type="button" @click="showPreview = !showPreview" class="rounded-full border border-brand-200 bg-white px-2 py-0.5 text-[11px] font-semibold text-brand-600 hover:bg-brand-50 dark:border-brand-500/30 dark:bg-gray-900 dark:text-brand-400 cursor-pointer">
                                        <span x-text="showPreview ? 'Tutup Preview' : 'Preview'"></span>
                                    </button>
                                    <a href="{{ $fileUrl }}" target="_blank" class="text-[11px] font-semibold text-success-600 hover:underline dark:text-success-400">Buka</a>
                                </div>
                            @endif
                        </div>

                        @if($fileUrl)
                            <p class="text-[11px] text-gray-500 dark:text-gray-400 truncate mb-2" title="{{ $b['value'] }}">{{ $b['value'] }}</p>
                            <div x-show="showPreview" x-cloak class="mb-2 rounded-lg overflow-hidden border border-gray-200 dark:border-gray-700 bg-white">
                                @if($isPdf)
                                    <iframe src="{{ $fileUrl }}" class="w-full h-56 border-0" title="Preview {{ $b['label'] }}"></iframe>
                                @else
                                    <img src="{{ $fileUrl }}" alt="Preview {{ $b['label'] }}" class="w-full h-auto max-h-60 object-contain">
                                @endif
                            </div>
                        @else
                            <p class="text-[11px] text-gray-400 italic mb-2">Belum ada file diunggah</p>
                        @endif

                        <input type="file" name="{{ $b['id'] }}" accept="{{ $b['type'] === 'pdf' ? '.pdf' : '.pdf,.jpg,.jpeg,.png' }}" class="block w-full text-xs text-gray-600 dark:text-gray-300 file:me-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-brand-700 hover:file:bg-brand-100 dark:file:bg-brand-500/15 dark:file:text-brand-300">
                    </div>
                @endforeach

                <button type="submit" class="w-full rounded-xl bg-success-500 py-2.5 px-4 text-xs sm:text-sm font-semibold text-white hover:bg-success-600 shadow-theme-xs transition cursor-pointer">
                    Update Berkas Dokumen
                </button>
                <p class="text-center text-[11px] text-gray-400">Maks. 2 MB per file &bull; Format PDF / JPG / PNG</p>
            </form>
        </div>

        <!-- Right: Form Pengajuan Perubahan Identitas -->
        <div class="lg:col-span-7 rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
            <form method="POST" action="{{ route('gtk.wali_kelas.req_perubahan.submit') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="siswa_id" value="{{ $siswa->id }}">

                <div class="grid grid-cols-1 md:grid-cols-2 divide-y md:divide-y-0 md:divide-x divide-gray-100 dark:divide-gray-800">
                    <!-- Column 1: Data Saat Ini + Upload KK + Alasan -->
                    <div class="p-5 space-y-4">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-200 flex items-center gap-2">
                            <span class="flex size-5 items-center justify-center rounded-full bg-gray-800 text-[11px] text-white dark:bg-gray-200 dark:text-gray-900">1</span>
                            <span>Data Saat Ini</span>
                        </h4>

                        <div class="rounded-xl bg-gray-50/80 dark:bg-white/[0.02] border border-gray-100 dark:border-gray-800 p-3.5 space-y-2 text-xs">
                            <div class="flex justify-between gap-2"><span class="text-gray-500">Nama Siswa</span><strong class="text-gray-900 dark:text-white text-end">{{ ($siswa->nama ?? '') ?: '-' }}</strong></div>
                            <div class="flex justify-between gap-2"><span class="text-gray-500">NISN</span><span class="font-mono text-gray-800 dark:text-gray-200">{{ ($siswa->nisn ?? '') ?: '-' }}</span></div>
                            <div class="flex justify-between gap-2"><span class="text-gray-500">NIK</span><span class="font-mono text-gray-800 dark:text-gray-200">{{ ($siswa->nik ?? '') ?: '-' }}</span></div>
                            <div class="flex justify-between gap-2"><span class="text-gray-500">TTL</span><span class="text-gray-800 dark:text-gray-200 text-end">{{ ($siswa->tempat_lahir ?? '') ?: '-' }}, {{ !empty($siswa->tanggal_lahir) ? format_tanggal_indo($siswa->tanggal_lahir) : '-' }}</span></div>
                            <div class="flex justify-between gap-2"><span class="text-gray-500">Nama Ayah</span><span class="text-gray-800 dark:text-gray-200 text-end">{{ ($siswa->nama_ayah ?? $siswa->ayah_nama ?? '') ?: '-' }}</span></div>
                            <div class="flex justify-between gap-2"><span class="text-gray-500">Nama Ibu</span><span class="text-gray-800 dark:text-gray-200 text-end">{{ ($siswa->nama_ibu ?? $siswa->ibu_nama ?? '') ?: '-' }}</span></div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Upload Lampiran Scan KK <span class="text-error-500">*</span></label>
                            <input type="file" name="foto_kk" required accept="image/*,.pdf" class="block w-full text-xs text-gray-600 dark:text-gray-300 file:me-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-brand-700 hover:file:bg-brand-100 dark:file:bg-brand-500/15 dark:file:text-brand-300">
                            <p class="text-[11px] text-gray-400 mt-1">Format: JPG, PNG, PDF. Maks: 2 MB.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Alasan Perubahan <span class="text-error-500">*</span></label>
                            <textarea name="keterangan" rows="3" required placeholder="Jelaskan alasan pengajuan koreksi identitas..." class="w-full rounded-xl border border-gray-300 bg-white p-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">{{ old('keterangan') }}</textarea>
                        </div>
                    </div>

                    <!-- Column 2: Data Baru -->
                    <div class="p-5 bg-gray-50/40 dark:bg-white/[0.01] space-y-3">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-brand-600 dark:text-brand-400 flex items-center gap-2">
                            <span class="flex size-5 items-center justify-center rounded-full bg-brand-500 text-[11px] text-white">2</span>
                            <span>Data Baru (Isi yang Diubah)</span>
                        </h4>

                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Nama Lengkap (Baru)</label>
                            <input type="text" name="nama" value="{{ old('nama') }}" placeholder="Nama sesuai dokumen resmi" class="h-9 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Tempat Lahir</label>
                                <input type="text" name="tempat_lahir" value="{{ old('tempat_lahir') }}" class="h-9 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Tanggal Lahir</label>
                                <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}" class="h-9 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">NISN (Baru)</label>
                            <input type="text" name="nisn" value="{{ old('nisn') }}" class="h-9 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">NIK (Baru)</label>
                            <input type="text" name="nik" value="{{ old('nik') }}" class="h-9 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Nama Ayah (Baru)</label>
                            <input type="text" name="nama_ayah" value="{{ old('nama_ayah') }}" class="h-9 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Nama Ibu (Baru)</label>
                            <input type="text" name="nama_ibu" value="{{ old('nama_ibu') }}" class="h-9 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        </div>
                    </div>
                </div>

                <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between gap-3 bg-white dark:bg-transparent">
                    <a href="{{ url('gtk/wali-kelas') }}" class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Kembali</a>
                    <button type="submit" class="rounded-xl bg-brand-500 px-5 py-2.5 text-xs sm:text-sm font-semibold text-white hover:bg-brand-600 shadow-theme-xs transition cursor-pointer">
                        Kirim Pengajuan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
