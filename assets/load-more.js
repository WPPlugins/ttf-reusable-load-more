/**
 * TTF Reusable Load More (Core / Basic)
 * Reveal mode (Selector & Posts) + Built-in Accessible Lightbox
 * Exposes window.TTFRLM so Pro add-on can attach AJAX paging & infinite scroll.
 */
(function () {
    'use strict';

    function toArray(n) { return Array.prototype.slice.call(n); }
    function attr(el, name, def) { var v = el.getAttribute(name); return v === null ? def : v; }

    function safeQueryAll(root, sel) {
        try { return toArray((root || document).querySelectorAll(sel)); }
        catch (e) { if (window.console) { console.warn('[Load More] bad selector:', sel); } return []; }
    }
    function safeQuery(sel) {
        try { return document.querySelector(sel); }
        catch (e) { if (window.console) { console.warn('[Load More] bad selector:', sel); } return null; }
    }

    var liveRegion = null;
    function announce(msg) {
        if (!liveRegion) {
            liveRegion = document.createElement('div');
            liveRegion.className = 'rlm-sr-only';
            liveRegion.setAttribute('aria-live', 'polite');
            liveRegion.setAttribute('role', 'status');
            document.body.appendChild(liveRegion);
        }
        liveRegion.textContent = '';
        window.setTimeout(function () { liveRegion.textContent = msg; }, 50);
    }

    function focusFirstNew(items, fromIndex) {
        var target = items[fromIndex];
        if (!target) { return; }
        if (!target.hasAttribute('tabindex')) { target.setAttribute('tabindex', '-1'); }
        try { target.focus({ preventScroll: false }); } catch (e) { target.focus(); }
    }

    /* Built-in accessible vanilla JS image lightbox */
    var lbState = { el: null, links: [], idx: 0 };

    function ensureLightbox() {
        if (lbState.el) { return lbState.el; }
        var wrap = document.createElement('div');
        wrap.className = 'ttfrlm-lb-backdrop';
        wrap.setAttribute('hidden', '');
        wrap.setAttribute('role', 'dialog');
        wrap.setAttribute('aria-modal', 'true');
        wrap.setAttribute('aria-label', 'Image preview');

        var closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'ttfrlm-lb-close';
        closeBtn.setAttribute('aria-label', 'Close');
        closeBtn.textContent = '\u00d7';

        var prevBtn = document.createElement('button');
        prevBtn.type = 'button';
        prevBtn.className = 'ttfrlm-lb-prev';
        prevBtn.setAttribute('aria-label', 'Previous image');
        prevBtn.textContent = '\u2039';

        var nextBtn = document.createElement('button');
        nextBtn.type = 'button';
        nextBtn.className = 'ttfrlm-lb-next';
        nextBtn.setAttribute('aria-label', 'Next image');
        nextBtn.textContent = '\u203a';

        var dialog = document.createElement('div');
        dialog.className = 'ttfrlm-lb-dialog';
        var img = document.createElement('img');
        img.className = 'ttfrlm-lb-img';
        img.alt = '';
        var cap = document.createElement('div');
        cap.className = 'ttfrlm-lb-caption';
        dialog.appendChild(img);
        dialog.appendChild(cap);

        wrap.appendChild(closeBtn);
        wrap.appendChild(prevBtn);
        wrap.appendChild(nextBtn);
        wrap.appendChild(dialog);
        document.body.appendChild(wrap);

        function showAt(i) {
            if (!lbState.links.length) { return; }
            lbState.idx = (i + lbState.links.length) % lbState.links.length;
            var link = lbState.links[lbState.idx];
            var childImg = link.querySelector('img');
            var src = link.getAttribute('href') || (childImg ? childImg.src : '');
            var title = link.getAttribute('title') || (childImg ? childImg.alt : '') || '';
            img.src = src;
            img.alt = title;
            cap.textContent = title;
            var multi = lbState.links.length > 1;
            prevBtn.style.display = multi ? '' : 'none';
            nextBtn.style.display = multi ? '' : 'none';
        }
        function closeLb() {
            wrap.setAttribute('hidden', '');
            img.src = '';
        }

        closeBtn.addEventListener('click', closeLb);
        prevBtn.addEventListener('click', function () { showAt(lbState.idx - 1); });
        nextBtn.addEventListener('click', function () { showAt(lbState.idx + 1); });
        wrap.addEventListener('click', function (e) { if (e.target === wrap) { closeLb(); } });
        document.addEventListener('keydown', function (e) {
            if (wrap.hasAttribute('hidden')) { return; }
            if (e.key === 'Escape') { closeLb(); }
            else if (e.key === 'ArrowLeft') { showAt(lbState.idx - 1); }
            else if (e.key === 'ArrowRight') { showAt(lbState.idx + 1); }
        });

        lbState.el = wrap;
        lbState.showAt = showAt;
        return wrap;
    }

    function bindPopup(scopeSel, delegate, items) {
        delegate = delegate || 'a';
        var rootEl = (scopeSel && safeQuery(scopeSel))
            || (items && items.length && items[0].parentNode)
            || document;
        if (rootEl.getAttribute && rootEl.getAttribute('data-ttfrlm-lb') === '1') {
            return;
        }
        if (rootEl.setAttribute) {
            rootEl.setAttribute('data-ttfrlm-lb', '1');
        }
        rootEl.addEventListener('click', function (e) {
            var targetLink = e.target.closest ? e.target.closest(delegate) : null;
            if (!targetLink || !rootEl.contains(targetLink)) { return; }
            var href = targetLink.getAttribute('href') || '';
            var hasImg = !!targetLink.querySelector('img');
            if (!href && !hasImg) { return; }
            e.preventDefault();
            var gallery = safeQueryAll(rootEl, delegate);
            var idx = gallery.indexOf(targetLink);
            ensureLightbox();
            lbState.links = gallery;
            lbState.el.removeAttribute('hidden');
            lbState.showAt(idx >= 0 ? idx : 0);
        });
    }

    function animateIn(item, animation, duration) {
        if (animation === 'none' || duration <= 0) { return; }
        item.style.opacity = '0';
        if (animation === 'slide') { item.style.transform = 'translateY(14px)'; }
        requestAnimationFrame(function () {
            requestAnimationFrame(function () {
                item.style.opacity = '1';
                if (animation === 'slide') { item.style.transform = 'translateY(0)'; }
            });
        });
    }

    function initButton(button) {
        if (button.getAttribute('data-lm-ready') === '1') { return; }

        if (attr(button, 'data-lm-ajax', '0') === '1' && window.TTFRLM_PRO && window.TTFRLM_PRO.initAjaxButton) {
            window.TTFRLM_PRO.initAjaxButton(button);
            return;
        }

        var targetSel = attr(button, 'data-lm-target', '');
        if (!targetSel) { return; }

        var scopeSel  = attr(button, 'data-lm-scope', '');
        var root      = scopeSel ? (safeQuery(scopeSel) || document) : document;
        var items     = safeQueryAll(root, targetSel);
        if (!items.length) { button.classList.add('lm-btn-hidden'); return; }

        var step      = parseInt(attr(button, 'data-lm-step', '6'), 10) || 6;
        var initial   = parseInt(attr(button, 'data-lm-visible', '6'), 10) || 6;
        var animation = attr(button, 'data-lm-animation', 'fade');
        var duration  = parseInt(attr(button, 'data-lm-duration', '350'), 10) || 0;

        var visible = initial;

        if (animation !== 'none' && duration > 0) {
            items.forEach(function (item) {
                item.style.transition = 'opacity ' + duration + 'ms ease, transform ' + duration + 'ms ease';
            });
        }

        function fullyShown() { return visible >= items.length; }

        function updateButton() {
            if (fullyShown()) {
                button.classList.add('lm-btn-hidden');
            } else {
                button.classList.remove('lm-btn-hidden');
            }
        }

        function render(animateFrom) {
            items.forEach(function (item, i) {
                var show = i < visible;
                if (show) {
                    item.classList.remove('lm-item-hidden');
                    if (typeof animateFrom === 'number' && i >= animateFrom) {
                        animateIn(item, animation, duration);
                    } else if (animation !== 'none') {
                        item.style.opacity = '1';
                        if (animation === 'slide') { item.style.transform = 'translateY(0)'; }
                    }
                } else {
                    item.classList.add('lm-item-hidden');
                }
            });
            updateButton();
            if (typeof animateFrom === 'number') {
                var count = Math.min(visible, items.length) - animateFrom;
                if (count > 0) {
                    announce(count + ' more items shown.');
                    focusFirstNew(items, animateFrom);
                }
            }
        }

        function revealNext() {
            var from = visible;
            visible += step;
            render(from);
        }

        render();

        button.addEventListener('click', function (e) {
            e.preventDefault();
            revealNext();
        });

        if (window.TTFRLM_PRO && window.TTFRLM_PRO.attachAutoload) {
            window.TTFRLM_PRO.attachAutoload(button, revealNext, fullyShown);
        }

        button.setAttribute('data-lm-ready', '1');

        if (attr(button, 'data-lm-popup', '0') === '1') {
            bindPopup(scopeSel, attr(button, 'data-lm-popup-delegate', 'a'), items);
        }
    }

    function initPopupMarker(marker) {
        if (marker.getAttribute('data-lm-ready') === '1') { return; }
        var scopeSel  = attr(marker, 'data-lm-scope', '');
        var targetSel = attr(marker, 'data-lm-target', '');
        var items     = [];
        if (targetSel) {
            var root = scopeSel ? (safeQuery(scopeSel) || document) : document;
            items = safeQueryAll(root, targetSel);
        }
        bindPopup(scopeSel, attr(marker, 'data-lm-popup-delegate', 'a'), items);
        marker.setAttribute('data-lm-ready', '1');
    }

    function initAll(context) {
        var scope = context || document;

        toArray(scope.querySelectorAll('.js-load-more')).forEach(function (button) {
            try {
                initButton(button);
            } catch (err) {
                if (window.console) { console.error('[Load More] section init failed:', err, button); }
            }
        });

        toArray(scope.querySelectorAll('.js-rlm-popup')).forEach(function (marker) {
            try {
                initPopupMarker(marker);
            } catch (err) {
                if (window.console) { console.error('[Load More] popup init failed:', err, marker); }
            }
        });
    }

    window.TTFRLM = {
        init: initAll,
        initButton: initButton,
        attr: attr,
        safeQuery: safeQuery,
        safeQueryAll: safeQueryAll,
        announce: announce,
        focusFirstNew: focusFirstNew,
        bindPopup: bindPopup,
        animateIn: animateIn
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { initAll(); });
    } else {
        initAll();
    }
})();
