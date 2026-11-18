@props([
    'cols' => 5,       // تعداد ستون‌ها (برای ردیف‌های skeleton)
    'skeletonRows' => 6,
    'loading' => null, // عبارت Alpine: در حال بارگذاری
    'error' => null,   // عبارت Alpine: خطا (متن خطا در متغیر errorMessage ولید است اگر وجود داشته باشد)
    'empty' => null,   // عبارت Alpine: لیست خالی (بعد از بارگذاری موفق)
])
{{--
    سه حالت بارگذاری، خطا و خالی هم برای لیست‌های Axios (با عبارت‌های Alpine) و
    هم برای لیست‌های سرور-رندر (فقط $slot و @if خالی بودن در خود صفحه) کار می‌کند.

    <x-table :cols="5" loading="loading" error="failed" empty="!loading && !failed && rows.length === 0">
        <x-slot:head> <th class="th">…</th> </x-slot:head>
        <template x-for="row in rows" :key="row.id"> <tr>…</tr> </template>
    </x-table>

    دکمه‌ی «تلاش دوباره» رویداد retry را روی عنصر ریشه dispatch می‌کند: @retry="load()"
--}}
<div {{ $attributes->merge(['class' => 'overflow-x-auto']) }}>
    <table class="min-w-full text-sm">
        <thead class="border-y border-gray-100 bg-gray-50/70 text-xs text-gray-500">
            <tr>{{ $head }}</tr>
        </thead>

        <tbody class="divide-y divide-gray-50" @if ($loading) x-show="!({{ $loading }})" @endif>
            {{ $slot }}
        </tbody>

        @if ($loading)
            <tbody x-show="{{ $loading }}" x-cloak class="divide-y divide-gray-50" aria-busy="true">
                @for ($r = 0; $r < $skeletonRows; $r++)
                    <tr>
                        @for ($c = 0; $c < $cols; $c++)
                            <td class="px-4 py-4"><div class="skeleton h-4 {{ $c === 0 ? 'w-32' : 'w-20' }}"></div></td>
                        @endfor
                    </tr>
                @endfor
            </tbody>
        @endif
    </table>

    @if ($error)
        <div x-show="{{ $error }}" x-cloak>
            <x-empty-state icon="exclamation" :title="__('ui.states.error_title')" :description="__('ui.states.error_description')">
                <x-button variant="secondary" size="sm" x-on:click="$dispatch('retry')">
                    <x-icon name="refresh" class="h-4 w-4" />
                    {{ __('ui.actions.retry') }}
                </x-button>
            </x-empty-state>
        </div>
    @endif

    @if ($empty)
        <div x-show="{{ $empty }}" x-cloak>
            {{ $emptyState ?? '' }}
            @unless (isset($emptyState))
                <x-empty-state />
            @endunless
        </div>
    @endif
</div>
