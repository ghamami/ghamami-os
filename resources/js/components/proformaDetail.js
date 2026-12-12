import { api } from '../api';

export default (config) => ({
    saving: false,
    cancelOpen: false,
    cancelReason: '',
    form: {
        due_at: config.dueAt || '',
        note: config.note || '',
    },

    async saveSchedule() {
        await this.send('patch', config.urls.schedule, this.form);
    },

    async cancel() {
        if (!this.cancelReason.trim()) {
            window.Alpine.store('toast').error('دلیل لغو را وارد کنید.');
            return;
        }
        await this.send('post', config.urls.cancel, { reason: this.cancelReason });
    },

    async action(url) {
        await this.send('post', url, {});
    },

    async send(method, url, payload) {
        if (this.saving) return;
        this.saving = true;
        const result = await api(method, url, payload);
        this.saving = false;
        if (result.ok) {
            window.setTimeout(() => window.location.reload(), 500);
        }
    },
});
