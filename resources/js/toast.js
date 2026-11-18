let counter = 0;

/** Alpine.store('toast') — نمایش پیام موفق/ناموفق/اطلاع */
export default {
    items: [],

    push(type, message, timeout = 4500) {
        if (!message) return;
        const id = ++counter;
        this.items.push({ id, type, message });
        if (timeout > 0) {
            setTimeout(() => this.remove(id), timeout);
        }
    },

    success(message) { this.push('success', message); },
    error(message) { this.push('error', message, 6500); },
    info(message) { this.push('info', message); },

    remove(id) {
        this.items = this.items.filter((t) => t.id !== id);
    },
};
