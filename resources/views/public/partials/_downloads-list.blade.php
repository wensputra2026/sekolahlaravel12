@php
    $formatDownloadSize = function ($item): string {
        $raw = trim((string) data_get($item, 'size', ''));
        if ($raw !== '' && !is_numeric($raw)) {
            return $raw;
        }
        $bytes = is_numeric($raw) ? (int) $raw : 0;
        if ($bytes <= 0) {
            $f = ltrim(trim((string) data_get($item, 'file', '')), '/');
            if ($f !== '' && !str_starts_with($f, 'http')) {
                foreach ([public_path('uploads/downloads/' . $f), public_path($f), public_path('uploads/' . $f)] as $p) {
                    if (is_file($p)) {
                        $bytes = (int) filesize($p);
                        break;
                    }
                }
            }
        }
        if ($bytes >= 1048576) return number_format($bytes / 1048576, 2) . ' MB';
        if ($bytes >= 1024) return number_format($bytes / 1024, 1) . ' KB';
        return $bytes > 0 ? ($bytes . ' B') : '-';
    };

    $detectExt = function ($item): string {
        $t = strtoupper(trim((string) data_get($item, 'type', '')));
        if ($t !== '') return \Illuminate\Support\Str::limit($t, 6, '');
        $ext = strtoupper((string) pathinfo((string) data_get($item, 'file', ''), PATHINFO_EXTENSION));
        return $ext !== '' ? \Illuminate\Support\Str::limit($ext, 6, '') : 'FILE';
    };

    $totalFiles = $items->count();
    $totalDownloads = (int) $items->sum(fn ($i) => (int) data_get($i, 'download_count', 0));
@endphp

<div x-data="{ q: '' }" class="space-y-5">
    {{-- Ringkasan & Pencarian Cepat --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 rounded-2xl border border-gray-200 bg-white p-4 sm:p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="flex flex-wrap items-center gap-3">
            <span class="inline-flex items-center gap-2 rounded-xl bg-brand-50 px-3.5 py-2 text-xs font-bold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                <span>{{ number_format($totalFiles) }} Dokumen</span>
            </span>
            <span class="inline-flex items-center gap-2 rounded-xl bg-success-50 px-3.5 py-2 text-xs font-bold text-success-700 dark:bg-success-500/15 dark:text-success-300">
                <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V4"/></svg>
                <span>Total {{ number_format($totalDownloads) }} Kali Diunduh</span>
            </span>
        </div>
        <div class="relative w-full sm:w-72">
            <svg class="pointer-events-none absolute start-3 top-1/2 -translate-y-1/2 size-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input type="search" x-model="q" placeholder="Cari nama atau deskripsi dokumen..."
                class="h-10 w-full rounded-xl border border-gray-200 bg-gray-50/70 ps-9 pe-3 text-xs sm:text-sm text-gray-800 placeholder:text-gray-400 focus:border-brand-400 focus:bg-white focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
        </div>
    </div>

    {{-- Tabel Dokumen Unduhan --}}
    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs overflow-hidden dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="overflow-x-auto">
            <table class="w-full text-start border-collapse">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/80 text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:border-gray-800 dark:bg-gray-800/40 dark:text-gray-400">
                        <th class="px-5 py-4 text-start">Nama File &amp; Keterangan</th>
                        <th class="px-4 py-4 text-center whitespace-nowrap">Ukuran</th>
                        <th class="px-4 py-4 text-center whitespace-nowrap">Tanggal Unggah</th>
                        <th class="px-4 py-4 text-center whitespace-nowrap">Dilihat / Unduh</th>
                        <th class="px-5 py-4 text-center whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($items as $file)
                        @php
                            $ext = $detectExt($file);
                            $sizeLabel = $formatDownloadSize($file);
                            $countVal = (int) data_get($file, 'download_count', 0);
                            $createdRaw = data_get($file, 'created_at');
                            $tglIndo = $createdRaw ? format_tanggal_indo($createdRaw) : '-';
                            $jamUpload = $createdRaw ? date('H:i', strtotime((string) $createdRaw)) : '';
                            $desc = trim((string) data_get($file, 'description', ''));
                            $searchKey = strtolower((string) data_get($file, 'title', '') . ' ' . $desc . ' ' . $ext);
                        @endphp
                        <tr x-data="{ cnt: {{ $countVal }} }"
                            x-show="!q.trim() || {{ json_encode($searchKey) }}.includes(q.trim().toLowerCase())"
                            class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02] transition-colors">
                            <td class="px-5 py-4">
                                <div class="flex items-start gap-3.5">
                                    <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-[11px] font-extrabold tracking-wide text-brand-600 border border-brand-100 dark:bg-brand-500/15 dark:border-brand-500/20 dark:text-brand-300">
                                        {{ $ext }}
                                    </span>
                                    <div class="min-w-0">
                                        <h3 class="text-sm font-bold text-gray-900 dark:text-white leading-snug">
                                            {{ data_get($file, 'title', 'Tanpa Judul') }}
                                        </h3>
                                        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400 leading-relaxed line-clamp-2">
                                            {{ $desc !== '' ? $desc : 'Tidak ada deskripsi' }}
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-4 text-center whitespace-nowrap">
                                <span class="inline-flex items-center rounded-lg bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                    {{ $sizeLabel }}
                                </span>
                            </td>
                            <td class="px-4 py-4 text-center whitespace-nowrap">
                                <div class="text-xs font-semibold text-gray-800 dark:text-gray-200">{{ $tglIndo }}</div>
                                @if($jamUpload !== '')
                                    <div class="mt-0.5 text-[11px] text-gray-400">{{ $jamUpload }} WITA</div>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-center whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-brand-200/80 bg-brand-50/70 px-3 py-1 text-xs font-bold text-brand-700 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-300">
                                    <svg class="size-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V4"/></svg>
                                    <span x-text="cnt.toLocaleString('id-ID') + ' Kali'">{{ number_format($countVal, 0, ',', '.') }} Kali</span>
                                </span>
                            </td>
                            <td class="px-5 py-4 text-center whitespace-nowrap">
                                <a href="{{ route('public.download.file', $file->id) }}"
                                   @click="cnt++"
                                   data-no-spa
                                   class="inline-flex items-center gap-1.5 rounded-full bg-brand-600 hover:bg-brand-700 px-4 py-2 text-xs font-bold text-white shadow-theme-xs transition">
                                    <svg class="size-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V4"/></svg>
                                    <span>Unduh</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center">
                                <p class="text-sm font-semibold text-gray-500 dark:text-gray-400">Belum ada file yang tersedia untuk diunduh.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
