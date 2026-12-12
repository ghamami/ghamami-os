import { api } from '../api';

const nodeId = (node) => node.type === 'link' ? `link:${node.catalog_key}` : `group:${node.key}`;

export default (config = {}) => ({
    config,
    scopeType: config.scopeType || 'global',
    scopeId: config.scopeId == null ? '' : String(config.scopeId),
    roles: [],
    users: [],
    catalog: [],
    icons: [],
    tree: [],
    hasSavedLayout: false,
    scopeSearch: '',
    catalogSearch: '',
    groupLabel: '',
    groupIcon: 'users',
    selectedParent: '',
    draggingId: '',
    previewHtml: '',
    loading: true,
    saving: false,
    resetting: false,
    errorMessage: '',
    previewTimer: null,

    async init() {
        await this.load();
    },

    get scopes() {
        if (this.scopeType === 'role') {
            return this.roles.map((role) => ({
                id: String(role.id),
                name: `${role.name}${role.is_active ? '' : ' (غیرفعال)'}`,
            }));
        }
        if (this.scopeType === 'user') {
            return this.users.map((user) => ({
                id: String(user.id),
                name: `${user.name} — ${user.username} (${user.role === 'admin' ? 'مدیر' : 'کارشناس'})`,
            }));
        }
        return [];
    },

    get matchingScopes() {
        const query = this.scopeSearch.trim().toLocaleLowerCase();
        return this.scopes.filter((scope) => !query || scope.name.toLocaleLowerCase().includes(query));
    },

    get matchingCatalog() {
        const query = this.catalogSearch.trim().toLocaleLowerCase();
        return this.catalog.filter((item) => !query || item.label.toLocaleLowerCase().includes(query)
            || item.key.toLocaleLowerCase().includes(query));
    },

    scopePayload() {
        return {
            scope_type: this.scopeType,
            ...(this.scopeType !== 'global' && this.scopeId ? { scope_id: this.scopeId } : {}),
        };
    },

    async load() {
        this.loading = true;
        this.errorMessage = '';
        const response = await api('get', this.config.indexUrl, this.scopePayload(), { toast: false });
        this.loading = false;
        if (!response.ok) {
            this.errorMessage = response.message || 'بارگذاری چیدمان انجام نشد.';
            return;
        }

        const data = response.data || {};
        this.roles = data.roles || [];
        this.users = data.users || [];
        this.catalog = data.catalog || [];
        this.icons = data.icons || [];
        this.tree = data.layout || [];
        this.hasSavedLayout = !!data.has_saved_layout;

        if (this.scopeType !== 'global' && !this.scopes.some((scope) => scope.id === this.scopeId)) {
            this.scopeId = '';
            this.errorMessage = 'محدودهٔ انتخاب‌شده معتبر نیست؛ لطفاً یک مورد انتخاب کنید.';
            return;
        }
        this.requestPreview();
    },

    async chooseScope(type, id = '') {
        this.scopeType = type;
        this.scopeId = id;
        this.scopeSearch = '';
        if (type !== 'global' && !id) return;
        await this.load();
    },

    async selectScope(id) {
        this.scopeId = id;
        await this.load();
    },

    nodeKey(node) {
        return nodeId(node);
    },

    nodeHeight(node) {
        if (node.type !== 'accordion' || !node.children?.length) return 1;
        return 1 + Math.max(...node.children.map((child) => this.nodeHeight(child)));
    },

    flatten(nodes = this.tree, depth = 0, parentLabel = '') {
        const result = [];
        nodes.forEach((node, index) => {
            result.push({
                node,
                nodes,
                index,
                depth,
                parentLabel,
                id: nodeId(node),
            });
            if (node.type === 'accordion' && Array.isArray(node.children)) {
                result.push(...this.flatten(node.children, depth + 1, node.label));
            }
        });
        return result;
    },

    accordionTargets() {
        return this.flatten()
            .filter((row) => row.node.type === 'accordion' && row.depth < 2)
            .map((row) => ({ id: row.id, label: `${'　'.repeat(row.depth)}${row.node.label}` }));
    },

    findList(id, nodes = this.tree) {
        for (const node of nodes) {
            if (nodeId(node) === id) return { nodes, index: nodes.indexOf(node), node };
            if (node.type === 'accordion') {
                const found = this.findList(id, node.children || []);
                if (found) return found;
            }
        }
        return null;
    },

    addGroup() {
        const label = this.groupLabel.trim();
        if (!label) return;
        this.tree.push({
            type: 'accordion',
            key: `menu_${Date.now()}_${Math.random().toString(36).slice(2, 7)}`,
            label,
            icon: this.groupIcon,
            hidden: false,
            children: [],
        });
        this.groupLabel = '';
        this.changed();
    },

    addLink(item) {
        if (!item.available || this.flatten().some((row) => row.node.type === 'link' && row.node.catalog_key === item.key)) return;
        const link = { type: 'link', catalog_key: item.key, hidden: false };
        const destination = this.selectedParent ? this.findList(this.selectedParent)?.node : null;
        if (destination?.type === 'accordion') {
            destination.children.push(link);
        } else {
            this.tree.push(link);
        }
        this.changed();
    },

    remove(node) {
        const found = this.findList(nodeId(node));
        if (found) found.nodes.splice(found.index, 1);
        this.changed();
    },

    move(node, offset) {
        const found = this.findList(nodeId(node));
        if (!found) return;
        const destination = found.index + offset;
        if (destination < 0 || destination >= found.nodes.length) return;
        [found.nodes[found.index], found.nodes[destination]] = [found.nodes[destination], found.nodes[found.index]];
        this.changed();
    },

    moveIntoPrevious(node) {
        const row = this.flatten().find((item) => item.id === nodeId(node));
        if (!row || row.index === 0 || row.depth >= 2) return;
        const parent = row.nodes[row.index - 1];
        if (parent.type !== 'accordion' || row.depth + this.nodeHeight(node) > 2) return;
        const [moving] = row.nodes.splice(row.index, 1);
        parent.children.push(moving);
        this.changed();
    },

    moveBefore(target) {
        if (!this.draggingId || this.draggingId === nodeId(target)) return;
        const source = this.findList(this.draggingId);
        const destination = this.findList(nodeId(target));
        if (!source || !destination) return;
        const targetRow = this.flatten().find((row) => row.id === nodeId(target));
        if (!targetRow || targetRow.depth + this.nodeHeight(source.node) > 2) {
            this.draggingId = '';
            return;
        }
        const [moving] = source.nodes.splice(source.index, 1);
        const refreshedDestination = this.findList(nodeId(target));
        refreshedDestination.nodes.splice(refreshedDestination.index, 0, moving);
        this.draggingId = '';
        this.changed();
    },

    moveInto(target) {
        if (!this.draggingId || target.type !== 'accordion' || this.draggingId === nodeId(target)) return;
        const source = this.findList(this.draggingId);
        if (!source) return;
        const moving = source.node;
        const sourceRows = this.flatten();
        const targetRow = sourceRows.find((row) => row.id === nodeId(target));
        const movingRow = sourceRows.find((row) => row.id === this.draggingId);
        if (!targetRow || !movingRow || targetRow.depth >= 2
            || targetRow.depth + this.nodeHeight(moving) > 2
            || targetRow.depth >= movingRow.depth) return;
        source.nodes.splice(source.index, 1);
        this.findList(nodeId(target)).node.children.push(moving);
        this.draggingId = '';
        this.changed();
    },

    isInTree(key) {
        return this.flatten().some((row) => row.node.type === 'link' && row.node.catalog_key === key);
    },

    availability(key) {
        return this.catalog.find((item) => item.key === key);
    },

    changed() {
        this.requestPreview();
    },

    requestPreview() {
        window.clearTimeout(this.previewTimer);
        this.previewTimer = window.setTimeout(async () => {
            const response = await api('post', this.config.previewUrl, {
                ...this.scopePayload(),
                tree: this.tree,
            }, { toast: false });
            if (response.ok) this.previewHtml = response.data?.html || '';
        }, 300);
    },

    async save() {
        if (this.saving || this.loading) return;
        this.saving = true;
        const response = await api('put', this.config.updateUrl, {
            ...this.scopePayload(),
            tree: this.tree,
        });
        this.saving = false;
        if (response.ok) {
            this.hasSavedLayout = true;
            await this.load();
        }
    },

    async reset() {
        if (this.resetting || this.loading || !this.hasSavedLayout) return;
        if (!window.confirm('چیدمان این محدوده حذف شود و از محدودهٔ بالاتر/پیش‌فرض پیروی کند؟')) return;
        this.resetting = true;
        const response = await api('delete', this.config.destroyUrl, this.scopePayload());
        this.resetting = false;
        if (response.ok) await this.load();
    },
});
