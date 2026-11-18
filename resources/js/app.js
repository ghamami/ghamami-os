import Alpine from 'alpinejs';
import axios from 'axios';

import { faDigits, enDigits, normalizeText } from './digits';
import { api } from './api';
import toastStore from './toast';
import commandPalette from './components/commandPalette';

// ── Axios ─────────────────────────────────────────────────────────
window.axios = axios;
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
axios.defaults.headers.common['Accept'] = 'application/json';

const csrf = document.head.querySelector('meta[name="csrf-token"]');
if (csrf) {
    axios.defaults.headers.common['X-CSRF-TOKEN'] = csrf.content;
}

// ── Helperهای سراسری ──────────────────────────────────────────────
window.api = api;
window.faDigits = faDigits;
window.enDigits = enDigits;
window.openModal = (name, payload = null) =>
    window.dispatchEvent(new CustomEvent('open-modal', { detail: { name, payload } }));
window.closeModal = (name) =>
    window.dispatchEvent(new CustomEvent('close-modal', { detail: { name } }));

// ── Alpine ────────────────────────────────────────────────────────
window.Alpine = Alpine;

Alpine.store('toast', toastStore);
Alpine.data('commandPalette', commandPalette);

/**
 * x-digits روی input: ارقام فارسی/عربی را هنگام تایپ به لاتین تبدیل می‌کند
 * (جستجو و ورودی هر سه نوع رقم را می‌پذیرد).
 */
Alpine.directive('digits', (el) => {
    const handler = () => {
        const start = el.selectionStart;
        const converted = enDigits(el.value);
        if (converted !== el.value) {
            el.value = converted;
            try { el.setSelectionRange(start, start); } catch (e) { /* برخی انواع input */ }
            el.dispatchEvent(new Event('input', { bubbles: true }));
        }
    };
    el.addEventListener('input', handler);
});

/** x-fa-text: نمایش ارقام فارسی برای مقدار یک عبارت */
Alpine.directive('fa-text', (el, { expression }, { evaluateLater, effect }) => {
    const evaluate = evaluateLater(expression);
    effect(() => evaluate((value) => { el.textContent = faDigits(value ?? ''); }));
});

Alpine.magic('fa', () => faDigits);

Alpine.start();

export { normalizeText };
