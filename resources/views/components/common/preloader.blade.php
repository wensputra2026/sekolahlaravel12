{{-- Critical Preloader Inline CSS - Guarantees full-screen overlay from frame 0 without unstyled flash or flickering --}}
<style>
    #app-preloader {
        position: fixed;
        top: 0;
        left: 0;
        width: 100vw;
        height: 100vh;
        z-index: 999999;
        display: flex;
        align-items: center;
        justify-content: center;
        background-color: #ffffff;
        transition: opacity 0.35s cubic-bezier(0.4, 0, 0.2, 1), visibility 0.35s cubic-bezier(0.4, 0, 0.2, 1);
        pointer-events: auto;
    }
    html.dark #app-preloader {
        background-color: #0b1120;
    }
    #app-preloader.preloader-hidden {
        opacity: 0 !important;
        visibility: hidden !important;
        pointer-events: none !important;
    }
</style>

<div id="app-preloader" aria-label="Loading" role="status">
    <div class="flex flex-col items-center justify-center gap-3">
        {{-- Exact TailAdmin SVG Circle Spinner from demo.tailadmin.com/spinners --}}
        <svg
            class="h-14 w-14 animate-spin text-brand-500"
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2.5"
            stroke-linecap="round"
            stroke-linejoin="round"
        >
            <path d="M21 12a9 9 0 11-6.219-8.56" />
        </svg>
        <span id="preloader-text" class="sr-only text-sm font-medium text-gray-600 dark:text-gray-300">Memuat...</span>
    </div>
</div>

<script>
    (function () {
        var preloader = document.getElementById('app-preloader');
        if (!preloader) return;

        var startTime = performance.now();
        // Minimum duration (450ms) ensures a smooth visible rotation, completely eliminating "kedap-kedip" strobe flashes
        var minDisplayDuration = 450;
        var isHidden = false;

        function hidePreloader() {
            if (isHidden) return;
            var elapsed = performance.now() - startTime;
            var remaining = Math.max(0, minDisplayDuration - elapsed);

            setTimeout(function () {
                preloader.classList.add('preloader-hidden');
                setTimeout(function () {
                    preloader.style.display = 'none';
                    isHidden = true;
                }, 350);
            }, remaining);
        }

        if (document.readyState === 'complete') {
            hidePreloader();
        } else {
            window.addEventListener('load', hidePreloader);
            // Safety timeout
            setTimeout(hidePreloader, 3000);
        }

        // Global API to trigger the loader for any application process
        window.showAppLoader = function (message) {
            isHidden = false;
            preloader.style.display = 'flex';
            void preloader.offsetWidth; // Force reflow
            preloader.classList.remove('preloader-hidden');

            var text = document.getElementById('preloader-text');
            if (text) {
                if (message) {
                    text.textContent = message;
                    text.className = 'text-sm font-medium text-gray-600 dark:text-gray-300 animate-pulse';
                } else {
                    text.textContent = 'Memuat...';
                    text.className = 'sr-only text-sm font-medium text-gray-600 dark:text-gray-300';
                }
            }
        };

        window.hideAppLoader = function () {
            hidePreloader();
            var text = document.getElementById('preloader-text');
            if (text) {
                text.textContent = 'Memuat...';
                text.className = 'sr-only text-sm font-medium text-gray-600 dark:text-gray-300';
            }
        };

        // Form Submit Visual Feedback: Trigger loader when submitting data forms
        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!form || form.getAttribute('target') === '_blank' || form.hasAttribute('data-no-loader')) return;
            if (e.defaultPrevented) return;

            window.showAppLoader('Memproses data...');
        });
    })();
</script>
