@props([
    'selector' => '.summernote-editor',
    'height' => 300,
    'placeholder' => 'Tulis konten di sini...',
    'uploadUrl' => null,
    'mode' => 'full',
])

<style>
    .note-editor.note-frame { border: 0 !important; }
    .note-editor .note-toolbar { background: #f9fafb; border-bottom: 1px solid #e5e7eb; padding: 6px 8px; }
    .dark .note-editor .note-toolbar { background: #1f2937; border-color: #374151; }
    .dark .note-editor .note-btn { background: #111827; border-color: #374151; color: #e5e7eb; }
    .dark .note-editor .note-btn:hover { background: #374151; color: #ffffff; }
    .dark .note-editor .note-editable { background: #111827; color: #f3f4f6; }
    .dark .note-editor .note-statusbar { background: #1f2937; border-color: #374151; }
    .note-editor .note-editable { min-height: {{ (int) $height }}px; font-family: 'Outfit', sans-serif; font-size: 14px; font-weight: 400; line-height: 1.7; padding: 14px 16px; }
    .note-editor .note-editable h2 { font-size: 1.35rem; font-weight: 700; margin: 1rem 0 0.5rem; }
    .note-editor .note-editable h3 { font-size: 1.15rem; font-weight: 700; margin: 0.85rem 0 0.4rem; }
    .note-editor .note-editable b, .note-editor .note-editable strong { font-weight: 700; }
    .note-editor .note-editable ul { list-style-type: disc; padding-inline-start: 1.25rem; margin: 0.4rem 0; }
    .note-editor .note-editable ol { list-style-type: decimal; padding-inline-start: 1.25rem; margin: 0.4rem 0; }
    .note-modal { z-index: 100002 !important; }
    .note-modal-backdrop { z-index: 100001 !important; }
    .note-popover { z-index: 100000 !important; }
</style>

<script>
(function () {
    const selector = @js($selector);
    const height = {{ (int) $height }};
    const placeholder = @js($placeholder);
    const uploadUrl = @js($uploadUrl ?: route('admin.post.upload_image'));
    const csrfToken = @js(csrf_token());
    const mode = @js($mode);

    function loadCssOnce(href) {
        if (document.querySelector('link[href="' + href + '"]')) return;
        const link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = href;
        document.head.appendChild(link);
    }

    function loadScriptOnce(src) {
        return new Promise((resolve, reject) => {
            const existing = document.querySelector('script[src="' + src + '"]');
            if (existing) {
                if (existing.dataset.loaded === '1') return resolve();
                existing.addEventListener('load', () => resolve(), { once: true });
                existing.addEventListener('error', reject, { once: true });
                return;
            }
            const s = document.createElement('script');
            s.src = src;
            s.onload = () => { s.dataset.loaded = '1'; resolve(); };
            s.onerror = reject;
            document.head.appendChild(s);
        });
    }

    async function bootSummernote() {
        loadCssOnce('https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.css');

        if (!window.jQuery) {
            await loadScriptOnce('https://code.jquery.com/jquery-3.7.1.min.js');
        }
        if (!window.jQuery || !window.jQuery.fn || !window.jQuery.fn.summernote) {
            await loadScriptOnce('https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.js');
        }

        const $ = window.jQuery;
        const $el = $(selector);
        if (!$el.length || $el.next('.note-editor').length) return;

        const toolbar = mode === 'mini'
            ? [
                ['font', ['bold', 'italic', 'underline', 'clear']],
                ['para', ['ul', 'ol']]
            ]
            : [
                ['style', ['style']],
                ['font', ['bold', 'italic', 'underline', 'clear']],
                ['fontsize', ['fontsize']],
                ['color', ['color']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['table', ['table']],
                ['insert', ['link', 'picture', 'video']],
                ['view', ['fullscreen', 'codeview', 'help']]
            ];

        const config = {
            height: height,
            placeholder: placeholder,
            toolbar: toolbar,
            dialogsInBody: true,
        };

        if (mode === 'mini') {
            config.disableDragAndDrop = true;
        } else {
            config.callbacks = {
                onImageUpload: function (files) {
                    if (!files || !files.length) return;
                    const data = new FormData();
                    data.append('image', files[0]);
                    data.append('_token', csrfToken);
                    $.ajax({
                        url: uploadUrl,
                        type: 'POST',
                        data: data,
                        cache: false,
                        contentType: false,
                        processData: false,
                        success: function (url) {
                            $el.summernote('insertImage', url);
                        },
                        error: function () {
                            alert('Gagal mengunggah gambar ke editor.');
                        }
                    });
                }
            };
        }

        $el.summernote(config);
    }

    bootSummernote();
})();
</script>
