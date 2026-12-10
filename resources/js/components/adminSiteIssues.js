import { api } from '../api';

/** مدیریت ارجاعات ایراد سایت و لیست سایت‌های هدف در پنل مدیر */
export default (config) => ({
    issues: config.issues || {},
    sites: config.sites || {},

    editingIssueId: null,
    issueSaving: false,
    issueForm: { status: 'open', admin_note: '' },

    siteMode: 'create',
    editingSiteId: null,
    siteSaving: false,
    siteForm: { title: '', url: '', sort_order: '', is_active: true },

    openIssue(id) {
        const item = this.issues[id] ?? this.issues[String(id)];
        if (!item) return;
        this.editingIssueId = item.id;
        this.issueForm = {
            status: item.status || 'open',
            admin_note: item.admin_note || '',
        };
        window.openModal('issue-review-modal', item);
    },

    async saveIssue() {
        if (this.issueSaving || !this.editingIssueId) return;
        this.issueSaving = true;
        const url = config.urls.updateIssue.replace('__ID__', this.editingIssueId);
        const res = await api('put', url, this.issueForm);
        this.issueSaving = false;

        if (res.ok) {
            window.closeModal('issue-review-modal');
            setTimeout(() => window.location.reload(), 600);
        }
    },

    openSiteForm(id = null) {
        if (id) {
            const s = this.sites[id] ?? this.sites[String(id)];
            if (!s) return;
            this.siteMode = 'edit';
            this.editingSiteId = s.id;
            this.siteForm = {
                title: s.title,
                url: s.url,
                sort_order: s.sort_order ?? '',
                is_active: !!s.is_active,
            };
        } else {
            this.siteMode = 'create';
            this.editingSiteId = null;
            this.siteForm = { title: '', url: '', sort_order: '', is_active: true };
        }
        window.openModal('site-form-modal', this.siteForm);
    },

    async saveSite() {
        if (this.siteSaving) return;
        this.siteSaving = true;
        const payload = {
            title: this.siteForm.title,
            url: this.siteForm.url,
            sort_order: this.siteForm.sort_order === '' ? null : Number(this.siteForm.sort_order),
            is_active: !!this.siteForm.is_active,
        };
        const res = this.siteMode === 'edit' && this.editingSiteId
            ? await api('put', config.urls.updateSite.replace('__ID__', this.editingSiteId), payload)
            : await api('post', config.urls.storeSite, payload);
        this.siteSaving = false;

        if (res.ok) {
            window.closeModal('site-form-modal');
            setTimeout(() => window.location.reload(), 600);
        }
    },
});
