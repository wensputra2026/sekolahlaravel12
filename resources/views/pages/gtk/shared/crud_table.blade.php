@extends('layouts.app')

@section('content')
@php
    $searchable = $searchable ?? true;
    $selectable = $selectable ?? false;
    $bulkInputName = $bulkInputName ?? 'siswa_ids[]';
    $defaultForm = [];
    $fileFieldNames = [];
    $autofillMaps = [];
    foreach (($fields ?? []) as $f) {
        if (($f['type'] ?? 'text') !== 'file') {
            $defaultForm[$f['name']] = $f['default'] ?? '';
        } else {
            $fileFieldNames[] = $f['name'];
        }
        if (!empty($f['autofillMap']) && !empty($f['autofillTarget'])) {
            $autofillMaps[$f['name']] = [
                'target' => $f['autofillTarget'],
                'map' => $f['autofillMap'],
            ];
        }
    }
@endphp
<div class="space-y-6" x-data="window.__crudTablePage()">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            @if(!empty($subtitle))
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $subtitle }}</p>
            @endif
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if(!empty($importUrl))
                <button type="button" @click="importModal = true"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-success-200 bg-success-50 px-3.5 py-2 text-xs font-semibold text-success-700 hover:bg-success-100 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-400 cursor-pointer">
                    <x-svg.upload class="size-4" />
                    <span>Import Excel</span>
                </button>
            @endif
            @foreach($headerActions ?? [] as $ha)
                @if(($ha['method'] ?? 'GET') === 'POST')
                    <form action="{{ $ha['url'] }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 cursor-pointer">
                            {{ $ha['label'] }}
                        </button>
                    </form>
                @else
                    <a href="{{ $ha['url'] }}" @if(!empty($ha['target'])) target="{{ $ha['target'] }}" @endif
                        class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        {{ $ha['label'] }}
                    </a>
                @endif
            @endforeach
            @if(!empty($storeUrl) && !empty($fields))
                <button type="button" @click="openAdd()"
                    class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2 text-xs sm:text-sm font-semibold text-white shadow-theme-xs hover:bg-brand-600 transition cursor-pointer">
                    <x-svg.plus class="size-4" />
                    <span>{{ $addLabel ?? 'Tambah Data' }}</span>
                </button>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">{{ session('error') }}</div>
    @endif
    @if(isset($errors) && $errors->any())
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">
            <ul class="list-disc ps-5 space-y-0.5 text-xs">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(!empty($summaryCards))
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($summaryCards as $sc)
                <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $sc['label'] }}</p>
                    <p class="mt-1 text-xl font-bold {{ $sc['color'] ?? 'text-gray-900 dark:text-white' }}">{{ $sc['value'] }}</p>
                    @if(!empty($sc['sub']))
                        <p class="mt-0.5 text-[11px] text-gray-400">{{ $sc['sub'] }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    @if(!empty($infoCard))
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            @if(!empty($infoCard['title']))
                <h3 class="text-sm font-bold text-gray-800 dark:text-white mb-3">{{ $infoCard['title'] }}</h3>
            @endif
            @if(!empty($infoCard['items']))
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                    @foreach($infoCard['items'] as $ic)
                        <div class="rounded-xl border border-gray-100 dark:border-gray-800 p-3 bg-gray-50/50 dark:bg-white/[0.02]">
                            <span class="inline-block px-2 py-0.5 rounded text-xs font-bold {{ $ic['badgeClass'] ?? 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-400' }}">{{ $ic['badge'] }}</span>
                            <div class="mt-1.5 text-xs font-semibold text-gray-800 dark:text-white">{{ $ic['label'] }}</div>
                            @if(!empty($ic['desc']))
                                <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">{{ $ic['desc'] }}</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    @if(!empty($extraCardHtml))
        {!! $extraCardHtml !!}
    @endif

    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-visible">
        @if(!empty($searchable) || !empty($filters) || !empty($dateRangeFilter) || ($selectable && !empty($bulkActionUrl)))
            <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 border-b border-gray-100 dark:border-gray-800">
                <form method="GET" class="flex flex-wrap items-center gap-2">
                    @foreach($filters ?? [] as $flt)
                        @if(count($flt['options'] ?? []) > 6)
                            <div class="w-48 sm:w-56">
                                <x-ui.searchable-select
                                    :name="$flt['name']"
                                    size="sm"
                                    :options="$flt['options']"
                                    :selected="$flt['value'] ?? request($flt['name'])"
                                    :autoSubmit="true"
                                    :placeholder="$flt['placeholder'] ?? '-- Semua --'"
                                    searchPlaceholder="Ketik untuk mencari..." />
                            </div>
                        @else
                            <select name="{{ $flt['name'] }}" onchange="this.form.submit()"
                                class="h-9 rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white cursor-pointer">
                                @if(!empty($flt['placeholder']))
                                    <option value="">{{ $flt['placeholder'] }}</option>
                                @endif
                                @foreach($flt['options'] ?? [] as $fVal => $fLabel)
                                    <option value="{{ $fVal }}" @selected((string)($flt['value'] ?? request($flt['name'])) === (string)$fVal)>{{ $fLabel }}</option>
                                @endforeach
                            </select>
                        @endif
                    @endforeach
                    @if(!empty($dateRangeFilter))
                        <input type="date" name="tgl_awal" value="{{ request('tgl_awal') }}" title="Tanggal Awal"
                            class="h-9 rounded-xl border border-gray-200 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                        <span class="text-xs text-gray-400">s/d</span>
                        <input type="date" name="tgl_akhir" value="{{ request('tgl_akhir') }}" title="Tanggal Akhir"
                            class="h-9 rounded-xl border border-gray-200 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    @endif
                    @if(!empty($searchable))
                        <input type="text" name="keyword" value="{{ request('keyword') }}" placeholder="Cari data..."
                            class="h-9 w-52 sm:w-60 rounded-xl border border-gray-200 bg-transparent px-3 text-xs dark:border-gray-700 dark:text-white" />
                    @endif
                    @if(!empty($searchable) || !empty($dateRangeFilter))
                        <button type="submit" class="h-9 px-4 rounded-xl bg-brand-500 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Filter / Cari</button>
                    @endif
                    @if(request('keyword') || request('tgl_awal') || request('tgl_akhir') || collect($filters ?? [])->contains(fn($f) => request()->filled($f['name'])))
                        <a href="{{ url()->current() }}" class="text-xs text-gray-500 hover:underline px-2">Reset</a>
                    @endif
                </form>

                @if($selectable && !empty($bulkActionUrl))
                    <form action="{{ $bulkActionUrl }}" method="{{ $bulkActionMethod ?? 'GET' }}" @if(($bulkActionTarget ?? '_blank') === '_blank') target="_blank" @endif class="flex items-center gap-2">
                        @if(strtoupper($bulkActionMethod ?? 'GET') === 'POST')
                            @csrf
                        @endif
                        @foreach($filters ?? [] as $flt)
                            @if(request()->filled($flt['name']))
                                <input type="hidden" name="{{ $flt['name'] }}" value="{{ request($flt['name']) }}">
                            @endif
                        @endforeach
                        <template x-for="sid in selectedIds" :key="sid">
                            <input type="hidden" name="{{ $bulkInputName }}" :value="sid">
                        </template>
                        <button type="submit"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-3.5 py-2 text-xs font-semibold text-white hover:bg-brand-600 transition cursor-pointer">
                            <span>{{ $bulkActionLabel ?? 'Cetak Terpilih' }}</span>
                            <span x-show="selectedIds.length > 0" class="rounded-full bg-white/20 px-1.5 py-0.2 text-[10px]" x-text="selectedIds.length"></span>
                        </button>
                    </form>
                @endif
            </div>
        @endif

        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800/20 dark:text-gray-400">
                        @if($selectable)
                            <th class="py-3.5 px-3 text-center w-10">
                                <input type="checkbox" @change="toggleAll($event)" :checked="allRowIds.length > 0 && selectedIds.length === allRowIds.length" class="rounded border-gray-300 text-brand-600 focus:ring-brand-500 cursor-pointer" />
                            </th>
                        @endif
                        <th class="py-3.5 px-4 text-center w-12">No</th>
                        @foreach($columns as $col)
                            <th class="py-3.5 px-4 {{ $col['align'] ?? 'text-start' }}">{{ $col['label'] }}</th>
                        @endforeach
                        @if(!empty($deleteUrlBase) || !empty($updateUrlBase) || !empty($rowActions))
                            <th class="py-3.5 px-4 text-center w-44">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($rows as $idx => $row)
                        @php
                            $rowId = is_array($row) ? ($row['id'] ?? 0) : ($row->id ?? 0);
                            $rowArr = is_array($row) ? $row : (array) $row;
                            foreach ($rowArr as $_rk => $_rv) {
                                if (is_string($_rv) && (str_contains($_rv, '<') || str_contains($_rv, '&nbsp;') || str_contains($_rv, '&amp;'))) {
                                    $rowArr[$_rk] = clean_plain_text($_rv);
                                }
                            }
                            $rowStatus = strtolower((string)($rowArr['status'] ?? ''));
                        @endphp
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                            @if($selectable)
                                <td class="py-3 px-3 text-center">
                                    <input type="checkbox" value="{{ $rowId }}" x-model="selectedIds" class="rounded border-gray-300 text-brand-600 focus:ring-brand-500 cursor-pointer" />
                                </td>
                            @endif
                            <td class="py-3 px-4 text-center text-gray-400">
                                {{ method_exists($rows, 'firstItem') ? ($rows->firstItem() + $idx) : ($idx + 1) }}
                            </td>
                            @foreach($columns as $col)
                                @php
                                    $key = $col['key'];
                                    $val = is_array($row) ? ($row[$key] ?? null) : ($row->{$key} ?? null);
                                    $colType = $col['type'] ?? '';
                                    $isImageFile = is_string($val) && $val !== '' && $val !== '-' && preg_match('/\.(jpe?g|png|webp|gif)$/i', $val);
                                    $fileUrl = '';
                                    if (is_string($val) && $val !== '' && $val !== '-') {
                                        if (str_starts_with($val, 'http')) {
                                            $fileUrl = $val;
                                        } elseif (!empty($col['folder']) && !str_contains($val, '/')) {
                                            $fileUrl = asset(rtrim($col['folder'], '/') . '/' . $val);
                                        } else {
                                            $fileUrl = asset($val);
                                        }
                                    }
                                @endphp
                                <td class="py-3 px-4 {{ $col['align'] ?? 'text-start' }} {{ $col['class'] ?? 'text-gray-700 dark:text-gray-300' }}">
                                    @if($colType === 'badge')
                                        @php
                                            $badgeColor = 'bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-400';
                                            $vLow = strtolower((string)$val);
                                            if (in_array($vLow, ['selesai', 'dikembalikan', 'disetujui', 'approved', 'aktif', '1', 'baik', 'hadir', 'tepat waktu'], true)) {
                                                $badgeColor = 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400';
                                            } elseif (in_array($vLow, ['dipinjam', 'proses', 'didisposisi', 'pending', 'menunggu', 'draft', 'rusak ringan', 'terlambat', 'izin', 'sakit'], true)) {
                                                $badgeColor = 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400';
                                            } elseif (in_array($vLow, ['ditolak', 'rejected', 'hilang', 'rusak', 'rusak berat', 'nonaktif', '0', 'alpa'], true)) {
                                                $badgeColor = 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400';
                                            }
                                        @endphp
                                        <span class="px-2 py-0.5 rounded text-xs font-semibold {{ $badgeColor }}">{{ $val !== null && $val !== '' ? $val : '-' }}</span>
                                    @elseif($colType === 'money')
                                        <span class="font-mono font-semibold">Rp {{ number_format((float) $val, 0, ',', '.') }}</span>
                                    @elseif(($colType === 'image' || ($colType === 'file' && $isImageFile)) && $fileUrl)
                                        <button type="button" @click="lightboxUrl = '{{ $fileUrl }}'" class="inline-block group cursor-pointer" title="Klik untuk memperbesar">
                                            <img src="{{ $fileUrl }}" alt="Thumbnail" class="h-10 w-10 rounded-lg object-cover border border-gray-200 dark:border-gray-700 group-hover:scale-105 transition mx-auto" onerror="this.outerHTML='<span class=\'text-xs text-gray-400\'>-</span>'" />
                                        </button>
                                    @elseif($colType === 'file' && $fileUrl)
                                        <a href="{{ $fileUrl }}" target="_blank" class="inline-flex items-center gap-1 text-xs font-semibold text-brand-600 dark:text-brand-400 hover:underline">
                                            <span>Buka File</span>
                                        </a>
                                    @elseif($colType === 'date' || (is_string($val) && preg_match('/^\d{4}-\d{2}-\d{2}( \d{2}:\d{2}(:\d{2})?)?$/', trim($val))))
                                        {{ format_tanggal_indo($val, is_string($val) && str_contains($val, ':')) }}
                                    @else
                                        @php
                                            $displayVal = is_string($val) && (str_contains($val, '<') || str_contains($val, '&nbsp;') || str_contains($val, '&amp;') || str_contains($val, '&quot;'))
                                                ? clean_plain_text($val)
                                                : $val;
                                        @endphp
                                        {{ $displayVal !== null && $displayVal !== '' ? $displayVal : '-' }}
                                    @endif
                                </td>
                            @endforeach
                            @if(!empty($deleteUrlBase) || !empty($updateUrlBase) || !empty($rowActions))
                                <td class="py-3 px-4 text-center">
                                    <div class="flex flex-wrap items-center justify-center gap-1.5">
                                        @foreach($rowActions ?? [] as $ra)
                                            @php
                                                $raLabelLow = strtolower($ra['label'] ?? '');
                                                $hideReturn = (str_contains($raLabelLow, 'kembalikan') || str_contains($raLabelLow, 'kembali')) && $rowStatus === 'dikembalikan';
                                            @endphp
                                            @if(!$hideReturn)
                                                @if(($ra['method'] ?? 'GET') === 'POST')
                                                    <form action="{{ rtrim($ra['urlBase'], '/') . '/' . $rowId }}" method="POST">
                                                        @csrf
                                                        <button type="submit" class="px-2 py-1 rounded text-[11px] font-semibold {{ $ra['class'] ?? 'bg-brand-50 text-brand-600 hover:bg-brand-100' }} cursor-pointer">{{ $ra['label'] }}</button>
                                                    </form>
                                                @else
                                                    <a href="{{ rtrim($ra['urlBase'], '/') . '/' . $rowId }}" @if(!empty($ra['target'])) target="{{ $ra['target'] }}" @endif
                                                        class="px-2 py-1 rounded text-[11px] font-semibold {{ $ra['class'] ?? 'bg-brand-50 text-brand-600 hover:bg-brand-100 dark:bg-brand-500/15 dark:text-brand-400' }}">
                                                        {{ $ra['label'] }}
                                                    </a>
                                                @endif
                                            @endif
                                        @endforeach
                                        @if(!empty($updateUrlBase) && !empty($fields))
                                            <button type="button"
                                                @click="openEdit({{ Js::from($rowArr) }})"
                                                class="p-1.5 rounded-lg text-amber-600 hover:bg-amber-50 dark:hover:bg-amber-500/10 cursor-pointer"
                                                title="Edit Data">
                                                <x-svg.pencil class="size-4" />
                                            </button>
                                        @endif
                                        @if(!empty($deleteUrlBase))
                                            <button type="button"
                                                @click="$dispatch('open-confirm-modal', {
                                                    action: '{{ rtrim($deleteUrlBase, '/') . '/' . $rowId }}',
                                                    method: 'POST',
                                                    title: 'Konfirmasi Hapus Data',
                                                    message: 'Apakah Anda yakin ingin menghapus data ini secara permanen?',
                                                    variant: 'destructive',
                                                    confirmText: 'Ya, Hapus',
                                                    cancelText: 'Batal'
                                                })"
                                                class="p-1.5 rounded-lg text-error-600 hover:bg-error-50 dark:hover:bg-error-500/10 cursor-pointer"
                                                title="Hapus Data">
                                                <x-svg.trash class="size-4" />
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($columns) + ($selectable ? 3 : 2) }}" class="py-12">
                                <x-common.empty-state title="Belum Ada Data" description="Belum ada data tersimpan pada modul ini." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if(method_exists($rows, 'hasPages') && $rows->hasPages())
            <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-800">{{ $rows->links() }}</div>
        @endif
    </div>

    {{-- Modal Tambah / Edit Data --}}
    @if((!empty($storeUrl) || !empty($updateUrlBase)) && !empty($fields))
        <div x-cloak x-show="formModal" @keydown.escape.window="formModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="formModal = false"></div>
            <div class="relative w-full max-w-lg max-h-[85vh] overflow-y-auto rounded-2xl bg-white shadow-2xl dark:bg-gray-900 p-6 z-10 border border-gray-200 dark:border-gray-800">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-bold text-gray-800 dark:text-white" x-text="modalTitle"></h3>
                    <button type="button" @click="formModal = false" class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer">
                        <x-svg.x class="size-4" />
                    </button>
                </div>
                <form :action="formAction" method="POST" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    @foreach($fields as $f)
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">
                                {{ $f['label'] }} @if(!empty($f['required'])) <span class="text-error-500">*</span> @endif
                            </label>
                            @if(($f['type'] ?? 'text') === 'textarea')
                                <textarea name="{{ $f['name'] }}" rows="3" x-model="formData['{{ $f['name'] }}']" placeholder="{{ $f['placeholder'] ?? '' }}" @if(!empty($f['required'])) required @endif class="w-full rounded-xl border border-gray-200 bg-white p-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                            @elseif(in_array(($f['type'] ?? 'text'), ['select', 'ref_select'], true))
                                @php $optsArr = $f['options'] ?? []; @endphp
                                @if(count($optsArr) > 6)
                                    @php
                                        $normOpts = collect($optsArr)->map(fn ($lbl, $val) => ['value' => (string) $val, 'label' => (string) $lbl])->values()->all();
                                    @endphp
                                    <div class="relative"
                                         x-data="{
                                            open: false,
                                            q: '',
                                            opts: @js($normOpts),
                                            get filtered() {
                                                const kw = this.q.trim().toLowerCase();
                                                if (!kw) return this.opts.slice(0, 80);
                                                return this.opts.filter(o => o.label.toLowerCase().includes(kw)).slice(0, 80);
                                            },
                                            get currentLabel() {
                                                const v = String(formData['{{ $f['name'] }}'] ?? '');
                                                const found = this.opts.find(o => o.value === v);
                                                return found ? found.label : '-- Pilih {{ addslashes($f['label']) }} --';
                                            }
                                         }"
                                         @click.outside="open = false">
                                        <input type="hidden" name="{{ $f['name'] }}" :value="formData['{{ $f['name'] }}']" @if(!empty($f['required'])) required @endif>
                                        <button type="button" @click="open = !open; if (open) $nextTick(() => $refs.sq?.focus())"
                                                class="flex h-10 w-full items-center justify-between gap-2 rounded-xl border border-gray-200 bg-white px-3 text-start text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white cursor-pointer">
                                            <span class="truncate" x-text="currentLabel"></span>
                                            <x-svg.chevron-down class="size-4 shrink-0 text-gray-400" />
                                        </button>
                                        <div x-show="open" x-cloak class="absolute start-0 z-99999 mt-1 w-full overflow-hidden rounded-xl border border-gray-200 bg-white shadow-theme-lg dark:border-gray-700 dark:bg-gray-900">
                                            <div class="border-b border-gray-100 p-2 dark:border-gray-800">
                                                <input x-ref="sq" type="text" x-model="q" placeholder="Ketik untuk mencari..."
                                                       class="h-8 w-full rounded-lg border border-gray-200 bg-gray-50 px-2.5 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                            </div>
                                            <ul class="max-h-48 overflow-y-auto py-1 text-xs custom-scrollbar">
                                                <template x-for="o in filtered" :key="o.value">
                                                    <li>
                                                        <button type="button"
                                                                @click="formData['{{ $f['name'] }}'] = o.value; handleFieldChange('{{ $f['name'] }}'); open = false; q = ''"
                                                                :class="String(formData['{{ $f['name'] }}']) === o.value ? 'bg-brand-50 text-brand-700 font-semibold dark:bg-brand-500/15 dark:text-brand-300' : 'text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800'"
                                                                class="flex w-full items-center justify-between px-3 py-2 text-start cursor-pointer">
                                                            <span class="truncate" x-text="o.label"></span>
                                                        </button>
                                                    </li>
                                                </template>
                                                <li x-show="filtered.length === 0" class="px-3 py-3 text-center text-gray-400">Tidak ditemukan</li>
                                            </ul>
                                        </div>
                                    </div>
                                @else
                                    <select name="{{ $f['name'] }}" x-model="formData['{{ $f['name'] }}']" @change="handleFieldChange('{{ $f['name'] }}')" @if(!empty($f['required'])) required @endif class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                        @foreach($optsArr as $optVal => $optLabel)
                                            <option value="{{ $optVal }}">{{ $optLabel }}</option>
                                        @endforeach
                                    </select>
                                @endif
                            @elseif(($f['type'] ?? 'text') === 'combobox')
                                @php
                                    $cbOpts = collect($f['options'] ?? [])->map(fn ($lbl, $val) => ['value' => is_int($val) ? (string) $lbl : (string) $val, 'label' => (string) $lbl])->values()->all();
                                    $cbByDep = [];
                                    foreach (($f['optionsByDep'] ?? []) as $dk => $dList) {
                                        $cbByDep[(string) $dk] = collect($dList)->map(fn ($lbl, $val) => ['value' => is_int($val) ? (string) $lbl : (string) $val, 'label' => (string) $lbl])->values()->all();
                                    }
                                    $cbDepField = (string) ($f['dependsOn'] ?? '');
                                    $cbAllowCustom = (bool) ($f['allowCustom'] ?? true);
                                @endphp
                                <div class="relative"
                                     x-data="{
                                        open: false,
                                        q: '',
                                        opts: @js($cbOpts),
                                        byDep: @js($cbByDep),
                                        depField: @js($cbDepField),
                                        allowCustom: @js($cbAllowCustom),
                                        get activeOpts() {
                                            if (this.depField) {
                                                const dv = String(formData[this.depField] ?? '');
                                                if (this.byDep[dv] !== undefined) return this.byDep[dv];
                                            }
                                            return this.opts;
                                        },
                                        get filtered() {
                                            const kw = this.q.trim().toLowerCase();
                                            const list = this.activeOpts;
                                            if (!kw) return list.slice(0, 80);
                                            return list.filter(o => o.label.toLowerCase().includes(kw) || o.value.toLowerCase().includes(kw)).slice(0, 80);
                                        },
                                        pick(val) {
                                            formData['{{ $f['name'] }}'] = val;
                                            handleFieldChange('{{ $f['name'] }}');
                                            this.open = false;
                                            this.q = '';
                                        }
                                     }"
                                     @click.outside="open = false">
                                    <div class="relative flex items-center">
                                        <input type="text"
                                               name="{{ $f['name'] }}"
                                               x-model="formData['{{ $f['name'] }}']"
                                               @focus="open = true; q = ''"
                                               @input="open = true; q = $event.target.value"
                                               autocomplete="off"
                                               placeholder="{{ $f['placeholder'] ?? 'Ketik untuk mencari atau pilih dari daftar...' }}"
                                               @if(!empty($f['required'])) required @endif
                                               class="h-10 w-full rounded-xl border border-gray-200 bg-white ps-3 pe-9 text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                                        <button type="button" @click="open = !open" tabindex="-1"
                                                class="absolute inset-y-0 end-0 flex items-center px-2.5 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 cursor-pointer">
                                            <x-svg.chevron-down class="size-4" />
                                        </button>
                                    </div>
                                    <div x-show="open && (activeOpts.length > 0 || !allowCustom)" x-cloak
                                         class="absolute start-0 z-99999 mt-1 w-full overflow-hidden rounded-xl border border-gray-200 bg-white shadow-theme-lg dark:border-gray-700 dark:bg-gray-900">
                                        <div class="border-b border-gray-100 px-3 py-1.5 text-[10px] font-semibold uppercase tracking-wider text-gray-400 flex items-center justify-between dark:border-gray-800">
                                            <span x-text="activeOpts.length + ' data tersedia di database'"></span>
                                            <span x-show="allowCustom">Bisa ketik bebas</span>
                                        </div>
                                        <ul class="max-h-52 overflow-y-auto py-1 text-xs custom-scrollbar">
                                            <template x-for="(o, oIdx) in filtered" :key="o.value + '_' + oIdx">
                                                <li>
                                                    <button type="button"
                                                            @click="pick(o.value)"
                                                            :class="String(formData['{{ $f['name'] }}']) === o.value ? 'bg-brand-50 text-brand-700 font-semibold dark:bg-brand-500/15 dark:text-brand-300' : 'text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800'"
                                                            class="flex w-full items-center justify-between px-3 py-2 text-start cursor-pointer">
                                                        <span class="truncate" x-text="o.label"></span>
                                                    </button>
                                                </li>
                                            </template>
                                            <li x-show="filtered.length === 0" class="px-3 py-2.5 text-center text-gray-400">
                                                <span x-text="allowCustom ? 'Tidak ada di daftar — tekan Simpan untuk pakai teks ketikan Anda.' : 'Tidak ditemukan'"></span>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            @elseif(($f['type'] ?? 'text') === 'datalist')
                                @php $dlId = 'dl_' . $f['name']; @endphp
                                <input type="text" list="{{ $dlId }}" name="{{ $f['name'] }}" x-model="formData['{{ $f['name'] }}']" @input="handleFieldChange('{{ $f['name'] }}')" placeholder="{{ $f['placeholder'] ?? 'Pilih atau ketik...' }}" @if(!empty($f['required'])) required @endif class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                                <datalist id="{{ $dlId }}">
                                    @foreach($f['options'] ?? [] as $optVal => $optLabel)
                                        <option value="{{ is_int($optVal) ? $optLabel : $optVal }}">{{ $optLabel }}</option>
                                    @endforeach
                                </datalist>
                            @elseif(($f['type'] ?? 'text') === 'file')
                                <input type="file" name="{{ $f['name'] }}" @if(!empty($f['accept'])) accept="{{ $f['accept'] }}" @endif class="w-full text-xs border border-gray-200 dark:border-gray-700 rounded-xl p-1.5 dark:text-gray-300" />
                                <template x-if="isEdit && currentFiles['{{ $f['name'] }}']">
                                    <div class="mt-1.5 flex items-center gap-2 text-xs">
                                        <span class="text-gray-400">Berkas saat ini:</span>
                                        <a :href="resolveAssetUrl(currentFiles['{{ $f['name'] }}'])" target="_blank" class="font-semibold text-brand-600 dark:text-brand-400 hover:underline">Lihat Berkas Lama</a>
                                    </div>
                                </template>
                                <p x-show="isEdit" class="text-[11px] text-gray-400 mt-0.5">Kosongkan jika tidak ingin mengganti berkas lama.</p>
                            @else
                                <input type="{{ $f['type'] ?? 'text' }}" name="{{ $f['name'] }}" x-model="formData['{{ $f['name'] }}']" placeholder="{{ $f['placeholder'] ?? '' }}" @if(!empty($f['readonly'])) readonly @endif @if(!empty($f['required'])) required @endif class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white {{ !empty($f['readonly']) ? 'bg-gray-100 dark:bg-gray-800/60 cursor-not-allowed' : '' }}" />
                            @endif
                        </div>
                    @endforeach
                    <div class="flex justify-end gap-2 pt-3 border-t border-gray-100 dark:border-gray-800">
                        <button type="button" @click="formModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold border border-gray-200 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-brand-500 text-white hover:bg-brand-600 cursor-pointer" x-text="isEdit ? 'Simpan Perubahan' : 'Simpan'"></button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Import Excel --}}
    @if(!empty($importUrl))
        <div x-cloak x-show="importModal" @keydown.escape.window="importModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="importModal = false"></div>
            <div class="relative w-full max-w-md rounded-2xl bg-white shadow-2xl dark:bg-gray-900 p-6 z-10 border border-gray-200 dark:border-gray-800">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-bold text-gray-800 dark:text-white">Import Data dari Excel</h3>
                    <button type="button" @click="importModal = false" class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer">
                        <x-svg.x class="size-4" />
                    </button>
                </div>
                <form action="{{ $importUrl }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div class="rounded-xl border border-brand-100 bg-brand-50/60 p-3.5 text-xs text-gray-700 dark:border-brand-500/20 dark:bg-brand-500/10 dark:text-gray-300 space-y-1.5">
                        <p class="font-semibold text-brand-700 dark:text-brand-400">Petunjuk Import:</p>
                        <p>1. Unduh template resmi Excel terlebih dahulu dan isi sesuai kolom yang tersedia.</p>
                        <p>2. Unggah berkas berformat <strong>.xlsx</strong> atau <strong>.csv</strong>.</p>
                        @if(!empty($templateUrl))
                            <div class="pt-1">
                                <a href="{{ $templateUrl }}" class="inline-flex items-center gap-1.5 rounded-lg bg-white px-3 py-1.5 text-xs font-semibold text-brand-600 shadow-2xs border border-brand-200 hover:bg-brand-50 dark:bg-gray-800 dark:border-gray-700 dark:text-brand-400">
                                    <span>Unduh Template Excel (.xlsx)</span>
                                </a>
                            </div>
                        @endif
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Pilih Berkas Excel / CSV <span class="text-error-500">*</span></label>
                        <input type="file" name="file" accept=".xlsx,.xls,.csv" required class="w-full text-xs border border-gray-200 dark:border-gray-700 rounded-xl p-2 dark:text-white" />
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-gray-100 dark:border-gray-800">
                        <button type="button" @click="importModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold border border-gray-200 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-success-600 text-white hover:bg-success-700 cursor-pointer">Mulai Import</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Lightbox Preview Gambar --}}
    <div x-cloak x-show="lightboxUrl" @keydown.escape.window="lightboxUrl = null" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/80 backdrop-blur-xs" @click="lightboxUrl = null"></div>
        <div class="relative z-10 max-w-3xl max-h-[85vh] bg-white dark:bg-gray-900 p-3 rounded-2xl shadow-2xl border border-gray-200 dark:border-gray-800">
            <button type="button" @click="lightboxUrl = null" class="absolute -top-3 -end-3 rounded-full bg-gray-900 text-white p-1.5 shadow-lg cursor-pointer">
                <x-svg.x class="size-4" />
            </button>
            <img :src="lightboxUrl" alt="Preview" class="max-h-[75vh] w-auto rounded-xl object-contain mx-auto" />
        </div>
    </div>
</div>

<script>
window.__crudTablePage = function () {
    const fileFieldNames = @js($fileFieldNames);
    const storeUrl = @js($storeUrl ?? '');
    const updateBaseUrl = @js(rtrim($updateUrlBase ?? '', '/'));
    const addLabel = @js($addLabel ?? 'Tambah Data Baru');
    const assetBaseUrl = @js(asset(''));

    return {
        formModal: false,
        importModal: false,
        lightboxUrl: null,
        isEdit: false,
        formAction: storeUrl,
        modalTitle: addLabel,
        defaults: @js($defaultForm),
        formData: @js($defaultForm),
        currentFiles: {},
        autofillMaps: @js($autofillMaps),
        selectedIds: [],
        allRowIds: @js(collect(method_exists($rows, 'items') ? $rows->items() : $rows)->map(fn($r) => (string)(is_array($r) ? ($r['id'] ?? '') : ($r->id ?? '')))->filter()->values()->all()),

        toggleAll(e) {
            this.selectedIds = e.target.checked ? [...this.allRowIds] : [];
        },

        handleFieldChange(name) {
            if (this.autofillMaps[name]) {
                const cfg = this.autofillMaps[name];
                const val = this.formData[name];
                if (cfg.map && cfg.map[val] !== undefined) {
                    this.formData[cfg.target] = String(cfg.map[val]);
                }
            }
        },

        openAdd() {
            this.isEdit = false;
            this.formAction = storeUrl;
            this.modalTitle = addLabel;
            this.formData = { ...this.defaults };
            this.currentFiles = {};
            this.formModal = true;
            this.$nextTick(() => this.syncDatePickers());
        },

        openEdit(row) {
            this.isEdit = true;
            this.formAction = updateBaseUrl + '/' + (row.id ?? '');
            this.modalTitle = 'Edit Data';
            const next = { ...this.defaults };
            Object.keys(next).forEach((k) => {
                if (row[k] !== undefined && row[k] !== null) {
                    next[k] = String(row[k]);
                }
            });
            const files = {};
            fileFieldNames.forEach((ffn) => {
                if (row[ffn]) {
                    files[ffn] = row[ffn];
                }
            });
            this.currentFiles = files;
            this.formData = next;
            this.formModal = true;
            this.$nextTick(() => this.syncDatePickers());
        },

        syncDatePickers() {
            if (typeof window.__initIndoDatePickers === 'function') {
                window.__initIndoDatePickers(this.$el);
            }
            this.$el.querySelectorAll('input[type="date"]').forEach((el) => {
                const name = el.getAttribute('name');
                if (name && this.formData[name] !== undefined && el._flatpickr) {
                    el._flatpickr.setDate(this.formData[name] || '', false, 'Y-m-d');
                }
            });
        },

        resolveAssetUrl(path) {
            if (!path) return '';
            if (path.startsWith('http://') || path.startsWith('https://') || path.startsWith('/')) return path;
            return assetBaseUrl + path.replace(/^\/+/, '');
        }
    };
};
</script>
@endsection
