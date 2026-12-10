import { api } from '../api';

/** صفحه‌ی ارسال گروهی کارشناس */
export default (config) => ({
    selected: [],
    templateId: config.templates.length ? String(config.templates[0].id) : '',
    busy: false,
    pageIds: config.pageIds || [],

    get count() {
        return this.selected.length;
    },

    get allSelected() {
        return this.pageIds.length > 0 && this.pageIds.every((id) => this.selected.includes(id));
    },

    get template() {
        return config.templates.find((t) => String(t.id) === this.templateId) || null;
    },

    /** پیش‌نمایش با نمونه‌ی نام و لینک واقعی */
    get previewText() {
        if (!this.template) return '';
        return this.template.body
            .replaceAll('{name}', 'علی احمدی')
            .replaceAll('{first_name}', 'علی')
            .replaceAll('{link}', config.shopUrl);
    },

    toggle(id) {
        if (this.selected.includes(id)) {
            this.selected = this.selected.filter((x) => x !== id);
        } else if (this.selected.length < config.batchMax) {
            this.selected = [...this.selected, id];
        } else {
            window.Alpine.store('toast').info(config.limitMessage.replace(':n', window.faDigits(config.batchMax)));
        }
    },

    toggleAll() {
        this.selected = this.allSelected
            ? this.selected.filter((id) => !this.pageIds.includes(id))
            : [...new Set([...this.selected, ...this.pageIds])].slice(0, config.batchMax);
    },

    clear() {
        this.selected = [];
    },

    async send() {
        if (this.busy || !this.count || !this.templateId) return;
        if (!window.confirm(config.confirmSend)) return;

        this.busy = true;
        const res = await api('post', config.sendUrl, { ids: this.selected, template_id: Number(this.templateId) });
        this.busy = false;

        if (res.ok) {
            this.selected = [];
            setTimeout(() => window.location.reload(), 1500);
        }
    },

    async sendLinks() {
        if (this.busy) return;
        if (!window.confirm(config.confirmLinks)) return;

        this.busy = true;
        const res = await api('post', config.linksUrl, {});
        this.busy = false;

        if (res.ok) setTimeout(() => window.location.reload(), 1500);
    },
});
