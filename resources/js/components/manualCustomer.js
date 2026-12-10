import { api } from '../api';

const blankSingle = () => ({
    phone: '',
    first_name: '',
    last_name: '',
    accounting_ref: '',
    grade_id: '',
    agent_id: '',
});

const blankBulk = () => ({
    lines: '',
    grade_id: '',
    agent_id: '',
});

/** ثبت دستی مشتری: تک‌شماره یا ورود متنی چند شماره */
export default (config) => ({
    tab: 'single', // single | bulk
    savingSingle: false,
    savingBulk: false,
    singleErrors: {},
    bulkErrors: {},
    single: blankSingle(),
    bulk: blankBulk(),
    recentAdded: [],
    bulkResult: null,

    async submitSingle() {
        if (this.savingSingle) return;
        this.savingSingle = true;
        this.singleErrors = {};

        const payload = {
            phone: this.single.phone,
            first_name: this.single.first_name || null,
            last_name: this.single.last_name || null,
            accounting_ref: this.single.accounting_ref || null,
            grade_id: this.single.grade_id === '' ? null : Number(this.single.grade_id),
            agent_id: this.single.agent_id === '' ? null : Number(this.single.agent_id),
        };

        const res = await api('post', config.singleUrl, payload);
        this.savingSingle = false;

        if (res.ok) {
            if (res.data?.customer) {
                this.recentAdded = [res.data.customer, ...this.recentAdded].slice(0, 8);
            }
            const keepGrade = this.single.grade_id;
            const keepAgent = this.single.agent_id;
            this.single = { ...blankSingle(), grade_id: keepGrade, agent_id: keepAgent };
            await this.$nextTick();
            this.$refs.singlePhone?.focus();
            return;
        }

        this.singleErrors = res.data?.errors || {};
    },

    async submitBulk() {
        if (this.savingBulk) return;
        this.savingBulk = true;
        this.bulkErrors = {};
        this.bulkResult = null;

        const payload = {
            lines: this.bulk.lines,
            grade_id: this.bulk.grade_id === '' ? null : Number(this.bulk.grade_id),
            agent_id: this.bulk.agent_id === '' ? null : Number(this.bulk.agent_id),
        };

        const res = await api('post', config.bulkUrl, payload);
        this.savingBulk = false;

        if (res.data && typeof res.data.created === 'number') {
            this.bulkResult = res.data;
        }

        if (res.ok) {
            this.bulk.lines = '';
            return;
        }

        this.bulkErrors = res.data?.errors || {};
    },

    singleError(field) {
        return (this.singleErrors[field] || [])[0] || '';
    },

    bulkError(field) {
        return (this.bulkErrors[field] || [])[0] || '';
    },
});
