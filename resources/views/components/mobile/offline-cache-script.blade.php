<script>
(function () {
    var path = window.location.pathname || '/';
    var cacheable = /^\/(app|siswa\/jadwal|siswa\/materi|gtk\/jadwal|gtk\/materi)(\/)?$/i.test(path);
    var storagePrefix = 'smanben_offline_snap:';

    function saveSnapshot() {
        if (!cacheable || !navigator.onLine) return;
        try {
            var root = document.getElementById('main-content') || document.querySelector('main') || document.body;
            if (!root) return;
            var clone = root.cloneNode(true);
            clone.querySelectorAll('script, style, form[action*="logout"]').forEach(function (el) { el.remove(); });
            var html = clone.innerHTML;
            if (html && html.length < 180000) {
                localStorage.setItem(storagePrefix + path, JSON.stringify({
                    title: document.title || path,
                    path: path,
                    savedAt: new Date().toLocaleString('id-ID'),
                    html: html
                }));
            }
        } catch (e) {}
    }

    function openOfflineReader(targetPath) {
        try {
            var raw = localStorage.getItem(storagePrefix + targetPath);
            if (!raw) return false;
            var data = JSON.parse(raw);
            var existing = document.getElementById('smanben-offline-modal');
            if (existing) existing.remove();

            var overlay = document.createElement('div');
            overlay.id = 'smanben-offline-modal';
            overlay.className = 'fixed inset-0 z-[99999] bg-white dark:bg-gray-950 overflow-y-auto p-4 pb-24';
            overlay.innerHTML =
                '<div class="sticky top-0 z-10 mb-4 flex items-center justify-between gap-2 rounded-2xl bg-[#071b4d] px-4 py-3 text-white shadow-md">' +
                    '<div class="min-w-0">' +
                        '<p class="text-[10px] font-bold uppercase tracking-wider text-amber-300">Mode Offline &bull; Cache Tersimpan</p>' +
                        '<p class="truncate text-xs font-extrabold">' + (data.title || targetPath) + ' (' + (data.savedAt || '') + ')</p>' +
                    '</div>' +
                    '<button type="button" id="smanben-offline-close" class="rounded-xl bg-white/20 px-3 py-1.5 text-xs font-bold text-white cursor-pointer">Tutup</button>' +
                '</div>' +
                '<div class="pointer-events-none opacity-95">' + (data.html || '') + '</div>';
            document.body.appendChild(overlay);
            document.getElementById('smanben-offline-close').addEventListener('click', function () {
                overlay.remove();
            });
            return true;
        } catch (e) {
            return false;
        }
    }

    window.addEventListener('load', function () {
        setTimeout(saveSnapshot, 900);
    });

    // When offline and user taps a cached Jadwal / Materi link, serve saved offline snapshot cleanly
    document.addEventListener('click', function (ev) {
        if (navigator.onLine) return;
        var a = ev.target && ev.target.closest ? ev.target.closest('a[href]') : null;
        if (!a) return;
        try {
            var u = new URL(a.getAttribute('href'), window.location.origin);
            if (u.origin === window.location.origin && localStorage.getItem(storagePrefix + u.pathname)) {
                ev.preventDefault();
                openOfflineReader(u.pathname);
            }
        } catch (e) {}
    });

    window.__openOfflineSnapshot = openOfflineReader;
})();
</script>
