import { api } from '../api';

/** فرم تنظیمات سیستم در پنل مدیر */
export default (config) => ({
    saving: false,
    errors: {},
    form: { ...(config.values || {}) },

    async save() {
        if (this.saving) return;
        this.saving = true;
        this.errors = {};

        const payload = {
            claim_cap: Number(this.form.claim_cap),
            claim_batch_max: Number(this.form.claim_batch_max),
            idle_days: Number(this.form.idle_days),
            idle_notice_days: Number(this.form.idle_notice_days),
            shop_url: this.form.shop_url ?? '',
            sms_unsubscribe_suffix: this.form.sms_unsubscribe_suffix ?? '',
            messaging_batch_max: Number(this.form.messaging_batch_max),
            proformas: {
                sms_enabled: Boolean(this.form['proformas.sms_enabled']),
                sms_test_mode: Boolean(this.form['proformas.sms_test_mode']),
                sms_test_numbers: this.form['proformas.sms_test_numbers'] ?? '',
                sms_daily_cap: Number(this.form['proformas.sms_daily_cap'] ?? 0),
                public_base_url: this.form['proformas.public_base_url'] ?? '',
                reminder_enabled: Boolean(this.form['proformas.reminder_enabled']),
                reminder_after_hours: Number(this.form['proformas.reminder_after_hours'] ?? 24),
            },
        };

        const res = await api('put', config.updateUrl, payload);
        this.saving = false;

        if (res.ok && res.data?.values) {
            this.form = { ...res.data.values };
            return;
        }

        this.errors = res.data?.errors || {};
    },

    error(field) {
        return (this.errors[field] || [])[0] || '';
    },
});
