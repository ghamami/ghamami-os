import Alpine from 'alpinejs';
import { api } from '../api';

export default (config) => ({
    content: null,
    loading: false,
    get modalUrl() {
        return config.modalUrl;
    },
    boot() {
        this.$nextTick(() => {
            this.content = this.$refs.content;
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
                const create = target?.closest('[data-proforma-create]');
                const edit = target?.closest('[data-proforma-edit]');
                const link = target?.closest('[data-proforma-open]');
                if (create) {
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
        if (!payload || !this.content) return;
        this.loading = true;
        this.content.innerHTML = '<div class="py-12 text-center text-sm text-gray-400">در حال بارگذاری…</div>';
        const url = payload.kind === 'detail'
            ? this.modalUrl.replace('__ID__', encodeURIComponent(payload.id))
            : `${payload.kind === 'create' ? config.createUrl : config.editUrl.replace('__ID__', encodeURIComponent(payload.id))}?modal=1`;
        if (payload.kind !== 'detail') {
            const result = await api('get', url, {}, { toast: false });
            this.loading = false;
            this.content.innerHTML = result.ok ? (result.data?.html || '') : '<p class="py-10 text-center text-sm text-red-600">فرم بارگذاری نشد.</p>';
            Alpine.initTree(this.content);
            this.currentId = payload.id;
            return;
        }
        const result = await api('get', url, {}, { toast: false });
        this.loading = false;
        this.content.innerHTML = result.ok ? result.data.html : '<p class="py-10 text-center text-sm text-red-600">جزئیات بارگذاری نشد.</p>';
        Alpine.initTree(this.content);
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
