@extends('layouts.app')

@section('title', __('reports.title'))
@section('heading', __('reports.title'))
@section('subheading', __('reports.subtitle').' · '.$period['label'])

@section('actions')
    <x-button :href="$exportUrl" variant="secondary" size="sm">
        <x-icon name="document" class="h-4 w-4" />
        {{ __('reports.export_csv') }}
    </x-button>
@endsection

@section('content')
    <div class="space-y-6">
        {{-- فیلترهای گزارش --}}
        <x-card>
            <form method="GET" action="{{ route('admin.reports') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6" x-data="{ period: '{{ $period['preset'] }}' }">
                <div>
                    <label class="label" for="r-period">{{ __('reports.filters.period') }}</label>
                    <select id="r-period" name="period" class="input" x-model="period">
                        @foreach (['today', 'week', 'this_month', 'last_month', 'custom'] as $p)
                            <option value="{{ $p }}" @selected($period['preset'] === $p)>{{ __('reports.periods.'.$p) }}</option>
                        @endforeach
                    </select>
                </div>

                <div x-show="period === 'custom'" x-cloak>
                    <label class="label" for="r-from">{{ __('reports.filters.from') }}</label>
                    <input id="r-from" type="date" name="from" value="{{ $filters['from'] ?: $filters['resolved_from'] }}" class="input" dir="ltr">
                </div>

                <div x-show="period === 'custom'" x-cloak>
                    <label class="label" for="r-to">{{ __('reports.filters.to') }}</label>
                    <input id="r-to" type="date" name="to" value="{{ $filters['to'] ?: $filters['resolved_to'] }}" class="input" dir="ltr">
                </div>

                <div>
                    <label class="label" for="r-agent">{{ __('reports.filters.agent') }}</label>
                    <select id="r-agent" name="agent" class="input">
                        <option value="">{{ __('reports.filters.all') }}</option>
                        @foreach ($agents as $agent)
                            <option value="{{ $agent->id }}" @selected($filters['agent'] === (string) $agent->id)>{{ $agent->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="label" for="r-grade">{{ __('reports.filters.grade') }}</label>
                    <select id="r-grade" name="grade" class="input">
                        <option value="">{{ __('reports.filters.all') }}</option>
                        <option value="none" @selected($filters['grade'] === 'none')>{{ __('reports.no_grade') }}</option>
                        @foreach ($grades as $grade)
                            <option value="{{ $grade->id }}" @selected($filters['grade'] === (string) $grade->id)>{{ $grade->title }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end">
                    <x-button type="submit" class="w-full justify-center">{{ __('reports.filters.apply') }}</x-button>
                </div>
            </form>
        </x-card>

        {{-- آمار کل بازه --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-stat-card :label="__('reports.stats.calls')" :value="$summary['calls']" icon="phone" tone="indigo" />
            <x-stat-card :label="__('reports.stats.success')" :value="$summary['successful_calls']" icon="check-circle" tone="green" />
            <div>
                <x-stat-card :label="__('reports.stats.sales')" :value="$summary['sales']" icon="trophy" tone="amber" />
                <p class="mt-1.5 px-1 text-xs text-gray-500">
                    {{ __('reports.conversion_sub', ['rate' => fa($summary['conversion_rate']), 'unique' => fa($summary['unique_customers'])]) }}
                </p>
            </div>
            <x-stat-card :label="__('reports.stats.messages')" :value="$summary['messages_sent']" icon="chat" tone="indigo" />
        </div>

        {{-- نمودار روزانه --}}
        <x-card :title="__('reports.trend_title')" :subtitle="__('reports.trend_sub')">
            @include('partials.daily-chart', ['trend' => $trend, 'trendMax' => $trendMax])
        </x-card>

        {{-- جدول عملکرد کارشناسان --}}
        <x-card :title="__('reports.agents_title')" :padding="false">
            @if ($rows->isEmpty())
                <x-empty-state icon="users" :title="__('reports.agents_empty')" :description="__('reports.agents_empty_desc')" />
            @else
                <x-table :cols="10">
                    <x-slot:head>
                        <th class="th">{{ __('reports.columns.agent') }}</th>
                        <th class="th">{{ __('reports.columns.active') }}</th>
                        <th class="th">{{ __('reports.columns.calls') }}</th>
                        <th class="th">{{ __('reports.columns.unique') }}</th>
                        <th class="th">{{ __('reports.columns.success') }}</th>
                        <th class="th">{{ __('reports.columns.sales') }}</th>
                        <th class="th">{{ __('reports.columns.target_percent') }}</th>
                        <th class="th">{{ __('reports.columns.conversion') }}</th>
                        <th class="th">{{ __('reports.columns.visit') }}</th>
                        <th class="th">{{ __('reports.columns.messages') }}</th>
                    </x-slot:head>

                    @foreach ($rows as $row)
                        <tr class="{{ $row['is_active'] ? '' : 'opacity-60' }}">
                            <td class="td font-medium text-gray-800">
                                {{ $row['name'] }}
                                @unless ($row['is_active'])
                                    <span class="ms-1 text-[11px] text-gray-400">({{ __('reports.inactive') }})</span>
                                @endunless
                            </td>
                            <td class="td text-gray-600">{{ fa($row['active_customers']) }}</td>
                            <td class="td text-gray-700">{{ fa($row['calls']) }}</td>
                            <td class="td text-gray-600">{{ fa($row['unique_customers']) }}</td>
                            <td class="td text-emerald-700">{{ fa($row['successful_calls']) }}</td>
                            <td class="td font-semibold text-gray-900">{{ fa($row['sales']) }}</td>
                            <td class="td">
                                @if ($row['monthly_target'] > 0)
                                    <span class="text-xs font-medium {{ $row['target_percent'] >= 100 ? 'text-emerald-700' : 'text-indigo-700' }}">
                                        {{ fa($row['target_percent']) }}٪
                                    </span>
                                    <span class="text-[11px] text-gray-400">({{ fa($row['monthly_target']) }})</span>
                                @else
                                    <span class="text-gray-300">—</span>
                                @endif
                            </td>
                            <td class="td text-gray-600">{{ fa($row['conversion_rate']) }}٪</td>
                            <td class="td text-gray-600">{{ fa($row['wants_visit']) }}</td>
                            <td class="td text-gray-600">{{ fa($row['messages_sent']) }}</td>
                        </tr>
                    @endforeach

                    <tr class="bg-gray-50 font-semibold text-gray-900">
                        <td class="td">{{ __('reports.total_row') }}</td>
                        <td class="td">{{ fa($totals['active_customers']) }}</td>
                        <td class="td">{{ fa($totals['calls']) }}</td>
                        <td class="td">{{ fa($totals['unique_customers']) }}</td>
                        <td class="td text-emerald-700">{{ fa($totals['successful_calls']) }}</td>
                        <td class="td">{{ fa($totals['sales']) }}</td>
                        <td class="td">{{ $totals['monthly_target'] > 0 ? fa($totals['monthly_target']) : '—' }}</td>
                        <td class="td">{{ fa($totals['conversion_rate']) }}٪</td>
                        <td class="td">{{ fa($totals['wants_visit']) }}</td>
                        <td class="td">{{ fa($totals['messages_sent']) }}</td>
                    </tr>
                </x-table>
            @endif
        </x-card>

        {{-- تفکیک وضعیت‌ها و گریدها --}}
        <div class="grid gap-6 xl:grid-cols-2">
            <x-card :title="__('reports.by_status_title')">
                @if (count($byStatus) === 0)
                    <p class="text-sm text-gray-400">{{ __('reports.by_status_empty') }}</p>
                @else
                    <div class="space-y-3">
                        @foreach ($byStatus as $item)
                            <div>
                                <div class="mb-1 flex items-center justify-between text-xs">
                                    <span class="flex items-center gap-1.5 font-medium text-gray-700">
                                        <span class="h-2 w-2 rounded-full" style="background-color: {{ $item['color'] }}"></span>
                                        {{ $item['name'] }}
                                    </span>
                                    <span class="text-gray-500">{{ fa($item['count']) }} ({{ fa($item['percent']) }}٪)</span>
                                </div>
                                <div class="h-2 w-full overflow-hidden rounded-full bg-gray-100">
                                    <div class="h-full rounded-full" style="width: {{ min(100, $item['percent']) }}%; background-color: {{ $item['color'] }}"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>

            <x-card :title="__('reports.by_grade_title')" :padding="false">
                @if (count($byGrade) === 0)
                    <div class="p-5 text-sm text-gray-400">{{ __('reports.by_grade_empty') }}</div>
                @else
                    <x-table :cols="4">
                        <x-slot:head>
                            <th class="th">{{ __('reports.grade_cols.grade') }}</th>
                            <th class="th">{{ __('reports.grade_cols.customers') }}</th>
                            <th class="th">{{ __('reports.grade_cols.calls') }}</th>
                            <th class="th">{{ __('reports.grade_cols.sales') }}</th>
                        </x-slot:head>

                        @foreach ($byGrade as $row)
                            <tr>
                                <td class="td font-medium text-gray-800">{{ $row['title'] }}</td>
                                <td class="td text-gray-600">{{ fa($row['customers']) }}</td>
                                <td class="td text-gray-600">{{ fa($row['calls']) }}</td>
                                <td class="td font-semibold text-emerald-700">{{ fa($row['sales']) }}</td>
                            </tr>
                        @endforeach
                    </x-table>
                @endif
            </x-card>
        </div>
    </div>
@endsection
