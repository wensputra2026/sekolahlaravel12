@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ photoModal: false, photoSrc: '', photoTitle: '' }">
    <!-- Header & Filter Controls -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Jurnal Mengajar / Harian (WAJIB &amp; RUTIN)</h2>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                Dokumentasi materi &amp; presensi KBM bagi Guru, serta catatan kegiatan &amp; pekerjaan harian bagi Tata Usaha / Tenaga Kependidikan.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form action="{{ route('gtk.jurnal') }}" method="GET" class="flex flex-wrap items-center gap-2">
                @php
                    $bulanNames = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
                @endphp
                <select name="bulan" onchange="this.form.submit()" class="h-9 rounded-xl border border-gray-200 bg-white px-3 text-xs font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 cursor-pointer">
                    @foreach($bulanNames as $bNum => $bLabel)
                        <option value="{{ $bNum }}" @selected((int)$bulan === $bNum)>{{ $bLabel }}</option>
                    @endforeach
                </select>
                <select name="tahun" onchange="this.form.submit()" class="h-9 rounded-xl border border-gray-200 bg-white px-3 text-xs font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 cursor-pointer">
                    @for($y = date('Y'); $y >= date('Y') - 2; $y--)
                        <option value="{{ $y }}" @selected((int)$tahun === $y)>{{ $y }}</option>
                    @endfor
                </select>

                <a href="{{ route('gtk.jurnal.export_pdf', ['bulan' => $bulan, 'tahun' => $tahun]) }}" target="_blank"
                   class="inline-flex h-9 items-center gap-1.5 rounded-xl border border-error-200 bg-error-50 px-3 text-xs font-semibold text-error-700 hover:bg-error-100 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300 transition">
                    <x-svg.printer class="size-3.5" />
                    <span>PDF</span>
                </a>
                <a href="{{ route('gtk.jurnal.export_excel', ['bulan' => $bulan, 'tahun' => $tahun]) }}"
                   class="inline-flex h-9 items-center gap-1.5 rounded-xl border border-success-200 bg-success-50 px-3 text-xs font-semibold text-success-700 hover:bg-success-100 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300 transition">
                    <x-svg.download class="size-3.5" />
                    <span>Excel</span>
                </a>
            </form>

            <a href="{{ route('gtk.jurnal.create') }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-xl bg-brand-500 px-4 text-xs font-semibold text-white shadow-theme-xs hover:bg-brand-600 transition">
                <x-svg.plus class="size-4" />
                <span>Isi Jurnal</span>
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">{{ session('error') }}</div>
    @endif

    <!-- Info Banner -->
    <div class="flex items-center gap-3 rounded-xl border border-blue-light-200 bg-blue-light-50/80 px-4 py-3 text-xs text-blue-light-800 dark:border-blue-light-500/20 dark:bg-blue-light-500/10 dark:text-blue-light-300">
        <x-svg.info-circle class="size-4 shrink-0 text-blue-light-600 dark:text-blue-light-400" />
        <span>Diisi oleh Guru setiap kali mengajar (KBM) atau oleh Tata Usaha / Tenaga Kependidikan untuk mendokumentasikan pekerjaan &amp; kegiatan harian.</span>
    </div>

    <!-- Table Card -->
    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/75 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-900/50 dark:text-gray-400">
                        <th class="py-3.5 px-4 text-start">Tanggal</th>
                        <th class="py-3.5 px-4 text-start">Kelas &amp; Mapel / Unit</th>
                        <th class="py-3.5 px-4 text-start">Materi / Uraian Tugas</th>
                        <th class="py-3.5 px-4 text-start">Metode / Hasil</th>
                        <th class="py-3.5 px-4 text-start">Waktu</th>
                        <th class="py-3.5 px-4 text-end w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($jurnal as $j)
                        <tr class="hover:bg-gray-50/60 dark:hover:bg-white/[0.02] transition-colors">
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <div class="font-semibold text-gray-800 dark:text-white">{{ format_tanggal_indo($j->tanggal) }}</div>
                                @if(!empty($j->created_at))
                                    <div class="text-[11px] text-gray-400">Input: {{ date('H:i', strtotime($j->created_at)) }}</div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                @if($j->nama_kelas)
                                    <span class="inline-flex items-center rounded-md border border-brand-200 bg-brand-50 px-2 py-0.5 text-[11px] font-semibold text-brand-700 dark:border-brand-500/20 dark:bg-brand-500/10 dark:text-brand-300">
                                        {{ $j->nama_kelas }}
                                    </span>
                                    <div class="mt-1 font-semibold text-gray-900 dark:text-white">{{ $j->nama_mapel }}</div>
                                @else
                                    <span class="inline-flex items-center rounded-md border border-gray-200 bg-gray-100 px-2 py-0.5 text-[11px] font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                        {{ $j->tempat_kegiatan ?: 'Jurnal Harian' }}
                                    </span>
                                    <div class="mt-1 text-xs text-gray-500">Jurnal Harian / TU / Non-KBM</div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-gray-700 dark:text-gray-300 max-w-md">
                                <div class="line-clamp-2 font-medium text-gray-800 dark:text-gray-200">{{ $j->materi }}</div>
                                @if(!empty($j->tp_deskripsi))
                                    <div class="mt-1 inline-flex items-center gap-1 rounded-md bg-brand-50 px-2 py-0.5 text-[11px] font-medium text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                                        <strong>{{ $j->tp_kode ?: 'TP' }}:</strong>
                                        <span>{{ \Illuminate\Support\Str::limit($j->tp_deskripsi, 60) }}</span>
                                    </div>
                                @endif
                                @if(!empty($j->foto_kegiatan))
                                    @php
                                        $cleanFoto = ltrim((string) $j->foto_kegiatan, '/');
                                        $fotoUrl = asset('uploads/jurnal/' . $cleanFoto);
                                        foreach (['uploads/jurnal/' . $cleanFoto, 'uploads/' . $cleanFoto, $cleanFoto] as $cand) {
                                            if (file_exists(public_path($cand))) {
                                                $fotoUrl = asset($cand);
                                                break;
                                            }
                                        }
                                    @endphp
                                    <div class="mt-2">
                                        <button type="button"
                                            data-src="{{ $fotoUrl }}"
                                            data-title="{{ $j->materi }}"
                                            @click="photoSrc = $el.dataset.src; photoTitle = $el.dataset.title; photoModal = true"
                                            class="group relative inline-block overflow-hidden rounded-xl border border-gray-200 bg-gray-50 shadow-theme-xs transition hover:border-brand-400 dark:border-gray-700 dark:bg-gray-800 cursor-pointer"
                                            title="Klik untuk memperbesar foto">
                                            <img src="{{ $fotoUrl }}" alt="Foto kegiatan {{ $j->materi }}" class="h-16 w-24 object-cover transition duration-200 group-hover:scale-105" loading="lazy">
                                        </button>
                                    </div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                @if($j->metode)
                                    <x-ui.badge variant="light" color="info" size="sm">{{ $j->metode }}</x-ui.badge>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap text-xs text-gray-600 dark:text-gray-300">
                                @if($j->jam_mulai)
                                    {{ substr($j->jam_mulai, 0, 5) }} - {{ $j->jam_selesai ? substr($j->jam_selesai, 0, 5) : '-' }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-end">
                                <div class="inline-flex items-center gap-1.5">
                                    @if(!empty($j->guru_mapel_id))
                                        <a href="{{ route('gtk.erapor.index', array_filter(['guru_mapel_id' => $j->guru_mapel_id, 'tab' => 'nilai', 'jurnal_id' => $j->id, 'tanggal' => $j->tanggal, 'tp_id' => $j->tujuan_pembelajaran_id ?? null])) }}"
                                           title="Input Nilai Asesmen Pertemuan Ini"
                                           class="inline-flex items-center gap-1 rounded-lg border border-brand-200 bg-brand-50 px-2.5 py-1.5 text-[11px] font-bold text-brand-700 hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-300 transition whitespace-nowrap">
                                            <span>Input Nilai</span>
                                        </a>
                                    @endif
                                    <a href="{{ route('gtk.jurnal.edit', $j->id) }}" title="Edit Jurnal"
                                       class="rounded-lg border border-warning-200 bg-warning-50 p-1.5 text-warning-700 hover:bg-warning-100 dark:border-warning-500/20 dark:bg-warning-500/10 dark:text-warning-300 transition">
                                        <x-svg.edit class="size-4" />
                                    </a>
                                    <form action="{{ route('gtk.jurnal.delete', $j->id) }}" method="POST" onsubmit="return confirm('Hapus jurnal ini?');" class="inline">
                                        @csrf
                                        <button type="submit" title="Hapus"
                                            class="rounded-lg border border-error-200 bg-error-50 p-1.5 text-error-600 hover:bg-error-100 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-400 transition cursor-pointer">
                                            <x-svg.trash class="size-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12">
                                <x-common.empty-state title="Belum Ada Jurnal di Bulan Ini" description="Klik tombol Isi Jurnal untuk mencatat kegiatan mengajar atau dinas." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($jurnal->hasPages())
            <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-800">{{ $jurnal->links() }}</div>
        @endif
    </div>

    <!-- Lightbox Modal Preview Foto Kegiatan -->
    <div x-cloak x-show="photoModal" @keydown.escape.window="photoModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/75 backdrop-blur-xs" @click="photoModal = false"></div>
        <div class="relative z-10 w-full max-w-2xl overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
            <div class="flex items-center justify-between gap-3 border-b border-gray-100 px-5 py-3.5 dark:border-gray-800">
                <h3 class="truncate text-sm font-bold text-gray-800 dark:text-white" x-text="photoTitle || 'Foto Dokumentasi Jurnal'"></h3>
                <div class="flex items-center gap-2 shrink-0">
                    <a :href="photoSrc" target="_blank" class="rounded-lg border border-gray-200 px-2.5 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Buka Tab Baru</a>
                    <button type="button" @click="photoModal = false" class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer">
                        <x-svg.x class="size-5" />
                    </button>
                </div>
            </div>
            <div class="flex items-center justify-center bg-gray-50 p-4 dark:bg-gray-950">
                <img :src="photoSrc" :alt="photoTitle" class="max-h-[75vh] w-auto rounded-xl object-contain shadow-theme-sm">
            </div>
        </div>
    </div>
</div>
@endsection
