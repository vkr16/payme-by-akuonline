// Keyboard and focus behaviour for the class-toggled page modals.
// Views keep opening/closing them with `.hidden`; this watches that class.

const MODALS = '.modal-backdrop, #fullscreenModal';
const FOCUSABLE = 'a[href], button:not(:disabled), input:not(:disabled):not([type="hidden"]):not([type="file"]), select:not(:disabled), textarea:not(:disabled), [tabindex]:not([tabindex="-1"])';

const stack = [];
let opener = null;

const visible = (el) => el.getClientRects().length > 0;
const focusables = (modal) => [...modal.querySelectorAll(FOCUSABLE)].filter(visible);
const top = () => stack[stack.length - 1];

document.addEventListener('focusin', (e) => {
    if (!e.target.closest(MODALS) && !e.target.closest('.ui-dlg-backdrop')) opener = e.target;
});

function sync(modal) {
    const isOpen = !modal.classList.contains('hidden');
    const index = stack.findIndex((entry) => entry.modal === modal);

    if (isOpen && index === -1) {
        // Switching between two modals keeps the original opener.
        stack.push({ modal, opener });
        document.documentElement.style.overflow = 'hidden';
        if (!modal.contains(document.activeElement)) {
            (modal.querySelector('.modal-close') || focusables(modal)[0])?.focus();
        }
    } else if (!isOpen && index !== -1) {
        const [entry] = stack.splice(index, 1);
        // Wait a tick so a follow-up modal can open before focus goes back to the page.
        queueMicrotask(() => {
            if (stack.length) return;
            document.documentElement.style.overflow = '';
            if (entry.opener?.isConnected) entry.opener.focus({ preventScroll: true });
        });
    }
}

const observer = new MutationObserver((records) => records.forEach((r) => sync(r.target)));
document.querySelectorAll(MODALS).forEach((modal) => {
    observer.observe(modal, { attributes: true, attributeFilter: ['class'] });
    sync(modal);
});

document.addEventListener('keydown', (e) => {
    const current = top();
    // The confirm dialog on top handles its own keys.
    if (!current || document.querySelector('.ui-dlg-backdrop')) return;

    if (e.key === 'Escape') {
        e.preventDefault();
        e.stopPropagation();
        const close = current.modal.querySelector('.modal-close, [data-modal-close]');
        if (close) close.click();
        else current.modal.classList.add('hidden');
    } else if (e.key === 'Tab') {
        const items = focusables(current.modal);
        if (!items.length) return;
        const first = items[0];
        const last = items[items.length - 1];
        const inside = current.modal.contains(document.activeElement);
        if (e.shiftKey && (!inside || document.activeElement === first)) {
            e.preventDefault();
            last.focus();
        } else if (!e.shiftKey && (!inside || document.activeElement === last)) {
            e.preventDefault();
            first.focus();
        }
    }
}, true);
