/*!
 * admin-media-protect.js
 * -------------------------------------------------------------------------
 * Hardens every protected image in the NGD admin panel.
 *
 * The server already ships only opaque /secure-media?token=... URLs (no real
 * /upload path). This script goes one step further for those images:
 *   1. fetches the token URL (same-origin, with the admin cookie),
 *   2. draws the bytes onto a <canvas> and REPLACES the <img>,
 *      so there is no <img> element to drag, "Save image as", or open raw,
 *   3. blocks context-menu / drag on the resulting media.
 *
 * It processes images present on load and any added later via AJAX
 * (MutationObserver). Failures fall back silently to the (still tokenized) img.
 * -------------------------------------------------------------------------
 */
(function () {
    'use strict';

    var HINT = '/secure-media';
    var DPR = Math.min(window.devicePixelRatio || 1, 3);

    function isTarget(img) {
        if (!(img instanceof HTMLImageElement)) return false;
        if (img.dataset.smState) return false; // already queued/done
        var src = img.getAttribute('src') || '';
        return src.indexOf(HINT) !== -1;
    }

    /* Decide the on-screen box for the replacement canvas. */
    function targetSize(img, bmp) {
        var w = parseInt(img.getAttribute('width'), 10) || 0;
        var h = parseInt(img.getAttribute('height'), 10) || 0;
        if (!w || !h) {
            var r = img.getBoundingClientRect();
            if (r.width && r.height) { w = Math.round(r.width); h = Math.round(r.height); }
        }
        if (!w || !h) { w = bmp.width; h = bmp.height; } // last resort: natural
        return { w: w, h: h };
    }

    /* Draw the bitmap into the box using object-fit: cover semantics. */
    function drawCover(ctx, bmp, boxW, boxH) {
        var scale = Math.max(boxW / bmp.width, boxH / bmp.height);
        var dw = bmp.width * scale, dh = bmp.height * scale;
        var dx = (boxW - dw) / 2, dy = (boxH - dh) / 2;
        ctx.drawImage(bmp, dx, dy, dw, dh);
    }

    function harden(el) {
        el.setAttribute('draggable', 'false');
        el.style.webkitUserSelect = 'none';
        el.style.userSelect = 'none';
        el.style.webkitTouchCallout = 'none';
        el.addEventListener('contextmenu', function (e) { e.preventDefault(); });
        el.addEventListener('dragstart', function (e) { e.preventDefault(); });
    }

    function convert(img) {
        img.dataset.smState = 'busy';
        var src = img.getAttribute('src');

        fetch(src, { credentials: 'same-origin' })
            .then(function (res) { if (!res.ok) throw new Error(res.status); return res.blob(); })
            .then(function (blob) { return createImageBitmap(blob); })
            .then(function (bmp) {
                var box = targetSize(img, bmp);
                var canvas = document.createElement('canvas');
                canvas.width = Math.max(1, Math.round(box.w * DPR));
                canvas.height = Math.max(1, Math.round(box.h * DPR));
                canvas.style.width = box.w + 'px';
                canvas.style.height = box.h + 'px';

                // Preserve presentation so surrounding CSS/layout stays intact.
                if (img.className) canvas.className = img.className;
                if (img.id) canvas.id = img.id;
                var inline = img.getAttribute('style');
                if (inline) canvas.setAttribute('style', canvas.getAttribute('style') + ';' + inline);
                canvas.style.objectFit = 'cover';
                canvas.style.display = img.style.display || '';

                var ctx = canvas.getContext('2d');
                ctx.scale(DPR, DPR);
                drawCover(ctx, bmp, box.w, box.h);
                if (bmp.close) bmp.close();

                harden(canvas);
                canvas.dataset.smState = 'done';
                if (img.parentNode) img.replaceWith(canvas);
            })
            .catch(function () {
                // Leave the (still expiring, still tokenized) <img> in place.
                img.dataset.smState = '';
                harden(img);
            });
    }

    function scan(root) {
        var imgs = (root || document).querySelectorAll('img[src*="' + HINT + '"]');
        for (var i = 0; i < imgs.length; i++) {
            if (isTarget(imgs[i])) convert(imgs[i]);
        }
    }

    function start() {
        scan(document);

        // Catch images injected later (AJAX tables, "View more" / reorder modals).
        var mo = new MutationObserver(function (muts) {
            for (var i = 0; i < muts.length; i++) {
                var nodes = muts[i].addedNodes;
                for (var j = 0; j < nodes.length; j++) {
                    var n = nodes[j];
                    if (n.nodeType !== 1) continue;
                    if (n.tagName === 'IMG' && isTarget(n)) { convert(n); continue; }
                    if (n.querySelectorAll) scan(n);
                }
            }
        });
        mo.observe(document.documentElement, { childList: true, subtree: true });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
