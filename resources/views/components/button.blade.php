@props([
    'variant' => 'primary', // primary | secondary | danger | ghost | success
    'size' => 'md',         // sm | md | lg
    'type' => 'button',
    'href' => null,
    'loading' => null,      // عبارت Alpine، مثلاً "saving"؛ هنگام true دکمه غیرفعال و اسپینر دیده می‌شود
])
@php
    $base = 'inline-flex items-center justify-center gap-2 rounded-xl font-medium transition duration-150 '
        .'focus:outline-none focus-visible:ring-4 disabled:cursor-not-allowed disabled:opacity-50 active:scale-[0.98]';

    $variants = [
        'primary' => 'bg-indigo-600 text-white shadow-soft hover:bg-indigo-700 focus-visible:ring-indigo-200',
        'secondary' => 'bg-white text-gray-700 border border-gray-200 shadow-soft hover:bg-gray-50 focus-visible:ring-gray-200',
        'danger' => 'bg-red-600 text-white shadow-soft hover:bg-red-700 focus-visible:ring-red-200',
        'success' => 'bg-emerald-600 text-white shadow-soft hover:bg-emerald-700 focus-visible:ring-emerald-200',
        'ghost' => 'text-gray-600 hover:bg-gray-100 focus-visible:ring-gray-200',
    ];

    $sizes = [
        'sm' => 'px-3 py-1.5 text-xs',
        'md' => 'px-4 py-2.5 text-sm',
        'lg' => 'px-5 py-3 text-sm',
    ];

    $classes = $base.' '.($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }} @if ($loading) :disabled="{{ $loading }}" @endif>
        @if ($loading)
            <svg x-show="{{ $loading }}" x-cloak class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
            </svg>
        @endif
        {{ $slot }}
    </button>
@endif
