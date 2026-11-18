@props([
    'title' => null,
    'subtitle' => null,
    'padding' => true, // false برای جدول‌ها که لبه‌به‌لبه می‌خواهند
])
<section {{ $attributes->merge(['class' => 'rounded-2xl border border-gray-100 bg-white shadow-soft']) }}>
    @if ($title || isset($actions))
        <header class="flex items-center justify-between gap-3 px-5 pt-5 {{ $padding ? '' : 'pb-4' }}">
            <div class="min-w-0">
                @if ($title)
                    <h2 class="truncate text-base font-semibold text-gray-900">{{ $title }}</h2>
                @endif
                @if ($subtitle)
                    <p class="mt-0.5 text-xs text-gray-500">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex shrink-0 items-center gap-2">{{ $actions }}</div>
            @endisset
        </header>
    @endif

    <div class="{{ $padding ? 'p-5' : '' }}">
        {{ $slot }}
    </div>
</section>
