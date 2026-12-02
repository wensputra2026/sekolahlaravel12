@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div>
        <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
        @if(!empty($subtitle))<p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $subtitle }}</p>@endif
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">{{ session('error') }}</div>
    @endif

    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] max-w-2xl">
        <form action="{{ $saveUrl }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @foreach($fields as $f)
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">{{ $f['label'] }}</label>
                    @if(($f['type'] ?? 'text') === 'file')
                        @if(!empty($f['value']))
                            @php
                                $val = $f['value'];
                                $previewUrl = str_starts_with($val, 'http') ? $val : (!empty($f['folder']) && !str_contains($val, '/') ? asset(rtrim($f['folder'], '/') . '/' . $val) : asset($val));
                            @endphp
                            <div class="mb-2 flex items-center gap-3">
                                <img src="{{ $previewUrl }}" alt="Preview" class="h-14 w-24 rounded-lg object-cover border border-gray-200 dark:border-gray-700" onerror="this.style.display='none'" />
                                <a href="{{ $previewUrl }}" target="_blank" class="text-xs font-semibold text-brand-600 dark:text-brand-400 hover:underline">Lihat Gambar Saat Ini</a>
                            </div>
                        @endif
                        <input type="file" name="{{ $f['name'] }}" accept="{{ $f['accept'] ?? 'image/*' }}" class="w-full text-xs border border-gray-200 dark:border-gray-700 rounded-xl p-2 dark:text-gray-300" />
                        @if(!empty($f['hint']))
                            <p class="text-[11px] text-gray-400 mt-1">{{ $f['hint'] }}</p>
                        @endif
                    @elseif(($f['type'] ?? 'text') === 'textarea')
                        <textarea name="{{ $f['name'] }}" rows="3" class="w-full rounded-xl border border-gray-200 bg-white p-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">{{ $f['value'] ?? '' }}</textarea>
                    @elseif(($f['type'] ?? 'text') === 'select')
                        <select name="{{ $f['name'] }}" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            @foreach($f['options'] ?? [] as $optVal => $optLabel)
                                <option value="{{ $optVal }}" @selected((string)($f['value'] ?? '') === (string)$optVal)>{{ $optLabel }}</option>
                            @endforeach
                        </select>
                    @else
                        <input type="{{ $f['type'] ?? 'text' }}" name="{{ $f['name'] }}" value="{{ $f['value'] ?? '' }}" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    @endif
                </div>
            @endforeach
            <div class="flex justify-end pt-2">
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-brand-500 text-xs sm:text-sm font-semibold text-white hover:bg-brand-600 cursor-pointer">Simpan Pengaturan</button>
            </div>
        </form>
    </div>
</div>
@endsection
