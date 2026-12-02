@props([
    'tabKey',
    'name',
    'title',
    'subtitle' => '',
    'rows' => collect(),
    'columns' => [], // [['key' => '', 'label' => '', 'type' => 'text|number|date|select|file', 'fileInput' => '', 'options' => [], 'width' => '']]
    'emptyText' => 'Belum ada data riwayat.',
])

@php
    $normalizedRows = collect($rows)->map(function ($r) {
        return is_array($r) ? $r : (array) $r;
    })->values()->all();

    $blankTemplate = [];
    foreach ($columns as $col) {
        $blankTemplate[$col['key']] = $col['default'] ?? '';
    }
    $repUid = 'rep-' . \Illuminate\Support\Str::random(8);
    $repPayload = [
        'rows' => $normalizedRows,
        'blank' => $blankTemplate,
    ];
@endphp

<script id="{{ $repUid }}" type="application/json">@json($repPayload)</script>

<div x-show="activeTab === '{{ $tabKey }}'" x-cloak
     x-data="{
        rows: (JSON.parse(document.getElementById('{{ $repUid }}')?.textContent || '{}').rows) || [],
        blank: (JSON.parse(document.getElementById('{{ $repUid }}')?.textContent || '{}').blank) || {},
        addRow() {
            this.rows.push(Object.assign({}, this.blank));
        },
        removeRow(idx) {
            this.rows.splice(idx, 1);
        }
     }"
     class="space-y-4">

    <input type="hidden" name="{{ $name }}_present" value="1">

    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 pb-3 dark:border-gray-800">
        <div>
            <h4 class="text-sm font-bold uppercase tracking-wide text-brand-600 dark:text-brand-400">{{ $title }}</h4>
            @if($subtitle)
                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $subtitle }}</p>
            @endif
        </div>
        <button type="button" @click="addRow()"
                class="inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-3.5 py-2 text-xs font-semibold text-white shadow-theme-xs hover:bg-brand-600 transition cursor-pointer">
            <x-svg.plus class="size-3.5" />
            <span>Tambah Baris</span>
        </button>
    </div>

    <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-800">
        <table class="w-full border-collapse text-start text-xs">
            <thead>
                <tr class="border-b border-gray-200 bg-gray-50 text-[11px] font-semibold uppercase text-gray-600 dark:border-gray-800 dark:bg-gray-900/60 dark:text-gray-300">
                    @foreach($columns as $col)
                        <th class="px-3 py-2.5 text-start whitespace-nowrap {{ $col['width'] ?? '' }}">{{ $col['label'] }}</th>
                    @endforeach
                    <th class="w-12 px-3 py-2.5 text-center">Hapus</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                <template x-for="(row, idx) in rows" :key="idx">
                    <tr class="bg-white dark:bg-gray-900/20 hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                        @foreach($columns as $col)
                            <td class="p-2 align-top">
                                @if(($col['type'] ?? 'text') === 'select')
                                    <select :name="'{{ $name }}[' + idx + '][{{ $col['key'] }}]'"
                                            x-model="row['{{ $col['key'] }}']"
                                            x-init="$nextTick(() => { $el.value = row['{{ $col['key'] }}'] ?? ''; })"
                                            class="h-9 w-full min-w-[130px] rounded-lg border border-gray-200 bg-white px-2 text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                        <option value="">-- Pilih --</option>
                                        @foreach($col['options'] ?? [] as $optVal => $optLabel)
                                            @php
                                                $val = is_int($optVal) && is_string($optLabel) && !($col['assoc'] ?? false) ? $optLabel : $optVal;
                                            @endphp
                                            <option value="{{ $val }}">{{ $optLabel }}</option>
                                        @endforeach
                                    </select>
                                @elseif(($col['type'] ?? 'text') === 'file')
                                    <div class="space-y-1 min-w-[150px]">
                                        <input type="hidden"
                                               :name="'{{ $name }}[' + idx + '][existing_file]'"
                                               :value="row['{{ $col['key'] }}'] || ''">
                                        <input type="file"
                                               :name="'{{ $col['fileInput'] }}[' + idx + ']'"
                                               accept="application/pdf,image/*"
                                               class="block w-full text-[11px] text-gray-500 file:me-2 file:rounded-md file:border-0 file:bg-gray-100 file:px-2 file:py-1 file:text-[11px] file:font-semibold file:text-gray-700 dark:text-gray-400 dark:file:bg-gray-800 dark:file:text-gray-200">
                                        <template x-if="row['{{ $col['key'] }}']">
                                            <a :href="'{{ url('uploads/gtk/berkas') }}/' + row['{{ $col['key'] }}']" target="_blank"
                                               class="inline-flex items-center gap-1 text-[11px] font-medium text-brand-600 hover:underline dark:text-brand-400">
                                                <x-svg.eye class="size-3" />
                                                <span>Lihat File</span>
                                            </a>
                                        </template>
                                    </div>
                                @elseif(($col['type'] ?? 'text') === 'date')
                                    <input type="date"
                                           :name="'{{ $name }}[' + idx + '][{{ $col['key'] }}]'"
                                           :value="row['{{ $col['key'] }}'] && row['{{ $col['key'] }}'] !== '0000-00-00' ? row['{{ $col['key'] }}'] : ''"
                                           @input="row['{{ $col['key'] }}'] = $event.target.value"
                                           class="h-9 w-full min-w-[130px] rounded-lg border border-gray-200 bg-white px-2 text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                @else
                                    <input type="{{ $col['type'] ?? 'text' }}"
                                           :name="'{{ $name }}[' + idx + '][{{ $col['key'] }}]'"
                                           x-model="row['{{ $col['key'] }}']"
                                           placeholder="{{ $col['placeholder'] ?? '' }}"
                                           class="h-9 w-full min-w-[110px] rounded-lg border border-gray-200 bg-white px-2.5 text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                @endif
                            </td>
                        @endforeach
                        <td class="p-2 text-center align-middle">
                            <button type="button" @click="removeRow(idx)" title="Hapus Baris"
                                    class="inline-flex size-8 items-center justify-center rounded-lg border border-error-200 bg-error-50 text-error-600 hover:bg-error-100 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-400 transition cursor-pointer">
                                <x-svg.trash class="size-3.5" />
                            </button>
                        </td>
                    </tr>
                </template>
                <tr x-show="rows.length === 0">
                    <td colspan="{{ count($columns) + 1 }}" class="px-4 py-8 text-center text-xs text-gray-400">
                        {{ $emptyText }} Klik <span class="font-semibold text-brand-500">Tambah Baris</span> untuk menambahkan.
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
