<!-- PayMe feedback UI: toast, loading overlay, confirm dialog (no third-party lib) -->
<script>
(function () {
    if (window.PayUI) return;

    const ICONS = {
        success: 'fa-circle-check',
        failure: 'fa-circle-xmark',
        warning: 'fa-triangle-exclamation',
        info: 'fa-circle-info',
        danger: 'fa-trash-can',
        confirm: 'fa-circle-question',
    };
    const el = (tag, cls, html) => {
        const n = document.createElement(tag);
        if (cls) n.className = cls;
        if (html != null) n.textContent = html;
        return n;
    };
    const icon = (name) => { const i = el('i', 'fa-light ' + name); i.setAttribute('aria-hidden', 'true'); return i; };

    // ---------- Toast ----------
    let toastHost;
    function host() {
        if (!toastHost) {
            toastHost = el('div', 'ui-toasts');
            toastHost.setAttribute('aria-live', 'polite');
            document.body.appendChild(toastHost);
        }
        return toastHost;
    }
    function toast(type, message, opts) {
        opts = opts || {};
        const t = el('div', 'ui-toast is-' + type);
        t.setAttribute('role', type === 'failure' ? 'alert' : 'status');
        const ic = el('span', 'ui-toast-icon'); ic.appendChild(icon(ICONS[type] || ICONS.info));
        const msg = el('p', 'ui-toast-msg', String(message ?? ''));
        const x = el('button', 'ui-toast-x'); x.type = 'button'; x.setAttribute('aria-label', 'Tutup'); x.appendChild(icon('fa-xmark'));
        t.append(ic, msg, x);
        host().appendChild(t);
        const list = host().children;
        while (list.length > 4) list[0].remove();
        let timer;
        const close = () => {
            clearTimeout(timer);
            t.classList.add('is-leaving');
            setTimeout(() => t.remove(), 200);
        };
        x.addEventListener('click', close);
        t.addEventListener('click', close);
        const ms = opts.timeout || (type === 'failure' ? 5000 : 3500);
        timer = setTimeout(close, ms);
        return close;
    }

    // ---------- Loading ----------
    let loadingEl;
    function loadingShow(message) {
        if (!loadingEl) {
            loadingEl = el('div', 'ui-loading');
            loadingEl.setAttribute('role', 'alert');
            loadingEl.setAttribute('aria-busy', 'true');
            const card = el('div', 'ui-loading-card');
            card.append(el('span', 'ui-spinner'), el('p', 'ui-loading-msg'));
            loadingEl.appendChild(card);
            document.body.appendChild(loadingEl);
        }
        loadingEl.querySelector('.ui-loading-msg').textContent = message || 'Memproses...';
        void loadingEl.offsetWidth;
        loadingEl.classList.add('is-on');
    }
    function loadingHide() {
        if (!loadingEl) return;
        loadingEl.classList.remove('is-on');
    }

    // ---------- Confirm ----------
    function confirmDialog(o) {
        const danger = !!o.danger;
        const prevFocus = document.activeElement;
        const back = el('div', 'ui-dlg-backdrop');
        const panel = el('div', 'ui-dlg');
        panel.setAttribute('role', 'alertdialog');
        panel.setAttribute('aria-modal', 'true');
        const tid = 'uiDlgT' + Date.now();
        panel.setAttribute('aria-labelledby', tid);

        const handle = el('div', 'modal-handle'); handle.appendChild(el('span'));
        const body = el('div', 'ui-dlg-body');
        const ic = el('div', 'ui-dlg-icon ' + (danger ? 'is-danger' : 'is-ok')); ic.appendChild(icon(o.icon || (danger ? ICONS.danger : ICONS.confirm)));
        const title = el('h3', 'ui-dlg-title', o.title); title.id = tid;
        body.append(ic, title);
        if (o.message) body.appendChild(el('p', 'ui-dlg-msg', o.message));

        const foot = el('div', 'ui-dlg-foot');
        const cancel = el('button', 'modal-btn-secondary', o.cancelText || 'Batal'); cancel.type = 'button';
        const ok = el('button', 'ui-dlg-ok ' + (danger ? 'is-danger' : 'btn-primary'), o.okText || 'Ya'); ok.type = 'button';
        foot.append(cancel, ok);
        panel.append(handle, body, foot);
        back.appendChild(panel);
        document.body.appendChild(back);
        document.body.classList.add('overflow-hidden');

        let done = false;
        const finish = (result) => {
            if (done) return; done = true;
            document.removeEventListener('keydown', onKey, true);
            back.classList.add('is-leaving');
            document.body.classList.remove('overflow-hidden');
            setTimeout(() => back.remove(), 180);
            if (prevFocus && prevFocus.focus) try { prevFocus.focus(); } catch (e) {}
            if (result && typeof o.onOk === 'function') o.onOk();
            if (!result && typeof o.onCancel === 'function') o.onCancel();
        };
        function onKey(e) {
            if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); finish(false); }
            else if (e.key === 'Tab') {
                const f = [cancel, ok];
                const i = f.indexOf(document.activeElement);
                e.preventDefault();
                f[(i + (e.shiftKey ? -1 : 1) + f.length) % f.length].focus();
            }
        }
        document.addEventListener('keydown', onKey, true);
        ok.addEventListener('click', () => finish(true));
        cancel.addEventListener('click', () => finish(false));
        back.addEventListener('click', (e) => { if (e.target === back) finish(false); });
        (danger ? cancel : ok).focus();
    }

    window.PayUI = {
        toast: { success: (m, o) => toast('success', m, o), error: (m, o) => toast('failure', m, o), warning: (m, o) => toast('warning', m, o), info: (m, o) => toast('info', m, o) },
        loading: { show: loadingShow, hide: loadingHide },
        confirm: confirmDialog,
    };

    // Legacy-compatible facade so existing call sites keep working.
    window.Notiflix = {
        Notify: {
            success: (m, _c, o) => toast('success', m, typeof _c === 'object' ? _c : o),
            failure: (m, _c, o) => toast('failure', m, typeof _c === 'object' ? _c : o),
            warning: (m, _c, o) => toast('warning', m, typeof _c === 'object' ? _c : o),
            info: (m, _c, o) => toast('info', m, typeof _c === 'object' ? _c : o),
        },
        Loading: { pulse: loadingShow, standard: loadingShow, remove: loadingHide },
        Confirm: {
            show: (title, message, okText, cancelText, onOk, onCancel, opts) => confirmDialog({
                title, message, okText, cancelText, onOk, onCancel,
                danger: !!(opts && /e11d48|dc2626|ef4444/i.test(opts.okButtonBackground || '')),
            }),
        },
    };

    window.showPageLoading = function (message) { loadingShow(message || 'Memuat ulang data terbaru...'); };
    window.hidePageLoading = loadingHide;
    window.addEventListener('pageshow', loadingHide);

    // Automatic loading overlay for standard POST transitions
    document.addEventListener('submit', function (e) {
        if (e.defaultPrevented) return;
        const form = e.target;
        if (!document.body.hasAttribute('data-shell') && form && form.method && form.method.toUpperCase() === 'POST' && !form.dataset.ajax && !form.dataset.manualLoading) {
            loadingShow('Sedang memproses...');
        }
    });
})();
</script>
