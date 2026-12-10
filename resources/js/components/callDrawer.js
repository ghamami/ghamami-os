import { api } from '../api';

const blankForm = () => ({
    status_id: '',
    customer_note: '',
    agent_note: '',
    followup_at: '',
    wants_visit: false,
    wants_link: false,
    do_not_contact: false,
});

const toLocalInput = (d) => {
    const p = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}T${p(d.getHours())}:${p(d.getMinutes())}`;
};

const safeText = (val) => {
    if (val === null || val === undefined) return '';
    if (typeof val === 'string' || typeof val === 'number') return String(val);
    if (typeof val === 'object') {
        if (typeof val.label === 'string') return val.label;
        if (typeof val.due_label === 'string') return val.due_label;
        if (typeof val.text === 'string') return val.text;
        return '';
    }
    return '';
};

export default (config) => ({
    mode: config.mode || 'customers',
    rows: config.rows || [],
    statuses: config.statuses || [],
    _followupsBound: false,
    initFollowupsListeners() {
        if (this._followupsBound || this.mode !== 'followups') return;
        this._followupsBound = true;
        window.addEventListener('call-drawer:open', (e) => {
            const id = Number(e?.detail?.id ?? 0);
            if (id > 0) this.openCustomer(id);
        });
        window.addEventListener('call-drawer:mark-done', (e) => {
            const row = e?.detail;
            if (row && row.id) this.markDone(row);
        });
    },

    open: false,
    loading: false,
    saving: false,
    current: null,
    timeline: [],
    messages: [],
    sendingLink: false,

    customSmsText: '',
    sendingCustomSms: false,
    smsPricePerPart: Number(config.messaging?.pricePerPart ?? 0),
    smsCurrency: String(config.messaging?.currency ?? 'تومان'),
    smsSuffix: String(config.messaging?.unsubscribeSuffix ?? '').trim(),

    messagingAvailable: !!(config.messaging && config.messaging.available),
    form: blankForm(),

    customerIdOf(row) {
        return this.mode === 'followups' ? row.customer_id : row.id;
    },

    queueIds() {
        return [...new Set(this.rows.map((r) => this.customerIdOf(r)))];
    },

    get overdueRows() { return this.rows.filter((r) => r.state === 'overdue'); },
    get todayRows() { return this.rows.filter((r) => r.state === 'today'); },
    get upcomingRows() { return this.rows.filter((r) => r.state === 'upcoming'); },

    badgeStyle(color) {
        return /^#[0-9a-fA-F]{6}$/.test(color || '') ? `background-color: ${color}1a; color: ${color};` : '';
    },

    async openCustomer(id) {
        if (this.loading || this.saving) return;
        this.loading = true;

        const res = await api('get', config.urls.show.replace('__ID__', id), {}, { toast: false });
        this.loading = false;

        if (!res.ok) {
            window.Alpine.store('toast').error(safeText(res.message));
            return;
        }

        this.current = res.data.customer;
        this.timeline = res.data.timeline;
        this.messages = res.data.messages || [];
        this.customSmsText = '';
        this.form = {
            status_id: this.current.status_id ?? '',
            customer_note: '',
            agent_note: '',
            followup_at: safeText(this.current.followup_input),
            wants_visit: !!this.current.wants_visit,
            wants_link: !!this.current.wants_link,
            do_not_contact: !!this.current.do_not_contact,
        };
        this.open = true;

        await this.$nextTick();
        this.$refs.customerNote?.focus();
    },

    close() {
        this.open = false;
        this.current = null;
        this.customSmsText = '';
    },

    get hasNext() {
        if (!this.current) return false;
        const queue = this.queueIds();
        const index = queue.indexOf(this.current.id);
        return index !== -1 && index < queue.length - 1;
    },

    get selectedStatus() {
        return this.statuses.find((s) => s.id === Number(this.form.status_id)) || null;
    },

    get isFinal() {
        return !!this.selectedStatus?.is_final;
    },

    pickStatus(id) {
        this.form.status_id = id;
        if (this.isFinal) this.form.followup_at = '';
    },

    setFollowup(kind) {
        const d = new Date();
        if (kind === 'evening') {
            d.setHours(17, 0, 0, 0);
            if (d.getTime() <= Date.now() + 15 * 60 * 1000) {
                const later = new Date(Date.now() + 2 * 60 * 60 * 1000);
                later.setMinutes(0, 0, 0);
                this.form.followup_at = toLocalInput(later);
                return;
            }
        } else {
            const days = { tomorrow: 1, in3: 3, week: 7 }[kind] || 1;
            d.setDate(d.getDate() + days);
            d.setHours(10, 0, 0, 0);
        }
        this.form.followup_at = toLocalInput(d);
    },

    get followupPreview() {
        const raw = safeText(this.form.followup_at);
        if (!raw) return '';
        const d = new Date(raw);
        if (Number.isNaN(d.getTime())) return '';
        return new Intl.DateTimeFormat('fa-IR', {
            weekday: 'long', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit',
        }).format(d);
    },

    get smsStats() {
        const raw = (this.customSmsText || '').trim();
        let effective = raw;
        if (raw && this.smsSuffix && !raw.endsWith(this.smsSuffix)) {
            effective = `${raw}\n${this.smsSuffix}`;
        }
        const chars = [...effective].length;
        if (chars === 0) {
            return { chars: 0, parts: 0, cost: 0 };
        }
        const isUnicode = /[^\x20-\x7E\r\n]/.test(effective);
        const parts = isUnicode
            ? (chars <= 70 ? 1 : Math.ceil(chars / 67))
            : (chars <= 160 ? 1 : Math.ceil(chars / 153));
        return {
            chars,
            parts,
            cost: parts * (this.smsPricePerPart > 0 ? this.smsPricePerPart : 0),
        };
    },

    get formattedSmsCost() {
        if (this.smsPricePerPart > 0) {
            return `${window.faDigits(this.smsStats.cost.toLocaleString('en-US'))} ${this.smsCurrency}`;
        }
        return config.messaging?.freeOrUnset || '';
    },

    async save(andNext = false) {
        if (this.saving || !this.current) return;

        if (this.form.status_id === '' || this.form.status_id === null) {
            window.Alpine.store('toast').error(safeText(config.messages?.statusRequired));
            return;
        }

        this.saving = true;
        const id = this.current.id;

        const queue = this.queueIds();
        const nextId = queue[queue.indexOf(id) + 1] ?? null;
        const fuVal = safeText(this.form.followup_at);

        const res = await api('post', config.urls.call.replace('__ID__', id), {
            status_id: Number(this.form.status_id),
            customer_note: safeText(this.form.customer_note),
            agent_note: safeText(this.form.agent_note),
            followup_at: fuVal !== '' ? fuVal : null,
            wants_visit: !!this.form.wants_visit,
            wants_link: !!this.form.wants_link,
            do_not_contact: !!this.form.do_not_contact,
        });

        this.saving = false;
        if (!res.ok) return;

        this.applySaved(res.data.customer);

        if (andNext && nextId) {
            await this.openCustomer(nextId);
        } else {
            this.close();
        }
    },

    async sendLink() {
        if (this.sendingLink || !this.current) return;
        this.sendingLink = true;

        const res = await api('post', config.urls.message.replace('__ID__', this.current.id), {});

        this.sendingLink = false;

        if (res.data && res.data.messages) this.messages = res.data.messages;

        if (res.ok && res.data.customer) {
            this.current.wants_link = false;
            this.form.wants_link = false;
            this.patchRow(res.data.customer);
        }
    },

    async sendCustomSms() {
        if (this.sendingCustomSms || !this.current) return;
        const text = safeText(this.customSmsText).trim();
        if (!text) return;

        if (config.messages?.confirmCustomSms && !window.confirm(config.messages.confirmCustomSms)) {
            return;
        }

        this.sendingCustomSms = true;
        const res = await api('post', config.urls.customSms.replace('__ID__', this.current.id), {
            message: text,
        });
        this.sendingCustomSms = false;

        if (res.data && res.data.messages) this.messages = res.data.messages;

        if (res.ok) {
            this.customSmsText = '';
            if (res.data.customer) this.patchRow(res.data.customer);
        }
    },

    patchRow(customer) {
        if (this.mode !== 'customers') return;
        const row = this.rows.find((r) => r.id === customer.id);
        if (row) Object.assign(row, customer);
    },

    channelLabel(name) {
        return (config.messaging && config.messaging.labels && config.messaging.labels[name]) || name;
    },

    messageStatusLabel(status) {
        return (config.messaging && config.messaging.statuses && config.messaging.statuses[status]) || status;
    },

    applySaved(customer) {
        if (this.mode === 'followups') {
            this.rows = this.rows.filter((r) => r.customer_id !== customer.id);
            return;
        }

        const row = this.rows.find((r) => r.id === customer.id);
        if (row) Object.assign(row, customer);
    },

    async markDone(row) {
        const res = await api('post', config.urls.done.replace('__ID__', row.id));
        if (res.ok) this.rows = this.rows.filter((r) => r.id !== row.id);
    },

    init() {
        this.initFollowupsListeners();
    },
});
