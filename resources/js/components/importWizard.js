import { api } from '../api';

/**
 * ویزارد ایمپورت: آپلود → نگاشت ستون‌ها → پیش‌نمایش → تأیید.
 * تمام پیام‌های موفق/خطا از سرور می‌آید و با toast نشان داده می‌شود.
 */
export default (config) => ({
    step: 'upload', // upload | mapping | preview | done
    busy: false,

    filename: '',
    headers: [],
    sample: [],
    totalRows: 0,
    urls: {},
    map: { phone: '', first_name: '', last_name: '', full_name: '', grade: '' },

    preview: null,
    result: null,

    get canPreview() {
        return this.map.phone !== '' && !this.busy;
    },

    async upload(event) {
        const file = event.target.files?.[0];
        if (!file) return;

        this.busy = true;
        const form = new FormData();
        form.append('file', file);

        const res = await api('post', config.uploadUrl, form);
        this.busy = false;
        event.target.value = '';

        if (!res.ok) return;

        this.filename = res.data.filename;
        this.headers = res.data.headers;
        this.sample = res.data.sample;
        this.totalRows = res.data.total_rows;
        this.urls = res.data.urls;
        this.step = 'mapping';

        // اول گزینه‌های select ساخته شوند، بعد مقدار حدس‌زده‌شده انتخاب شود
        await this.$nextTick();
        const guess = res.data.guess || {};
        for (const key of Object.keys(this.map)) {
            this.map[key] = guess[key] === null || guess[key] === undefined ? '' : String(guess[key]);
        }
    },

    payload() {
        const out = {};
        for (const [key, value] of Object.entries(this.map)) {
            out[key] = value === '' ? null : Number(value);
        }
        return out;
    },

    async runPreview() {
        if (!this.canPreview) return;
        this.busy = true;
        const res = await api('post', this.urls.preview, this.payload(), { toast: false });
        this.busy = false;

        if (!res.ok) {
            window.Alpine.store('toast').error(res.message);
            return;
        }

        this.preview = res.data;
        this.step = 'preview';
    },

    async confirm() {
        if (this.busy || !this.preview || this.preview.counts.new === 0) return;
        this.busy = true;
        const res = await api('post', this.urls.confirm, this.payload());
        this.busy = false;

        if (!res.ok) return;

        this.result = res.data;
        this.step = 'done';
    },

    reset() {
        this.step = 'upload';
        this.filename = '';
        this.headers = [];
        this.sample = [];
        this.preview = null;
        this.result = null;
        this.map = { phone: '', first_name: '', last_name: '', full_name: '', grade: '' };
    },

    columnLabel(header, index) {
        return header !== '' ? header : config.columnLabel.replace(':n', window.faDigits(index + 1));
    },
});
