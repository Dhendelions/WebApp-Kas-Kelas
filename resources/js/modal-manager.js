/**
 * KasKelas Global Modal & Popup Manager
 * Handles background scroll locking, focus trapping, and focus restoration
 * across both Alpine.js overlays and Livewire-rendered centered dialogs.
 */
export function initKasKelasModalManager() {
    if (window.__kkModalManagerInitialized) {
        return;
    }
    window.__kkModalManagerInitialized = true;

    let lastTriggerEl = null;
    let currentTopDialog = null;
    let scrollLocked = false;
    let prevHtmlOverflow = '';
    let prevBodyOverflow = '';

    const focusableSelector = [
        'a[href]',
        'button:not([disabled])',
        'input:not([disabled]):not([type="hidden"])',
        'select:not([disabled])',
        'textarea:not([disabled])',
        '[tabindex]:not([tabindex="-1"])',
    ].join(', ');

    function isVisible(el) {
        if (!el || !el.isConnected) return false;
        const style = window.getComputedStyle(el);
        return style.display !== 'none' && style.visibility !== 'hidden';
    }

    function getOpenDialogs() {
        return Array.from(document.querySelectorAll('[role="dialog"][aria-modal="true"]')).filter(isVisible);
    }

    function getFocusables(container) {
        return Array.from(container.querySelectorAll(focusableSelector)).filter((el) => {
            const style = window.getComputedStyle(el);
            return style.display !== 'none' && style.visibility !== 'hidden' && el.offsetParent !== null;
        });
    }

    function lockScroll() {
        if (scrollLocked) return;
        scrollLocked = true;
        prevHtmlOverflow = document.documentElement.style.overflow;
        prevBodyOverflow = document.body.style.overflow;
        document.documentElement.style.overflow = 'hidden';
        document.body.style.overflow = 'hidden';
        document.documentElement.classList.add('kk-modal-open');
    }

    function unlockScroll() {
        if (!scrollLocked) return;
        scrollLocked = false;
        document.documentElement.style.overflow = prevHtmlOverflow;
        document.body.style.overflow = prevBodyOverflow;
        document.documentElement.classList.remove('kk-modal-open');
    }

    function syncDialogs() {
        const dialogs = getOpenDialogs();

        if (dialogs.length === 0) {
            if (currentTopDialog) {
                currentTopDialog = null;
                unlockScroll();
                if (lastTriggerEl && lastTriggerEl.isConnected && typeof lastTriggerEl.focus === 'function') {
                    const restoreTarget = lastTriggerEl;
                    lastTriggerEl = null;
                    requestAnimationFrame(() => restoreTarget.focus({ preventScroll: true }));
                } else {
                    lastTriggerEl = null;
                }
            }
            return;
        }

        const topDialog = dialogs[dialogs.length - 1];

        if (!currentTopDialog) {
            const active = document.activeElement;
            if (active && active !== document.body && !topDialog.contains(active)) {
                lastTriggerEl = active;
            }
        }

        lockScroll();

        if (currentTopDialog !== topDialog) {
            currentTopDialog = topDialog;
            requestAnimationFrame(() => {
                if (!isVisible(topDialog)) return;
                if (topDialog.contains(document.activeElement)) return;
                const focusables = getFocusables(topDialog);
                if (focusables.length > 0) {
                    focusables[0].focus({ preventScroll: true });
                } else {
                    topDialog.setAttribute('tabindex', '-1');
                    topDialog.focus({ preventScroll: true });
                }
            });
        }
    }

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Tab' || !currentTopDialog || !isVisible(currentTopDialog)) {
            return;
        }

        const focusables = getFocusables(currentTopDialog);
        if (focusables.length === 0) {
            event.preventDefault();
            return;
        }

        const first = focusables[0];
        const last = focusables[focusables.length - 1];

        if (event.shiftKey) {
            if (document.activeElement === first || !currentTopDialog.contains(document.activeElement)) {
                event.preventDefault();
                last.focus();
            }
        } else if (document.activeElement === last || !currentTopDialog.contains(document.activeElement)) {
            event.preventDefault();
            first.focus();
        }
    }, true);

    let scheduled = false;
    function scheduleSync() {
        if (scheduled) return;
        scheduled = true;
        requestAnimationFrame(() => {
            scheduled = false;
            syncDialogs();
        });
    }

    const observer = new MutationObserver(scheduleSync);
    observer.observe(document.body, {
        childList: true,
        subtree: true,
        attributes: true,
        attributeFilter: ['style', 'class', 'hidden'],
    });

    window.addEventListener('open-modal', scheduleSync);
    window.addEventListener('close-modal', scheduleSync);
    window.addEventListener('open-sheet', scheduleSync);
    window.addEventListener('close-sheet', scheduleSync);
    window.addEventListener('kk-close-popups', scheduleSync);
    document.addEventListener('livewire:navigated', scheduleSync);

    syncDialogs();
}
