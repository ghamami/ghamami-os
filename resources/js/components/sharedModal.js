const FOCUSABLE = '[autofocus],button:not([disabled]),a[href],input:not([disabled]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])';

export default () => ({
    name: '',
    open: false,
    previousFocus: null,

    init() {
        this.name = this.$el.dataset.modalName;
    },

    show() {
        this.previousFocus = document.activeElement;
        this.open = true;
        this.$nextTick(() => {
            try {
                (this.$el.querySelector(FOCUSABLE) || this.$el).focus();
            } catch (error) {
                console.warn('Modal focus initialization failed.', error);
            }
        });
    },

    hide() {
        if (!this.open) return;
        this.open = false;
        this.$nextTick(() => {
            try {
                this.previousFocus?.focus?.();
            } catch (error) {
                console.warn('Modal focus restoration failed.', error);
            }
            window.dispatchEvent(new CustomEvent('modal-closed', { detail: { name: this.name } }));
        });
    },

    trap(event) {
        let nodes = [];
        try {
            nodes = [...this.$el.querySelectorAll(FOCUSABLE)].filter((element) => element.getClientRects().length > 0);
        } catch (error) {
            console.warn('Modal focus trap failed.', error);
            return;
        }

        if (!nodes.length) {
            event.preventDefault();
            try {
                this.$el.focus();
            } catch (error) {
                console.warn('Modal focus fallback failed.', error);
            }
            return;
        }

        const first = nodes[0];
        const last = nodes[nodes.length - 1];
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    },
});
