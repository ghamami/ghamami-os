import { api } from '../api';

/** فرم انتخاب چندتایی مشتری‌ها و ارسال گزارش مشکل سایت توسط کارشناس */
export default (config) => ({
    selected: [],
    siteId: config.defaultSiteId ? String(config.defaultSiteId) : '',
    description: '',
    submitting: false,
    pageIds: config.pageIds || [],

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
        this.selected = this.allSelected
            ? this.selected.filter((id) => !this.pageIds.includes(id))
            : [...new Set([...this.selected, ...this.pageIds])];
    },

    clear() {
        this.selected = [];
    },

    async submit() {
        if (this.submitting || !this.count || !this.siteId) return;
        this.submitting = true;

        const res = await api('post', config.storeUrl, {
            customer_ids: this.selected,
            target_site_id: Number(this.siteId),
            description: this.description || null,
        });

        this.submitting = false;

        if (res.ok) {
            this.selected = [];
            this.description = '';
            setTimeout(() => window.location.reload(), 900);
        }
    },
});
