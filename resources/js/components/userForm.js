import { api } from '../api';

const blank = () => ({
    name: '',
    username: '',
    password: '',
    role: 'agent',
    monthly_target: 20,
    is_active: true,
});

/** فرم ساخت/ویرایش کاربر داخل Modal (رویداد modal-opened با payload کاربر یا null) */
export default (config) => ({
    mode: 'create',
    id: null,
    saving: false,
    errors: {},
    items: config.items || {},
    form: blank(),

    edit(id) {
        const u = this.items[id] ?? this.items[String(id)] ?? null;
        this.onOpen({ name: 'user-form', payload: u });
        window.openModal('user-form', u);
    },

    onOpen(detail) {
        if (!detail || detail.name !== 'user-form') return;

        this.errors = {};
        const u = detail.payload;

        if (u) {
            this.mode = 'edit';
            this.id = u.id;
            this.form = {
                name: u.name,
                username: u.username,
                password: '',
                role: u.role,
                monthly_target: u.monthly_target,
                is_active: !!u.is_active,
            };
        } else {
            this.mode = 'create';
            this.id = null;
            this.form = blank();
        }
    },

    get isEdit() {
        return this.mode === 'edit';
    },

    async save() {
        if (this.saving) return;
        this.saving = true;
        this.errors = {};

        const payload = { ...this.form };
        if (this.isEdit) delete payload.username;

        const res = this.isEdit
            ? await api('put', config.updateUrl.replace('__ID__', this.id), payload)
            : await api('post', config.storeUrl, payload);

        this.saving = false;

        if (res.ok) {
            window.closeModal('user-form');
            setTimeout(() => window.location.reload(), 700);
            return;
        }

        this.errors = res.data?.errors || {};
    },

    error(field) {
        return (this.errors[field] || [])[0] || '';
    },
});
