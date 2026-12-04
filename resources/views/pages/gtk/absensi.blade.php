@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Presensi mandiri GTK dengan verifikasi kamera, koordinat GPS geofencing, dan pelaporan ketidakhadiran ({{ formatTanggalIndonesia() }}).
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if(!empty($gtk) && empty($gtk->face_descriptor))
                <a href="{{ route('gtk.wajah_mandiri') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-3.5 py-2 text-xs font-semibold text-white hover:bg-brand-600 shadow-theme-xs transition">
                    <x-svg.camera class="size-4" />
                    <span>Daftar Wajah Mandiri (1&times;)</span>
                </a>
            @endif
            <a href="{{ route('gtk.absensi.rekap') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:border-brand-500 hover:text-brand-600 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-200 transition">
                <x-svg.calendar class="size-4" />
                <span>Rekap Absensi Saya</span>
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">{{ session('error') }}</div>
    @endif

    {{-- 1. Alert Peringatan & 4 Summary Cards --}}
    <x-main.gtk.absensi-summary-cards :summary="$summary ?? []" :dinasLuar="$dinasLuar ?? null" :todayLogs="$todayLogs" />

    {{-- 2. Main 2-Column Layout: Left (Camera + Controls) & Right (History + Location + Monthly Stats) --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 items-start">
        <div class="lg:col-span-7">
            <x-main.gtk.absensi-camera-card :gtk="$gtk ?? null" :settings="$settings ?? null" :todayLogs="$todayLogs" :dinasLuar="$dinasLuar ?? null" :faceConfig="$faceConfig ?? null" :strictSchoolOnly="$strictSchoolOnly ?? true" />
        </div>
        <div class="lg:col-span-5">
            <x-main.gtk.absensi-history-stats :todayLogs="$todayLogs" :settings="$settings ?? null" :stats="$stats ?? []" />
        </div>
    </div>
</div>

{{-- 3. Modal Lapor Ketidakhadiran & Modal Izin Terlambat --}}
<x-main.gtk.absensi-izin-modal :submitUrl="route('gtk.absensi.submit')" />
<x-main.gtk.absensi-izin-terlambat-modal />
<x-main.absensi.face-verify-script :faceConfig="$faceConfig ?? null" />

<script>
(function () {
    const SCHOOL_LAT = {{ (float) ($settings->latitude ?? -9.8925) }};
    const SCHOOL_LNG = {{ (float) ($settings->longitude ?? 124.2171) }};
    const MAX_RADIUS = {{ (int) ($settings->radius ?? 100) }};
    const ALLOW_OUTSIDE = {{ empty($strictSchoolOnly) && (int) ($gtk->allow_outside_attendance ?? 0) === 1 ? 'true' : 'false' }};
    const SUBMIT_URL = @json(route('gtk.absensi.submit'));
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

    // Live clock
    setInterval(() => {
        if (!clockEl) return;
        const now = new Date();
        clockEl.textContent = now.toTimeString().slice(0, 8);
    }, 1000);

    function showError(msg) {
        if (okBox) okBox.classList.add('hidden');
        if (errBox) { errBox.textContent = msg; errBox.classList.remove('hidden'); }
    }
    function showSuccess(msg) {
        if (errBox) errBox.classList.add('hidden');
        if (okBox) { okBox.textContent = msg; okBox.classList.remove('hidden'); }
    }

    // Haversine distance (meters)
    function haversine(lat1, lon1, lat2, lon2) {
        const R = 6371000;
        const toRad = d => (d * Math.PI) / 180;
        const dLat = toRad(lat2 - lat1);
        const dLon = toRad(lon2 - lon1);
        const a = Math.sin(dLat / 2) ** 2 + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) ** 2;
        return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }

    // Start webcam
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

    // Watch GPS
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

    // Global snapshot & submit handler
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
