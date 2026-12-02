@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Input Nilai Rapor: {{ $siswa->nama }}</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                NISN: {{ $siswa->nisn ?: '-' }} &bull; Kelas: {{ $siswa->kelas?->nama ?? '-' }}
            </p>
        </div>
        <a href="{{ route('admin.master.siswa.leger_rapor', ['id_kelas' => $siswa->id_kelas]) }}"
            class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
            Kembali ke Leger
        </a>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">
            {{ session('success') }}
        </div>
    @endif

    <form action="{{ route('admin.master.siswa.save_nilai_rapor') }}" method="POST" class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        @csrf
        <input type="hidden" name="siswa_id" value="{{ $siswa->id }}">
        <input type="hidden" name="kelas_id" value="{{ $siswa->id_kelas }}">

        <div class="overflow-x-auto">
            <table class="w-full text-start border-collapse text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/75 text-xs font-semibold text-gray-500 uppercase dark:border-gray-800 dark:bg-gray-900/50 dark:text-gray-400">
                        <th class="px-4 py-3 text-start w-12">No</th>
                        <th class="px-4 py-3 text-start">Mata Pelajaran</th>
                        @for($sm = 1; $sm <= $maxSemester; $sm++)
                            <th class="px-3 py-3 text-center w-24">Sem {{ $sm }}</th>
                        @endfor
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach($subjects as $idx => $subj)
                        <tr>
                            <td class="px-4 py-2.5 text-gray-400">{{ $idx + 1 }}</td>
                            <td class="px-4 py-2.5 font-medium text-gray-800 dark:text-white">
                                {{ $subj->nama }}
                                <span class="block text-[11px] text-gray-400">{{ $subj->kode }}</span>
                            </td>
                            @for($sm = 1; $sm <= $maxSemester; $sm++)
                                <td class="px-2 py-2 text-center">
                                    <input type="number" step="0.01" min="0" max="100"
                                        name="nilai[{{ $subj->id }}][{{ $sm }}]"
                                        value="{{ $grades[$subj->id][$sm] ?? '' }}"
                                        class="h-9 w-20 rounded-lg border border-gray-300 bg-transparent px-2 text-center text-xs font-mono text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:text-white">
                                </td>
                            @endfor
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex justify-end gap-3 px-6 py-4 border-t border-gray-100 dark:border-gray-800">
            <button type="submit"
                class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-5 py-2.5 text-xs sm:text-sm font-semibold text-white hover:bg-brand-600 transition cursor-pointer">
                <x-svg.check class="size-4" />
                <span>Simpan Nilai Rapor</span>
            </button>
        </div>
    </form>
</div>
@endsection
