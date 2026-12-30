const STORAGE_KEY = 'kaskelas_theme';
const COOKIE_NAME = 'kaskelas_theme';
const VALID_MODES = ['dark', 'light', 'system'];

function readCookie(name) {
    const match = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)'));
    return match ? decodeURIComponent(match[1]) : null;
}

function resolveMode(mode) {
    if (mode === 'system') {
        return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches
            ? 'dark'
            : 'light';
    }
    return mode === 'light' ? 'light' : 'dark';
}

function getStoredMode() {
    const serverMode = document.documentElement.getAttribute('data-server-theme');
    if (serverMode && VALID_MODES.includes(serverMode)) {
        return serverMode;
    }

    try {
        const stored = localStorage.getItem(STORAGE_KEY);
        if (stored && VALID_MODES.includes(stored)) {
            return stored;
        }
    } catch (_) {
        // Fallback to cookie or default light theme
    }

    const fromCookie = readCookie(COOKIE_NAME);
    if (fromCookie && VALID_MODES.includes(fromCookie)) {
        return fromCookie;
    }

    return 'light';
}

function applyTheme(mode) {
    const normalized = VALID_MODES.includes(mode) ? mode : 'light';
    const resolved = resolveMode(normalized);
    const root = document.documentElement;

    root.classList.toggle('dark', resolved === 'dark');
    root.dataset.theme = resolved;
    root.dataset.themeMode = normalized;
    root.setAttribute('data-server-theme', normalized);

    const metaTheme = document.querySelector('meta[name="theme-color"]');
    if (metaTheme) {
        metaTheme.setAttribute('content', resolved === 'dark' ? '#111827' : '#F5F8F7');
    }

    window.dispatchEvent(
        new CustomEvent('kaskelas:theme-changed', {
            detail: { mode: normalized, resolved },
        })
    );

    return { mode: normalized, resolved };
}

function persistTheme(mode) {
    const normalized = VALID_MODES.includes(mode) ? mode : 'light';

    try {
        localStorage.setItem(STORAGE_KEY, normalized);
    } catch (_) {
        // Ignore storage quota errors
    }

    document.cookie = `${COOKIE_NAME}=${encodeURIComponent(normalized)}; path=/; max-age=31536000; SameSite=Lax`;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    if (csrfToken) {
        fetch('/preferences/theme', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({ theme: normalized }),
            keepalive: true,
        }).catch(() => {
            // Client preference is already persisted locally and via cookie
        });
    }
}

export function initKasKelasTheme() {
    const currentMode = getStoredMode();
    applyTheme(currentMode);

    if (window.matchMedia) {
        const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
        mediaQuery.addEventListener('change', () => {
            if (getStoredMode() === 'system') {
                applyTheme('system');
            }
        });
    }

    window.KasKelasTheme = {
        getMode: getStoredMode,
        getResolved: () => resolveMode(getStoredMode()),
        setMode(mode) {
            const state = applyTheme(mode);
            persistTheme(state.mode);
            return state;
        },
        toggle() {
            const next = resolveMode(getStoredMode()) === 'dark' ? 'light' : 'dark';
            return this.setMode(next);
        },
    };
}
