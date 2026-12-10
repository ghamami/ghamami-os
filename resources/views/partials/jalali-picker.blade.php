@props([
    'name' => null,
    'id' => null,
    'value' => '',
    'withTime' => false,
    'model' => null,
    'placeholder' => 'انتخاب تاریخ شمسی…',
])
<div
    class="relative"
    x-data="jalaliPicker({ withTime: @js((bool) $withTime), value: @js((string) ($value ?? '')) })"
    x-on:click.outside="open = false"
>
    <input
        type="hidden"
        @if ($name) name="{{ $name }}" @endif
        @if ($id) id="{{ $id }}" @endif
        @if ($model) x-model="{{ $model }}" @endif
        x-ref="hiddenInput"
        value="{{ $value }}"
    >

    <div class="flex items-center gap-1.5">
        <input
            type="text"
            readonly
            class="input cursor-pointer bg-white text-sm"
            :value="displayValue"
            placeholder="{{ $placeholder }}"
            x-on:click="open = !open"
        >
        <button
            type="button"
            x-show="displayValue !== ''"
            x-cloak
            x-on:click="clearValue()"
            class="rounded-lg px-2 py-2 text-xs text-gray-400 hover:bg-gray-100 hover:text-red-600"
            title="پاک کردن"
        >✕</button>
    </div>

    <div
        x-show="open"
        x-cloak
        x-transition
        class="absolute z-50 mt-1.5 w-72 rounded-2xl border border-gray-200 bg-white p-3.5 shadow-float"
    >
        <div class="mb-2.5 flex items-center gap-2">
            <select x-model.number="jm" class="input !py-1.5 text-xs">
                <template x-for="(m, idx) in months" :key="idx">
                    <option :value="idx + 1" x-text="m"></option>
                </template>
            </select>
            <select x-model.number="jy" class="input !w-24 !py-1.5 text-xs" dir="ltr">
                <template x-for="y in years" :key="y">
                    <option :value="y" x-text="window.faDigits ? window.faDigits(y) : y"></option>
                </template>
            </select>
        </div>

        <div class="grid grid-cols-7 gap-1 text-center text-[11px] font-medium text-gray-400 mb-1">
            <span>ش</span><span>ی</span><span>د</span><span>س</span><span>چ</span><span>پ</span><span>ج</span>
        </div>

        <div class="grid grid-cols-7 gap-1 text-center text-xs">
            <template x-for="d in Array.from({ length: daysCount }, (_, i) => i + 1)" :key="d">
                <button
                    type="button"
                    x-on:click="pickDay(d)"
                    class="rounded-lg py-1.5 font-medium transition"
                    :class="jd === d ? 'bg-indigo-600 text-white' : 'text-gray-700 hover:bg-indigo-50 hover:text-indigo-700'"
                    x-text="window.faDigits ? window.faDigits(d) : d"
                ></button>
            </template>
        </div>

        @if ($withTime)
            <div class="mt-3 flex items-center justify-between gap-2 border-t border-gray-100 pt-2.5 text-xs">
                <span class="text-gray-500">ساعت:</span>
                <div class="flex items-center gap-1" dir="ltr">
                    <select x-model="minute" x-on:change="updateDisplay()" class="input !w-16 !py-1 text-xs">
                        <template x-for="mn in minutes" :key="mn">
                            <option :value="mn" x-text="mn"></option>
                        </template>
                    </select>
                    <span>:</span>
                    <select x-model="hour" x-on:change="updateDisplay()" class="input !w-16 !py-1 text-xs">
                        <template x-for="hr in hours" :key="hr">
                            <option :value="hr" x-text="hr"></option>
                        </template>
                    </select>
                </div>
            </div>
        @endif
    </div>
</div>
