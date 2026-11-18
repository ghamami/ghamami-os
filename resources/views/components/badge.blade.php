@props([
    'color' => 'gray', // gray | indigo | green | red | amber | sky | violet
    'hex' => null,     // رنگ دلخواه (مثلاً رنگ وضعیت از دیتابیس) مثل #6366f1
    'dot' => false,
])
@php
    $map = [
        'gray' => 'bg-gray-100 text-gray-700',
        'indigo' => 'bg-indigo-50 text-indigo-700',
        'green' => 'bg-emerald-50 text-emerald-700',
        'red' => 'bg-red-50 text-red-700',
        'amber' => 'bg-amber-50 text-amber-700',
        'sky' => 'bg-sky-50 text-sky-700',
        'violet' => 'bg-violet-50 text-violet-700',
    ];

    $validHex = $hex && preg_match('/^#[0-9a-fA-F]{6}$/', $hex);
    $classes = 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium '
        .($validHex ? '' : ($map[$color] ?? $map['gray']));
    $style = $validHex ? "background-color: {$hex}1a; color: {$hex};" : null;
@endphp
<span {{ $attributes->merge(['class' => $classes]) }} @if ($style) style="{{ $style }}" @endif>
    @if ($dot)
        <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
    @endif
    {{ $slot }}
</span>
