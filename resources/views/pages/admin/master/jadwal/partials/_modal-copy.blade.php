<!-- Modal Salin Jadwal dari Tahun Ajaran Lain -->
<div x-cloak x-show="copyModal" @keydown.escape.window="copyModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
    <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="copyModal = false"></div>
    <div class="relative z-10 w-full max-w-md rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-gray-900 dark:text-white">Salin Jadwal dari TA Lain</h3>
            <button type="button" @click="copyModal = false" aria-label="Tutup modal" class="inline-flex size-11 items-center justify-center rounded-xl text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer">
                <x-svg.x class="size-5" />
            </button>
        </div>
        <form action="{{ route('admin.master.jadwal.copy_year') }}" method="POST" class="space-y-4">
            @csrf
            <p class="text-xs text-gray-600 dark:text-gray-400">
                Salin jadwal dari semester/tahun ajaran sebelumnya ke <strong>{{ $active_year ? ($active_year->year . ' (' . $active_year->semester . ')') : 'TA Aktif' }}</strong>. Slot yang bentrok atau kelasnya belum ada akan dilewati otomatis.
            </p>
            <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Sumber Tahun Ajaran</label>
                <select name="source_year_id" required class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    <option value="">-- Pilih Tahun Ajaran Sumber --</option>
                    @foreach($otherYears as $yr)
                        <option value="{{ $yr->id }}">{{ $yr->year ?? $yr->tahun }} ({{ $yr->semester }})</option>
                    @endforeach
                </select>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="copyModal = false" class="min-h-11 rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Batal</button>
                <button type="submit" class="min-h-11 rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Mulai Salin</button>
            </div>
        </form>
    </div>
</div>
