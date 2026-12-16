(function () {
    'use strict';

    function ready(fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
        } else {
            fn();
        }
    }

    ready(function () {
        /* ---- Tabs ---- */
        var tabs   = document.querySelectorAll('.rlm-tabs .nav-tab');
        var panels = document.querySelectorAll('.rlm-tab-panel');
        tabs.forEach(function (tab) {
            tab.addEventListener('click', function (e) {
                e.preventDefault();
                tabs.forEach(function (t) { t.classList.remove('nav-tab-active'); });
                tab.classList.add('nav-tab-active');
                var id = tab.getAttribute('href');
                panels.forEach(function (p) { p.style.display = ('#' + p.id === id) ? '' : 'none'; });
            });
        });

        /* ---- Field help tooltips ---- */
        var tipPop   = null;
        var tipOwner = null;

        function buildPop() {
            if (tipPop) { return tipPop; }
            tipPop = document.createElement('div');
            tipPop.className = 'rlm-pop';
            tipPop.setAttribute('role', 'dialog');
            tipPop.innerHTML = '<button type="button" class="rlm-pop-x" aria-label="Close">&times;</button><div class="rlm-pop-body"></div>';
            document.body.appendChild(tipPop);
            tipPop.querySelector('.rlm-pop-x').addEventListener('click', closeTip);
            return tipPop;
        }

        function closeTip() {
            if (tipPop) { tipPop.classList.remove('is-open'); }
            if (tipOwner) { tipOwner.setAttribute('aria-expanded', 'false'); }
            tipOwner = null;
        }

        function openTip(btn) {
            var desc = btn._rlmDesc;
            if (!desc) { return; }
            var pop = buildPop();
            pop.querySelector('.rlm-pop-body').innerHTML = desc.innerHTML;
            pop.classList.add('is-open');

            var r    = btn.getBoundingClientRect();
            var pw   = pop.offsetWidth;
            var ph   = pop.offsetHeight;
            var pad  = 8;
            var left = r.left + (r.width / 2) - (pw / 2);
            left = Math.max(pad, Math.min(left, window.innerWidth - pw - pad));

            var top = r.bottom + 6;
            if (top + ph > window.innerHeight - pad) {
                var above = r.top - ph - 6;
                top = (above > pad) ? above : Math.max(pad, window.innerHeight - ph - pad);
            }

            pop.style.left = Math.round(left) + 'px';
            pop.style.top  = Math.round(top) + 'px';
            tipOwner = btn;
            btn.setAttribute('aria-expanded', 'true');
        }

        function initTips(root) {
            var descs = (root || document).querySelectorAll('.rlm-desc');
            Array.prototype.forEach.call(descs, function (desc) {
                if (desc.getAttribute('data-rlm-tip') === '1') { return; }
                desc.setAttribute('data-rlm-tip', '1');

                var anchor = null;
                var prev   = desc.previousElementSibling;
                while (prev) {
                    if (prev.tagName === 'LABEL') { anchor = prev; break; }
                    prev = prev.previousElementSibling;
                }
                if (!anchor && desc.parentNode) {
                    anchor = desc.parentNode.querySelector('label');
                }
                if (!anchor) { return; }

                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'rlm-info';
                btn.setAttribute('aria-label', 'What is this?');
                btn.setAttribute('aria-expanded', 'false');
                btn.innerHTML = '<span class="dashicons dashicons-editor-help"></span>';
                btn._rlmDesc = desc;
                anchor.appendChild(btn);
            });
        }

        document.addEventListener('click', function (e) {
            var btn = e.target.closest('.rlm-info');
            if (btn) {
                e.preventDefault();
                e.stopPropagation();
                if (tipOwner === btn) { closeTip(); } else { closeTip(); openTip(btn); }
                return;
            }
            if (tipPop && !e.target.closest('.rlm-pop')) { closeTip(); }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { closeTip(); }
        });
        window.addEventListener('resize', closeTip);
        window.addEventListener('scroll', closeTip, true);

        initTips(document);

        /* ---- Manual select helpers ---- */
        function rlmSyncSelectManual(sel, manualInput) {
            if (!sel || !manualInput) { return; }
            if (sel.value === '__manual__') {
                manualInput.style.display = '';
                try { manualInput.focus(); } catch (err) {}
            } else {
                manualInput.value = sel.value;
                manualInput.style.display = 'none';
            }
        }

        function rlmHandleSelectManual(target) {
            var map = [
                ['rlm-cat-select', '.rlm-cat-manual'],
                ['rlm-tag-select', '.rlm-tag-manual']
            ];
            for (var i = 0; i < map.length; i++) {
                if (target.classList.contains(map[i][0])) {
                    var field = target.closest('.rlm-field');
                    rlmSyncSelectManual(target, field && field.querySelector(map[i][1]));
                    return true;
                }
            }
            return false;
        }

        /* ---- Live shortcode preview ---- */
        function rlmSyncShortcode(row) {
            if (!row) { return; }
            var idEl = row.querySelector('input.rlm-id');
            var bar  = row.querySelector('.rlm-shortcode');
            if (!idEl || !bar) { return; }

            var id  = (idEl.value || '').trim();
            var sc  = '[ttfrlm_load_more id="' + id + '"]';
            var php = "<?php if (function_exists('ttfrlm_load_more')) { ttfrlm_load_more('" + id + "'); } ?>";

            var codeEl    = bar.querySelector('.rlm-sc-text');
            var phpEl     = bar.querySelector('.rlm-sc-php');
            var copyScEl  = bar.querySelector('.rlm-copy-sc');
            var copyPhpEl = bar.querySelector('.rlm-copy-php');

            if (codeEl)    { codeEl.textContent = sc; }
            if (phpEl)     { phpEl.textContent  = php; }
            if (copyScEl)  { copyScEl.setAttribute('data-copy', sc); }
            if (copyPhpEl) { copyPhpEl.setAttribute('data-copy', php); }

            bar.classList.toggle('is-empty', id === '');
            var savedId = row.getAttribute('data-original-id') || '';
            bar.classList.toggle('is-unsaved', id !== '' && id !== savedId);
        }

        /* ---- Slug helpers ---- */
        function rlmSlugify(str) {
            str = (str == null ? '' : String(str)).toLowerCase().trim();
            str = str.replace(/\s+/g, '-');
            str = str.replace(/[^a-z0-9_\-]+/g, '');
            str = str.replace(/-{2,}/g, '-');
            str = str.replace(/^-+|-+$/g, '');
            return str;
        }

        function rlmCheckDuplicateSlug(row) {
            if (!row) { return; }
            var field = row.querySelector('.rlm-slug-field');
            var idEl  = row.querySelector('input.rlm-id');
            if (!field || !idEl) { return; }
            var warn = field.querySelector('.rlm-slug-dupe');
            var id   = (idEl.value || '').trim();
            var dupe = false;
            if (id) {
                var all = document.querySelectorAll('#rlm-instances .rlm-instance');
                Array.prototype.forEach.call(all, function (other) {
                    if (other === row) { return; }
                    var otherId = other.querySelector('input.rlm-id');
                    if (otherId && (otherId.value || '').trim() === id) { dupe = true; }
                });
            }
            if (warn) { warn.style.display = dupe ? '' : 'none'; }
            field.classList.toggle('has-dupe', dupe);
        }

        function rlmSetSlugMode(row, mode) {
            var field = row.querySelector('.rlm-slug-field');
            var idEl  = row.querySelector('input.rlm-id');
            if (!field || !idEl) { return; }
            field.setAttribute('data-slug-mode', mode);
            if (mode === 'auto') {
                idEl.setAttribute('readonly', 'readonly');
            } else {
                idEl.removeAttribute('readonly');
            }
        }

        function rlmSyncTitleBadge(row) {
            if (!row) { return; }
            var labelEl = row.querySelector('input.rlm-label') || row.querySelector('input[name$="[label]"]');
            var idEl    = row.querySelector('input.rlm-id');
            var label   = labelEl ? labelEl.value : '';
            var id      = idEl ? idEl.value : '';
            var t       = row.querySelector('.rlm-title-text');
            if (t) { t.textContent = label || id || 'New section'; }
            var badge = row.querySelector('.rlm-badge-id');
            if (badge) { badge.textContent = id; badge.style.display = id ? '' : 'none'; }
        }

        function rlmAutoSlugFromLabel(row) {
            var field = row.querySelector('.rlm-slug-field');
            if (!field || field.getAttribute('data-slug-mode') !== 'auto') { return; }
            var labelEl = row.querySelector('input.rlm-label');
            var idEl    = row.querySelector('input.rlm-id');
            if (!labelEl || !idEl) { return; }
            idEl.value = rlmSlugify(labelEl.value);
            rlmSyncShortcode(row);
            rlmCheckDuplicateSlug(row);
            rlmSyncTitleBadge(row);
        }

        document.addEventListener('input', function (e) {
            if (!e.target.classList) { return; }
            var row = e.target.closest('.rlm-instance');
            if (!row) { return; }
            if (e.target.classList.contains('rlm-label')) {
                rlmAutoSlugFromLabel(row);
            }
            if (e.target.classList.contains('rlm-id')) {
                rlmSyncShortcode(row);
                rlmCheckDuplicateSlug(row);
            }
        });

        document.addEventListener('blur', function (e) {
            if (e.target.classList && e.target.classList.contains('rlm-id')) {
                var row   = e.target.closest('.rlm-instance');
                var field = row && row.querySelector('.rlm-slug-field');
                if (field && field.getAttribute('data-slug-mode') === 'manual') {
                    e.target.value = rlmSlugify(e.target.value);
                    rlmSyncShortcode(row);
                    rlmCheckDuplicateSlug(row);
                }
            }
        }, true);

        document.addEventListener('click', function (e) {
            var editBtn = e.target.closest('.rlm-slug-edit');
            if (editBtn) {
                e.preventDefault();
                var row = editBtn.closest('.rlm-instance');
                rlmSetSlugMode(row, 'manual');
                var idEl = row.querySelector('input.rlm-id');
                if (idEl) { idEl.focus(); idEl.select(); }
                return;
            }
            var relinkBtn = e.target.closest('.rlm-slug-relink');
            if (relinkBtn) {
                e.preventDefault();
                var row2 = relinkBtn.closest('.rlm-instance');
                rlmSetSlugMode(row2, 'auto');
                rlmAutoSlugFromLabel(row2);
                return;
            }
            var copy = e.target.closest('.rlm-copy');
            if (copy) {
                var text = '';
                if (copy.dataset.copy) {
                    text = copy.dataset.copy;
                } else if (copy.dataset.copyTarget) {
                    var el = document.querySelector(copy.dataset.copyTarget);
                    if (el) { text = (el.value !== undefined) ? el.value : el.textContent; }
                }
                if (!text) { return; }
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(text).then(function () {
                        var orig = copy.textContent;
                        copy.textContent = 'Copied!';
                        setTimeout(function () { copy.textContent = orig; }, 1200);
                    });
                }
            }
        });

        function rlmSyncAllShortcodes(root) {
            var rows = (root || document).querySelectorAll('.rlm-instance');
            Array.prototype.forEach.call(rows, function (r) {
                rlmSyncShortcode(r);
                rlmCheckDuplicateSlug(r);
                var field = r.querySelector('.rlm-slug-field');
                if (field) { rlmSetSlugMode(r, field.getAttribute('data-slug-mode') || 'locked'); }
            });
        }
        rlmSyncAllShortcodes(document);

        /* ---- Add / remove / collapse instances ---- */
        var wrap   = document.getElementById('rlm-instances');
        var tplEl  = document.getElementById('rlm-template');
        var addBtn = document.getElementById('rlm-add');

        function nextIndex() {
            var rows = wrap.querySelectorAll('.rlm-instance');
            var max  = -1;
            rows.forEach(function (r) {
                var i = parseInt(r.getAttribute('data-index'), 10);
                if (!isNaN(i) && i > max) { max = i; }
            });
            return max + 1;
        }

        function applySectionHooks(node) {
            if (window.TTFRLM_PRO_ADMIN && window.TTFRLM_PRO_ADMIN.onRowInit) {
                window.TTFRLM_PRO_ADMIN.onRowInit(node);
            }
        }

        if (wrap) {
            wrap.querySelectorAll('.rlm-instance').forEach(applySectionHooks);
        }

        if (addBtn && tplEl && wrap) {
            addBtn.addEventListener('click', function () {
                var html = tplEl.innerHTML.replace(/__INDEX__/g, nextIndex());
                var temp = document.createElement('div');
                temp.innerHTML = html.trim();
                var node = temp.firstChild;
                wrap.appendChild(node);
                initTips(node);
                applySectionHooks(node);
                var newField = node.querySelector('.rlm-slug-field');
                rlmSetSlugMode(node, newField ? (newField.getAttribute('data-slug-mode') || 'auto') : 'auto');
                rlmSyncShortcode(node);
                rlmCheckDuplicateSlug(node);
                node.scrollIntoView({ behavior: 'smooth', block: 'center' });
                var newLabel = node.querySelector('input.rlm-label');
                if (newLabel) { setTimeout(function () { newLabel.focus(); }, 300); }
            });
        }

        /* ---- Per-section AJAX save ---- */
        function rlmAskRename(oldId, newId) {
            return new Promise(function (resolve) {
                var back = document.createElement('div');
                back.className = 'rlm-modal-back';
                back.innerHTML =
                    '<div class="rlm-modal" role="dialog" aria-modal="true">' +
                        '<h2>You changed the ID / Slug</h2>' +
                        '<p>This section was saved as <code>' + oldId + '</code> and you have changed it to <code>' + newId + '</code>. What would you like to do?</p>' +
                        '<div class="rlm-modal-opts">' +
                            '<button type="button" class="button button-primary" data-mode="rename">' +
                                'Rename this section' +
                                '<small>Keeps one section. Any shortcode using <code>' + oldId + '</code> must be updated to <code>' + newId + '</code>.</small>' +
                            '</button>' +
                            '<button type="button" class="button" data-mode="duplicate">' +
                                'Create a new section' +
                                '<small>Leaves <code>' + oldId + '</code> untouched and saves these settings as <code>' + newId + '</code>.</small>' +
                            '</button>' +
                        '</div>' +
                        '<button type="button" class="button-link rlm-modal-cancel">Cancel</button>' +
                    '</div>';
                document.body.appendChild(back);

                function done(val) {
                    if (back.parentNode) { back.parentNode.removeChild(back); }
                    document.removeEventListener('keydown', onKey);
                    resolve(val);
                }
                function onKey(e) { if (e.key === 'Escape') { done(null); } }
                back.addEventListener('click', function (e) {
                    var choice = e.target.closest('[data-mode]');
                    if (choice) { done(choice.getAttribute('data-mode')); return; }
                    if (e.target.closest('.rlm-modal-cancel') || e.target === back) { done(null); }
                });
                document.addEventListener('keydown', onKey);
            });
        }

        function rlmDoSave(row, btn, setStatus, originalId, mode) {
            var ajaxUrl   = (window.TTFRLM_ADMIN && TTFRLM_ADMIN.ajax_url) ? TTFRLM_ADMIN.ajax_url : (window.ajaxurl || '/wp-admin/admin-ajax.php');
            var ajaxNonce = (window.TTFRLM_ADMIN && TTFRLM_ADMIN.nonce) ? TTFRLM_ADMIN.nonce : '';

            var data = new FormData();
            data.append('action', 'ttfrlm_save_section');
            data.append('nonce', ajaxNonce);
            if (originalId) { data.append('original_id', originalId); }
            if (mode) { data.append('mode', mode); }

            row.querySelectorAll('input, select, textarea').forEach(function (el) {
                if (!el.name) { return; }
                var m = el.name.match(/\[([^\]]+)\]\s*$/);
                if (!m) { return; }
                var key = m[1];
                if (el.type === 'checkbox') {
                    if (el.checked) { data.append('section[' + key + ']', el.value || '1'); }
                } else {
                    data.append('section[' + key + ']', el.value);
                }
            });

            if (btn) { btn.disabled = true; btn.textContent = 'Saving…'; }
            setStatus('Saving…', '');

            fetch(ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data })
                .then(function (r) { return r.text(); })
                .then(function (text) {
                    if (btn) { btn.disabled = false; }
                    var res;
                    try { res = JSON.parse(text); }
                    catch (err) {
                        setStatus('Server error (see console).', 'is-error');
                        if (btn) { btn.textContent = 'Save Changes'; }
                        return;
                    }
                    if (res && res.success) {
                        row.setAttribute('data-dirty', '0');
                        if (res.data && res.data.reload) {
                            setStatus('✓ Created — reloading…', 'is-ok');
                            if (btn) { btn.textContent = '✓ Created'; }
                            setTimeout(function () { window.location.reload(); }, 700);
                            return;
                        }
                        if (res.data && res.data.id) {
                            row.setAttribute('data-original-id', res.data.id);
                            var savedIdEl = row.querySelector('input.rlm-id');
                            if (savedIdEl) { savedIdEl.value = res.data.id; }
                        }
                        rlmSetSlugMode(row, 'locked');
                        rlmSyncShortcode(row);
                        rlmCheckDuplicateSlug(row);
                        rlmSyncTitleBadge(row);

                        var okMsg = (res.data && res.data.renamed) ? '✓ Renamed' : '✓ Saved';
                        setStatus(okMsg, 'is-ok');
                        if (btn) { btn.textContent = okMsg; }
                        setTimeout(function () {
                            setStatus('', '');
                            if (btn) { btn.textContent = 'Save Changes'; }
                        }, 2500);
                    } else {
                        setStatus((res && res.data && res.data.message) ? res.data.message : 'Save failed.', 'is-error');
                        if (btn) { btn.textContent = 'Save Changes'; }
                    }
                })
                .catch(function () {
                    if (btn) { btn.disabled = false; btn.textContent = 'Save Changes'; }
                    setStatus('Network error.', 'is-error');
                });
        }

        function rlmSaveSection(row, btn) {
            var status = row.querySelector('.rlm-save-status');
            function setStatus(msg, cls) {
                if (status) {
                    status.textContent = msg;
                    status.className   = 'rlm-save-status' + (cls ? ' ' + cls : '');
                }
            }

            var idInput = row.querySelector('input.rlm-id');
            if (idInput && idInput.value.trim() === '') {
                setStatus('Add a Label first — the slug is generated from it.', 'is-error');
                var lbl = row.querySelector('input.rlm-label');
                if (lbl) { lbl.focus(); }
                return;
            }

            rlmCheckDuplicateSlug(row);
            var slugField = row.querySelector('.rlm-slug-field');
            if (slugField && slugField.classList.contains('has-dupe')) {
                setStatus('That slug is already used by another section. Choose a different one.', 'is-error');
                return;
            }

            var originalId = row.getAttribute('data-original-id') || '';
            var currentId  = idInput ? idInput.value.trim() : '';
            if (originalId && currentId && originalId !== currentId) {
                if (btn === null) {
                    setStatus('ID changed — save this section on its own.', 'is-error');
                    return;
                }
                rlmAskRename(originalId, currentId).then(function (mode) {
                    if (!mode) {
                        setStatus('Save cancelled.', '');
                        setTimeout(function () { setStatus('', ''); }, 2000);
                        return;
                    }
                    rlmDoSave(row, btn, setStatus, originalId, mode);
                });
                return;
            }
            rlmDoSave(row, btn, setStatus, originalId, '');
        }

        document.addEventListener('click', function (e) {
            var saveBtn = e.target.closest('.rlm-save-section');
            if (saveBtn) {
                e.preventDefault();
                var srow2 = saveBtn.closest('.rlm-instance');
                if (srow2) { rlmSaveSection(srow2, saveBtn); }
            }
        });

        if (wrap) {
            wrap.addEventListener('click', function (e) {
                if (e.target.closest('.rlm-remove')) {
                    var row   = e.target.closest('.rlm-instance');
                    if (!row) { return; }
                    var idEl  = row.querySelector('input.rlm-id');
                    var secId = idEl ? idEl.value.trim() : '';
                    var label = secId || 'this section';
                    if (!confirm('Remove "' + label + '"? This cannot be undone.')) { return; }
                    if (!secId) { row.remove(); return; }

                    var delUrl   = (window.TTFRLM_ADMIN && TTFRLM_ADMIN.ajax_url) ? TTFRLM_ADMIN.ajax_url : (window.ajaxurl || '/wp-admin/admin-ajax.php');
                    var delNonce = (window.TTFRLM_ADMIN && TTFRLM_ADMIN.nonce) ? TTFRLM_ADMIN.nonce : '';
                    var delData  = new FormData();
                    delData.append('action', 'ttfrlm_delete_section');
                    delData.append('nonce', delNonce);
                    delData.append('id', secId);

                    var rmBtn = e.target.closest('.rlm-remove');
                    rmBtn.disabled = true;

                    fetch(delUrl, { method: 'POST', credentials: 'same-origin', body: delData })
                        .then(function (r) { return r.json(); })
                        .then(function (res) {
                            if (res && res.success) { row.remove(); }
                            else {
                                rmBtn.disabled = false;
                                alert('Could not delete: ' + ((res && res.data && res.data.message) || 'unknown error'));
                            }
                        })
                        .catch(function (err) {
                            rmBtn.disabled = false;
                            alert('Could not delete: ' + err);
                        });
                    return;
                }

                var head = e.target.closest('.js-rlm-collapse');
                if (head) {
                    var thisRow = head.closest('.rlm-instance');
                    var isOpen  = !thisRow.classList.contains('is-collapsed');
                    if (isOpen) {
                        if (thisRow.getAttribute('data-dirty') === '1' && !confirm('You have unsaved changes in this section. Close without saving?')) {
                            return;
                        }
                        thisRow.classList.add('is-collapsed');
                    } else {
                        wrap.querySelectorAll('.rlm-instance').forEach(function (r) {
                            if (r !== thisRow) { r.classList.add('is-collapsed'); }
                        });
                        thisRow.classList.remove('is-collapsed');
                    }
                }
            });

            function markDirty(e) {
                var row = e.target.closest('.rlm-instance');
                if (row) { row.setAttribute('data-dirty', '1'); }
            }
            wrap.addEventListener('input', markDirty);
            wrap.addEventListener('change', markDirty);

            wrap.addEventListener('input', function (e) {
                var row = e.target.closest('.rlm-instance');
                if (!row) { return; }
                if (e.target.matches('input.rlm-label, input[name$="[label]"], input.rlm-id')) {
                    rlmSyncTitleBadge(row);
                }
            });

            wrap.addEventListener('change', function (e) {
                if (e.target.classList.contains('rlm-popup-toggle')) {
                    var row = e.target.closest('.rlm-instance');
                    var f   = row && row.querySelector('.rlm-popup-delegate');
                    var h   = row && row.querySelector('.rlm-popup-hint');
                    if (f) { f.style.display = e.target.checked ? '' : 'none'; }
                    if (h) { h.style.display = e.target.checked ? 'none' : ''; }
                }
                if (e.target.classList.contains('rlm-source-toggle')) {
                    var row2   = e.target.closest('.rlm-instance');
                    var posts  = row2 && row2.querySelector('.rlm-posts-fieldset');
                    if (posts) { posts.style.display = e.target.checked ? '' : 'none'; }
                    var bPosts = row2 && row2.querySelector('.rlm-mode-posts');
                    var bSel   = row2 && row2.querySelector('.rlm-mode-selector');
                    if (bPosts) { bPosts.style.display = e.target.checked ? '' : 'none'; }
                    if (bSel)   { bSel.style.display   = e.target.checked ? 'none' : ''; }
                }
                rlmHandleSelectManual(e.target);
                if (window.TTFRLM_PRO_ADMIN && window.TTFRLM_PRO_ADMIN.onFieldChange) {
                    window.TTFRLM_PRO_ADMIN.onFieldChange(e.target, e.target.closest('.rlm-instance'));
                }
            });
        }

        var saveAllBtn = document.getElementById('rlm-save-all');
        if (saveAllBtn) {
            saveAllBtn.addEventListener('click', function () {
                var rows = wrap ? wrap.querySelectorAll('.rlm-instance') : [];
                if (!rows.length) { return; }
                saveAllBtn.disabled = true;
                var orig = saveAllBtn.textContent;
                saveAllBtn.textContent = 'Saving all…';
                rows.forEach(function (r) { rlmSaveSection(r, null); });
                setTimeout(function () {
                    saveAllBtn.disabled = false;
                    saveAllBtn.textContent = orig;
                }, 1500);
            });
        }

        window.addEventListener('beforeunload', function (e) {
            var dirty = document.querySelector('.rlm-instance[data-dirty="1"]');
            if (dirty) {
                e.preventDefault();
                e.returnValue = '';
            }
        });

        window.TTFRLM_ADMIN_API = {
            initTips: initTips,
            nextIndex: nextIndex,
            setSlugMode: rlmSetSlugMode,
            autoSlugFromLabel: rlmAutoSlugFromLabel,
            syncShortcode: rlmSyncShortcode,
            checkDuplicateSlug: rlmCheckDuplicateSlug,
            syncTitleBadge: rlmSyncTitleBadge,
            syncSelectManual: rlmSyncSelectManual,
            applySectionHooks: applySectionHooks
        };
    });
})();
