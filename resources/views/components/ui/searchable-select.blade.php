@props([
    'name',
    'options' => [],
    'selected' => null,
    'placeholder' => '-- Pilih Opsi --',
    'searchPlaceholder' => 'Ketik untuk mencari...',
    'multiple' => false,
    'required' => false,
    'autoSubmit' => false,
    'clearable' => true,
    'size' => 'md', // sm (h-9) or md (h-11)
])

@php
    // Normalize options into [['value' => string, 'label' => string], ...]
    $normalizedOptions = [];
    foreach ($options as $key => $val) {
        if (is_array($val) && array_key_exists('value', $val) && array_key_exists('label', $val)) {
            $normalizedOptions[] = ['value' => (string) $val['value'], 'label' => (string) $val['label']];
        } elseif (is_object($val)) {
            $v = (string) ($val->id ?? $val->value ?? $val->nama ?? '');
            $l = (string) ($val->label ?? $val->nama ?? $val->nama_tugas ?? $v);
            $normalizedOptions[] = ['value' => $v, 'label' => $l];
        } else {
            $normalizedOptions[] = ['value' => (string) $key, 'label' => (string) $val];
        }
    }

    if ($multiple) {
        $initial = collect(is_array($selected) ? $selected : (is_string($selected) && $selected !== '' ? explode(',', $selected) : []))
            ->map(fn ($v) => (string) $v)
            ->filter(fn ($v) => $v !== '')
            ->values()
            ->all();
    } else {
        $initial = ($selected !== null && $selected !== '') ? trim((string) $selected) : '';
        if ($initial !== '' && $initial !== '-') {
            $hasExact = collect($normalizedOptions)->contains(fn ($o) => $o['value'] === $initial);
            if (!$hasExact) {
                $ciMatch = collect($normalizedOptions)->first(fn ($o) => strcasecmp($o['value'], $initial) === 0);
                if ($ciMatch) {
                    $initial = $ciMatch['value'];
                } else {
                    array_unshift($normalizedOptions, ['value' => $initial, 'label' => $initial]);
                }
            }
        }
    }

    $heightCls = $size === 'sm' ? 'min-h-9 py-1.5 text-xs' : 'min-h-11 py-2 text-xs sm:text-sm';
    $ssUid = 'ss-' . \Illuminate\Support\Str::random(8);
    $ssConfig = [
        'multiple' => (bool) $multiple,
        'autoSubmit' => (bool) $autoSubmit,
        'clearable' => (bool) $clearable,
        'required' => (bool) $required,
        'options' => $normalizedOptions,
        'selected' => $initial,
        'placeholder' => (string) $placeholder,
    ];
@endphp

@once
<script>
window.__searchableSelect = function (scriptId) {
    let cfg = {};
    try {
        const el = document.getElementById(scriptId);
        cfg = el ? JSON.parse(el.textContent || '{}') : {};
    } catch (_) {
        cfg = {};
    }

    return {
        open: false,
        search: '',
        multiple: Boolean(cfg.multiple),
        autoSubmit: Boolean(cfg.autoSubmit),
        clearable: Boolean(cfg.clearable),
        required: Boolean(cfg.required),
        options: Array.isArray(cfg.options) ? cfg.options : [],
        selected: cfg.selected !== undefined ? cfg.selected : (cfg.multiple ? [] : ''),
        placeholder: cfg.placeholder || '-- Pilih --',
        get filteredOptions() {
            const q = this.search.trim().toLowerCase();
            if (!q) return this.options;
            return this.options.filter(o => String(o.label || '').toLowerCase().includes(q));
        },
        isSelected(val) {
            const s = String(val);
            return this.multiple ? this.selected.includes(s) : String(this.selected) === s;
        },
        toggle(val) {
            const s = String(val);
            if (this.multiple) {
                const idx = this.selected.indexOf(s);
                if (idx >= 0) this.selected.splice(idx, 1);
                else this.selected.push(s);
            } else {
                this.selected = s;
                this.open = false;
                this.search = '';
                if (this.autoSubmit) {
                    this.$nextTick(() => this.$el.closest('form')?.submit());
                }
            }
        },
        clearSelection(e) {
            if (e) e.stopPropagation();
            this.selected = this.multiple ? [] : '';
            if (this.autoSubmit) {
                this.$nextTick(() => this.$el.closest('form')?.submit());
            }
        },
        get displayText() {
            if (this.multiple) {
                if (!this.selected.length) return this.placeholder;
                if (this.selected.length <= 2) {
                    return this.options.filter(o => this.selected.includes(o.value)).map(o => o.label).join(', ');
                }
                return this.selected.length + ' item dipilih';
            }
            const found = this.options.find(o => o.value === String(this.selected));
            return found ? found.label : this.placeholder;
        },
        get hasValue() {
            return this.multiple ? this.selected.length > 0 : String(this.selected) !== '';
        }
    };
};
</script>
@endonce

<script id="{{ $ssUid }}" type="application/json">@json($ssConfig)</script>

<div {{ $attributes->merge(['class' => 'relative w-full']) }}
     x-data="window.__searchableSelect('{{ $ssUid }}')"
     @keydown.escape.window="open = false"
     @click.outside="open = false">

    {{-- Hidden Form Inputs --}}
    @if($multiple)
        <template x-for="val in selected" :key="val">
            <input type="hidden" name="{{ $name }}[]" :value="val">
        </template>
    @else
        <input type="hidden" name="{{ $name }}" :value="selected">
    @endif

    {{-- Trigger Button --}}
    <button type="button"
            @click="open = !open; if (open) $nextTick(() => $refs.searchInput?.focus())"
            :aria-expanded="open"
            class="flex w-full items-center justify-between gap-2 rounded-xl border border-gray-200 bg-white px-3.5 text-start shadow-theme-xs transition focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 cursor-pointer {{ $heightCls }}">
        <span class="truncate"
              :class="hasValue ? 'font-medium text-gray-800 dark:text-white' : 'text-gray-400 dark:text-gray-500'"
              x-text="displayText"></span>

        <span class="flex items-center gap-1 shrink-0">
            <span x-show="clearable && hasValue"
                  @click="clearSelection($event)"
                  title="Hapus pilihan"
                  class="rounded-full p-0.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-gray-800 dark:hover:text-gray-200">
                <x-svg.x class="size-3.5" />
            </span>
            <x-svg.chevron-down class="size-4 text-gray-400 transition-transform duration-150" x-bind:class="open ? 'rotate-180 text-brand-500' : ''" />
        </span>
    </button>

    {{-- Multi-select selected chips preview --}}
    @if($multiple)
        <div x-show="selected.length > 0" x-cloak class="mt-1.5 flex flex-wrap gap-1.5">
            <template x-for="val in selected" :key="'chip-' + val">
                <span class="inline-flex items-center gap-1 rounded-lg bg-brand-50 px-2 py-0.5 text-[11px] font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                    <span x-text="options.find(o => o.value === val)?.label || val"></span>
                    <button type="button" @click="toggle(val)" class="hover:text-error-600 cursor-pointer">
                        <x-svg.x class="size-3" />
                    </button>
                </span>
            </template>
        </div>
    @endif

    {{-- Dropdown Panel --}}
    <div x-show="open"
         x-cloak
         x-transition:enter="transition ease-out duration-100"
         x-transition:enter-start="opacity-0 -translate-y-1"
         x-transition:enter-end="opacity-100 translate-y-0"
         class="absolute start-0 z-9999 mt-1.5 w-full min-w-[240px] overflow-hidden rounded-xl border border-gray-200 bg-white shadow-theme-lg dark:border-gray-700 dark:bg-gray-900">

        {{-- Search Box --}}
        <div class="border-b border-gray-100 p-2 dark:border-gray-800">
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 start-2.5 flex items-center text-gray-400">
                    <x-svg.search class="size-3.5" />
                </span>
                <input type="text"
                       x-ref="searchInput"
                       x-model="search"
                       @keydown.enter.prevent="if (filteredOptions.length === 1) toggle(filteredOptions[0].value)"
                       placeholder="{{ $searchPlaceholder }}"
                       class="h-8.5 w-full rounded-lg border border-gray-200 bg-gray-50 ps-8 pe-3 text-xs text-gray-800 placeholder:text-gray-400 focus:border-brand-500 focus:bg-white focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white">
            </div>
        </div>

        {{-- Option List --}}
        <ul class="max-h-60 overflow-y-auto py-1 text-xs custom-scrollbar">
            <template x-if="!multiple && clearable">
                <li>
                    <button type="button"
                            @click="clearSelection($event); open = false"
                            class="flex w-full items-center justify-between px-3 py-2 text-start text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-800 cursor-pointer">
                        <span>{{ $placeholder }}</span>
                    </button>
                </li>
            </template>

            <template x-for="opt in filteredOptions" :key="opt.value">
                <li>
                    <button type="button"
                            @click="toggle(opt.value)"
                            :class="isSelected(opt.value)
                                ? 'bg-brand-50 text-brand-700 font-semibold dark:bg-brand-500/15 dark:text-brand-300'
                                : 'text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800'"
                            class="flex w-full items-center justify-between gap-2 px-3 py-2 text-start transition cursor-pointer">
                        <span class="truncate" x-text="opt.label"></span>
                        <span x-show="isSelected(opt.value)" class="shrink-0 text-brand-600 dark:text-brand-400">
                            <x-svg.check class="size-3.5" />
                        </span>
                    </button>
                </li>
            </template>

            <li x-show="filteredOptions.length === 0" class="px-3 py-4 text-center text-xs text-gray-400">
                Tidak ada hasil untuk "<span x-text="search"></span>"
            </li>
        </ul>
    </div>
</div>
