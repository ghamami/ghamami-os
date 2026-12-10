{{-- پس‌زمینه‌ی موبایل --}}
<div
    x-show="sidebarOpen" x-cloak
    x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
    class="fixed inset-0 z-30 bg-gray-900/40 lg:hidden"
    x-on:click="sidebarOpen = false"
></div>

{{-- سایدبار راست با منوی آکاردئونیِ پیش‌فرض‌بسته --}}
<aside
    class="fixed inset-y-0 start-0 z-40 flex w-64 flex-col border-e border-gray-100 bg-white transition-transform duration-200 ease-out lg:translate-x-0"
    :class="sidebarOpen ? 'translate-x-0' : 'translate-x-full lg:translate-x-0'"
    aria-label="{{ __('ui.app_name') }}"
>
    <div class="flex h-16 shrink-0 items-center justify-between gap-3 px-5">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
            <span class="grid h-9 w-9 place-items-center rounded-xl bg-indigo-600 text-white shadow-soft">
                <x-icon name="phone" class="h-5 w-5" />
            </span>
            <span class="text-lg font-bold text-gray-900">{{ __('ui.app_name') }}</span>
        </a>
        <button type="button" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 lg:hidden" x-on:click="sidebarOpen = false" aria-label="{{ __('ui.header.close_menu') }}">
            <x-icon name="x" class="h-5 w-5" />
        </button>
    </div>

    <nav class="min-h-0 flex-1 space-y-1.5 overflow-y-auto px-3 py-4">
        @foreach ($navGroups as $node)
            @if (($node['type'] ?? 'item') === 'item')
                <a
                    href="{{ $node['url'] }}"
                    @class([
                        'group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition',
                        'bg-indigo-50 text-indigo-700' => $node['active'],
                        'text-gray-700 hover:bg-gray-50 hover:text-gray-900' => ! $node['active'],
                    ])
                    @if ($node['active']) aria-current="page" @endif
                >
                    <x-icon
                        :name="$node['icon']"
                        :class="'h-5 w-5 shrink-0 transition '.($node['active'] ? 'text-indigo-600' : 'text-gray-400 group-hover:text-gray-600')"
                    />
                    <span class="truncate">{{ $node['label'] }}</span>
                </a>
            @else
                {{-- آکاردئون سطح اول: همیشه در حالت عادی بسته است مگر صفحه‌ی فعال داخلش باشد --}}
                <div x-data="{ open: @js((bool) ($node['open_default'] ?? false)) }" class="space-y-1">
                    <button
                        type="button"
                        x-on:click="open = !open"
                        :aria-expanded="open"
                        @class([
                            'flex w-full items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm font-semibold transition',
                            'bg-indigo-50/70 text-indigo-800' => ! empty($node['has_active']),
                            'text-gray-800 hover:bg-gray-50' => empty($node['has_active']),
                        ])
                    >
                        <x-icon :name="$node['icon']" class="h-5 w-5 shrink-0 text-indigo-600" />
                        <span class="flex-1 truncate text-start">{{ $node['label'] }}</span>
                        <x-icon
                            name="chevron-down"
                            class="h-4 w-4 shrink-0 text-gray-400 transition-transform duration-200"
                            ::class="open ? 'rotate-180 text-indigo-600' : ''"
                        />
                    </button>

                    <div x-show="open" x-cloak x-collapse class="space-y-2 border-s border-gray-200/80 ms-4 ps-2.5 pt-1">
                        @foreach ($node['children'] as $child)
                            @if (($child['type'] ?? 'item') === 'item')
                                <a
                                    href="{{ $child['url'] }}"
                                    @class([
                                        'group flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium transition',
                                        'bg-indigo-50 text-indigo-700' => $child['active'],
                                        'text-gray-600 hover:bg-gray-50 hover:text-gray-900' => ! $child['active'],
                                    ])
                                    @if ($child['active']) aria-current="page" @endif
                                >
                                    <x-icon
                                        :name="$child['icon']"
                                        :class="'h-4 w-4 shrink-0 transition '.($child['active'] ? 'text-indigo-600' : 'text-gray-400 group-hover:text-gray-600')"
                                    />
                                    <span class="truncate">{{ $child['label'] }}</span>
                                </a>
                            @else
                                {{-- آکاردئون سطح دوم (مثل «ابزار»، «مدیریت»، «لاگ‌ها») --}}
                                <div x-data="{ subOpen: @js((bool) ($child['open_default'] ?? false)) }" class="space-y-1">
                                    <button
                                        type="button"
                                        x-on:click="subOpen = !subOpen"
                                        :aria-expanded="subOpen"
                                        @class([
                                            'flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-xs font-semibold transition',
                                            'bg-gray-100/90 text-gray-900' => ! empty($child['has_active']),
                                            'text-gray-600 hover:bg-gray-50 hover:text-gray-900' => empty($child['has_active']),
                                        ])
                                    >
                                        <x-icon :name="$child['icon']" class="h-4 w-4 shrink-0 text-gray-500" />
                                        <span class="flex-1 truncate text-start">{{ $child['label'] }}</span>
                                        <x-icon
                                            name="chevron-down"
                                            class="h-3.5 w-3.5 shrink-0 text-gray-400 transition-transform duration-200"
                                            ::class="subOpen ? 'rotate-180' : ''"
                                        />
                                    </button>

                                    <ul x-show="subOpen" x-cloak class="space-y-0.5 border-s border-gray-100 ms-3 ps-2">
                                        @foreach ($child['children'] as $leaf)
                                            <li>
                                                <a
                                                    href="{{ $leaf['url'] }}"
                                                    @class([
                                                        'group flex items-center gap-2.5 rounded-lg px-2.5 py-1.5 text-[13px] font-medium transition',
                                                        'bg-indigo-50 text-indigo-700' => $leaf['active'],
                                                        'text-gray-600 hover:bg-gray-50 hover:text-gray-900' => ! $leaf['active'],
                                                    ])
                                                    @if ($leaf['active']) aria-current="page" @endif
                                                >
                                                    <x-icon
                                                        :name="$leaf['icon']"
                                                        :class="'h-4 w-4 shrink-0 transition '.($leaf['active'] ? 'text-indigo-600' : 'text-gray-400 group-hover:text-gray-600')"
                                                    />
                                                    <span class="truncate">{{ $leaf['label'] }}</span>
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    </nav>

    <div class="shrink-0 border-t border-gray-100 p-3">
        <div class="flex items-center gap-3 rounded-xl px-3 py-2">
            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-indigo-100 text-sm font-bold text-indigo-700">{{ mb_substr($user->name, 0, 1) }}</span>
            <div class="min-w-0 leading-tight">
                <p class="truncate text-sm font-medium text-gray-800">{{ $user->name }}</p>
                <p class="text-xs text-gray-500">{{ __('ui.roles.'.$user->role) }}</p>
            </div>
        </div>
    </div>
</aside>
