@extends('layouts.public')

@section('content')
@php
    $schoolName = data_get($publicSite ?? [], 'school.nama_sekolah', 'SMA Negeri Benlutu');
    $orgNodes = $nodes ?? [];
@endphp

<section class="pt-28 pb-16 bg-gradient-to-b from-slate-50 via-white to-slate-50 min-h-[75vh]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Hero Heading -->
        <div class="text-center max-w-2xl mx-auto mb-10" data-aos="fade-up">
            <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-brand-50 text-brand-700 border border-brand-100">
                Organisasi Sekolah
            </span>
            <h1 class="mt-3 text-3xl sm:text-4xl font-extrabold text-gray-900 tracking-tight">
                Struktur <span class="text-brand-600">Organisasi</span>
            </h1>
            <p class="mt-2.5 text-sm sm:text-base text-gray-600">
                Bagan struktur kepemimpinan dan tata kelola organisasi {{ $schoolName }}.
            </p>
        </div>

        @if(count($orgNodes) > 0)
        <!-- Interactive Org Chart Card (Modeled after C:\laragon\www\sekolah PersonCard & OrgChart) -->
        <div
            x-data="publicOrgChart({ nodes: @js($orgNodes) })"
            x-init="init()"
            class="rounded-3xl border border-gray-200/80 bg-white shadow-sm overflow-hidden"
            data-aos="fade-up"
        >
            <!-- Toolbar -->
            <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 border-b border-gray-100 bg-slate-50/70">
                <div class="flex items-center gap-2 text-xs text-gray-600">
                    <span class="inline-block size-2.5 rounded-full bg-brand-600"></span>
                    <span class="font-semibold">{{ count($orgNodes) }} Jabatan Aktif</span>
                    <span class="hidden sm:inline text-gray-400">&bull;</span>
                    <span class="hidden sm:inline text-gray-500">Gunakan tombol zoom atau geser area bagan</span>
                </div>
                <div class="flex items-center gap-2">
                    <div class="inline-flex items-center rounded-xl border border-gray-200 bg-white overflow-hidden shadow-2xs">
                        <button type="button" @click="zoomOut()" class="px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100 cursor-pointer" title="Perkecil">&minus;</button>
                        <span class="px-2.5 text-[11px] font-bold text-gray-700" x-text="Math.round(zoom * 100) + '%'"></span>
                        <button type="button" @click="zoomIn()" class="px-3 py-1.5 text-xs font-bold text-gray-700 hover:bg-gray-100 cursor-pointer" title="Perbesar">+</button>
                        <button type="button" @click="fitToScreen()" class="border-s border-gray-200 px-3 py-1.5 text-[11px] font-semibold text-brand-700 hover:bg-brand-50 cursor-pointer">Fit</button>
                    </div>
                    <button type="button" onclick="window.print()" class="hidden sm:inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-100 cursor-pointer">
                        <span>Cetak</span>
                    </button>
                </div>
            </div>

            <!-- Visual SVG + Pill PersonCards Canvas -->
            <div x-ref="viewport" class="relative overflow-auto bg-[radial-gradient(#e2e8f0_1px,transparent_1px)] [background-size:22px_22px] min-h-[460px] max-h-[75vh] p-4">
                <div class="relative mx-auto origin-top-left transition-transform duration-150"
                    :style="`width: ${canvasWidth}px; height: ${canvasHeight}px; transform: scale(${zoom});`">

                    <!-- Orthogonal Connectors -->
                    <svg class="pointer-events-none absolute inset-0" :width="canvasWidth" :height="canvasHeight">
                        <template x-for="edge in connectorEdges" :key="edge.key">
                            <path :d="edge.path" fill="none" stroke="#1e40af" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" :stroke-dasharray="edge.dashed ? '6 4' : ''" opacity="0.7"></path>
                        </template>
                    </svg>

                    <!-- Overlapping Avatar + Pill Cards (matching reference PersonCard) -->
                    <template x-for="node in layoutNodes" :key="node.id">
                        <div
                            :style="`left: ${node.x}px; top: ${node.y}px; width: ${CARD_W}px;`"
                            class="absolute flex items-center"
                        >
                            <!-- Circular Avatar overlapping left side of pill -->
                            <div
                                :class="node.parent_id === null ? 'size-16 border-4 border-brand-700 -me-7' : 'size-13 border-3 border-brand-700 -me-6'"
                                class="relative z-10 shrink-0 overflow-hidden rounded-full bg-white shadow-md"
                            >
                                <img :src="node.avatar_url" :alt="node.display_name" class="h-full w-full object-cover object-top" loading="lazy" />
                            </div>

                            <!-- Pill Body -->
                            <div
                                :class="node.parent_id === null
                                    ? 'bg-gradient-to-r from-brand-800 to-brand-600 py-3 ps-10 pe-5 ring-2 ring-amber-400/70'
                                    : 'bg-gradient-to-r from-brand-700 to-brand-600 py-2.5 ps-8 pe-4'"
                                class="flex-1 min-w-0 rounded-full shadow-md text-white"
                            >
                                <p :class="node.parent_id === null ? 'text-sm' : 'text-xs'" class="truncate font-bold leading-snug" x-text="node.display_name"></p>
                                <p :class="node.parent_id === null ? 'text-xs text-amber-200' : 'text-[11px] text-blue-100'" class="truncate font-medium" x-text="node.position"></p>
                                <p x-show="node.nip" class="truncate text-[10px] text-blue-200/90 mt-0.5" x-text="'NIP ' + node.nip"></p>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Accessible Directory Grid Below Chart (great for Mobile & Google SEO text crawling!) -->
            <div class="border-t border-gray-100 p-5 sm:p-7 bg-white">
                <h2 class="text-base font-bold text-gray-900 mb-4">Daftar Pejabat &amp; Pengurus Struktur Organisasi</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($orgNodes as $nd)
                        <div class="flex items-center gap-3.5 rounded-2xl border border-gray-200/80 bg-slate-50/50 p-3.5 hover:border-brand-300 hover:bg-white transition">
                            <img src="{{ $nd['avatar_url'] }}" alt="{{ $nd['display_name'] }}" class="size-13 rounded-full object-cover object-top border-2 border-brand-200 bg-white shrink-0" loading="lazy" />
                            <div class="min-w-0 flex-1">
                                <div class="text-xs font-bold uppercase tracking-wide text-brand-600 truncate">{{ $nd['position'] }}</div>
                                <div class="text-sm font-bold text-gray-900 truncate mt-0.5">{{ $nd['display_name'] }}</div>
                                @if(!empty($nd['nip']))
                                    <div class="text-[11px] text-gray-500 mt-0.5">NIP {{ $nd['nip'] }}</div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        @else
            <div class="rounded-3xl border border-gray-200 bg-white p-12 text-center shadow-2xs max-w-xl mx-auto">
                <p class="text-base font-bold text-gray-800">Struktur Organisasi Belum Tersedia</p>
                <p class="text-sm text-gray-500 mt-1">Bagan struktur organisasi sekolah sedang dalam proses penyusunan oleh administrator.</p>
            </div>
        @endif
    </div>
</section>

<script>
function publicOrgChart(cfg) {
    return {
        CARD_W: 265,
        CARD_H: 76,
        ADMIN_W: 230,
        ADMIN_H: 100,
        V_GAP: 64,
        H_GAP: 44,
        zoom: 1,
        layoutNodes: [],

        init() {
            const raw = cfg.nodes || [];
            const allSaved = raw.length > 0 && raw.every(n => n.position_x !== null && n.position_y !== null);
            if (allSaved) {
                const scaleX = (this.CARD_W + 30) / (this.ADMIN_W + 36);
                const scaleY = (this.CARD_H + 64) / (this.ADMIN_H + 72);
                const mapped = raw.map(n => ({
                    ...n,
                    x: Math.round(Number(n.position_x) * scaleX),
                    y: Math.round(Number(n.position_y) * scaleY),
                }));
                const minX = Math.min(...mapped.map(n => n.x), 40);
                const minY = Math.min(...mapped.map(n => n.y), 40);
                this.layoutNodes = mapped.map(n => ({
                    ...n,
                    x: n.x - minX + 40,
                    y: n.y - minY + 40,
                }));
            } else {
                this.layoutNodes = this.autoLayout(raw);
            }
            this.$nextTick(() => this.fitToScreen());
        },

        autoLayout(raw) {
            const nodes = raw.map(n => ({ ...n, x: 0, y: 0 }));
            const map = new Map();
            const children = new Map();
            nodes.forEach(n => {
                map.set(n.id, n);
                const pid = n.parent_id ?? null;
                if (!children.has(pid)) children.set(pid, []);
                children.get(pid).push(n.id);
            });

            const splitDir = (pid) => {
                const all = children.get(pid) || [];
                const vertical = [], right = [], left = [];
                all.forEach(cid => {
                    const c = map.get(cid);
                    const side = c?.branch_side || 'center';
                    if (side === 'left') right.push(cid);
                    else if (side === 'right') left.push(cid);
                    else vertical.push(cid);
                });
                return { vertical, right, left };
            };

            const sizeOf = (id) => {
                const { vertical, right, left } = splitDir(id);
                const vertW = vertical.length === 0
                    ? this.CARD_W
                    : vertical.reduce((s, cid) => s + sizeOf(cid).w, 0) + this.H_GAP * (vertical.length - 1);
                const sideExtra = (right.length > 0 ? this.CARD_W + this.H_GAP : 0) + (left.length > 0 ? this.CARD_W + this.H_GAP : 0);
                return { w: Math.max(this.CARD_W + sideExtra, vertW) };
            };

            const place = (id, x, y) => {
                const n = map.get(id);
                if (!n) return;
                n.x = Math.round(x);
                n.y = Math.round(y);
                const { vertical, right, left } = splitDir(id);

                let ry = y;
                right.forEach(cid => {
                    place(cid, x + this.CARD_W + this.H_GAP + 20, ry);
                    ry += this.CARD_H + 22;
                });

                let ly = y;
                left.forEach(cid => {
                    place(cid, x - this.CARD_W - this.H_GAP - 20, ly);
                    ly += this.CARD_H + 22;
                });

                if (vertical.length > 0) {
                    const totalW = vertical.reduce((s, cid) => s + sizeOf(cid).w, 0) + this.H_GAP * (vertical.length - 1);
                    let sx = x + this.CARD_W / 2 - totalW / 2;
                    vertical.forEach(cid => {
                        const w = sizeOf(cid).w;
                        place(cid, sx + w / 2 - this.CARD_W / 2, y + this.CARD_H + this.V_GAP);
                        sx += w + this.H_GAP;
                    });
                }
            };

            const roots = children.get(null) || [];
            let startX = 480;
            roots.forEach(rid => {
                place(rid, startX, 40);
                startX += sizeOf(rid).w + 70;
            });

            const minX = Math.min(...nodes.map(n => n.x), 40);
            if (minX < 40) {
                const shift = 40 - minX;
                nodes.forEach(n => { n.x += shift; });
            }
            return nodes;
        },

        get canvasWidth() {
            return Math.max(760, this.layoutNodes.reduce((m, n) => Math.max(m, n.x + this.CARD_W + 48), 760));
        },

        get canvasHeight() {
            return Math.max(380, this.layoutNodes.reduce((m, n) => Math.max(m, n.y + this.CARD_H + 64), 380));
        },

        get connectorEdges() {
            const map = new Map(this.layoutNodes.map(n => [n.id, n]));
            const edges = [];
            this.layoutNodes.forEach(child => {
                if (!child.parent_id || !map.has(child.parent_id)) return;
                const parent = map.get(child.parent_id);
                const side = child.branch_side || 'center';
                let d = '';
                let dashed = false;
                if (side === 'left') {
                    const x1 = parent.x + this.CARD_W;
                    const y1 = parent.y + this.CARD_H / 2;
                    const x2 = child.x;
                    const y2 = child.y + this.CARD_H / 2;
                    const mx = (x1 + x2) / 2;
                    d = `M ${x1} ${y1} L ${mx} ${y1} L ${mx} ${y2} L ${x2} ${y2}`;
                    dashed = true;
                } else if (side === 'right') {
                    const x1 = parent.x;
                    const y1 = parent.y + this.CARD_H / 2;
                    const x2 = child.x + this.CARD_W;
                    const y2 = child.y + this.CARD_H / 2;
                    const mx = (x1 + x2) / 2;
                    d = `M ${x1} ${y1} L ${mx} ${y1} L ${mx} ${y2} L ${x2} ${y2}`;
                } else {
                    const x1 = parent.x + this.CARD_W / 2;
                    const y1 = parent.y + this.CARD_H;
                    const x2 = child.x + this.CARD_W / 2;
                    const y2 = child.y;
                    const my = y1 + (y2 - y1) / 2;
                    d = `M ${x1} ${y1} L ${x1} ${my} L ${x2} ${my} L ${x2} ${y2}`;
                }
                edges.push({ key: `${parent.id}-${child.id}`, path: d, dashed });
            });
            return edges;
        },

        zoomIn() { this.zoom = Math.min(1.4, Number((this.zoom + 0.1).toFixed(2))); },
        zoomOut() { this.zoom = Math.max(0.45, Number((this.zoom - 0.1).toFixed(2))); },
        fitToScreen() {
            const vp = this.$refs.viewport;
            if (!vp) return;
            const avail = vp.clientWidth - 32;
            if (avail > 0 && this.canvasWidth > avail) {
                this.zoom = Math.max(0.45, Math.min(1, Number((avail / this.canvasWidth).toFixed(2))));
            } else {
                this.zoom = 1;
            }
        }
    };
}
</script>
@endsection
