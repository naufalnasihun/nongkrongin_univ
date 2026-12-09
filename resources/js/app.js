import { initDarkMode, terapkanTemaCepat } from './theme';
import { initKasirPolling } from './polling';
import { initCustomerPolling } from './customer-polling';
import { initOrderChat } from './chat';
import { initScrollRestoration } from './scroll';
import { showToast } from './toast';
import { initUiEffects } from './ui';

// Terapkan tema sedini mungkin (sebelum DOMContentLoaded) agar tidak kedip.
terapkanTemaCepat();

// Ekspos util global bila diperlukan.
window.Nongkrongin = { showToast };

document.addEventListener('DOMContentLoaded', () => {
    initDarkMode();
    initScrollRestoration();
    initKasirPolling();
    initCustomerPolling();
    initOrderChat();
    initUiEffects();
});
