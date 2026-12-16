/**
 * Reusable Load More (v3)
 * --------------------------------------------------------------------------
 * Each .js-load-more button is independent and configured by data attributes.
 *
 * Reveal mode (default): items are pre-rendered and revealed in batches.
 *   data-lm-target     (required) CSS selector of items to reveal
 *   data-lm-scope                 container selector to scope the search
 *   data-lm-visible               initial count            (default 6)
 *   data-lm-step                  revealed per click        (default 6)
 *   data-lm-animation             fade | slide | none       (default fade)
 *   data-lm-duration              animation ms              (default 350)
 *   data-lm-autoload              "1" to reveal on scroll (button in viewport)
 *   data-lm-label                 button text
 *
 * AJAX mode (Posts sections with "Load via AJAX" ticked):
 *   data-lm-ajax="1"
 *   data-lm-token                 server token for this query
 *   data-lm-nonce                 security nonce
 *   data-lm-append                selector of the grid to append into
 *   data-lm-page                  next page to request (starts at 1)
 *   data-lm-has-more              "1" while more remain
 *
 * Re-init after AJAX:  window.TTFRLM.init();  /  window.TTFRLM.init(container)
 * --------------------------------------------------------------------------
 */
(function () {
    'use strict';

    function toArray(n) { return Array.prototype.slice.call(n); }
    function attr(el, name, def) { var v = el.getAttribute(name); return v === null ? def : v; }

    // Safe selector queries — a malformed selector returns empty/null instead
    // of throwing a SyntaxError that could abort initialisation of other sections.
    function safeQueryAll(root, sel) {
        try { return toArray((root || document).querySelectorAll(sel)); }
        catch (e) { if (window.console) { console.warn('[Load More] bad selector:', sel); } return []; }
    }
    function safeQuery(sel) {
        try { return document.querySelector(sel); }
        catch (e) { if (window.console) { console.warn('[Load More] bad selector:', sel); } return null; }
    }

    function ajaxUrl() {
        if (window.TTFRLM_FRONT && TTFTTFRLM_FRONT.ajax_url) { return TTFRLM_FRONT.ajax_url; }
        return window.ajaxurl || '/wp-admin/admin-ajax.php';
    }

    /* A shared, visually-hidden live region so screen readers hear "N more loaded". */
    var liveRegion = null;
    function announce(msg) {
        if (!liveRegion) {
            liveRegion = document.createElement('div');
            liveRegion.className = 'rlm-sr-only';
            liveRegion.setAttribute('aria-live', 'polite');
            liveRegion.setAttribute('role', 'status');
            document.body.appendChild(liveRegion);
        }
        // Clear then set, so identical consecutive messages are still announced.
        liveRegion.textContent = '';
        window.setTimeout(function () { liveRegion.textContent = msg; }, 50);
    }

    /* Move keyboard focus to the first newly added/revealed item. */
    function focusFirstNew(items, fromIndex) {
        var target = items[fromIndex];
        if (!target) { return; }
        if (!target.hasAttribute('tabindex')) { target.setAttribute('tabindex', '-1'); }
        try { target.focus({ preventScroll: false }); } catch (e) { target.focus(); }
    }

    /* ---------------------------------------------------------------------
     * AJAX mode: fetch the next batch from the server and append it.
     * ------------------------------------------------------------------- */
    function initAjaxButton(button) {
        var token  = attr(button, 'data-lm-token', '');
        var nonce  = attr(button, 'data-lm-nonce', '');
        var append = attr(button, 'data-lm-append', '');
        var container = append ? safeQuery(append) : null;
        if (!token || !container) { button.classList.add('lm-btn-hidden'); return; }

        var doPopup  = attr(button, 'data-lm-popup', '0') === '1';
        var delegate = attr(button, 'data-lm-popup-delegate', 'a');
        var animation = attr(button, 'data-lm-animation', 'fade');
        var duration  = parseInt(attr(button, 'data-lm-duration', '350'), 10) || 0;
        var autoload  = attr(button, 'data-lm-autoload', '0') === '1';
        var label     = attr(button, 'data-lm-label', 'Load More');
        var loading   = false;

        // Bind the lightbox to whatever is already on the page.
        if (doPopup) { bindPopup(append, delegate, safeQueryAll(container, '.rlm-post-item')); }

        if (attr(button, 'data-lm-has-more', '1') === '0') {
            button.classList.add('lm-btn-hidden');
        }

        function animateIn(item) {
            if (animation === 'none' || duration <= 0) { return; }
            item.style.transition = 'opacity ' + duration + 'ms ease, transform ' + duration + 'ms ease';
            item.style.opacity = '0';
            if (animation === 'slide') { item.style.transform = 'translateY(14px)'; }
            requestAnimationFrame(function () {
                requestAnimationFrame(function () {
                    item.style.opacity = '1';
                    if (animation === 'slide') { item.style.transform = 'translateY(0)'; }
                });
            });
        }

        function setLoading(on) {
            loading = on;
            button.setAttribute('aria-busy', on ? 'true' : 'false');
            button.classList.toggle('lm-loading', on);
            var txt = button.querySelector('.lm-btn-text');
            if (txt) { txt.textContent = on ? 'Loading…' : label; }
        }

        function fetchNext() {
            if (loading) { return; }
            if (button.classList.contains('lm-btn-hidden')) { return; }
            var page = parseInt(attr(button, 'data-lm-page', '1'), 10) || 1;
            setLoading(true);

            var body = 'action=ttfrlm_load_posts'
                + '&token=' + encodeURIComponent(token)
                + '&page=' + encodeURIComponent(page)
                + '&nonce=' + encodeURIComponent(nonce);

            fetch(ajaxUrl(), {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                body: body
            })
            .then(function (r) { return r.json().catch(function () { return null; }); })
            .then(function (res) {
                setLoading(false);
                if (!res || !res.success) {
                    // Token expired or a server error: stop asking, hide the button.
                    if (res && res.data && res.data.stop) { button.classList.add('lm-btn-hidden'); }
                    if (window.console) { console.warn('[Load More] AJAX load failed', res); }
                    return;
                }
                var html = (res.data && res.data.html) || '';
                var hasMore = !!(res.data && res.data.has_more);

                var added = [];
                if (html) {
                    var temp = document.createElement('div');
                    temp.innerHTML = html;
                    var firstNewIndex = container.querySelectorAll('.rlm-post-item').length;
                    while (temp.firstChild) {
                        var node = temp.firstChild;
                        container.appendChild(node);
                        if (node.nodeType === 1) { added.push(node); }
                    }
                    added.forEach(animateIn);

                    // Re-bind the lightbox so new images open too.
                    if (doPopup) { bindPopup(append, delegate, safeQueryAll(container, '.rlm-post-item')); }

                    // Accessibility: announce + move focus to the first new card.
                    announce(added.length + ' more items loaded.');
                    var allItems = safeQueryAll(container, '.rlm-post-item');
                    focusFirstNew(allItems, firstNewIndex);
                }

                button.setAttribute('data-lm-page', String(page + 1));
                if (!hasMore) { button.classList.add('lm-btn-hidden'); }
            })
            .catch(function (err) {
                setLoading(false);
                if (window.console) { console.error('[Load More] AJAX error', err); }
            });
        }

        button.addEventListener('click', function (e) {
            e.preventDefault();
            fetchNext();
        });

        if (autoload && 'IntersectionObserver' in window) {
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting && !button.classList.contains('lm-btn-hidden')) {
                        fetchNext();
                    }
                });
            }, { rootMargin: '120px' });
            io.observe(button);
        }

        button.setAttribute('data-lm-ready', '1');
    }

    /* ---------------------------------------------------------------------
     * Reveal mode (default): show pre-rendered items in batches via CSS.
     * ------------------------------------------------------------------- */
    function initButton(button) {
        if (button.getAttribute('data-lm-ready') === '1') { return; }

        // AJAX sections take a completely separate path.
        if (attr(button, 'data-lm-ajax', '0') === '1') { initAjaxButton(button); return; }

        var targetSel = attr(button, 'data-lm-target', '');
        if (!targetSel) { return; }

        var scopeSel = attr(button, 'data-lm-scope', '');
        var root = scopeSel ? (safeQuery(scopeSel) || document) : document;
        var items = safeQueryAll(root, targetSel);
        if (!items.length) { button.classList.add('lm-btn-hidden'); return; }

        var step      = parseInt(attr(button, 'data-lm-step', '6'), 10) || 6;
        var initial   = parseInt(attr(button, 'data-lm-visible', '6'), 10) || 6;
        var animation = attr(button, 'data-lm-animation', 'fade');
        var duration  = parseInt(attr(button, 'data-lm-duration', '350'), 10) || 0;
        var autoload  = attr(button, 'data-lm-autoload', '0') === '1';
        var label     = attr(button, 'data-lm-label', 'Load More');

        var visible = initial;

        if (animation !== 'none' && duration > 0) {
            items.forEach(function (item) {
                item.style.transition = 'opacity ' + duration + 'ms ease, transform ' + duration + 'ms ease';
            });
        }

        function animateIn(item) {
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

        function render(animateFrom) {
            items.forEach(function (item, i) {
                var show = i < visible;
                if (show) {
                    item.classList.remove('lm-item-hidden');
                    if (typeof animateFrom === 'number' && i >= animateFrom) {
                        animateIn(item);
                    } else if (animation !== 'none') {
                        item.style.opacity = '1';
                        if (animation === 'slide') { item.style.transform = 'translateY(0)'; }
                    }
                } else {
                    item.classList.add('lm-item-hidden');
                }
            });
            updateButton();
            // Accessibility: on a user-triggered reveal, announce + focus.
            if (typeof animateFrom === 'number') {
                var count = Math.min(visible, items.length) - animateFrom;
                if (count > 0) {
                    announce(count + ' more items shown.');
                    focusFirstNew(items, animateFrom);
                }
            }
        }

        function fullyShown() { return visible >= items.length; }

        function updateButton() {
            if (fullyShown()) {
                button.classList.add('lm-btn-hidden');
            } else {
                button.classList.remove('lm-btn-hidden');
            }
        }

        render();

        button.addEventListener('click', function (e) {
            e.preventDefault();
            var from = visible;
            visible += step;
            render(from);
        });

        if (autoload && 'IntersectionObserver' in window) {
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting && !fullyShown()) {
                        var from = visible;
                        visible += step;
                        render(from);
                    }
                    if (fullyShown()) { io.disconnect(); }
                });
            }, { rootMargin: '120px' });
            io.observe(button);
        }

        button.setAttribute('data-lm-ready', '1');

        /* ---- Optional built-in lightbox ---- */
        if (attr(button, 'data-lm-popup', '0') === '1') {
            bindPopup(scopeSel, attr(button, 'data-lm-popup-delegate', 'a'), items);
        }
    }

    /* Built-in accessible vanilla JS image lightbox (no external library). */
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

    /* Popup-only marker: no Load More button, just bind the lightbox. */
    function initPopupMarker(marker) {
        if (marker.getAttribute('data-lm-ready') === '1') { return; }
        var scopeSel = attr(marker, 'data-lm-scope', '');
        var targetSel = attr(marker, 'data-lm-target', '');
        var items = [];
        if (targetSel) {
            var root = scopeSel ? (safeQuery(scopeSel) || document) : document;
            items = safeQueryAll(root, targetSel);
        }
        bindPopup(scopeSel, attr(marker, 'data-lm-popup-delegate', 'a'), items);
        marker.setAttribute('data-lm-ready', '1');
    }

    function initAll(context) {
        var scope = context || document;

        // Each section is initialised independently. A failure in one section
        // must NEVER stop the others from initialising, so we isolate each call.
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

    window.TTFRLM = { init: initAll, initButton: initButton };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { initAll(); });
    } else {
        initAll();
    }
})();
