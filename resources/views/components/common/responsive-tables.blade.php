<script>
(function () {
    if (window.__responsiveTablesRegistered) return;
    window.__responsiveTablesRegistered = true;

    const CHEVRON_SVG = '<svg class="rt-toggle-icon size-4 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>';
    const SEARCH_SVG = '<svg class="size-4 shrink-0 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35m0 0A7.5 7.5 0 1 0 6.05 6.05a7.5 7.5 0 0 0 10.6 10.6Z" /></svg>';
    const FILTER_SVG = '<svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 0 1 1-1h16a1 1 0 0 1 1 1v2.586a1 1 0 0 1-.293.707l-6.414 6.414a1 1 0 0 0-.293.707V17l-4 4v-6.586a1 1 0 0 0-.293-.707L3.293 7.293A1 1 0 0 1 3 6.586V4Z" /></svg>';

    const RX_NO = /^(no\.?|#|urutan)$/i;
    const RX_AVATAR = /^(foto|photo|avatar|gambar|thumbnail|cover|ikon|icon)$/i;
    const RX_ACTION = /^(aksi|action|opsi|kelola|tindakan|kontrol|menu)$/i;
    const RX_PRIMARY = /\b(nama|siswa|gtk|guru|judul|pendaftar|peserta|mapel|mata pelajaran|kelas|jurusan|kegiatan|program|agenda|dokumen|file|surat|barang|ruang|uraian|item|produk|pengirim|akun|user|berita|topik|prestasi|ekstra|fasilitas|pengumuman)\b/i;
    const RX_STATUS_HIGH = /\b(status|verifikasi|kehadiran|konfirmasi|seleksi|kelulusan|hasil)\b/i;
    const RX_STATUS_MED = /\b(total|nominal|jumlah|saldo|nilai|skor|kelas|peran|role|waktu|tanggal|tgl|tahun|semester|jk)\b/i;

    function isCompactColumn(tbody, colIdx, totalCols) {
        let sampled = 0;
        let maxLen = 0;
        let totalLen = 0;

        Array.from(tbody.rows).forEach((tr) => {
            if (sampled >= 6 || tr.cells.length !== totalCols) return;
            const text = (tr.cells[colIdx]?.textContent || '').replace(/\s+/g, ' ').trim();
            if (!text || text === '-') return;
            sampled++;
            totalLen += text.length;
            if (text.length > maxLen) maxLen = text.length;
        });

        if (sampled === 0) return true;
        const avgLen = totalLen / sampled;
        return maxLen <= 30 && avgLen <= 22;
    }

    function extractEffectiveHeaders(thead) {
        const rows = Array.from(thead.rows || []);
        if (rows.length === 0) return [];
        if (rows.length === 1) {
            const cells = Array.from(rows[0].cells);
            if (cells.some(th => (th.colSpan || 1) > 1 || (th.rowSpan || 1) > 1)) return [];
            return cells.map(th => ({
                el: th,
                label: (th.getAttribute('data-rt-label') || th.getAttribute('title') || th.textContent || '').replace(/\s+/g, ' ').trim(),
                shortLabel: (th.textContent || '').replace(/\s+/g, ' ').trim()
            }));
        }

        // Flatten 2+ row grouped headers (e.g., rowspan="2" + colspan="N" subject groups)
        const grid = [];
        rows.forEach((tr, rIdx) => {
            grid[rIdx] = grid[rIdx] || [];
            let cIdx = 0;
            Array.from(tr.cells).forEach((th) => {
                while (grid[rIdx][cIdx]) cIdx++;
                const rs = th.rowSpan || 1;
                const cs = th.colSpan || 1;
                for (let r = 0; r < rs; r++) {
                    grid[rIdx + r] = grid[rIdx + r] || [];
                    for (let c = 0; c < cs; c++) {
                        grid[rIdx + r][cIdx + c] = th;
                    }
                }
                cIdx += cs;
            });
        });

        const leafRow = grid[rows.length - 1] || [];
        return leafRow.map((th) => ({
            el: th,
            label: (th.getAttribute('data-rt-label') || th.getAttribute('title') || th.textContent || '').replace(/\s+/g, ' ').trim(),
            shortLabel: (th.textContent || '').replace(/\s+/g, ' ').trim()
        }));
    }

    function isSkippedTable(table) {
        if (!table || table.dataset.rtInit === '1') return true;
        if (table.hasAttribute('data-no-responsive') || table.classList.contains('no-responsive-table')) return true;
        if (table.closest('.fixed, .fc, .note-editor, [data-no-responsive], .no-responsive-table')) return true;

        const thead = table.tHead;
        const tbody = table.tBodies && table.tBodies[0];
        if (!thead || !tbody) return true;
        if (tbody.querySelector('template[x-for]')) return true;

        const headers = extractEffectiveHeaders(thead);
        if (headers.length < 3) return true;

        return false;
    }

    function classifyColumns(headers, tbody) {
        const ths = headers.map(h => h.el);
        const labels = headers.map(h => h.label);
        const shortLabels = headers.map(h => h.shortLabel || h.label);
        const firstDataRow = Array.from(tbody.rows).find(r => r.cells.length === ths.length);

        let checkIdx = -1;
        let noIdx = -1;
        let avatarIdx = -1;
        let actionIdx = -1;

        shortLabels.forEach((label, i) => {
            const thHasCheckbox = ths[i].querySelector('input[type="checkbox"]');
            const tdHasCheckbox = firstDataRow && firstDataRow.cells[i] && firstDataRow.cells[i].querySelector('input[type="checkbox"]');
            if (checkIdx === -1 && (thHasCheckbox || (label === '' && tdHasCheckbox))) {
                checkIdx = i;
                return;
            }
            if (noIdx === -1 && RX_NO.test(label)) {
                noIdx = i;
                return;
            }
            if (avatarIdx === -1 && RX_AVATAR.test(label)) {
                avatarIdx = i;
                return;
            }
            if (RX_ACTION.test(label)) {
                actionIdx = i;
            }
        });

        const reserved = new Set([checkIdx, noIdx, avatarIdx, actionIdx].filter(i => i >= 0));

        // Primary identity column
        let primaryIdx = shortLabels.findIndex((label, i) => !reserved.has(i) && RX_PRIMARY.test(label));
        if (primaryIdx === -1) {
            primaryIdx = shortLabels.findIndex((_, i) => !reserved.has(i));
        }
        if (primaryIdx === -1) primaryIdx = 0;

        // Summary / highlight column (top-right on mobile card — MUST be compact, never a paragraph!)
        let statusIdx = shortLabels.findIndex((label, i) => !reserved.has(i) && i !== primaryIdx && RX_STATUS_HIGH.test(label) && isCompactColumn(tbody, i, ths.length));
        if (statusIdx === -1) {
            statusIdx = shortLabels.findIndex((label, i) => !reserved.has(i) && i !== primaryIdx && RX_STATUS_MED.test(label) && isCompactColumn(tbody, i, ths.length));
        }

        return { ths, labels, checkIdx, noIdx, avatarIdx, actionIdx, primaryIdx, statusIdx };
    }

    function enhanceToolbar(wrap) {
        const cardContainer = wrap.parentElement;
        if (!cardContainer) return;

        // Ensure card container uses overflow: clip on mobile so sticky toolbar works
        cardContainer.classList.add('rt-card-container');

        // Look for an inner toolbar sibling right above the table wrapper
        let toolbar = wrap.previousElementSibling;
        const isToolbarCandidate = (el) => {
            if (!el || el.dataset.rtToolbarInit === '1') return false;
            if (el.matches('script, style, template')) return false;
            return Boolean(el.querySelector('form, input[type="text"], input[type="search"], select'));
        };

        if (!isToolbarCandidate(toolbar)) {
            // Check previous sibling of the card container (e.g. separate filter toolbar card like absensi/logs)
            const outerPrev = cardContainer.previousElementSibling;
            if (isToolbarCandidate(outerPrev)) {
                toolbar = outerPrev;
                if (outerPrev.parentElement) outerPrev.parentElement.classList.add('rt-card-container');
            } else {
                return;
            }
        }

        toolbar.dataset.rtToolbarInit = '1';
        toolbar.classList.add('rt-toolbar');

        const searchInput = toolbar.querySelector('input[type="search"], input[type="text"], input[name*="keyword"], input[name*="search"], input[name*="q"]');
        const controls = toolbar.querySelectorAll('input:not([type="hidden"]), select, button, a');
        if (controls.length < 2) return;

        // Detect active filters for badge dot
        let hasActiveFilter = false;
        if (searchInput && searchInput.value.trim().length > 0) hasActiveFilter = true;
        toolbar.querySelectorAll('select').forEach((sel) => {
            const name = (sel.getAttribute('name') || '').toLowerCase();
            if (name === 'per_page') return;
            if (sel.value && sel.value !== '' && sel.value !== 'all' && sel.value !== 'Semua') {
                hasActiveFilter = true;
            }
        });

        const placeholderText = (searchInput && searchInput.value.trim())
            ? searchInput.value.trim()
            : ((searchInput && searchInput.getAttribute('placeholder')) || 'Cari data atau buka filter...');

        toolbar.classList.add('rt-toolbar-collapsible');

        const mobileBar = document.createElement('div');
        mobileBar.className = 'rt-mobile-bar';

        const searchTrigger = document.createElement('button');
        searchTrigger.type = 'button';
        searchTrigger.className = 'flex h-11 min-w-0 flex-1 items-center gap-2.5 rounded-xl border border-gray-200 bg-gray-50/80 px-3 text-start text-xs text-gray-500 transition hover:border-brand-400 dark:border-gray-700 dark:bg-gray-800/80 dark:text-gray-300 cursor-pointer';
        searchTrigger.innerHTML = SEARCH_SVG + '<span class="truncate">' + placeholderText.replace(/</g, '&lt;') + '</span>';

        const filterBtn = document.createElement('button');
        filterBtn.type = 'button';
        filterBtn.setAttribute('aria-expanded', 'false');
        filterBtn.className = 'inline-flex h-11 min-w-11 shrink-0 items-center justify-center gap-1.5 rounded-xl border px-3 text-xs font-semibold transition cursor-pointer ' + (
            hasActiveFilter
                ? 'border-brand-500 bg-brand-50 text-brand-700 dark:border-brand-400 dark:bg-brand-500/15 dark:text-brand-300'
                : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200'
        );
        filterBtn.innerHTML = FILTER_SVG + '<span>Filter</span>' + (hasActiveFilter ? '<span class="inline-flex size-2 rounded-full bg-brand-500"></span>' : '');

        const toggleToolbar = (focusSearch) => {
            const isOpen = toolbar.classList.toggle('rt-toolbar-open');
            filterBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            if (isOpen && focusSearch && searchInput) {
                setTimeout(() => {
                    try { searchInput.focus(); } catch (_) {}
                }, 40);
            }
        };

        searchTrigger.addEventListener('click', () => toggleToolbar(true));
        filterBtn.addEventListener('click', () => toggleToolbar(false));

        mobileBar.appendChild(searchTrigger);
        mobileBar.appendChild(filterBtn);
        toolbar.insertBefore(mobileBar, toolbar.firstChild);
    }

    function enhanceTable(table) {
        if (isSkippedTable(table)) return;
        table.dataset.rtInit = '1';
        table.classList.add('rt-table');

        const headers = extractEffectiveHeaders(table.tHead);
        const ths = headers.map(h => h.el);
        const tbody = table.tBodies[0];
        const rows = Array.from(tbody.rows);

        const wrap = table.closest('.overflow-x-auto') || table.parentElement;
        if (wrap) wrap.classList.add('rt-wrap');

        const cols = classifyColumns(headers, tbody);

        // Prinsip 1: Sticky primary identity column on Desktop/Tablet (>= 768px)
        if (ths[cols.primaryIdx]) {
            ths[cols.primaryIdx].classList.add('rt-sticky-col');
        }

        // Check whether matrix table (rowspan > 1) -> keep Scroll + Sticky only
        const isMatrix = rows.some(r => Array.from(r.cells).some(td => (td.rowSpan || 1) > 1));
        if (isMatrix) {
            rows.forEach((tr) => {
                if (tr.cells.length === ths.length && tr.cells[cols.primaryIdx]) {
                    tr.cells[cols.primaryIdx].classList.add('rt-sticky-col');
                }
            });
            return;
        }

        // Prinsip 2, 3, 4: Column Priority + Table->Card + Accordion on Mobile (< 768px)
        table.classList.add('rt-card-mode');
        if (wrap) wrap.classList.add('rt-wrap-cards');

        rows.forEach((tr) => {
            const cells = Array.from(tr.cells);
            // Empty state or full-span divider row
            if (cells.length === 1 && (cells[0].colSpan || 1) > 1) {
                tr.classList.add('rt-empty-row');
                return;
            }
            // Category / section group header row (e.g. "A. | STANDAR ISI" with colspan)
            if (cells.length < ths.length && cells.some(c => (c.colSpan || 1) > 1)) {
                tr.classList.add('rt-group-row');
                return;
            }
            if (cells.length !== ths.length) return;

            tr.classList.add('rt-row');
            tr.dataset.rtExpanded = 'false';

            if (cols.checkIdx >= 0) tr.classList.add('rt-has-check');
            if (cols.avatarIdx >= 0) tr.classList.add('rt-has-avatar');
            if (cols.statusIdx < 0) tr.classList.add('rt-no-summary');

            let secondaryCount = 0;

            cells.forEach((td, i) => {
                td.setAttribute('data-rt-label', cols.labels[i] || '');

                if (i === cols.primaryIdx) {
                    td.classList.add('rt-sticky-col', 'rt-col-primary');
                } else if (i === cols.checkIdx) {
                    td.classList.add('rt-col-check');
                } else if (i === cols.avatarIdx) {
                    td.classList.add('rt-col-avatar');
                } else if (i === cols.statusIdx) {
                    td.classList.add('rt-col-summary');
                } else if (i === cols.actionIdx) {
                    td.classList.add('rt-col-action');
                } else if (i === cols.noIdx) {
                    td.classList.add('rt-col-no');
                    secondaryCount++;
                } else {
                    td.classList.add('rt-col-secondary');
                    secondaryCount++;
                }
            });

            const hasExpandable = secondaryCount > 0 || cols.actionIdx >= 0;
            if (!hasExpandable) {
                tr.classList.add('rt-no-expand');
                tr.dataset.rtExpanded = 'true';
                return;
            }

            // Inject mobile-only accordion chevron cell (hidden on >= 768px)
            const toggleTd = document.createElement('td');
            toggleTd.className = 'rt-col-toggle';

            const toggleBtn = document.createElement('button');
            toggleBtn.type = 'button';
            toggleBtn.className = 'rt-toggle-btn';
            toggleBtn.setAttribute('aria-expanded', 'false');
            toggleBtn.setAttribute('aria-label', 'Buka detail baris');
            toggleBtn.innerHTML = CHEVRON_SVG;

            const toggleRow = () => {
                const next = tr.dataset.rtExpanded !== 'true';
                tr.dataset.rtExpanded = next ? 'true' : 'false';
                toggleBtn.setAttribute('aria-expanded', next ? 'true' : 'false');
            };

            toggleBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                toggleRow();
            });

            toggleTd.appendChild(toggleBtn);
            tr.appendChild(toggleTd);

            // Tap anywhere on card summary header on mobile to expand/collapse
            const summaryCells = [
                cells[cols.primaryIdx],
                cols.avatarIdx >= 0 ? cells[cols.avatarIdx] : null,
                cols.statusIdx >= 0 ? cells[cols.statusIdx] : null,
            ].filter(Boolean);

            summaryCells.forEach((cell) => {
                cell.addEventListener('click', (e) => {
                    if (window.innerWidth >= 768) return;
                    if (e.target.closest('a, button, input, select, textarea, label, form')) return;
                    toggleRow();
                });
            });
        });

        // Prinsip 5: Sticky Search & Filter bar above table
        if (wrap) enhanceToolbar(wrap);
    }

    window.__initResponsiveTables = function (root) {
        const container = root || document.getElementById('main-content') || document;
        if (!container || !container.querySelectorAll) return;
        container.querySelectorAll('table').forEach(enhanceTable);
    };

    document.addEventListener('DOMContentLoaded', function () {
        window.__initResponsiveTables(document.getElementById('main-content') || document);
    });
})();
</script>
