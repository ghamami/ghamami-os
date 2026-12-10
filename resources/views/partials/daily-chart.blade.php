{{-- نمودار میله‌ای سبک تماس‌های روزانه بدون نیاز به کتابخانه‌ی خارجی --}}
@php
    $points = $trend ?? [];
    $max = max(1, (int) ($trendMax ?? 1));
@endphp

<div x-data="{ active: null }" class="space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-gray-500">
        <div class="flex items-center gap-4">
            <span class="inline-flex items-center gap-1.5">
                <span class="h-2.5 w-2.5 rounded-sm bg-indigo-500"></span>
                {{ __('dashboard.admin.trend_total') }}
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="h-2.5 w-2.5 rounded-sm bg-emerald-500"></span>
                {{ __('dashboard.admin.trend_success') }}
            </span>
        </div>

        <p class="min-h-[1.25rem] font-medium text-gray-700" x-show="active" x-cloak>
            <span x-text="active?.full_label"></span>
            <span class="mx-1 text-gray-300">·</span>
            <span class="text-indigo-600"><span x-fa-text="active?.total"></span> {{ __('dashboard.admin.trend_total') }}</span>
            <span class="mx-1 text-gray-300">/</span>
            <span class="text-emerald-600"><span x-fa-text="active?.success"></span> {{ __('dashboard.admin.trend_success') }}</span>
        </p>
    </div>

    <div class="flex h-44 items-end gap-1.5 rounded-xl border border-gray-100 bg-gray-50/50 px-3 pb-2 pt-5">
        @foreach ($points as $point)
            @php
                $totalH = $point['total'] > 0 ? max(6, (int) round(($point['total'] / $max) * 100)) : 2;
                $successH = $point['success'] > 0 ? max(6, (int) round(($point['success'] / $max) * 100)) : 0;
            @endphp
            <div
                class="group flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-1.5"
                x-on:mouseenter="active = @js($point)"
                x-on:mouseleave="active = null"
            >
                <div class="relative flex h-full w-full max-w-[26px] items-end justify-center">
                    <div
                        class="w-full rounded-t-md transition-all {{ $point['total'] > 0 ? 'bg-indigo-200 group-hover:bg-indigo-300' : 'bg-gray-200/70' }}"
                        style="height: {{ $totalH }}%"
                    ></div>
                    @if ($successH > 0)
                        <div
                            class="absolute bottom-0 w-full rounded-t-md bg-emerald-500/90 transition-all group-hover:bg-emerald-600"
                            style="height: {{ min($totalH, $successH) }}%"
                        ></div>
                    @endif
                </div>
                <span class="truncate text-[10px] text-gray-400 group-hover:font-semibold group-hover:text-gray-700" title="{{ $point['full_label'] }}">
                    {{ $point['short'] }}
                </span>
            </div>
        @endforeach
    </div>
</div>
