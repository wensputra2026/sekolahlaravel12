@props([
    'sambutan' => null,
    'agendaList' => null,
    'agenda_list' => null,
    'polling' => null,
    'links' => collect(),
    'categories' => collect(),
    'recentPosts' => null,
    'recent_posts' => null,
])

@php
    $imageFor = fn ($path) => $path ? upload_url($path) : null;
    $agendaList = $agendaList ?? $agenda_list ?? collect();
    $recentPosts = $recentPosts ?? $recent_posts ?? collect();
@endphp

<aside class="space-y-6">
    <!-- 1. WIDGET PENCARIAN -->
    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
        <div class="flex items-center gap-2 mb-3.5 pb-2.5 border-b border-gray-100">
            <span class="w-1.5 h-4 rounded-full bg-brand-600"></span>
            <h4 class="text-sm font-bold text-gray-900">Pencarian</h4>
        </div>
        <form action="{{ route('public.news') }}" method="GET" class="relative">
            <input type="text" name="keyword" value="{{ request('keyword') }}" placeholder="Cari informasi, berita..." required
                class="w-full h-11 pl-4 pr-10 rounded-xl border border-gray-200 bg-white text-xs sm:text-sm text-gray-800 placeholder:text-gray-400 shadow-theme-xs focus:border-brand-500 focus:outline-hidden transition">
            <button type="submit" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-brand-600 transition p-1" aria-label="Cari">
                <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </button>
        </form>
    </div>

    <!-- 2. WIDGET SAMBUTAN KEPALA SEKOLAH -->
    @if($sambutan)
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs text-center">
            <div class="flex items-center gap-2 mb-4 pb-2.5 border-b border-gray-100 text-left">
                <span class="w-1.5 h-4 rounded-full bg-brand-600"></span>
                <h4 class="text-sm font-bold text-gray-900">Sambutan Kepala Sekolah</h4>
            </div>
            @php
                $sambutanPhoto = $sambutan->photo ? $imageFor($sambutan->photo) : person_avatar(null, null, 'gtk');
            @endphp
            <div class="relative w-24 h-24 rounded-full overflow-hidden mx-auto mb-3 bg-gray-100 ring-4 ring-brand-50 shadow-sm shrink-0">
                <img src="{{ $sambutanPhoto }}" alt="{{ $sambutan->name }}" class="w-full h-full object-cover object-top" loading="lazy" onerror="this.onerror=null; this.src='{{ person_avatar(null, null, 'gtk') }}'">
            </div>
            <h5 class="text-sm font-bold text-gray-900 leading-snug">{{ $sambutan->name }}</h5>
            <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-brand-50 text-brand-700 mt-1 mb-2">
                {{ $sambutan->position ?? 'Kepala SMA Negeri Benlutu' }}
            </span>
            <p class="text-xs text-gray-600 leading-relaxed line-clamp-3 text-start mb-4">
                {{ strip_tags($sambutan->content) }}
            </p>
            <a href="{{ route('public.welcome') }}" class="inline-flex items-center justify-center gap-1.5 w-full py-2 px-3 rounded-xl text-xs font-semibold text-brand-600 bg-brand-50 hover:bg-brand-100 transition">
                <span>Baca Sambutan Lengkap</span>
                <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </a>
        </div>
    @endif

    <!-- 3. WIDGET AGENDA TERBARU -->
    @if($agendaList->isNotEmpty())
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
            <div class="flex items-center justify-between mb-4 pb-2.5 border-b border-gray-100">
                <div class="flex items-center gap-2">
                    <span class="w-1.5 h-4 rounded-full bg-brand-600"></span>
                    <h4 class="text-sm font-bold text-gray-900">Agenda Terbaru</h4>
                </div>
                <a href="{{ route('public.agenda') }}" class="text-[11px] font-semibold text-brand-600 hover:underline">Semua</a>
            </div>
            <div class="space-y-3.5">
                @foreach($agendaList as $agenda)
                    @php
                        $ts = !empty($agenda->start_date) ? strtotime($agenda->start_date) : null;
                        $bulanPendek = function_exists('format_bulan_pendek_indo') ? format_bulan_pendek_indo($ts) : ($ts ? date('M', $ts) : '-');
                        $tgl = $ts ? date('d', $ts) : '01';
                        $jam = $ts ? date('H:i', $ts) . ' WITA' : '08:00 WITA';
                    @endphp
                    <div class="flex items-start gap-3 pb-3 border-b border-gray-100 last:border-b-0 last:pb-0">
                        <div class="w-12 rounded-xl overflow-hidden border border-gray-200 text-center shrink-0 shadow-2xs">
                            <div class="bg-brand-600 text-white text-[10px] font-bold uppercase py-0.5 tracking-wider">
                                {{ $bulanPendek }}
                            </div>
                            <div class="bg-white text-gray-900 font-extrabold text-sm py-1">
                                {{ $tgl }}
                            </div>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h5 class="text-xs sm:text-sm font-bold text-gray-900 hover:text-brand-600 transition line-clamp-2 leading-snug">
                                <a href="{{ route('public.agenda') }}">{{ $agenda->title }}</a>
                            </h5>
                            <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-gray-500">
                                <span class="inline-flex items-center gap-1">
                                    <svg class="size-3 text-brand-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <span>{{ $jam }}</span>
                                </span>
                                @if(!empty($agenda->location))
                                    <span class="inline-flex items-center gap-1 truncate max-w-[130px]">
                                        <svg class="size-3 text-brand-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        <span class="truncate">{{ $agenda->location }}</span>
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- 4. WIDGET JAJAK PENDAPAT / POLLING -->
    @if($polling && !empty($polling->options) && $polling->options->isNotEmpty())
        @php
            $pollCookie = request()->cookie('poll_' . $polling->id);
            $hasVoted = !empty($pollCookie);
            $sidebarPollOpts = collect($polling->options)->map(fn ($o) => [
                'id' => (int) $o->id,
                'option_text' => (string) $o->option_text,
                'votes' => (int) $o->votes,
                'percentage' => (int) ($o->percentage ?? 0),
            ])->values();
        @endphp
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs"
             x-data="{
                 showResults: {{ $hasVoted ? 'true' : 'false' }},
                 hasVoted: {{ $hasVoted ? 'true' : 'false' }},
                 options: @js($sidebarPollOpts),
                 totalVotes: {{ (int) ($polling->total_votes ?? 0) }},
                 selectedId: '',
                 submitting: false,
                 statusMsg: @js(session('polling_status') ?: ''),
                 statusErr: false,
                 async submitVote() {
                     if (!this.selectedId) {
                         this.statusErr = true;
                         this.statusMsg = 'Silakan pilih salah satu jawaban terlebih dahulu.';
                         return;
                     }
                     this.submitting = true;
                     this.statusMsg = '';
                     this.statusErr = false;
                     try {
                         const res = await fetch('{{ route('public.polling.submit') }}', {
                             method: 'POST',
                             headers: {
                                 'Content-Type': 'application/json',
                                 'Accept': 'application/json',
                                 'X-Requested-With': 'XMLHttpRequest',
                                 'X-CSRF-TOKEN': '{{ csrf_token() }}'
                             },
                             body: JSON.stringify({
                                 polling_id: {{ (int) $polling->id }},
                                 option_id: Number(this.selectedId)
                             })
                         });
                         const data = await res.json();
                         if (res.ok && data.ok) {
                             this.options = data.options || this.options;
                             this.totalVotes = data.total_votes ?? this.totalVotes;
                             this.hasVoted = true;
                             this.showResults = true;
                             this.statusErr = false;
                             this.statusMsg = data.message || 'Terima kasih atas partisipasi Anda.';
                         } else {
                             this.statusErr = true;
                             this.statusMsg = data.message || 'Gagal mengirim suara. Silakan coba lagi.';
                         }
                     } catch (_) {
                         this.statusErr = true;
                         this.statusMsg = 'Terjadi gangguan jaringan. Silakan coba lagi.';
                     } finally {
                         this.submitting = false;
                     }
                 }
             }">
            <div class="flex items-center gap-2 mb-3 pb-2.5 border-b border-gray-100">
                <span class="w-1.5 h-4 rounded-full bg-brand-600"></span>
                <h4 class="text-sm font-bold text-gray-900">Jajak Pendapat</h4>
            </div>

            <template x-if="statusMsg">
                <div class="mb-3 p-2.5 rounded-xl border text-xs"
                     :class="statusErr ? 'bg-error-50 border-error-200 text-error-700' : 'bg-brand-50 border-brand-200 text-brand-700'"
                     x-text="statusMsg"></div>
            </template>

            <p class="text-xs sm:text-sm font-semibold text-gray-800 leading-snug mb-3.5">
                {{ $polling->question }}
            </p>

            <!-- Form Vote -->
            <div x-show="!showResults">
                <form action="{{ route('public.polling.submit') }}" method="POST" @submit.prevent="submitVote()" class="space-y-2.5">
                    @csrf
                    <input type="hidden" name="polling_id" value="{{ $polling->id }}">
                    <template x-for="opt in options" :key="opt.id">
                        <label class="flex items-center gap-2.5 p-2 rounded-xl border border-gray-200 hover:border-brand-300 hover:bg-gray-50/60 cursor-pointer transition text-xs sm:text-sm text-gray-700">
                            <input type="radio" name="option_id" :value="opt.id" x-model="selectedId" :disabled="submitting" class="text-brand-600 focus:ring-brand-500">
                            <span x-text="opt.option_text"></span>
                        </label>
                    </template>
                    <div class="pt-2 flex items-center gap-2">
                        <button type="submit" :disabled="submitting" class="flex-1 py-2 px-3 rounded-xl bg-brand-600 hover:bg-brand-700 disabled:opacity-50 text-white text-xs font-semibold shadow-theme-xs transition cursor-pointer">
                            <span x-show="!submitting">Kirim Vote</span>
                            <span x-show="submitting" x-cloak>Mengirim...</span>
                        </button>
                        <button type="button" @click="showResults = true" class="py-2 px-3 rounded-xl border border-gray-200 hover:bg-gray-50 text-gray-700 text-xs font-medium transition cursor-pointer">
                            Lihat Hasil
                        </button>
                    </div>
                </form>
            </div>

            <!-- Hasil Polling -->
            <div x-show="showResults" x-cloak class="space-y-3">
                <template x-for="opt in options" :key="'res-' + opt.id">
                    <div>
                        <div class="flex items-center justify-between text-xs text-gray-700 font-medium mb-1">
                            <span x-text="opt.option_text"></span>
                            <span class="font-bold text-brand-600" x-text="opt.percentage + '% (' + opt.votes + ')'"></span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-gray-100 overflow-hidden">
                            <div class="h-full bg-brand-600 rounded-full transition-all duration-500" :style="'width: ' + opt.percentage + '%'"></div>
                        </div>
                    </div>
                </template>
                <div class="pt-3 border-t border-gray-100 flex items-center justify-between text-xs">
                    <span class="text-gray-500">Total: <strong x-text="totalVotes + ' suara'"></strong></span>
                    <button type="button" x-show="!hasVoted" @click="showResults = false" class="text-brand-600 font-medium hover:underline cursor-pointer">
                        Kembali ke Vote
                    </button>
                    <span x-show="hasVoted" x-cloak class="text-success-600 font-semibold inline-flex items-center gap-1">
                        <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        Sudah memilih
                    </span>
                </div>
            </div>
        </div>
    @endif

    <!-- 5. WIDGET TAUTAN TERKAIT -->
    @if($links->isNotEmpty())
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
            <div class="flex items-center gap-2 mb-3 pb-2.5 border-b border-gray-100">
                <span class="w-1.5 h-4 rounded-full bg-brand-600"></span>
                <h4 class="text-sm font-bold text-gray-900">Tautan Terkait</h4>
            </div>
            <ul class="divide-y divide-gray-100 text-xs sm:text-sm">
                @foreach($links as $link)
                    <li class="py-2.5 first:pt-1 last:pb-0">
                        <a href="{{ $link->link_url }}" target="_blank" rel="noopener noreferrer" class="group flex items-center justify-between text-gray-700 hover:text-brand-600 transition">
                            <span class="font-medium group-hover:translate-x-0.5 transition-transform flex items-center gap-2">
                                <svg class="size-3.5 text-gray-400 group-hover:text-brand-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                                <span>{{ $link->link_title }}</span>
                            </span>
                            <svg class="size-3 text-gray-400 group-hover:text-brand-600 shrink-0 opacity-60 group-hover:opacity-100" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- 6. WIDGET KATEGORI -->
    @if($categories->isNotEmpty())
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
            <div class="flex items-center gap-2 mb-3 pb-2.5 border-b border-gray-100">
                <span class="w-1.5 h-4 rounded-full bg-brand-600"></span>
                <h4 class="text-sm font-bold text-gray-900">Kategori</h4>
            </div>
            <ul class="divide-y divide-gray-100 text-xs sm:text-sm">
                @foreach($categories as $cat)
                    <li class="py-2.5 first:pt-1 last:pb-0">
                        <a href="{{ url('berita?keyword=' . urlencode($cat->name)) }}" class="group flex items-center justify-between text-gray-700 hover:text-brand-600 transition">
                            <span class="font-medium group-hover:translate-x-0.5 transition-transform flex items-center gap-2">
                                <span class="size-1.5 rounded-full bg-brand-500"></span>
                                <span>{{ $cat->name }}</span>
                            </span>
                            <svg class="size-3.5 text-gray-400 group-hover:text-brand-600 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- 7. WIDGET BERITA TERPOPULER / TERBARU -->
    @if($recentPosts->isNotEmpty())
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
            <div class="flex items-center gap-2 mb-4 pb-2.5 border-b border-gray-100">
                <span class="w-1.5 h-4 rounded-full bg-brand-600"></span>
                <h4 class="text-sm font-bold text-gray-900">Berita Terpopuler</h4>
            </div>
            <div class="space-y-3.5">
                @foreach($recentPosts->take(5) as $rpost)
                    @php
                        $rThumb = $rpost->thumbnail ? $imageFor($rpost->thumbnail) : null;
                        $rUrl = url(($rpost->type ?? 'berita') . '/' . $rpost->slug);
                        $rDate = format_tanggal_indo($rpost->published_at);
                    @endphp
                    <div class="flex items-center gap-3 pb-3 border-b border-gray-100 last:border-b-0 last:pb-0 group">
                        @if($rThumb)
                            <a href="{{ $rUrl }}" class="w-16 h-16 rounded-xl overflow-hidden bg-gray-100 shrink-0 block border border-gray-100">
                                <img src="{{ $rThumb }}" alt="{{ $rpost->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy">
                            </a>
                        @endif
                        <div class="flex-1 min-w-0">
                            <span class="text-[10px] font-semibold text-brand-600 block mb-0.5 uppercase tracking-wider">
                                {{ $rDate }}
                            </span>
                            <h5 class="text-xs sm:text-sm font-bold text-gray-900 group-hover:text-brand-600 transition line-clamp-2 leading-snug">
                                <a href="{{ $rUrl }}">{{ $rpost->title }}</a>
                            </h5>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</aside>
