@props([
    'gtk' => null,
    'dokumenList' => [],
])

<div x-show="activeTab === 'berkas'" x-cloak class="space-y-5">
    <div class="border-b border-gray-100 pb-3 dark:border-gray-800">
        <h4 class="text-sm font-bold uppercase tracking-wide text-brand-600 dark:text-brand-400">Berkas Dokumen Digital PTK</h4>
        <p class="text-xs text-gray-500 dark:text-gray-400">Unggah dokumen pendukung kepegawaian &amp; sertifikasi (format PDF / JPG / PNG).</p>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        @foreach($dokumenList as $field => $label)
            @php $currentFile = $gtk?->{$field} ?? null; @endphp
            <div class="rounded-xl border border-gray-200 bg-gray-50/40 p-4 dark:border-gray-800 dark:bg-gray-900/30">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <label for="berkas_{{ $field }}" class="text-xs font-bold text-gray-800 dark:text-white">
                        {{ $label }}
                    </label>
                    @if($currentFile)
                        <x-ui.badge variant="light" color="success" size="sm">Tersedia</x-ui.badge>
                    @else
                        <x-ui.badge variant="light" color="gray" size="sm">Belum Upload</x-ui.badge>
                    @endif
                </div>

                <input type="file"
                       id="berkas_{{ $field }}"
                       name="{{ $field }}"
                       accept="application/pdf,image/*"
                       class="block w-full text-xs text-gray-500 file:me-3 file:rounded-lg file:border-0 file:bg-white file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-gray-700 file:shadow-theme-xs hover:file:bg-gray-100 dark:text-gray-400 dark:file:bg-gray-800 dark:file:text-gray-200 cursor-pointer">

                @if($currentFile)
                    <div class="mt-2.5 flex items-center justify-between gap-2 rounded-lg bg-white px-3 py-1.5 text-[11px] border border-gray-100 dark:border-gray-800 dark:bg-gray-900">
                        <span class="truncate text-gray-500 dark:text-gray-400">{{ $currentFile }}</span>
                        <a href="{{ asset('uploads/gtk/berkas/' . $currentFile) }}" target="_blank"
                           class="inline-flex shrink-0 items-center gap-1 font-semibold text-brand-600 hover:underline dark:text-brand-400">
                            <x-svg.eye class="size-3.5" />
                            <span>Lihat File</span>
                        </a>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</div>
