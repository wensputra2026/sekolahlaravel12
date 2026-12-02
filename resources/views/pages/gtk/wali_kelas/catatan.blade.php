@extends('layouts.app')

@section('content')
@php
    $catatanTemplates = [
        [
            'label' => 'Aktif & Disiplin',
            'kategori' => 'Sangat Baik',
            'html' => '<p>Siswa menunjukkan sikap <strong>disiplin, aktif berpartisipasi</strong> di kelas, dan menyelesaikan tugas tepat waktu.</p>',
        ],
        [
            'label' => 'Prestasi Meningkat',
            'kategori' => 'Baik',
            'html' => '<p>Perkembangan akademik siswa <strong>meningkat dengan baik</strong>. Pertahankan semangat belajar dan konsistensi latihan.</p>',
        ],
        [
            'label' => 'Pendampingan Kehadiran',
            'kategori' => 'Perlu Bimbingan',
            'html' => '<p>Perlu peningkatan <strong>kedisiplinan kehadiran</strong> di sekolah. Disarankan koordinasi rutin bersama orang tua/wali.</p>',
        ],
        [
            'label' => 'Bimbingan Belajar',
            'kategori' => 'Perlu Perhatian Khusus',
            'html' => '<p>Siswa memerlukan <strong>pendampingan belajar tambahan</strong> pada beberapa mata pelajaran inti agar ketuntasan nilai tercapai.</p>',
        ],
    ];

    $renderCatatanHtml = function ($raw) {
        $clean = strip_tags((string) $raw, '<p><br><b><strong><i><em><u><ul><ol><li>');
        $clean = (string) preg_replace('/<(p|br|b|strong|i|em|u|ul|ol|li)\b[^>]*>/i', '<$1>', $clean);
        $clean = trim($clean);
        if ($clean !== '' && !preg_match('/<(p|br|ul|ol|li|b|strong|i|em|u)>/i', $clean)) {
            return nl2br(e($clean));
        }
        return $clean;
    };
@endphp

<style>
    .catatan-rich-content p { margin-bottom: 0.35rem; }
    .catatan-rich-content p:last-child { margin-bottom: 0; }
    .catatan-rich-content ul { list-style-type: disc; padding-inline-start: 1.25rem; margin: 0.35rem 0; }
    .catatan-rich-content ol { list-style-type: decimal; padding-inline-start: 1.25rem; margin: 0.35rem 0; }
</style>

<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Siswa: <strong class="text-gray-800 dark:text-white">{{ $siswa->nama }}</strong> (NISN: {{ $siswa->nisn ?: '-' }})</p>
        </div>
        <a href="{{ url('gtk/wali-kelas') }}" class="inline-flex min-h-10 items-center rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">&larr; Kembali ke Data Siswa</a>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">{{ session('error') }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-5 rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="text-sm font-bold text-gray-800 dark:text-white mb-4">Tambah Catatan Wali Kelas</h3>
            <form id="wk-catatan-form" action="{{ url('gtk/wali-kelas/simpan_catatan') }}" method="POST" class="space-y-3.5">
                @csrf
                <input type="hidden" name="siswa_id" value="{{ $siswa->id }}">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Tanggal</label>
                        <input type="date" name="tanggal" value="{{ old('tanggal', date('Y-m-d')) }}" required class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Kategori Perkembangan</label>
                        <select id="wk-perkembangan" name="perkembangan" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            @foreach(['Sangat Baik', 'Baik', 'Perlu Bimbingan', 'Perlu Perhatian Khusus'] as $opt)
                                <option value="{{ $opt }}" @selected(old('perkembangan', 'Baik') === $opt)>{{ $opt }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1.5">Template Cepat (Opsional)</label>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($catatanTemplates as $tpl)
                            <button type="button"
                                data-kategori="{{ $tpl['kategori'] }}"
                                data-html="{{ $tpl['html'] }}"
                                onclick="window.__applyWkTemplate(this)"
                                class="rounded-lg border border-brand-200 bg-brand-50/70 px-2.5 py-1 text-[11px] font-semibold text-brand-700 hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-300 transition cursor-pointer">
                                + {{ $tpl['label'] }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Isi Catatan <span class="text-error-500">*</span></label>
                    <div class="overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700">
                        <textarea id="catatan-editor" name="catatan" rows="5" placeholder="Tuliskan catatan akademik, sikap, atau kehadiran siswa..." class="w-full bg-white p-3 text-xs text-gray-800 dark:bg-gray-900 dark:text-white">{{ old('catatan') }}</textarea>
                    </div>
                    <p id="wk-catatan-err" class="mt-1 hidden text-xs text-error-600 dark:text-error-400">Isi catatan tidak boleh kosong.</p>
                </div>
                <button type="submit" class="w-full min-h-11 py-2.5 rounded-xl bg-brand-500 text-xs font-semibold text-white hover:bg-brand-600 transition cursor-pointer">Simpan Catatan</button>
            </form>
        </div>

        <div class="lg:col-span-7 rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="text-sm font-bold text-gray-800 dark:text-white mb-4">Riwayat Catatan ({{ count($catatan) }})</h3>
            <div class="space-y-3">
                @forelse($catatan as $c)
                    @php
                        $perk = $c->perkembangan ?: 'Baik';
                        $badgeCls = match($perk) {
                            'Sangat Baik' => 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400',
                            'Perlu Bimbingan' => 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400',
                            'Perlu Perhatian Khusus' => 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400',
                            default => 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300',
                        };
                    @endphp
                    <div class="rounded-xl border border-gray-100 dark:border-gray-800 p-4 flex items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2 mb-1.5">
                                <span class="text-xs font-semibold text-brand-600 dark:text-brand-400">{{ format_tanggal_indo($c->tanggal) }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $badgeCls }}">{{ $perk }}</span>
                            </div>
                            <div class="catatan-rich-content text-xs sm:text-sm text-gray-700 dark:text-gray-300 leading-relaxed">{!! $renderCatatanHtml($c->catatan) !!}</div>
                        </div>
                        <form action="{{ url('gtk/wali-kelas/hapus_catatan/' . $c->id) }}" method="POST" onsubmit="return confirm('Hapus catatan ini?')">
                            @csrf
                            <button type="submit" title="Hapus catatan" class="p-1.5 rounded-lg text-error-600 hover:bg-error-50 hover:text-error-700 dark:hover:bg-error-500/10 cursor-pointer"><x-svg.trash class="size-4" /></button>
                        </form>
                    </div>
                @empty
                    <x-common.empty-state title="Belum Ada Catatan" description="Belum ada catatan wali kelas untuk siswa ini." />
                @endforelse
            </div>
        </div>
    </div>
</div>

<x-common.summernote-init selector="#catatan-editor" :height="170" mode="mini" placeholder="Tuliskan catatan akademik, sikap, atau kehadiran siswa..." />

<script>
window.__applyWkTemplate = function (btn) {
    const html = btn.dataset.html || '';
    const kategori = btn.dataset.kategori || '';
    const sel = document.getElementById('wk-perkembangan');
    if (sel && kategori) sel.value = kategori;

    const $ = window.jQuery;
    if ($ && $.fn && $.fn.summernote && $('#catatan-editor').next('.note-editor').length) {
        const current = ($('#catatan-editor').summernote('code') || '').replace(/<[^>]*>/g, '').trim();
        if (current) {
            $('#catatan-editor').summernote('code', $('#catatan-editor').summernote('code') + html);
        } else {
            $('#catatan-editor').summernote('code', html);
        }
    } else {
        const ta = document.getElementById('catatan-editor');
        if (ta) {
            const plain = html.replace(/<[^>]*>/g, '');
            ta.value = ta.value.trim() ? (ta.value.trim() + '\n' + plain) : plain;
        }
    }
    const err = document.getElementById('wk-catatan-err');
    if (err) err.classList.add('hidden');
};

document.getElementById('wk-catatan-form')?.addEventListener('submit', function (e) {
    const $ = window.jQuery;
    let raw = '';
    if ($ && $.fn && $.fn.summernote && $('#catatan-editor').next('.note-editor').length) {
        raw = $('#catatan-editor').summernote('code') || '';
        document.getElementById('catatan-editor').value = raw;
    } else {
        raw = document.getElementById('catatan-editor')?.value || '';
    }
    const plain = raw.replace(/<[^>]*>/g, '').replace(/&nbsp;/g, ' ').trim();
    const err = document.getElementById('wk-catatan-err');
    if (!plain) {
        e.preventDefault();
        if (err) err.classList.remove('hidden');
    } else if (err) {
        err.classList.add('hidden');
    }
});
</script>
@endsection
