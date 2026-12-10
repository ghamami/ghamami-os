import { api } from '../api';

export default (rolesInput, permissionsInput, config = {}) => {
    const rolesList = Array.isArray(rolesInput) ? rolesInput : (rolesInput?.roles ?? []);
    const rolesMap = rolesList.reduce((acc, r) => {
        if (r && typeof r === 'object' && r.id != null) acc[r.id] = r;
        return acc;
    }, {});

    const permissionGroups = permissionsInput || config.permissions || {};

    return {
        roles: rolesMap,
        rolesList,
        permissionGroups,
        modalOpen: false,
        editingId: null,
        saving: false,
        assigning: false,
        form: {
            name: '',
            base_role: 'agent',
            description: '',
            permissions: [],
            is_active: true,
        },
        userAssign: {
            user_id: config.firstUserId || '',
            custom_role_id: '',
        },

        resetForm() {
            this.editingId = null;
            this.form = {
                name: '',
                base_role: 'agent',
                description: '',
                permissions: [],
                is_active: true,
            };
        },

        openCreate() {
            this.resetForm();
            this.modalOpen = true;
        },

        openEdit(role) {
            const r = (role && typeof role === 'object') ? role : (this.roles[role] ?? this.roles[String(role)]);
            if (!r) return;
            this.editingId = r.id;
            this.form = {
                name: r.name || '',
                base_role: r.base_role || 'agent',
                description: r.description || '',
                permissions: Array.isArray(r.permissions)
                    ? [...new Set(r.permissions.filter((p) => typeof p === 'string' && p.trim() !== ''))]
                    : [],
                is_active: !!r.is_active,
            };
            this.modalOpen = true;
        },

        closeModal() {
            this.modalOpen = false;
        },

        editRole(id) {
            const r = this.roles[id] ?? this.roles[String(id)];
            if (!r) return;
            this.openEdit(r);
        },

        async saveRole() {
            if (this.saving || !(this.form.name || '').trim()) return;
            this.saving = true;

            const cleanPermissions = Array.isArray(this.form.permissions)
                ? [...new Set(this.form.permissions.filter((p) => typeof p === 'string' && p.trim() !== ''))]
                : [];

            const storeUrl = config.storeUrl || (typeof window !== 'undefined' && window.__rolesStoreUrl) || '';
            const updateTemplate = config.updateUrlTemplate || (typeof window !== 'undefined' && window.__rolesUpdateUrlTemplate) || '';

            const url = this.editingId && updateTemplate
                ? updateTemplate.replace('__ID__', this.editingId)
                : storeUrl;
            const method = this.editingId ? 'put' : 'post';

            if (!url) {
                this.saving = false;
                if (window.Alpine && window.Alpine.store('toast')) {
                    window.Alpine.store('toast').push({ message: 'آدرس ذخیره تنظیم نشده است.', type: 'error' });
                }
                return;
            }

            const res = await api(method, url, {
                name: this.form.name.trim(),
                base_role: this.form.base_role,
                description: this.form.description || '',
                permissions: cleanPermissions,
                is_active: !!this.form.is_active,
            });

            this.saving = false;

            if (res.ok) {
                setTimeout(() => window.location.reload(), 600);
            }
        },

        async assignToUser() {
            if (this.assigning || !this.userAssign.user_id) return;
            this.assigning = true;
            const assignUrl = config.assignUserUrl || (typeof window !== 'undefined' && window.__rolesAssignUrl) || '';
            if (!assignUrl) {
                this.assigning = false;
                return;
            }
            const res = await api('post', assignUrl, {
                user_id: Number(this.userAssign.user_id),
                custom_role_id: this.userAssign.custom_role_id === '' ? null : Number(this.userAssign.custom_role_id),
            });
            this.assigning = false;

            if (res.ok) {
                setTimeout(() => window.location.reload(), 600);
            }
        },
    };
};