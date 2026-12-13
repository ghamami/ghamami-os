@props([
    'name',
    'title' => null,
    'maxWidth' => 'lg',   // sm | md | lg | xl | 2xl | 4xl
    'drawer' => false,    // true → روی دسکتاپ از لبه‌ی راست باز می‌شود؛ روی موبایل Bottom Sheet
])
@php
    $widths = [
        'sm' => 'sm:max-w-sm', 'md' => 'sm:max-w-md', 'lg' => 'sm:max-w-lg',
        'xl' => 'sm:max-w-xl', '2xl' => 'sm:max-w-2xl', '4xl' => 'sm:max-w-4xl',
    ];
    $width = $widths[$maxWidth] ?? $widths['lg'];
@endphp

{{--
    باز کردن: openModal('{{ $name }}', payload)  یا  $dispatch('open-modal', { name: '{{ $name }}' })
    بستن:     closeModal('{{ $name }}')  یا  $dispatch('close-modal', { name: '{{ $name }}' })
    هنگام باز شدن، رویداد modal-opened با { name, payload } روی window ارسال می‌شود.
--}}
<div
    x-data="{
        open: false,
        previousFocus: null,
        show() {
            this.previousFocus = document.activeElement;
            this.open = true;
            this.$nextTick(() => {
                try {
                    (this.$el.querySelector('[autofocus],button:not([disabled]),a[href],input:not([disabled]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])') || this.$el).focus();
                } catch (error) {
                    console.warn('Modal focus initialization failed.', error);
                }
            });
        },
        hide() {
            if (!this.open) return;
            this.open = false;
            this.$nextTick(() => {
                this.previousFocus?.focus?.();
                window.dispatchEvent(new CustomEvent('modal-closed', { detail: { name: '{{ $name }}' } }));
            });
        },
        trap(event) {
            let nodes = [];
            try {
                nodes = [...this.$el.querySelectorAll('button:not([disabled]),a[href],input:not([disabled]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])')].filter(el => el.getClientRects().length > 0);
            } catch (error) {
                console.warn('Modal focus trap failed.', error);
                return;
            }
            if (!nodes.length) { event.preventDefault(); this.$el.focus(); return; }
            const first = nodes[0], last = nodes[nodes.length - 1];
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
            else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
        }
    }"
    x-on:open-modal.window="if ($event.detail.name === '{{ $name }}') { show(); $nextTick(() => window.dispatchEvent(new CustomEvent('modal-opened', { detail: { name: '{{ $name }}', payload: $event.detail.payload } }))) }"
    x-on:close-modal.window="if (!$event.detail || $event.detail.name === '{{ $name }}') hide()"
    x-on:keydown.escape.window="if (open) window.closeModal('{{ $name }}')"
    x-on:keydown.tab="trap($event)"
    x-effect="document.body.classList.toggle('overflow-hidden', open)"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50"
    role="dialog"
    aria-modal="true"
    tabindex="-1"
    @if ($title) aria-label="{{ $title }}" @endif
>
    {{-- پس‌زمینه --}}
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="absolute inset-0 bg-gray-900/40 backdrop-blur-[2px]"
        x-on:click="window.closeModal('{{ $name }}')"
    ></div>

    <div class="pointer-events-none absolute inset-0 flex {{ $drawer ? 'items-end sm:items-stretch sm:justify-start' : 'items-end justify-center sm:items-center sm:p-4' }}">
        <div
            x-show="open"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="{{ $drawer ? 'translate-y-full sm:translate-y-0 sm:translate-x-full' : 'translate-y-full opacity-0 sm:translate-y-2 sm:scale-95' }}"
            x-transition:enter-end="translate-y-0 translate-x-0 opacity-100 sm:scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="translate-y-0 translate-x-0 opacity-100 sm:scale-100"
            x-transition:leave-end="{{ $drawer ? 'translate-y-full sm:translate-y-0 sm:translate-x-full' : 'translate-y-full opacity-0 sm:translate-y-2 sm:scale-95' }}"
            class="pointer-events-auto flex max-h-[92vh] w-full flex-col bg-white shadow-float
                   {{ $drawer ? 'rounded-t-2xl sm:max-h-none sm:h-full sm:rounded-none sm:rounded-s-2xl '.$width : 'rounded-t-2xl sm:rounded-2xl '.$width }}"
        >
            @if ($title || isset($header))
                <div class="flex items-center justify-between gap-3 border-b border-gray-100 px-5 py-4">
                    <div class="min-w-0 text-base font-semibold text-gray-900">
                        {{ $header ?? $title }}
                    </div>
                    <button type="button" x-on:click="window.closeModal('{{ $name }}')" class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-600" aria-label="{{ __('ui.actions.close') }}">
                        <x-icon name="x" class="h-5 w-5" />
                    </button>
                </div>
            @endif

            <div class="min-h-0 flex-1 overflow-y-auto p-5">
                {{ $slot }}
            </div>

            @isset($footer)
                <div class="flex items-center justify-end gap-2 border-t border-gray-100 bg-gray-50/60 px-5 py-3 sm:rounded-b-2xl">
                    {{ $footer }}
                </div>
            @endisset
        </div>
    </div>
</div>
