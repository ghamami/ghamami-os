{{-- پالت جستجوی سراسری: Ctrl+K یا ⌘K؛ فلش‌ها برای حرکت، Enter برای رفتن، Esc برای بستن --}}
<div
    x-data="commandPalette(@js($palette))"
    x-on:keydown.window.ctrl.k.prevent="show()"
    x-on:keydown.window.meta.k.prevent="show()"
    x-on:open-palette.window="show()"
    x-on:keydown.escape.window="close()"
    x-show="open" x-cloak
    class="fixed inset-0 z-[55]"
    role="dialog" aria-modal="true" aria-label="{{ __('ui.header.search') }}"
>
    <div class="absolute inset-0 bg-gray-900/40 backdrop-blur-[2px]" x-on:click="close()"></div>

    <div class="relative mx-auto mt-[12vh] w-[calc(100%-2rem)] max-w-xl">
        <div
            x-show="open"
            x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 -translate-y-2 scale-[0.98]" x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            class="overflow-hidden rounded-2xl bg-white shadow-float"
        >
            <div class="flex items-center gap-3 border-b border-gray-100 px-4">
                <x-icon name="search" class="h-5 w-5 shrink-0 text-gray-400" />
                <input
                    x-ref="input" x-model="query" x-digits
                    x-on:input="index = 0"
                    x-on:keydown.arrow-down.prevent="move(1)"
                    x-on:keydown.arrow-up.prevent="move(-1)"
                    x-on:keydown.enter.prevent="go()"
                    type="text" autocomplete="off"
                    placeholder="{{ __('ui.header.search_placeholder') }}"
                    class="w-full border-0 bg-transparent py-4 text-sm text-gray-800 placeholder:text-gray-400 focus:outline-none focus:ring-0"
                >
                <kbd class="hidden shrink-0 rounded-md border border-gray-200 px-1.5 py-0.5 font-sans text-[11px] text-gray-400 sm:inline">Esc</kbd>
            </div>

            <ul x-ref="list" class="max-h-80 overflow-y-auto p-2">
                <template x-for="(item, i) in results" :key="item.url">
                    <li>
                        <a
                            :href="item.url"
                            :data-active="i === index"
                            x-on:mouseenter="index = i"
                            class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition"
                            :class="i === index ? 'bg-indigo-50 text-indigo-700' : 'text-gray-700'"
                        >
                            <span x-text="item.label"></span>
                        </a>
                    </li>
                </template>
                <li x-show="results.length === 0" class="px-3 py-8 text-center text-sm text-gray-500">{{ __('ui.header.search_empty') }}</li>
            </ul>

            <p class="border-t border-gray-100 bg-gray-50/60 px-4 py-2.5 text-xs text-gray-400">{{ __('ui.header.search_hint') }}</p>
        </div>
    </div>
</div>
