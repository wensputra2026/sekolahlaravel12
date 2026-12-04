@extends('layouts.app')

@section('content')
@php
    $bulanOpts = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $activeBulan = (int) ($bulan ?? now()->month);
    $activeTahun = (int) ($tahun ?? now()->year);
@endphp

<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                Presensi mandiri siswa dengan verifikasi kamera, koordinat GPS geofencing, dan rekap kehadiran bulanan ({{ formatTanggalIndonesia() }}).
            </p>
        </div>
        <a href="#rekap-kehadiran"
            class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 transition hover:border-brand-500 hover:text-brand-600 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-200">
            <x-svg.calendar class="size-4" />
            <span>Rekap Kehadiran Saya</span>
        </a>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">{{ session('error') }}</div>
    @endif

    {{-- 1. Alert Peringatan & 4 Summary Cards (sama seperti Guru) --}}
    <x-main.gtk.absensi-summary-cards :summary="$summary ?? []" :dinasLuar="null" :todayLogs="$todayLogs" />

    {{-- 2. Main 2-Column Layout: Left (Camera + Controls) & Right (History + Location + Monthly Stats) --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 items-start">
        <div class="lg:col-span-7">
            <x-main.gtk.absensi-camera-card
                :gtk="null"
                :settings="$settings ?? null"
                :todayLogs="$todayLogs"
                :dinasLuar="null"
                izinLabel="Lapor Izin / Sakit"
                :showIzinTerlambat="false"
                :faceConfig="$faceConfig ?? null"
            />
        </div>
        <div class="lg:col-span-5">
            <x-main.gtk.absensi-history-stats
                :todayLogs="$todayLogs"
                :settings="$settings ?? null"
                :stats="$stats ?? []"
                rekapUrl="#rekap-kehadiran"
                :showDinasLuar="false"
            />
        </div>
    </div>

    {{-- 3. Rekapan Kehadiran Bulanan + Filter Bulan & Tahun + Export Excel & Cetak PDF (Kop Sekolah) --}}
    <div id="rekap-kehadiran" class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-gray-800">
            <div>
                <h3 class="text-sm font-bold text-gray-800 dark:text-white flex items-center gap-2">
                    <x-svg.calendar class="size-4 text-brand-500" />
                    <span>Rekapan Kehadiran — {{ $bulanOpts[$activeBulan] ?? $activeBulan }} {{ $activeTahun }}</span>
                </h3>
                <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">
                    Filter berdasarkan bulan dan tahun, lalu unduh rekap resmi dalam format Excel atau cetak PDF berkop sekolah.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <form method="GET" action="{{ route('siswa.absensi') }}#rekap-kehadiran" class="flex flex-wrap items-center gap-2">
                    <select name="bulan" onchange="this.form.submit()"
                        class="h-9 rounded-xl border border-gray-200 bg-white px-3 text-xs font-medium text-gray-700 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                        @foreach($bulanOpts as $k => $v)
                            <option value="{{ $k }}" {{ $activeBulan === $k ? 'selected' : '' }}>{{ $v }}</option>
                        @endforeach
                    </select>
                    <select name="tahun" onchange="this.form.submit()"
                        class="h-9 rounded-xl border border-gray-200 bg-white px-3 text-xs font-medium text-gray-700 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                        @for($y = (int) date('Y'); $y >= (int) date('Y') - 4; $y--)
                            <option value="{{ $y }}" {{ $activeTahun === $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                    <button type="submit"
                        class="h-9 rounded-xl bg-brand-500 px-3.5 text-xs font-semibold text-white hover:bg-brand-600 transition cursor-pointer">
                        Tampilkan
                    </button>
                </form>

                <a href="{{ route('siswa.absensi.export.excel', ['bulan' => $activeBulan, 'tahun' => $activeTahun]) }}"
                    data-no-spa
                    class="inline-flex h-9 items-center gap-1.5 rounded-xl bg-success-600 px-3.5 text-xs font-semibold text-white hover:bg-success-700 transition">
                    <x-svg.download class="size-3.5" />
                    <span>Excel</span>
                </a>
                <a href="{{ route('siswa.absensi.export.pdf', ['bulan' => $activeBulan, 'tahun' => $activeTahun]) }}"
                    target="_blank" data-no-spa
                    class="inline-flex h-9 items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700 transition">
                    <x-svg.file class="size-3.5" />
                    <span>Cetak PDF</span>
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead class="border-b border-gray-100 bg-gray-50/70 text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:border-gray-800 dark:bg-gray-900/50 dark:text-gray-400">
                    <tr>
                        <th class="w-12 px-4 py-3 text-center">No</th>
                        <th class="px-4 py-3 text-start">Tanggal</th>
                        <th class="px-4 py-3 text-start">Jam</th>
                        <th class="px-4 py-3 text-center">Jenis</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-center">Jarak</th>
                        <th class="px-4 py-3 text-center">Konfirmasi</th>
                        <th class="px-4 py-3 text-start">Keterangan &amp; Bukti</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($logs as $idx => $l)
                        @php
                            $stLower = strtolower((string) ($l->status ?? ''));
                            $stBadge = str_contains($stLower, 'terlambat')
                                ? 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300'
                                : (in_array($stLower, ['hadir', 'tepat waktu'], true)
                                    ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300'
                                    : ($stLower === 'sakit'
                                        ? 'bg-purple-50 text-purple-700 dark:bg-purple-500/15 dark:text-purple-300'
                                        : 'bg-sky-50 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300'));
                            $konf = $l->status_konfirmasi ?: 'Menunggu';
                            $konfBadge = match($konf) {
                                'Disetujui' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
                                'Ditolak' => 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300',
                                default => 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
                            };
                        @endphp
                        <tr class="transition hover:bg-gray-50/60 dark:hover:bg-white/[0.02]">
                            <td class="px-4 py-3 text-center text-xs font-semibold text-gray-500 dark:text-gray-400">
                                {{ $logs->firstItem() + $idx }}
                            </td>
                            <td class="px-4 py-3 font-semibold text-gray-800 dark:text-white whitespace-nowrap">
                                {{ format_tanggal_indo($l->tanggal) }}
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-gray-600 dark:text-gray-300 whitespace-nowrap">
                                {{ substr((string) $l->jam, 0, 5) }}
                            </td>
                            <td class="px-4 py-3 text-center text-xs font-medium text-gray-700 dark:text-gray-300">
                                {{ $l->jenis }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $stBadge }}">
                                    {{ $l->status }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center text-xs text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                {{ (float) ($l->jarak ?? 0) > 0 ? round((float) $l->jarak) . ' m' : '-' }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $konfBadge }}">
                                    {{ $konf }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-300">
                                <div>{{ $l->keterangan ?: '-' }}</div>
                                <div class="mt-0.5 flex items-center gap-2">
                                    @if(!empty($l->foto))
                                        <a href="{{ asset('uploads/absensi/' . $l->foto) }}" target="_blank" class="text-[11px] font-semibold text-brand-600 hover:underline dark:text-brand-400">Lihat Foto</a>
                                    @endif
                                    @if(!empty($l->lampiran))
                                        <a href="{{ asset('uploads/absensi/' . $l->lampiran) }}" target="_blank" class="text-[11px] font-semibold text-brand-600 hover:underline dark:text-brand-400">Lihat Lampiran</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-10 text-center text-sm text-gray-400">
                                Belum ada catatan kehadiran pada {{ $bulanOpts[$activeBulan] ?? $activeBulan }} {{ $activeTahun }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 px-5 py-3.5 dark:border-gray-800">
            <div class="text-xs text-gray-500 dark:text-gray-400">
                @if($logs->total() > 0)
                    Menampilkan <span class="font-semibold text-gray-700 dark:text-gray-200">{{ $logs->firstItem() }}</span>–<span class="font-semibold text-gray-700 dark:text-gray-200">{{ $logs->lastItem() }}</span> dari <span class="font-semibold text-gray-700 dark:text-gray-200">{{ $logs->total() }}</span> catatan kehadiran
                @else
                    Menampilkan 0 catatan kehadiran
                @endif
            </div>
            <div>
                {{ $logs->links() }}
            </div>
        </div>
    </div>
</div>

{{-- Modal Lapor Ketidakhadiran Siswa (Izin / Sakit) --}}
<div x-data="{ open: false }"
     x-on:open-izin-modal.window="open = true"
     @keydown.escape.window="open = false"
     x-show="open"
     x-cloak
     class="fixed inset-0 z-99999 flex items-center justify-center bg-black/55 p-4 backdrop-blur-xs">
    <div @click.outside="open = false" class="w-full max-w-lg rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900 overflow-hidden">
        <div class="flex items-center justify-between bg-gray-800 px-5 py-4 text-white">
            <h5 class="text-sm font-bold flex items-center gap-2">
                <x-svg.file class="size-4" />
                <span>Lapor Ketidakhadiran (Izin / Sakit)</span>
            </h5>
            <button type="button" @click="open = false" class="text-white/75 hover:text-white cursor-pointer">
                <x-svg.x class="size-5" />
            </button>
        </div>

        <form action="{{ route('siswa.absensi.submit') }}" method="POST" enctype="multipart/form-data" class="p-5 space-y-4">
            @csrf
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Jenis Ketidakhadiran</label>
                <select name="manual_status" required class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    <option value="">-- Pilih Jenis --</option>
                    <option value="Izin">Izin</option>
                    <option value="Sakit">Sakit</option>
                </select>
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Alasan / Keterangan</label>
                <textarea name="keterangan" rows="3" required placeholder="Contoh: Sakit demam / Urusan keluarga"
                          class="w-full rounded-xl border border-gray-300 bg-white p-3 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Lampiran Surat Izin / Dokter (Foto atau PDF)</label>
                <input type="file" name="lampiran" accept="image/*,application/pdf"
                       class="block w-full rounded-xl border border-gray-300 px-3 py-2 text-xs text-gray-700 file:me-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-brand-600 dark:border-gray-700 dark:text-gray-300">
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                <button type="button" @click="open = false" class="rounded-xl border border-gray-300 px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="rounded-xl bg-brand-600 px-5 py-2 text-xs font-bold text-white hover:bg-brand-700 cursor-pointer">
                    Kirim Laporan
                </button>
            </div>
        </form>
    </div>
</div>

<x-main.absensi.face-verify-script :faceConfig="$faceConfig ?? null" />
<script>
(function () {
    const SCHOOL_LAT = {{ (float) ($settings->latitude ?? -9.8925) }};
    const SCHOOL_LNG = {{ (float) ($settings->longitude ?? 124.2171) }};
    const MAX_RADIUS = {{ (int) ($settings->radius ?? 100) }};
    const ALLOW_OUTSIDE = {{ empty($strictSchoolOnly) && (int) ($settings->allow_outside_siswa ?? 0) === 1 ? 'true' : 'false' }};
    const SUBMIT_URL = @json(route('siswa.absensi.submit'));
    const CSRF_TOKEN = @json(csrf_token());

    let userLat = 0;
    let userLng = 0;
    let userDistance = 0;
    let cameraReady = false;

    const video = document.getElementById('video');
    const canvas = document.getElementById('canvas');
    const camLoading = document.getElementById('camera-loading');
    const gpsBadge = document.getElementById('gps-status');
    const distInfo = document.getElementById('distance-info');
    const accInfo = document.getElementById('accuracy-info');
    const errBox = document.getElementById('status-error');
    const okBox = document.getElementById('status-success');
    const clockEl = document.getElementById('live-clock');

    setInterval(() => {
        if (!clockEl) return;
        clockEl.textContent = new Date().toTimeString().slice(0, 8);
    }, 1000);

    function showError(msg) {
        if (okBox) okBox.classList.add('hidden');
        if (errBox) { errBox.textContent = msg; errBox.classList.remove('hidden'); }
    }
    function showSuccess(msg) {
        if (errBox) errBox.classList.add('hidden');
        if (okBox) { okBox.textContent = msg; okBox.classList.remove('hidden'); }
    }

    function haversine(lat1, lon1, lat2, lon2) {
        const R = 6371000;
        const toRad = d => (d * Math.PI) / 180;
        const dLat = toRad(lat2 - lat1);
        const dLon = toRad(lon2 - lon1);
        const a = Math.sin(dLat / 2) ** 2 + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) ** 2;
        return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }

    if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia && video) {
        navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } }, audio: false })
            .then(stream => {
                video.srcObject = stream;
                video.onloadedmetadata = () => {
                    cameraReady = true;
                    if (camLoading) camLoading.classList.add('hidden');
                };
            })
            .catch(() => {
                if (camLoading) {
                    camLoading.innerHTML = '<p class="text-xs font-semibold text-amber-300">Kamera tidak tersedia / belum diizinkan.</p><p class="text-[11px] text-gray-300 mt-1">Anda tetap dapat mengirim presensi GPS atau laporan ketidakhadiran.</p>';
                }
            });
    } else if (camLoading) {
        camLoading.innerHTML = '<p class="text-xs font-semibold text-amber-300">Browser tidak mendukung akses kamera langsung.</p>';
    }

    if (navigator.geolocation) {
        navigator.geolocation.watchPosition(
            pos => {
                userLat = pos.coords.latitude;
                userLng = pos.coords.longitude;
                userDistance = haversine(userLat, userLng, SCHOOL_LAT, SCHOOL_LNG);
                const roundedDist = Math.round(userDistance);
                const acc = Math.round(pos.coords.accuracy || 0);
                if (accInfo) accInfo.textContent = 'Akurasi: ±' + acc + ' m';

                const inRadius = ALLOW_OUTSIDE || userDistance <= MAX_RADIUS;
                if (gpsBadge) {
                    gpsBadge.textContent = inRadius ? 'GPS Siap' : 'Di Luar Radius';
                    gpsBadge.className = 'inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-bold ' + (inRadius ? 'bg-emerald-400 text-gray-900' : 'bg-rose-500 text-white');
                }
                if (distInfo) {
                    distInfo.textContent = 'Jarak: ' + roundedDist + ' m (Batas ' + MAX_RADIUS + ' m)';
                    distInfo.className = 'text-xs font-bold ' + (inRadius ? 'text-emerald-300' : 'text-rose-300');
                }
            },
            () => {
                if (gpsBadge) gpsBadge.textContent = 'GPS Nonaktif';
                if (distInfo) distInfo.textContent = 'Izin lokasi belum aktif';
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 5000 }
        );
    }

    window.takeSnapshot = async function (type, forceStatus = '', customKeterangan = '') {
        if (!ALLOW_OUTSIDE) {
            if (!userLat || !userLng) {
                showError('Lokasi GPS perangkat belum aktif/terbaca. Aktifkan GPS dan pastikan Anda berada di area sekolah.');
                return;
            }
            if (MAX_RADIUS > 0 && userDistance > MAX_RADIUS) {
                showError('Anda berada di luar lokasi sekolah (' + Math.round(userDistance) + ' m dari batas ' + MAX_RADIUS + ' m). Absensi wajib dilakukan di lokasi sekolah.');
                return;
            }
        }

        let keterangan = (customKeterangan || '').trim();
        if (forceStatus === 'Izin Terlambat' && !keterangan) {
            window.dispatchEvent(new CustomEvent('open-izin-terlambat-modal'));
            return;
        }

        // Face Recognition + Liveness verification check (when enabled)
        let facePayload = { ok: true, required: false };
        if (typeof window.__getFaceVerificationPayload === 'function') {
            facePayload = window.__getFaceVerificationPayload();
            if (!facePayload.ok) {
                showError(facePayload.message || 'Verifikasi wajah belum terpenuhi.');
                return;
            }
        }

        let fotoData = '';
        if (cameraReady && video && canvas && video.videoWidth > 0) {
            const w = Math.min(640, video.videoWidth);
            const h = Math.round((video.videoHeight / video.videoWidth) * w);
            canvas.width = w;
            canvas.height = h;
            const ctx = canvas.getContext('2d');
            ctx.translate(w, 0);
            ctx.scale(-1, 1);
            ctx.drawImage(video, 0, 0, w, h);
            fotoData = canvas.toDataURL('image/jpeg', 0.72);
        }

        const fd = new FormData();
        fd.append('_token', CSRF_TOKEN);
        fd.append('type', type);
        fd.append('jenis', type);
        fd.append('latitude', userLat ? userLat.toFixed(6) : '0');
        fd.append('longitude', userLng ? userLng.toFixed(6) : '0');
        fd.append('jarak', Math.round(userDistance));
        if (forceStatus) fd.append('force_status', forceStatus);
        if (keterangan) fd.append('keterangan', keterangan);
        if (fotoData) fd.append('foto', fotoData);
        if (facePayload && facePayload.required && facePayload.descriptor) {
            fd.append('live_descriptor', JSON.stringify(facePayload.descriptor));
            fd.append('face_distance', String(facePayload.distance ?? ''));
            fd.append('liveness_verified', String(facePayload.livenessPassed ?? 0));
        }

        try {
            const res = await fetch(SUBMIT_URL, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                body: fd
            });
            const data = await res.json();
            if (data.status || data.success) {
                showSuccess(data.message || 'Presensi berhasil dicatat!');
                setTimeout(() => location.reload(), 900);
            } else {
                showError(data.message || 'Gagal mencatat presensi.');
            }
        } catch (e) {
            showError('Terjadi kesalahan koneksi saat mengirim presensi.');
        }
    };
})();
</script>
@endsection
