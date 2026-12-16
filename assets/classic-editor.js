(function () {
    document.addEventListener('click', function (e) {
        var btn = e.target.closest ? e.target.closest('.rlm-classic-insert-btn') : null;
        if (!btn) { return; }
        var wrap = btn.closest('.rlm-classic-insert');
        var sel  = wrap ? wrap.querySelector('.rlm-classic-select') : null;
        var id   = sel ? sel.value : '';
        if (!id) { alert('Pick a Load More section first.'); return; }
        var sc = '[ttfrlm_load_more id="' + id + '"]';
        if (typeof window.send_to_editor === 'function') {
            window.send_to_editor(sc);
        } else if (window.wpActiveEditor && window.tinymce) {
            var ed = window.tinymce.get(window.wpActiveEditor);
            if (ed && !ed.isHidden()) { ed.execCommand('mceInsertContent', false, sc); }
            else {
                var ta = document.getElementById(window.wpActiveEditor);
                if (ta) { ta.value += sc; }
            }
        }
    });
})();
