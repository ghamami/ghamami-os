import { api } from '../api';

/** فرم توزیع خودکار: پیش‌نمایش، بعد اجرا */
export default (config) => ({
    agentIds: [],
    grades: [],
    limit: '',
    method: 'equal',
    preview: null,
    busy: false,

    init() {
        // با تغییر هر ورودی، پیش‌نمایش قبلی دیگر معتبر نیست
        ['agentIds', 'grades', 'limit', 'method'].forEach((key) => {
            this.$watch(key, () => { this.preview = null; });
        });
    },

    get allSelected() {
        return config.agentCount > 0 && this.agentIds.length === config.agentCount;
    },

    toggleAgent(id) {
        this.agentIds = this.agentIds.includes(id)
            ? this.agentIds.filter((x) => x !== id)
            : [...this.agentIds, id];
    },

    toggleAllAgents() {
        this.agentIds = this.allSelected ? [] : [...config.allAgentIds];
    },

    toggleGrade(value) {
        this.grades = this.grades.includes(value)
            ? this.grades.filter((x) => x !== value)
            : [...this.grades, value];
    },

    payload() {
        return {
            agent_ids: this.agentIds,
            limit: this.limit === '' || this.limit === null ? null : Number(this.limit),
            grades: this.grades,
            method: this.method,
        };
    },

    async runPreview() {
        if (this.busy || !this.agentIds.length) return;
        this.busy = true;
        const res = await api('post', config.previewUrl, this.payload(), { toast: false });
        this.busy = false;

        if (!res.ok) {
            window.Alpine.store('toast').error(res.message);
            return;
        }

        this.preview = res.data;
    },

    async run() {
        if (this.busy || !this.preview || this.preview.total === 0) return;
        if (!window.confirm(config.confirmMessage)) return;

        this.busy = true;
        const res = await api('post', config.runUrl, this.payload());
        this.busy = false;

        if (res.ok) setTimeout(() => window.location.reload(), 1000);
    },
});
