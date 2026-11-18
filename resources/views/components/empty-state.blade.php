@props([
    'icon' => 'inbox',
    'title' => null,
    'description' => null,
])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center px-6 py-14 text-center']) }}>
    <span class="grid h-14 w-14 place-items-center rounded-2xl bg-gray-100 text-gray-400">
        <x-icon :name="$icon" class="h-7 w-7" />
    </span>
    <h3 class="mt-4 text-sm font-semibold text-gray-800">{{ $title ?? __('ui.states.empty_title') }}</h3>
    <p class="mt-1 max-w-sm text-sm leading-6 text-gray-500">{{ $description ?? __('ui.states.empty_description') }}</p>
    @if (trim((string) $slot) !== '')
        <div class="mt-5">{{ $slot }}</div>
    @endif
</div>
