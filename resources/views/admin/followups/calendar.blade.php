@extends('layouts.app')

@section('title', 'تقویم مدیریتی پیگیری‌ها')
@section('heading', 'تقویم مدیریتی پیگیری‌ها')
@section('subheading', 'نمای ماهانه‌ی پیگیری‌های باز تیم فروش بر اساس تقویم شمسی · ' . $monthTitle)

@section('actions')
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ $prevUrl }}" class="rounded-xl border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">ماه قبل</a>
        <a href="{{ $todayUrl }}" class="rounded-xl border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-medium text-indigo-700 hover:bg-indigo-100">ماه جاری</a>
        <a href="{{ $nextUrl }}" class="rounded-xl border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">ماه بعد</a>
    </div>
@endsection

@section('content')
    <div class="space-y-6">
        <div class="grid gap-4 sm:grid-cols-3">
            <x-stat-card label="پیگیری‌های باز این ماه" :value="$summary['month_open']" icon="calendar" tone="indigo" />
            <x-stat-card label="پیگیری‌های عقب‌افتاده" :value="$summary['overdue']" icon="exclamation" tone="red" />
            <x-stat-card label="پیگیری‌های امروز" :value="$summary['today']" icon="check-circle" tone="amber" />
        </div>

        <x-card>
            <form method="GET" action="{{ route('admin.followups') }}" class="flex flex-wrap items-end gap-3">
                <input type="hidden" name="jy" value="{{ $jYear }}">
                <input type="hidden" name="jm" value="{{ $jMonth }}">
                @if ($selectedDate)
                    <input type="hidden" name="date" value="{{ $selectedDate }}">
                @endif

                <div class="min-w-[12rem]">
                    <label class="label" for="af-agent">کارشناس</label>
                    <select id="af-agent" name="agent" class="input" onchange="this.form.submit()">
                        <option value="">همه کارشناسان</option>
                        @foreach ($agents as $ag)
                            <option value="{{ $ag->id }}" @selected($filters['agent'] === (string) $ag->id)>{{ $ag->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-[12rem]">
                    <label class="label" for="af-state">وضعیت زمانی</label>
                    <select id="af-state" name="state" class="input" onchange="this.form.submit()">
                        <option value="">همه</option>
                        <option value="overdue" @selected($filters['state'] === 'overdue')>عقب‌افتاده</option>
                        <option value="today" @selected($filters['state'] === 'today')>امروز</option>
                        <option value="upcoming" @selected($filters['state'] === 'upcoming')>آینده</option>
                    </select>
                </div>

                @if ($selectedDate || $filters['agent'] !== '' || $filters['state'] !== '')
                    <x-button :href="route('admin.followups', ['jy' => $jYear, 'jm' => $jMonth])" variant="ghost" size="sm">حذف فیلتر</x-button>
                @endif
            </form>
        </x-card>

        <div class="grid gap-6 xl:grid-cols-3">
            {{-- تقویم ماهانه شمسی --}}
            <div class="xl:col-span-2">
                <x-card :title="$monthTitle">
                    <div class="grid grid-cols-7 gap-1.5 text-center text-xs font-semibold text-gray-500 mb-2">
                        <div>شنبه</div>
                        <div>یک‌شنبه</div>
                        <div>دوشنبه</div>
                        <div>سه‌شنبه</div>
                        <div>چهارشنبه</div>
                        <div>پنج‌شنبه</div>
                        <div>جمعه</div>
                    </div>

                    <div class="grid grid-cols-7 gap-1.5">
                        @for ($i = 0; $i < $startWeekday; $i++)
                            <div class="h-20 rounded-xl bg-gray-50/40"></div>
                        @endfor

                        @foreach ($calendarDays as $cell)
                            @php
                                $isSelected = $selectedDate === $cell['date'];
                            @endphp
                            <a
                                href="{{ route('admin.followups', array_filter([
                                    'jy' => $jYear,
                                    'jm' => $jMonth,
                                    'date' => $isSelected ? null : $cell['date'],
                                    'agent' => $filters['agent'] ?: null,
                                    'state' => $filters['state'] ?: null,
                                ])) }}"
                                @class([
                                    'flex h-20 flex-col justify-between rounded-xl border p-2 text-start transition',
                                    'border-indigo-600 bg-indigo-50/70 ring-2 ring-indigo-200' => $isSelected,
                                    'border-amber-300 bg-amber-50/40' => ! $isSelected && $cell['is_today'],
                                    'border-gray-100 bg-white hover:border-indigo-200 hover:bg-gray-50/60' => ! $isSelected && ! $cell['is_today'],
                                ])
                            >
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold {{ $cell['is_today'] ? 'text-indigo-700' : 'text-gray-800' }}">
                                        {{ $cell['fa_day'] }}
                                    </span>
                                    @if ($cell['total'] > 0)
                                        <span class="rounded-full bg-indigo-600 px-1.5 py-0.5 text-[10px] font-bold text-white">
                                            {{ fa($cell['total']) }}
                                        </span>
                                    @endif
                                </div>

                                <div class="flex flex-wrap gap-1 text-[10px]">
                                    @if ($cell['overdue'] > 0)
                                        <span class="rounded bg-red-100 px-1 text-red-700">{{ fa($cell['overdue']) }} عقب</span>
                                    @endif
                                    @if ($cell['today'] > 0)
                                        <span class="rounded bg-amber-100 px-1 text-amber-800">{{ fa($cell['today']) }} امروز</span>
                                    @endif
                                    @if ($cell['upcoming'] > 0)
                                        <span class="rounded bg-sky-100 px-1 text-sky-700">{{ fa($cell['upcoming']) }} آینده</span>
                                    @endif
                                </div>
                            </a>
                        @endforeach
                    </div>
                </x-card>
            </div>

            {{-- لیست جزئیات روز انتخاب‌شده --}}
            <x-card :title="'پیگیری‌های ' . $selectedDateLabel" :padding="false">
                @if ($detailItems->isEmpty())
                    <p class="p-5 text-sm text-gray-400">پیگیری بازی در این بازه/روز ثبت نشده است.</p>
                @else
                    <ul class="divide-y divide-gray-50 text-xs">
                        @foreach ($detailItems as $item)
                            @php $st = \App\Support\CustomerRow::state($item->due_at) ?? 'upcoming'; @endphp
                            <li class="space-y-1 px-4 py-3">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-gray-800">{{ $item->customer?->full_name ?? __('crm.customers.unnamed') }}</span>
                                    <x-badge :color="$st === 'overdue' ? 'red' : ($st === 'today' ? 'amber' : 'indigo')" dot>
                                        {{ $st === 'overdue' ? 'عقب‌افتاده' : ($st === 'today' ? 'امروز' : 'آینده') }}
                                    </x-badge>
                                </div>
                                <p class="text-gray-500">کارشناس: <strong class="text-gray-700">{{ $item->user?->name ?? '—' }}</strong></p>
                                <p class="text-indigo-700">{{ jdatetime($item->due_at) }}</p>
                                @if ($item->note)
                                    <p class="text-gray-600">{{ $item->note }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>
        </div>
    </div>
@endsection
