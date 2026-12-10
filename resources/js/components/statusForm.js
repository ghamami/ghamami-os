import { api } from '../api';

const blank = () => ({
    name: '',
    color: '#6366f1',
    sort_order: '',
    is_final: false,
    counts_as_success: false,
    is_default: false,
});

/** فرم ساخت/ویرایش وضعیت داخل Modal */
export default (config) => ({
    mode: 'create',
    id: null,
    saving: false,
    errors: {},
    items: config.items || {},
    form: blank(),
    palette: ['#6366f1', '#8b5cf6', '#0ea5e9', '#10b981', '#f59e0b', '#f97316', '#ef4444', '#ec4899', '#6b7280', '#14b8a6'],

    get isEdit() {
        return this.mode === 'edit';
    },

    edit(id) {
        const s = this.items[id] ?? this.items[String(id)] ?? null;
        this.onOpen({ name: 'status-form', payload: s });
        window.openModal('status-form', s);
    },

    onOpen(detail) {
        if (!detail || detail.name !== 'status-form') return;

        this.errors = {};
        const s = detail.payload;

        if (s) {
            this.mode = 'edit';
            this.id = s.id;
            this.form = {
                name: s.name,
                color: s.color,
                sort_order: s.sort_order,
                is_final: !!s.is_final,
                counts_as_success: !!s.counts_as_success,
                is_default: !!s.is_default,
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

        const payload = { ...this.form, sort_order: this.form.sort_order === '' ? null : Number(this.form.sort_order) };

        const res = this.isEdit
            ? await api('put', config.updateUrl.replace('__ID__', this.id), payload)
            : await api('post', config.storeUrl, payload);

        this.saving = false;

        if (res.ok) {
            window.closeModal('status-form');
            setTimeout(() => window.location.reload(), 700);
            return;
        }

        this.errors = res.data?.errors || {};
    },

    error(field) {
        return (this.errors[field] || [])[0] || '';
    },
});
