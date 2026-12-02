@extends('layouts.app')

@section('content')
@php
    $resolveSchoolAsset = function (?string $filename) {
        if (empty($filename)) return '';
        if (str_starts_with($filename, 'http://') || str_starts_with($filename, 'https://')) return $filename;
        $clean = ltrim($filename, '/');
        foreach ([$clean, 'uploads/school/' . basename($clean), 'uploads/images/' . basename($clean), 'uploads/' . $clean] as $cand) {
            if (file_exists(public_path($cand))) {
                return asset($cand);
            }
        }
        return upload_url($filename);
    };

    $logoUrl = $resolveSchoolAsset($school->logo ?? null);
    if (empty($logoUrl) && function_exists('school_logo')) {
        $fallbackLogo = school_logo('');
        if (!empty($fallbackLogo)) {
            $logoUrl = $fallbackLogo;
        }
    }
    $faviconUrl = $resolveSchoolAsset($school->favicon ?? null);
    $ttdUrl = $resolveSchoolAsset($school->ttd_kepsek ?? null);
@endphp
<div class="space-y-6" x-data="{
    logoPreview: @js($logoUrl),
    faviconPreview: @js($faviconUrl),
    ttdPreview: @js($ttdUrl),
    onFile(event, prop) {
        const f = event.target.files?.[0];
        if (f) this[prop] = URL.createObjectURL(f);
    }
}">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Profil & Identitas Sekolah</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Konfigurasi data resmi SMA Negeri Benlutu (NPSN, Visi-Misi, Kontak).</p>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">
            {{ session('success') }}
        </div>
    @endif

    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <form action="{{ url('admin/profil_sekolah/update') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Nama Resmi Sekolah *</label>
                    <input type="text" name="nama_sekolah" value="{{ old('nama_sekolah', $school->nama_sekolah ?? '') }}" required class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">NPSN</label>
                    <input type="text" name="npsn" value="{{ old('npsn', $school->npsn ?? '') }}" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Email Sekolah</label>
                    <input type="email" name="email" value="{{ old('email', $school->email ?? '') }}" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Nomor Telepon</label>
                    <input type="text" name="telepon" value="{{ old('telepon', $school->telepon ?? '') }}" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Nama Kepala Sekolah</label>
                    <input type="text" name="nama_kepsek" value="{{ old('nama_kepsek', $school->nama_kepsek ?? '') }}" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">NIP Kepala Sekolah</label>
                    <input type="text" name="nip_kepsek" value="{{ old('nip_kepsek', $school->nip_kepsek ?? '') }}" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Alamat Lengkap</label>
                <textarea name="alamat" rows="2" class="w-full rounded-xl border border-gray-200 bg-white p-3 text-xs sm:text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">{{ old('alamat', $school->alamat ?? '') }}</textarea>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Kecamatan</label>
                    <input type="text" name="kecamatan" value="{{ old('kecamatan', $school->kecamatan ?? '') }}" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Kabupaten / Kota</label>
                    <input type="text" name="kabupaten_kota" value="{{ old('kabupaten_kota', $school->kabupaten_kota ?? '') }}" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Provinsi</label>
                    <input type="text" name="provinsi" value="{{ old('provinsi', $school->provinsi ?? '') }}" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Website</label>
                    <input type="text" name="website" value="{{ old('website', $school->website ?? '') }}" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="rounded-xl border border-gray-100 bg-gray-50/50 p-4 dark:border-gray-800 dark:bg-gray-900/40">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-2">Logo Sekolah</label>
                    <template x-if="logoPreview">
                        <div class="mb-3 flex items-center justify-center rounded-xl border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-800">
                            <img :src="logoPreview" alt="Logo Sekolah" class="h-24 w-24 object-contain" />
                        </div>
                    </template>
                    <template x-if="!logoPreview">
                        <div class="mb-3 flex h-28 items-center justify-center rounded-xl border border-dashed border-gray-200 bg-white text-xs text-gray-400 dark:border-gray-700 dark:bg-gray-800">
                            Belum ada logo
                        </div>
                    </template>
                    <input type="file" name="logo" accept="image/*" @change="onFile($event, 'logoPreview')"
                        class="block w-full rounded-xl border border-gray-200 bg-white px-2.5 py-1.5 text-xs text-gray-700 file:me-2 file:rounded-lg file:border-0 file:bg-brand-50 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-brand-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:file:bg-brand-500/15 dark:file:text-brand-400" />
                </div>

                <div class="rounded-xl border border-gray-100 bg-gray-50/50 p-4 dark:border-gray-800 dark:bg-gray-900/40">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-2">Favicon</label>
                    <template x-if="faviconPreview">
                        <div class="mb-3 flex items-center justify-center rounded-xl border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-800">
                            <img :src="faviconPreview" alt="Favicon Sekolah" class="h-24 w-24 object-contain" />
                        </div>
                    </template>
                    <template x-if="!faviconPreview">
                        <div class="mb-3 flex h-28 items-center justify-center rounded-xl border border-dashed border-gray-200 bg-white text-xs text-gray-400 dark:border-gray-700 dark:bg-gray-800">
                            Belum ada favicon
                        </div>
                    </template>
                    <input type="file" name="favicon" accept="image/*" @change="onFile($event, 'faviconPreview')"
                        class="block w-full rounded-xl border border-gray-200 bg-white px-2.5 py-1.5 text-xs text-gray-700 file:me-2 file:rounded-lg file:border-0 file:bg-brand-50 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-brand-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:file:bg-brand-500/15 dark:file:text-brand-400" />
                </div>

                <div class="rounded-xl border border-gray-100 bg-gray-50/50 p-4 dark:border-gray-800 dark:bg-gray-900/40">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-2">TTD Kepala Sekolah</label>
                    <template x-if="ttdPreview">
                        <div class="mb-3 flex items-center justify-center rounded-xl border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-800">
                            <img :src="ttdPreview" alt="TTD Kepala Sekolah" class="h-24 w-full object-contain" />
                        </div>
                    </template>
                    <template x-if="!ttdPreview">
                        <div class="mb-3 flex h-28 items-center justify-center rounded-xl border border-dashed border-gray-200 bg-white text-xs text-gray-400 dark:border-gray-700 dark:bg-gray-800">
                            Belum ada TTD
                        </div>
                    </template>
                    <input type="file" name="ttd_kepsek" accept="image/*" @change="onFile($event, 'ttdPreview')"
                        class="block w-full rounded-xl border border-gray-200 bg-white px-2.5 py-1.5 text-xs text-gray-700 file:me-2 file:rounded-lg file:border-0 file:bg-brand-50 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-brand-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:file:bg-brand-500/15 dark:file:text-brand-400" />
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Visi Sekolah</label>
                    <textarea name="visi" rows="4" class="w-full rounded-xl border border-gray-200 bg-white p-3 text-xs sm:text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">{{ old('visi', $school->visi ?? '') }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Misi Sekolah</label>
                    <textarea name="misi" rows="4" class="w-full rounded-xl border border-gray-200 bg-white p-3 text-xs sm:text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">{{ old('misi', $school->misi ?? '') }}</textarea>
                </div>
            </div>
            <div class="flex justify-end pt-3">
                <button type="submit" class="px-6 py-2.5 rounded-xl text-xs sm:text-sm font-semibold bg-brand-500 text-white shadow-theme-xs hover:bg-brand-600 transition">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
