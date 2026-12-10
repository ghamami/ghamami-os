import { api } from '../api';

/** دکمه‌ی «همگام‌سازی همین حالا» در صفحه‌ی ایمپورت و سینک */
export default (config) => ({
    running: false,
    result: null,

    async run() {
        if (this.running) return;
        this.running = true;
        this.result = null;

        const res = await api('post', config.url, {});

        this.running = false;

        if (res.ok) {
            this.result = res.data;
            // تاریخچه‌ی سرور-رندر را تازه کن
            setTimeout(() => window.location.reload(), 1800);
        }
    },
});
