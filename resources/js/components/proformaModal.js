import Alpine from 'alpinejs';
import { api } from '../api';

export default (config) => ({
    content: null,
    loading: false,
    error: null,
    currentPayload: null,
    requestId: 0,
    get modalUrl() {
        return config.modalUrl;
    },
    boot() {
        this.$nextTick(() => {
            window.addEventListener('modal-opened', (event) => {
                if (event.detail?.name === 'proforma-workflow') this.load(event.detail.payload);
            });
            window.addEventListener('modal-closed', (event) => {
                if (event.detail?.name !== 'proforma-workflow') return;
                const url = new URL(window.location.href);
                if (!url.searchParams.has('open')) return;
                if (history.state?.proformaModal) history.back();
                else {
                    url.searchParams.delete('open');
                    history.replaceState(history.state, '', url);
                }
            });
            window.addEventListener('popstate', () => {
                const id = new URL(window.location.href).searchParams.get('open');
                if (id) this.openDetail(id, false);
                else window.closeModal('proforma-workflow');
            });
            document.addEventListener('click', (event) => {
                const target = event.target instanceof Element ? event.target : null;
                const retry = target?.closest('[data-proforma-modal-retry]');
                const create = target?.closest('[data-proforma-create]');
                const edit = target?.closest('[data-proforma-edit]');
                const link = target?.closest('[data-proforma-open]');
                if (retry) {
                    event.preventDefault();
                    this.load(this.currentPayload);
                } else if (create) {
                    event.preventDefault();
                    this.openForm('create', null);
                } else if (edit) {
                    event.preventDefault();
                    this.openForm('edit', edit.dataset.proformaEdit);
                } else if (link) {
                    event.preventDefault();
                    this.openDetail(link.dataset.proformaOpen);
                }
            });
            const id = new URL(window.location.href).searchParams.get('open');
            if (id) this.openDetail(id, false);
        });
    },
    openDetail(id, push = true) {
        if (push) {
            const url = new URL(window.location.href);
            url.searchParams.set('open', id);
            history.pushState({ proformaModal: true }, '', url);
        }
        window.openModal('proforma-workflow', { kind: 'detail', id });
    },
    openForm(kind, id) {
        window.openModal('proforma-workflow', { kind, id });
    },
    async load(payload) {
        if (!payload) return;
        this.content = document.getElementById('proforma-modal-content');
        this.currentPayload = payload;
        if (!this.content) {
            console.error('Proforma modal content container was not found.', { payload });
            return;
        }

        this.loading = true;
        this.error = null;
        const requestId = (this.requestId || 0) + 1;
        this.requestId = requestId;
        this.content.innerHTML = `
            <div class="animate-pulse space-y-4 py-4" role="status" aria-label="در حال بارگذاری">
                <span class="sr-only">در حال بارگذاری…</span>
                <div class="h-24 rounded-xl bg-slate-100"></div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="h-12 rounded-xl bg-slate-100"></div>
                    <div class="h-12 rounded-xl bg-slate-100"></div>
                </div>
                <div class="h-28 rounded-xl bg-slate-100"></div>
            </div>`;
        const url = payload.kind === 'detail'
            ? this.modalUrl.replace('__ID__', encodeURIComponent(payload.id))
            : `${payload.kind === 'create' ? config.createUrl : config.editUrl.replace('__ID__', encodeURIComponent(payload.id))}?modal=1`;

        try {
            const result = await api('get', url, {}, { toast: false });
            if (requestId !== this.requestId) return;
            const html = result.data?.html;
            if (!result.ok || typeof html !== 'string' || html.trim() === '') {
                throw new Error(result.message || 'پاسخ سرور محتوای modal را نداشت.');
            }

            this.content.innerHTML = html;
            Alpine.initTree(this.content);
            this.currentId = payload.id;
            this.error = null;
        } catch (error) {
            if (requestId !== this.requestId) return;
            console.error('Failed to load proforma modal content.', {
                url,
                payload,
                error: error instanceof Error ? error.message : String(error),
            });
            this.error = 'بارگذاری اطلاعات انجام نشد. اتصال را بررسی کنید و دوباره تلاش کنید.';
            this.content.innerHTML = `
                <div class="rounded-xl border border-red-200 bg-red-50 p-5 text-center" role="alert">
                    <p class="text-sm text-red-800">${this.error}</p>
                    <button type="button" data-proforma-modal-retry
                        class="mt-3 rounded-lg bg-red-700 px-4 py-2 text-sm font-medium text-white hover:bg-red-800">
                        تلاش مجدد
                    </button>
                </div>`;
        } finally {
            if (requestId === this.requestId) this.loading = false;
        }
    },
    refreshDetail(id) {
        this.load({ kind: 'detail', id });
    },
    async refreshList() {
        const response = await fetch(window.location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        if (!response.ok) return;
        const html = await response.text();
        const nextPage = new DOMParser().parseFromString(html, 'text/html');
        for (const selector of ['#proforma-stats', '#proforma-action-list', '.overflow-x-auto']) {
            const current = document.querySelector(selector);
            const replacement = nextPage.querySelector(selector);
            if (current && replacement) current.replaceWith(replacement);
        }
    },
});
