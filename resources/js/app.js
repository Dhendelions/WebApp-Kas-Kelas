import './bootstrap';
import { initKasKelasTheme } from './theme';
import { initKasKelasModalManager } from './modal-manager';

initKasKelasTheme();
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initKasKelasModalManager, { once: true });
} else {
    initKasKelasModalManager();
}
