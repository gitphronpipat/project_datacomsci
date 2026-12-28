/**
 * =========================================================
 * สคริปต์แสดงตัวอย่างเอกสาร PDF สดบนมือถือ (< 768px) ด้วย PDF.js (Lazy-load)
 * ที่ตั้งไฟล์: public/js/mobile_pdf_preview.js
 * - ทำงานเฉพาะเมื่อหน้าจอ < 768px และพบกล่อง [data-mobile-pdf-viewer]
 * - บนแท็บเล็ต/คอมพิวเตอร์ (>= 768px) จะไม่โหลด PDF.js เพื่อไม่ให้กระทบความเร็ว
 * =========================================================
 */
(function () {
    'use strict';

    if (window.__mobilePdfPreviewLoaded) return;
    window.__mobilePdfPreviewLoaded = true;

    const PDFJS_VERSION = '3.11.174';
    const PDFJS_SCRIPT_URL = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/' + PDFJS_VERSION + '/pdf.min.js';
    const PDFJS_WORKER_URL = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/' + PDFJS_VERSION + '/pdf.worker.min.js';
    const PDFJS_CMAP_URL = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/' + PDFJS_VERSION + '/cmaps/';
    const PDFJS_FONT_URL = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/' + PDFJS_VERSION + '/standard_fonts/';

    let pdfJsPromise = null;
    const viewerStateMap = new WeakMap();

    /* ---------------------------------------------------------
     * 1. โหลดไลบรารี PDF.js แบบ Lazy-load (เฉพาะตอนใช้งานบนมือถือจริง)
     * --------------------------------------------------------- */
    function loadPdfJs() {
        if (window.pdfjsLib) {
            window.pdfjsLib.GlobalWorkerOptions.workerSrc = PDFJS_WORKER_URL;
            return Promise.resolve(window.pdfjsLib);
        }
        if (pdfJsPromise) return pdfJsPromise;

        pdfJsPromise = new Promise(function (resolve, reject) {
            const script = document.createElement('script');
            script.src = PDFJS_SCRIPT_URL;
            script.async = true;
            script.onload = function () {
                if (window.pdfjsLib) {
                    window.pdfjsLib.GlobalWorkerOptions.workerSrc = PDFJS_WORKER_URL;
                    resolve(window.pdfjsLib);
                } else {
                    reject(new Error('PDF.js loaded without pdfjsLib'));
                }
            };
            script.onerror = function () {
                pdfJsPromise = null;
                reject(new Error('Failed to load PDF.js'));
            };
            document.head.appendChild(script);
        });

        return pdfJsPromise;
    }

    function isMobileViewport() {
        return window.innerWidth < 768;
    }

    /* ---------------------------------------------------------
     * 2. จัดการสถานะ UI (กำลังโหลด / พร้อมแสดง / เกิดข้อผิดพลาด)
     * --------------------------------------------------------- */
    function setViewerState(state, mode) {
        if (state.loadingEl) state.loadingEl.classList.toggle('d-none', mode !== 'loading');
        if (state.canvasWrapEl) state.canvasWrapEl.classList.toggle('d-none', mode !== 'ready');
        if (state.errorEl) state.errorEl.classList.toggle('d-none', mode !== 'error');
    }

    function updateControls(state) {
        const total = state.pdfDoc ? state.pdfDoc.numPages : 0;
        if (state.pageInfoEl) {
            state.pageInfoEl.textContent = total > 0 ? ('หน้า ' + state.currentPage + ' / ' + total) : 'หน้า - / -';
        }
        if (state.prevBtn) state.prevBtn.disabled = !state.pdfDoc || state.currentPage <= 1;
        if (state.nextBtn) state.nextBtn.disabled = !state.pdfDoc || state.currentPage >= total;
    }

    /* ---------------------------------------------------------
     * 3. วาดหน้า PDF ลง <canvas> ให้พอดีความกว้างจอมือถือและคมชัด (Retina)
     * --------------------------------------------------------- */
    function renderPage(state, pageNum) {
        if (!state.pdfDoc || !state.canvasEl) return;

        if (state.rendering) {
            state.pendingPage = pageNum;
            return;
        }
        state.rendering = true;
        state.currentPage = pageNum;
        updateControls(state);

        if (state.renderTask && typeof state.renderTask.cancel === 'function') {
            try { state.renderTask.cancel(); } catch (e) {}
        }

        state.pdfDoc.getPage(pageNum).then(function (page) {
            const wrapWidth = state.canvasWrapEl ? state.canvasWrapEl.clientWidth : 0;
            const targetWidth = Math.max((wrapWidth || state.container.clientWidth || 320) - 16, 260);
            const unscaledViewport = page.getViewport({ scale: 1 });
            const cssScale = targetWidth / unscaledViewport.width;
            const dpr = Math.min(window.devicePixelRatio || 1, 2);

            const renderViewport = page.getViewport({ scale: cssScale * dpr });
            const canvas = state.canvasEl;
            const ctx = canvas.getContext('2d');

            canvas.width = Math.floor(renderViewport.width);
            canvas.height = Math.floor(renderViewport.height);
            canvas.style.width = '100%';
            canvas.style.height = 'auto';

            state.lastRenderedWidth = targetWidth;

            const task = page.render({
                canvasContext: ctx,
                viewport: renderViewport
            });
            state.renderTask = task;

            return task.promise;
        }).then(function () {
            state.rendering = false;
            setViewerState(state, 'ready');
            updateControls(state);

            if (state.pendingPage !== null) {
                const next = state.pendingPage;
                state.pendingPage = null;
                if (next !== state.currentPage) {
                    renderPage(state, next);
                }
            }
        }).catch(function (err) {
            state.rendering = false;
            if (err && err.name === 'RenderingCancelledException') {
                if (state.pendingPage !== null) {
                    const next = state.pendingPage;
                    state.pendingPage = null;
                    renderPage(state, next);
                }
                return;
            }
            setViewerState(state, 'error');
        });
    }

    /* ---------------------------------------------------------
     * 4. ดึงไฟล์ PDF และผูกปุ่มเปลี่ยนหน้า (ทำงานต่อเมื่อกดรีเฟรชหรือหมุนจอ)
     * --------------------------------------------------------- */
    function loadDocumentIntoViewer(state, cacheBust) {
        const baseUrl = state.baseUrl;
        if (!baseUrl) return;

        const targetUrl = cacheBust
            ? (baseUrl + (baseUrl.indexOf('?') === -1 ? '?' : '&') + 't=' + Date.now())
            : baseUrl;

        state.loadingStarted = true;
        setViewerState(state, 'loading');

        loadPdfJs().then(function (pdfjsLib) {
            return pdfjsLib.getDocument({
                url: targetUrl,
                withCredentials: true,
                cMapUrl: PDFJS_CMAP_URL,
                cMapPacked: true,
                standardFontDataUrl: PDFJS_FONT_URL
            }).promise;
        }).then(function (pdfDoc) {
            if (state.pdfDoc && typeof state.pdfDoc.destroy === 'function') {
                try { state.pdfDoc.destroy(); } catch (e) {}
            }
            state.pdfDoc = pdfDoc;
            state.currentPage = 1;
            state.pendingPage = null;
            updateControls(state);
            renderPage(state, 1);
        }).catch(function () {
            state.loadingStarted = false;
            setViewerState(state, 'error');
        });
    }

    function bindViewer(container) {
        let state = viewerStateMap.get(container);
        if (!state) {
            state = {
                container: container,
                baseUrl: (container.getAttribute('data-pdf-url') || '').split('#')[0],
                prevBtn: container.querySelector('[data-pdf-prev]'),
                nextBtn: container.querySelector('[data-pdf-next]'),
                pageInfoEl: container.querySelector('[data-pdf-page-info]'),
                loadingEl: container.querySelector('[data-pdf-loading]'),
                canvasWrapEl: container.querySelector('[data-pdf-canvas-wrap]'),
                canvasEl: container.querySelector('[data-pdf-canvas]'),
                errorEl: container.querySelector('[data-pdf-error]'),
                pdfDoc: null,
                currentPage: 1,
                rendering: false,
                pendingPage: null,
                renderTask: null,
                loadingStarted: false,
                lastRenderedWidth: 0
            };
            viewerStateMap.set(container, state);

            if (state.prevBtn) {
                state.prevBtn.addEventListener('click', function () {
                    if (state.pdfDoc && state.currentPage > 1) {
                        renderPage(state, state.currentPage - 1);
                    }
                });
            }
            if (state.nextBtn) {
                state.nextBtn.addEventListener('click', function () {
                    if (state.pdfDoc && state.currentPage < state.pdfDoc.numPages) {
                        renderPage(state, state.currentPage + 1);
                    }
                });
            }
        }
        return state;
    }

    window.initMobilePdfViewers = function (forceReload) {
        if (!isMobileViewport()) return;

        document.querySelectorAll('[data-mobile-pdf-viewer]').forEach(function (container) {
            const state = bindViewer(container);
            if (forceReload || !state.loadingStarted) {
                loadDocumentIntoViewer(state, Boolean(forceReload));
            }
        });
    };

    window.reloadMobilePdfPreview = function (containerId) {
        const container = document.getElementById(containerId);
        if (!container) return;
        const state = bindViewer(container);
        state.loadingStarted = false;
        if (isMobileViewport()) {
            loadDocumentIntoViewer(state, true);
        }
    };

    document.addEventListener('DOMContentLoaded', function () {
        window.initMobilePdfViewers(false);
    });

    let resizeTimer = null;
    window.addEventListener('resize', function () {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function () {
            if (!isMobileViewport()) return;
            window.initMobilePdfViewers(false);

            document.querySelectorAll('[data-mobile-pdf-viewer]').forEach(function (container) {
                const state = viewerStateMap.get(container);
                if (!state || !state.pdfDoc || !state.canvasWrapEl) return;
                const currentWidth = Math.max(state.canvasWrapEl.clientWidth - 16, 260);
                if (Math.abs(currentWidth - state.lastRenderedWidth) > 12) {
                    renderPage(state, state.currentPage);
                }
            });
        }, 250);
    });
})();
