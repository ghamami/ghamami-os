@props([
    'label',
    'value',
    'hint' => null,
    'icon' => null,
    'tone' => 'indigo', // indigo | green | amber | red | sky
    'loading' => null,  // عبارت Alpine؛ هنگام true به‌جای مقدار skeleton نشان داده می‌شود
])
@php
    $tones = [
        'indigo' => 'bg-indigo-50 text-indigo-600',
        'green' => 'bg-emerald-50 text-emerald-600',
        'amber' => 'bg-amber-50 text-amber-600',
        'red' => 'bg-red-50 text-red-600',
        'sky' => 'bg-sky-50 text-sky-600',
    ];
@endphp
<div {{ $attributes->merge(['class' => 'rounded-2xl border border-gray-100 bg-white p-5 shadow-soft']) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-sm text-gray-500">{{ $label }}</p>

            @if ($loading)
                <div x-show="{{ $loading }}" x-cloak class="skeleton mt-2 h-8 w-20"></div>
                <p x-show="!({{ $loading }})" class="mt-1.5 text-2xl font-bold tracking-tight text-gray-900">{{ fa($value) }}</p>
            @else
                <p class="mt-1.5 text-2xl font-bold tracking-tight text-gray-900">{{ fa($value) }}</p>
            @endif

            @if ($hint)
                <p class="mt-1 text-xs text-gray-400">{{ $hint }}</p>
            @endif
        </div>

        @if ($icon)
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl {{ $tones[$tone] ?? $tones['indigo'] }}">
                <x-icon :name="$icon" class="h-5 w-5" />
            </span>
        @endif
    </div>
</div>
