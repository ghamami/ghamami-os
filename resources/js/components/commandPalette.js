import { normalizeText } from '../digits';

/**
 * پالت جستجوی سراسری (Ctrl+K / ⌘K).
 * فاز ۱: جستجوی صفحه‌ها (سمت کلاینت).
 * فاز ۳: همین کامپوننت با یک endpoint برای جستجوی مشتری (نام/شماره) گسترش می‌یابد.
 */
export default (items = []) => ({
    open: false,
    query: '',
    index: 0,
    items,

    get results() {
        const q = normalizeText(this.query);
        if (!q) return this.items;
        return this.items.filter((i) => normalizeText(`${i.label} ${i.keywords || ''}`).includes(q));
    },

    show() {
        this.open = true;
        this.query = '';
        this.index = 0;
        this.$nextTick(() => this.$refs.input?.focus());
    },

    close() {
        this.open = false;
    },

    move(step) {
        const n = this.results.length;
        if (!n) return;
        this.index = (this.index + step + n) % n;
        this.$nextTick(() => {
            this.$refs.list?.querySelector('[data-active="true"]')?.scrollIntoView({ block: 'nearest' });
        });
    },

    go() {
        const item = this.results[this.index];
        if (item) {
            window.location.href = item.url;
        }
    },
});
