import { api } from '../api';

/** انتخاب و برداشت مشتری از استخر */
export default (config) => ({
    selected: [],
    busy: false,
    remaining: config.remaining,
    pageIds: config.pageIds || [],

    /** سقف انتخاب: کمتر از ظرفیت باقی‌مانده و سقف هر بار برداشت */
    get limit() {
        return Math.max(0, Math.min(this.remaining, config.batchMax));
    },

    get count() {
        return this.selected.length;
    },

    isSelected(id) {
        return this.selected.includes(id);
    },

    toggle(id) {
        if (this.isSelected(id)) {
            this.selected = this.selected.filter((x) => x !== id);
        } else if (this.selected.length < this.limit) {
            this.selected = [...this.selected, id];
        } else {
            window.Alpine.store('toast').info(config.limitMessage.replace(':n', window.faDigits(this.limit)));
        }
    },

    clear() {
        this.selected = [];
    },

    async claim(ids) {
        if (this.busy || !ids.length || this.limit === 0) return;
        this.busy = true;
        const res = await api('post', config.claimUrl, { ids });
        this.busy = false;

        // موفق یا ناموفق، وضعیت استخر عوض شده؛ صفحه را تازه کن
        setTimeout(() => window.location.reload(), res.ok ? 900 : 1600);
    },
});
