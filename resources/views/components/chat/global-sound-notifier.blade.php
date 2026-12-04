@if(auth()->check() && function_exists('is_chat_enabled') && is_chat_enabled())
<div
    x-data="globalChatSoundNotifier({
        pollUrl: '{{ route('api.mobile.notifications.poll') }}',
        isChatPage: {{ request()->is('chat*') ? 'true' : 'false' }},
        isNativeApk: {{ is_native_mobile_app() ? 'true' : 'false' }},
        logoUrl: '{{ function_exists('school_logo') ? school_logo() : asset('uploads/images/logo.png') }}'
    })"
    x-init="init()"
>
    <!-- Floating New Chat Toast (when user is browsing Web / Mobile Browser outside /chat) -->
    <template x-if="toast">
        <div x-transition
             class="fixed bottom-20 lg:bottom-6 end-4 z-99999 w-[calc(100vw-2rem)] max-w-sm rounded-2xl border border-brand-200 bg-white p-3.5 shadow-2xl dark:border-brand-500/30 dark:bg-gray-900">
            <div class="flex items-start gap-3">
                <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-500 text-white shadow-xs">
                    <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-xs font-extrabold text-brand-700 dark:text-brand-300 truncate" x-text="toast.title"></div>
                    <p class="mt-0.5 text-xs text-gray-600 dark:text-gray-300 line-clamp-2" x-text="toast.body"></p>
                    <div class="mt-2 flex items-center gap-2">
                        <a :href="toast.url" class="rounded-lg bg-brand-500 px-3 py-1 text-[11px] font-bold text-white hover:bg-brand-600 no-underline">Buka Chat</a>
                        <button type="button" @click="toast = null" class="rounded-lg px-2 py-1 text-[11px] font-semibold text-gray-500 hover:text-gray-800 dark:text-gray-400 cursor-pointer">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>

<script>
window.globalChatSoundNotifier = window.globalChatSoundNotifier || function (cfg) {
    return {
        toast: null,
        audioCtx: null,
        audioUnlocked: false,
        timer: null,
        hideTimer: null,

        init() {
            const unlock = () => {
                if (!this.audioCtx) {
                    const Ctx = window.AudioContext || window.webkitAudioContext;
                    if (Ctx) this.audioCtx = new Ctx();
                }
                if (this.audioCtx && this.audioCtx.state === 'suspended') {
                    this.audioCtx.resume().catch(() => {});
                }
                this.audioUnlocked = true;

                // Request Web Notification permission gently on first click for Web/PWA browsers
                if (!cfg.isNativeApk && 'Notification' in window && Notification.permission === 'default') {
                    Notification.requestPermission().catch(() => {});
                }
            };
            window.addEventListener('pointerdown', unlock, { once: true, passive: true });
            window.addEventListener('keydown', unlock, { once: true, passive: true });

            setTimeout(() => this.poll(), 4000);
            this.timer = setInterval(() => this.poll(), 15000);
        },

        playChime() {
            // Native APK plays loud Android NotificationChannel sound via NotificationHelper & ChatSyncService
            if (cfg.isNativeApk) return;
            try {
                const Ctx = window.AudioContext || window.webkitAudioContext;
                if (!Ctx) return;
                if (!this.audioCtx) this.audioCtx = new Ctx();
                if (this.audioCtx.state === 'suspended') {
                    this.audioCtx.resume().catch(() => {});
                }
                const now = this.audioCtx.currentTime;
                const notes = [880, 1174.66]; // Clear A5 -> D6 ding-dong chime
                notes.forEach((freq, i) => {
                    const osc = this.audioCtx.createOscillator();
                    const gain = this.audioCtx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(freq, now + i * 0.14);
                    gain.gain.setValueAtTime(0.001, now + i * 0.14);
                    gain.gain.exponentialRampToValueAtTime(0.18, now + i * 0.14 + 0.02);
                    gain.gain.exponentialRampToValueAtTime(0.001, now + i * 0.14 + 0.28);
                    osc.connect(gain);
                    gain.connect(this.audioCtx.destination);
                    osc.start(now + i * 0.14);
                    osc.stop(now + i * 0.14 + 0.30);
                });
            } catch (_) {}
        },

        getSeenSet() {
            try {
                const raw = localStorage.getItem('smanben_seen_chat_notifs') || '[]';
                const arr = JSON.parse(raw);
                return new Set(Array.isArray(arr) ? arr : []);
            } catch (_) {
                return new Set();
            }
        },

        saveSeenSet(set) {
            try {
                localStorage.setItem('smanben_seen_chat_notifs', JSON.stringify(Array.from(set).slice(-80)));
            } catch (_) {}
        },

        async poll() {
            try {
                const isFg = document.visibilityState === 'visible';
                const pollTarget = isFg
                    ? cfg.pollUrl + (cfg.pollUrl.includes('?') ? '&' : '?') + 'fg=1'
                    : cfg.pollUrl;
                const r = await fetch(pollTarget, { headers: { 'Accept': 'application/json' }, cache: 'no-store' });
                if (!r.ok) return;
                const data = await r.json();
                if (!data.authenticated || !Array.isArray(data.notifications)) return;

                const chatItems = data.notifications.filter(n => String(n.id || '').startsWith('chat_msg_'));
                if (!chatItems.length) return;

                const seen = this.getSeenSet();
                const fresh = chatItems.filter(n => !seen.has(n.id));
                if (!fresh.length) return;

                fresh.forEach(n => seen.add(n.id));
                this.saveSeenSet(seen);

                const latest = fresh[0];
                if (!cfg.isChatPage || document.visibilityState === 'hidden') {
                    this.playChime();
                    if (!cfg.isNativeApk) {
                        this.toast = latest;
                        clearTimeout(this.hideTimer);
                        this.hideTimer = setTimeout(() => { this.toast = null; }, 8000);

                        if ('Notification' in window && Notification.permission === 'granted' && (document.visibilityState === 'hidden' || !cfg.isChatPage)) {
                            const n = new Notification(latest.title, { body: latest.body, icon: cfg.logoUrl, tag: latest.id });
                            n.onclick = () => { window.focus(); window.location.href = latest.url; n.close(); };
                        }
                    }
                }
            } catch (_) {}
        }
    };
};
</script>
@endif
