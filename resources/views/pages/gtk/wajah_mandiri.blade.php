@extends('layouts.app')

@section('content')
@php
    $avatar = person_avatar($gtk->foto ?? null, $gtk->jk ?? null, 'gtk');
@endphp
<div class="mx-auto max-w-3xl space-y-6" x-data="window.__gtkSelfFaceEnroll()">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Pendaftaran biometrik wajah 1× untuk Absensi Mandiri GTK. Setelah tersimpan, data otomatis terkunci demi keamanan.
            </p>
        </div>
        <a href="{{ route('gtk.absensi') }}" class="inline-flex min-h-10 items-center rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
            &larr; Kembali ke Absensi
        </a>
    </div>

    <div class="rounded-2xl border border-gray-200 bg-white p-5 sm:p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="flex flex-wrap items-center justify-between gap-4 pb-5 border-b border-gray-100 dark:border-gray-800">
            <div class="flex items-center gap-3.5">
                <img src="{{ $avatar }}" alt="{{ $gtk->nama }}" class="size-14 rounded-full object-cover object-top ring-2 ring-brand-100 dark:ring-brand-500/30">
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">{{ $gtk->nama }}</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $gtk->nip ?: ($gtk->nuptk ?: 'GTK Aktif') }}</p>
                </div>
            </div>
            @if($isEnrolled)
                <span class="inline-flex items-center gap-1.5 rounded-full bg-success-50 px-3 py-1.5 text-xs font-bold text-success-700 dark:bg-success-500/15 dark:text-success-400">
                    <x-svg.check-circle class="size-4" />
                    <span>Terdaftar &amp; Terkunci</span>
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 rounded-full bg-warning-50 px-3 py-1.5 text-xs font-bold text-warning-700 dark:bg-warning-500/15 dark:text-warning-300">
                    <span>Belum Terdaftar</span>
                </span>
            @endif
        </div>

        @if($isEnrolled)
            <div class="mt-5 rounded-2xl border border-success-200 bg-success-50/70 p-5 dark:border-success-500/30 dark:bg-success-500/10 space-y-2">
                <h4 class="text-sm font-bold text-success-800 dark:text-success-300">Data Wajah Anda Sudah Terkunci &amp; Aktif</h4>
                <p class="text-xs text-success-700 dark:text-success-300/90 leading-relaxed">
                    Terdaftar pada <strong>{{ !empty($gtk->face_enrolled_at) ? format_tanggal_indo($gtk->face_enrolled_at, true) : '-' }}</strong>
                    oleh <strong>{{ $gtk->face_enrolled_by ?: 'Sistem' }}</strong>.
                    Untuk menjaga integritas presensi, pendaftaran mandiri hanya berlaku satu kali. Jika Anda perlu memperbarui wajah, silakan hubungi <strong>Administrator</strong> untuk mereset data wajah Anda.
                </p>
                <div class="pt-2">
                    <a href="{{ route('gtk.absensi') }}" class="inline-flex min-h-10 items-center gap-2 rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 transition">
                        Lanjut ke Halaman Absensi &rarr;
                    </a>
                </div>
            </div>
        @else
            <div class="mt-5 space-y-4">
                <div :class="statusType === 'error' ? 'border-error-200 bg-error-50 text-error-700 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-300' : (statusType === 'success' ? 'border-success-200 bg-success-50 text-success-700 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-300' : 'border-brand-200 bg-brand-50/60 text-brand-700 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-300')"
                     class="rounded-xl border px-4 py-3 text-xs font-medium" x-text="statusMsg"></div>

                <!-- Mode Switch -->
                <div class="flex flex-wrap gap-2">
                    <button type="button" @click="switchMode('camera')" :class="mode === 'camera' ? 'bg-brand-500 text-white' : 'border border-gray-200 bg-white text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300'" class="min-h-10 rounded-xl px-4 py-2 text-xs font-semibold transition cursor-pointer">Kamera Langsung (Disarankan)</button>
                    <button type="button" @click="switchMode('upload')" :class="mode === 'upload' ? 'bg-brand-500 text-white' : 'border border-gray-200 bg-white text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300'" class="min-h-10 rounded-xl px-4 py-2 text-xs font-semibold transition cursor-pointer">Upload Foto Jelas</button>
                </div>

                <!-- Camera Mode -->
                <div x-show="mode === 'camera'" class="space-y-3">
                    <div class="relative mx-auto aspect-video w-full max-w-md overflow-hidden rounded-2xl bg-gray-950">
                        <video x-ref="video" autoplay playsinline muted class="h-full w-full object-cover -scale-x-100"></video>
                        <div class="pointer-events-none absolute inset-0 flex items-center justify-center">
                            <div class="h-48 w-36 rounded-full border-2 border-dashed border-white/70"></div>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center justify-center gap-2">
                        <button type="button" @click="startCamera()" :disabled="busy" class="min-h-11 rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 cursor-pointer">Aktifkan Kamera</button>
                        <button type="button" @click="captureCamera()" :disabled="busy || !cameraReady || !modelsReady" class="min-h-11 rounded-xl bg-brand-500 px-5 py-2 text-xs font-semibold text-white hover:bg-brand-600 disabled:opacity-50 transition cursor-pointer">
                            <span x-text="busy ? 'Memindai...' : 'Pindai & Kunci Wajah Saya'"></span>
                        </button>
                    </div>
                </div>

                <!-- Upload Mode -->
                <div x-show="mode === 'upload'" class="space-y-3 rounded-2xl border border-dashed border-gray-300 p-5 text-center dark:border-gray-700">
                    <p class="text-xs text-gray-600 dark:text-gray-400">Pilih foto wajah menghadap lurus ke depan dengan cahaya terang (tanpa masker/kacamata hitam).</p>
                    <input type="file" accept="image/jpeg,image/png,image/webp" @change="captureFromFile($event)" :disabled="busy || !modelsReady" class="mx-auto block text-xs text-gray-600 dark:text-gray-300">
                </div>
            </div>
        @endif
    </div>
</div>

@if(!$isEnrolled)
<script>
window.__gtkSelfFaceEnroll = function () {
    const SAVE_URL = @js(route('gtk.wajah_mandiri.save'));
    const SCRIPT_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.14/dist/face-api.js';
    const MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.14/model';

    return {
        mode: 'camera',
        modelsReady: false,
        cameraReady: false,
        busy: true,
        stream: null,
        statusMsg: 'Memuat model AI pengenalan wajah...',
        statusType: 'info',

        async init() {
            try {
                await this.loadModels();
                this.modelsReady = true;
                this.busy = false;
                this.statusMsg = 'Model AI siap. Posisikan wajah di tengah bingkai lalu klik "Pindai & Kunci Wajah Saya".';
                await this.startCamera();
            } catch (e) {
                this.busy = false;
                this.statusType = 'error';
                this.statusMsg = e.message || 'Gagal memuat model AI wajah.';
            }
        },

        loadModels() {
            return new Promise((resolve, reject) => {
                const boot = async () => {
                    try {
                        await Promise.all([
                            window.faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
                            window.faceapi.nets.faceLandmark68TinyNet.loadFromUri(MODEL_URL),
                            window.faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL),
                        ]);
                        resolve();
                    } catch (err) { reject(err); }
                };
                if (window.faceapi && window.faceapi.nets) return boot();
                const s = document.createElement('script');
                s.src = SCRIPT_URL;
                s.async = true;
                s.onload = boot;
                s.onerror = () => reject(new Error('Gagal memuat pustaka face-api.js. Pastikan koneksi internet aktif.'));
                document.head.appendChild(s);
            });
        },

        async startCamera() {
            this.stopCamera();
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                this.statusType = 'error';
                this.statusMsg = 'Kamera tidak tersedia di perangkat/browser ini. Gunakan tab Upload Foto.';
                return;
            }
            try {
                this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } }, audio: false });
                const v = this.$refs.video;
                if (v) {
                    const markReady = async () => {
                        try { await v.play(); } catch (_) {}
                        this.cameraReady = true;
                    };
                    v.onloadedmetadata = markReady;
                    v.srcObject = this.stream;
                    if (v.readyState >= 2) {
                        await markReady();
                    } else {
                        try { await v.play(); } catch (_) {}
                    }
                }
            } catch (err) {
                this.statusType = 'error';
                this.statusMsg = 'Izin kamera ditolak atau kamera sibuk. Izinkan akses kamera atau gunakan tab Upload Foto.';
            }
        },

        stopCamera() {
            if (this.stream) {
                this.stream.getTracks().forEach(t => t.stop());
                this.stream = null;
            }
            this.cameraReady = false;
        },

        switchMode(m) {
            this.mode = m;
            if (m === 'camera') this.startCamera();
            else this.stopCamera();
        },

        async captureCamera() {
            if (!this.$refs.video || !this.cameraReady || !this.modelsReady) return;
            this.busy = true;
            this.statusType = 'info';
            const opts = new window.faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.5 });
            const samples = [];
            try {
                for (let i = 1; i <= 6 && samples.length < 3; i++) {
                    this.statusMsg = 'Memindai sampel wajah ' + (samples.length + 1) + ' dari 3...';
                    const det = await window.faceapi.detectSingleFace(this.$refs.video, opts).withFaceLandmarks(true).withFaceDescriptor();
                    if (det && det.descriptor) samples.push(Array.from(det.descriptor));
                    await new Promise(r => setTimeout(r, 300));
                }
                if (samples.length < 2) {
                    this.statusType = 'error';
                    this.statusMsg = 'Wajah belum terdeteksi jelas. Pastikan pencahayaan terang dan wajah menghadap kamera.';
                    this.busy = false;
                    return;
                }
                const avg = new Array(128).fill(0);
                samples.forEach(s => { for (let k = 0; k < 128; k++) avg[k] += s[k]; });
                for (let k = 0; k < 128; k++) avg[k] = Number((avg[k] / samples.length).toFixed(6));
                await this.saveDescriptor(avg);
            } catch (e) {
                this.statusType = 'error';
                this.statusMsg = 'Gagal memindai wajah: ' + (e.message || '');
                this.busy = false;
            }
        },

        async captureFromFile(ev) {
            const file = ev.target.files?.[0];
            if (!file || !this.modelsReady) return;
            this.busy = true;
            this.statusType = 'info';
            this.statusMsg = 'Menganalisis foto wajah...';
            try {
                const img = await window.faceapi.bufferToImage(file);
                const opts = new window.faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.45 });
                const det = await window.faceapi.detectSingleFace(img, opts).withFaceLandmarks(true).withFaceDescriptor();
                if (!det || !det.descriptor) {
                    this.statusType = 'error';
                    this.statusMsg = 'Wajah tidak ditemukan di foto tersebut. Gunakan foto close-up menghadap depan.';
                    this.busy = false;
                    return;
                }
                const vec = Array.from(det.descriptor).map(v => Number(v.toFixed(6)));
                await this.saveDescriptor(vec);
            } catch (e) {
                this.statusType = 'error';
                this.statusMsg = 'Gagal memproses foto.';
                this.busy = false;
            }
        },

        async saveDescriptor(vector) {
            this.statusMsg = 'Menyimpan dan mengunci data wajah...';
            const csrf = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
            const res = await fetch(SAVE_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ descriptor: vector }),
            });
            const d = await res.json();
            if (!res.ok || !d.ok) {
                this.statusType = 'error';
                this.statusMsg = d.message || 'Gagal menyimpan data wajah.';
                this.busy = false;
                return;
            }
            this.stopCamera();
            this.statusType = 'success';
            this.statusMsg = d.message;
            setTimeout(() => window.location.reload(), 900);
        }
    };
};
</script>
@else
<script>window.__gtkSelfFaceEnroll = () => ({});</script>
@endif
@endsection
