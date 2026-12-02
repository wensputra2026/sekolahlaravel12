/**
 * 24-Hour Digital + Interactive Analog Clock Picker
 * Auto-enhances <input type="time"> so users can type manually (HH:MM 24h)
 * OR click the clock icon to spin the circular clock hand (mouse & touch).
 */

const OUTER_HOURS = [12, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11];
const INNER_HOURS = [0, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23];
const MINUTES_MARK = [0, 5, 10, 15, 20, 25, 30, 35, 40, 45, 50, 55];

const pad = (n) => String(n).padStart(2, "0");

function parseTime(val) {
    const m = /^(\d{1,2}):(\d{1,2})/.exec(String(val || "").trim());
    if (!m) {
        const now = new Date();
        return { h: now.getHours(), m: now.getMinutes() };
    }
    return {
        h: Math.min(23, Math.max(0, parseInt(m[1], 10) || 0)),
        m: Math.min(59, Math.max(0, parseInt(m[2], 10) || 0)),
    };
}

function normalizeTyped(raw) {
    const clean = String(raw || "").replace(/[^\d:]/g, "");
    if (/^\d{4}$/.test(clean)) {
        const h = Math.min(23, parseInt(clean.slice(0, 2), 10));
        const m = Math.min(59, parseInt(clean.slice(2, 4), 10));
        return `${pad(h)}:${pad(m)}`;
    }
    const m = /^(\d{1,2}):(\d{1,2})$/.exec(clean);
    if (m) {
        const h = Math.min(23, parseInt(m[1], 10));
        const min = Math.min(59, parseInt(m[2], 10));
        return `${pad(h)}:${pad(min)}`;
    }
    return clean;
}

class ClockDialog {
    constructor() {
        this.targetInput = null;
        this.hour = 7;
        this.minute = 30;
        this.mode = "hour"; // 'hour' | 'minute'
        this.dragging = false;
        this.el = null;
    }

    ensureDom() {
        if (this.el && document.body.contains(this.el)) return;
        const wrap = document.createElement("div");
        wrap.id = "agy-clock-dialog";
        wrap.className = "fixed inset-0 z-999999 hidden items-center justify-center p-4";
        wrap.innerHTML = `
            <div data-ck-backdrop class="fixed inset-0 bg-gray-900/55 backdrop-blur-xs"></div>
            <div class="relative z-10 w-full max-w-[320px] overflow-hidden rounded-3xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
                <div class="bg-brand-500 px-5 py-4 text-white">
                    <div class="flex items-center justify-between text-[11px] font-semibold uppercase tracking-wider text-white/80">
                        <span data-ck-label>Pilih Jam (24 Jam)</span>
                        <button type="button" data-ck-now class="rounded-lg bg-white/15 px-2 py-0.5 text-[11px] font-semibold hover:bg-white/25 cursor-pointer">Sekarang</button>
                    </div>
                    <div class="mt-2 flex items-center justify-center gap-1.5 font-mono text-4xl font-bold select-none">
                        <button type="button" data-ck-tab="hour" class="rounded-xl px-3 py-1 transition cursor-pointer">07</button>
                        <span class="opacity-70">:</span>
                        <button type="button" data-ck-tab="minute" class="rounded-xl px-3 py-1 transition cursor-pointer">30</button>
                    </div>
                </div>

                <div class="flex flex-col items-center px-5 py-5">
                    <div data-ck-face class="relative h-[232px] w-[232px] rounded-full bg-gray-100 dark:bg-gray-800 select-none touch-none cursor-pointer">
                        <div class="pointer-events-none absolute left-1/2 top-1/2 h-2.5 w-2.5 -translate-x-1/2 -translate-y-1/2 rounded-full bg-brand-500 z-20"></div>
                        <div data-ck-hand class="pointer-events-none absolute left-1/2 bottom-1/2 w-0.5 origin-bottom bg-brand-500 z-10 transition-transform duration-75" style="height:88px;transform:translateX(-50%) rotate(0deg);">
                            <div class="absolute -top-3.5 left-1/2 h-7 w-7 -translate-x-1/2 rounded-full bg-brand-500/25 ring-2 ring-brand-500"></div>
                        </div>
                        <div data-ck-numbers class="absolute inset-0"></div>
                    </div>

                    <div class="mt-4 flex w-full items-center justify-between gap-2">
                        <button type="button" data-ck-clear class="min-h-10 rounded-xl px-3 text-xs font-semibold text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-800 cursor-pointer">Kosongkan</button>
                        <div class="flex items-center gap-2">
                            <button type="button" data-ck-cancel class="min-h-10 rounded-xl border border-gray-200 px-3.5 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer">Batal</button>
                            <button type="button" data-ck-ok class="min-h-10 rounded-xl bg-brand-500 px-4 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Pilih</button>
                        </div>
                    </div>
                </div>
            </div>
        `;
        document.body.appendChild(wrap);
        this.el = wrap;
        this.bindEvents();
    }

    bindEvents() {
        const el = this.el;
        el.querySelector("[data-ck-backdrop]").addEventListener("click", () => this.close());
        el.querySelector("[data-ck-cancel]").addEventListener("click", () => this.close());
        el.querySelector("[data-ck-ok]").addEventListener("click", () => this.commit(true));
        el.querySelector("[data-ck-clear]").addEventListener("click", () => {
            if (this.targetInput) {
                this.targetInput.value = "";
                this.targetInput.dispatchEvent(new Event("input", { bubbles: true }));
                this.targetInput.dispatchEvent(new Event("change", { bubbles: true }));
            }
            this.close();
        });
        el.querySelector("[data-ck-now]").addEventListener("click", () => {
            const now = new Date();
            this.hour = now.getHours();
            this.minute = now.getMinutes();
            this.render();
            this.commit(false);
        });
        el.querySelectorAll("[data-ck-tab]").forEach((btn) => {
            btn.addEventListener("click", () => {
                this.mode = btn.dataset.ckTab;
                this.render();
            });
        });

        const face = el.querySelector("[data-ck-face]");
        const handlePoint = (clientX, clientY) => {
            const rect = face.getBoundingClientRect();
            const cx = rect.left + rect.width / 2;
            const cy = rect.top + rect.height / 2;
            const dx = clientX - cx;
            const dy = clientY - cy;
            const dist = Math.hypot(dx, dy);
            let deg = (Math.atan2(dy, dx) * 180) / Math.PI + 90;
            if (deg < 0) deg += 360;

            if (this.mode === "hour") {
                const idx = Math.round(deg / 30) % 12;
                const isInner = dist < rect.width * 0.31;
                this.hour = isInner ? INNER_HOURS[idx] : OUTER_HOURS[idx];
            } else {
                this.minute = Math.round(deg / 6) % 60;
            }
            this.render();
        };

        face.addEventListener("pointerdown", (e) => {
            this.dragging = true;
            face.setPointerCapture(e.pointerId);
            handlePoint(e.clientX, e.clientY);
        });
        face.addEventListener("pointermove", (e) => {
            if (!this.dragging) return;
            handlePoint(e.clientX, e.clientY);
        });
        face.addEventListener("pointerup", (e) => {
            if (!this.dragging) return;
            this.dragging = false;
            handlePoint(e.clientX, e.clientY);
            if (this.mode === "hour") {
                setTimeout(() => {
                    this.mode = "minute";
                    this.render();
                }, 140);
            }
        });

        document.addEventListener("keydown", (e) => {
            if (e.key === "Escape" && this.el && !this.el.classList.contains("hidden")) {
                this.close();
            }
        });
    }

    open(input) {
        this.ensureDom();
        this.targetInput = input;
        const parsed = parseTime(input.value);
        this.hour = parsed.h;
        this.minute = parsed.m;
        this.mode = "hour";
        this.render();
        this.el.classList.remove("hidden");
        this.el.classList.add("flex");
    }

    close() {
        if (!this.el) return;
        this.el.classList.add("hidden");
        this.el.classList.remove("flex");
        this.targetInput = null;
    }

    commit(closeAfter) {
        if (this.targetInput) {
            this.targetInput.value = `${pad(this.hour)}:${pad(this.minute)}`;
            this.targetInput.dispatchEvent(new Event("input", { bubbles: true }));
            this.targetInput.dispatchEvent(new Event("change", { bubbles: true }));
        }
        if (closeAfter) this.close();
    }

    render() {
        const el = this.el;
        const hBtn = el.querySelector('[data-ck-tab="hour"]');
        const mBtn = el.querySelector('[data-ck-tab="minute"]');
        const label = el.querySelector("[data-ck-label]");
        const hand = el.querySelector("[data-ck-hand]");
        const nums = el.querySelector("[data-ck-numbers]");

        hBtn.textContent = pad(this.hour);
        mBtn.textContent = pad(this.minute);
        hBtn.className = `rounded-xl px-3 py-1 transition cursor-pointer ${this.mode === "hour" ? "bg-white/25 text-white" : "text-white/65 hover:bg-white/10"}`;
        mBtn.className = `rounded-xl px-3 py-1 transition cursor-pointer ${this.mode === "minute" ? "bg-white/25 text-white" : "text-white/65 hover:bg-white/10"}`;
        label.textContent = this.mode === "hour" ? "Pilih Jam (Putar Jarum)" : "Pilih Menit (Putar Jarum)";

        let angle = 0;
        let handLen = 88;
        if (this.mode === "hour") {
            const isInner = this.hour === 0 || this.hour >= 13;
            const idx = isInner ? INNER_HOURS.indexOf(this.hour) : OUTER_HOURS.indexOf(this.hour);
            angle = Math.max(0, idx) * 30;
            handLen = isInner ? 56 : 88;
        } else {
            angle = this.minute * 6;
            handLen = 88;
        }
        hand.style.height = `${handLen}px`;
        hand.style.transform = `translateX(-50%) rotate(${angle}deg)`;

        const radiusOuter = 88;
        const radiusInner = 56;
        const cx = 116;
        const cy = 116;
        let html = "";

        if (this.mode === "hour") {
            OUTER_HOURS.forEach((h, i) => {
                const rad = ((i * 30 - 90) * Math.PI) / 180;
                const x = cx + radiusOuter * Math.cos(rad);
                const y = cy + radiusOuter * Math.sin(rad);
                const active = this.hour === h;
                html += `<span style="left:${x}px;top:${y}px" class="pointer-events-none absolute -translate-x-1/2 -translate-y-1/2 flex h-7 w-7 items-center justify-center rounded-full text-xs font-bold ${active ? "bg-brand-500 text-white" : "text-gray-700 dark:text-gray-200"}">${pad(h)}</span>`;
            });
            INNER_HOURS.forEach((h, i) => {
                const rad = ((i * 30 - 90) * Math.PI) / 180;
                const x = cx + radiusInner * Math.cos(rad);
                const y = cy + radiusInner * Math.sin(rad);
                const active = this.hour === h;
                html += `<span style="left:${x}px;top:${y}px" class="pointer-events-none absolute -translate-x-1/2 -translate-y-1/2 flex h-6 w-6 items-center justify-center rounded-full text-[11px] font-semibold ${active ? "bg-brand-500 text-white" : "text-gray-500 dark:text-gray-400"}">${pad(h)}</span>`;
            });
        } else {
            MINUTES_MARK.forEach((m, i) => {
                const rad = ((i * 30 - 90) * Math.PI) / 180;
                const x = cx + radiusOuter * Math.cos(rad);
                const y = cy + radiusOuter * Math.sin(rad);
                const active = this.minute === m;
                html += `<span style="left:${x}px;top:${y}px" class="pointer-events-none absolute -translate-x-1/2 -translate-y-1/2 flex h-7 w-7 items-center justify-center rounded-full text-xs font-bold ${active ? "bg-brand-500 text-white" : "text-gray-700 dark:text-gray-200"}">${pad(m)}</span>`;
            });
        }
        nums.innerHTML = html;
    }
}

const dialog = new ClockDialog();

export function initClockPickers(root = document) {
    if (!root || typeof root.querySelectorAll !== "function") return;
    root.querySelectorAll('input[type="time"]:not([data-native-time])').forEach((input) => {
        if (input.dataset.clockBound === "1") return;
        input.dataset.clockBound = "1";

        const initial = input.value ? input.value.slice(0, 5) : "";
        input.type = "text";
        input.inputMode = "numeric";
        input.maxLength = 5;
        if (!input.placeholder) input.placeholder = "HH:MM";
        if (initial) input.value = initial;

        const wrapper = document.createElement("div");
        wrapper.className = "relative flex items-center w-full";
        input.parentNode.insertBefore(wrapper, input);
        wrapper.appendChild(input);

        if (!input.classList.contains("pe-10")) {
            input.classList.add("pe-10");
        }

        const btn = document.createElement("button");
        btn.type = "button";
        btn.title = "Pilih Jam (Analog & Digital)";
        btn.setAttribute("aria-label", "Pilih Jam");
        btn.className = "absolute end-1.5 inline-flex h-8 w-8 items-center justify-center rounded-lg text-gray-500 hover:bg-brand-50 hover:text-brand-600 dark:text-gray-400 dark:hover:bg-brand-500/15 dark:hover:text-brand-400 transition cursor-pointer";
        btn.innerHTML = `<svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15.5 14"/></svg>`;
        btn.addEventListener("click", (e) => {
            e.preventDefault();
            if (!input.disabled && !input.readOnly) dialog.open(input);
        });
        wrapper.appendChild(btn);

        input.addEventListener("blur", () => {
            if (!input.value.trim()) return;
            const norm = normalizeTyped(input.value);
            if (norm !== input.value) {
                input.value = norm;
                input.dispatchEvent(new Event("input", { bubbles: true }));
                input.dispatchEvent(new Event("change", { bubbles: true }));
            }
        });
    });
}

window.__initClockPickers = initClockPickers;
window.__openClockPicker = (input) => dialog.open(input);
