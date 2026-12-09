@extends('layouts.public')

@php
    $schoolName = data_get($school, 'nama_sekolah', data_get($settings, 'site_name', 'SMA Negeri Benlutu'));
    $imageFor = fn ($path) => $path ? upload_url($path) : null;
@endphp

@section('content')
    <!-- 1. HERO SLIDER CAROUSEL (Responsive aspect/height — supports Image, YouTube, and Uploaded Video) -->
    @php
        $sliderCount = count($sliders);
        $hasMultipleSlides = $sliderCount > 1;
        $hasYoutubeSlide = false;
        $hasVideoSlide = false;
        foreach ($sliders as $_sl) {
            $_t = strtolower(trim((string) ($_sl->media_type ?? '')));
            if (! in_array($_t, ['image', 'youtube', 'video'], true)) {
                $_t = ! empty($_sl->video_file) ? 'video' : (! empty($_sl->video_url) ? 'youtube' : 'image');
            }
            if ($_t === 'youtube' && ! empty($_sl->video_url) && getYouTubeId($_sl->video_url) !== '') {
                $hasYoutubeSlide = true;
            } elseif ($_t === 'video' && ! empty($_sl->video_file)) {
                $hasVideoSlide = true;
            }
        }
        $hasMediaVideo = $hasYoutubeSlide || $hasVideoSlide;
    @endphp
    <script>
        window.heroSliderComponent = function (config) {
            return {
                heroSwiper: null,
                hasMultipleSlides: Boolean(config.hasMultipleSlides),
                hasYoutubeSlide: Boolean(config.hasYoutubeSlide),
                hasMediaVideo: Boolean(config.hasMediaVideo),
                schoolName: config.schoolName || '',
                videoModalOpen: false,
                videoModalType: '',
                videoModalSrc: '',
                videoModalTitle: '',
                ytEntries: [],
                mediaFallbackTimer: null,

                initHero() {
                    this.$nextTick(() => {
                        if (typeof Swiper === 'undefined' || !this.$refs.heroContainer) return;
                        const self = this;
                        /* Use rewind instead of loop when video/YouTube slides exist so Swiper never detaches/reloads iframe DOM nodes */
                        const useLoop = this.hasMultipleSlides && !this.hasMediaVideo;
                        const useRewind = this.hasMultipleSlides && this.hasMediaVideo;

                        this.heroSwiper = new Swiper(this.$refs.heroContainer, {
                            loop: useLoop,
                            rewind: useRewind,
                            speed: 800,
                            autoplay: this.hasMultipleSlides ? {
                                delay: 6000,
                                disableOnInteraction: false,
                            } : false,
                            pagination: {
                                el: this.$refs.heroPagination,
                                clickable: true,
                            },
                            navigation: {
                                nextEl: this.$refs.heroNext,
                                prevEl: this.$refs.heroPrev,
                            },
                            on: {
                                init(swiper) {
                                    self.heroSwiper = swiper;
                                    self.syncSlideMedia(true);
                                },
                                slideChange(swiper) {
                                    self.heroSwiper = swiper;
                                    const active = self.getActiveSlide();
                                    const type = active ? (active.dataset.slideType || 'image') : 'image';
                                    if ((type === 'youtube' || type === 'video') && swiper.autoplay) {
                                        swiper.autoplay.stop();
                                    }
                                },
                                slideChangeTransitionEnd(swiper) {
                                    self.heroSwiper = swiper;
                                    self.syncSlideMedia(true);
                                },
                            },
                        });

                        this.bindHtmlVideos();
                        if (this.hasYoutubeSlide) {
                            this.loadYouTubeApiAndMount();
                        }
                        setTimeout(() => this.syncSlideMedia(true), 120);
                    });
                },

                getActiveSlide() {
                    if (!this.$refs.heroContainer) return null;
                    return this.$refs.heroContainer.querySelector('.swiper-slide-active');
                },

                clearFallbackTimer() {
                    if (this.mediaFallbackTimer) {
                        clearTimeout(this.mediaFallbackTimer);
                        this.mediaFallbackTimer = null;
                    }
                },

                advanceSlide() {
                    if (!this.heroSwiper || !this.hasMultipleSlides || this.videoModalOpen) return;
                    this.clearFallbackTimer();
                    if (this.heroSwiper.isEnd && !this.heroSwiper.params.loop) {
                        this.heroSwiper.slideTo(0);
                    } else {
                        this.heroSwiper.slideNext();
                    }
                },

                bindHtmlVideos() {
                    if (!this.$refs.heroContainer) return;
                    const slides = this.$refs.heroContainer.querySelectorAll('.swiper-slide[data-slide-type="video"]');
                    slides.forEach((slide) => {
                        const vid = slide.querySelector('video.hero-slide-video');
                        if (!vid || vid.dataset.boundEnded === '1') return;
                        vid.dataset.boundEnded = '1';
                        vid.loop = !this.hasMultipleSlides;
                        vid.addEventListener('playing', () => {
                            if (slide.classList.contains('swiper-slide-active')) {
                                this.clearFallbackTimer();
                            }
                        });
                        vid.addEventListener('ended', () => {
                            if (this.hasMultipleSlides && slide.classList.contains('swiper-slide-active') && !this.videoModalOpen) {
                                this.advanceSlide();
                            }
                        });
                        vid.addEventListener('error', () => {
                            if (this.hasMultipleSlides && slide.classList.contains('swiper-slide-active') && !this.videoModalOpen) {
                                this.clearFallbackTimer();
                                this.mediaFallbackTimer = setTimeout(() => this.advanceSlide(), 5000);
                            }
                        });
                    });
                },

                loadYouTubeApiAndMount() {
                    const mountAll = () => this.mountYouTubePlayers();
                    if (window.YT && typeof window.YT.Player === 'function') {
                        mountAll();
                        return;
                    }
                    window.__heroYtCallbacks = window.__heroYtCallbacks || [];
                    window.__heroYtCallbacks.push(mountAll);

                    if (!window.__heroYtHooked) {
                        window.__heroYtHooked = true;
                        const prevReady = window.onYouTubeIframeAPIReady;
                        window.onYouTubeIframeAPIReady = function () {
                            if (typeof prevReady === 'function') {
                                try { prevReady(); } catch (_) {}
                            }
                            const q = window.__heroYtCallbacks || [];
                            window.__heroYtCallbacks = [];
                            q.forEach((fn) => {
                                try { fn(); } catch (_) {}
                            });
                        };
                    }

                    if (!document.querySelector('script[src*="youtube.com/iframe_api"]')) {
                        const tag = document.createElement('script');
                        tag.src = 'https://www.youtube.com/iframe_api';
                        tag.async = true;
                        document.head.appendChild(tag);
                    }
                },

                mountYouTubePlayers() {
                    if (!this.$refs.heroContainer || !window.YT || typeof window.YT.Player !== 'function') return;
                    const targets = this.$refs.heroContainer.querySelectorAll('.swiper-slide[data-slide-type="youtube"] .hero-yt-target');
                    targets.forEach((target) => {
                        if (target.dataset.ytMounted === '1') return;
                        target.dataset.ytMounted = '1';
                        const slide = target.closest('.swiper-slide');
                        const videoId = target.dataset.ytId || '';
                        if (!slide || !videoId) return;

                        const entry = { slide, player: null, ready: false };
                        this.ytEntries.push(entry);

                        const playerVars = {
                            autoplay: 0,
                            mute: 1,
                            controls: 0,
                            rel: 0,
                            modestbranding: 1,
                            playsinline: 1,
                            iv_load_policy: 3,
                            disablekb: 1,
                            fs: 0,
                            enablejsapi: 1,
                            origin: window.location.origin,
                        };
                        if (!this.hasMultipleSlides) {
                            playerVars.loop = 1;
                            playerVars.playlist = videoId;
                        }

                        entry.player = new window.YT.Player(target, {
                            videoId: videoId,
                            width: '100%',
                            height: '100%',
                            playerVars: playerVars,
                            events: {
                                onReady: (ev) => {
                                    entry.ready = true;
                                    try {
                                        const iframe = ev.target.getIframe();
                                        if (iframe) {
                                            iframe.className = 'w-full h-full border-0 pointer-events-none';
                                            iframe.setAttribute('title', target.dataset.ytTitle || this.schoolName);
                                        }
                                        ev.target.mute();
                                    } catch (_) {}

                                    if (slide.classList.contains('swiper-slide-active') && !this.videoModalOpen) {
                                        this.playYouTubeEntry(entry, true);
                                    } else {
                                        try { ev.target.pauseVideo(); } catch (_) {}
                                    }
                                },
                                onStateChange: (ev) => {
                                    if (!slide.classList.contains('swiper-slide-active') || this.videoModalOpen) {
                                        return;
                                    }
                                    const st = window.YT ? window.YT.PlayerState : { ENDED: 0, PLAYING: 1, BUFFERING: 3 };
                                    if (ev.data === st.PLAYING || ev.data === st.BUFFERING) {
                                        /* Video is actively playing/loading: cancel startup watchdog so it finishes completely */
                                        this.clearFallbackTimer();
                                        if (this.hasMultipleSlides && this.heroSwiper && this.heroSwiper.autoplay) {
                                            this.heroSwiper.autoplay.stop();
                                        }
                                    } else if (ev.data === st.ENDED) {
                                        if (this.hasMultipleSlides) {
                                            this.advanceSlide();
                                        }
                                    }
                                },
                                onError: () => {
                                    if (this.hasMultipleSlides && slide.classList.contains('swiper-slide-active') && !this.videoModalOpen) {
                                        this.clearFallbackTimer();
                                        this.mediaFallbackTimer = setTimeout(() => this.advanceSlide(), 5000);
                                    }
                                },
                            },
                        });
                    });
                },

                playYouTubeEntry(entry, fromStart) {
                    if (!entry || !entry.ready || !entry.player) return;
                    try {
                        entry.player.mute();
                        if (fromStart && typeof entry.player.seekTo === 'function') {
                            entry.player.seekTo(0, true);
                        }
                        entry.player.playVideo();
                    } catch (_) {}
                },

                syncSlideMedia(restartMedia) {
                    if (!this.$refs.heroContainer) return;
                    this.clearFallbackTimer();

                    const activeSlide = this.getActiveSlide();
                    const slides = this.$refs.heroContainer.querySelectorAll('.swiper-slide');

                    /* Pause all inactive HTML5 videos */
                    slides.forEach((slide) => {
                        const vid = slide.querySelector('video.hero-slide-video');
                        if (!vid) return;
                        if (slide !== activeSlide || this.videoModalOpen) {
                            vid.pause();
                        }
                    });

                    /* Pause all inactive YouTube players */
                    this.ytEntries.forEach((entry) => {
                        if (!entry.ready || !entry.player) return;
                        if (entry.slide !== activeSlide || this.videoModalOpen) {
                            try { entry.player.pauseVideo(); } catch (_) {}
                        }
                    });

                    if (this.videoModalOpen) {
                        if (this.heroSwiper && this.heroSwiper.autoplay) {
                            this.heroSwiper.autoplay.stop();
                        }
                        return;
                    }

                    const activeType = activeSlide ? (activeSlide.dataset.slideType || 'image') : 'image';

                    if (activeType === 'youtube') {
                        /* Hold slide until YouTube video finishes playing */
                        if (this.hasMultipleSlides && this.heroSwiper && this.heroSwiper.autoplay) {
                            this.heroSwiper.autoplay.stop();
                        }
                        const entry = this.ytEntries.find((e) => e.slide === activeSlide);
                        if (entry && entry.ready) {
                            this.playYouTubeEntry(entry, Boolean(restartMedia));
                        }
                        /* Safety startup watchdog: only fires if YouTube fails to start within 12s (blocked/offline) */
                        if (this.hasMultipleSlides) {
                            this.mediaFallbackTimer = setTimeout(() => {
                                const current = this.getActiveSlide();
                                if (current !== activeSlide || this.videoModalOpen) return;
                                const activeEntry = this.ytEntries.find((e) => e.slide === activeSlide);
                                let state = -1;
                                try {
                                    if (activeEntry && activeEntry.ready && activeEntry.player && typeof activeEntry.player.getPlayerState === 'function') {
                                        state = activeEntry.player.getPlayerState();
                                    }
                                } catch (_) {}
                                if (state !== 1 && state !== 3) {
                                    this.advanceSlide();
                                }
                            }, 12000);
                        }
                        return;
                    }

                    if (activeType === 'video') {
                        /* Hold slide until uploaded video finishes playing */
                        if (this.hasMultipleSlides && this.heroSwiper && this.heroSwiper.autoplay) {
                            this.heroSwiper.autoplay.stop();
                        }
                        const vid = activeSlide ? activeSlide.querySelector('video.hero-slide-video') : null;
                        if (vid) {
                            if (restartMedia) {
                                try { vid.currentTime = 0; } catch (_) {}
                            }
                            const playPromise = vid.play();
                            if (playPromise && typeof playPromise.catch === 'function') {
                                playPromise.catch(() => {
                                    if (this.hasMultipleSlides) {
                                        this.mediaFallbackTimer = setTimeout(() => this.advanceSlide(), 6000);
                                    }
                                });
                            }
                        }
                        return;
                    }

                    /* Image slide: use standard Swiper autoplay interval */
                    if (this.hasMultipleSlides && this.heroSwiper && this.heroSwiper.autoplay) {
                        this.heroSwiper.autoplay.start();
                    }
                },

                toggleSlideMute(ev) {
                    const slide = ev.currentTarget.closest('.swiper-slide');
                    if (!slide) return;
                    const vid = slide.querySelector('video.hero-slide-video');
                    if (!vid) return;
                    vid.muted = !vid.muted;
                    ev.currentTarget.setAttribute('data-muted', vid.muted ? '1' : '0');
                    const label = ev.currentTarget.querySelector('[data-mute-label]');
                    if (label) label.textContent = vid.muted ? 'Suara Mati' : 'Suara Aktif';
                },

                openVideoModal(type, src, title) {
                    if (!src) return;
                    this.videoModalType = type;
                    this.videoModalSrc = src;
                    this.videoModalTitle = title || this.schoolName;
                    this.videoModalOpen = true;
                    this.syncSlideMedia(false);
                },

                closeVideoModal() {
                    this.videoModalOpen = false;
                    this.videoModalType = '';
                    this.videoModalSrc = '';
                    this.videoModalTitle = '';
                    this.$nextTick(() => this.syncSlideMedia(false));
                },
            };
        };
    </script>
    <section class="public-hero-carousel relative overflow-hidden bg-slate-950 w-full h-[230px] sm:h-[420px] md:h-[520px] lg:h-[640px] xl:h-[calc(100vh-148px)] max-h-[820px]"
        x-data="heroSliderComponent({
            hasMultipleSlides: {{ $hasMultipleSlides ? 'true' : 'false' }},
            hasYoutubeSlide: {{ $hasYoutubeSlide ? 'true' : 'false' }},
            hasMediaVideo: {{ $hasMediaVideo ? 'true' : 'false' }},
            schoolName: @js($schoolName)
        })"
        x-init="initHero()">
        <div class="swiper h-full w-full" x-ref="heroContainer">
            <div class="swiper-wrapper h-full">
                @forelse($sliders as $slider)
                    @php
                        $hasTitle = !empty(trim((string)$slider->title));
                        $hasDesc = !empty(trim((string)$slider->description));
                        $hasCaption = $hasTitle || $hasDesc;

                        $slideType = strtolower(trim((string) ($slider->media_type ?? '')));
                        if (! in_array($slideType, ['image', 'youtube', 'video'], true)) {
                            if (! empty($slider->video_file)) {
                                $slideType = 'video';
                            } elseif (! empty($slider->video_url)) {
                                $slideType = 'youtube';
                            } else {
                                $slideType = 'image';
                            }
                        }

                        $posterSrc = ! empty($slider->image) ? $imageFor($slider->image) : null;
                        $videoSrc = ($slideType === 'video' && ! empty($slider->video_file)) ? $imageFor($slider->video_file) : null;
                        $ytId = ($slideType === 'youtube' && ! empty($slider->video_url)) ? getYouTubeId($slider->video_url) : '';
                        $ytThumb = $ytId !== '' ? "https://i.ytimg.com/vi/{$ytId}/hqdefault.jpg" : null;
                        $ytModalEmbed = $ytId !== ''
                            ? "https://www.youtube.com/embed/{$ytId}?autoplay=1&rel=0&modestbranding=1"
                            : null;
                        $resolvedSlideType = ($slideType === 'video' && $videoSrc)
                            ? 'video'
                            : (($slideType === 'youtube' && $ytId !== '') ? 'youtube' : 'image');
                    @endphp
                    <div class="swiper-slide relative h-full w-full flex items-end sm:items-center text-white bg-slate-900 overflow-hidden"
                         data-slide-type="{{ $resolvedSlideType }}"
                         @if($resolvedSlideType === 'youtube') data-yt-id="{{ $ytId }}" @endif>
                        @if($resolvedSlideType === 'video')
                            <video src="{{ $videoSrc }}"
                                @if($posterSrc) poster="{{ $posterSrc }}" @endif
                                muted @if(!$hasMultipleSlides) autoplay loop @endif playsinline preload="metadata"
                                class="hero-slide-video absolute inset-0 w-full h-full object-cover object-center"></video>
                        @elseif($resolvedSlideType === 'youtube')
                            @if($posterSrc || $ytThumb)
                                <img src="{{ $posterSrc ?: $ytThumb }}" alt="{{ $slider->title ?? $schoolName }}" class="absolute inset-0 w-full h-full object-cover object-center">
                            @endif
                            <div class="absolute inset-0 overflow-hidden pointer-events-none">
                                <div class="hero-yt-box absolute top-1/2 start-1/2 -translate-x-1/2 rtl:translate-x-1/2 -translate-y-1/2 w-[177.78vh] min-w-full h-[56.25vw] min-h-full">
                                    <div class="hero-yt-target w-full h-full" data-yt-id="{{ $ytId }}" data-yt-title="{{ $slider->title ?: $schoolName }}"></div>
                                </div>
                            </div>
                        @elseif($posterSrc)
                            <img src="{{ $posterSrc }}" alt="{{ $slider->title ?? $schoolName }}" class="absolute inset-0 w-full h-full object-cover object-center">
                        @endif

                        @if($hasCaption)
                            <!-- Gentle bottom gradient on mobile (keeps banner graphic clear) & prestigious left gradient on desktop -->
                            <div class="absolute inset-0 bg-gradient-to-t from-[#071b4d]/85 via-[#071b4d]/30 to-transparent sm:bg-gradient-to-r sm:from-[#071b4d]/90 sm:via-[#0b3d91]/60 sm:to-transparent"></div>
                            <div class="public-container relative z-10 pb-8 pt-4 sm:py-16 max-w-4xl">
                                <span class="inline-flex items-center gap-1.5 sm:gap-2 px-2.5 sm:px-3.5 py-0.5 sm:py-1 rounded-full text-[10px] sm:text-xs font-extrabold bg-warning-400/20 backdrop-blur-md text-warning-300 border border-warning-400/40 mb-2 sm:mb-4" data-aos="fade-down">
                                    <span class="w-1.5 h-1.5 sm:w-2 sm:h-2 rounded-full bg-warning-400 animate-pulse"></span>
                                    {{ $schoolName }} &bull; {{ data_get($school, 'motto', 'Ilmu Untuk Masa Depanku') }}
                                </span>
                                @if($hasTitle)
                                    <h1 class="text-xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight text-white leading-tight drop-shadow-md" data-aos="fade-up">
                                        {{ $slider->title }}
                                    </h1>
                                @endif
                                @if($hasDesc)
                                    <p class="mt-1.5 sm:mt-4 text-xs sm:text-lg text-slate-100/90 line-clamp-2 sm:line-clamp-3 max-w-2xl leading-relaxed drop-shadow-sm" data-aos="fade-up" data-aos-delay="100">
                                        {{ $slider->description }}
                                    </p>
                                @endif
                                @if(($slider->button_1_text && $slider->button_1_url) || ($slider->button_2_text && $slider->button_2_url))
                                    <div class="mt-3 sm:mt-8 flex flex-wrap items-center gap-2 sm:gap-3" data-aos="fade-up" data-aos-delay="200">
                                        @if($slider->button_1_text && $slider->button_1_url)
                                            <a href="{{ str_starts_with($slider->button_1_url, 'http') ? $slider->button_1_url : url(ltrim($slider->button_1_url, '/')) }}" class="inline-flex items-center gap-1.5 sm:gap-2 px-3.5 sm:px-6 py-1.5 sm:py-3 rounded-xl text-xs sm:text-sm font-extrabold text-[#071b4d] bg-warning-400 hover:bg-warning-300 transition-all shadow-md">
                                                <span>{{ $slider->button_1_text }}</span>
                                                <span>→</span>
                                            </a>
                                        @endif
                                        @if($slider->button_2_text && $slider->button_2_url)
                                            <a href="{{ str_starts_with($slider->button_2_url, 'http') ? $slider->button_2_url : url(ltrim($slider->button_2_url, '/')) }}" class="inline-flex items-center gap-1.5 sm:gap-2 px-3.5 sm:px-6 py-1.5 sm:py-3 rounded-xl text-xs sm:text-sm font-semibold text-white bg-white/12 hover:bg-white/22 backdrop-blur-md border border-white/25 transition-all">
                                                <span>{{ $slider->button_2_text }}</span>
                                            </a>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @elseif(!empty($slider->link))
                            <a href="{{ str_starts_with($slider->link, 'http') ? $slider->link : url(ltrim($slider->link, '/')) }}" class="absolute inset-0 z-10" aria-label="Lihat Informasi"></a>
                        @endif

                        @if($resolvedSlideType === 'video')
                            <div class="absolute bottom-9 sm:bottom-6 end-3 sm:end-8 z-20 flex items-center gap-2">
                                <button type="button" @click.stop="toggleSlideMute($event)" data-muted="1"
                                    class="inline-flex items-center gap-1.5 rounded-full bg-black/55 hover:bg-black/75 border border-white/25 px-3 py-1.5 text-[11px] sm:text-xs font-semibold text-white backdrop-blur-md transition cursor-pointer">
                                    <svg class="size-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5L6 9H2v6h4l5 4V5zm8.07 2.93a10 10 0 010 14.14M15.54 8.46a5 5 0 010 7.07"/></svg>
                                    <span data-mute-label>Suara Mati</span>
                                </button>
                                <button type="button" @click.stop="openVideoModal('video', @js($videoSrc), @js($slider->title ?: $schoolName))"
                                    class="inline-flex items-center gap-1.5 rounded-full bg-warning-400 hover:bg-warning-300 px-3 py-1.5 text-[11px] sm:text-xs font-extrabold text-slate-950 shadow-md transition cursor-pointer">
                                    <svg class="size-3.5 shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                    <span>Putar Video</span>
                                </button>
                            </div>
                        @elseif($resolvedSlideType === 'youtube' && $ytModalEmbed)
                            <div class="absolute bottom-9 sm:bottom-6 end-3 sm:end-8 z-20">
                                <button type="button" @click.stop="openVideoModal('youtube', @js($ytModalEmbed), @js($slider->title ?: $schoolName))"
                                    class="inline-flex items-center gap-1.5 rounded-full bg-black/65 hover:bg-error-600 border border-white/25 px-3.5 py-1.5 text-[11px] sm:text-xs font-bold text-white backdrop-blur-md shadow-md transition cursor-pointer">
                                    <svg class="size-3.5 shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                    <span>Tonton Video</span>
                                </button>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="swiper-slide relative h-full w-full flex items-center text-white bg-slate-900" data-slide-type="image">
                        <div class="public-container relative z-10 py-12 sm:py-24">
                            <h1 class="text-2xl sm:text-6xl font-extrabold text-white">{{ $schoolName }}</h1>
                            <p class="mt-2 sm:mt-4 text-sm sm:text-lg text-slate-200">{{ data_get($settings, 'site_description', '') }}</p>
                        </div>
                    </div>
                @endforelse
            </div>

            <!-- TailAdmin Carousel Navigation Controls -->
            <div x-ref="heroPrev" class="swiper-button-prev !hidden sm:!flex" aria-label="Slide Sebelumnya"></div>
            <div x-ref="heroNext" class="swiper-button-next !hidden sm:!flex" aria-label="Slide Selanjutnya"></div>
            <!-- Pagination Bullets (cleanly docked at bottom of slide) -->
            <div x-ref="heroPagination" class="swiper-pagination !bottom-2.5 sm:!bottom-5"></div>
        </div>

        <!-- Full Video Player Modal (YouTube & Uploaded Video with Sound & Controls) -->
        <template x-teleport="body">
            <div x-cloak x-show="videoModalOpen" @keydown.escape.window="closeVideoModal()" @click.self="closeVideoModal()"
                 class="fixed inset-0 z-99999 flex items-center justify-center p-4 bg-black/90 backdrop-blur-xs">
                <div class="relative w-full max-w-4xl rounded-2xl overflow-hidden bg-slate-950 shadow-2xl border border-white/15" @click.stop>
                    <div class="flex items-center justify-between gap-3 px-4 py-3 border-b border-white/10">
                        <span class="text-xs sm:text-sm font-bold text-white truncate" x-text="videoModalTitle"></span>
                        <button type="button" @click="closeVideoModal()" class="p-1.5 rounded-full bg-white/10 hover:bg-white/20 text-white transition cursor-pointer" aria-label="Tutup Video">
                            <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <template x-if="videoModalOpen && videoModalType === 'video' && videoModalSrc !== ''">
                        <video :src="videoModalSrc" controls autoplay playsinline class="w-full max-h-[80vh] bg-black"></video>
                    </template>
                    <template x-if="videoModalOpen && videoModalType === 'youtube' && videoModalSrc !== ''">
                        <iframe :src="videoModalSrc" :title="videoModalTitle" class="w-full aspect-video max-h-[80vh] bg-black border-0" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen></iframe>
                    </template>
                </div>
            </div>
        </template>
    </section>

    @if(isset($quotes) && $quotes->isNotEmpty())
        <style>
            @keyframes quote-marquee {
                0% { transform: translateX(0); }
                100% { transform: translateX(-50%); }
            }
            .quote-marquee-track {
                display: inline-flex;
                width: max-content;
                animation: quote-marquee 38s linear infinite;
            }
            .quote-marquee-wrap:hover .quote-marquee-track {
                animation-play-state: paused;
            }
        </style>
        <div class="quote-marquee-wrap relative z-20 bg-[#071b4d] border-t border-warning-400/35 text-white">
            <div class="public-container flex items-center gap-3 py-2.5">
                <span class="shrink-0 inline-flex items-center gap-1.5 rounded-full bg-warning-400 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-[#071b4d] shadow-xs">
                    Kutipan
                </span>
                <div class="relative flex-1 overflow-hidden">
                    <div class="quote-marquee-track items-center gap-10 whitespace-nowrap text-xs sm:text-sm">
                        @for($loopCopy = 0; $loopCopy < 2; $loopCopy++)
                            @foreach($quotes as $q)
                                <span class="inline-flex items-center gap-2 text-white/95">
                                    <span class="italic">&ldquo;{{ trim(strip_tags($q->quote ?? $q->content ?? '')) }}&rdquo;</span>
                                    @if(!empty($q->author))
                                        <strong class="font-semibold text-brand-300">&mdash; {{ $q->author }}</strong>
                                    @endif
                                    <span class="ms-4 text-white/30">&bull;</span>
                                </span>
                            @endforeach
                        @endfor
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- 2. STATS BAND (Prestigious Navy & Gold Strip) -->
    <div class="public-gold-bar h-1 w-full"></div>
    <section class="public-navy-bg relative text-white py-8 sm:py-10 border-b border-white/10">
        <div class="public-container">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-6">
                <a href="{{ route('public.students.index') }}" class="flex items-center gap-4 rounded-2xl bg-white/10 hover:bg-white/16 border border-white/15 hover:border-warning-400/50 p-5 backdrop-blur-sm transition-all group" data-aos="fade-up">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-warning-400/20 text-warning-300 border border-warning-400/35 group-hover:scale-105 transition-transform">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/></svg>
                    </span>
                    <div class="text-start">
                        <div class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">{{ number_format($stats['students'], 0, ',', '.') }}</div>
                        <div class="text-xs font-semibold text-warning-200/90 uppercase tracking-wider">Peserta Didik Aktif</div>
                    </div>
                </a>
                <a href="{{ route('public.staff') }}" class="flex items-center gap-4 rounded-2xl bg-white/10 hover:bg-white/16 border border-white/15 hover:border-warning-400/50 p-5 backdrop-blur-sm transition-all group" data-aos="fade-up" data-aos-delay="100">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-warning-400/20 text-warning-300 border border-warning-400/35 group-hover:scale-105 transition-transform">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </span>
                    <div class="text-start">
                        <div class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">{{ number_format($stats['staff'], 0, ',', '.') }}</div>
                        <div class="text-xs font-semibold text-warning-200/90 uppercase tracking-wider">Guru &amp; Tenaga Kependidikan</div>
                    </div>
                </a>
                <a href="{{ route('public.statistics') }}" class="flex items-center gap-4 rounded-2xl bg-white/10 hover:bg-white/16 border border-white/15 hover:border-warning-400/50 p-5 backdrop-blur-sm transition-all group" data-aos="fade-up" data-aos-delay="200">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-warning-400/20 text-warning-300 border border-warning-400/35 group-hover:scale-105 transition-transform">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    </span>
                    <div class="text-start">
                        <div class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">{{ number_format($stats['classes'], 0, ',', '.') }}</div>
                        <div class="text-xs font-semibold text-warning-200/90 uppercase tracking-wider">Rombongan Belajar</div>
                    </div>
                </a>
            </div>
        </div>
    </section>

    <!-- 2B. LAYANAN CEPAT PENGUNJUNG & EKOSISTEM DIGITAL -->
    <section class="py-7 bg-white border-b border-slate-200/80 shadow-xs">
        <div class="public-container">
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4" data-aos="fade-up">
                <a href="{{ route('public.ppdb') }}" class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-slate-50/70 hover:bg-[#eff4ff] hover:border-[#0b3d91]/40 p-3.5 transition-all group no-underline">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#0b3d91] text-warning-300 shadow-xs group-hover:scale-105 transition-transform">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </span>
                    <div class="min-w-0 text-start">
                        <div class="text-xs sm:text-sm font-bold text-[#071b4d] group-hover:text-[#0b3d91] truncate">PPDB Online</div>
                        <div class="text-[11px] text-slate-500 truncate">Daftar &amp; cek seleksi</div>
                    </div>
                </a>
                <a href="{{ route('public.announcements') }}" class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-slate-50/70 hover:bg-[#eff4ff] hover:border-[#0b3d91]/40 p-3.5 transition-all group no-underline">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-warning-400 text-[#071b4d] shadow-xs group-hover:scale-105 transition-transform">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                    </span>
                    <div class="min-w-0 text-start">
                        <div class="text-xs sm:text-sm font-bold text-[#071b4d] group-hover:text-[#0b3d91] truncate">Pengumuman</div>
                        <div class="text-[11px] text-slate-500 truncate">Info resmi sekolah</div>
                    </div>
                </a>
                <a href="{{ route('public.downloads') }}" class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-slate-50/70 hover:bg-[#eff4ff] hover:border-[#0b3d91]/40 p-3.5 transition-all group no-underline">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white shadow-xs group-hover:scale-105 transition-transform">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    </span>
                    <div class="min-w-0 text-start">
                        <div class="text-xs sm:text-sm font-bold text-[#071b4d] group-hover:text-[#0b3d91] truncate">Unduhan</div>
                        <div class="text-[11px] text-slate-500 truncate">Formulir &amp; dokumen</div>
                    </div>
                </a>
                <a href="{{ route('public.download_apk') }}" class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-slate-50/70 hover:bg-[#eff4ff] hover:border-[#0b3d91]/40 p-3.5 transition-all group no-underline">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#071b4d] text-warning-300 shadow-xs group-hover:scale-105 transition-transform">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    </span>
                    <div class="min-w-0 text-start">
                        <div class="text-xs sm:text-sm font-bold text-[#071b4d] group-hover:text-[#0b3d91] truncate">Portal Mobile</div>
                        <div class="text-[11px] text-slate-500 truncate">Unduh APK Android</div>
                    </div>
                </a>
                <a href="{{ route('public.contact') }}" class="col-span-2 sm:col-span-1 flex items-center gap-3 rounded-2xl border border-slate-200 bg-slate-50/70 hover:bg-[#eff4ff] hover:border-[#0b3d91]/40 p-3.5 transition-all group no-underline">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-800 text-white shadow-xs group-hover:scale-105 transition-transform">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    </span>
                    <div class="min-w-0 text-start">
                        <div class="text-xs sm:text-sm font-bold text-[#071b4d] group-hover:text-[#0b3d91] truncate">Hubungi Kami</div>
                        <div class="text-[11px] text-slate-500 truncate">Lokasi &amp; layanan</div>
                    </div>
                </a>
            </div>
        </div>
    </section>

    <!-- 3. SAMBUTAN KEPALA SEKOLAH (TailAdmin Card: demo.tailadmin.com/cards) -->
    @if($welcome)
        <section class="public-section py-16 bg-slate-50/50">
            <div class="public-container">
                <div class="rounded-2xl border border-gray-200 bg-white p-6 sm:p-10 shadow-theme-xs hover:shadow-theme-md transition-all grid grid-cols-1 md:grid-cols-12 items-center gap-8 md:gap-12" data-aos="fade-up">
                    @if($imageFor($welcome->photo))
                        <div class="md:col-span-5 lg:col-span-4 flex flex-col items-center">
                            <div class="relative w-full max-w-[280px] sm:max-w-[320px] rounded-2xl overflow-hidden bg-slate-100 ring-4 ring-slate-100 shadow-md">
                                <img class="w-full h-[360px] sm:h-[400px] object-cover object-top" src="{{ $imageFor($welcome->photo) }}" alt="{{ $welcome->name }}">
                                <div class="absolute bottom-0 inset-x-0 bg-white/95 backdrop-blur-sm p-3 text-center border-t border-slate-100">
                                    <h4 class="text-sm font-bold text-slate-900 truncate">{{ $welcome->name }}</h4>
                                    <p class="text-xs text-slate-500 font-medium">{{ $welcome->position ?? 'Kepala Sekolah' }}</p>
                                </div>
                            </div>
                        </div>
                    @endif
                    <div class="{{ $imageFor($welcome->photo) ? 'md:col-span-7 lg:col-span-8' : 'md:col-span-12' }} text-center md:text-left">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-brand-50 text-brand-500 mb-3">
                            PROFIL SEKOLAH
                        </span>
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-snug">
                            Sambutan <span class="text-brand-500">{{ $welcome->position ?? 'Kepala Sekolah' }}</span>
                        </h2>
                        <div class="mt-4 text-sm sm:text-base text-slate-600 leading-relaxed space-y-3 text-justify">
                            <p>{{ \Illuminate\Support\Str::limit(strip_tags($welcome->content), 460) }}</p>
                        </div>
                        <div class="mt-6">
                            <a class="inline-flex items-center gap-2 px-6 py-3 rounded-lg text-xs font-bold text-white bg-brand-500 hover:bg-brand-600 transition shadow-sm" href="{{ route('public.welcome') }}">
                                <span>BACA SAMBUTAN LENGKAP</span>
                                <span>&rarr;</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    <!-- 4. GTK CAROUSEL (TailAdmin Carousel: demo.tailadmin.com/carousel) -->
    @if($gtkList->isNotEmpty())
        <section class="public-section py-16 bg-slate-50/80 border-y border-slate-200/80">
            <div class="public-container">
                <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10" data-aos="fade-up">
                    <div>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-brand-50 text-brand-500 mb-2">
                            Sumber Daya Manusia
                        </span>
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                            Guru &amp; Tenaga <span class="text-brand-500">Kependidikan</span>
                        </h2>
                        <p class="mt-1 text-sm text-slate-500 max-w-xl">
                            Pendidik berdedikasi dan tenaga kependidikan profesional SMA Negeri Benlutu.
                        </p>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="flex items-center gap-2">
                            <button type="button" id="gtk-prev" class="w-10 h-10 rounded-full border border-slate-300 bg-white hover:bg-slate-100 flex items-center justify-center text-slate-700 transition shadow-sm" aria-label="Slide Sebelumnya">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                            </button>
                            <button type="button" id="gtk-next" class="w-10 h-10 rounded-full border border-slate-300 bg-white hover:bg-slate-100 flex items-center justify-center text-slate-700 transition shadow-sm" aria-label="Slide Selanjutnya">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </button>
                        </div>
                        <a href="{{ route('public.staff') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-semibold text-white bg-brand-500 hover:bg-brand-600 transition shadow-sm">
                            <span>Direktori Lengkap</span>
                            <span>→</span>
                        </a>
                    </div>
                </div>

                <!-- Swiper Multi-Slide Carousel for GTK -->
                <div class="gtk-carousel relative" x-data="{ gtkSwiper: null }" x-init="
                    $nextTick(() => {
                        gtkSwiper = new Swiper($refs.gtkContainer, {
                            slidesPerView: 1,
                            spaceBetween: 20,
                            loop: true,
                            autoplay: {
                                delay: 4000,
                                disableOnInteraction: false,
                            },
                            navigation: {
                                prevEl: '#gtk-prev',
                                nextEl: '#gtk-next',
                            },
                            pagination: {
                                el: $refs.gtkPagination,
                                clickable: true,
                            },
                            breakpoints: {
                                480: { slidesPerView: 2, spaceBetween: 20 },
                                768: { slidesPerView: 3, spaceBetween: 24 },
                                1024: { slidesPerView: 4, spaceBetween: 24 }
                            }
                        });
                    })
                ">
                    <div class="swiper overflow-hidden" x-ref="gtkContainer">
                        <div class="swiper-wrapper py-2">
                            @foreach($gtkList as $person)
                                <div class="swiper-slide h-auto">
                                    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-theme-xs hover:shadow-theme-md transition-all h-full flex flex-col items-center text-center group">
                                        <div class="relative w-32 h-32 sm:w-36 sm:h-36 rounded-full overflow-hidden bg-slate-100 ring-4 ring-slate-100 group-hover:ring-brand-200 transition-all shrink-0 mb-4">
                                            <img src="{{ person_avatar($person->foto ?? null, $person->jk ?? null, 'gtk') }}" alt="{{ $person->nama }}" class="w-full h-full object-cover object-top group-hover:scale-105 transition-transform duration-300" loading="lazy">
                                        </div>
                                        <h3 class="text-base font-bold text-gray-900 group-hover:text-brand-500 transition-colors line-clamp-2">
                                            {{ $person->nama }}
                                        </h3>
                                        @php $isHomeKepsek = !empty($person->is_kepala_sekolah); @endphp
                                        <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full text-xs font-medium line-clamp-2 {{ $isHomeKepsek ? 'bg-brand-600 text-white' : 'bg-slate-100 text-slate-600' }}">
                                            {{ data_get($person, 'display_role') ?: ($isHomeKepsek ? (data_get($person, 'jenis_ptk') ?: 'Kepala Sekolah') : data_get($person, 'jenis_ptk', 'Tenaga Pendidik')) }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div x-ref="gtkPagination" class="swiper-pagination !static mt-6"></div>
                </div>
            </div>
        </section>
    @endif

    <!-- 5. BERITA & PENGUMUMAN (TailAdmin Cards: demo.tailadmin.com/cards) -->
    @if($posts->isNotEmpty())
        <section class="public-section py-16 bg-white">
            <div class="public-container">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10" data-aos="fade-up">
                    <div>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-brand-50 text-brand-500 mb-2">
                            Informasi Terkini
                        </span>
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                            Berita &amp; <span class="text-brand-500">Pengumuman</span>
                        </h2>
                        <p class="mt-1 text-sm text-slate-500 max-w-xl">
                            Kabar terbaru seputar aktivitas, agenda, dan prestasi sekolah.
                        </p>
                    </div>
                    <a href="{{ route('public.news') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-semibold text-white bg-brand-500 hover:bg-brand-600 transition shadow-sm">
                        <span>Semua Informasi</span>
                        <span>→</span>
                    </a>
                </div>

                <!-- Balanced Grid: 1 col phone, 2 cols tablet (no orphan gap), 3 cols desktop -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($posts as $post)
                        <div class="rounded-xl border border-gray-200 bg-white shadow-theme-xs hover:shadow-theme-md transition-all duration-300 overflow-hidden flex flex-col group {{ $loop->last && ($posts->count() % 2 === 1) ? 'md:col-span-2 lg:col-span-1' : '' }}" data-aos="fade-up">
                            <a href="{{ url($post->type . '/' . $post->slug) }}" class="block relative aspect-video overflow-hidden bg-slate-100">
                                @if($imageFor($post->thumbnail))
                                    <img src="{{ $imageFor($post->thumbnail) }}" alt="{{ $post->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy">
                                @else
                                    <div class="w-full h-full flex items-center justify-center bg-slate-100 text-slate-400">
                                        <svg class="w-12 h-12 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                    </div>
                                @endif
                                <span class="absolute top-3 left-3 inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-white/95 backdrop-blur-sm text-brand-500 shadow-sm">
                                    {{ ucfirst($post->type) }}
                                </span>
                            </a>
                            <div class="p-5 sm:p-6 flex flex-col flex-1">
                                <div class="flex items-center gap-2 text-xs text-slate-500 mb-2.5">
                                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                    <span>{{ $post->published_at ? format_tanggal_indo($post->published_at) : 'Terbaru' }}</span>
                                </div>
                                <h3 class="text-base sm:text-lg font-bold text-gray-900 group-hover:text-brand-500 transition-colors line-clamp-2 leading-snug">
                                    <a href="{{ url($post->type . '/' . $post->slug) }}">{{ $post->title }}</a>
                                </h3>
                                <p class="mt-2 text-sm text-gray-600 line-clamp-3 leading-relaxed">
                                    {{ \Illuminate\Support\Str::limit(strip_tags($post->excerpt ?: $post->content), 140) }}
                                </p>
                                <div class="mt-auto pt-4 flex items-center justify-between border-t border-gray-100">
                                    <a href="{{ url($post->type . '/' . $post->slug) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-500 hover:text-brand-600 group-hover:translate-x-0.5 transition-transform">
                                        <span>Baca Selengkapnya</span>
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <!-- 5B. AGENDA SEKOLAH -->
    @if(isset($agendas) && $agendas->isNotEmpty())
        <section class="public-section py-14 bg-slate-50/70 border-t border-slate-200/80">
            <div class="public-container">
                <div data-aos="fade-up">
                    <div class="flex items-end justify-between gap-4 mb-6">
                        <div>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-brand-50 text-brand-600 mb-2">Kalender Kegiatan</span>
                            <h2 class="text-2xl font-extrabold text-slate-900 tracking-tight">Agenda <span class="text-brand-500">Sekolah</span></h2>
                        </div>
                        <a href="{{ route('public.agenda') }}" class="text-xs font-semibold text-brand-600 hover:underline">Lihat Semua &rarr;</a>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($agendas as $ag)
                            @php $ts = !empty($ag->start_date) ? strtotime($ag->start_date) : null; @endphp
                            <div class="flex items-center gap-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs hover:shadow-theme-md transition-all">
                                <div class="w-14 rounded-xl overflow-hidden border border-brand-100 text-center shrink-0">
                                    <div class="bg-brand-500 text-white text-[10px] font-bold uppercase py-1">{{ $ts ? format_bulan_pendek_indo($ts) : '-' }}</div>
                                    <div class="bg-white text-slate-900 font-extrabold text-lg py-1">{{ $ts ? date('d', $ts) : '--' }}</div>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <h3 class="text-sm sm:text-base font-bold text-slate-900 line-clamp-1">{{ $ag->title }}</h3>
                                    <p class="text-xs text-slate-500 mt-0.5">
                                        {{ $ag->start_date ? format_tanggal_indo($ag->start_date) : '-' }}
                                        @if(!empty($ag->location)) &bull; {{ $ag->location }} @endif
                                    </p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    @endif

    <!-- 6. FASILITAS SEKOLAH (TailAdmin Cards: demo.tailadmin.com/cards) -->
    @if($facilities->isNotEmpty())
        <section class="public-section py-16 bg-slate-50 border-t border-slate-200/80">
            <div class="public-container">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10" data-aos="fade-up">
                    <div>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-brand-50 text-brand-500 mb-2">
                            Sarana &amp; Prasarana
                        </span>
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                            Fasilitas <span class="text-brand-500">Pendukung</span>
                        </h2>
                    </div>
                    <a href="{{ route('public.facilities') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-semibold text-white bg-brand-500 hover:bg-brand-600 transition shadow-sm">
                        <span>Semua Fasilitas</span>
                        <span>→</span>
                    </a>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    @foreach($facilities as $facility)
                        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-theme-xs hover:shadow-theme-md transition-all flex flex-col group" data-aos="fade-up">
                            <div class="w-10 h-10 rounded-lg bg-brand-50 text-brand-500 flex items-center justify-center mb-3">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                            </div>
                            <h3 class="text-base font-bold text-gray-900 group-hover:text-brand-500 transition-colors">{{ $facility->name }}</h3>
                            <p class="mt-2 text-xs sm:text-sm text-gray-600 line-clamp-3 leading-relaxed">
                                {{ \Illuminate\Support\Str::limit(strip_tags($facility->description), 130) }}
                            </p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <!-- 7. EKSTRAKURIKULER (TailAdmin Cards: demo.tailadmin.com/cards) -->
    @if($extracurriculars->isNotEmpty())
        <section class="public-section py-16 bg-white border-t border-slate-200/80">
            <div class="public-container">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10" data-aos="fade-up">
                    <div>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-brand-50 text-brand-500 mb-2">
                            Pengembangan Diri
                        </span>
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                            Kegiatan <span class="text-brand-500">Ekstrakurikuler</span>
                        </h2>
                    </div>
                    <a href="{{ route('public.extracurricular') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-semibold text-white bg-brand-500 hover:bg-brand-600 transition shadow-sm">
                        <span>Semua Ekskul</span>
                        <span>→</span>
                    </a>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    @foreach($extracurriculars as $item)
                        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-theme-xs hover:shadow-theme-md transition-all flex flex-col group" data-aos="fade-up">
                            <div class="w-10 h-10 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center mb-3">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path></svg>
                            </div>
                            <h3 class="text-base font-bold text-gray-900 group-hover:text-brand-500 transition-colors">{{ $item->name }}</h3>
                            <p class="mt-2 text-xs sm:text-sm text-gray-600 line-clamp-3 leading-relaxed">
                                {{ \Illuminate\Support\Str::limit(trim((string) preg_replace('/\s*\(?\s*20\d{2}\s*\/\s*20\d{2}(?:\s+(?:Ganjil|Genap|Semester\s+\d+))?\s*\)?/i', '', strip_tags((string) $item->description))), 130) }}
                            </p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <!-- 8. PRESTASI SEKOLAH (TailAdmin Cards: demo.tailadmin.com/cards) -->
    @if($achievements->isNotEmpty())
        <section class="public-section py-16 bg-slate-50 border-t border-slate-200/80">
            <div class="public-container">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10" data-aos="fade-up">
                    <div>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-brand-50 text-brand-500 mb-2">
                            Pencapaian Siswa
                        </span>
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                            Prestasi <span class="text-brand-500">Sekolah</span>
                        </h2>
                    </div>
                    <a href="{{ route('public.achievements') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-semibold text-white bg-brand-500 hover:bg-brand-600 transition shadow-sm">
                        <span>Semua Prestasi</span>
                        <span>→</span>
                    </a>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    @foreach($achievements as $item)
                        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-theme-xs hover:shadow-theme-md transition-all flex flex-col group" data-aos="fade-up">
                            <div class="flex items-center justify-between mb-2">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-brand-50 text-brand-500">{{ $item->year }}</span>
                                <span class="text-xs text-slate-500 font-medium">{{ $item->level }}</span>
                            </div>
                            <h3 class="text-base font-bold text-gray-900 group-hover:text-brand-500 transition-colors mt-1">{{ $item->name }}</h3>
                            <p class="mt-2 text-xs sm:text-sm text-gray-600 line-clamp-3 leading-relaxed">
                                {{ \Illuminate\Support\Str::limit(trim((string) preg_replace('/\s*\(?\s*20\d{2}\s*\/\s*20\d{2}(?:\s+(?:Ganjil|Genap|Semester\s+\d+))?\s*\)?/i', '', strip_tags((string) $item->description))), 130) }}
                            </p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <!-- 9. GALERI FOTO & VIDEO (TailAdmin Images: demo.tailadmin.com/images) -->
    @if($albums->isNotEmpty() || $photos->isNotEmpty() || $videos->isNotEmpty())
        <section class="public-section py-16 bg-white border-t border-slate-200/80">
            <div class="public-container">
                <div class="p-6 sm:p-8 bg-white rounded-2xl border border-gray-200 shadow-sm" data-aos="fade-up">
                    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
                        <div>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-brand-50 text-brand-500 mb-2">
                                Dokumentasi Sekolah
                            </span>
                            <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                                Galeri <span class="text-brand-500">Foto &amp; Video</span>
                            </h2>
                            <p class="mt-1 text-sm text-slate-500">
                                Dokumentasi visual kegiatan, prestasi, dan fasilitas pembelajaran SMA Negeri Benlutu.
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('public.photos') }}" class="inline-flex items-center gap-1 px-3.5 py-2 rounded-lg text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 transition">
                                <span>Foto</span>
                            </a>
                            <a href="{{ route('public.videos') }}" class="inline-flex items-center gap-1 px-3.5 py-2 rounded-lg text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 transition">
                                <span>Video</span>
                            </a>
                            <a href="{{ route('public.gallery') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs font-semibold text-white bg-brand-500 hover:bg-brand-600 transition shadow-sm">
                                <span>Buka Galeri</span>
                                <span>→</span>
                            </a>
                        </div>
                    </div>

                    <!-- TailAdmin Images Responsive Grid (demo.tailadmin.com/images) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">
                        @foreach($albums as $album)
                            <a href="{{ route('public.gallery.detail', $album->slug) }}" class="relative group overflow-hidden rounded-xl aspect-square bg-slate-100 shadow-sm hover:shadow-md transition-all">
                                @if($imageFor($album->cover))
                                    <img src="{{ $imageFor($album->cover) }}" alt="{{ $album->name }}" class="w-full h-full object-cover rounded-xl transition-transform duration-300 group-hover:scale-105" loading="lazy">
                                @else
                                    <div class="w-full h-full flex items-center justify-center bg-slate-100 text-slate-400">
                                        <svg class="w-10 h-10 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                    </div>
                                @endif
                                <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent flex flex-col justify-end p-4">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-amber-300 mb-0.5">Album · {{ $album->type }}</span>
                                    <h4 class="text-sm font-bold text-white line-clamp-1 group-hover:text-amber-200 transition-colors">{{ $album->name }}</h4>
                                </div>
                            </a>
                        @endforeach

                        @foreach($photos as $photo)
                            <a href="{{ route('public.photos') }}" class="relative group overflow-hidden rounded-xl aspect-square bg-slate-100 shadow-sm hover:shadow-md transition-all">
                                @if($imageFor($photo->thumbnail ?: $photo->file_url))
                                    <img src="{{ $imageFor($photo->thumbnail ?: $photo->file_url) }}" alt="{{ $photo->title }}" class="w-full h-full object-cover rounded-xl transition-transform duration-300 group-hover:scale-105" loading="lazy">
                                @endif
                                <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300 flex items-end p-4">
                                    <span class="text-white text-xs font-semibold line-clamp-2">{{ $photo->title }}</span>
                                </div>
                            </a>
                        @endforeach

                        @foreach($videos as $video)
                            @php
                                $vidRaw = trim((string) ($video->file_url ?: $video->thumbnail ?: ''));
                                $vidYtId = preg_match('/(?:youtube\.com\/(?:watch\?.*v=|embed\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/', $vidRaw, $vm) ? $vm[1] : null;
                                $vidThumb = $vidYtId
                                    ? "https://img.youtube.com/vi/{$vidYtId}/hqdefault.jpg"
                                    : $imageFor($video->thumbnail);
                            @endphp
                            <a href="{{ route('public.videos') }}" class="relative group overflow-hidden rounded-xl aspect-square bg-slate-100 shadow-sm hover:shadow-md transition-all">
                                @if($vidThumb)
                                    <img src="{{ $vidThumb }}" alt="{{ $video->title }}" class="w-full h-full object-cover rounded-xl transition-transform duration-300 group-hover:scale-105" loading="lazy">
                                @else
                                    <div class="w-full h-full bg-slate-900 flex items-center justify-center"></div>
                                @endif
                                <div class="absolute inset-0 bg-black/35 group-hover:bg-black/45 transition-colors flex items-center justify-center">
                                    <div class="w-12 h-12 rounded-full bg-white/95 text-brand-500 shadow-lg flex items-center justify-center group-hover:scale-110 transition-transform">
                                        <svg class="w-5 h-5 ml-0.5 fill-current" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                    </div>
                                </div>
                                <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/80 via-black/40 to-transparent p-3.5">
                                    <span class="text-white text-xs font-semibold line-clamp-1">{{ $video->title }}</span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    @endif

    <!-- 10. POLLING & TAUTAN TERKAIT (TailAdmin Cards) -->
    <section class="public-section py-16 bg-slate-50 border-t border-slate-200/80">
        <div class="public-container grid grid-cols-1 lg:grid-cols-2 gap-8">
            @if($polling)
                @php
                    $pollOptionsJson = collect($polling->options)->map(fn ($o) => [
                        'id' => (int) $o->id,
                        'option_text' => $o->option_text,
                        'votes' => (int) $o->votes,
                        'percentage' => (int) $o->percentage,
                    ])->values();
                @endphp
                <div id="polling" class="rounded-xl border border-gray-200 bg-white p-6 sm:p-8 shadow-theme-xs hover:shadow-theme-md transition-all" data-aos="fade-up"
                    x-data="{
                        options: @js($pollOptionsJson),
                        totalVotes: {{ (int) $polling->total_votes }},
                        selectedId: '',
                        submitting: false,
                        statusMsg: @js(session('polling_status') ?: ''),
                        statusType: 'info',
                        async submitVote() {
                            if (!this.selectedId) {
                                this.statusMsg = 'Silakan pilih salah satu jawaban terlebih dahulu.';
                                this.statusType = 'warn';
                                return;
                            }
                            this.submitting = true;
                            this.statusMsg = '';
                            try {
                                const res = await fetch('{{ route('public.polling.submit') }}', {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'Accept': 'application/json',
                                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                    },
                                    body: JSON.stringify({
                                        polling_id: {{ (int) $polling->id }},
                                        option_id: Number(this.selectedId)
                                    })
                                });
                                const data = await res.json();
                                if (data.ok) {
                                    this.options = data.options;
                                    this.totalVotes = data.total_votes;
                                    this.statusType = 'success';
                                    this.statusMsg = data.message || 'Terima kasih atas partisipasi Anda.';
                                } else {
                                    this.statusType = 'warn';
                                    this.statusMsg = data.message || 'Gagal mengirim suara.';
                                }
                            } catch (e) {
                                this.statusType = 'warn';
                                this.statusMsg = 'Terjadi gangguan jaringan. Silakan coba lagi.';
                            } finally {
                                this.submitting = false;
                            }
                        }
                    }">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-brand-50 text-brand-500 mb-3">
                        Jajak Pendapat
                    </span>
                    <h3 class="text-xl font-bold text-slate-900 mb-4">{{ $polling->question }}</h3>

                    <template x-if="statusMsg">
                        <div class="p-3 rounded-lg text-xs font-medium mb-4"
                            :class="statusType === 'success' ? 'bg-success-50 text-success-700 border border-success-200' : 'bg-brand-50 text-brand-600 border border-brand-200'"
                            x-text="statusMsg"></div>
                    </template>

                    <form method="post" action="{{ route('public.polling.submit') }}" @submit.prevent="submitVote()" class="space-y-3">
                        @csrf
                        <input type="hidden" name="polling_id" value="{{ $polling->id }}">
                        <template x-for="opt in options" :key="opt.id">
                            <label class="block p-3 rounded-lg border transition cursor-pointer"
                                :class="String(selectedId) === String(opt.id) ? 'border-brand-500 bg-brand-50/30' : 'border-slate-200 hover:border-brand-400'">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="flex items-center gap-3 text-sm text-slate-700 font-medium">
                                        <input type="radio" name="option_id" :value="opt.id" x-model="selectedId" :disabled="submitting" class="text-brand-500 focus:ring-brand-500">
                                        <span x-text="opt.option_text"></span>
                                    </span>
                                    <span class="text-xs font-bold text-slate-600 whitespace-nowrap" x-text="opt.percentage + '% (' + opt.votes + ')'"></span>
                                </div>
                                <div class="mt-2 h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                                    <div class="h-full rounded-full bg-brand-500 transition-all duration-500" :style="'width: ' + opt.percentage + '%'"></div>
                                </div>
                            </label>
                        </template>
                        <div class="pt-2 flex items-center justify-between gap-3">
                            <button type="submit" :disabled="submitting"
                                class="px-5 py-2.5 rounded-lg text-xs font-semibold text-white bg-brand-500 hover:bg-brand-600 disabled:opacity-50 disabled:cursor-not-allowed transition shadow-sm cursor-pointer">
                                <span x-show="!submitting">Kirim Suara</span>
                                <span x-show="submitting" x-cloak>Mengirim...</span>
                            </button>
                            <div class="text-xs text-slate-400">Total partisipasi: <strong class="text-slate-600" x-text="totalVotes"></strong> suara</div>
                        </div>
                    </form>
                </div>
            @endif

            @if($relatedLinks->isNotEmpty())
                <div class="rounded-xl border border-gray-200 bg-white p-6 sm:p-8 shadow-theme-xs hover:shadow-theme-md transition-all" data-aos="fade-up">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-brand-50 text-brand-500 mb-3">
                        Ekosistem Digital
                    </span>
                    <h3 class="text-xl font-bold text-slate-900 mb-4">Tautan Terkait</h3>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        @foreach($relatedLinks as $link)
                            <a href="{{ $link->link_url }}" target="{{ $link->link_target ?: '_blank' }}" rel="noopener noreferrer" title="{{ $link->link_title }}" class="p-3 rounded-xl border border-slate-100 border-s-4 border-s-brand-500 bg-slate-50 hover:bg-white hover:border-brand-300 hover:shadow-sm transition flex items-center gap-2.5 group">
                                @if($imageFor($link->link_image))
                                    <img src="{{ $imageFor($link->link_image) }}" alt="" class="h-6 w-6 object-contain shrink-0 group-hover:scale-105 transition-transform">
                                @else
                                    <svg class="w-4 h-4 text-brand-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path></svg>
                                @endif
                                <span class="text-xs font-semibold text-slate-700 group-hover:text-brand-500 transition-colors truncate">{{ $link->link_title }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>

    <!-- 11. BUKU TAMU (TailAdmin Cards) -->
    <section id="guestbook" class="public-section py-16 bg-white border-t border-slate-200/80">
        <div class="public-container">
            <div class="mb-10 text-center" data-aos="fade-up">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-brand-50 text-brand-500 mb-2">
                    Buku Tamu
                </span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                    Pesan untuk <span class="text-brand-500">{{ $schoolName }}</span>
                </h2>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Form Card -->
                <div class="rounded-xl border border-gray-200 bg-white p-6 sm:p-8 shadow-theme-xs hover:shadow-theme-md transition-all"
                     x-data="{
                        captchaSvg: @js($guestbookCaptcha['svg_uri'] ?? ''),
                        refreshing: false,
                        async refreshCaptcha() {
                            if (this.refreshing) return;
                            this.refreshing = true;
                            try {
                                const res = await fetch(@js(route('public.guestbook.captcha')), {
                                    credentials: 'same-origin',
                                    headers: { 'Accept': 'application/json' }
                                });
                                const data = await res.json();
                                if (data && data.svg_uri) {
                                    this.captchaSvg = data.svg_uri;
                                }
                            } catch (_) {} finally {
                                this.refreshing = false;
                            }
                        }
                     }">
                    <h3 class="text-lg font-bold text-slate-900 mb-4">Tinggalkan Pesan</h3>
                    @if(session('guestbook_status'))
                        <div class="p-3 rounded-lg bg-brand-50 text-brand-600 border border-brand-200 text-xs font-medium mb-4">
                            {{ session('guestbook_status') }}
                        </div>
                    @endif
                    @if($errors->hasAny(['name', 'email', 'message', 'captcha_answer']))
                        <div class="p-3 rounded-lg bg-error-50 text-error-700 border border-error-200 text-xs font-medium mb-4 space-y-1">
                            @foreach(['captcha_answer', 'message', 'name', 'email'] as $_errField)
                                @if($errors->has($_errField))
                                    <p>{{ $errors->first($_errField) }}</p>
                                @endif
                            @endforeach
                        </div>
                    @endif
                    <form method="post" action="{{ route('public.guestbook.submit') }}" class="space-y-4">
                        @csrf
                        <input type="text" name="website" value="" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
                        <div>
                            <label for="guest-name" class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap</label>
                            <input id="guest-name" name="name" value="{{ old('name') }}" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-brand-500 focus:border-brand-500" required>
                        </div>
                        <div>
                            <label for="guest-email" class="block text-xs font-semibold text-slate-700 mb-1">Alamat Email</label>
                            <input id="guest-email" name="email" type="email" value="{{ old('email') }}" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-brand-500 focus:border-brand-500" required>
                        </div>
                        <div>
                            <label for="guest-message" class="block text-xs font-semibold text-slate-700 mb-1">Pesan / Kesan</label>
                            <textarea id="guest-message" name="message" rows="4" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-brand-500 focus:border-brand-500" required>{{ old('message') }}</textarea>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50/80 p-3.5 space-y-2.5">
                            <label for="guest-captcha" class="block text-xs font-semibold text-slate-700">
                                Verifikasi Keamanan (CAPTCHA)
                            </label>
                            <div class="flex flex-wrap items-center gap-2.5">
                                <img :src="captchaSvg" alt="Kode Keamanan CAPTCHA" width="175" height="46" class="h-[46px] w-[175px] rounded-lg border border-slate-200 bg-white select-none shrink-0">
                                <button type="button" @click="refreshCaptcha()" :disabled="refreshing" title="Ganti soal CAPTCHA"
                                    class="inline-flex h-[46px] items-center justify-center gap-1 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-600 hover:bg-slate-100 hover:text-brand-600 transition cursor-pointer shrink-0">
                                    <svg class="size-4" :class="refreshing ? 'animate-spin' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    <span>Ganti</span>
                                </button>
                                <input id="guest-captcha" name="captcha_answer" type="text" inputmode="numeric" autocomplete="off" placeholder="Jawaban..." required
                                    class="h-[46px] flex-1 min-w-[110px] px-3.5 rounded-lg border border-slate-300 bg-white text-sm font-bold text-slate-900 focus:ring-2 focus:ring-brand-500 focus:border-brand-500">
                            </div>
                        </div>
                        <button type="submit" class="px-6 py-2.5 rounded-lg text-xs font-semibold text-white bg-brand-500 hover:bg-brand-600 transition shadow-sm cursor-pointer">
                            Kirim Pesan
                        </button>
                    </form>
                </div>

                <!-- Guestbook List Card -->
                <div class="rounded-xl border border-gray-200 bg-white p-6 sm:p-8 shadow-theme-xs hover:shadow-theme-md transition-all flex flex-col">
                    <h3 class="text-lg font-bold text-slate-900 mb-4">Pesan Terbaru</h3>
                    <div class="space-y-4 overflow-y-auto max-h-[380px] pr-2">
                        @forelse($guestbook as $entry)
                            <div class="p-4 rounded-lg border border-slate-100 bg-slate-50">
                                <div class="flex items-center justify-between mb-1">
                                    <strong class="text-sm font-bold text-slate-800">{{ $entry->name }}</strong>
                                    <small class="text-xs text-slate-400">{{ format_tanggal_indo($entry->created_at) }}</small>
                                </div>
                                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">{{ $entry->message }}</p>
                            </div>
                        @empty
                            <p class="text-sm text-slate-400 italic">Belum ada pesan yang ditampilkan.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
