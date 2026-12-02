@props(['faceConfig' => null])

<script id="absensi-face-config" type="application/json">@json($faceConfig ?? ['enabled' => false])</script>
<script>
(function () {
    let cfg = { enabled: false, liveness: true, threshold: 0.50, enrolled: false, descriptor: null };
    try {
        const el = document.getElementById('absensi-face-config');
        if (el && el.textContent) cfg = Object.assign(cfg, JSON.parse(el.textContent));
    } catch (_) {}

    const state = {
        enabled: !!cfg.enabled,
        livenessRequired: !!cfg.liveness,
        threshold: Number(cfg.threshold || 0.50),
        enrolled: !!cfg.enrolled,
        storedVec: Array.isArray(cfg.descriptor) && cfg.descriptor.length === 128 ? new Float32Array(cfg.descriptor) : null,
        modelsReady: false,
        faceMatched: false,
        livenessPassed: !cfg.liveness,
        lastDistance: 1.0,
        lastSimilarity: 0,
        lastLiveDescriptor: null,
        baseNose: null,
        eyeClosedOnce: false,
        loopTimer: null,
    };

    window.__getFaceVerificationPayload = function () {
        if (!state.enabled) {
            return { ok: true, required: false };
        }
        if (!state.enrolled || !state.storedVec) {
            return {
                ok: false,
                required: true,
                message: 'Wajah Anda belum terdaftar. Hubungi Admin atau Wali Kelas untuk mendaftarkan wajah terlebih dahulu.',
            };
        }
        if (!state.modelsReady) {
            return {
                ok: false,
                required: true,
                message: 'Model AI pengenalan wajah masih dimuat. Mohon tunggu 2-3 detik lalu coba lagi.',
            };
        }
        if (state.livenessRequired && !state.livenessPassed) {
            return {
                ok: false,
                required: true,
                message: 'Uji kehidupan (anti-foto) belum selesai. Kedipkan mata 1x atau gerakkan kepala sedikit di depan kamera.',
            };
        }
        if (!state.faceMatched || !state.lastLiveDescriptor) {
            return {
                ok: false,
                required: true,
                message: 'Wajah belum terverifikasi cocok dengan akun Anda. Posisikan wajah di dalam oval kamera dengan cahaya cukup.',
            };
        }
        return {
            ok: true,
            required: true,
            livenessPassed: state.livenessPassed ? 1 : 0,
            distance: state.lastDistance,
            similarity: state.lastSimilarity,
            descriptor: state.lastLiveDescriptor,
        };
    };

    if (!state.enabled || !state.enrolled || !state.storedVec) {
        return;
    }

    const SCRIPT_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.14/dist/face-api.js';
    const MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.14/model';

    const statusBadge = document.getElementById('face-status-badge');
    const livenessBadge = document.getElementById('liveness-badge');
    const guideRing = document.getElementById('face-guide-ring');
    const video = document.getElementById('video');

    function setBadge(text, tone) {
        if (!statusBadge) return;
        statusBadge.textContent = text;
        const base = 'inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-[11px] font-bold backdrop-blur-xs ';
        if (tone === 'ok') {
            statusBadge.className = base + 'bg-emerald-500/95 text-white';
            if (guideRing) guideRing.className = 'h-48 w-36 sm:h-56 sm:w-44 rounded-full border-2 border-emerald-400 transition-colors duration-300';
        } else if (tone === 'err') {
            statusBadge.className = base + 'bg-rose-600/90 text-white';
            if (guideRing) guideRing.className = 'h-48 w-36 sm:h-56 sm:w-44 rounded-full border-2 border-rose-400 transition-colors duration-300';
        } else {
            statusBadge.className = base + 'bg-gray-900/80 text-amber-300';
            if (guideRing) guideRing.className = 'h-48 w-36 sm:h-56 sm:w-44 rounded-full border-2 border-dashed border-amber-300/80 transition-colors duration-300';
        }
    }

    function dist2D(p1, p2) {
        return Math.hypot(p1.x - p2.x, p1.y - p2.y);
    }

    function eyeAspectRatio(eye) {
        if (!eye || eye.length < 6) return 0.30;
        const v1 = dist2D(eye[1], eye[5]);
        const v2 = dist2D(eye[2], eye[4]);
        const h = dist2D(eye[0], eye[3]) || 1;
        return (v1 + v2) / (2.0 * h);
    }

    function euclidean(a, b) {
        let sum = 0;
        for (let i = 0; i < 128; i++) {
            const d = a[i] - b[i];
            sum += d * d;
        }
        return Math.sqrt(sum);
    }

    function loadModels() {
        return new Promise((resolve, reject) => {
            const boot = async () => {
                try {
                    await Promise.all([
                        window.faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
                        window.faceapi.nets.faceLandmark68TinyNet.loadFromUri(MODEL_URL),
                        window.faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL),
                    ]);
                    resolve();
                } catch (e) {
                    reject(e);
                }
            };
            if (window.faceapi && window.faceapi.nets) {
                boot();
                return;
            }
            const s = document.createElement('script');
            s.src = SCRIPT_URL;
            s.async = true;
            s.onload = boot;
            s.onerror = () => reject(new Error('Gagal memuat face-api'));
            document.head.appendChild(s);
        });
    }

    async function runLoop() {
        if (!document.body.contains(video)) {
            if (state.loopTimer) clearTimeout(state.loopTimer);
            return;
        }

        if (video && video.readyState >= 2 && video.videoWidth > 0 && !document.hidden) {
            try {
                const opts = new window.faceapi.TinyFaceDetectorOptions({ inputSize: 224, scoreThreshold: 0.45 });
                const det = await window.faceapi
                    .detectSingleFace(video, opts)
                    .withFaceLandmarks(true)
                    .withFaceDescriptor();

                if (!det || !det.descriptor) {
                    state.faceMatched = false;
                    setBadge('Arahkan Wajah ke Dalam Oval', 'warn');
                } else {
                    const liveVec = det.descriptor;
                    const dist = euclidean(liveVec, state.storedVec);
                    const sim = Math.max(0, Math.min(100, Math.round((1 - dist / 1.15) * 100)));
                    state.lastDistance = Number(dist.toFixed(4));
                    state.lastSimilarity = sim;

                    // Liveness check: natural blink OR gentle head shift
                    if (state.livenessRequired && !state.livenessPassed && det.landmarks) {
                        const leftEye = det.landmarks.getLeftEye();
                        const rightEye = det.landmarks.getRightEye();
                        const nose = det.landmarks.getNose();
                        const ear = (eyeAspectRatio(leftEye) + eyeAspectRatio(rightEye)) / 2;

                        if (ear < 0.23) {
                            state.eyeClosedOnce = true;
                        } else if (state.eyeClosedOnce && ear > 0.26) {
                            state.livenessPassed = true;
                        }

                        if (nose && nose[3]) {
                            const tip = nose[3];
                            if (!state.baseNose) {
                                state.baseNose = { x: tip.x, y: tip.y };
                            } else if (dist2D(tip, state.baseNose) >= 10) {
                                state.livenessPassed = true;
                            }
                        }

                        if (livenessBadge) {
                            livenessBadge.classList.remove('hidden');
                            livenessBadge.textContent = state.livenessPassed ? 'Liveness OK' : 'Kedip / Gerakkan Kepala';
                            livenessBadge.className = 'inline-flex items-center rounded-full px-2.5 py-1 text-[10px] font-bold backdrop-blur-xs ' + (
                                state.livenessPassed ? 'bg-emerald-500/90 text-white' : 'bg-amber-400/90 text-gray-900'
                            );
                        }
                    }

                    if (dist <= state.threshold) {
                        state.faceMatched = true;
                        state.lastLiveDescriptor = Array.from(liveVec).map(v => Number(v.toFixed(6)));
                        if (state.livenessRequired && !state.livenessPassed) {
                            setBadge('Wajah Cocok (' + sim + '%) — Kedipkan Mata / Gerak Sedikit', 'warn');
                        } else {
                            setBadge('Wajah Terverifikasi (' + sim + '%)', 'ok');
                        }
                    } else {
                        state.faceMatched = false;
                        state.lastLiveDescriptor = null;
                        setBadge('Wajah Tidak Cocok (' + sim + '%)', 'err');
                    }
                }
            } catch (_) {
                // ignore single-frame error
            }
        }

        state.loopTimer = setTimeout(runLoop, 450);
    }

    setBadge('Memuat AI Wajah...', 'warn');
    loadModels()
        .then(() => {
            state.modelsReady = true;
            setBadge('Arahkan Wajah ke Dalam Oval', 'warn');
            runLoop();
        })
        .catch(() => {
            setBadge('Gagal Memuat AI Wajah (Cek Internet)', 'err');
        });
})();
</script>
