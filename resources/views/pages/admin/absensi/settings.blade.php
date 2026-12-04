@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<div class="space-y-6">
    <!-- Page Header & Breadcrumb -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">
                {{ $title }}
            </h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Konfigurasi koordinat & radius GPS, izin bebas radius, jam kerja (termasuk Jumat), notifikasi WhatsApp Fonnte, dan Dinas Luar GTK.
            </p>
        </div>
    </div>

    <!-- Alert Notifications -->
    @if(session('success'))
        <div class="flex items-center justify-between rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300" role="alert">
            <div class="flex items-center gap-3">
                <span class="flex size-8 items-center justify-center rounded-lg bg-success-500 text-white shrink-0">
                    <x-svg.check class="size-4" />
                </span>
                <span class="font-medium">{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-success-600 hover:text-success-800 dark:text-success-400 cursor-pointer">
                <x-svg.x class="size-5" />
            </button>
        </div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">{{ session('error') }}</div>
    @endif

    <!-- Main 2-Column Layout: Left (8 cols) Form + Right (4 cols) Satellite Map & Guide -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left Column: Settings Form -->
        <div class="lg:col-span-8 rounded-2xl border border-gray-200 bg-white p-5 sm:p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <form action="{{ route('admin.absensi.settings.update') }}" method="POST" class="space-y-6">
                @csrf

                <!-- 1. Koordinat, Google Maps Parser & Radius -->
                <x-main.absensi.location-radius-card :settings="$settings" />

                <!-- 2. Tab Izin Absensi Luar Lokasi (Bebas Radius) -->
                <x-main.absensi.outside-permission-tabs :gtkList="$gtkList" :settings="$settings" :waReminders="$waReminders ?? []" />

                <!-- 3. Konfigurasi & 3 Simulator WhatsApp (Fonnte) -->
                <x-main.absensi.fonnte-wa-card :settings="$settings" :gtkList="$gtkList" :siswaList="$siswaList" :waLastGroupStatus="$waLastGroupStatus ?? null" />

                <hr class="border-gray-100 dark:border-gray-800" />

                <!-- 3b. Pengingat Otomatis WhatsApp (Fonnte Scheduler) -->
                <x-main.absensi.wa-reminder-card :waReminders="$waReminders ?? []" />

                <hr class="border-gray-100 dark:border-gray-800" />

                <!-- 4. Pengaturan Jam Kerja (Senin-Kamis & Khusus Jumat) -->
                <x-main.absensi.work-hours-card :settings="$settings" />

                <hr class="border-gray-100 dark:border-gray-800" />

                <!-- 5. Pengenalan Wajah (Face Recognition Anti-Titip Absen) -->
                @php
                    $faceEnabled = (int) ($settings->face_recognition_enabled ?? 1) === 1;
                    $livenessEnabled = (int) ($settings->face_liveness_enabled ?? 1) === 1;
                    $faceThreshold = (string) number_format((float) ($settings->face_threshold ?? 0.50), 2, '.', '');
                @endphp
                <div class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-bold text-gray-800 dark:text-white flex items-center gap-2">
                                <x-svg.shield class="size-4 text-brand-500" />
                                <span>Pengenalan Wajah (Face Recognition Anti-Titip Absen)</span>
                            </h3>
                            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                Pencocokan wajah 1:1 diproses langsung di browser HP pengguna + verifikasi vektor di server (cepat untuk 500 user serentak). Pendaftaran wajah dapat dilakukan oleh Admin maupun GTK Wali Kelas.
                            </p>
                        </div>
                        <a href="{{ url('admin/absensi/wajah') }}"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-brand-200 bg-brand-50 px-3.5 py-2 text-xs font-semibold text-brand-700 hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-300 transition">
                            <x-svg.camera class="size-4" />
                            <span>Kelola Pendaftaran Wajah</span>
                        </a>
                    </div>

                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <label class="flex items-start justify-between gap-3 rounded-xl border border-gray-200 bg-gray-50/70 p-3.5 dark:border-gray-700 dark:bg-gray-800/50 cursor-pointer">
                            <div>
                                <span class="block text-xs font-bold text-gray-800 dark:text-white">Wajib Pengenalan Wajah</span>
                                <span class="mt-0.5 block text-[11px] text-gray-500 dark:text-gray-400">Cocokkan wajah live dengan data terdaftar sebelum Absen Masuk/Pulang.</span>
                            </div>
                            <input type="checkbox" name="face_recognition_enabled" value="1" {{ $faceEnabled ? 'checked' : '' }}
                                class="mt-0.5 size-5 rounded border-gray-300 text-brand-500 focus:ring-brand-500" />
                        </label>

                        <label class="flex items-start justify-between gap-3 rounded-xl border border-gray-200 bg-gray-50/70 p-3.5 dark:border-gray-700 dark:bg-gray-800/50 cursor-pointer">
                            <div>
                                <span class="block text-xs font-bold text-gray-800 dark:text-white">Uji Kehidupan (Liveness Anti-Foto)</span>
                                <span class="mt-0.5 block text-[11px] text-gray-500 dark:text-gray-400">Deteksi gerak/kedip alami agar tidak bisa memakai foto cetak atau layar HP lain.</span>
                            </div>
                            <input type="checkbox" name="face_liveness_enabled" value="1" {{ $livenessEnabled ? 'checked' : '' }}
                                class="mt-0.5 size-5 rounded border-gray-300 text-brand-500 focus:ring-brand-500" />
                        </label>
                    </div>

                    <div class="max-w-sm">
                        <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Tingkat Ketelitian Pencocokan Wajah</label>
                        <select name="face_threshold"
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="0.42" {{ $faceThreshold === '0.42' ? 'selected' : '' }}>Ketat (Jarak &le; 0.42 — sangat ketat)</option>
                            <option value="0.50" {{ $faceThreshold === '0.50' ? 'selected' : '' }}>Standar / Rekomendasi (Jarak &le; 0.50)</option>
                            <option value="0.58" {{ $faceThreshold === '0.58' ? 'selected' : '' }}>Longgar (Jarak &le; 0.58 — toleran pencahayaan redup)</option>
                        </select>
                    </div>
                </div>

                <!-- Notifikasi WA Real-Time ke Orang Tua / Wali Siswa & Grup WA Sekolah -->
                @php
                    $waParentEnabled = ($waReminders['wa_parent_notify_enabled'] ?? '0') === '1';
                    $waParentEvents = $waReminders['wa_parent_notify_events'] ?? 'all';
                    $waBirthdayEnabled = ($waReminders['wa_birthday_gtk_enabled'] ?? '1') === '1';
                    $waGroupGtkAbsenEnabled = ($waReminders['wa_group_gtk_absen_enabled'] ?? '1') === '1';
                @endphp
                <div class="space-y-3 pt-4 border-t border-gray-100 dark:border-gray-800">
                    <div>
                        <h3 class="text-sm font-bold text-gray-800 dark:text-white">Notifikasi WA Otomatis Grup Sekolah &amp; Orang Tua</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Kirim otomatis via Fonnte ke Grup WA (<code>fonnte_group_target</code>) &amp; nomor Orang Tua (<code>no_wa_ortu</code>).</p>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
                        <label class="flex items-start justify-between gap-3 rounded-xl border border-gray-200 bg-gray-50/70 p-3.5 dark:border-gray-700 dark:bg-gray-800/50 cursor-pointer">
                            <div>
                                <span class="block text-xs font-bold text-gray-800 dark:text-white">Ucapan Ulang Tahun GTK ke Grup WA (07:00)</span>
                                <span class="mt-0.5 block text-[11px] text-gray-500 dark:text-gray-400">Otomatis kirim ucapan ulang tahun ke Grup WA &amp; WA pribadi GTK berdasarkan <code>tanggal_lahir</code>.</span>
                            </div>
                            <input type="checkbox" name="wa_birthday_gtk_enabled" value="1" {{ $waBirthdayEnabled ? 'checked' : '' }}
                                class="mt-0.5 size-5 rounded border-gray-300 text-brand-500 focus:ring-brand-500" />
                        </label>
                        <label class="flex items-start justify-between gap-3 rounded-xl border border-gray-200 bg-gray-50/70 p-3.5 dark:border-gray-700 dark:bg-gray-800/50 cursor-pointer">
                            <div>
                                <span class="block text-xs font-bold text-gray-800 dark:text-white">Laporan Real-Time Absensi GTK ke Grup WA</span>
                                <span class="mt-0.5 block text-[11px] text-gray-500 dark:text-gray-400">Kirim notifikasi ke Grup WA sekolah setiap kali GTK absen Masuk/Pulang/Izin/Sakit.</span>
                            </div>
                            <input type="checkbox" name="wa_group_gtk_absen_enabled" value="1" {{ $waGroupGtkAbsenEnabled ? 'checked' : '' }}
                                class="mt-0.5 size-5 rounded border-gray-300 text-brand-500 focus:ring-brand-500" />
                        </label>
                        <label class="flex items-start justify-between gap-3 rounded-xl border border-gray-200 bg-gray-50/70 p-3.5 dark:border-gray-700 dark:bg-gray-800/50 cursor-pointer">
                            <div>
                                <span class="block text-xs font-bold text-gray-800 dark:text-white">Aktifkan WA Presensi ke Orang Tua</span>
                                <span class="mt-0.5 block text-[11px] text-gray-500 dark:text-gray-400">Otomatis kirim notifikasi real-time begitu siswa absen masuk/pulang/terlambat/izin.</span>
                            </div>
                            <input type="checkbox" name="wa_parent_notify_enabled" value="1" {{ $waParentEnabled ? 'checked' : '' }}
                                class="mt-0.5 size-5 rounded border-gray-300 text-brand-500 focus:ring-brand-500" />
                        </label>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Jenis Kejadian yang Dikirim ke Orang Tua</label>
                            <select name="wa_parent_notify_events"
                                class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                <option value="alert_only" {{ $waParentEvents === 'alert_only' ? 'selected' : '' }}>Hanya Peringatan — Direkomendasikan Anti-Banned (Terlambat, Izin, Sakit, Alpa)</option>
                                <option value="all" {{ $waParentEvents === 'all' ? 'selected' : '' }}>Semua Presensi (Hadir, Terlambat, Pulang, Izin, Sakit, Alpa)</option>
                            </select>
                        </div>
                        @php
                            $waDailyLimit = (int) ($waReminders['wa_daily_limit'] ?? 150);
                            $waSentToday = app(\App\Services\AbsensiService::class)->getTodayWaSentCount();
                        @endphp
                        <div class="md:col-span-2 rounded-xl border border-success-200/80 bg-success-50/50 p-4 dark:border-success-500/20 dark:bg-success-500/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-xs font-bold text-gray-800 dark:text-white">Pelindung Anti-Banned Fonnte Aktif</span>
                                    <span class="rounded-full bg-white px-2.5 py-0.5 text-[10px] font-bold text-success-700 border border-success-200 dark:bg-gray-900 dark:text-success-400 dark:border-success-500/30">
                                        Terkirim Hari Ini: {{ $waSentToday }} / {{ $waDailyLimit }} pesan
                                    </span>
                                </div>
                                <p class="mt-1 text-[11px] text-gray-600 dark:text-gray-300">
                                    Otomatis memakai indikator <code>typing</code>, jeda acak 4–9 detik saat kirim massal, variasi sapaan, validasi nomor HP (<code>628xx</code>), dan batas aman harian untuk pesan pribadi.
                                </p>
                            </div>
                            <div class="w-full sm:w-44 shrink-0">
                                <label class="block text-[11px] font-semibold text-gray-700 dark:text-gray-300 mb-1">Batas Aman / Hari</label>
                                <input type="number" name="wa_daily_limit" min="20" max="1000" value="{{ $waDailyLimit }}"
                                    class="h-9 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs font-bold text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Save Button -->
                <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex justify-end">
                    <button type="submit" class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl text-xs sm:text-sm font-semibold bg-brand-500 text-white shadow-theme-xs hover:bg-brand-600 transition cursor-pointer">
                        <x-svg.check class="size-4" />
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Right Column: Interactive Satellite Map & Accuracy Guide -->
        <div class="lg:col-span-4">
            <x-main.absensi.satellite-map-preview :settings="$settings" />
        </div>
    </div>

    <!-- Bottom Row: Manajemen Dinas Luar GTK -->
    <x-main.absensi.dinas-luar-card :dinasLuarList="$dinasLuarList" :gtkList="$gtkList" />
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const latInput = document.getElementById('input-lat');
    const lngInput = document.getElementById('input-lng');
    const radiusInput = document.getElementById('input-radius');
    const mapsPaste = document.getElementById('google-maps-paste');
    const btnParse = document.getElementById('btn-parse-maps');
    const parseFeedback = document.getElementById('maps-parse-feedback');

    let currentLat = parseFloat(latInput?.value) || -9.8925;
    let currentLng = parseFloat(lngInput?.value) || 124.2171;
    let currentRadius = parseInt(radiusInput?.value) || 100;

    function showFeedback(el, ok, msg) {
        if (!el) return;
        el.textContent = msg;
        el.className = 'mt-2 rounded-xl px-3.5 py-2 text-xs font-semibold ' + (ok
            ? 'bg-success-50 text-success-700 border border-success-200'
            : 'bg-error-50 text-error-700 border border-error-200');
        el.classList.remove('hidden');
    }

    // --- Leaflet Satellite & Street Map ---
    const streetLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap'
    });
    const satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        attribution: 'Tiles &copy; Esri'
    });

    const map = L.map('map', {
        center: [currentLat, currentLng],
        zoom: 17,
        layers: [satelliteLayer]
    });
    L.control.layers({ 'Satelit': satelliteLayer, 'Jalan': streetLayer }).addTo(map);

    let marker = L.marker([currentLat, currentLng], { draggable: true }).addTo(map);
    let circle = L.circle([currentLat, currentLng], {
        color: '#12b76a',
        fillColor: '#12b76a',
        fillOpacity: 0.2,
        radius: currentRadius
    }).addTo(map);

    let mapLarge = null, markerLarge = null, circleLarge = null;

    function updateInputs(lat, lng) {
        if (latInput) latInput.value = Number(lat).toFixed(6);
        if (lngInput) lngInput.value = Number(lng).toFixed(6);
        currentLat = Number(lat);
        currentLng = Number(lng);
    }

    function syncLayers(lat, lng) {
        marker.setLatLng([lat, lng]);
        circle.setLatLng([lat, lng]);
        map.panTo([lat, lng]);
        if (mapLarge) {
            markerLarge.setLatLng([lat, lng]);
            circleLarge.setLatLng([lat, lng]);
            mapLarge.panTo([lat, lng]);
        }
    }

    marker.on('dragend', function (e) {
        const pos = e.target.getLatLng();
        updateInputs(pos.lat, pos.lng);
        syncLayers(pos.lat, pos.lng);
    });

    map.on('click', function (e) {
        updateInputs(e.latlng.lat, e.latlng.lng);
        syncLayers(e.latlng.lat, e.latlng.lng);
    });

    [latInput, lngInput].forEach(inp => {
        if (!inp) return;
        inp.addEventListener('change', function () {
            const nLat = parseFloat(latInput.value);
            const nLng = parseFloat(lngInput.value);
            if (!isNaN(nLat) && !isNaN(nLng)) {
                currentLat = nLat;
                currentLng = nLng;
                syncLayers(currentLat, currentLng);
            }
        });
    });

    if (radiusInput) {
        radiusInput.addEventListener('input', function () {
            currentRadius = parseInt(this.value) || 0;
            circle.setRadius(currentRadius);
            if (circleLarge) circleLarge.setRadius(currentRadius);
        });
    }

    // --- Large Fullscreen Map ---
    window.addEventListener('open-large-map', function () {
        setTimeout(() => {
            if (!mapLarge) {
                mapLarge = L.map('map-large', {
                    center: [currentLat, currentLng],
                    zoom: 18,
                    layers: [L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                        attribution: 'Tiles &copy; Esri'
                    })]
                });
                markerLarge = L.marker([currentLat, currentLng], { draggable: true }).addTo(mapLarge);
                circleLarge = L.circle([currentLat, currentLng], {
                    color: '#12b76a',
                    fillColor: '#12b76a',
                    fillOpacity: 0.2,
                    radius: currentRadius
                }).addTo(mapLarge);

                markerLarge.on('dragend', function (e) {
                    const pos = e.target.getLatLng();
                    updateInputs(pos.lat, pos.lng);
                    syncLayers(pos.lat, pos.lng);
                });
                mapLarge.on('click', function (e) {
                    updateInputs(e.latlng.lat, e.latlng.lng);
                    syncLayers(e.latlng.lat, e.latlng.lng);
                });
            } else {
                mapLarge.setView([currentLat, currentLng], 18);
                markerLarge.setLatLng([currentLat, currentLng]);
                circleLarge.setLatLng([currentLat, currentLng]);
                mapLarge.invalidateSize();
            }
        }, 120);
    });

    // --- Google Maps Iframe / URL Coordinate Parser ---
    if (btnParse) {
        btnParse.addEventListener('click', function () {
            const raw = (mapsPaste?.value || '').trim();
            if (!raw) {
                showFeedback(parseFeedback, false, 'Tempel kode <iframe> atau URL Google Maps terlebih dahulu.');
                return;
            }
            // Match !2d[lng]!3d[lat] or @lat,lng or q=lat,lng
            const embedMatch = raw.match(/!2d([-+]?\d+\.\d+)!3d([-+]?\d+\.\d+)/);
            const atMatch = raw.match(/@([-+]?\d+\.\d+),([-+]?\d+\.\d+)/);
            const qMatch = raw.match(/[?&](?:q|ll)=([-+]?\d+\.\d+),([-+]?\d+\.\d+)/);

            let newLat = null, newLng = null;
            if (embedMatch) {
                newLng = parseFloat(embedMatch[1]);
                newLat = parseFloat(embedMatch[2]);
            } else if (atMatch) {
                newLat = parseFloat(atMatch[1]);
                newLng = parseFloat(atMatch[2]);
            } else if (qMatch) {
                newLat = parseFloat(qMatch[1]);
                newLng = parseFloat(qMatch[2]);
            }

            if (newLat !== null && newLng !== null && !isNaN(newLat) && !isNaN(newLng)) {
                updateInputs(newLat, newLng);
                syncLayers(newLat, newLng);
                mapsPaste.value = '';
                showFeedback(parseFeedback, true, `Berhasil mengimpor koordinat: ${newLat.toFixed(6)}, ${newLng.toFixed(6)}`);
            } else {
                showFeedback(parseFeedback, false, 'Format Iframe atau URL tidak dikenali. Gunakan menu Share -> Embed a map dari Google Maps.');
            }
        });
    }

    // --- WhatsApp Simulators ---
    const waAlert = document.getElementById('wa-sim-alert');
    const btnTestWa = document.getElementById('btn-test-wa');
    const btnTestGroupWa = document.getElementById('btn-test-group-wa');
    const btnTestSchedule = document.getElementById('btn-test-schedule');
    const btnTestSiswaHadir = document.getElementById('btn-test-siswa-hadir');
    const btnTestSiswaAlpha = document.getElementById('btn-test-siswa-alpha');

    if (btnTestGroupWa) {
        btnTestGroupWa.addEventListener('click', function () {
            const groupId = (document.getElementById('input-fonnte-group')?.value || '').trim();
            const token = (document.getElementById('input-fonnte-token')?.value || '').trim();
            if (!groupId) {
                showFeedback(waAlert, false, 'Isi ID Grup WA Sekolah (contoh: 120363426375358896@g.us) terlebih dahulu.');
                return;
            }
            btnTestGroupWa.disabled = true;
            fetch('{{ route('admin.absensi.settings.test_wa') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    phone: groupId,
                    token: token,
                    message: '*[TES GRUP WA SEKOLAH]*\nLaporan Real-Time Absensi GTK ke Grup WA siap berjalan!'
                })
            })
            .then(r => r.json())
            .then(d => showFeedback(waAlert, !!d.status, (d.status ? 'Berhasil dikirim ke Grup ' + (d.target || groupId) + ': ' : 'Gagal: ') + (d.detail || d.message || 'Selesai')))
            .catch(() => showFeedback(waAlert, false, 'Terjadi kesalahan jaringan saat menghubungi Fonnte.'))
            .finally(() => { btnTestGroupWa.disabled = false; });
        });
    }

    if (btnTestWa) {
        btnTestWa.addEventListener('click', function () {
            const phone = document.getElementById('test_wa_number')?.value.trim();
            const token = document.getElementById('input-fonnte-token')?.value.trim();
            if (!phone) {
                showFeedback(waAlert, false, 'Masukkan nomor WhatsApp tujuan terlebih dahulu.');
                return;
            }
            btnTestWa.disabled = true;
            fetch('{{ route('admin.absensi.settings.test_wa') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    phone: phone,
                    token: token,
                    message: 'Halo! Ini adalah pesan uji coba notifikasi absensi dari Website Sekolah.'
                })
            })
            .then(r => r.json())
            .then(d => showFeedback(waAlert, !!d.status, d.detail || d.message || 'Selesai'))
            .catch(() => showFeedback(waAlert, false, 'Terjadi kesalahan jaringan saat menghubungi server.'))
            .finally(() => { btnTestWa.disabled = false; });
        });
    }

    if (btnTestSchedule) {
        btnTestSchedule.addEventListener('click', function () {
            const gtkId = document.getElementById('test_schedule_gtk')?.value;
            if (!gtkId) {
                showFeedback(waAlert, false, 'Pilih Guru (GTK) terlebih dahulu.');
                return;
            }
            btnTestSchedule.disabled = true;
            fetch('{{ url('admin/absensi/test_schedule_wa') }}?gtk_id=' + encodeURIComponent(gtkId), {
                headers: { 'Accept': 'application/json' }
            })
            .then(r => r.json())
            .then(d => showFeedback(waAlert, !!d.status, d.message || d.detail || 'Selesai'))
            .catch(() => showFeedback(waAlert, false, 'Terjadi kesalahan sistem.'))
            .finally(() => { btnTestSchedule.disabled = false; });
        });
    }

    function sendSiswaSim(type) {
        const siswaId = document.getElementById('test_siswa_select')?.value;
        if (!siswaId) {
            showFeedback(waAlert, false, 'Pilih Siswa terlebih dahulu.');
            return;
        }
        fetch('{{ url('admin/absensi/test_notification_siswa') }}?siswa_id=' + encodeURIComponent(siswaId) + '&type=' + encodeURIComponent(type), {
            headers: { 'Accept': 'application/json' }
        })
        .then(r => r.json())
        .then(d => showFeedback(waAlert, !!d.status, d.message || d.detail || 'Selesai'))
        .catch(() => showFeedback(waAlert, false, 'Terjadi kesalahan sistem.'));
    }

    if (btnTestSiswaHadir) btnTestSiswaHadir.addEventListener('click', () => sendSiswaSim('hadir'));
    if (btnTestSiswaAlpha) btnTestSiswaAlpha.addEventListener('click', () => sendSiswaSim('alpha'));
});
</script>
@endsection
