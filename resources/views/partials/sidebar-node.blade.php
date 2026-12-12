@if (($node['type'] ?? 'item') === 'item')
    <a
        href="{{ $node['url'] }}"
        @class([
            'group flex items-center gap-3 rounded-xl font-medium transition',
            'px-3 py-2.5 text-sm' => $depth === 0,
            'gap-2.5 px-3 py-2 text-sm' => $depth === 1,
            'gap-2 px-2.5 py-1.5 text-[13px]' => $depth >= 2,
            'bg-indigo-50 text-indigo-700' => $node['active'],
            'text-gray-700 hover:bg-gray-50 hover:text-gray-900' => $depth === 0 && ! $node['active'],
            'text-gray-600 hover:bg-gray-50 hover:text-gray-900' => $depth > 0 && ! $node['active'],
        ])
        @if ($node['active']) aria-current="page" @endif
    >
        <x-icon
            :name="$node['icon']"
            :class="'shrink-0 transition '.($depth === 0 ? 'h-5 w-5' : 'h-4 w-4').' '.($node['active'] ? 'text-indigo-600' : 'text-gray-400 group-hover:text-gray-600')"
        />
        <span class="truncate">{{ $node['label'] }}</span>
    </a>
@else
    <div x-data="{ open: @js((bool) ($node['open_default'] ?? false)) }" class="space-y-1">
        <button
            type="button"
            x-on:click="open = !open"
            :aria-expanded="open"
            @class([
                'flex w-full items-center font-semibold transition',
                'gap-2.5 rounded-xl px-3 py-2.5 text-sm' => $depth === 0,
                'gap-2 rounded-lg px-2.5 py-2 text-xs' => $depth === 1,
                'gap-2 rounded-lg px-2 py-1.5 text-xs' => $depth >= 2,
                'bg-indigo-50/70 text-indigo-800' => $depth === 0 && ! empty($node['has_active']),
                'text-gray-800 hover:bg-gray-50' => $depth === 0 && empty($node['has_active']),
                'bg-gray-100/90 text-gray-900' => $depth > 0 && ! empty($node['has_active']),
                'text-gray-600 hover:bg-gray-50 hover:text-gray-900' => $depth > 0 && empty($node['has_active']),
            ])
        >
            <x-icon :name="$node['icon']" :class="$depth === 0 ? 'h-5 w-5 shrink-0 text-indigo-600' : 'h-4 w-4 shrink-0 text-gray-500'" />
            <span class="flex-1 truncate text-start">{{ $node['label'] }}</span>
            <x-icon
                name="chevron-down"
                :class="$depth === 0 ? 'h-4 w-4' : 'h-3.5 w-3.5'"
                class="shrink-0 text-gray-400 transition-transform duration-200"
                ::class="open ? 'rotate-180 text-indigo-600' : ''"
            />
        </button>

        <div
            x-show="open"
            x-cloak
            x-collapse
            @class([
                'space-y-2 border-s border-gray-200/80 ms-4 ps-2.5 pt-1' => $depth === 0,
                'space-y-1 border-s border-gray-100 ms-3 ps-2' => $depth > 0,
            ])
        >
            @foreach ($node['children'] as $child)
                @include('partials.sidebar-node', ['node' => $child, 'depth' => $depth + 1])
            @endforeach
        </div>
    </div>
@endif
