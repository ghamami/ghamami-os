import Alpine from 'alpinejs';
import axios from 'axios';
import Collapse from '@alpinejs/collapse';
import Sort from '@alpinejs/sort';

import { faDigits, enDigits, normalizeText } from './digits';
import { api } from './api';
import toastStore from './toast';
import commandPalette from './components/commandPalette';
import importWizard from './components/importWizard';
import syncPanel from './components/syncPanel';
import callDrawer from './components/callDrawer';
import userForm from './components/userForm';
import customerSelection from './components/customerSelection';
import poolClaim from './components/poolClaim';
import distributionPanel from './components/distributionPanel';
import statusForm from './components/statusForm';
import bulkMessage from './components/bulkMessage';
import templateForm from './components/templateForm';
import settingsForm from './components/settingsForm';
import manualCustomer from './components/manualCustomer';
import siteIssueReporter from './components/siteIssueReporter';
import adminSiteIssues from './components/adminSiteIssues';
import jalaliPicker from './components/jalaliPicker';
import roleManager from './components/roleManager';
import menuBuilder from './components/menuBuilder';
import adminSurveys from './components/adminSurveys';
import agentSurvey from './components/agentSurvey';
import proformaForm from './components/proformaForm';
import proformaDetail from './components/proformaDetail';
import proformaActivity from './components/proformaActivity';
import proformaModal from './components/proformaModal';
import sharedModal from './components/sharedModal';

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
Alpine.plugin(Collapse);
Alpine.plugin(Sort);

Alpine.store('toast', toastStore);
Alpine.data('commandPalette', commandPalette);
Alpine.data('importWizard', importWizard);
Alpine.data('syncPanel', syncPanel);
Alpine.data('callDrawer', callDrawer);
Alpine.data('userForm', userForm);
Alpine.data('customerSelection', customerSelection);
Alpine.data('poolClaim', poolClaim);
Alpine.data('distributionPanel', distributionPanel);
Alpine.data('statusForm', statusForm);
Alpine.data('bulkMessage', bulkMessage);
Alpine.data('templateForm', templateForm);
Alpine.data('settingsForm', settingsForm);
Alpine.data('manualCustomer', manualCustomer);
Alpine.data('siteIssueReporter', siteIssueReporter);
Alpine.data('adminSiteIssues', adminSiteIssues);
Alpine.data('jalaliPicker', jalaliPicker);
Alpine.data('roleManager', roleManager);
Alpine.data('menuBuilder', menuBuilder);
Alpine.data('adminSurveys', adminSurveys);
Alpine.data('agentSurvey', agentSurvey);
Alpine.data('proformaForm', proformaForm);
Alpine.data('proformaDetail', proformaDetail);
Alpine.data('proformaActivity', proformaActivity);
Alpine.data('proformaModal', proformaModal);
Alpine.data('sharedModal', sharedModal);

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
