// PayMe app shell: bottom sheets, navigation progress bar, submit feedback.

const IS_SHELL = document.body.hasAttribute('data-shell');
const progress = document.getElementById('shellProgress');

function startProgress() {
    if (!progress) return;
    progress.classList.remove('is-done');
    // restart the transition
    void progress.offsetWidth;
    progress.classList.add('is-active');
}

function resetProgress() {
    if (!progress) return;
    progress.classList.remove('is-active', 'is-done');
}

// ---- Navigation progress ----
document.addEventListener('click', (e) => {
    if (!IS_SHELL || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    const a = e.target.closest('a[href]');
    if (!a || a.target === '_blank' || a.hasAttribute('download')) return;
    const url = new URL(a.href, location.href);
    if (url.origin !== location.origin || (url.pathname === location.pathname && url.search === location.search)) return;
    startProgress();
});

window.addEventListener('pageshow', resetProgress); // also covers bfcache back/forward

// ---- Submit feedback: spinner in the button instead of a blocking overlay ----
document.addEventListener('submit', (e) => {
    if (!IS_SHELL || e.defaultPrevented) return;
    const form = e.target;
    if (!(form instanceof HTMLFormElement) || form.dataset.ajax || form.dataset.manualLoading) return;
    startProgress();
    const btn = e.submitter || form.querySelector('button[type="submit"]');
    if (btn && !btn.dataset.busy) {
        btn.dataset.busy = '1';
        // Disable after the submit event has fully dispatched so the value still posts
        setTimeout(() => {
            btn.disabled = true;
            btn.classList.add('opacity-70');
            const icon = btn.querySelector('i');
            if (icon) icon.className = 'fa-light fa-spinner-third fa-spin text-xs';
        }, 0);
    }
});

window.addEventListener('pageshow', (e) => {
    if (!e.persisted) return;
    document.querySelectorAll('button[data-busy]').forEach((b) => {
        delete b.dataset.busy;
        b.disabled = false;
        b.classList.remove('opacity-70');
    });
});

// ---- Back buttons: prefer real history when it came from this app ----
document.addEventListener('click', (e) => {
    const back = e.target.closest('a[data-back]');
    if (!back || e.metaKey || e.ctrlKey) return;
    if (document.referrer && new URL(document.referrer).origin === location.origin && history.length > 1) {
        e.preventDefault();
        history.back();
    }
});

// ---- Sheets ----
function openSheet(sheet) {
    if (!sheet || sheet.open) return;
    sheet.classList.remove('is-closing');
    const panel = sheet.querySelector('.shell-sheet-panel');
    if (panel) panel.style.transform = '';
    sheet.showModal();
    document.documentElement.style.overflow = 'hidden';
}

function closeSheet(sheet) {
    if (!sheet || !sheet.open || sheet.classList.contains('is-closing')) return;
    sheet.classList.add('is-closing');
    setTimeout(() => {
        sheet.close();
        sheet.classList.remove('is-closing');
    }, 180);
}

document.addEventListener('click', (e) => {
    const opener = e.target.closest('[data-sheet-open]');
    if (opener) {
        e.preventDefault();
        openSheet(document.getElementById(opener.dataset.sheetOpen));
        return;
    }
    const closer = e.target.closest('[data-sheet-close]');
    if (closer) {
        closeSheet(closer.closest('dialog.shell-sheet'));
        return;
    }
    // Backdrop click (click lands on the dialog element itself, outside the panel)
    if (e.target.matches('dialog.shell-sheet')) closeSheet(e.target);
});

document.addEventListener('close', (e) => {
    if (e.target.matches?.('dialog.shell-sheet') && !document.querySelector('dialog.shell-sheet[open]')) {
        document.documentElement.style.overflow = '';
    }
}, true);

document.addEventListener('cancel', (e) => {
    if (e.target.matches?.('dialog.shell-sheet')) {
        e.preventDefault();
        closeSheet(e.target);
    }
}, true);

// Drag the handle down to dismiss (mobile bottom sheet)
document.addEventListener('pointerdown', (e) => {
    const handle = e.target.closest('[data-sheet-handle]');
    if (!handle) return;
    const sheet = handle.closest('dialog.shell-sheet');
    const panel = sheet.querySelector('.shell-sheet-panel');
    const startY = e.clientY;
    let dy = 0;
    panel.style.transition = 'none';
    handle.setPointerCapture(e.pointerId);

    const move = (ev) => {
        dy = Math.max(0, ev.clientY - startY);
        panel.style.transform = `translateY(${dy}px)`;
    };
    const up = () => {
        handle.removeEventListener('pointermove', move);
        handle.removeEventListener('pointerup', up);
        handle.removeEventListener('pointercancel', up);
        panel.style.transition = '';
        if (dy > 100) {
            closeSheet(sheet);
        } else {
            panel.style.transform = '';
        }
    };
    handle.addEventListener('pointermove', move);
    handle.addEventListener('pointerup', up);
    handle.addEventListener('pointercancel', up);
});

window.PayMeShell = { openSheet, closeSheet, startProgress };

// ---- Desktop sidebar collapse (persisted) ----
document.addEventListener('click', (e) => {
    if (!e.target.closest('[data-sidebar-toggle]')) return;
    const root = document.documentElement;
    const collapsed = root.dataset.sidebar === 'collapsed';
    if (collapsed) {
        delete root.dataset.sidebar;
    } else {
        root.dataset.sidebar = 'collapsed';
    }
    try { localStorage.setItem('payme_sidebar', collapsed ? 'expanded' : 'collapsed'); } catch (err) {}
});
