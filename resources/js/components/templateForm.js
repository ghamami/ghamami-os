import { api } from '../api';

const blank = () => ({
    title: '',
    body: '',
    is_site_link: false,
    provider_pattern_id: '',
    provider_pattern_args: '',
});

/** فرم ساخت/ویرایش قالب پیام داخل Modal */
export default (config) => ({
    mode: 'create',
    id: null,
    saving: false,
    errors: {},
    items: config.items || {},
    form: blank(),

    get isEdit() {
        return this.mode === 'edit';
    },

    get length() {
        return [...this.form.body].length;
    },

    edit(id) {
        const t = this.items[id] ?? this.items[String(id)] ?? null;
        this.onOpen({ name: 'template-form', payload: t });
        window.openModal('template-form', t);
    },

    onOpen(detail) {
        if (!detail || detail.name !== 'template-form') return;

        this.errors = {};
        const t = detail.payload;

        if (t) {
            this.mode = 'edit';
            this.id = t.id;
            this.form = {
                title: t.title,
                body: t.body,
                is_site_link: t.purpose === 'site_link',
                provider_pattern_id: t.provider_pattern_id ?? '',
                provider_pattern_args: t.provider_pattern_args ?? '',
            };
        } else {
            this.mode = 'create';
            this.id = null;
            this.form = blank();
        }
    },

    async save() {
        if (this.saving) return;
        this.saving = true;
        this.errors = {};

        const res = this.isEdit
            ? await api('put', config.updateUrl.replace('__ID__', this.id), this.form)
            : await api('post', config.storeUrl, this.form);

        this.saving = false;

        if (res.ok) {
            window.closeModal('template-form');
            setTimeout(() => window.location.reload(), 700);
            return;
        }

        this.errors = res.data?.errors || {};
    },

    error(field) {
        return (this.errors[field] || [])[0] || '';
    },
});
