import { api } from '../api';

export default (config) => ({
    url: config.url,
    filters: { ...config.filters },
    query: config.filters.q || '',
    items: [],
    todayCount: '۰',
    next: null,
    hasMore: false,
    loading: false,
    requestId: 0,
    get grouped() {
        return this.items.reduce((groups, item) => {
            (groups[item.day] ||= []).push(item);
            return groups;
        }, {});
    },
    async load(append = false) {
        if (append && this.loading) return;
        const requestId = ++this.requestId;
        this.loading = true;
        const params = { ...this.filters, q: this.query.trim() };
        if (append && this.next) params.before = this.next;
        const result = await api('get', this.url, params, { toast: false });
        if (requestId !== this.requestId) return;
        this.loading = false;
        if (!result.ok) return;
        const data = result.data || {};
        this.items = append ? [...this.items, ...(data.items || [])] : (data.items || []);
        this.todayCount = window.faDigits(data.today_count || 0);
        this.next = data.next;
        this.hasMore = Boolean(data.has_more);
    },
    refresh() {
        this.requestId++;
        this.loading = false;
        this.items = [];
        this.next = null;
        this.filters.q = this.query.trim();
        const url = new URL(window.location.href);
        for (const key of ['event', 'actor', 'range', 'q']) {
            const value = key === 'q' ? this.query.trim() : this.filters[key];
            if (value) url.searchParams.set(key, value);
            else url.searchParams.delete(key);
        }
        url.searchParams.delete('before');
        history.replaceState(history.state, '', url);
        this.load();
    },
    loadMore() {
        this.load(true);
    },
});
