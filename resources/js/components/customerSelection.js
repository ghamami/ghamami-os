import { api } from '../api';

/** انتخاب چندتایی مشتری‌ها در صفحه‌ی مدیر + اختصاص/رها کردن */
export default (config) => ({
    pageIds: config.pageIds || [],
    selected: [],
    agentId: '',
    busy: false,

    get count() {
        return this.selected.length;
    },

    get allSelected() {
        return this.pageIds.length > 0 && this.pageIds.every((id) => this.selected.includes(id));
    },

    toggle(id) {
        this.selected = this.selected.includes(id)
            ? this.selected.filter((x) => x !== id)
            : [...this.selected, id];
    },

    toggleAll() {
        this.selected = this.allSelected ? [] : [...this.pageIds];
    },

    clear() {
        this.selected = [];
    },

    async assign() {
        if (this.busy || !this.count || !this.agentId) return;
        this.busy = true;
        const res = await api('post', config.assignUrl, { ids: this.selected, agent_id: Number(this.agentId) });
        this.busy = false;
        if (res.ok) setTimeout(() => window.location.reload(), 700);
    },

    async release() {
        if (this.busy || !this.count) return;
        if (!window.confirm(config.confirmRelease)) return;
        this.busy = true;
        const res = await api('post', config.releaseUrl, { ids: this.selected });
        this.busy = false;
        if (res.ok) setTimeout(() => window.location.reload(), 700);
    },
});
