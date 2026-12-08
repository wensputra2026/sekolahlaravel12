@extends('layouts.app')

@section('content')
<div class="w-full max-w-full min-w-0 space-y-6" x-data="{
    searchInWali: '',
    searchAvailable: '',
    assignedIds: {{ json_encode($students_in_wali->pluck('id')->values()->all()) }}
}">

    <!-- Page Header & Breadcrumb -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-gray-900 sm:text-2xl dark:text-white">
                Atur Anak Wali: {{ $gtk->nama }}
            </h1>
            <p class="mt-1 text-xs text-gray-500 sm:text-sm dark:text-gray-400">
                NIP: {{ $gtk->nip ?: ($gtk->nuptk ?: '-') }} &bull; Jabatan: {{ $gtk->jabatan_tampil ?? ($gtk->tugas_tambahan ?: ($gtk->jenis_ptk ?? 'Guru')) }}
            </p>
        </div>
    </div>

    <form action="{{ route('admin.master.guru_wali.save', $gtk->id) }}" method="POST">
        @csrf

        <div class="mb-5 grid grid-cols-1 sm:grid-cols-3 gap-3 rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900 text-xs">
            <div>
                <label class="block font-semibold text-gray-600 dark:text-gray-300 mb-1">Mode Periode Penugasan</label>
                <select name="periode_type" class="h-9 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    <option value="tahunan" {{ ($policy['assignment_mode'] ?? 'tahunan') === 'tahunan' ? 'selected' : '' }}>Mode Tahunan (1 Tahun Pelajaran)</option>
                    <option value="semester" {{ ($policy['assignment_mode'] ?? 'tahunan') === 'semester' ? 'selected' : '' }}>Mode Semester (Semester Aktif Saja)</option>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-gray-600 dark:text-gray-300 mb-1">SK Penugasan (Opsional)</label>
                <select name="sk_id" class="h-9 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    <option value="">-- Tanpa SK Khusus --</option>
                    @foreach($skList ?? [] as $sk)
                        <option value="{{ $sk->id }}">{{ $sk->nomor_sk }} ({{ $sk->tahun_pelajaran }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-gray-600 dark:text-gray-300 mb-1">Alasan / Catatan Perubahan</label>
                <input type="text" name="alasan_perubahan" placeholder="Contoh: Penetapan SK awal tahun..." class="h-9 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white">
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

            <!-- Panel 1: Siswa yang Saat Ini Ditugaskan -->
            <div class="rounded-2xl border border-brand-200 bg-white p-5 shadow-theme-xs dark:border-brand-500/20 dark:bg-gray-900 flex flex-col h-[640px]">
                <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-gray-800">
                    <div>
                        <h3 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                            <span class="size-2.5 rounded-full bg-success-500"></span>
                            <span>Anak Wali Ditugaskan</span>
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Total: <strong class="text-brand-600" x-text="assignedIds.length"></strong> siswa terpilih
                        </p>
                    </div>
                    <div class="relative w-48">
                        <input type="text" x-model="searchInWali" placeholder="Cari anak wali..."
                            class="h-8 w-full rounded-lg border border-gray-200 bg-transparent px-2.5 text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:text-white">
                    </div>
                </div>

                <div class="flex-1 overflow-y-auto custom-scrollbar divide-y divide-gray-100 dark:divide-gray-800 py-2">
                    @forelse($students_in_wali as $s)
                        <label x-show="assignedIds.includes({{ $s->id }}) && ('{{ strtolower($s->nama) }}'.includes(searchInWali.toLowerCase()) || '{{ strtolower($s->nisn) }}'.includes(searchInWali.toLowerCase()))"
                            class="flex items-center justify-between p-3 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800/50 cursor-pointer transition">
                            <div class="flex items-center gap-3">
                                <input type="checkbox" name="student_ids[]" value="{{ $s->id }}" checked
                                    @change="
                                        if($event.target.checked) {
                                            if(!assignedIds.includes({{ $s->id }})) assignedIds.push({{ $s->id }});
                                        } else {
                                            assignedIds = assignedIds.filter(id => id !== {{ $s->id }});
                                        }
                                    "
                                    class="size-4 rounded text-brand-600 focus:ring-brand-500 border-gray-300 dark:border-gray-700 dark:bg-gray-900 cursor-pointer">
                                <div>
                                    <div class="text-xs sm:text-sm font-semibold text-gray-800 dark:text-white">{{ $s->nama }}</div>
                                    <div class="text-[11px] text-gray-400">NISN: {{ $s->nisn ?: '-' }} &bull; Kelas: {{ $s->kelas?->nama ?? '-' }} &bull; JK: {{ $s->jk }}</div>
                                </div>
                            </div>
                            <span class="text-xs text-success-600 font-medium">Binaan</span>
                        </label>
                    @empty
                        <div x-show="assignedIds.length === 0" class="py-12 text-center text-xs text-gray-400">
                            Belum ada siswa yang ditugaskan ke guru ini. Pilih dari daftar di sebelah kanan.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Panel 2: Tambahkan Siswa Lainnya (Available) -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900 flex flex-col h-[640px]">
                <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-gray-800">
                    <div>
                        <h3 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                            <span class="size-2.5 rounded-full bg-gray-400"></span>
                            <span>Pilih Siswa Lainnya</span>
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Centang kotak untuk menambahkan sebagai anak wali.
                        </p>
                    </div>
                    <div class="relative w-48">
                        <input type="text" x-model="searchAvailable" placeholder="Cari nama / NISN..."
                            class="h-8 w-full rounded-lg border border-gray-200 bg-transparent px-2.5 text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:text-white">
                    </div>
                </div>

                <div class="flex-1 overflow-y-auto custom-scrollbar divide-y divide-gray-100 dark:divide-gray-800 py-2">
                    @forelse($students_available as $s)
                        <label x-show="!assignedIds.includes({{ $s->id }}) && ('{{ strtolower($s->nama) }}'.includes(searchAvailable.toLowerCase()) || '{{ strtolower($s->nisn) }}'.includes(searchAvailable.toLowerCase()))"
                            class="flex items-center justify-between p-3 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-800/50 cursor-pointer transition">
                            <div class="flex items-center gap-3">
                                <input type="checkbox" name="student_ids[]" value="{{ $s->id }}"
                                    @change="
                                        if($event.target.checked) {
                                            if(!assignedIds.includes({{ $s->id }})) assignedIds.push({{ $s->id }});
                                        } else {
                                            assignedIds = assignedIds.filter(id => id !== {{ $s->id }});
                                        }
                                    "
                                    class="size-4 rounded text-brand-600 focus:ring-brand-500 border-gray-300 dark:border-gray-700 dark:bg-gray-900 cursor-pointer">
                                <div>
                                    <div class="text-xs sm:text-sm font-semibold text-gray-800 dark:text-white">{{ $s->nama }}</div>
                                    <div class="text-[11px] text-gray-400">NISN: {{ $s->nisn ?: '-' }} &bull; Kelas: {{ $s->kelas?->nama ?? '-' }} &bull; JK: {{ $s->jk }}</div>
                                </div>
                            </div>
                            <span class="text-xs text-gray-400">Belum ada / Wali Lain</span>
                        </label>
                    @empty
                        <div class="py-12 text-center text-xs text-gray-400">
                            Tidak ada siswa lainnya yang tersedia.
                        </div>
                    @endforelse
                </div>
            </div>

        </div>

        <!-- Sticky Save Button Bar -->
        <div class="flex items-center justify-between rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900 mt-6">
            <a href="{{ route('admin.master.guru_wali.index') }}"
                class="inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white px-5 py-2.5 text-xs sm:text-sm font-semibold text-gray-700 hover:bg-gray-50 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 transition">
                Kembali
            </a>
            <button type="submit"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-500 px-6 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-theme-xs hover:bg-brand-600 focus:outline-hidden transition cursor-pointer">
                <x-svg.check class="size-4" />
                <span>Simpan Penugasan Anak Wali</span>
            </button>
        </div>
    </form>
</div>
@endsection
