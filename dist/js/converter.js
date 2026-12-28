(() => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    // =========================================================
    // 1. THEME TOGGLE (Paper / Darkroom) + PWA INSTALL & SW
    // =========================================================
    function toggleTheme() {
        const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        if (isDark) {
            document.documentElement.removeAttribute('data-theme');
            localStorage.setItem('wc_theme', 'light');
        } else {
            document.documentElement.setAttribute('data-theme', 'dark');
            localStorage.setItem('wc_theme', 'dark');
        }
    }

    const themeToggle = document.getElementById('theme-toggle');
    if (themeToggle) {
        themeToggle.addEventListener('click', toggleTheme);
    }

    // PWA Service Worker & Install App trigger
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js').catch(() => {});
        });
    }

    const installBtn = document.getElementById('pwa-install-btn');
    let deferredInstallPrompt = null;

    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredInstallPrompt = e;
        if (installBtn) installBtn.hidden = false;
    });

    if (installBtn) {
        installBtn.addEventListener('click', async () => {
            if (!deferredInstallPrompt) return;
            deferredInstallPrompt.prompt();
            try {
                await deferredInstallPrompt.userChoice;
            } finally {
                deferredInstallPrompt = null;
                installBtn.hidden = true;
            }
        });
    }

    window.addEventListener('appinstalled', () => {
        deferredInstallPrompt = null;
        if (installBtn) installBtn.hidden = true;
    });

    // =========================================================
    // 1B. GLOBAL COMMAND PALETTE (Ctrl+K / Cmd+K)
    // =========================================================
    const cmdModal = document.getElementById('cmd-palette');
    const cmdInput = document.getElementById('cmd-palette-input');
    const cmdList = document.getElementById('cmd-palette-list');
    const cmdOpenBtn = document.getElementById('open-cmd-palette');
    const toolIndexScript = document.getElementById('wc-tool-index');

    if (cmdModal && cmdInput && cmdList && toolIndexScript) {
        let paletteItems = [];
        try {
            const parsed = JSON.parse(toolIndexScript.textContent || '[]');
            paletteItems = [
                ...parsed.map((t) => ({ ...t, kind: 'tool' })),
                {
                    num: '00',
                    slug: 'home',
                    name: 'Beranda — Semua Instrumen',
                    desc: 'Kembali ke halaman indeks katalog lengkap.',
                    category: 'NAVIGASI',
                    url: '/',
                    kind: 'tool',
                },
                {
                    num: 'UI',
                    slug: 'toggle-theme',
                    name: 'Ganti Tema: Paper / Darkroom',
                    desc: 'Beralih antara tema terang kertas arsip dan mode gelap.',
                    category: 'AKSI',
                    url: null,
                    kind: 'theme',
                },
            ];
        } catch {
            paletteItems = [];
        }

        let filteredItems = [...paletteItems];
        let activeCmdIdx = 0;

        function closeCommandPalette() {
            cmdModal.hidden = true;
            cmdInput.value = '';
        }

        function executeCommandItem(item) {
            if (!item) return;
            closeCommandPalette();
            if (item.kind === 'theme') {
                toggleTheme();
            } else if (item.url) {
                window.location.href = item.url;
            }
        }

        function renderCommandList() {
            cmdList.innerHTML = '';

            if (filteredItems.length === 0) {
                const empty = document.createElement('li');
                empty.className = 'cmd-empty';
                empty.textContent = 'Tidak ada instrumen yang cocok.';
                cmdList.appendChild(empty);
                return;
            }

            if (activeCmdIdx >= filteredItems.length) activeCmdIdx = 0;
            if (activeCmdIdx < 0) activeCmdIdx = filteredItems.length - 1;

            filteredItems.forEach((item, idx) => {
                const li = document.createElement('li');
                li.className = 'cmd-item' + (idx === activeCmdIdx ? ' is-active' : '');
                li.setAttribute('role', 'option');
                li.setAttribute('aria-selected', idx === activeCmdIdx ? 'true' : 'false');

                const main = document.createElement('div');
                main.className = 'cmd-item-main';

                const num = document.createElement('span');
                num.className = 'cmd-item-num';
                num.textContent = item.num;

                const txt = document.createElement('div');
                txt.className = 'cmd-item-text';
                const strong = document.createElement('strong');
                strong.textContent = item.name;
                const small = document.createElement('small');
                small.textContent = item.desc;
                txt.appendChild(strong);
                txt.appendChild(small);

                main.appendChild(num);
                main.appendChild(txt);

                const cat = document.createElement('span');
                cat.className = 'cmd-item-cat';
                cat.textContent = String(item.category || '').toUpperCase();

                li.appendChild(main);
                li.appendChild(cat);

                li.addEventListener('mouseenter', () => {
                    activeCmdIdx = idx;
                    cmdList.querySelectorAll('.cmd-item').forEach((el, i) => {
                        el.classList.toggle('is-active', i === activeCmdIdx);
                    });
                });
                li.addEventListener('click', () => executeCommandItem(item));

                cmdList.appendChild(li);
            });

            const activeEl = cmdList.children[activeCmdIdx];
            if (activeEl) activeEl.scrollIntoView({ block: 'nearest' });
        }

        function openCommandPalette() {
            cmdModal.hidden = false;
            cmdInput.value = '';
            filteredItems = [...paletteItems];
            activeCmdIdx = 0;
            renderCommandList();
            requestAnimationFrame(() => cmdInput.focus());
        }

        cmdOpenBtn?.addEventListener('click', openCommandPalette);
        cmdModal.querySelectorAll('[data-cmd-close]').forEach((el) => {
            el.addEventListener('click', closeCommandPalette);
        });

        cmdInput.addEventListener('input', () => {
            const q = cmdInput.value.trim().toLowerCase();
            filteredItems = q === ''
                ? [...paletteItems]
                : paletteItems.filter((item) =>
                    `${item.name} ${item.desc} ${item.slug} ${item.category}`.toLowerCase().includes(q)
                );
            activeCmdIdx = 0;
            renderCommandList();
        });

        cmdInput.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                activeCmdIdx = (activeCmdIdx + 1) % Math.max(1, filteredItems.length);
                renderCommandList();
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                activeCmdIdx = (activeCmdIdx - 1 + Math.max(1, filteredItems.length)) % Math.max(1, filteredItems.length);
                renderCommandList();
            } else if (e.key === 'Enter') {
                e.preventDefault();
                executeCommandItem(filteredItems[activeCmdIdx]);
            } else if (e.key === 'Escape') {
                e.preventDefault();
                closeCommandPalette();
            }
        });

        window.addEventListener('keydown', (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                if (cmdModal.hidden) openCommandPalette();
                else closeCommandPalette();
            } else if (e.key === 'Escape' && !cmdModal.hidden) {
                e.preventDefault();
                closeCommandPalette();
            }
        });
    }

    // =========================================================
    // 1C. INDEXEDDB 1-CLICK TOOL CHAINING HANDOFF
    // =========================================================
    const HANDOFF_DB = 'webconvert_handoff_db';
    const HANDOFF_STORE = 'handoff';
    const HANDOFF_KEY = 'latest';

    function openHandoffDb() {
        return new Promise((resolve, reject) => {
            if (!('indexedDB' in window)) {
                reject(new Error('IndexedDB tidak tersedia'));
                return;
            }
            const req = indexedDB.open(HANDOFF_DB, 1);
            req.onupgradeneeded = () => {
                if (!req.result.objectStoreNames.contains(HANDOFF_STORE)) {
                    req.result.createObjectStore(HANDOFF_STORE);
                }
            };
            req.onsuccess = () => resolve(req.result);
            req.onerror = () => reject(req.error);
        });
    }

    async function saveHandoffBlob(blob, filename, fromToolName) {
        const db = await openHandoffDb();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(HANDOFF_STORE, 'readwrite');
            tx.objectStore(HANDOFF_STORE).put(
                {
                    blob,
                    filename,
                    type: blob.type || 'application/octet-stream',
                    fromName: fromToolName || 'tool sebelumnya',
                    ts: Date.now(),
                },
                HANDOFF_KEY
            );
            tx.oncomplete = () => {
                db.close();
                resolve();
            };
            tx.onerror = () => {
                db.close();
                reject(tx.error);
            };
        });
    }

    async function consumeHandoffBlob() {
        const db = await openHandoffDb();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(HANDOFF_STORE, 'readwrite');
            const store = tx.objectStore(HANDOFF_STORE);
            const getReq = store.get(HANDOFF_KEY);
            let record = null;

            getReq.onsuccess = () => {
                record = getReq.result || null;
                store.delete(HANDOFF_KEY);
            };
            tx.oncomplete = () => {
                db.close();
                if (!record || Date.now() - (record.ts || 0) > 10 * 60 * 1000) {
                    resolve(null);
                    return;
                }
                resolve(record);
            };
            tx.onerror = () => {
                db.close();
                reject(tx.error);
            };
        });
    }

    // =========================================================
    // 2. CURSOR-TRACKING SPOTLIGHT ON ARCHITECTURAL MATRIX CELLS
    // =========================================================
    document.querySelectorAll('[data-spotlight-grid] .matrix-cell').forEach((cell) => {
        cell.addEventListener('pointermove', (e) => {
            const rect = cell.getBoundingClientRect();
            cell.style.setProperty('--mx', `${e.clientX - rect.left}px`);
            cell.style.setProperty('--my', `${e.clientY - rect.top}px`);
        });
    });

    // =========================================================
    // 3. HUB DIRECTORY SEARCH, FILTER & '/' KEYBOARD SHORTCUT
    // =========================================================
    const searchInput = document.getElementById('tool-search');
    const filterTabs = document.querySelectorAll('.filter-tab');
    const chapters = document.querySelectorAll('.chapter-block');
    const emptySearch = document.getElementById('empty-search');
    const resetSearchBtn = document.getElementById('reset-search');

    if (searchInput && chapters.length > 0) {
        let activeFilter = 'all';

        function applyDirectoryFilter() {
            const query = searchInput.value.trim().toLowerCase();
            let totalVisible = 0;

            chapters.forEach((chapter) => {
                const groupId = chapter.dataset.group;
                const matchesCat = activeFilter === 'all' || groupId === activeFilter;
                const cards = chapter.querySelectorAll('[data-tool-card]');
                let groupVisible = 0;

                cards.forEach((card) => {
                    const keywords = card.dataset.keywords || '';
                    const show = matchesCat && (query === '' || keywords.includes(query));
                    card.hidden = !show;
                    if (show) {
                        groupVisible++;
                        totalVisible++;
                    }
                });

                chapter.hidden = groupVisible === 0;
            });

            if (emptySearch) {
                emptySearch.hidden = totalVisible > 0;
            }
        }

        searchInput.addEventListener('input', applyDirectoryFilter);

        filterTabs.forEach((tab) => {
            tab.addEventListener('click', () => {
                activeFilter = tab.dataset.filter || 'all';
                filterTabs.forEach((t) => t.classList.toggle('is-active', t === tab));
                applyDirectoryFilter();
            });
        });

        if (resetSearchBtn) {
            resetSearchBtn.addEventListener('click', () => {
                searchInput.value = '';
                activeFilter = 'all';
                filterTabs.forEach((t) => t.classList.toggle('is-active', t.dataset.filter === 'all'));
                applyDirectoryFilter();
                searchInput.focus();
            });
        }

        window.addEventListener('keydown', (e) => {
            const tag = (e.target?.tagName || '').toLowerCase();
            if (e.key === '/' && tag !== 'input' && tag !== 'textarea' && tag !== 'select') {
                e.preventDefault();
                searchInput.focus();
                searchInput.select();
            } else if (e.key === 'Escape' && document.activeElement === searchInput) {
                searchInput.value = '';
                applyDirectoryFilter();
                searchInput.blur();
            }
        });
    }

    // =========================================================
    // 4. STUDIO TOOL WORKBENCH (Tool page)
    // =========================================================
    const workspace = document.getElementById('tool-workspace');
    if (!workspace) return;

    const engine = workspace.dataset.engine;
    const isStaticMode = workspace.dataset.staticMode === '1';
    const toolSlug = workspace.dataset.toolSlug || '';
    const toolName = workspace.dataset.toolName || '';
    const fileKind = workspace.dataset.fileKind;
    const minFiles = Number(workspace.dataset.minFiles || 1);
    const maxFiles = Number(workspace.dataset.maxFiles || 20);
    const reorderable = workspace.dataset.reorderable === '1';
    const hasVisualPages = workspace.dataset.visualPages === '1';
    const hasSignStudio = workspace.dataset.signStudio === '1';
    const hasImageStudio = workspace.dataset.imageStudio === '1';
    const hasWmImageStudio = workspace.dataset.wmImageStudio === '1';
    const defaultStudioMode = workspace.dataset.defaultStudioMode || 'compare';
    const pdfjsBase = (workspace.dataset.pdfjsBase || '/vendor/pdfjs').replace(/\/+$/, '');
    const actionLabel = workspace.dataset.actionLabel || 'Proses';
    const loadingLabel = workspace.dataset.loadingLabel || 'Memproses...';

    const fileInput = document.getElementById('ws-file-input');
    const dropzone = document.getElementById('ws-dropzone');
    const browseBtn = document.getElementById('ws-browse-btn');
    const workbench = document.getElementById('ws-workbench');
    const studioCanvas = workbench.querySelector('.studio-canvas');
    const fileListEl = document.getElementById('ws-file-list');
    const metaEl = document.getElementById('ws-meta');
    const addMoreBtn = document.getElementById('ws-add-more-btn');
    const clearBtn = document.getElementById('ws-clear-btn');
    const submitBtn = document.getElementById('ws-submit-btn');
    const statusBox = document.getElementById('ws-status');
    const emptyStatusBox = document.getElementById('ws-empty-status');

    // Visual contact-sheet elements
    const pageSheetWrap = document.getElementById('ws-page-sheet');
    const pageGridEl = document.getElementById('ws-page-grid');
    const sheetStatusEl = document.getElementById('ws-sheet-status');

    let queue = [];
    let lastBlobUrl = null;
    let lastOutput = null;

    // Visual PDF state
    let pdfjsModulePromise = null;
    let activePdfJsDoc = null;
    let activePdfTotalPages = 0;
    let pageItems = [];
    let renderRunId = 0;
    const extractedPageTexts = new Map();

    // PDF-to-Text reader elements
    const p2tReaderEl = document.getElementById('p2t-reader');
    const p2tOutputEl = document.getElementById('p2t-output');
    const p2tStatsEl = document.getElementById('p2t-stats');
    const p2tCopyBtn = document.getElementById('p2t-copy-btn');
    const p2tFontBtn = document.getElementById('p2t-font-toggle');
    const p2tScanWarnEl = document.getElementById('p2t-scan-warn');

    // Interactive Sign PDF studio elements & state
    const signStudioEl = document.getElementById('sign-studio');
    const signPdfCanvas = document.getElementById('sign-pdf-canvas');
    const signOverlayLayer = document.getElementById('sign-overlay-layer');
    const signPrevBtn = document.getElementById('sign-prev-page');
    const signNextBtn = document.getElementById('sign-next-page');
    const signPageIndicator = document.getElementById('sign-page-indicator');
    const signCountPill = document.getElementById('sign-count-pill');
    const signDupAllBtn = document.getElementById('sign-dup-all-btn');
    const signPadCanvas = document.getElementById('sign-pad');
    const signPadGuide = document.getElementById('sign-pad-guide');
    const signPlaceBtn = document.getElementById('sign-place-btn');

    const signState = {
        currentPage: 1,
        totalPages: 0,
        pageW: 595,
        pageH: 842,
        sourceMode: 'draw',
        inkColor: '#111113',
        penWidth: 3,
        strokes: [],
        uploadedRawImg: null,
        uploadedProcessed: null, // { dataUrl, width, height }
        placements: [], // { id, pageNo, dataUrl, aspect, x, y, w, h }
    };

    // Live Watermark Image & KTP studio elements & state
    const wmImgStudioEl = document.getElementById('wm-img-studio');
    const wmiPreviewCanvas = document.getElementById('wmi-preview-canvas');
    const wmiPreviewName = document.getElementById('wmi-preview-name');
    const wmiPreviewDim = document.getElementById('wmi-preview-dim');

    const wmiState = {
        activeIndex: 0,
        sourceImg: null,
        logoImg: null,
    };

    // Live Image Studio state (Before/After + Cropper)
    const imgStudioEl = document.getElementById('img-studio');
    const cmpStageEl = document.getElementById('cmp-stage');
    const cmpBeforeImg = document.getElementById('cmp-before-img');
    const cmpAfterImg = document.getElementById('cmp-after-img');
    const cmpBeforeLabel = document.getElementById('cmp-before-label');
    const cmpAfterLabel = document.getElementById('cmp-after-label');
    const cmpDividerEl = document.getElementById('cmp-divider');
    const cmpZoomBtn = document.getElementById('cmp-zoom-btn');
    const studioDeltaPill = document.getElementById('studio-delta-pill');
    const cropPreviewImg = document.getElementById('crop-preview-img');
    const cropViewportEl = document.getElementById('crop-viewport');
    const cropBoxEl = document.getElementById('crop-box');
    const cropDimPill = document.getElementById('crop-dim-pill');
    const cropBatchNote = document.getElementById('crop-batch-note');

    const imgState = {
        mode: defaultStudioMode,
        activeIndex: 0,
        splitPct: 50,
        zoomed: false,
        rotate: 0,
        flipH: false,
        flipV: false,
        ratio: 'free',
        crop: { x: 0, y: 0, w: 1, h: 1 },
        sourceImg: null,
        transformedCanvas: null,
        transformedW: 0,
        transformedH: 0,
        beforeUrl: null,
        afterUrl: null,
        previewTimer: null,
        previewRunId: 0,
        previewAbort: null,
    };

    function formatBytes(bytes) {
        if (!Number.isFinite(bytes) || bytes <= 0) return '0 B';
        const units = ['B', 'KB', 'MB', 'GB'];
        const i = Math.min(units.length - 1, Math.floor(Math.log(bytes) / Math.log(1024)));
        const value = bytes / Math.pow(1024, i);
        return `${value >= 100 || i === 0 ? value.toFixed(0) : value.toFixed(1)} ${units[i]}`;
    }

    function sanitizeBaseName(name, fallback) {
        const withoutExt = String(name || '').replace(/\.[^.]+$/, '');
        const clean = withoutExt.replace(/[^A-Za-z0-9._-]+/g, '-').replace(/^[.\-_ ]+|[.\-_ ]+$/g, '');
        return clean ? clean.slice(0, 80) : fallback;
    }

    function formatPageRanges(numbers) {
        const uniqueSorted = [...new Set(numbers)].sort((a, b) => a - b);
        if (uniqueSorted.length === 0) return '';

        const parts = [];
        let start = uniqueSorted[0];
        let prev = uniqueSorted[0];

        for (let i = 1; i < uniqueSorted.length; i++) {
            const curr = uniqueSorted[i];
            if (curr === prev + 1) {
                prev = curr;
            } else {
                parts.push(start === prev ? `${start}` : `${start}-${prev}`);
                start = curr;
                prev = curr;
            }
        }
        parts.push(start === prev ? `${start}` : `${start}-${prev}`);
        return parts.join(', ');
    }

    function parsePageRanges(raw, totalPages, allowDuplicates) {
        const cleaned = String(raw || '').trim();
        if (!cleaned) {
            throw new Error(`Masukkan rentang halaman (misalnya: 1-3, 5). Dokumen ini memiliki ${totalPages} halaman.`);
        }

        const tokens = cleaned.split(',').map((t) => t.trim()).filter(Boolean);
        const pages = [];

        for (const token of tokens) {
            const single = token.match(/^(\d+)$/);
            const range = token.match(/^(\d+)\s*-\s*(\d+)$/);

            if (single) {
                const p = Number(single[1]);
                if (p < 1 || p > totalPages) {
                    throw new Error(`Halaman ${p} di luar jangkauan (PDF ini memiliki ${totalPages} halaman).`);
                }
                pages.push(p);
            } else if (range) {
                const start = Number(range[1]);
                const end = Number(range[2]);
                if (start < 1 || start > totalPages) {
                    throw new Error(`Halaman ${start} di luar jangkauan (PDF ini memiliki ${totalPages} halaman).`);
                }
                if (end < 1 || end > totalPages) {
                    throw new Error(`Halaman ${end} di luar jangkauan (PDF ini memiliki ${totalPages} halaman).`);
                }
                if (start > end) {
                    throw new Error(`Rentang halaman '${token}' tidak valid (awal lebih besar dari akhir).`);
                }
                for (let p = start; p <= end; p++) pages.push(p);
            } else {
                throw new Error(`Format rentang '${token}' tidak dikenali. Gunakan angka seperti 1-3, 5.`);
            }
        }

        if (pages.length === 0) {
            throw new Error('Tidak ada halaman valid yang dipilih.');
        }

        return allowDuplicates ? pages : [...new Set(pages)];
    }

    function tryParseRangesLenient(raw, totalPages) {
        if (!String(raw || '').trim()) return [];
        try {
            return parsePageRanges(raw, totalPages, false);
        } catch {
            return null;
        }
    }

    function revokePreview(item) {
        if (item.previewUrl) URL.revokeObjectURL(item.previewUrl);
    }

    async function loadPdfJs() {
        if (!pdfjsModulePromise) {
            pdfjsModulePromise = import(`${pdfjsBase}/pdf.min.js`).then((lib) => {
                lib.GlobalWorkerOptions.workerSrc = `${pdfjsBase}/pdf.worker.min.js`;
                return lib;
            });
        }
        return pdfjsModulePromise;
    }

    async function destroyActivePdfJs() {
        renderRunId++;
        pageItems = [];
        activePdfTotalPages = 0;
        extractedPageTexts.clear();
        if (activePdfJsDoc) {
            try {
                await activePdfJsDoc.destroy();
            } catch {
                // ignore cleanup errors
            }
            activePdfJsDoc = null;
        }
        if (pageSheetWrap) pageSheetWrap.hidden = true;
        if (pageGridEl) pageGridEl.innerHTML = '';
        if (p2tReaderEl) p2tReaderEl.hidden = true;
        if (p2tOutputEl) p2tOutputEl.value = '';
        if (p2tScanWarnEl) p2tScanWarnEl.hidden = true;
        if (signStudioEl) {
            signStudioEl.hidden = true;
            signState.currentPage = 1;
            signState.totalPages = 0;
            signState.placements = [];
            if (signOverlayLayer) signOverlayLayer.innerHTML = '';
        }
        updateOrganizerStats();
    }

    // =========================================================
    // ENGINE-SPECIFIC DYNAMIC CONTROLS
    // =========================================================
    const rangeInputEl =
        engine === 'pdf-to-image'
            ? document.getElementById('p2i-ranges')
            : engine === 'pdf-to-text'
                ? document.getElementById('p2t-ranges')
                : engine === 'split-pdf'
                    ? document.getElementById('split-ranges')
                    : engine === 'rotate-pdf'
                        ? document.getElementById('rotate-ranges')
                        : engine === 'watermark-pdf'
                            ? document.getElementById('wm-ranges')
                            : null;

    if (engine === 'image') {
        const formatRadios = workspace.querySelectorAll('input[name="format"]');
        const qualityInput = document.getElementById('img-quality');
        const qualityVal = document.getElementById('img-quality-value');
        const qualityHint = document.getElementById('img-quality-hint');
        const bgField = document.getElementById('field-img-bg');
        const bgColor = document.getElementById('img-bg-color');
        const bgCode = document.getElementById('img-bg-code');

        function syncImageControls() {
            const selected = workspace.querySelector('input[name="format"]:checked');
            if (!selected) return;

            const supportsQuality = selected.dataset.supportsQuality === '1';
            const supportsAlpha = selected.dataset.supportsAlpha === '1';

            qualityInput.disabled = !supportsQuality;
            bgField.hidden = supportsAlpha;

            if (!supportsQuality) {
                qualityHint.textContent = `Format .${selected.value.toUpperCase()} tidak menggunakan slider kualitas.`;
            } else if (selected.value === 'png') {
                qualityHint.textContent = 'PNG lossless — angka lebih kecil menghasilkan kompresi sedikit lebih padat.';
            } else {
                qualityHint.textContent = 'Semakin tinggi kualitas, semakin tajam gambar (ukuran file lebih besar).';
            }
        }

        formatRadios.forEach((r) => r.addEventListener('change', () => {
            syncImageControls();
            scheduleImagePreview(true);
        }));
        qualityInput.addEventListener('input', () => {
            qualityVal.textContent = `${qualityInput.value}%`;
            scheduleImagePreview(false);
        });
        bgColor.addEventListener('input', () => {
            bgCode.textContent = bgColor.value.toUpperCase();
            scheduleImagePreview(false);
        });
        workspace.querySelector('input[name="max_width"]')?.addEventListener('input', () => scheduleImagePreview(false));
        workspace.querySelector('input[name="max_height"]')?.addEventListener('input', () => scheduleImagePreview(false));
        workspace.querySelector('input[type="checkbox"][name="keep_aspect_ratio"]')?.addEventListener('change', () => scheduleImagePreview(true));
        syncImageControls();
    }

    if (engine === 'pdf-to-image') {
        const formatRadios = workspace.querySelectorAll('input[name="img_format"]');
        const qualityInput = document.getElementById('p2i-quality');
        const qualityVal = document.getElementById('p2i-quality-value');
        const qualityHint = document.getElementById('p2i-quality-hint');

        function syncP2iControls() {
            const fmt = workspace.querySelector('input[name="img_format"]:checked')?.value || 'png';
            const isPng = fmt === 'png';
            qualityInput.disabled = isPng;
            qualityHint.textContent = isPng
                ? 'Format PNG bersifat lossless (kualitas penuh otomatis).'
                : `Kualitas kompresi .${fmt.toUpperCase()} (90–95% sangat tajam dengan ukuran ringkas).`;
        }

        formatRadios.forEach((r) => r.addEventListener('change', syncP2iControls));
        qualityInput.addEventListener('input', () => {
            qualityVal.textContent = `${qualityInput.value}%`;
        });
        syncP2iControls();
    }

    if (engine === 'pdf-to-text') {
        workspace.querySelectorAll('input[name="txt_format"]').forEach((r) => {
            r.addEventListener('change', () => updateExtractedTextReader());
        });
        document.getElementById('p2t-page-headers')?.addEventListener('change', () => updateExtractedTextReader());
        document.getElementById('p2t-clean-spaces')?.addEventListener('change', () => updateExtractedTextReader());

        p2tFontBtn?.addEventListener('click', () => {
            if (!p2tOutputEl) return;
            const isMono = p2tOutputEl.classList.toggle('is-mono');
            p2tFontBtn.textContent = isMono ? 'Font: Mono' : 'Font: Sans';
        });

        p2tCopyBtn?.addEventListener('click', async () => {
            const text = p2tOutputEl?.value || '';
            if (!text.trim()) return;
            try {
                if (navigator.clipboard?.writeText) {
                    await navigator.clipboard.writeText(text);
                } else {
                    p2tOutputEl.select();
                    document.execCommand('copy');
                }
                const orig = p2tCopyBtn.textContent;
                p2tCopyBtn.textContent = '✓ Tersalin!';
                setTimeout(() => {
                    p2tCopyBtn.textContent = orig;
                }, 1800);
            } catch {
                showStatus('error', 'Gagal menyalin otomatis. Pilih teks di kotak lalu tekan Ctrl+C.');
            }
        });
    }

    if (engine === 'image-to-pdf') {
        const pageSizeEl = document.getElementById('pdf-page-size');
        const orientationEl = document.getElementById('pdf-orientation');
        const pdfQualityEl = document.getElementById('pdf-quality');
        const pdfQualityVal = document.getElementById('pdf-quality-value');

        function syncPdfControls() {
            orientationEl.disabled = pageSizeEl.value === 'fit';
        }

        pageSizeEl.addEventListener('change', syncPdfControls);
        pdfQualityEl.addEventListener('input', () => {
            pdfQualityVal.textContent = `${pdfQualityEl.value}%`;
        });
        syncPdfControls();
    }

    if (engine === 'split-pdf') {
        const modeRadios = workspace.querySelectorAll('input[name="mode"]');
        const rangesField = document.getElementById('field-split-ranges');

        function syncSplitControls() {
            const selected = workspace.querySelector('input[name="mode"]:checked');
            rangesField.hidden = selected?.value === 'burst';
            if (hasVisualPages && pageItems.length > 0) {
                renderPageGrid();
            }
        }

        modeRadios.forEach((r) => r.addEventListener('change', syncSplitControls));
        syncSplitControls();
    }

    if (engine === 'rotate-pdf') {
        workspace.querySelectorAll('input[name="angle"]').forEach((r) => {
            r.addEventListener('change', () => {
                if (pageItems.length > 0) renderPageGrid();
            });
        });
    }

    if (engine === 'compress-pdf') {
        const presetRadios = workspace.querySelectorAll('input[name="compress_preset"]');
        const targetField = document.getElementById('field-compress-target');
        const customField = document.getElementById('field-compress-custom');
        const grayField = document.getElementById('field-compress-grayscale');
        const grayCheck = document.getElementById('compress-grayscale');
        const targetInput = document.getElementById('compress-target-kb');
        const targetChips = workspace.querySelectorAll('[data-target-kb]');
        const dpiSlider = document.getElementById('compress-dpi');
        const dpiVal = document.getElementById('compress-dpi-value');
        const qSlider = document.getElementById('compress-quality');
        const qVal = document.getElementById('compress-quality-value');

        function syncTargetChips() {
            const current = String(targetInput?.value || '');
            targetChips.forEach((chip) => {
                chip.classList.toggle('is-active', chip.dataset.targetKb === current);
            });
        }

        function syncCompressControls() {
            const preset = workspace.querySelector('input[name="compress_preset"]:checked')?.value || 'balanced';
            targetField.hidden = preset !== 'target';
            customField.hidden = preset !== 'custom';
            grayField.hidden = preset === 'lossless';
            if (pageItems.length > 0) renderPageGrid();
        }

        presetRadios.forEach((r) => r.addEventListener('change', syncCompressControls));
        targetChips.forEach((chip) => {
            chip.addEventListener('click', () => {
                targetInput.value = chip.dataset.targetKb;
                syncTargetChips();
            });
        });
        targetInput?.addEventListener('input', syncTargetChips);
        dpiSlider?.addEventListener('input', () => { dpiVal.textContent = `${dpiSlider.value} DPI`; });
        qSlider?.addEventListener('input', () => { qVal.textContent = `${qSlider.value}%`; });
        grayCheck?.addEventListener('change', () => {
            if (pageItems.length > 0) renderPageGrid();
        });

        syncTargetChips();
        syncCompressControls();
    }

    if (engine === 'watermark-pdf') {
        const enableText = document.getElementById('wm-enable-text');
        const textControls = document.getElementById('wm-text-controls');
        const wmText = document.getElementById('wm-text');
        const wmSize = document.getElementById('wm-size');
        const wmSizeVal = document.getElementById('wm-size-value');
        const wmOpacity = document.getElementById('wm-opacity');
        const wmOpacityVal = document.getElementById('wm-opacity-value');
        const wmColor = document.getElementById('wm-color');
        const wmColorCode = document.getElementById('wm-color-code');
        const enableNumbers = document.getElementById('wm-enable-numbers');
        const numbersControls = document.getElementById('wm-numbers-controls');

        function refreshWmPreview() {
            if (textControls) textControls.hidden = !enableText?.checked;
            if (numbersControls) numbersControls.hidden = !enableNumbers?.checked;
            if (pageItems.length > 0) renderPageGrid();
        }

        enableText?.addEventListener('change', refreshWmPreview);
        enableNumbers?.addEventListener('change', refreshWmPreview);
        wmText?.addEventListener('input', refreshWmPreview);
        workspace.querySelectorAll('input[name="wm_layout"]').forEach((r) => r.addEventListener('change', refreshWmPreview));

        wmSize?.addEventListener('input', () => {
            wmSizeVal.textContent = `${wmSize.value} pt`;
            refreshWmPreview();
        });
        wmOpacity?.addEventListener('input', () => {
            wmOpacityVal.textContent = `${wmOpacity.value}%`;
            refreshWmPreview();
        });
        wmColor?.addEventListener('input', () => {
            wmColorCode.textContent = wmColor.value.toUpperCase();
            refreshWmPreview();
        });

        workspace.querySelectorAll('[data-wm-preset]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (wmText) wmText.value = btn.dataset.wmPreset;
                if (enableText) enableText.checked = true;
                refreshWmPreview();
            });
        });

        workspace.querySelectorAll('[data-wm-color]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (wmColor) wmColor.value = btn.dataset.wmColor;
                if (wmColorCode) wmColorCode.textContent = btn.dataset.wmColor.toUpperCase();
                refreshWmPreview();
            });
        });

        ['wm-num-pos', 'wm-num-format', 'wm-num-start', 'wm-num-size', 'wm-skip-first'].forEach((id) => {
            document.getElementById(id)?.addEventListener('input', refreshWmPreview);
            document.getElementById(id)?.addEventListener('change', refreshWmPreview);
        });

        refreshWmPreview();
    }

    // Sync typing in range input -> visual page cards
    if (rangeInputEl && hasVisualPages) {
        rangeInputEl.addEventListener('input', () => {
            if (activePdfTotalPages === 0) return;
            const parsed = tryParseRangesLenient(rangeInputEl.value, activePdfTotalPages);
            if (parsed === null) return;
            const set = new Set(parsed);
            pageItems.forEach((item) => {
                item.selected = set.has(item.sourcePage);
            });
            renderPageGrid();
            if (engine === 'pdf-to-text') updateExtractedTextReader();
        });
    }

    // =========================================================
    // PDF-TO-TEXT SMART GEOMETRIC EXTRACTOR
    // =========================================================
    async function extractTextFromPdfPage(page) {
        const content = await page.getTextContent();
        const items = content.items || [];
        const lines = [];
        let currentLine = null;

        for (const item of items) {
            if (typeof item.str !== 'string') continue;
            const tr = item.transform || [1, 0, 0, 1, 0, 0];
            const x = tr[4] || 0;
            const y = tr[5] || 0;
            const height = Math.hypot(tr[2] || 0, tr[3] || 0) || item.height || 10;

            if (!currentLine) {
                currentLine = { y, height, parts: [{ x, str: item.str, w: item.width || 0 }] };
                lines.push(currentLine);
            } else {
                const dy = Math.abs(currentLine.y - y);
                const sameLineTol = Math.max(3, Math.max(currentLine.height, height) * 0.48);

                if (dy <= sameLineTol) {
                    currentLine.parts.push({ x, str: item.str, w: item.width || 0 });
                } else {
                    if (currentLine.y - y > Math.max(currentLine.height, height) * 1.65) {
                        lines.push({ blank: true });
                    }
                    currentLine = { y, height, parts: [{ x, str: item.str, w: item.width || 0 }] };
                    lines.push(currentLine);
                }
            }

            if (item.hasEOL) {
                currentLine = null;
            }
        }

        const outLines = [];
        for (const line of lines) {
            if (line.blank) {
                if (outLines.length > 0 && outLines[outLines.length - 1] !== '') {
                    outLines.push('');
                }
                continue;
            }

            let buf = '';
            let prevEnd = null;
            for (const part of line.parts) {
                if (prevEnd !== null && part.x - prevEnd > 2.2 && !buf.endsWith(' ') && !part.str.startsWith(' ')) {
                    buf += ' ';
                }
                buf += part.str;
                prevEnd = part.x + (part.w || 0);
            }
            outLines.push(buf.trimEnd());
        }

        return outLines.join('\n').trim();
    }

    function composeExtractedText() {
        const format = workspace.querySelector('input[name="txt_format"]:checked')?.value || 'txt';
        const includeHeaders = Boolean(document.getElementById('p2t-page-headers')?.checked);
        const cleanSpaces = Boolean(document.getElementById('p2t-clean-spaces')?.checked);

        const selected = pageItems.filter((p) => p.selected).map((p) => p.sourcePage);
        const targetPages = selected.length > 0
            ? selected
            : Array.from({ length: activePdfTotalPages }, (_, i) => i + 1);

        const blocks = [];
        for (const pageNo of targetPages) {
            let text = extractedPageTexts.get(pageNo) ?? '';
            if (cleanSpaces) {
                text = text
                    .replace(/[ \t]{2,}/g, ' ')
                    .replace(/\n{3,}/g, '\n\n')
                    .trim();
            }

            if (includeHeaders) {
                const header = format === 'md'
                    ? `## Halaman ${pageNo}`
                    : `--- Halaman ${pageNo} ---`;
                blocks.push(text ? `${header}\n\n${text}` : `${header}\n\n(Tidak ada teks pada halaman ini)`);
            } else if (text) {
                blocks.push(text);
            }
        }

        return {
            text: blocks.join('\n\n'),
            pageCount: targetPages.length,
            format,
        };
    }

    function updateExtractedTextReader() {
        if (engine !== 'pdf-to-text' || !p2tReaderEl || !p2tOutputEl || activePdfTotalPages === 0) return;
        p2tReaderEl.hidden = false;

        const { text, pageCount } = composeExtractedText();
        p2tOutputEl.value = text;

        const rawOnly = Array.from(extractedPageTexts.values()).join(' ').trim();
        const words = text.trim() ? text.trim().split(/\s+/).length : 0;
        const chars = text.length;

        if (p2tStatsEl) {
            p2tStatsEl.textContent = `${words.toLocaleString('id-ID')} KATA · ${chars.toLocaleString('id-ID')} KARAKTER · ${pageCount} HAL`;
        }
        if (p2tScanWarnEl) {
            p2tScanWarnEl.hidden = extractedPageTexts.size < activePdfTotalPages || rawOnly.length >= 15;
        }
    }

    // =========================================================
    // VISUAL PDF PAGE CONTACT SHEET LOGIC
    // =========================================================
    function updateOrganizerStats() {
        if (engine !== 'organize-pdf') return;
        const activeEl = document.getElementById('org-stat-active');
        const rotatedEl = document.getElementById('org-stat-rotated');
        const removedEl = document.getElementById('org-stat-removed');
        if (!activeEl) return;

        const activeCount = pageItems.length;
        const rotatedCount = pageItems.filter((p) => (p.rotation % 360) !== 0).length;
        const presentSources = new Set(pageItems.map((p) => p.sourcePage));
        const removedCount = activePdfTotalPages > 0
            ? Math.max(0, activePdfTotalPages - presentSources.size)
            : 0;

        activeEl.textContent = String(activeCount);
        rotatedEl.textContent = String(rotatedCount);
        removedEl.textContent = String(removedCount);
        submitBtn.disabled = activeCount === 0;
    }

    function syncSelectionToRangeInput() {
        if (!rangeInputEl) return;
        const selectedNums = pageItems.filter((p) => p.selected).map((p) => p.sourcePage);

        if (engine === 'rotate-pdf' || engine === 'watermark-pdf') {
            if (selectedNums.length === activePdfTotalPages) {
                rangeInputEl.value = '';
                return;
            }
        }
        rangeInputEl.value = formatPageRanges(selectedNums);
    }

    function updateSheetStatusLabel(renderedCount) {
        if (!sheetStatusEl) return;
        if (renderedCount < activePdfTotalPages) {
            sheetStatusEl.textContent = `Merender preview ${renderedCount} / ${activePdfTotalPages} halaman...`;
            return;
        }

        if (engine === 'organize-pdf') {
            sheetStatusEl.textContent = `${pageItems.length} halaman aktif · seret untuk ubah urutan`;
        } else if (engine === 'compress-pdf') {
            const origBytes = queue[0]?.file?.size || 0;
            sheetStatusEl.textContent = `Pratinjau ${activePdfTotalPages} halaman · ukuran awal ${formatBytes(origBytes)}`;
        } else if (engine === 'split-pdf' && workspace.querySelector('input[name="mode"]:checked')?.value === 'burst') {
            sheetStatusEl.textContent = `Semua ${activePdfTotalPages} halaman akan dipisah menjadi file terpisah (ZIP)`;
        } else if (engine === 'rotate-pdf') {
            const count = pageItems.filter((p) => p.selected).length;
            const angle = workspace.querySelector('input[name="angle"]:checked')?.value || '90';
            sheetStatusEl.textContent = count > 0
                ? `${count} dari ${activePdfTotalPages} halaman dipilih untuk diputar ${angle}°`
                : `Semua ${activePdfTotalPages} halaman akan diputar ${angle}° (klik halaman untuk memilih sebagian)`;
        } else if (engine === 'watermark-pdf') {
            const count = pageItems.filter((p) => p.selected).length;
            sheetStatusEl.textContent = count > 0
                ? `Pratinjau overlay aktif pada ${count} dari ${activePdfTotalPages} halaman terpilih`
                : `Pratinjau overlay aktif pada semua ${activePdfTotalPages} halaman (klik kartu untuk pilih sebagian)`;
        } else {
            const count = pageItems.filter((p) => p.selected).length;
            sheetStatusEl.textContent = count > 0
                ? `${count} dari ${activePdfTotalPages} halaman dipilih`
                : `0 halaman dipilih · klik kartu halaman`;
        }
    }

    function getWatermarkSettings() {
        return {
            enableText: Boolean(document.getElementById('wm-enable-text')?.checked),
            text: (document.getElementById('wm-text')?.value || '').trim(),
            layout: workspace.querySelector('input[name="wm_layout"]:checked')?.value || 'diagonal',
            fontSize: Number(document.getElementById('wm-size')?.value || 44),
            opacity: Number(document.getElementById('wm-opacity')?.value || 24) / 100,
            color: document.getElementById('wm-color')?.value || '#E53935',
            enableNumbers: Boolean(document.getElementById('wm-enable-numbers')?.checked),
            numPos: document.getElementById('wm-num-pos')?.value || 'bottom-right',
            numFormat: document.getElementById('wm-num-format')?.value || 'n_of_total',
            numStart: Math.max(1, Number(document.getElementById('wm-num-start')?.value || 1)),
            numSize: Math.max(7, Math.min(24, Number(document.getElementById('wm-num-size')?.value || 10))),
            skipFirst: Boolean(document.getElementById('wm-skip-first')?.checked),
        };
    }

    function formatPageNumberLabel(pageNo, totalPages, wm) {
        if (wm.skipFirst && pageNo === 1) return null;
        const offset = wm.skipFirst ? 1 : 0;
        const n = wm.numStart + (pageNo - 1) - offset;
        const total = Math.max(n, wm.numStart + totalPages - 1 - offset);

        if (wm.numFormat === 'page_n_of_total') return `Halaman ${n} dari ${total}`;
        if (wm.numFormat === 'n') return `${n}`;
        if (wm.numFormat === 'dash_n') return `- ${n} -`;
        return `${n} / ${total}`;
    }

    function buildWatermarkOverlayNode(pageNo, totalPages, wm) {
        const overlay = document.createElement('div');
        overlay.className = 'wm-live-overlay';

        if (wm.enableText && wm.text !== '') {
            if (wm.layout === 'tile') {
                const tile = document.createElement('div');
                tile.className = 'wm-overlay-tile';
                tile.style.color = wm.color;
                tile.style.opacity = String(wm.opacity);
                for (let k = 0; k < 6; k++) {
                    const span = document.createElement('span');
                    span.textContent = wm.text;
                    tile.appendChild(span);
                }
                overlay.appendChild(tile);
            } else {
                const span = document.createElement('span');
                span.className = 'wm-overlay-text' + (wm.layout === 'diagonal' ? ' is-diagonal' : '');
                span.textContent = wm.text;
                span.style.color = wm.color;
                span.style.opacity = String(wm.opacity);
                const scaledPx = Math.max(9, Math.min(22, Math.round(wm.fontSize * 0.28)));
                span.style.fontSize = `${scaledPx}px`;
                overlay.appendChild(span);
            }
        }

        if (wm.enableNumbers) {
            const label = formatPageNumberLabel(pageNo, totalPages, wm);
            if (label) {
                const numEl = document.createElement('span');
                numEl.className = `wm-overlay-num wm-pos-${wm.numPos}`;
                numEl.textContent = label;
                overlay.appendChild(numEl);
            }
        }

        return overlay;
    }

    function renderPageGrid() {
        if (!pageGridEl) return;
        pageGridEl.innerHTML = '';

        const isOrganizer = engine === 'organize-pdf';
        const isReadOnlyPreview = engine === 'compress-pdf';
        const isGrayPreview = engine === 'compress-pdf'
            && workspace.querySelector('input[name="compress_preset"]:checked')?.value !== 'lossless'
            && Boolean(document.getElementById('compress-grayscale')?.checked);
        const isBurst = engine === 'split-pdf' && workspace.querySelector('input[name="mode"]:checked')?.value === 'burst';
        const rotateAngle = engine === 'rotate-pdf'
            ? Number(workspace.querySelector('input[name="angle"]:checked')?.value || 90)
            : 0;
        const anySelectedForRotate = engine === 'rotate-pdf' && pageItems.some((p) => p.selected);
        const wmSettings = engine === 'watermark-pdf' ? getWatermarkSettings() : null;
        const anySelectedForWm = engine === 'watermark-pdf' && pageItems.some((p) => p.selected);

        let dragFromIdx = null;

        pageItems.forEach((item, idx) => {
            const card = document.createElement('div');
            const isSelectable = !isOrganizer && !isBurst && !isReadOnlyPreview;
            const isSelectedVisual = isSelectable && item.selected;

            card.className = 'page-card'
                + (isOrganizer ? ' is-draggable' : (isSelectable ? ' is-selectable' : ''))
                + (isSelectedVisual ? ' is-selected' : '');
            card.dataset.uid = item.uid;

            // Organizer drag-and-drop reordering
            if (isOrganizer) {
                card.draggable = true;
                card.addEventListener('dragstart', () => {
                    dragFromIdx = idx;
                    card.classList.add('is-dragging');
                });
                card.addEventListener('dragend', () => {
                    card.classList.remove('is-dragging');
                    pageGridEl.querySelectorAll('.is-drop-target').forEach((el) => el.classList.remove('is-drop-target'));
                });
                card.addEventListener('dragover', (e) => {
                    e.preventDefault();
                    card.classList.add('is-drop-target');
                });
                card.addEventListener('dragleave', () => {
                    card.classList.remove('is-drop-target');
                });
                card.addEventListener('drop', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    card.classList.remove('is-drop-target');
                    if (dragFromIdx !== null && dragFromIdx !== idx) {
                        const [moved] = pageItems.splice(dragFromIdx, 1);
                        pageItems.splice(idx, 0, moved);
                        renderPageGrid();
                    }
                    dragFromIdx = null;
                });
            } else if (isSelectable) {
                card.addEventListener('click', () => {
                    item.selected = !item.selected;
                    syncSelectionToRangeInput();
                    renderPageGrid();
                    if (engine === 'pdf-to-text') updateExtractedTextReader();
                });
            }

            // Card header
            const head = document.createElement('div');
            head.className = 'page-card-head';

            const numPill = document.createElement('span');
            numPill.className = 'page-num-pill';
            numPill.textContent = isOrganizer
                ? `HAL ${String(idx + 1).padStart(2, '0')}`
                : `HAL ${String(item.sourcePage).padStart(2, '0')}`;
            head.appendChild(numPill);

            if (isOrganizer) {
                const meta = document.createElement('span');
                meta.className = 'page-badge-meta';
                const parts = [];
                if (item.sourcePage !== idx + 1) parts.push(`#${item.sourcePage}`);
                if (item.rotation % 360 !== 0) parts.push(`+${item.rotation}°`);
                meta.textContent = parts.join(' · ');
                head.appendChild(meta);
            } else if (isSelectable) {
                const dot = document.createElement('span');
                dot.className = 'page-check-dot';
                dot.textContent = '✓';
                head.appendChild(dot);
            }

            card.appendChild(head);

            // Thumbnail stage
            const stage = document.createElement('div');
            stage.className = 'page-stage';

            const previewRotation = isOrganizer
                ? item.rotation
                : (engine === 'rotate-pdf' && (!anySelectedForRotate || item.selected) ? rotateAngle : 0);

            if (item.thumbDataUrl) {
                const img = document.createElement('img');
                img.className = `page-thumb-img is-rotated-${previewRotation % 360}` + (isGrayPreview ? ' is-grayscale' : '');
                img.src = item.thumbDataUrl;
                img.alt = `Halaman ${item.sourcePage}`;
                img.style.transform = `rotate(${previewRotation}deg)`;
                img.draggable = false;
                stage.appendChild(img);
            } else {
                const skel = document.createElement('div');
                skel.className = 'page-skeleton';
                stage.appendChild(skel);
            }

            if (wmSettings && (!anySelectedForWm || item.selected)) {
                stage.appendChild(buildWatermarkOverlayNode(item.sourcePage, activePdfTotalPages, wmSettings));
            }

            card.appendChild(stage);

            // Per-page mini controls for Organizer
            if (isOrganizer) {
                const tools = document.createElement('div');
                tools.className = 'page-card-tools';

                const rotL = document.createElement('button');
                rotL.type = 'button';
                rotL.className = 'page-mini-btn';
                rotL.textContent = '↺';
                rotL.title = 'Putar 90° kiri';
                rotL.addEventListener('click', (e) => {
                    e.stopPropagation();
                    item.rotation = (item.rotation + 270) % 360;
                    renderPageGrid();
                });

                const rotR = document.createElement('button');
                rotR.type = 'button';
                rotR.className = 'page-mini-btn';
                rotR.textContent = '↻';
                rotR.title = 'Putar 90° kanan';
                rotR.addEventListener('click', (e) => {
                    e.stopPropagation();
                    item.rotation = (item.rotation + 90) % 360;
                    renderPageGrid();
                });

                const dupBtn = document.createElement('button');
                dupBtn.type = 'button';
                dupBtn.className = 'page-mini-btn';
                dupBtn.textContent = '+';
                dupBtn.title = 'Duplikat halaman';
                dupBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const clone = {
                        ...item,
                        uid: `p-${Date.now()}-${Math.random().toString(36).slice(2, 7)}`,
                    };
                    pageItems.splice(idx + 1, 0, clone);
                    renderPageGrid();
                });

                const rmBtn = document.createElement('button');
                rmBtn.type = 'button';
                rmBtn.className = 'page-mini-btn is-rm';
                rmBtn.textContent = '×';
                rmBtn.title = 'Hapus halaman';
                rmBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    pageItems.splice(idx, 1);
                    renderPageGrid();
                });

                tools.appendChild(rotL);
                tools.appendChild(rotR);
                tools.appendChild(dupBtn);
                tools.appendChild(rmBtn);
                card.appendChild(tools);
            }

            pageGridEl.appendChild(card);
        });

        updateOrganizerStats();
        const renderedCount = pageItems.filter((p) => Boolean(p.thumbDataUrl)).length;
        updateSheetStatusLabel(Math.min(activePdfTotalPages, renderedCount));
    }

    async function loadVisualPdfPages(file, queueEntry) {
        if (!hasVisualPages || !pageSheetWrap) return;

        await destroyActivePdfJs();
        const myRun = ++renderRunId;

        pageSheetWrap.hidden = false;
        if (sheetStatusEl) sheetStatusEl.textContent = 'Membuka dokumen PDF...';

        try {
            const pdfjs = await loadPdfJs();
            const rawBuffer = await file.arrayBuffer();
            if (myRun !== renderRunId) return;

            const loadingTask = pdfjs.getDocument({
                data: new Uint8Array(rawBuffer.slice(0)),
                cMapUrl: `${pdfjsBase}/cmaps/`,
                cMapPacked: true,
                standardFontDataUrl: `${pdfjsBase}/standard_fonts/`,
                wasmUrl: `${pdfjsBase}/wasm/`,
            });

            const doc = await loadingTask.promise;
            if (myRun !== renderRunId) {
                await doc.destroy();
                return;
            }

            activePdfJsDoc = doc;
            activePdfTotalPages = doc.numPages;

            // Update queue item page count metadata
            queueEntry.pageCount = doc.numPages;
            queueEntry.metaTag = `${doc.numPages} hal`;
            const metaSpan = fileListEl.querySelector(`[data-dim-id="${queueEntry.id}"]`);
            if (metaSpan) metaSpan.textContent = `${queueEntry.metaTag} · ${formatBytes(file.size)}`;
            updateMetaBanner();

            // Build initial pageItems
            pageItems = Array.from({ length: doc.numPages }, (_, i) => {
                const pageNo = i + 1;
                let selected = false;
                if (engine === 'pdf-to-image' || engine === 'pdf-to-text') selected = true;
                else if (engine === 'split-pdf') selected = pageNo === 1;
                return {
                    uid: `p-${pageNo}-${Math.random().toString(36).slice(2, 6)}`,
                    sourcePage: pageNo,
                    rotation: 0,
                    selected,
                    thumbDataUrl: null,
                };
            });

            if (engine === 'pdf-to-image' || engine === 'pdf-to-text' || engine === 'split-pdf') {
                syncSelectionToRangeInput();
            } else if ((engine === 'rotate-pdf' || engine === 'watermark-pdf') && rangeInputEl) {
                rangeInputEl.value = '';
            }

            renderPageGrid();

            // Ekstraksi teks cepat duluan untuk PDF ke Teks agar langsung tampil di layar
            if (engine === 'pdf-to-text' && p2tReaderEl) {
                p2tReaderEl.hidden = false;
                if (p2tStatsEl) p2tStatsEl.textContent = `Mengekstrak teks 0 / ${doc.numPages} halaman...`;
                for (let pageNo = 1; pageNo <= doc.numPages; pageNo++) {
                    if (myRun !== renderRunId) return;
                    const page = await doc.getPage(pageNo);
                    const extracted = await extractTextFromPdfPage(page);
                    if (myRun !== renderRunId) return;
                    extractedPageTexts.set(pageNo, extracted);
                    if (p2tStatsEl) p2tStatsEl.textContent = `Mengekstrak teks ${pageNo} / ${doc.numPages} halaman...`;
                }
                updateExtractedTextReader();
            }

            // Render thumbnails progressively
            const canvas = document.createElement('canvas');
            const ctx = canvas.getContext('2d', { alpha: false });

            for (let pageNo = 1; pageNo <= doc.numPages; pageNo++) {
                if (myRun !== renderRunId) return;

                const page = await doc.getPage(pageNo);
                const baseViewport = page.getViewport({ scale: 1 });
                const maxThumbSide = 280;
                const scale = Math.min(0.85, maxThumbSide / Math.max(baseViewport.width, baseViewport.height));
                const viewport = page.getViewport({ scale: Math.max(0.2, scale) });

                canvas.width = Math.max(1, Math.round(viewport.width));
                canvas.height = Math.max(1, Math.round(viewport.height));

                ctx.fillStyle = '#FFFFFF';
                ctx.fillRect(0, 0, canvas.width, canvas.height);

                await page.render({ canvasContext: ctx, viewport }).promise;
                if (myRun !== renderRunId) return;

                const dataUrl = canvas.toDataURL('image/jpeg', 0.82);

                // Update all items referencing this sourcePage (handles duplicated cards too)
                pageItems.forEach((item) => {
                    if (item.sourcePage === pageNo) {
                        item.thumbDataUrl = dataUrl;
                        const cardEl = pageGridEl.querySelector(`[data-uid="${item.uid}"] .page-stage`);
                        if (cardEl) {
                            const previewRotation = engine === 'organize-pdf'
                                ? item.rotation
                                : (engine === 'rotate-pdf' && (!pageItems.some((p) => p.selected) || item.selected)
                                    ? Number(workspace.querySelector('input[name="angle"]:checked')?.value || 90)
                                    : 0);
                            const isGrayNow = engine === 'compress-pdf'
                                && workspace.querySelector('input[name="compress_preset"]:checked')?.value !== 'lossless'
                                && Boolean(document.getElementById('compress-grayscale')?.checked);
                            cardEl.innerHTML = '';
                            const img = document.createElement('img');
                            img.className = `page-thumb-img is-rotated-${previewRotation % 360}` + (isGrayNow ? ' is-grayscale' : '');
                            img.src = dataUrl;
                            img.alt = `Halaman ${pageNo}`;
                            img.style.transform = `rotate(${previewRotation}deg)`;
                            img.draggable = false;
                            cardEl.appendChild(img);
                            if (engine === 'watermark-pdf') {
                                const anySel = pageItems.some((p) => p.selected);
                                if (!anySel || item.selected) {
                                    cardEl.appendChild(buildWatermarkOverlayNode(item.sourcePage, activePdfTotalPages, getWatermarkSettings()));
                                }
                            }
                        }
                    }
                });

                updateSheetStatusLabel(pageNo);
            }
        } catch (err) {
            if (myRun !== renderRunId) return;
            const msg = String(err?.message || err);
            const friendly = /password/i.test(msg)
                ? `File '${file.name}' terkunci password sehingga preview tidak dapat ditampilkan.`
                : `Gagal memuat preview PDF '${file.name}'. Pastikan file PDF valid dan tidak rusak.`;
            if (sheetStatusEl) sheetStatusEl.textContent = friendly;
            showStatus('error', friendly);
        }
    }

    // Bind visual toolbar quick buttons
    if (pageSheetWrap) {
        pageSheetWrap.querySelectorAll('[data-sheet-action]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (activePdfTotalPages === 0) return;
                const action = btn.dataset.sheetAction;

                if (action === 'select-all') {
                    pageItems.forEach((p) => { p.selected = true; });
                    syncSelectionToRangeInput();
                } else if (action === 'select-odd') {
                    pageItems.forEach((p) => { p.selected = p.sourcePage % 2 === 1; });
                    syncSelectionToRangeInput();
                } else if (action === 'select-even') {
                    pageItems.forEach((p) => { p.selected = p.sourcePage % 2 === 0; });
                    syncSelectionToRangeInput();
                } else if (action === 'select-none') {
                    pageItems.forEach((p) => { p.selected = false; });
                    syncSelectionToRangeInput();
                } else if (action === 'rotate-all') {
                    pageItems.forEach((p) => { p.rotation = (p.rotation + 90) % 360; });
                } else if (action === 'reverse') {
                    pageItems.reverse();
                } else if (action === 'reset') {
                    const thumbBySource = new Map();
                    pageItems.forEach((p) => {
                        if (p.thumbDataUrl && !thumbBySource.has(p.sourcePage)) {
                            thumbBySource.set(p.sourcePage, p.thumbDataUrl);
                        }
                    });
                    pageItems = Array.from({ length: activePdfTotalPages }, (_, i) => ({
                        uid: `p-${i + 1}-${Math.random().toString(36).slice(2, 6)}`,
                        sourcePage: i + 1,
                        rotation: 0,
                        selected: false,
                        thumbDataUrl: thumbBySource.get(i + 1) || null,
                    }));
                }

                renderPageGrid();
                if (engine === 'pdf-to-text') updateExtractedTextReader();
            });
        });
    }

    // =========================================================
    // INTERACTIVE PDF SIGNING STUDIO (DRAW / UPLOAD / PLACE)
    // =========================================================
    function redrawSignPad() {
        if (!signPadCanvas) return;
        const ctx = signPadCanvas.getContext('2d');
        ctx.clearRect(0, 0, signPadCanvas.width, signPadCanvas.height);

        for (const stroke of signState.strokes) {
            const pts = stroke.points;
            if (pts.length === 0) continue;
            ctx.save();
            ctx.strokeStyle = stroke.color;
            ctx.fillStyle = stroke.color;
            ctx.lineWidth = stroke.width;
            ctx.lineCap = 'round';
            ctx.lineJoin = 'round';

            if (pts.length === 1) {
                ctx.beginPath();
                ctx.arc(pts[0].x, pts[0].y, stroke.width / 2, 0, Math.PI * 2);
                ctx.fill();
            } else {
                ctx.beginPath();
                ctx.moveTo(pts[0].x, pts[0].y);
                for (let i = 1; i < pts.length - 1; i++) {
                    const midX = (pts[i].x + pts[i + 1].x) / 2;
                    const midY = (pts[i].y + pts[i + 1].y) / 2;
                    ctx.quadraticCurveTo(pts[i].x, pts[i].y, midX, midY);
                }
                const last = pts[pts.length - 1];
                ctx.lineTo(last.x, last.y);
                ctx.stroke();
            }
            ctx.restore();
        }

        if (signPadGuide) {
            signPadGuide.hidden = signState.strokes.length > 0;
        }
    }

    function trimCanvasTransparent(sourceCanvas, padding = 10) {
        const w = sourceCanvas.width;
        const h = sourceCanvas.height;
        const ctx = sourceCanvas.getContext('2d');
        const data = ctx.getImageData(0, 0, w, h).data;

        let minX = w;
        let minY = h;
        let maxX = -1;
        let maxY = -1;

        for (let y = 0; y < h; y++) {
            for (let x = 0; x < w; x++) {
                if (data[(y * w + x) * 4 + 3] > 8) {
                    if (x < minX) minX = x;
                    if (y < minY) minY = y;
                    if (x > maxX) maxX = x;
                    if (y > maxY) maxY = y;
                }
            }
        }

        if (maxX < minX || maxY < minY) return null;

        const sx = Math.max(0, minX - padding);
        const sy = Math.max(0, minY - padding);
        const sw = Math.min(w - sx, maxX - minX + 1 + padding * 2);
        const sh = Math.min(h - sy, maxY - minY + 1 + padding * 2);

        const out = document.createElement('canvas');
        out.width = sw;
        out.height = sh;
        out.getContext('2d').drawImage(sourceCanvas, sx, sy, sw, sh, 0, 0, sw, sh);

        return {
            dataUrl: out.toDataURL('image/png'),
            width: sw,
            height: sh,
        };
    }

    function processUploadedSignatureImage() {
        const rawImg = signState.uploadedRawImg;
        const previewBox = document.getElementById('sign-upload-preview');
        const previewImg = document.getElementById('sign-upload-img');
        if (!rawImg) return;

        const maxSide = 900;
        const scale = Math.min(1, maxSide / Math.max(rawImg.naturalWidth, rawImg.naturalHeight));
        const w = Math.max(1, Math.round(rawImg.naturalWidth * scale));
        const h = Math.max(1, Math.round(rawImg.naturalHeight * scale));

        const canvas = document.createElement('canvas');
        canvas.width = w;
        canvas.height = h;
        const ctx = canvas.getContext('2d', { willReadFrequently: true });
        ctx.drawImage(rawImg, 0, 0, w, h);

        const removeWhite = Boolean(document.getElementById('sign-remove-white')?.checked);
        if (removeWhite) {
            const imgData = ctx.getImageData(0, 0, w, h);
            const d = imgData.data;
            for (let i = 0; i < d.length; i += 4) {
                const a = d[i + 3];
                if (a === 0) continue;
                const lum = 0.299 * d[i] + 0.587 * d[i + 1] + 0.114 * d[i + 2];
                if (lum >= 232) {
                    d[i + 3] = 0;
                } else if (lum > 192) {
                    d[i + 3] = Math.round(a * ((232 - lum) / 40));
                }
            }
            ctx.putImageData(imgData, 0, 0);
        }

        const trimmed = trimCanvasTransparent(canvas, 8) || {
            dataUrl: canvas.toDataURL('image/png'),
            width: w,
            height: h,
        };
        signState.uploadedProcessed = trimmed;

        if (previewImg && previewBox) {
            previewImg.src = trimmed.dataUrl;
            previewBox.hidden = false;
        }
    }

    function syncSignUiCounters() {
        if (!hasSignStudio) return;
        const totalPlaced = signState.placements.length;
        const onThisPage = signState.placements.filter((p) => p.pageNo === signState.currentPage).length;

        if (signCountPill) {
            signCountPill.className = 'telemetry-pill' + (totalPlaced > 0 ? ' is-saving' : '');
            signCountPill.textContent = `${totalPlaced} TTD ditempel`;
        }
        if (signDupAllBtn) {
            signDupAllBtn.hidden = !(onThisPage > 0 && signState.totalPages > 1);
        }
        if (signPageIndicator) {
            signPageIndicator.textContent = `HAL ${signState.currentPage} / ${Math.max(1, signState.totalPages)}`;
        }
        if (signPrevBtn) signPrevBtn.disabled = signState.currentPage <= 1;
        if (signNextBtn) signNextBtn.disabled = signState.currentPage >= signState.totalPages;
        submitBtn.disabled = queue.length === 0 || totalPlaced === 0;
    }

    function renderSignOverlays() {
        if (!signOverlayLayer) return;
        signOverlayLayer.innerHTML = '';

        const currentPlacements = signState.placements.filter((p) => p.pageNo === signState.currentPage);

        currentPlacements.forEach((p) => {
            const box = document.createElement('div');
            box.className = 'sig-placed';
            box.style.left = `${(p.x * 100).toFixed(3)}%`;
            box.style.top = `${(p.y * 100).toFixed(3)}%`;
            box.style.width = `${(p.w * 100).toFixed(3)}%`;
            box.style.height = `${(p.h * 100).toFixed(3)}%`;

            const img = document.createElement('img');
            img.src = p.dataUrl;
            img.alt = 'Tanda tangan';
            box.appendChild(img);

            const rmBtn = document.createElement('button');
            rmBtn.type = 'button';
            rmBtn.className = 'sig-remove';
            rmBtn.textContent = '×';
            rmBtn.title = 'Hapus tanda tangan ini';
            rmBtn.addEventListener('pointerdown', (e) => e.stopPropagation());
            rmBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                signState.placements = signState.placements.filter((item) => item.id !== p.id);
                renderSignOverlays();
            });
            box.appendChild(rmBtn);

            const resizeHandle = document.createElement('span');
            resizeHandle.className = 'sig-resize-se';
            resizeHandle.dataset.sigResize = 'se';
            box.appendChild(resizeHandle);

            let dragInfo = null;
            box.addEventListener('pointerdown', (e) => {
                e.preventDefault();
                e.stopPropagation();
                const rect = signOverlayLayer.getBoundingClientRect();
                if (rect.width <= 0 || rect.height <= 0) return;

                const mode = e.target?.dataset?.sigResize ? 'resize' : 'move';
                dragInfo = {
                    mode,
                    startX: e.clientX,
                    startY: e.clientY,
                    rect,
                    orig: { x: p.x, y: p.y, w: p.w, h: p.h },
                };
                box.classList.add('is-dragging');
                box.setPointerCapture(e.pointerId);
            });

            box.addEventListener('pointermove', (e) => {
                if (!dragInfo) return;
                const { mode, startX, startY, rect, orig } = dragInfo;
                const dx = (e.clientX - startX) / rect.width;
                const dy = (e.clientY - startY) / rect.height;

                if (mode === 'move') {
                    p.x = Math.max(0, Math.min(1 - p.w, orig.x + dx));
                    p.y = Math.max(0, Math.min(1 - p.h, orig.y + dy));
                } else {
                    const pageAspect = rect.width / Math.max(1, rect.height);
                    const normRatio = p.aspect / pageAspect; // p.w / p.h
                    let newW = Math.max(0.06, Math.min(1 - orig.x, orig.w + dx));
                    let newH = newW / normRatio;
                    if (orig.y + newH > 1) {
                        newH = 1 - orig.y;
                        newW = newH * normRatio;
                    }
                    p.w = Math.max(0.05, newW);
                    p.h = Math.max(0.03, newH);
                }

                box.style.left = `${(p.x * 100).toFixed(3)}%`;
                box.style.top = `${(p.y * 100).toFixed(3)}%`;
                box.style.width = `${(p.w * 100).toFixed(3)}%`;
                box.style.height = `${(p.h * 100).toFixed(3)}%`;
            });

            const endDrag = () => {
                if (!dragInfo) return;
                dragInfo = null;
                box.classList.remove('is-dragging');
            };
            box.addEventListener('pointerup', endDrag);
            box.addEventListener('pointercancel', endDrag);

            signOverlayLayer.appendChild(box);
        });

        syncSignUiCounters();
    }

    async function renderSignPage(pageNo) {
        if (!activePdfJsDoc || !signPdfCanvas) return;
        const myRun = renderRunId;
        const clamped = Math.max(1, Math.min(activePdfJsDoc.numPages, pageNo));
        signState.currentPage = clamped;

        const page = await activePdfJsDoc.getPage(clamped);
        if (myRun !== renderRunId) return;

        const baseVp = page.getViewport({ scale: 1 });
        const targetW = 720;
        const scale = Math.max(0.8, Math.min(2.0, targetW / baseVp.width));
        const vp = page.getViewport({ scale });

        signState.pageW = baseVp.width;
        signState.pageH = baseVp.height;

        signPdfCanvas.width = Math.max(1, Math.round(vp.width));
        signPdfCanvas.height = Math.max(1, Math.round(vp.height));
        const ctx = signPdfCanvas.getContext('2d', { alpha: false });
        ctx.fillStyle = '#FFFFFF';
        ctx.fillRect(0, 0, signPdfCanvas.width, signPdfCanvas.height);

        await page.render({ canvasContext: ctx, viewport: vp }).promise;
        if (myRun !== renderRunId) return;

        renderSignOverlays();
    }

    async function loadSignPdfDocument(file, queueEntry) {
        if (!hasSignStudio || !signStudioEl) return;

        await destroyActivePdfJs();
        const myRun = ++renderRunId;
        signStudioEl.hidden = false;

        try {
            const pdfjs = await loadPdfJs();
            const rawBuffer = await file.arrayBuffer();
            if (myRun !== renderRunId) return;

            const doc = await pdfjs.getDocument({
                data: new Uint8Array(rawBuffer.slice(0)),
                cMapUrl: `${pdfjsBase}/cmaps/`,
                cMapPacked: true,
                standardFontDataUrl: `${pdfjsBase}/standard_fonts/`,
                wasmUrl: `${pdfjsBase}/wasm/`,
            }).promise;

            if (myRun !== renderRunId) {
                await doc.destroy();
                return;
            }

            activePdfJsDoc = doc;
            activePdfTotalPages = doc.numPages;
            signState.totalPages = doc.numPages;
            signState.currentPage = 1;
            signState.placements = [];

            queueEntry.pageCount = doc.numPages;
            queueEntry.metaTag = `${doc.numPages} hal`;
            const metaSpan = fileListEl.querySelector(`[data-dim-id="${queueEntry.id}"]`);
            if (metaSpan) metaSpan.textContent = `${queueEntry.metaTag} · ${formatBytes(file.size)}`;
            updateMetaBanner();

            await renderSignPage(1);
        } catch (err) {
            if (myRun !== renderRunId) return;
            const msg = String(err?.message || err);
            showStatus(
                'error',
                /password/i.test(msg)
                    ? `File '${file.name}' terkunci password sehingga tidak dapat ditandatangani.`
                    : `Gagal membuka PDF '${file.name}'. Pastikan file PDF valid dan tidak rusak.`
            );
        }
    }

    if (hasSignStudio && signStudioEl) {
        // Source tab switch (Draw vs Upload)
        workspace.querySelectorAll('input[name="sign_source"]').forEach((r) => {
            r.addEventListener('change', () => {
                signState.sourceMode = r.value;
                document.getElementById('sign-draw-panel').hidden = r.value !== 'draw';
                document.getElementById('sign-upload-panel').hidden = r.value !== 'upload';
            });
        });

        // Ink color & pen width
        workspace.querySelectorAll('[data-ink-color]').forEach((btn) => {
            btn.addEventListener('click', () => {
                signState.inkColor = btn.dataset.inkColor;
                workspace.querySelectorAll('[data-ink-color]').forEach((b) => b.classList.toggle('is-active', b === btn));
            });
        });

        const penWidthEl = document.getElementById('sign-pen-width');
        const penWidthVal = document.getElementById('sign-width-val');
        penWidthEl?.addEventListener('input', () => {
            signState.penWidth = Number(penWidthEl.value);
            if (penWidthVal) penWidthVal.textContent = `${signState.penWidth.toFixed(1)} px`;
        });

        // Smooth Bézier drawing pad
        let drawingStroke = null;
        function padCoords(e) {
            const rect = signPadCanvas.getBoundingClientRect();
            return {
                x: ((e.clientX - rect.left) / rect.width) * signPadCanvas.width,
                y: ((e.clientY - rect.top) / rect.height) * signPadCanvas.height,
            };
        }

        signPadCanvas?.addEventListener('pointerdown', (e) => {
            e.preventDefault();
            signPadCanvas.setPointerCapture(e.pointerId);
            drawingStroke = {
                color: signState.inkColor,
                width: signState.penWidth * 1.6,
                points: [padCoords(e)],
            };
            signState.strokes.push(drawingStroke);
            redrawSignPad();
        });

        signPadCanvas?.addEventListener('pointermove', (e) => {
            if (!drawingStroke) return;
            drawingStroke.points.push(padCoords(e));
            redrawSignPad();
        });

        const endStroke = () => { drawingStroke = null; };
        signPadCanvas?.addEventListener('pointerup', endStroke);
        signPadCanvas?.addEventListener('pointercancel', endStroke);

        document.getElementById('sign-pad-undo')?.addEventListener('click', () => {
            signState.strokes.pop();
            redrawSignPad();
        });

        document.getElementById('sign-pad-clear')?.addEventListener('click', () => {
            signState.strokes = [];
            redrawSignPad();
        });

        // Upload signature image
        const signImgInput = document.getElementById('sign-img-input');
        document.getElementById('sign-img-pick-btn')?.addEventListener('click', () => signImgInput?.click());
        signImgInput?.addEventListener('change', () => {
            const f = signImgInput.files?.[0];
            if (!f) return;
            const url = URL.createObjectURL(f);
            const img = new Image();
            img.onload = () => {
                URL.revokeObjectURL(url);
                signState.uploadedRawImg = img;
                processUploadedSignatureImage();
            };
            img.src = url;
            signImgInput.value = '';
        });

        document.getElementById('sign-remove-white')?.addEventListener('change', processUploadedSignatureImage);

        // Place signature onto current page
        signPlaceBtn?.addEventListener('click', () => {
            if (!activePdfJsDoc) return;
            let sig = null;
            if (signState.sourceMode === 'draw') {
                sig = trimCanvasTransparent(signPadCanvas, 10);
                if (!sig) {
                    showStatus('error', 'Gambar tanda tangan terlebih dahulu di kanvas sebelah kanan.');
                    return;
                }
            } else {
                sig = signState.uploadedProcessed;
                if (!sig) {
                    showStatus('error', 'Pilih file gambar tanda tangan terlebih dahulu.');
                    return;
                }
            }

            hideStatus();
            const sigAspect = sig.width / Math.max(1, sig.height);
            const pageAspect = signState.pageW / Math.max(1, signState.pageH);
            const nw = 0.28;
            let nh = (nw * pageAspect) / sigAspect;
            let finalW = nw;
            if (nh > 0.28) {
                nh = 0.24;
                finalW = (nh * sigAspect) / pageAspect;
            }

            const existingOnPage = signState.placements.filter((p) => p.pageNo === signState.currentPage).length;
            const offset = Math.min(0.18, existingOnPage * 0.04);

            signState.placements.push({
                id: `sig-${Date.now()}-${Math.random().toString(36).slice(2, 7)}`,
                pageNo: signState.currentPage,
                dataUrl: sig.dataUrl,
                aspect: sigAspect,
                x: Math.max(0.05, Math.min(1 - finalW - 0.04, 0.64 - offset)),
                y: Math.max(0.05, Math.min(1 - nh - 0.04, 0.82 - nh - offset)),
                w: finalW,
                h: nh,
            });

            renderSignOverlays();
        });

        // Pager buttons & Duplicate to all pages
        signPrevBtn?.addEventListener('click', () => {
            if (signState.currentPage > 1) renderSignPage(signState.currentPage - 1);
        });
        signNextBtn?.addEventListener('click', () => {
            if (signState.currentPage < signState.totalPages) renderSignPage(signState.currentPage + 1);
        });
        signDupAllBtn?.addEventListener('click', () => {
            const sourceList = signState.placements.filter((p) => p.pageNo === signState.currentPage);
            if (sourceList.length === 0) return;
            for (let pageNo = 1; pageNo <= signState.totalPages; pageNo++) {
                if (pageNo === signState.currentPage) continue;
                sourceList.forEach((src) => {
                    signState.placements.push({
                        ...src,
                        id: `sig-${Date.now()}-${pageNo}-${Math.random().toString(36).slice(2, 6)}`,
                        pageNo,
                    });
                });
            }
            renderSignOverlays();
            showStatus('success', `Tanda tangan disalin ke seluruh ${signState.totalPages} halaman.`);
        });
    }

    // =========================================================
    // LIVE WATERMARK GAMBAR & KTP STUDIO (100% BROWSER CANVAS)
    // =========================================================
    function formatIndonesianToday() {
        try {
            return new Intl.DateTimeFormat('id-ID', {
                day: 'numeric',
                month: 'long',
                year: 'numeric',
            }).format(new Date());
        } catch {
            return new Date().toISOString().slice(0, 10);
        }
    }

    function getWmiSettings() {
        const baseText = (document.getElementById('wmi-text')?.value || '').trim();
        const appendDate = Boolean(document.getElementById('wmi-append-date')?.checked);
        const fullText = baseText !== '' && appendDate
            ? `${baseText} • ${formatIndonesianToday()}`
            : baseText;

        return {
            enableText: Boolean(document.getElementById('wmi-enable-text')?.checked),
            text: fullText,
            position: document.getElementById('wmi-position')?.value || 'tile',
            angle: Number(document.getElementById('wmi-angle')?.value ?? -24),
            sizePct: Number(document.getElementById('wmi-size')?.value || 4.5),
            spacing: Number(document.getElementById('wmi-spacing')?.value || 2.4),
            opacity: Number(document.getElementById('wmi-opacity')?.value || 42) / 100,
            color: document.getElementById('wmi-color')?.value || '#D92D20',
            shadow: Boolean(document.getElementById('wmi-shadow')?.checked),
            enableLogo: Boolean(document.getElementById('wmi-enable-logo')?.checked),
            logoPos: document.getElementById('wmi-logo-pos')?.value || 'bottom-right',
            logoScale: Number(document.getElementById('wmi-logo-scale')?.value || 22) / 100,
            logoOpacity: Number(document.getElementById('wmi-logo-opacity')?.value || 70) / 100,
            format: workspace.querySelector('input[name="wmi_format"]:checked')?.value || 'jpg',
            quality: Number(document.getElementById('wmi-quality')?.value || 92) / 100,
        };
    }

    function drawWmiTextStyled(ctx, text, x, y, fontPx, cfg) {
        if (cfg.shadow) {
            ctx.save();
            const isLight = /^#(f|e|d)/i.test(cfg.color);
            ctx.lineJoin = 'round';
            ctx.lineWidth = Math.max(1.5, fontPx * 0.09);
            ctx.strokeStyle = isLight ? 'rgba(17, 17, 19, 0.55)' : 'rgba(255, 255, 255, 0.72)';
            ctx.strokeText(text, x, y);
            ctx.restore();
        }
        ctx.fillText(text, x, y);
    }

    function renderWatermarkOntoCanvas(canvas, srcImg, cfg) {
        const W = canvas.width;
        const H = canvas.height;
        const ctx = canvas.getContext('2d');

        ctx.clearRect(0, 0, W, H);
        if (cfg.format === 'jpg') {
            ctx.fillStyle = '#FFFFFF';
            ctx.fillRect(0, 0, W, H);
        }
        ctx.drawImage(srcImg, 0, 0, W, H);

        // 1. Watermark Teks (Stempel KTP berulang miring / Diagonal / Pojok)
        if (cfg.enableText && cfg.text !== '') {
            const baseDim = Math.min(W, H);
            const fontPx = Math.max(12, Math.round(baseDim * (cfg.sizePct / 100)));
            ctx.save();
            ctx.globalAlpha = cfg.opacity;
            ctx.fillStyle = cfg.color;
            ctx.font = `700 ${fontPx}px "Plus Jakarta Sans", "Segoe UI", system-ui, sans-serif`;
            ctx.textBaseline = 'middle';

            if (cfg.position === 'tile') {
                const unit = `${cfg.text}   •   `;
                const unitW = Math.max(40, ctx.measureText(unit).width);
                const rowStep = Math.max(fontPx * 1.35, fontPx * cfg.spacing);
                const diag = Math.hypot(W, H);
                const rad = (cfg.angle * Math.PI) / 180;

                ctx.translate(W / 2, H / 2);
                ctx.rotate(rad);
                ctx.textAlign = 'left';

                const maxRows = Math.ceil(diag / rowStep) + 1;
                for (let row = -maxRows; row <= maxRows; row++) {
                    const y = row * rowStep;
                    const stagger = (((row % 2) + 2) % 2 === 1) ? unitW * 0.45 : 0;
                    for (let x = -diag - unitW + stagger; x <= diag + unitW; x += unitW) {
                        drawWmiTextStyled(ctx, unit, x, y, fontPx, cfg);
                    }
                }
            } else if (cfg.position === 'diagonal' || cfg.position === 'center') {
                const rad = cfg.position === 'diagonal' ? (cfg.angle * Math.PI) / 180 : 0;
                const maxSpan = cfg.position === 'diagonal' ? Math.hypot(W, H) * 0.8 : W * 0.86;
                let effPx = fontPx * 1.45;
                ctx.font = `800 ${Math.round(effPx)}px "Plus Jakarta Sans", "Segoe UI", system-ui, sans-serif`;
                const measured = ctx.measureText(cfg.text).width;
                if (measured > maxSpan && measured > 0) {
                    effPx = Math.max(12, Math.floor(effPx * (maxSpan / measured)));
                    ctx.font = `800 ${effPx}px "Plus Jakarta Sans", "Segoe UI", system-ui, sans-serif`;
                }
                ctx.translate(W / 2, H / 2);
                ctx.rotate(rad);
                ctx.textAlign = 'center';
                drawWmiTextStyled(ctx, cfg.text, 0, 0, effPx, cfg);
            } else {
                const padX = Math.max(14, Math.round(W * 0.032));
                const padY = Math.max(14, Math.round(H * 0.035));
                let x = W - padX;
                let y = H - padY - fontPx * 0.45;

                if (cfg.position.endsWith('left')) {
                    ctx.textAlign = 'left';
                    x = padX;
                } else if (cfg.position.endsWith('center')) {
                    ctx.textAlign = 'center';
                    x = W / 2;
                } else {
                    ctx.textAlign = 'right';
                    x = W - padX;
                }

                if (cfg.position.startsWith('top')) {
                    y = padY + fontPx * 0.45;
                }

                drawWmiTextStyled(ctx, cfg.text, x, y, fontPx, cfg);
            }

            ctx.restore();
        }

        // 2. Watermark Logo PNG (Opsional)
        if (cfg.enableLogo && wmiState.logoImg) {
            const logo = wmiState.logoImg;
            const logoW = Math.max(16, Math.round(W * cfg.logoScale));
            const logoH = Math.max(16, Math.round(logoW * (logo.naturalHeight / Math.max(1, logo.naturalWidth))));

            ctx.save();
            ctx.globalAlpha = cfg.logoOpacity;

            if (cfg.logoPos === 'tile') {
                const stepX = Math.max(logoW * 1.8, 80);
                const stepY = Math.max(logoH * 2.1, 80);
                const diag = Math.hypot(W, H);
                ctx.translate(W / 2, H / 2);
                ctx.rotate((-24 * Math.PI) / 180);
                for (let row = -Math.ceil(diag / stepY); row <= Math.ceil(diag / stepY); row++) {
                    const stagger = (((row % 2) + 2) % 2 === 1) ? stepX * 0.5 : 0;
                    for (let x = -diag + stagger; x <= diag; x += stepX) {
                        ctx.drawImage(logo, x - logoW / 2, row * stepY - logoH / 2, logoW, logoH);
                    }
                }
            } else {
                const padX = Math.max(14, Math.round(W * 0.03));
                const padY = Math.max(14, Math.round(H * 0.03));
                let lx = W - padX - logoW;
                let ly = H - padY - logoH;

                if (cfg.logoPos === 'center') {
                    lx = (W - logoW) / 2;
                    ly = (H - logoH) / 2;
                } else {
                    if (cfg.logoPos.endsWith('left')) lx = padX;
                    if (cfg.logoPos.startsWith('top')) ly = padY;
                }

                ctx.drawImage(logo, lx, ly, logoW, logoH);
            }

            ctx.restore();
        }
    }

    function renderWmiLivePreview() {
        if (!hasWmImageStudio || !wmiPreviewCanvas || !wmiState.sourceImg) return;
        const src = wmiState.sourceImg;
        const maxPreviewSide = 1200;
        const scale = Math.min(1, maxPreviewSide / Math.max(src.naturalWidth, src.naturalHeight));
        wmiPreviewCanvas.width = Math.max(1, Math.round(src.naturalWidth * scale));
        wmiPreviewCanvas.height = Math.max(1, Math.round(src.naturalHeight * scale));
        renderWatermarkOntoCanvas(wmiPreviewCanvas, src, getWmiSettings());
    }

    function loadActiveWmiImage() {
        if (!hasWmImageStudio || !wmImgStudioEl) return;

        if (queue.length === 0) {
            wmImgStudioEl.hidden = true;
            wmiState.sourceImg = null;
            return;
        }

        wmImgStudioEl.hidden = false;
        if (wmiState.activeIndex >= queue.length) wmiState.activeIndex = 0;

        const item = queue[wmiState.activeIndex];
        const img = new Image();
        img.onload = () => {
            wmiState.sourceImg = img;
            if (wmiPreviewName) wmiPreviewName.textContent = item.file.name.toUpperCase();
            if (wmiPreviewDim) wmiPreviewDim.textContent = `${img.naturalWidth} × ${img.naturalHeight} px · PRIVAT DI BROWSER`;
            renderWmiLivePreview();
        };
        img.src = item.previewUrl;
    }

    if (hasWmImageStudio && wmImgStudioEl) {
        const wmiEnableText = document.getElementById('wmi-enable-text');
        const wmiTextControls = document.getElementById('wmi-text-controls');
        const wmiTextInput = document.getElementById('wmi-text');
        const wmiPosEl = document.getElementById('wmi-position');
        const wmiAngleField = document.getElementById('field-wmi-angle');
        const wmiSpacingField = document.getElementById('field-wmi-spacing');
        const wmiAngleEl = document.getElementById('wmi-angle');
        const wmiAngleVal = document.getElementById('wmi-angle-value');
        const wmiSizeEl = document.getElementById('wmi-size');
        const wmiSizeVal = document.getElementById('wmi-size-value');
        const wmiSpacingEl = document.getElementById('wmi-spacing');
        const wmiSpacingVal = document.getElementById('wmi-spacing-value');
        const wmiOpacityEl = document.getElementById('wmi-opacity');
        const wmiOpacityVal = document.getElementById('wmi-opacity-value');
        const wmiColorEl = document.getElementById('wmi-color');
        const wmiColorCode = document.getElementById('wmi-color-code');
        const wmiEnableLogo = document.getElementById('wmi-enable-logo');
        const wmiLogoControls = document.getElementById('wmi-logo-controls');
        const wmiLogoScale = document.getElementById('wmi-logo-scale');
        const wmiLogoScaleVal = document.getElementById('wmi-logo-scale-val');
        const wmiLogoOpacity = document.getElementById('wmi-logo-opacity');
        const wmiLogoOpacityVal = document.getElementById('wmi-logo-opacity-val');
        const wmiQualityEl = document.getElementById('wmi-quality');
        const wmiQualityVal = document.getElementById('wmi-quality-val');

        function syncWmiUi() {
            if (wmiTextControls) wmiTextControls.hidden = !wmiEnableText?.checked;
            if (wmiLogoControls) wmiLogoControls.hidden = !wmiEnableLogo?.checked;
            const pos = wmiPosEl?.value || 'tile';
            if (wmiAngleField) wmiAngleField.hidden = !(pos === 'tile' || pos === 'diagonal');
            if (wmiSpacingField) wmiSpacingField.hidden = pos !== 'tile';
            const fmt = workspace.querySelector('input[name="wmi_format"]:checked')?.value || 'jpg';
            if (wmiQualityEl) wmiQualityEl.disabled = fmt === 'png';
            renderWmiLivePreview();
        }

        [wmiEnableText, wmiEnableLogo, wmiPosEl, document.getElementById('wmi-append-date'), document.getElementById('wmi-shadow'), document.getElementById('wmi-logo-pos')].forEach((el) => {
            el?.addEventListener('change', syncWmiUi);
        });
        wmiTextInput?.addEventListener('input', renderWmiLivePreview);

        wmiAngleEl?.addEventListener('input', () => {
            if (wmiAngleVal) wmiAngleVal.textContent = `${wmiAngleEl.value}°`;
            renderWmiLivePreview();
        });
        wmiSizeEl?.addEventListener('input', () => {
            if (wmiSizeVal) wmiSizeVal.textContent = `${wmiSizeEl.value}%`;
            renderWmiLivePreview();
        });
        wmiSpacingEl?.addEventListener('input', () => {
            if (wmiSpacingVal) wmiSpacingVal.textContent = `${Number(wmiSpacingEl.value).toFixed(1)}×`;
            renderWmiLivePreview();
        });
        wmiOpacityEl?.addEventListener('input', () => {
            if (wmiOpacityVal) wmiOpacityVal.textContent = `${wmiOpacityEl.value}%`;
            renderWmiLivePreview();
        });
        wmiColorEl?.addEventListener('input', () => {
            if (wmiColorCode) wmiColorCode.textContent = wmiColorEl.value.toUpperCase();
            workspace.querySelectorAll('[data-wmi-color]').forEach((b) => b.classList.remove('is-active'));
            renderWmiLivePreview();
        });

        workspace.querySelectorAll('[data-wmi-preset]').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (wmiTextInput) wmiTextInput.value = btn.dataset.wmiPreset;
                if (wmiEnableText) wmiEnableText.checked = true;
                syncWmiUi();
            });
        });

        workspace.querySelectorAll('[data-wmi-color]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const c = btn.dataset.wmiColor;
                if (wmiColorEl) wmiColorEl.value = c;
                if (wmiColorCode) wmiColorCode.textContent = c.toUpperCase();
                workspace.querySelectorAll('[data-wmi-color]').forEach((b) => b.classList.toggle('is-active', b === btn));
                renderWmiLivePreview();
            });
        });

        wmiLogoScale?.addEventListener('input', () => {
            if (wmiLogoScaleVal) wmiLogoScaleVal.textContent = `${wmiLogoScale.value}%`;
            renderWmiLivePreview();
        });
        wmiLogoOpacity?.addEventListener('input', () => {
            if (wmiLogoOpacityVal) wmiLogoOpacityVal.textContent = `${wmiLogoOpacity.value}%`;
            renderWmiLivePreview();
        });

        const wmiLogoInput = document.getElementById('wmi-logo-input');
        let wmiLogoUrl = null;
        document.getElementById('wmi-logo-pick-btn')?.addEventListener('click', () => wmiLogoInput?.click());
        wmiLogoInput?.addEventListener('change', () => {
            const f = wmiLogoInput.files?.[0];
            if (!f) return;
            if (wmiLogoUrl) URL.revokeObjectURL(wmiLogoUrl);
            wmiLogoUrl = URL.createObjectURL(f);
            const img = new Image();
            img.onload = () => {
                wmiState.logoImg = img;
                const prev = document.getElementById('wmi-logo-preview');
                const prevImg = document.getElementById('wmi-logo-img');
                if (prev && prevImg) {
                    prevImg.src = wmiLogoUrl;
                    prev.hidden = false;
                }
                renderWmiLivePreview();
            };
            img.src = wmiLogoUrl;
            wmiLogoInput.value = '';
        });

        workspace.querySelectorAll('input[name="wmi_format"]').forEach((r) => r.addEventListener('change', syncWmiUi));
        wmiQualityEl?.addEventListener('input', () => {
            if (wmiQualityVal) wmiQualityVal.textContent = `${wmiQualityEl.value}%`;
        });

        syncWmiUi();
    }

    // =========================================================
    // LIVE IMAGE STUDIO (BEFORE/AFTER COMPARATOR + CROPPER)
    // =========================================================
    const RATIO_MAP = {
        free: null,
        '1:1': 1,
        '16:9': 16 / 9,
        '4:5': 4 / 5,
        '9:16': 9 / 16,
        '3:4': 3 / 4,
        '2:3': 2 / 3,
    };

    function resetImgStudioUrls() {
        if (imgState.beforeUrl) {
            URL.revokeObjectURL(imgState.beforeUrl);
            imgState.beforeUrl = null;
        }
        if (imgState.afterUrl) {
            URL.revokeObjectURL(imgState.afterUrl);
            imgState.afterUrl = null;
        }
        if (imgState.previewAbort) {
            imgState.previewAbort.abort();
            imgState.previewAbort = null;
        }
        clearTimeout(imgState.previewTimer);
    }

    function resetImgTransforms(keepMode = true) {
        imgState.rotate = 0;
        imgState.flipH = false;
        imgState.flipV = false;
        imgState.ratio = 'free';
        imgState.crop = { x: 0, y: 0, w: 1, h: 1 };
        if (!keepMode) imgState.mode = defaultStudioMode;
        syncTransformButtons();
        syncRatioButtons();
    }

    function isCropActive() {
        const c = imgState.crop;
        return !(c.x <= 0.002 && c.y <= 0.002 && c.w >= 0.996 && c.h >= 0.996);
    }

    function syncSplitCss() {
        if (!cmpStageEl) return;
        const s = Math.max(0, Math.min(100, imgState.splitPct));
        const clipSplit = imgState.zoomed ? 50 + (s - 50) / 2 : s;
        cmpStageEl.style.setProperty('--split', `${s.toFixed(2)}%`);
        cmpStageEl.style.setProperty('--clip-split', `${clipSplit.toFixed(2)}%`);
        cmpStageEl.classList.toggle('is-zoomed', imgState.zoomed);
        if (cmpDividerEl) cmpDividerEl.setAttribute('aria-valuenow', String(Math.round(s)));
        if (cmpZoomBtn) cmpZoomBtn.textContent = imgState.zoomed ? 'Zoom 2×' : 'Zoom 1×';
    }

    function syncStudioModeUi() {
        if (!imgStudioEl) return;
        imgStudioEl.querySelectorAll('[data-studio-mode]').forEach((btn) => {
            btn.classList.toggle('is-active', btn.dataset.studioMode === imgState.mode);
        });
        imgStudioEl.querySelectorAll('[data-studio-pane]').forEach((pane) => {
            pane.classList.toggle('is-active', pane.dataset.studioPane === imgState.mode);
        });
        if (cmpZoomBtn) cmpZoomBtn.hidden = imgState.mode !== 'compare';
        if (imgState.mode === 'crop') {
            renderCropBoxUi();
        } else if (queue.length > 0) {
            scheduleImagePreview(true);
        }
    }

    function syncTransformButtons() {
        if (!imgStudioEl) return;
        const fh = imgStudioEl.querySelector('[data-img-transform="flip-h"]');
        const fv = imgStudioEl.querySelector('[data-img-transform="flip-v"]');
        if (fh) fh.classList.toggle('is-active', imgState.flipH);
        if (fv) fv.classList.toggle('is-active', imgState.flipV);
    }

    function syncRatioButtons() {
        if (!imgStudioEl) return;
        imgStudioEl.querySelectorAll('[data-crop-ratio]').forEach((btn) => {
            btn.classList.toggle('is-active', btn.dataset.cropRatio === imgState.ratio);
        });
    }

    function buildTransformedCanvas() {
        if (!imgState.sourceImg) return null;
        const src = imgState.sourceImg;
        const swap = imgState.rotate === 90 || imgState.rotate === 270;
        const w = swap ? src.naturalHeight : src.naturalWidth;
        const h = swap ? src.naturalWidth : src.naturalHeight;

        const canvas = document.createElement('canvas');
        canvas.width = w;
        canvas.height = h;
        const ctx = canvas.getContext('2d');

        ctx.save();
        ctx.translate(w / 2, h / 2);
        // Scale sebelum rotate di matriks Canvas -> rotate diterapkan dulu, lalu flip di sumbu layar (selaras dengan server)
        ctx.scale(imgState.flipH ? -1 : 1, imgState.flipV ? -1 : 1);
        if (imgState.rotate !== 0) {
            ctx.rotate((imgState.rotate * Math.PI) / 180);
        }
        ctx.drawImage(src, -src.naturalWidth / 2, -src.naturalHeight / 2);
        ctx.restore();

        imgState.transformedCanvas = canvas;
        imgState.transformedW = w;
        imgState.transformedH = h;

        if (cropPreviewImg) {
            cropPreviewImg.src = canvas.toDataURL('image/png');
        }

        return canvas;
    }

    function applyAspectRatioPreset(ratioKey) {
        imgState.ratio = ratioKey;
        syncRatioButtons();
        const targetRatio = RATIO_MAP[ratioKey];

        if (!targetRatio || !imgState.transformedW || !imgState.transformedH) {
            imgState.crop = { x: 0, y: 0, w: 1, h: 1 };
            renderCropBoxUi();
            return;
        }

        const imgW = imgState.transformedW;
        const imgH = imgState.transformedH;
        const imgRatio = imgW / imgH;

        let nw = 1;
        let nh = 1;
        if (imgRatio > targetRatio) {
            nh = 1;
            nw = (imgH * targetRatio) / imgW;
        } else {
            nw = 1;
            nh = (imgW / targetRatio) / imgH;
        }

        imgState.crop = {
            x: (1 - nw) / 2,
            y: (1 - nh) / 2,
            w: nw,
            h: nh,
        };
        renderCropBoxUi();
    }

    function renderCropBoxUi() {
        if (!cropBoxEl) return;
        const c = imgState.crop;
        cropBoxEl.style.left = `${(c.x * 100).toFixed(3)}%`;
        cropBoxEl.style.top = `${(c.y * 100).toFixed(3)}%`;
        cropBoxEl.style.width = `${(c.w * 100).toFixed(3)}%`;
        cropBoxEl.style.height = `${(c.h * 100).toFixed(3)}%`;

        if (cropDimPill && imgState.transformedW > 0) {
            const pxW = Math.max(1, Math.round(c.w * imgState.transformedW));
            const pxH = Math.max(1, Math.round(c.h * imgState.transformedH));
            const rotTag = imgState.rotate ? ` · ${imgState.rotate}°` : '';
            cropDimPill.textContent = `${pxW} × ${pxH} px${rotTag}`;
            if (imgState.mode === 'crop' && studioDeltaPill) {
                studioDeltaPill.className = 'telemetry-pill';
                studioDeltaPill.textContent = `CROP ${pxW} × ${pxH} px${rotTag}`;
            }
        }
    }

    function syncAfterImageOverlaySize() {
        if (!cmpBeforeImg || !cmpAfterImg) return;
        if (cmpBeforeImg.clientWidth > 0 && cmpBeforeImg.clientHeight > 0) {
            cmpAfterImg.style.width = `${cmpBeforeImg.clientWidth}px`;
            cmpAfterImg.style.height = `${cmpBeforeImg.clientHeight}px`;
        }
    }

    function computeTargetResize(origW, origH) {
        const rawW = Number(workspace.querySelector('input[name="max_width"]')?.value || 0);
        const rawH = Number(workspace.querySelector('input[name="max_height"]')?.value || 0);
        const keepRatio = Boolean(workspace.querySelector('input[type="checkbox"][name="keep_aspect_ratio"]')?.checked);

        const targetW = rawW >= 16 ? Math.min(8000, Math.round(rawW)) : null;
        const targetH = rawH >= 16 ? Math.min(8000, Math.round(rawH)) : null;

        if (targetW === null && targetH === null) return [origW, origH];

        let newW = origW;
        let newH = origH;

        if (keepRatio) {
            if (targetW !== null && targetH !== null) {
                const r = Math.min(targetW / origW, targetH / origH);
                newW = Math.max(1, Math.round(origW * r));
                newH = Math.max(1, Math.round(origH * r));
            } else if (targetW !== null) {
                const r = targetW / origW;
                newW = targetW;
                newH = Math.max(1, Math.round(origH * r));
            } else {
                const r = targetH / origH;
                newH = targetH;
                newW = Math.max(1, Math.round(origW * r));
            }
        } else {
            newW = targetW ?? origW;
            newH = targetH ?? origH;
        }

        return [Math.max(1, Math.min(8000, newW)), Math.max(1, Math.min(8000, newH))];
    }

    function scheduleImagePreview(immediate = false) {
        if (!hasImageStudio || queue.length === 0 || !imgState.transformedCanvas) return;
        clearTimeout(imgState.previewTimer);
        if (immediate) {
            renderLiveImageComparison();
        } else {
            imgState.previewTimer = setTimeout(renderLiveImageComparison, 110);
        }
    }

    async function renderLiveImageComparison() {
        if (!hasImageStudio || queue.length === 0 || !imgState.transformedCanvas) return;

        const runId = ++imgState.previewRunId;
        if (imgState.previewAbort) {
            imgState.previewAbort.abort();
            imgState.previewAbort = null;
        }

        const activeItem = queue[imgState.activeIndex] || queue[0];
        const file = activeItem.file;
        const format = workspace.querySelector('input[name="format"]:checked')?.value || 'webp';
        const quality = Number(document.getElementById('img-quality')?.value || 85);
        const bgColor = document.getElementById('img-bg-color')?.value || '#FFFFFF';

        const srcCanvas = imgState.transformedCanvas;
        const applyCrop = queue.length === 1 && isCropActive();
        const c = applyCrop ? imgState.crop : { x: 0, y: 0, w: 1, h: 1 };

        const sx = Math.round(c.x * srcCanvas.width);
        const sy = Math.round(c.y * srcCanvas.height);
        const sw = Math.max(1, Math.min(srcCanvas.width - sx, Math.round(c.w * srcCanvas.width)));
        const sh = Math.max(1, Math.min(srcCanvas.height - sy, Math.round(c.h * srcCanvas.height)));

        // 1. Render BEFORE (asli pasca rotate/crop, tanpa kompresi)
        const beforeCanvas = document.createElement('canvas');
        beforeCanvas.width = sw;
        beforeCanvas.height = sh;
        beforeCanvas.getContext('2d').drawImage(srcCanvas, sx, sy, sw, sh, 0, 0, sw, sh);

        const beforeBlob = await canvasToBlob(beforeCanvas, 'image/png', 1);
        if (runId !== imgState.previewRunId) return;

        if (imgState.beforeUrl) URL.revokeObjectURL(imgState.beforeUrl);
        imgState.beforeUrl = URL.createObjectURL(beforeBlob);
        cmpBeforeImg.onload = syncAfterImageOverlaySize;
        cmpBeforeImg.src = imgState.beforeUrl;

        const origExt = (file.name.split('.').pop() || 'IMG').toUpperCase();
        cmpBeforeLabel.textContent = `ASLI · ${origExt} · ${formatBytes(file.size)}`;

        // 2. Render AFTER
        const [outW, outH] = computeTargetResize(sw, sh);
        const canEncodeInBrowser = ['jpg', 'webp', 'png', 'bmp'].includes(format);

        if (studioDeltaPill && imgState.mode === 'compare') {
            studioDeltaPill.className = 'telemetry-pill';
            studioDeltaPill.textContent = 'Menghitung preview...';
        }

        let afterBlob = null;
        let usedServer = false;

        if (canEncodeInBrowser) {
            const outCanvas = document.createElement('canvas');
            outCanvas.width = outW;
            outCanvas.height = outH;
            const octx = outCanvas.getContext('2d');
            if (format === 'jpg' || format === 'bmp') {
                octx.fillStyle = bgColor;
                octx.fillRect(0, 0, outW, outH);
            }
            octx.imageSmoothingEnabled = true;
            octx.imageSmoothingQuality = 'high';
            octx.drawImage(beforeCanvas, 0, 0, outW, outH);

            const candidate = await encodeCanvasForImageFormat(outCanvas, format, quality);
            if (runId !== imgState.previewRunId) return;

            if (candidate) {
                afterBlob = candidate;
            }
        }

        // Untuk AVIF / GIF (pada mode server) jika browser tidak mendukung encode formatnya, ambil preview dari server
        if (!afterBlob && !isStaticMode) {
            usedServer = true;
            const controller = new AbortController();
            imgState.previewAbort = controller;

            const fd = new FormData(workspace);
            const keepRatioEl = workspace.querySelector('input[type="checkbox"][name="keep_aspect_ratio"]');
            if (keepRatioEl) fd.set('keep_aspect_ratio', keepRatioEl.checked ? '1' : '0');
            fd.set('rotate', String(imgState.rotate));
            fd.set('flip_h', imgState.flipH ? '1' : '0');
            fd.set('flip_v', imgState.flipV ? '1' : '0');
            if (applyCrop) {
                fd.set('crop_x', imgState.crop.x.toFixed(6));
                fd.set('crop_y', imgState.crop.y.toFixed(6));
                fd.set('crop_w', imgState.crop.w.toFixed(6));
                fd.set('crop_h', imgState.crop.h.toFixed(6));
            }
            fd.delete('files[]');
            fd.append('files[]', file, file.name);

            try {
                const resp = await fetch(workspace.action, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrfToken, Accept: 'application/json' },
                    body: fd,
                    signal: controller.signal,
                });
                if (!resp.ok || runId !== imgState.previewRunId) return;
                afterBlob = await resp.blob();
            } catch {
                return;
            }
        }

        if (!afterBlob || runId !== imgState.previewRunId) return;

        if (imgState.afterUrl) URL.revokeObjectURL(imgState.afterUrl);
        imgState.afterUrl = URL.createObjectURL(afterBlob);
        cmpAfterImg.src = imgState.afterUrl;
        syncAfterImageOverlaySize();

        const estPrefix = usedServer ? '' : '~';
        const diffPct = file.size > 0 ? Math.round(((file.size - afterBlob.size) / file.size) * 100) : 0;
        const deltaText = diffPct > 0 ? `HEMAT ${diffPct}%` : diffPct < 0 ? `+${Math.abs(diffPct)}%` : 'SAMA';

        cmpAfterLabel.textContent = `HASIL · ${format.toUpperCase()} · ${estPrefix}${formatBytes(afterBlob.size)}`;

        if (studioDeltaPill && imgState.mode === 'compare') {
            studioDeltaPill.className = 'telemetry-pill' + (diffPct > 0 ? ' is-saving' : '');
            studioDeltaPill.textContent = `${outW}×${outH} · ${estPrefix}${formatBytes(afterBlob.size)} (${deltaText})`;
        }
    }

    function loadActiveImageIntoStudio() {
        if (!hasImageStudio || !imgStudioEl) return;

        if (queue.length === 0) {
            imgStudioEl.hidden = true;
            resetImgStudioUrls();
            imgState.sourceImg = null;
            imgState.transformedCanvas = null;
            return;
        }

        imgStudioEl.hidden = false;
        if (imgState.activeIndex >= queue.length) imgState.activeIndex = 0;
        if (cropBatchNote) cropBatchNote.hidden = queue.length <= 1;

        const item = queue[imgState.activeIndex];
        const loader = new Image();
        loader.onload = () => {
            imgState.sourceImg = loader;
            buildTransformedCanvas();
            if (imgState.ratio !== 'free') {
                applyAspectRatioPreset(imgState.ratio);
            } else {
                renderCropBoxUi();
            }
            syncSplitCss();
            syncStudioModeUi();
            scheduleImagePreview(true);
        };
        loader.src = item.previewUrl;
    }

    // Bind Image Studio events (mode switch, split drag, zoom, crop box drag/resize, transforms)
    if (hasImageStudio && imgStudioEl) {
        imgStudioEl.querySelectorAll('[data-studio-mode]').forEach((btn) => {
            btn.addEventListener('click', () => {
                imgState.mode = btn.dataset.studioMode;
                syncStudioModeUi();
            });
        });

        // Before/After split slider pointer & keyboard drag
        let draggingSplit = false;
        function updateSplitFromClientX(clientX) {
            const rect = cmpStageEl.getBoundingClientRect();
            if (rect.width <= 0) return;
            const pct = ((clientX - rect.left) / rect.width) * 100;
            imgState.splitPct = Math.max(0, Math.min(100, pct));
            syncSplitCss();
        }

        cmpStageEl.addEventListener('pointerdown', (e) => {
            draggingSplit = true;
            cmpStageEl.setPointerCapture(e.pointerId);
            updateSplitFromClientX(e.clientX);
        });
        cmpStageEl.addEventListener('pointermove', (e) => {
            if (!draggingSplit) return;
            updateSplitFromClientX(e.clientX);
        });
        cmpStageEl.addEventListener('pointerup', () => { draggingSplit = false; });
        cmpStageEl.addEventListener('pointercancel', () => { draggingSplit = false; });

        cmpDividerEl.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowLeft') {
                e.preventDefault();
                imgState.splitPct = Math.max(0, imgState.splitPct - 5);
                syncSplitCss();
            } else if (e.key === 'ArrowRight') {
                e.preventDefault();
                imgState.splitPct = Math.min(100, imgState.splitPct + 5);
                syncSplitCss();
            }
        });

        cmpZoomBtn.addEventListener('click', () => {
            imgState.zoomed = !imgState.zoomed;
            syncSplitCss();
        });

        window.addEventListener('resize', syncAfterImageOverlaySize);

        // Aspect ratio buttons
        imgStudioEl.querySelectorAll('[data-crop-ratio]').forEach((btn) => {
            btn.addEventListener('click', () => {
                applyAspectRatioPreset(btn.dataset.cropRatio);
            });
        });

        // Transform buttons (rotate / flip / reset)
        imgStudioEl.querySelectorAll('[data-img-transform]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const act = btn.dataset.imgTransform;
                if (act === 'rot-l') {
                    imgState.rotate = (imgState.rotate + 270) % 360;
                    imgState.crop = { x: 0, y: 0, w: 1, h: 1 };
                } else if (act === 'rot-r') {
                    imgState.rotate = (imgState.rotate + 90) % 360;
                    imgState.crop = { x: 0, y: 0, w: 1, h: 1 };
                } else if (act === 'flip-h') {
                    imgState.flipH = !imgState.flipH;
                } else if (act === 'flip-v') {
                    imgState.flipV = !imgState.flipV;
                } else if (act === 'reset') {
                    resetImgTransforms(true);
                }
                syncTransformButtons();
                buildTransformedCanvas();
                if (imgState.ratio !== 'free') {
                    applyAspectRatioPreset(imgState.ratio);
                } else {
                    renderCropBoxUi();
                }
                scheduleImagePreview(true);
            });
        });

        // Interactive Crop Box drag & 4-corner resize
        let cropDrag = null;

        cropBoxEl.addEventListener('pointerdown', (e) => {
            e.preventDefault();
            e.stopPropagation();
            const handle = e.target?.dataset?.cropHandle || 'move';
            const rect = cropViewportEl.getBoundingClientRect();
            if (rect.width <= 0 || rect.height <= 0) return;

            cropDrag = {
                handle,
                startX: e.clientX,
                startY: e.clientY,
                rect,
                orig: { ...imgState.crop },
            };
            cropBoxEl.setPointerCapture(e.pointerId);
        });

        cropBoxEl.addEventListener('pointermove', (e) => {
            if (!cropDrag) return;
            const { handle, startX, startY, rect, orig } = cropDrag;
            const dx = (e.clientX - startX) / rect.width;
            const dy = (e.clientY - startY) / rect.height;
            const minSize = 0.06;
            const targetRatio = RATIO_MAP[imgState.ratio];
            const imgAspect = imgState.transformedW / Math.max(1, imgState.transformedH);

            if (handle === 'move') {
                imgState.crop.x = Math.max(0, Math.min(1 - orig.w, orig.x + dx));
                imgState.crop.y = Math.max(0, Math.min(1 - orig.h, orig.y + dy));
                renderCropBoxUi();
                return;
            }

            let left = orig.x;
            let top = orig.y;
            let right = orig.x + orig.w;
            let bottom = orig.y + orig.h;

            if (handle.includes('w')) left = Math.max(0, Math.min(right - minSize, orig.x + dx));
            if (handle.includes('e')) right = Math.min(1, Math.max(left + minSize, orig.x + orig.w + dx));
            if (handle.includes('n')) top = Math.max(0, Math.min(bottom - minSize, orig.y + dy));
            if (handle.includes('s')) bottom = Math.min(1, Math.max(top + minSize, orig.y + orig.h + dy));

            let w = right - left;
            let h = bottom - top;

            // Kunci rasio aspek piksel jika preset aktif (1:1, 16:9, 3:4, dst.)
            if (targetRatio) {
                const normRatio = targetRatio / imgAspect; // w / h dalam koordinat ternormalisasi
                h = w / normRatio;

                if (handle.includes('n')) {
                    top = bottom - h;
                    if (top < 0) {
                        top = 0;
                        h = bottom;
                        w = h * normRatio;
                        if (handle.includes('w')) left = right - w;
                        else right = left + w;
                    }
                } else {
                    bottom = top + h;
                    if (bottom > 1) {
                        bottom = 1;
                        h = 1 - top;
                        w = h * normRatio;
                        if (handle.includes('w')) left = right - w;
                        else right = left + w;
                    }
                }

                if (left < 0) {
                    left = 0;
                    w = right;
                    h = w / normRatio;
                    if (handle.includes('n')) top = bottom - h;
                    else bottom = top + h;
                } else if (right > 1) {
                    right = 1;
                    w = 1 - left;
                    h = w / normRatio;
                    if (handle.includes('n')) top = bottom - h;
                    else bottom = top + h;
                }
            }

            imgState.crop = {
                x: Math.max(0, left),
                y: Math.max(0, top),
                w: Math.max(minSize, Math.min(1 - Math.max(0, left), w)),
                h: Math.max(minSize, Math.min(1 - Math.max(0, top), h)),
            };
            renderCropBoxUi();
        });

        cropBoxEl.addEventListener('pointerup', () => {
            if (!cropDrag) return;
            cropDrag = null;
            scheduleImagePreview(true);
        });
        cropBoxEl.addEventListener('pointercancel', () => { cropDrag = null; });
    }

    // =========================================================
    // STATUS, DOWNLOAD & QUEUE MANAGEMENT
    // =========================================================
    function showStatus(kind, message, extras = null) {
        const targetBox = queue.length > 0 ? statusBox : emptyStatusBox;
        const otherBox = queue.length > 0 ? emptyStatusBox : statusBox;
        otherBox.hidden = true;
        otherBox.innerHTML = '';

        targetBox.hidden = false;
        targetBox.className = `result-panel is-${kind}` + (targetBox === emptyStatusBox ? ' result-panel-float' : '');
        targetBox.innerHTML = '';

        const textEl = document.createElement('div');
        textEl.textContent = message;
        targetBox.appendChild(textEl);

        if (extras?.savings) {
            const { origSize, outSize } = extras.savings;
            if (origSize > 0 && outSize > 0) {
                const ratioPct = Math.max(4, Math.min(100, Math.round((outSize / origSize) * 100)));
                const meter = document.createElement('div');
                meter.className = 'savings-meter';

                const row = document.createElement('div');
                row.className = 'meter-row';
                const left = document.createElement('span');
                left.textContent = `ASAL ${formatBytes(origSize)}`;
                const right = document.createElement('span');
                right.textContent = `HASIL ${formatBytes(outSize)}`;
                row.appendChild(left);
                row.appendChild(right);

                const track = document.createElement('div');
                track.className = 'meter-track';
                const fill = document.createElement('div');
                fill.className = 'meter-fill';
                fill.style.width = `${ratioPct}%`;
                track.appendChild(fill);

                meter.appendChild(row);
                meter.appendChild(track);
                targetBox.appendChild(meter);
            }
        }

        if (extras?.download) {
            const link = document.createElement('a');
            link.className = 'download-again-btn';
            link.href = extras.download.url;
            link.download = extras.download.filename;
            link.textContent = `UNDUH ULANG · ${extras.download.filename}`;
            targetBox.appendChild(link);

            // 1-Click Tool Chaining strip (oper hasil langsung ke tool berikutnya!)
            if (kind === 'success' && lastOutput?.blob) {
                const outName = (lastOutput.filename || '').toLowerCase();
                const outMime = (lastOutput.blob.type || '').toLowerCase();
                const isPdfOut = outMime === 'application/pdf' || outName.endsWith('.pdf');
                const isImgOut = outMime.startsWith('image/') || /\.(png|jpe?g|webp|gif|bmp|avif)$/i.test(outName);

                let targets = [];
                if (isPdfOut) {
                    targets = [
                        { slug: 'compress-pdf', label: 'Compress PDF' },
                        { slug: 'sign-pdf', label: 'Tanda Tangan PDF' },
                        { slug: 'watermark-pdf', label: 'Watermark & Nomor' },
                        { slug: 'organize-pdf', label: 'Atur Halaman' },
                        { slug: 'merge-pdf', label: 'Merge PDF' },
                        { slug: 'pdf-to-image', label: 'PDF ke Gambar' },
                        { slug: 'pdf-to-text', label: 'PDF ke Teks' },
                        { slug: 'rotate-pdf', label: 'Rotate PDF' },
                    ];
                } else if (isImgOut) {
                    targets = [
                        { slug: 'watermark-image', label: 'Watermark & KTP' },
                        { slug: 'crop-image', label: 'Crop & Putar' },
                        { slug: 'compress-resize', label: 'Kompres & Resize' },
                        { slug: 'images-to-pdf', label: 'Images ke PDF' },
                        { slug: 'image-converter', label: 'Image Converter' },
                    ];
                }

                targets = targets.filter((t) => t.slug !== toolSlug);

                if (targets.length > 0) {
                    const chainBox = document.createElement('div');
                    chainBox.className = 'chain-box';

                    const label = document.createElement('span');
                    label.className = 'chain-label';
                    label.textContent = 'LANJUT PROSES FILE INI KE TOOL LAIN →';
                    chainBox.appendChild(label);

                    const chips = document.createElement('div');
                    chips.className = 'chain-chips';

                    targets.forEach((t) => {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'chain-btn';
                        btn.textContent = `→ ${t.label}`;
                        btn.addEventListener('click', async () => {
                            btn.disabled = true;
                            btn.textContent = 'Mengirim...';
                            try {
                                await saveHandoffBlob(lastOutput.blob, lastOutput.filename, toolName);
                                window.location.href = `/tools/${t.slug}?handoff=1`;
                            } catch {
                                btn.disabled = false;
                                btn.textContent = `→ ${t.label}`;
                                showStatus('error', 'Browser membatasi IndexedDB untuk handoff otomatis. Unduh file lalu unggah secara manual.');
                            }
                        });
                        chips.appendChild(btn);
                    });

                    chainBox.appendChild(chips);
                    targetBox.appendChild(chainBox);
                }
            }
        }
    }

    function hideStatus() {
        statusBox.hidden = true;
        statusBox.innerHTML = '';
        emptyStatusBox.hidden = true;
        emptyStatusBox.innerHTML = '';
    }

    function setLoading(isLoading, customLabel = null) {
        const labelEl = submitBtn.querySelector('.btn-label');
        submitBtn.classList.toggle('is-loading', isLoading);
        const orgEmpty = engine === 'organize-pdf' && pageItems.length === 0;
        const signEmpty = engine === 'sign-pdf' && signState.placements.length === 0;
        submitBtn.disabled = isLoading || queue.length < minFiles || orgEmpty || signEmpty;
        labelEl.textContent = isLoading ? (customLabel || loadingLabel) : actionLabel;
    }

    function triggerDownload(blob, filename) {
        if (lastBlobUrl) URL.revokeObjectURL(lastBlobUrl);
        lastBlobUrl = URL.createObjectURL(blob);
        lastOutput = { blob, filename };

        const link = document.createElement('a');
        link.href = lastBlobUrl;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        link.remove();

        return lastBlobUrl;
    }

    function updateMetaBanner() {
        if (queue.length === 0) return;
        const totalSize = queue.reduce((sum, item) => sum + item.file.size, 0);
        const totalKnownPages = queue.every((i) => typeof i.pageCount === 'number')
            ? queue.reduce((sum, i) => sum + i.pageCount, 0)
            : null;
        const pagesPart = totalKnownPages !== null ? ` · ${totalKnownPages} HALAMAN` : '';
        const needHint = queue.length < minFiles ? ` · butuh minimal ${minFiles} file` : '';
        metaEl.textContent = `${String(queue.length).padStart(2, '0')} FILE${pagesPart} · ${formatBytes(totalSize)}${needHint}`;
    }

    function makeQueueEntry(file) {
        const entry = {
            id: `${Date.now()}-${Math.random().toString(36).slice(2, 8)}`,
            file,
            previewUrl: fileKind === 'image' ? URL.createObjectURL(file) : null,
            metaTag: null,
            pageCount: null,
        };

        if (entry.previewUrl) {
            const probe = new Image();
            probe.onload = () => {
                entry.metaTag = `${probe.naturalWidth} × ${probe.naturalHeight}`;
                const metaSpan = fileListEl.querySelector(`[data-dim-id="${entry.id}"]`);
                if (metaSpan) metaSpan.textContent = `${entry.metaTag} · ${formatBytes(file.size)}`;
            };
            probe.src = entry.previewUrl;
        } else if (fileKind === 'pdf' && !hasVisualPages && !hasSignStudio && window.PDFLib?.PDFDocument) {
            file.arrayBuffer()
                .then((buf) => window.PDFLib.PDFDocument.load(buf, { updateMetadata: false }))
                .then((doc) => {
                    entry.pageCount = doc.getPageCount();
                    entry.metaTag = `${entry.pageCount} hal`;
                    const metaSpan = fileListEl.querySelector(`[data-dim-id="${entry.id}"]`);
                    if (metaSpan) metaSpan.textContent = `${entry.metaTag} · ${formatBytes(file.size)}`;
                    updateMetaBanner();
                })
                .catch((err) => {
                    const isEnc = /encrypted/i.test(String(err?.message || err));
                    entry.metaTag = isEnc ? 'Terkunci password' : 'Format PDF tidak dikenal';
                    const metaSpan = fileListEl.querySelector(`[data-dim-id="${entry.id}"]`);
                    if (metaSpan) metaSpan.textContent = `${entry.metaTag} · ${formatBytes(file.size)}`;
                });
        }

        return entry;
    }

    function addFiles(fileList) {
        const incoming = Array.from(fileList || []);
        if (incoming.length === 0) return;

        let skippedType = 0;
        let skippedLimit = 0;
        const validFiles = [];

        incoming.forEach((file) => {
            const ext = (file.name.split('.').pop() || '').toLowerCase();
            if (fileKind === 'pdf') {
                if (file.type !== 'application/pdf' && ext !== 'pdf') {
                    skippedType++;
                    return;
                }
            } else {
                const validExts = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp', 'avif'];
                if (!file.type.startsWith('image/') && !validExts.includes(ext)) {
                    skippedType++;
                    return;
                }
            }
            validFiles.push(file);
        });

        let singleVisualEntry = null;

        if (maxFiles === 1 && validFiles.length > 0) {
            queue.forEach(revokePreview);
            singleVisualEntry = makeQueueEntry(validFiles[0]);
            queue = [singleVisualEntry];
            if (validFiles.length > 1) skippedLimit = validFiles.length - 1;
        } else {
            validFiles.forEach((file) => {
                if (queue.length >= maxFiles) {
                    skippedLimit++;
                    return;
                }
                queue.push(makeQueueEntry(file));
            });
        }

        renderWorkspace();

        if (hasVisualPages && singleVisualEntry) {
            loadVisualPdfPages(singleVisualEntry.file, singleVisualEntry);
        }

        if (hasSignStudio && singleVisualEntry) {
            loadSignPdfDocument(singleVisualEntry.file, singleVisualEntry);
        }

        if (hasImageStudio) {
            if (queue.length === validFiles.length) {
                imgState.activeIndex = 0;
                resetImgTransforms(true);
            }
            loadActiveImageIntoStudio();
        }

        if (hasWmImageStudio) {
            if (queue.length === validFiles.length) {
                wmiState.activeIndex = 0;
            }
            loadActiveWmiImage();
        }

        if (skippedType > 0 || skippedLimit > 0) {
            const notes = [];
            if (skippedType > 0) notes.push(`${skippedType} file dilewati karena format tidak sesuai.`);
            if (skippedLimit > 0) notes.push(`${skippedLimit} file dilewati karena batas maksimal ${maxFiles} file.`);
            showStatus('error', notes.join(' '));
        } else {
            hideStatus();
        }
    }

    function moveItem(fromIndex, toIndex) {
        if (toIndex < 0 || toIndex >= queue.length || fromIndex === toIndex) return;
        const [moved] = queue.splice(fromIndex, 1);
        queue.splice(toIndex, 0, moved);
        renderWorkspace();
    }

    function removeItem(index) {
        const [removed] = queue.splice(index, 1);
        if (removed) revokePreview(removed);
        if (queue.length === 0) {
            destroyActivePdfJs();
            if (hasImageStudio) {
                resetImgTransforms(true);
                loadActiveImageIntoStudio();
            }
            if (hasWmImageStudio) loadActiveWmiImage();
            hideStatus();
        } else if (hasImageStudio) {
            if (imgState.activeIndex >= queue.length) imgState.activeIndex = queue.length - 1;
            loadActiveImageIntoStudio();
        } else if (hasWmImageStudio) {
            if (wmiState.activeIndex >= queue.length) wmiState.activeIndex = queue.length - 1;
            loadActiveWmiImage();
        }
        renderWorkspace();
    }

    function clearQueue() {
        queue.forEach(revokePreview);
        queue = [];
        destroyActivePdfJs();
        if (hasImageStudio) {
            resetImgTransforms(false);
            loadActiveImageIntoStudio();
        }
        if (hasWmImageStudio) loadActiveWmiImage();
        renderWorkspace();
        hideStatus();
    }

    function renderWorkspace() {
        const hasFiles = queue.length > 0;
        dropzone.hidden = hasFiles;
        workbench.hidden = !hasFiles;

        if (!hasFiles) {
            fileListEl.innerHTML = '';
            submitBtn.disabled = true;
            return;
        }

        updateMetaBanner();
        submitBtn.disabled = queue.length < minFiles || (engine === 'sign-pdf' && signState.placements.length === 0);

        fileListEl.innerHTML = '';
        let dragFromIndex = null;

        queue.forEach((item, index) => {
            const isPreviewSelectable = hasImageStudio || hasWmImageStudio;
            const activePreviewIdx = hasImageStudio ? imgState.activeIndex : wmiState.activeIndex;
            const li = document.createElement('li');
            li.className = 'file-item'
                + (reorderable ? ' is-draggable' : '')
                + (isPreviewSelectable && index === activePreviewIdx ? ' is-active-preview' : '');

            if (isPreviewSelectable) {
                li.style.cursor = 'pointer';
                li.addEventListener('click', (e) => {
                    if (e.target.closest('button')) return;
                    if (hasImageStudio && imgState.activeIndex !== index) {
                        imgState.activeIndex = index;
                        renderWorkspace();
                        loadActiveImageIntoStudio();
                    } else if (hasWmImageStudio && wmiState.activeIndex !== index) {
                        wmiState.activeIndex = index;
                        renderWorkspace();
                        loadActiveWmiImage();
                    }
                });
            }

            if (reorderable) {
                li.draggable = true;
                li.addEventListener('dragstart', () => {
                    dragFromIndex = index;
                    li.classList.add('is-dragging');
                });
                li.addEventListener('dragend', () => {
                    li.classList.remove('is-dragging');
                    fileListEl.querySelectorAll('.is-drop-target').forEach((el) => el.classList.remove('is-drop-target'));
                });
                li.addEventListener('dragover', (e) => {
                    e.preventDefault();
                    li.classList.add('is-drop-target');
                });
                li.addEventListener('dragleave', () => {
                    li.classList.remove('is-drop-target');
                });
                li.addEventListener('drop', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    li.classList.remove('is-drop-target');
                    if (dragFromIndex !== null && dragFromIndex !== index) {
                        moveItem(dragFromIndex, index);
                    }
                    dragFromIndex = null;
                });

                const orderBadge = document.createElement('span');
                orderBadge.className = 'file-order';
                orderBadge.textContent = String(index + 1).padStart(2, '0');
                li.appendChild(orderBadge);
            }

            if (fileKind === 'image' && item.previewUrl) {
                const img = document.createElement('img');
                img.className = 'file-thumb';
                img.src = item.previewUrl;
                img.alt = item.file.name;
                li.appendChild(img);
            } else {
                const badge = document.createElement('span');
                badge.className = 'file-pdf-badge';
                badge.textContent = 'PDF';
                li.appendChild(badge);
            }

            const info = document.createElement('div');
            info.className = 'file-info';

            const nameEl = document.createElement('div');
            nameEl.className = 'file-name';
            nameEl.textContent = item.file.name;
            nameEl.title = item.file.name;

            const sizeEl = document.createElement('div');
            sizeEl.className = 'file-size';
            sizeEl.dataset.dimId = item.id;
            sizeEl.textContent = item.metaTag
                ? `${item.metaTag} · ${formatBytes(item.file.size)}`
                : formatBytes(item.file.size);

            info.appendChild(nameEl);
            info.appendChild(sizeEl);
            li.appendChild(info);

            const actions = document.createElement('div');
            actions.className = 'file-actions';

            if (reorderable) {
                const upBtn = document.createElement('button');
                upBtn.type = 'button';
                upBtn.className = 'icon-btn';
                upBtn.textContent = '↑';
                upBtn.title = 'Naikkan urutan';
                upBtn.disabled = index === 0;
                upBtn.addEventListener('click', () => moveItem(index, index - 1));

                const downBtn = document.createElement('button');
                downBtn.type = 'button';
                downBtn.className = 'icon-btn';
                downBtn.textContent = '↓';
                downBtn.title = 'Turunkan urutan';
                downBtn.disabled = index === queue.length - 1;
                downBtn.addEventListener('click', () => moveItem(index, index + 1));

                actions.appendChild(upBtn);
                actions.appendChild(downBtn);
            }

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'icon-btn is-danger';
            removeBtn.textContent = '×';
            removeBtn.title = 'Hapus file';
            removeBtn.addEventListener('click', () => removeItem(index));
            actions.appendChild(removeBtn);

            li.appendChild(actions);
            fileListEl.appendChild(li);
        });
    }

    // Clipboard Ctrl+V paste support for image tools
    if (fileKind === 'image') {
        window.addEventListener('paste', (e) => {
            const items = e.clipboardData?.items;
            if (!items) return;

            const pastedImages = [];
            const stamp = new Date().toTimeString().slice(0, 8).replace(/:/g, '');

            Array.from(items).forEach((clipItem, idx) => {
                if (clipItem.type.startsWith('image/')) {
                    const blob = clipItem.getAsFile();
                    if (blob) {
                        const ext = (clipItem.type.split('/')[1] || 'png').replace('jpeg', 'jpg');
                        const named = new File([blob], `clipboard-${stamp}${idx > 0 ? '-' + (idx + 1) : ''}.${ext}`, {
                            type: clipItem.type,
                        });
                        pastedImages.push(named);
                    }
                }
            });

            if (pastedImages.length > 0) {
                e.preventDefault();
                addFiles(pastedImages);
            }
        });
    }

    // Dropzone & browse events
    dropzone.addEventListener('click', (e) => {
        if (e.target !== browseBtn && !browseBtn.contains(e.target)) {
            fileInput.click();
        }
    });
    browseBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        fileInput.click();
    });
    dropzone.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            fileInput.click();
        }
    });
    addMoreBtn.addEventListener('click', () => fileInput.click());
    clearBtn.addEventListener('click', clearQueue);

    fileInput.addEventListener('change', () => {
        addFiles(fileInput.files);
        fileInput.value = '';
    });

    function bindDragDrop(targetEl) {
        ['dragenter', 'dragover'].forEach((evt) => {
            targetEl.addEventListener(evt, (e) => {
                if (e.dataTransfer?.types?.includes('Files')) {
                    e.preventDefault();
                    targetEl.classList.add('is-dragover');
                }
            });
        });

        ['dragleave', 'drop'].forEach((evt) => {
            targetEl.addEventListener(evt, (e) => {
                targetEl.classList.remove('is-dragover');
                if (evt === 'drop' && e.dataTransfer?.files?.length) {
                    e.preventDefault();
                    addFiles(e.dataTransfer.files);
                }
            });
        });
    }

    bindDragDrop(dropzone);
    bindDragDrop(studioCanvas);

    // Terima file otomatis dari 1-Click Tool Chaining (?handoff=1)
    if (new URLSearchParams(window.location.search).get('handoff') === '1') {
        consumeHandoffBlob()
            .then((record) => {
                window.history.replaceState({}, '', window.location.pathname);
                if (!record || !record.blob) return;
                const handedFile = new File([record.blob], record.filename, {
                    type: record.type || record.blob.type || 'application/octet-stream',
                });
                addFiles([handedFile]);
                showStatus('success', `Berkas '${record.filename}' diterima langsung dari ${record.fromName} — siap dilanjutkan!`);
            })
            .catch(() => {
                window.history.replaceState({}, '', window.location.pathname);
            });
    }

    // =========================================================
    // 5. CLIENT-SIDE DOCUMENT & IMAGE EXPORTERS
    // =========================================================
    async function loadBrowserPdf(file) {
        const bytes = await file.arrayBuffer();
        try {
            return await window.PDFLib.PDFDocument.load(bytes, { updateMetadata: false });
        } catch (err) {
            const msg = String(err?.message || err);
            if (/encrypted/i.test(msg)) {
                throw new Error(`File '${file.name}' terkunci password/enkripsi sehingga tidak dapat digabung atau diedit otomatis.`);
            }
            throw new Error(`File '${file.name}' tidak dapat dibaca sebagai PDF yang valid.`);
        }
    }

    function canvasToBlob(canvas, mime, quality) {
        return new Promise((resolve, reject) => {
            canvas.toBlob(
                (blob) => (blob ? resolve(blob) : reject(new Error('Gagal mengenkode gambar dari canvas.'))),
                mime,
                quality
            );
        });
    }

    function canvasToBmpBlob(canvas) {
        const w = canvas.width;
        const h = canvas.height;
        const ctx = canvas.getContext('2d', { willReadFrequently: true });
        const rgba = ctx.getImageData(0, 0, w, h).data;
        const rowStride = (w * 3 + 3) & ~3;
        const pixelBytes = rowStride * h;
        const fileSize = 54 + pixelBytes;
        const buf = new ArrayBuffer(fileSize);
        const view = new DataView(buf);
        const out = new Uint8Array(buf);

        // BITMAPFILEHEADER (14 bytes)
        view.setUint8(0, 0x42); // 'B'
        view.setUint8(1, 0x4D); // 'M'
        view.setUint32(2, fileSize, true);
        view.setUint32(10, 54, true);

        // BITMAPINFOHEADER (40 bytes)
        view.setUint32(14, 40, true);
        view.setInt32(18, w, true);
        view.setInt32(22, h, true);
        view.setUint16(26, 1, true);
        view.setUint16(28, 24, true);
        view.setUint32(34, pixelBytes, true);
        view.setInt32(38, 2835, true);
        view.setInt32(42, 2835, true);

        // Bottom-up BGR rows
        for (let y = 0; y < h; y++) {
            const srcRow = (h - 1 - y) * w * 4;
            let dstOffset = 54 + y * rowStride;
            for (let x = 0; x < w; x++) {
                const s = srcRow + x * 4;
                out[dstOffset++] = rgba[s + 2]; // B
                out[dstOffset++] = rgba[s + 1]; // G
                out[dstOffset++] = rgba[s];     // R
            }
        }

        return new Blob([buf], { type: 'image/bmp' });
    }

    async function encodeCanvasForImageFormat(canvas, format, qualityPct) {
        if (format === 'bmp') {
            return canvasToBmpBlob(canvas);
        }
        const mimeMap = { jpg: 'image/jpeg', webp: 'image/webp', png: 'image/png' };
        const mime = mimeMap[format];
        if (!mime) return null;
        const blob = await canvasToBlob(canvas, mime, Math.max(0.1, Math.min(1, qualityPct / 100)));
        return blob && blob.type === mime ? blob : null;
    }

    function transformImageToCanvas(srcImg, rotate, flipH, flipV) {
        const swap = rotate === 90 || rotate === 270;
        const w = swap ? srcImg.naturalHeight : srcImg.naturalWidth;
        const h = swap ? srcImg.naturalWidth : srcImg.naturalHeight;

        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, w);
        canvas.height = Math.max(1, h);
        const ctx = canvas.getContext('2d');

        ctx.save();
        ctx.translate(canvas.width / 2, canvas.height / 2);
        ctx.scale(flipH ? -1 : 1, flipV ? -1 : 1);
        if (rotate !== 0) {
            ctx.rotate((rotate * Math.PI) / 180);
        }
        ctx.drawImage(srcImg, -srcImg.naturalWidth / 2, -srcImg.naturalHeight / 2);
        ctx.restore();

        return canvas;
    }

    async function processImagesInBrowser() {
        const format = workspace.querySelector('input[name="format"]:checked')?.value || 'webp';
        const quality = Number(document.getElementById('img-quality')?.value || 85);
        const bgColor = document.getElementById('img-bg-color')?.value || '#FFFFFF';

        const supportedStatic = ['jpg', 'png', 'webp', 'bmp'];
        if (!supportedStatic.includes(format)) {
            throw new Error(`Format .${format.toUpperCase()} tidak tersedia pada mode ini. Pilih JPG, PNG, WebP, atau BMP.`);
        }

        const convertSingle = async (item, allowCrop) => {
            const img = await loadImageFromBlobUrl(item.previewUrl);
            const transformed = transformImageToCanvas(img, imgState.rotate, imgState.flipH, imgState.flipV);

            const applyCrop = allowCrop && isCropActive();
            const c = applyCrop ? imgState.crop : { x: 0, y: 0, w: 1, h: 1 };
            const sx = Math.round(c.x * transformed.width);
            const sy = Math.round(c.y * transformed.height);
            const sw = Math.max(1, Math.min(transformed.width - sx, Math.round(c.w * transformed.width)));
            const sh = Math.max(1, Math.min(transformed.height - sy, Math.round(c.h * transformed.height)));

            const [outW, outH] = computeTargetResize(sw, sh);
            const outCanvas = document.createElement('canvas');
            outCanvas.width = outW;
            outCanvas.height = outH;
            const octx = outCanvas.getContext('2d');

            if (format === 'jpg' || format === 'bmp') {
                octx.fillStyle = bgColor;
                octx.fillRect(0, 0, outW, outH);
            }
            octx.imageSmoothingEnabled = true;
            octx.imageSmoothingQuality = 'high';
            octx.drawImage(transformed, sx, sy, sw, sh, 0, 0, outW, outH);

            const blob = await encodeCanvasForImageFormat(outCanvas, format, quality);
            if (!blob) {
                throw new Error(`Browser tidak mendukung penyimpanan format .${format.toUpperCase()}. Coba format PNG atau JPG.`);
            }
            return { blob, width: outW, height: outH };
        };

        if (queue.length === 1) {
            const item = queue[0];
            setLoading(true, 'Mengonversi gambar...');
            const { blob, width, height } = await convertSingle(item, true);
            const baseName = sanitizeBaseName(item.file.name, 'image');
            const filename = `${baseName}.${format}`;
            const url = triggerDownload(blob, filename);

            const origSize = item.file.size;
            const outSize = blob.size;
            const diffPct = origSize > 0 ? Math.round(((origSize - outSize) / origSize) * 100) : 0;
            const delta = diffPct > 0 ? `hemat ${diffPct}%` : diffPct < 0 ? `+${Math.abs(diffPct)}%` : 'ukuran sama';

            showStatus('success', `1 gambar selesai dikonversi (${width} × ${height} px · ${delta}).`, {
                download: { url, filename },
                savings: { origSize, outSize },
            });
            return;
        }

        if (!window.JSZip) {
            throw new Error('Komponen pengemas arsip belum siap. Muat ulang halaman lalu coba lagi.');
        }

        const zip = new window.JSZip();
        const used = new Map();
        let origTotal = 0;

        for (let i = 0; i < queue.length; i++) {
            const item = queue[i];
            origTotal += item.file.size;
            setLoading(true, `Mengonversi gambar ${i + 1} / ${queue.length}...`);
            const { blob } = await convertSingle(item, false);
            const base = sanitizeBaseName(item.file.name, `image-${i + 1}`);
            const key = base.toLowerCase();
            const count = (used.get(key) || 0) + 1;
            used.set(key, count);
            const entryName = count === 1 ? `${base}.${format}` : `${base}-${count}.${format}`;
            zip.file(entryName, blob);
        }

        setLoading(true, 'Mengemas arsip ZIP...');
        const zipBlob = await zip.generateAsync({ type: 'blob', compression: 'DEFLATE' });
        const filename = `converted-images-${format}.zip`;
        const url = triggerDownload(zipBlob, filename);

        const diffPct = origTotal > 0 ? Math.round(((origTotal - zipBlob.size) / origTotal) * 100) : 0;
        const delta = diffPct > 0 ? `hemat ${diffPct}%` : diffPct < 0 ? `+${Math.abs(diffPct)}%` : 'ukuran sama';

        showStatus('success', `${queue.length} gambar selesai dikonversi (${delta}).`, {
            download: { url, filename },
            savings: { origSize: origTotal, outSize: zipBlob.size },
        });
    }

    async function processImageToPdfInBrowser() {
        const { PDFDocument } = window.PDFLib;
        const MM_TO_PT = 72 / 25.4;
        const PAGE_SIZES_MM = {
            a4: [210.0, 297.0],
            letter: [215.9, 279.4],
            legal: [215.9, 355.6],
            f4: [215.0, 330.0],
        };
        const MARGINS_MM = { none: 0.0, small: 8.0, normal: 15.0 };

        const pageSize = (document.getElementById('pdf-page-size')?.value || 'a4').toLowerCase();
        const orientation = (document.getElementById('pdf-orientation')?.value || 'auto').toLowerCase();
        const marginMode = (document.getElementById('pdf-margin')?.value || 'small').toLowerCase();
        const quality = Math.max(60, Math.min(100, Number(document.getElementById('pdf-quality')?.value || 88))) / 100;
        const outputInput = workspace.querySelector('input[name="output_name"]')?.value?.trim();
        const baseName = sanitizeBaseName(outputInput || 'images-to-pdf', 'images-to-pdf');

        const marginMm = MARGINS_MM[marginMode] ?? MARGINS_MM.small;
        const pdfDoc = await PDFDocument.create();
        pdfDoc.setCreator('WebConvert');
        pdfDoc.setProducer('WebConvert');
        pdfDoc.setTitle(baseName);

        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d', { alpha: false });

        for (let i = 0; i < queue.length; i++) {
            const item = queue[i];
            setLoading(true, `Menyusun halaman ${i + 1} / ${queue.length}...`);

            const img = await loadImageFromBlobUrl(item.previewUrl);
            const maxDim = 3600;
            const scaleDown = Math.min(1, maxDim / Math.max(1, img.naturalWidth, img.naturalHeight));
            const imgW = Math.max(1, Math.round(img.naturalWidth * scaleDown));
            const imgH = Math.max(1, Math.round(img.naturalHeight * scaleDown));

            canvas.width = imgW;
            canvas.height = imgH;
            ctx.fillStyle = '#FFFFFF';
            ctx.fillRect(0, 0, imgW, imgH);
            ctx.drawImage(img, 0, 0, imgW, imgH);

            const jpgBlob = await canvasToBlob(canvas, 'image/jpeg', quality);
            const jpgBytes = await jpgBlob.arrayBuffer();
            const embedded = await pdfDoc.embedJpg(jpgBytes);

            if (pageSize === 'fit') {
                let wMm = (imgW * 25.4) / 96.0;
                let hMm = (imgH * 25.4) / 96.0;
                if (Math.max(wMm, hMm) > 297.0) {
                    const f = 297.0 / Math.max(wMm, hMm);
                    wMm *= f;
                    hMm *= f;
                } else if (Math.max(wMm, hMm) < 30.0) {
                    const f = 30.0 / Math.max(wMm, hMm);
                    wMm *= f;
                    hMm *= f;
                }

                const pageW = (wMm + marginMm * 2) * MM_TO_PT;
                const pageH = (hMm + marginMm * 2) * MM_TO_PT;
                const page = pdfDoc.addPage([pageW, pageH]);
                const mPt = marginMm * MM_TO_PT;
                page.drawImage(embedded, {
                    x: mPt,
                    y: mPt,
                    width: wMm * MM_TO_PT,
                    height: hMm * MM_TO_PT,
                });
            } else {
                const [shortMm, longMm] = PAGE_SIZES_MM[pageSize] || PAGE_SIZES_MM.a4;
                const isLandscape = orientation === 'l' || (orientation === 'auto' && imgW > imgH);
                const pageW = (isLandscape ? longMm : shortMm) * MM_TO_PT;
                const pageH = (isLandscape ? shortMm : longMm) * MM_TO_PT;
                const mPt = marginMm * MM_TO_PT;
                const availW = Math.max(20, pageW - mPt * 2);
                const availH = Math.max(20, pageH - mPt * 2);
                const fitScale = Math.min(availW / imgW, availH / imgH);
                const drawW = imgW * fitScale;
                const drawH = imgH * fitScale;

                const page = pdfDoc.addPage([pageW, pageH]);
                page.drawImage(embedded, {
                    x: (pageW - drawW) / 2,
                    y: (pageH - drawH) / 2,
                    width: drawW,
                    height: drawH,
                });
            }
        }

        setLoading(true, 'Menyimpan file PDF...');
        const pdfBytes = await pdfDoc.save({ useObjectStreams: true });
        const blob = new Blob([pdfBytes], { type: 'application/pdf' });
        const filename = `${baseName}.pdf`;
        const url = triggerDownload(blob, filename);

        showStatus('success', `Dokumen PDF siap (${queue.length} halaman · ${formatBytes(blob.size)}).`, {
            download: { url, filename },
        });
    }

    async function processPdfToImage() {
        const file = queue[0].file;
        let doc = activePdfJsDoc;
        let ownedDoc = false;

        if (!doc) {
            const pdfjs = await loadPdfJs();
            const rawBuffer = await file.arrayBuffer();
            doc = await pdfjs.getDocument({
                data: new Uint8Array(rawBuffer.slice(0)),
                cMapUrl: `${pdfjsBase}/cmaps/`,
                cMapPacked: true,
                standardFontDataUrl: `${pdfjsBase}/standard_fonts/`,
                wasmUrl: `${pdfjsBase}/wasm/`,
            }).promise;
            ownedDoc = true;
        }

        try {
            const totalPages = doc.numPages;
            const rawRange = workspace.querySelector('input[name="ranges"]')?.value?.trim() || '';
            const targetPages = rawRange !== ''
                ? parsePageRanges(rawRange, totalPages, false)
                : Array.from({ length: totalPages }, (_, i) => i + 1);

            const fmt = workspace.querySelector('input[name="img_format"]:checked')?.value || 'png';
            const scale = Number(workspace.querySelector('input[name="render_scale"]:checked')?.value || 2);
            const quality = Number(workspace.querySelector('input[name="img_quality"]')?.value || 92) / 100;
            const outputInput = workspace.querySelector('input[name="output_name"]')?.value?.trim();
            const baseName = outputInput
                ? sanitizeBaseName(outputInput, 'halaman-pdf')
                : sanitizeBaseName(file.name, 'halaman-pdf');

            const mimeMap = { png: 'image/png', jpg: 'image/jpeg', webp: 'image/webp' };
            const mime = mimeMap[fmt] || 'image/png';
            const padLen = Math.max(2, String(totalPages).length);

            const canvas = document.createElement('canvas');
            const ctx = canvas.getContext('2d', { alpha: false });

            if (targetPages.length === 1) {
                const pageNo = targetPages[0];
                setLoading(true, `Merender halaman ${pageNo}...`);
                const page = await doc.getPage(pageNo);
                const viewport = page.getViewport({ scale });
                canvas.width = Math.max(1, Math.round(viewport.width));
                canvas.height = Math.max(1, Math.round(viewport.height));
                ctx.fillStyle = '#FFFFFF';
                ctx.fillRect(0, 0, canvas.width, canvas.height);

                await page.render({ canvasContext: ctx, viewport }).promise;
                const blob = await canvasToBlob(canvas, mime, quality);
                const filename = `${baseName}-hal-${String(pageNo).padStart(padLen, '0')}.${fmt}`;
                const url = triggerDownload(blob, filename);

                showStatus('success', `Halaman ${pageNo} berhasil diekspor ke .${fmt.toUpperCase()} (${canvas.width} × ${canvas.height} px · ${formatBytes(blob.size)}).`, {
                    download: { url, filename },
                });
                return;
            }

            if (!window.JSZip) {
                throw new Error('Komponen pengemas arsip belum siap. Muat ulang halaman lalu coba lagi.');
            }

            const zip = new window.JSZip();
            for (let i = 0; i < targetPages.length; i++) {
                const pageNo = targetPages[i];
                setLoading(true, `Merender halaman ${i + 1} / ${targetPages.length}...`);

                const page = await doc.getPage(pageNo);
                const viewport = page.getViewport({ scale });
                canvas.width = Math.max(1, Math.round(viewport.width));
                canvas.height = Math.max(1, Math.round(viewport.height));
                ctx.fillStyle = '#FFFFFF';
                ctx.fillRect(0, 0, canvas.width, canvas.height);

                await page.render({ canvasContext: ctx, viewport }).promise;
                const blob = await canvasToBlob(canvas, mime, quality);
                const entryName = `${baseName}-hal-${String(pageNo).padStart(padLen, '0')}.${fmt}`;
                zip.file(entryName, blob);
            }

            setLoading(true, 'Mengemas arsip ZIP...');
            const zipBlob = await zip.generateAsync({ type: 'blob', compression: 'DEFLATE' });
            const filename = `${baseName}-${fmt}.zip`;
            const url = triggerDownload(zipBlob, filename);

            showStatus('success', `${targetPages.length} halaman PDF berhasil diekspor ke .${fmt.toUpperCase()} (${scale * 72} DPI · ${formatBytes(zipBlob.size)}).`, {
                download: { url, filename },
            });
        } finally {
            if (ownedDoc && doc) {
                await doc.destroy();
            }
        }
    }

    function applyGrayscaleToContext(ctx, width, height) {
        const imgData = ctx.getImageData(0, 0, width, height);
        const d = imgData.data;
        for (let i = 0; i < d.length; i += 4) {
            const lum = (0.299 * d[i] + 0.587 * d[i + 1] + 0.114 * d[i + 2]) | 0;
            d[i] = lum;
            d[i + 1] = lum;
            d[i + 2] = lum;
        }
        ctx.putImageData(imgData, 0, 0);
    }

    async function buildLosslessCompressedPdf(file) {
        const { PDFDocument } = window.PDFLib;
        const src = await loadBrowserPdf(file);
        const clean = await PDFDocument.create();
        clean.setCreator('WebConvert');
        clean.setProducer('WebConvert');
        const copied = await clean.copyPages(src, src.getPageIndices());
        copied.forEach((p) => clean.addPage(p));
        return clean.save({ useObjectStreams: true });
    }

    async function renderPdfPagesAtDpi(doc, dpi, grayscale, progressPrefix) {
        const scale = dpi / 72;
        const total = doc.numPages;
        const rendered = [];

        for (let pageNo = 1; pageNo <= total; pageNo++) {
            if (progressPrefix) {
                setLoading(true, `${progressPrefix} (${pageNo}/${total})...`);
            }
            const page = await doc.getPage(pageNo);
            const baseVp = page.getViewport({ scale: 1 });
            const renderVp = page.getViewport({ scale });

            const canvas = document.createElement('canvas');
            canvas.width = Math.max(1, Math.round(renderVp.width));
            canvas.height = Math.max(1, Math.round(renderVp.height));

            const ctx = canvas.getContext('2d', { alpha: false, willReadFrequently: grayscale });
            ctx.fillStyle = '#FFFFFF';
            ctx.fillRect(0, 0, canvas.width, canvas.height);

            await page.render({ canvasContext: ctx, viewport: renderVp }).promise;
            if (grayscale) {
                applyGrayscaleToContext(ctx, canvas.width, canvas.height);
            }

            rendered.push({
                canvas,
                ptW: baseVp.width,
                ptH: baseVp.height,
            });
        }

        return rendered;
    }

    async function packRenderedPagesToPdf(renderedPages, quality, title) {
        const { PDFDocument } = window.PDFLib;
        const outDoc = await PDFDocument.create();
        outDoc.setCreator('WebConvert');
        outDoc.setProducer('WebConvert');
        if (title) outDoc.setTitle(title);

        for (const item of renderedPages) {
            const jpgBlob = await canvasToBlob(item.canvas, 'image/jpeg', quality);
            const jpgBytes = await jpgBlob.arrayBuffer();
            const jpgImg = await outDoc.embedJpg(jpgBytes);
            const page = outDoc.addPage([item.ptW, item.ptH]);
            page.drawImage(jpgImg, { x: 0, y: 0, width: item.ptW, height: item.ptH });
        }

        return outDoc.save({ useObjectStreams: true });
    }

    async function compressPagesStreaming(doc, dpi, quality, grayscale, title, progressPrefix) {
        const { PDFDocument } = window.PDFLib;
        const outDoc = await PDFDocument.create();
        outDoc.setCreator('WebConvert');
        outDoc.setProducer('WebConvert');
        if (title) outDoc.setTitle(title);

        const scale = dpi / 72;
        const total = doc.numPages;
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d', { alpha: false, willReadFrequently: grayscale });

        for (let pageNo = 1; pageNo <= total; pageNo++) {
            setLoading(true, `${progressPrefix} (${pageNo}/${total})...`);
            const page = await doc.getPage(pageNo);
            const baseVp = page.getViewport({ scale: 1 });
            const renderVp = page.getViewport({ scale });

            canvas.width = Math.max(1, Math.round(renderVp.width));
            canvas.height = Math.max(1, Math.round(renderVp.height));
            ctx.fillStyle = '#FFFFFF';
            ctx.fillRect(0, 0, canvas.width, canvas.height);

            await page.render({ canvasContext: ctx, viewport: renderVp }).promise;
            if (grayscale) {
                applyGrayscaleToContext(ctx, canvas.width, canvas.height);
            }

            const jpgBlob = await canvasToBlob(canvas, 'image/jpeg', quality);
            const jpgBytes = await jpgBlob.arrayBuffer();
            const jpgImg = await outDoc.embedJpg(jpgBytes);
            const pdfPage = outDoc.addPage([baseVp.width, baseVp.height]);
            pdfPage.drawImage(jpgImg, { x: 0, y: 0, width: baseVp.width, height: baseVp.height });
        }

        return outDoc.save({ useObjectStreams: true });
    }

    async function processCompressPdf() {
        const file = queue[0].file;
        const origSize = file.size;
        const preset = workspace.querySelector('input[name="compress_preset"]:checked')?.value || 'balanced';
        const grayscale = preset !== 'lossless' && Boolean(document.getElementById('compress-grayscale')?.checked);
        const outputInput = workspace.querySelector('input[name="output_name"]')?.value?.trim();
        const baseName = outputInput
            ? sanitizeBaseName(outputInput, 'compressed-pdf')
            : `${sanitizeBaseName(file.name, 'compressed-pdf')}-compressed`;
        const filename = `${baseName}.pdf`;

        if (preset === 'lossless') {
            setLoading(true, 'Membersihkan struktur PDF...');
            const outBytes = await buildLosslessCompressedPdf(file);
            const finalBytes = outBytes.length <= origSize ? outBytes : new Uint8Array(await file.arrayBuffer());
            const blob = new Blob([finalBytes], { type: 'application/pdf' });
            const url = triggerDownload(blob, filename);
            const savedPct = Math.max(0, Math.round(((origSize - blob.size) / origSize) * 100));

            showStatus(
                'success',
                savedPct > 0
                    ? `Kompresi lossless selesai (hemat ${savedPct}% · teks vektor tetap utuh).`
                    : `PDF ini sudah sangat padat (mode lossless tidak bisa memperkecil lebih jauh — coba mode Seimbang / Target Ukuran).`,
                { download: { url, filename }, savings: { origSize, outSize: blob.size } }
            );
            return;
        }

        let doc = activePdfJsDoc;
        let ownedDoc = false;
        if (!doc) {
            const pdfjs = await loadPdfJs();
            const rawBuffer = await file.arrayBuffer();
            doc = await pdfjs.getDocument({
                data: new Uint8Array(rawBuffer.slice(0)),
                cMapUrl: `${pdfjsBase}/cmaps/`,
                cMapPacked: true,
                standardFontDataUrl: `${pdfjsBase}/standard_fonts/`,
                wasmUrl: `${pdfjsBase}/wasm/`,
            }).promise;
            ownedDoc = true;
        }

        try {
            const totalPages = doc.numPages;

            if (preset === 'target') {
                const targetKb = Number(document.getElementById('compress-target-kb')?.value || 500);
                if (!Number.isFinite(targetKb) || targetKb < 30) {
                    throw new Error('Target ukuran minimal 30 KB.');
                }
                const targetBytes = Math.round(targetKb * 1024);

                if (origSize <= targetBytes) {
                    setLoading(true, 'File sudah di bawah target...');
                    const lossless = await buildLosslessCompressedPdf(file);
                    const finalBytes = lossless.length < origSize ? lossless : new Uint8Array(await file.arrayBuffer());
                    const blob = new Blob([finalBytes], { type: 'application/pdf' });
                    const url = triggerDownload(blob, filename);
                    showStatus(
                        'success',
                        `File aslimu (${formatBytes(origSize)}) sudah di bawah target ${formatBytes(targetBytes)}! Disimpan versi paling optimal.`,
                        { download: { url, filename }, savings: { origSize, outSize: blob.size } }
                    );
                    return;
                }

                const kbPerPage = targetKb / Math.max(1, totalPages);
                const dpiTiers = kbPerPage >= 150
                    ? [144, 115, 92, 72]
                    : kbPerPage >= 65
                        ? [115, 92, 72, 58]
                        : [92, 72, 58, 48];

                const canCacheCanvases = totalPages <= 25;
                let bestFit = null;
                let smallestOverall = null;

                for (const dpi of dpiTiers) {
                    let renderedPages = null;
                    if (canCacheCanvases) {
                        renderedPages = await renderPdfPagesAtDpi(doc, dpi, grayscale, `Target ≤ ${targetKb} KB · render ${dpi} DPI`);
                    }

                    const evalQuality = async (q) => {
                        setLoading(true, `Menyesuaikan target ≤ ${targetKb} KB (${dpi} DPI · Q${Math.round(q * 100)})...`);
                        const bytes = renderedPages
                            ? await packRenderedPagesToPdf(renderedPages, q, baseName)
                            : await compressPagesStreaming(doc, dpi, q, grayscale, baseName, `${dpi} DPI · Q${Math.round(q * 100)}`);
                        if (!smallestOverall || bytes.length < smallestOverall.bytes.length) {
                            smallestOverall = { bytes, dpi, q };
                        }
                        return bytes;
                    };

                    // Uji kualitas minimum pada tier DPI ini dulu
                    const minQ = 0.24;
                    const minBytes = await evalQuality(minQ);

                    if (minBytes.length > targetBytes) {
                        // Masih melebihi target di DPI ini -> turun ke DPI berikutnya
                        renderedPages = null;
                        continue;
                    }

                    // Masuk target! Lakukan binary search untuk mencari kualitas tertinggi <= targetBytes
                    bestFit = { bytes: minBytes, dpi, q: minQ };
                    let lo = minQ;
                    let hi = 0.9;

                    for (let step = 0; step < 4; step++) {
                        const mid = (lo + hi) / 2;
                        const candidate = await evalQuality(mid);
                        if (candidate.length <= targetBytes) {
                            bestFit = { bytes: candidate, dpi, q: mid };
                            lo = mid;
                        } else {
                            hi = mid;
                        }
                    }

                    renderedPages = null;
                    break;
                }

                const chosen = bestFit || smallestOverall;
                const blob = new Blob([chosen.bytes], { type: 'application/pdf' });
                const url = triggerDownload(blob, filename);
                const savedPct = Math.round(((origSize - blob.size) / origSize) * 100);
                const specTag = `${chosen.dpi} DPI · Q${Math.round(chosen.q * 100)}${grayscale ? ' · Grayscale' : ''}`;

                if (bestFit) {
                    showStatus(
                        'success',
                        `Berhasil menembus target ≤ ${formatBytes(targetBytes)}! Hemat ${savedPct}% (${specTag}).`,
                        { download: { url, filename }, savings: { origSize, outSize: blob.size } }
                    );
                } else {
                    showStatus(
                        'success',
                        `Ukuran terkecil tercapai ${formatBytes(blob.size)} (hemat ${savedPct}% · ${specTag}). Target ${formatBytes(targetBytes)} sangat ketat untuk ${totalPages} halaman${grayscale ? '' : ' — aktifkan Grayscale untuk hasil lebih kecil'}.`,
                        { download: { url, filename }, savings: { origSize, outSize: blob.size } }
                    );
                }
                return;
            }

            // Preset: balanced / strong / custom
            let dpi = 115;
            let quality = 0.74;
            if (preset === 'strong') {
                dpi = 85;
                quality = 0.55;
            } else if (preset === 'custom') {
                dpi = Number(document.getElementById('compress-dpi')?.value || 115);
                quality = Number(document.getElementById('compress-quality')?.value || 74) / 100;
            }

            const outBytes = await compressPagesStreaming(
                doc,
                dpi,
                quality,
                grayscale,
                baseName,
                `Mengompres ${dpi} DPI`
            );

            // Pengaman anti-membengkak jika PDF asal sudah jauh lebih kecil (mis. teks murni)
            let finalBytes = outBytes;
            let usedFallbackLossless = false;
            if (outBytes.length >= origSize) {
                const lossless = await buildLosslessCompressedPdf(file);
                if (lossless.length < outBytes.length) {
                    finalBytes = lossless.length < origSize ? lossless : new Uint8Array(await file.arrayBuffer());
                    usedFallbackLossless = true;
                }
            }

            const blob = new Blob([finalBytes], { type: 'application/pdf' });
            const url = triggerDownload(blob, filename);
            const diffPct = Math.round(((origSize - blob.size) / origSize) * 100);
            const specTag = `${dpi} DPI · Q${Math.round(quality * 100)}${grayscale ? ' · Grayscale' : ''}`;

            const msg = usedFallbackLossless
                ? `PDF aslimu sudah sangat kecil (${formatBytes(origSize)}); disimpan versi lossless paling hemat agar ukuran tidak membengkak.`
                : `PDF berhasil dikompres — hemat ${Math.max(0, diffPct)}% (${totalPages} halaman · ${specTag}).`;

            showStatus('success', msg, {
                download: { url, filename },
                savings: { origSize, outSize: blob.size },
            });
        } finally {
            if (ownedDoc && doc) {
                await doc.destroy();
            }
        }
    }

    function hexToRgb01(hex) {
        let clean = String(hex || '#E53935').replace(/^#/, '').trim();
        if (clean.length === 3) {
            clean = clean[0] + clean[0] + clean[1] + clean[1] + clean[2] + clean[2];
        }
        if (!/^[0-9a-fA-F]{6}$/.test(clean)) return [0.898, 0.224, 0.208];
        return [
            parseInt(clean.slice(0, 2), 16) / 255,
            parseInt(clean.slice(2, 4), 16) / 255,
            parseInt(clean.slice(4, 6), 16) / 255,
        ];
    }

    function sanitizeWinAnsi(str) {
        return String(str || '').replace(/[^\x20-\xFF]/g, '').trim();
    }

    function drawCenteredRotatedText(page, text, opts) {
        const { degrees } = window.PDFLib;
        const { cx, cy, font, size, angleDeg, color, opacity } = opts;
        const tw = font.widthOfTextAtSize(text, size);
        const th = size * 0.72;
        const rad = (angleDeg * Math.PI) / 180;
        const dx = (tw / 2) * Math.cos(rad) - (th / 2) * Math.sin(rad);
        const dy = (tw / 2) * Math.sin(rad) + (th / 2) * Math.cos(rad);

        page.drawText(text, {
            x: cx - dx,
            y: cy - dy,
            size,
            font,
            color,
            opacity,
            rotate: degrees(angleDeg),
        });
    }

    async function processWatermarkPdf() {
        const { StandardFonts, rgb } = window.PDFLib;
        const wm = getWatermarkSettings();
        const safeText = sanitizeWinAnsi(wm.text);

        if ((!wm.enableText || safeText === '') && !wm.enableNumbers) {
            throw new Error('Aktifkan minimal Watermark Teks (isi teksnya) atau Nomor Halaman Otomatis terlebih dahulu.');
        }

        const file = queue[0].file;
        const doc = await loadBrowserPdf(file);
        const totalPages = doc.getPageCount();

        const rawRange = workspace.querySelector('input[name="ranges"]')?.value?.trim() || '';
        let targetSet = null;
        if (rawRange !== '') {
            targetSet = new Set(parsePageRanges(rawRange, totalPages, false));
        }

        const boldFont = await doc.embedFont(StandardFonts.HelveticaBold);
        const regularFont = await doc.embedFont(StandardFonts.Helvetica);
        const [r, g, b] = hexToRgb01(wm.color);
        const wmColor = rgb(r, g, b);
        const numColor = rgb(0.15, 0.15, 0.17);

        const pages = doc.getPages();
        let stampedCount = 0;

        for (let i = 0; i < totalPages; i++) {
            const pageNo = i + 1;
            if (targetSet && !targetSet.has(pageNo)) continue;

            const page = pages[i];
            const { width, height } = page.getSize();
            stampedCount++;

            if (wm.enableText && safeText !== '') {
                if (wm.layout === 'tile') {
                    const tileSize = Math.max(11, Math.min(34, Math.round(wm.fontSize * 0.44)));
                    const cols = 3;
                    const rows = 4;
                    const stepX = width / cols;
                    const stepY = height / rows;

                    for (let row = 0; row < rows; row++) {
                        for (let col = 0; col < cols; col++) {
                            const stagger = row % 2 === 1 ? stepX * 0.25 : -stepX * 0.1;
                            drawCenteredRotatedText(page, safeText, {
                                cx: stepX * (col + 0.5) + stagger,
                                cy: stepY * (row + 0.5),
                                font: boldFont,
                                size: tileSize,
                                angleDeg: 35,
                                color: wmColor,
                                opacity: wm.opacity,
                            });
                        }
                    }
                } else {
                    const angleDeg = wm.layout === 'diagonal' ? 40 : 0;
                    const maxSpan = wm.layout === 'diagonal'
                        ? Math.hypot(width, height) * 0.72
                        : width * 0.84;
                    let effSize = wm.fontSize;
                    const rawWidth = boldFont.widthOfTextAtSize(safeText, effSize);
                    if (rawWidth > maxSpan && rawWidth > 0) {
                        effSize = Math.max(10, Math.floor(effSize * (maxSpan / rawWidth)));
                    }

                    drawCenteredRotatedText(page, safeText, {
                        cx: width / 2,
                        cy: height / 2,
                        font: boldFont,
                        size: effSize,
                        angleDeg,
                        color: wmColor,
                        opacity: wm.opacity,
                    });
                }
            }

            if (wm.enableNumbers) {
                const label = formatPageNumberLabel(pageNo, totalPages, wm);
                if (label) {
                    const labelWidth = regularFont.widthOfTextAtSize(label, wm.numSize);
                    const marginX = 28;
                    const marginY = 20;

                    let x = width - marginX - labelWidth;
                    if (wm.numPos.endsWith('left')) x = marginX;
                    else if (wm.numPos.endsWith('center')) x = (width - labelWidth) / 2;

                    const y = wm.numPos.startsWith('top')
                        ? height - marginY - wm.numSize
                        : marginY;

                    page.drawText(label, {
                        x: Math.max(8, x),
                        y: Math.max(8, y),
                        size: wm.numSize,
                        font: regularFont,
                        color: numColor,
                        opacity: 0.88,
                    });
                }
            }
        }

        const outBytes = await doc.save({ useObjectStreams: true });
        const blob = new Blob([outBytes], { type: 'application/pdf' });
        const outputInput = workspace.querySelector('input[name="output_name"]')?.value?.trim();
        const baseName = outputInput
            ? sanitizeBaseName(outputInput, 'watermarked-pdf')
            : `${sanitizeBaseName(file.name, 'watermarked-pdf')}-stamped`;
        const filename = `${baseName}.pdf`;
        const url = triggerDownload(blob, filename);

        const appliedParts = [];
        if (wm.enableText && safeText !== '') appliedParts.push('watermark');
        if (wm.enableNumbers) appliedParts.push('nomor halaman');

        showStatus(
            'success',
            `${appliedParts.join(' & ')} berhasil diterapkan ke ${stampedCount} halaman (${formatBytes(blob.size)}).`,
            { download: { url, filename } }
        );
    }

    async function processPdfToText() {
        const file = queue[0].file;

        // Pastikan seluruh halaman sudah diekstrak bila user klik unduh cepat
        if (extractedPageTexts.size < activePdfTotalPages || activePdfTotalPages === 0) {
            let doc = activePdfJsDoc;
            let ownedDoc = false;
            if (!doc) {
                const pdfjs = await loadPdfJs();
                const rawBuffer = await file.arrayBuffer();
                doc = await pdfjs.getDocument({
                    data: new Uint8Array(rawBuffer.slice(0)),
                    cMapUrl: `${pdfjsBase}/cmaps/`,
                    cMapPacked: true,
                    standardFontDataUrl: `${pdfjsBase}/standard_fonts/`,
                    wasmUrl: `${pdfjsBase}/wasm/`,
                }).promise;
                ownedDoc = true;
                activePdfTotalPages = doc.numPages;
            }
            try {
                for (let p = 1; p <= doc.numPages; p++) {
                    if (!extractedPageTexts.has(p)) {
                        setLoading(true, `Mengekstrak teks ${p} / ${doc.numPages}...`);
                        const page = await doc.getPage(p);
                        extractedPageTexts.set(p, await extractTextFromPdfPage(page));
                    }
                }
            } finally {
                if (ownedDoc && doc) await doc.destroy();
            }
        }

        const { text, pageCount, format } = composeExtractedText();
        const ext = format === 'md' ? 'md' : 'txt';
        const mime = format === 'md' ? 'text/markdown;charset=utf-8' : 'text/plain;charset=utf-8';
        const outputInput = workspace.querySelector('input[name="output_name"]')?.value?.trim();
        const baseName = outputInput
            ? sanitizeBaseName(outputInput, 'extracted-text')
            : sanitizeBaseName(file.name, 'extracted-text');
        const filename = `${baseName}.${ext}`;

        const blob = new Blob([text], { type: mime });
        const url = triggerDownload(blob, filename);
        const words = text.trim() ? text.trim().split(/\s+/).length : 0;

        showStatus(
            'success',
            `Teks dari ${pageCount} halaman (${words.toLocaleString('id-ID')} kata · ${formatBytes(blob.size)}) berhasil diunduh.`,
            { download: { url, filename } }
        );
    }

    async function dataUrlToUint8Array(dataUrl) {
        const res = await fetch(dataUrl);
        return new Uint8Array(await res.arrayBuffer());
    }

    function drawSignatureOnPdfPage(page, img, p) {
        const { degrees } = window.PDFLib;
        const { width: W, height: H } = page.getSize();
        const rot = (((page.getRotation().angle || 0) % 360) + 360) % 360;

        if (rot === 90) {
            page.drawImage(img, {
                x: (p.y + p.h) * W,
                y: p.x * H,
                width: p.w * H,
                height: p.h * W,
                rotate: degrees(90),
            });
        } else if (rot === 180) {
            page.drawImage(img, {
                x: (1 - p.x) * W,
                y: (p.y + p.h) * H,
                width: p.w * W,
                height: p.h * H,
                rotate: degrees(180),
            });
        } else if (rot === 270) {
            page.drawImage(img, {
                x: (1 - p.y - p.h) * W,
                y: (1 - p.x) * H,
                width: p.w * H,
                height: p.h * W,
                rotate: degrees(270),
            });
        } else {
            page.drawImage(img, {
                x: p.x * W,
                y: H - (p.y + p.h) * H,
                width: p.w * W,
                height: p.h * H,
            });
        }
    }

    async function processSignPdf() {
        if (signState.placements.length === 0) {
            throw new Error('Tempelkan minimal 1 tanda tangan ke halaman PDF terlebih dahulu.');
        }

        const file = queue[0].file;
        const doc = await loadBrowserPdf(file);
        const pages = doc.getPages();
        const embeddedCache = new Map();

        for (const p of signState.placements) {
            let embedded = embeddedCache.get(p.dataUrl);
            if (!embedded) {
                const bytes = await dataUrlToUint8Array(p.dataUrl);
                embedded = await doc.embedPng(bytes);
                embeddedCache.set(p.dataUrl, embedded);
            }
            const targetPage = pages[p.pageNo - 1];
            if (targetPage) {
                drawSignatureOnPdfPage(targetPage, embedded, p);
            }
        }

        const outBytes = await doc.save({ useObjectStreams: true });
        const blob = new Blob([outBytes], { type: 'application/pdf' });
        const outputInput = workspace.querySelector('input[name="output_name"]')?.value?.trim();
        const baseName = outputInput
            ? sanitizeBaseName(outputInput, 'signed-pdf')
            : `${sanitizeBaseName(file.name, 'signed-pdf')}-signed`;
        const filename = `${baseName}.pdf`;
        const url = triggerDownload(blob, filename);

        const uniquePages = new Set(signState.placements.map((p) => p.pageNo)).size;
        showStatus(
            'success',
            `${signState.placements.length} tanda tangan berhasil disematkan pada ${uniquePages} halaman (${formatBytes(blob.size)}).`,
            { download: { url, filename } }
        );
    }

    function loadImageFromBlobUrl(url) {
        return new Promise((resolve, reject) => {
            const img = new Image();
            img.onload = () => resolve(img);
            img.onerror = () => reject(new Error('Gagal memuat gambar untuk diberi watermark.'));
            img.src = url;
        });
    }

    async function processWatermarkImages() {
        const cfg = getWmiSettings();
        if ((!cfg.enableText || cfg.text === '') && (!cfg.enableLogo || !wmiState.logoImg)) {
            throw new Error('Aktifkan minimal Watermark Teks (isi teksnya) atau unggah Logo PNG terlebih dahulu.');
        }

        const mimeMap = { jpg: 'image/jpeg', png: 'image/png', webp: 'image/webp' };
        const mime = mimeMap[cfg.format] || 'image/jpeg';
        const ext = cfg.format;
        const canvas = document.createElement('canvas');

        if (queue.length === 1) {
            const item = queue[0];
            setLoading(true, 'Menerapkan watermark...');
            const img = wmiState.sourceImg || await loadImageFromBlobUrl(item.previewUrl);
            canvas.width = img.naturalWidth;
            canvas.height = img.naturalHeight;
            renderWatermarkOntoCanvas(canvas, img, cfg);

            const blob = await canvasToBlob(canvas, mime, cfg.quality);
            const base = sanitizeBaseName(item.file.name, 'image');
            const filename = `${base}-watermarked.${ext}`;
            const url = triggerDownload(blob, filename);

            showStatus('success', `Watermark selesai diterapkan (${canvas.width} × ${canvas.height} px · ${formatBytes(blob.size)}).`, {
                download: { url, filename },
            });
            return;
        }

        if (!window.JSZip) {
            throw new Error('Komponen pengemas arsip belum siap. Muat ulang halaman lalu coba lagi.');
        }

        const zip = new window.JSZip();
        const used = new Map();

        for (let i = 0; i < queue.length; i++) {
            const item = queue[i];
            setLoading(true, `Memproses gambar ${i + 1} / ${queue.length}...`);
            const img = await loadImageFromBlobUrl(item.previewUrl);
            canvas.width = img.naturalWidth;
            canvas.height = img.naturalHeight;
            renderWatermarkOntoCanvas(canvas, img, cfg);

            const blob = await canvasToBlob(canvas, mime, cfg.quality);
            const base = sanitizeBaseName(item.file.name, `image-${i + 1}`);
            const key = base.toLowerCase();
            const count = (used.get(key) || 0) + 1;
            used.set(key, count);
            const entryName = count === 1 ? `${base}-wm.${ext}` : `${base}-wm-${count}.${ext}`;
            zip.file(entryName, blob);
        }

        setLoading(true, 'Mengemas arsip ZIP...');
        const zipBlob = await zip.generateAsync({ type: 'blob', compression: 'DEFLATE' });
        const filename = `watermarked-images-${ext}.zip`;
        const url = triggerDownload(zipBlob, filename);

        showStatus('success', `${queue.length} gambar selesai diberi watermark (${formatBytes(zipBlob.size)}).`, {
            download: { url, filename },
        });
    }

    async function processPdfInBrowser() {
        if (engine === 'watermark-image') {
            await processWatermarkImages();
            return;
        }
        if (engine === 'pdf-to-image') {
            await processPdfToImage();
            return;
        }
        if (engine === 'pdf-to-text') {
            await processPdfToText();
            return;
        }
        if (engine === 'sign-pdf') {
            await processSignPdf();
            return;
        }
        if (engine === 'compress-pdf') {
            await processCompressPdf();
            return;
        }
        if (engine === 'watermark-pdf') {
            await processWatermarkPdf();
            return;
        }

        const { PDFDocument, degrees } = window.PDFLib;

        if (engine === 'organize-pdf') {
            if (pageItems.length === 0) {
                throw new Error('Minimal sisakan 1 halaman untuk disimpan.');
            }

            const file = queue[0].file;
            const src = await loadBrowserPdf(file);
            const outDoc = await PDFDocument.create();
            outDoc.setCreator('WebConvert');
            outDoc.setProducer('WebConvert');

            const outputInput = workspace.querySelector('input[name="output_name"]')?.value?.trim();
            const baseName = outputInput
                ? sanitizeBaseName(outputInput, 'organized-pdf')
                : `${sanitizeBaseName(file.name, 'organized-pdf')}-edited`;
            outDoc.setTitle(baseName);

            const copiedPages = await outDoc.copyPages(
                src,
                pageItems.map((item) => item.sourcePage - 1)
            );

            copiedPages.forEach((page, i) => {
                const extraAngle = pageItems[i].rotation % 360;
                if (extraAngle !== 0) {
                    const current = page.getRotation().angle || 0;
                    page.setRotation(degrees((current + extraAngle) % 360));
                }
                outDoc.addPage(page);
            });

            const outBytes = await outDoc.save();
            const blob = new Blob([outBytes], { type: 'application/pdf' });
            const filename = `${baseName}.pdf`;
            const url = triggerDownload(blob, filename);

            showStatus('success', `PDF baru tersimpan (${pageItems.length} halaman · ${formatBytes(blob.size)}).`, {
                download: { url, filename },
            });
            return;
        }

        if (engine === 'merge-pdf') {
            const merged = await PDFDocument.create();
            merged.setCreator('WebConvert');
            merged.setProducer('WebConvert');

            const outputInput = workspace.querySelector('input[name="output_name"]')?.value?.trim();
            const baseName = sanitizeBaseName(outputInput || 'merged-pdf', 'merged-pdf');
            merged.setTitle(baseName);

            let totalPages = 0;
            for (const item of queue) {
                const src = await loadBrowserPdf(item.file);
                const copied = await merged.copyPages(src, src.getPageIndices());
                copied.forEach((p) => {
                    merged.addPage(p);
                    totalPages++;
                });
            }

            const outBytes = await merged.save();
            const blob = new Blob([outBytes], { type: 'application/pdf' });
            const filename = `${baseName}.pdf`;
            const url = triggerDownload(blob, filename);

            showStatus('success', `${queue.length} PDF digabungkan menjadi ${totalPages} halaman (${formatBytes(blob.size)}).`, {
                download: { url, filename },
            });
            return;
        }

        if (engine === 'split-pdf') {
            const file = queue[0].file;
            const src = await loadBrowserPdf(file);
            const totalPages = src.getPageCount();
            const mode = workspace.querySelector('input[name="mode"]:checked')?.value || 'extract';
            const outputInput = workspace.querySelector('input[name="output_name"]')?.value?.trim();
            const baseName = outputInput
                ? sanitizeBaseName(outputInput, 'split-pdf')
                : `${sanitizeBaseName(file.name, 'split-pdf')}-split`;

            if (mode === 'burst') {
                if (!window.JSZip) {
                    throw new Error('Komponen pengemas arsip belum siap. Muat ulang halaman lalu coba lagi.');
                }
                const zip = new window.JSZip();
                const padLen = Math.max(2, String(totalPages).length);

                for (let i = 0; i < totalPages; i++) {
                    const singleDoc = await PDFDocument.create();
                    singleDoc.setCreator('WebConvert');
                    singleDoc.setProducer('WebConvert');
                    const [copied] = await singleDoc.copyPages(src, [i]);
                    singleDoc.addPage(copied);
                    const pdfBytes = await singleDoc.save();
                    zip.file(`${baseName}-halaman-${String(i + 1).padStart(padLen, '0')}.pdf`, pdfBytes);
                }

                const zipBlob = await zip.generateAsync({ type: 'blob', compression: 'DEFLATE' });
                const filename = `${baseName}-pages.zip`;
                const url = triggerDownload(zipBlob, filename);

                showStatus('success', `${totalPages} halaman dipisah ke dalam arsip ZIP (${formatBytes(zipBlob.size)}).`, {
                    download: { url, filename },
                });
                return;
            }

            const ranges = workspace.querySelector('input[name="ranges"]')?.value || '';
            const selectedPages = parsePageRanges(ranges, totalPages, true);
            const extracted = await PDFDocument.create();
            extracted.setCreator('WebConvert');
            extracted.setProducer('WebConvert');
            extracted.setTitle(baseName);

            const copied = await extracted.copyPages(src, selectedPages.map((p) => p - 1));
            copied.forEach((p) => extracted.addPage(p));

            const outBytes = await extracted.save();
            const blob = new Blob([outBytes], { type: 'application/pdf' });
            const filename = `${baseName}.pdf`;
            const url = triggerDownload(blob, filename);

            showStatus('success', `${selectedPages.length} dari ${totalPages} halaman berhasil diekstrak (${formatBytes(blob.size)}).`, {
                download: { url, filename },
            });
            return;
        }

        if (engine === 'rotate-pdf') {
            const file = queue[0].file;
            const doc = await loadBrowserPdf(file);
            const totalPages = doc.getPageCount();
            const angle = Number(workspace.querySelector('input[name="angle"]:checked')?.value || 90);
            const ranges = workspace.querySelector('input[name="ranges"]')?.value?.trim() || '';
            const outputInput = workspace.querySelector('input[name="output_name"]')?.value?.trim();
            const baseName = outputInput
                ? sanitizeBaseName(outputInput, 'rotated-pdf')
                : `${sanitizeBaseName(file.name, 'rotated-pdf')}-rotated`;

            let targetSet = null;
            if (ranges !== '') {
                targetSet = new Set(parsePageRanges(ranges, totalPages, false));
            }

            const pages = doc.getPages();
            let rotatedCount = 0;
            for (let i = 0; i < totalPages; i++) {
                if (!targetSet || targetSet.has(i + 1)) {
                    const current = pages[i].getRotation().angle || 0;
                    pages[i].setRotation(degrees((current + angle) % 360));
                    rotatedCount++;
                }
            }

            const outBytes = await doc.save();
            const blob = new Blob([outBytes], { type: 'application/pdf' });
            const filename = `${baseName}.pdf`;
            const url = triggerDownload(blob, filename);

            showStatus('success', `${rotatedCount} dari ${totalPages} halaman berhasil diputar ${angle}° (${formatBytes(blob.size)}).`, {
                download: { url, filename },
            });
        }
    }

    function parseFilename(response, fallback) {
        const custom = response.headers.get('X-Output-Filename');
        if (custom) return custom;
        const cd = response.headers.get('Content-Disposition') || '';
        const match = cd.match(/filename="([^"]+)"/i);
        return match ? match[1] : fallback;
    }

    // Submit handler
    workspace.addEventListener('submit', async (e) => {
        e.preventDefault();

        if (queue.length < minFiles) {
            showStatus('error', `Unggah minimal ${minFiles} file terlebih dahulu.`);
            return;
        }

        hideStatus();
        setLoading(true);

        try {
            if (engine === 'image' && isStaticMode) {
                await processImagesInBrowser();
                return;
            }
            if (engine === 'image-to-pdf' && isStaticMode && window.PDFLib?.PDFDocument) {
                await processImageToPdfInBrowser();
                return;
            }

            const isBrowserPdfEngine =
                engine === 'watermark-image' ||
                engine === 'pdf-to-image' ||
                engine === 'pdf-to-text' ||
                (['compress-pdf', 'organize-pdf', 'merge-pdf', 'split-pdf', 'rotate-pdf', 'watermark-pdf', 'sign-pdf'].includes(engine) && window.PDFLib?.PDFDocument);

            if (isBrowserPdfEngine) {
                await processPdfInBrowser();
                return;
            }

            const formData = new FormData(workspace);
            if (engine === 'image') {
                const keepRatioEl = workspace.querySelector('input[type="checkbox"][name="keep_aspect_ratio"]');
                if (keepRatioEl) {
                    formData.set('keep_aspect_ratio', keepRatioEl.checked ? '1' : '0');
                }
                formData.set('rotate', String(imgState.rotate));
                formData.set('flip_h', imgState.flipH ? '1' : '0');
                formData.set('flip_v', imgState.flipV ? '1' : '0');
                if (queue.length === 1 && isCropActive()) {
                    formData.set('crop_x', imgState.crop.x.toFixed(6));
                    formData.set('crop_y', imgState.crop.y.toFixed(6));
                    formData.set('crop_w', imgState.crop.w.toFixed(6));
                    formData.set('crop_h', imgState.crop.h.toFixed(6));
                }
            }

            formData.delete('files[]');
            queue.forEach((item) => {
                formData.append('files[]', item.file, item.file.name);
            });

            const response = await fetch(workspace.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
                },
                body: formData,
            });

            if (!response.ok) {
                let message = `Proses gagal (kode ${response.status}).`;

                if (response.status === 413) {
                    message = 'Ukuran total file melebihi batas unggahan server. Kurangi jumlah atau ukuran file lalu coba lagi.';
                } else if (response.status === 429) {
                    message = 'Terlalu banyak permintaan dalam waktu singkat. Tunggu sebentar lalu coba lagi.';
                } else if (response.status === 419) {
                    message = 'Sesi halaman kadaluarsa. Muat ulang halaman lalu coba lagi.';
                } else {
                    try {
                        const data = await response.json();
                        if (data?.errors) {
                            const firstKey = Object.keys(data.errors)[0];
                            message = data.errors[firstKey]?.[0] || data.message || message;
                        } else if (data?.message) {
                            message = data.message;
                        }
                    } catch {
                        // Pertahankan pesan fallback
                    }
                }

                showStatus('error', message);
                return;
            }

            const blob = await response.blob();
            const filename = parseFilename(response, engine === 'image' ? 'converted-file' : 'output.pdf');
            const url = triggerDownload(blob, filename);

            const origSize = Number(response.headers.get('X-Original-Size') || 0);
            const outSize = Number(response.headers.get('X-Output-Size') || blob.size);
            const pageCount = Number(response.headers.get('X-Page-Count') || 0);
            const totalPages = Number(response.headers.get('X-Total-Pages') || 0);
            const rotatedCount = Number(response.headers.get('X-Rotated-Count') || 0);
            const convertedCount = Number(response.headers.get('X-Converted-Count') || queue.length);

            let summary = `Selesai — ${filename} (${formatBytes(outSize)}) otomatis diunduh.`;
            let savings = null;

            if (engine === 'image' && origSize > 0) {
                const diffPct = Math.round(((origSize - outSize) / origSize) * 100);
                const delta = diffPct > 0 ? `hemat ${diffPct}%` : diffPct < 0 ? `+${Math.abs(diffPct)}%` : 'ukuran sama';
                summary = `${convertedCount} gambar selesai dikonversi (${delta}).`;
                savings = { origSize, outSize };
            } else if (engine === 'image-to-pdf' && pageCount > 0) {
                summary = `Dokumen PDF siap (${pageCount} halaman · ${formatBytes(outSize)}).`;
            } else if (engine === 'merge-pdf' && pageCount > 0) {
                summary = `${convertedCount} PDF digabungkan menjadi ${pageCount} halaman (${formatBytes(outSize)}).`;
            } else if (engine === 'split-pdf' && pageCount > 0) {
                summary = filename.endsWith('.zip')
                    ? `${totalPages} halaman dipisah ke dalam arsip ZIP (${formatBytes(outSize)}).`
                    : `${pageCount} dari ${totalPages} halaman berhasil diekstrak (${formatBytes(outSize)}).`;
            } else if (engine === 'rotate-pdf' && pageCount > 0) {
                summary = `${rotatedCount} dari ${pageCount} halaman berhasil diputar (${formatBytes(outSize)}).`;
            }

            showStatus('success', summary, {
                download: { url, filename },
                savings,
            });
        } catch (err) {
            const fallbackMsg = err instanceof TypeError
                ? 'Gagal terhubung ke server. Periksa koneksi internetmu lalu coba lagi.'
                : (err?.message || 'Gagal memproses file. Pastikan file valid dan tidak terkunci password.');
            showStatus('error', fallbackMsg);
        } finally {
            setLoading(false);
        }
    });
})();
