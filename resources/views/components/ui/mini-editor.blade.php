@props([
    'name' => 'content',
    'value' => '',
    'placeholder' => 'Tulis catatan di sini...',
    'minHeight' => '96px',
    'id' => null,
])

@php
    $editorId = $id ?: ('me-' . \Illuminate\Support\Str::random(6));
@endphp

<div class="overflow-hidden rounded-xl border border-gray-300 bg-white dark:border-gray-700 dark:bg-gray-900"
     x-data="{
        sync() {
            this.$refs.hidden.value = this.$refs.ed.innerHTML.trim();
        },
        fmt(cmd) {
            this.$refs.ed.focus();
            document.execCommand(cmd, false, null);
            this.sync();
        },
        clear() {
            this.$refs.ed.innerHTML = '';
            this.sync();
            this.$refs.ed.focus();
        }
     }"
     x-init="sync()">
    <div class="flex flex-wrap items-center gap-1 border-b border-gray-200 bg-gray-50 px-2 py-1.5 dark:border-gray-700 dark:bg-gray-800/80">
        <button type="button" @mousedown.prevent="fmt('bold')" title="Tebal" class="inline-flex h-7 min-w-7 items-center justify-center rounded-md px-2 text-xs font-bold text-gray-700 hover:bg-white dark:text-gray-200 dark:hover:bg-gray-700 cursor-pointer">B</button>
        <button type="button" @mousedown.prevent="fmt('italic')" title="Miring" class="inline-flex h-7 min-w-7 items-center justify-center rounded-md px-2 text-xs italic font-serif text-gray-700 hover:bg-white dark:text-gray-200 dark:hover:bg-gray-700 cursor-pointer">I</button>
        <button type="button" @mousedown.prevent="fmt('underline')" title="Garis Bawah" class="inline-flex h-7 min-w-7 items-center justify-center rounded-md px-2 text-xs underline text-gray-700 hover:bg-white dark:text-gray-200 dark:hover:bg-gray-700 cursor-pointer">U</button>
        <span class="mx-0.5 h-4 w-px bg-gray-200 dark:bg-gray-700"></span>
        <button type="button" @mousedown.prevent="fmt('insertUnorderedList')" title="Daftar Poin" class="inline-flex h-7 items-center justify-center rounded-md px-2 text-xs text-gray-700 hover:bg-white dark:text-gray-200 dark:hover:bg-gray-700 cursor-pointer">&bull; Poin</button>
        <button type="button" @mousedown.prevent="fmt('insertOrderedList')" title="Daftar Nomor" class="inline-flex h-7 items-center justify-center rounded-md px-2 text-xs text-gray-700 hover:bg-white dark:text-gray-200 dark:hover:bg-gray-700 cursor-pointer">1. Nomor</button>
        <button type="button" @mousedown.prevent="clear()" title="Bersihkan" class="ms-auto inline-flex h-7 items-center justify-center rounded-md px-2 text-[11px] font-medium text-gray-500 hover:bg-gray-200/70 dark:text-gray-400 dark:hover:bg-gray-700 cursor-pointer">Bersihkan</button>
    </div>
    <div id="{{ $editorId }}"
         x-ref="ed"
         contenteditable="true"
         @input="sync()"
         data-placeholder="{{ $placeholder }}"
         style="min-height: {{ $minHeight }}"
         class="mini-rich-editor max-h-60 overflow-y-auto px-3.5 py-2.5 text-xs sm:text-sm text-gray-800 focus:outline-hidden dark:text-gray-100 leading-relaxed [&_ul]:list-disc [&_ul]:ps-5 [&_ol]:list-decimal [&_ol]:ps-5">{!! render_rich_note($value) !!}</div>
    <textarea x-ref="hidden" name="{{ $name }}" class="hidden">{{ $value }}</textarea>
</div>
@once
<style>
    .mini-rich-editor:empty::before { content: attr(data-placeholder); color: #9ca3af; pointer-events: none; }
</style>
@endonce
