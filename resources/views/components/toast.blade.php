{{-- کانتینر toast؛ یک‌بار در Layout قرار می‌گیرد. استفاده: $store.toast.success('…') یا از طریق api() --}}
<div
    x-data
    class="pointer-events-none fixed inset-x-0 top-4 z-[60] flex flex-col items-center gap-2 px-4"
    aria-live="polite"
>
    <template x-for="toast in $store.toast.items" :key="toast.id">
        <div
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="-translate-y-2 opacity-0"
            x-transition:enter-end="translate-y-0 opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-2xl border bg-white p-3.5 shadow-float"
            :class="{
                'border-emerald-100': toast.type === 'success',
                'border-red-100': toast.type === 'error',
                'border-sky-100': toast.type === 'info',
            }"
            role="status"
        >
            <span
                class="mt-0.5 shrink-0"
                :class="{
                    'text-emerald-500': toast.type === 'success',
                    'text-red-500': toast.type === 'error',
                    'text-sky-500': toast.type === 'info',
                }"
            >
                <template x-if="toast.type === 'success'"><x-icon name="check-circle" class="h-5 w-5" /></template>
                <template x-if="toast.type === 'error'"><x-icon name="exclamation" class="h-5 w-5" /></template>
                <template x-if="toast.type === 'info'"><x-icon name="info" class="h-5 w-5" /></template>
            </span>
            <p class="min-w-0 flex-1 text-sm leading-6 text-gray-700" x-text="toast.message"></p>
            <button type="button" class="shrink-0 rounded-md p-0.5 text-gray-400 hover:text-gray-600" x-on:click="$store.toast.remove(toast.id)" aria-label="{{ __('ui.actions.close') }}">
                <x-icon name="x" class="h-4 w-4" />
            </button>
        </div>
    </template>
</div>
