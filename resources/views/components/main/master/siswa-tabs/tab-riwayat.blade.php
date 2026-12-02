@props([
    'history' => collect(),
    'currentId' => null,
])

<div class="space-y-4">
    <h4 class="text-xs font-bold text-brand-600 dark:text-brand-400 uppercase tracking-wider mb-3 border-b border-gray-100 dark:border-gray-800 pb-2">
        Rekam Jejak Rombongan Belajar Lintas Tahun Ajaran
    </h4>

    <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-800">
        <table class="w-full text-start text-xs sm:text-sm">
            <thead>
                <tr class="border-b border-gray-100 bg-gray-50/80 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800/40 dark:text-gray-400">
                    <th class="px-4 py-3 text-center w-12">No</th>
                    <th class="px-4 py-3 text-start">Tahun Ajaran</th>
                    <th class="px-4 py-3 text-start">Semester</th>
                    <th class="px-4 py-3 text-start">Kelas / Rombel</th>
                    <th class="px-4 py-3 text-center">Status</th>
                    <th class="px-4 py-3 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse($history as $idx => $h)
                    <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                        <td class="px-4 py-3 text-center text-gray-400">{{ $idx + 1 }}</td>
                        <td class="px-4 py-3 font-semibold text-gray-800 dark:text-white">{{ $h->tahun_ajaran ?: '-' }}</td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $h->semester ?: '-' }}</td>
                        <td class="px-4 py-3 font-bold text-brand-600 dark:text-brand-400">{{ $h->nama_kelas ?: '-' }}</td>
                        <td class="px-4 py-3 text-center">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $h->status === 'Aktif' ? 'bg-success-50 text-success-700 dark:bg-success-500/10 dark:text-success-400' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400' }}">
                                {{ $h->status ?: 'Aktif' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-end">
                            @if($currentId == $h->id)
                                <span class="text-xs font-semibold text-gray-400">Data Saat Ini</span>
                            @else
                                <a href="{{ route('admin.master.siswa.edit', $h->id) }}" class="text-xs font-semibold text-brand-600 hover:underline dark:text-brand-400">
                                    Lihat Snapshot
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-xs text-gray-400">
                            Belum ada riwayat kelas lintas tahun ajaran untuk siswa ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
