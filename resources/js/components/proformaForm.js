import { api } from '../api';

export default (config) => ({
    saving: false,
    searching: false,
    errors: {},
    customerQuery: '',
    customers: [],
    selectedCustomer: config.customer || null,
    form: { ...(config.values || {}) },

    async searchCustomers() {
        this.form.customer_id = '';
        this.selectedCustomer = null;
        if ((this.customerQuery || '').trim().length < 2) {
            this.customers = [];
            return;
        }

        this.searching = true;
        const result = await api('get', config.searchUrl, { q: this.customerQuery }, { toast: false });
        this.searching = false;
        this.customers = result.ok ? (result.data?.customers || []) : [];
    },

    chooseCustomer(customer) {
        this.selectedCustomer = customer;
        this.form.customer_id = customer.id;
        this.form.customer_name = customer.name || '';
        this.form.customer_mobile = customer.mobile || '';
        this.customerQuery = '';
        this.customers = [];
    },

    clearCustomer() {
        this.selectedCustomer = null;
        this.form.customer_id = '';
    },

    async save() {
        if (this.saving) return;
        this.saving = true;
        this.errors = {};
        const method = config.method || 'post';
        const result = await api(method, config.submitUrl, this.form);
        this.saving = false;

        if (result.ok && result.data?.redirect) {
            if (config.inModal) {
                window.closeModal('proforma-workflow');
                window.dispatchEvent(new CustomEvent('proforma-list-refresh'));
                return;
            }
            window.location.assign(result.data.redirect);
            return;
        }

        if (result.ok && config.inModal) {
            window.closeModal('proforma-workflow');
            window.dispatchEvent(new CustomEvent('proforma-list-refresh'));
            return;
        }
        this.errors = result.data?.errors || {};
    },

    error(field) {
        return (this.errors[field] || [])[0] || '';
    },
});
