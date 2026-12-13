import { api } from '../api';

export default (config) => ({
    url: config.url,
    filters: { ...config.filters },
    items: [],
    todayCount: '۰',
    next: null,
    hasMore: false,
    loading: false,
    get grouped() {
        return this.items.reduce((groups, item) => {
            (groups[item.day] ||= []).push(item);
            return groups;
        }, {});
    },
    async load(append = false) {
        if (this.loading) return;
        this.loading = true;
        const params = { ...this.filters };
        if (append && this.next) params.before = this.next;
        const result = await api('get', this.url, params, { toast: false });
        this.loading = false;
        if (!result.ok) return;
        const data = result.data || {};
        this.items = append ? [...this.items, ...(data.items || [])] : (data.items || []);
        this.todayCount = window.faDigits(data.today_count || 0);
        this.next = data.next;
        this.hasMore = Boolean(data.has_more);
    },
    refresh() {
        this.items = [];
        this.next = null;
        this.load();
    },
    loadMore() {
        this.load(true);
    },
});
