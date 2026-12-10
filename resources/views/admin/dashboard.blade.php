@extends('layouts.app')

@section('title', __('dashboard.admin.title'))
@section('heading', __('dashboard.admin.title'))
@section('subheading', __('dashboard.admin.subtitle', ['month' => $monthLabel]))

@section('actions')
    <div class="flex flex-wrap items-center gap-2">
        <x-button :href="route('admin.distribution')" variant="secondary" size="sm">
            <x-icon name="shuffle" class="h-4 w-4" />
            {{ __('dashboard.admin.go_distribution') }}
        </x-button>
        @can('reports.view')
            <x-button :href="route('admin.reports')" size="sm">
                <x-icon name="chart" class="h-4 w-4" />
                {{ __('dashboard.admin.go_reports') }}
            </x-button>
        @endcan
    </div>
@endsection

@section('content')
    <div class="space-y-6">
        {{-- کارت‌های آمار کلان --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <x-stat-card :label="__('dashboard.admin.stats.customers')" :value="$stats['total_customers']" icon="users" tone="indigo" />
                <p class="mt-1.5 px-1 text-xs text-gray-500">{{ __('dashboard.admin.pool_hint', ['n' => fa($stats['pool_size'])]) }}</p>
            </div>
            <div>
                <x-stat-card :label="__('dashboard.admin.stats.today_calls')" :value="$stats['today_calls']" icon="phone" tone="green" />
                <p class="mt-1.5 px-1 text-xs text-gray-500">{{ __('dashboard.admin.today_success_hint', ['n' => fa($stats['today_success'])]) }}</p>
            </div>
            <div>
                <x-stat-card :label="__('dashboard.admin.stats.month_sales')" :value="$stats['month_sales']" icon="trophy" tone="amber" />
                <p class="mt-1.5 px-1 text-xs text-gray-500">
                    @if ($stats['month_target'] > 0)
                        {{ __('dashboard.admin.target_hint', ['target' => fa($stats['month_target']), 'percent' => fa($stats['target_percent'])]) }}
                    @else
                        {{ fa($stats['month_calls']) }} {{ __('dashboard.admin.trend_total') }}
                    @endif
                </p>
            </div>
            <div>
                <x-stat-card :label="__('dashboard.admin.stats.overdue')" :value="$stats['overdue_followups']" icon="exclamation" :tone="$stats['overdue_followups'] > 0 ? 'red' : 'green'" />
                <p class="mt-1.5 px-1 text-xs text-gray-500">{{ __('dashboard.admin.today_followup_hint', ['n' => fa($stats['today_followups'])]) }}</p>
            </div>
        </div>

        {{-- نمودار ۱۴ روزه و تفکیک وضعیت‌ها --}}
        <div class="grid gap-6 xl:grid-cols-3">
            <div class="xl:col-span-2">
                <x-card :title="__('dashboard.admin.trend_title')" :subtitle="__('dashboard.admin.trend_sub')">
                    @include('partials.daily-chart', ['trend' => $trend, 'trendMax' => $trendMax])
                </x-card>
            </div>

            <x-card :title="__('dashboard.admin.statuses_title')">
                @if (count($statusBreakdown) === 0 || $stats['total_customers'] === 0)
                    <p class="text-sm text-gray-400">{{ __('dashboard.admin.statuses_empty') }}</p>
                @else
                    <div class="space-y-3">
                        @foreach ($statusBreakdown as $item)
                            <div>
                                <div class="mb-1 flex items-center justify-between text-xs">
                                    <span class="flex items-center gap-1.5 font-medium text-gray-700">
                                        <span class="h-2 w-2 rounded-full" style="background-color: {{ $item['color'] }}"></span>
                                        {{ $item['name'] }}
                                    </span>
                                    <span class="text-gray-500">{{ fa($item['count']) }} ({{ fa($item['percent']) }}٪)</span>
                                </div>
                                <div class="h-2 w-full overflow-hidden rounded-full bg-gray-100">
                                    <div class="h-full rounded-full transition-all" style="width: {{ min(100, $item['percent']) }}%; background-color: {{ $item['color'] }}"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>

        {{-- عملکرد تیم و وضعیت سامانه --}}
        <div class="grid gap-6 xl:grid-cols-3">
            <div class="xl:col-span-2">
                <x-card :title="__('dashboard.admin.team_title', ['month' => $monthLabel])" :padding="false">
                    @if ($team->isEmpty())
                        <x-empty-state icon="users" :title="__('dashboard.admin.team_empty')" :description="__('dashboard.admin.team_empty_desc')" />
                    @else
                        <x-table :cols="6">
                            <x-slot:head>
                                <th class="th">{{ __('reports.columns.agent') }}</th>
                                <th class="th">{{ __('reports.columns.active') }}</th>
                                <th class="th">{{ __('reports.columns.calls') }}</th>
                                <th class="th">{{ __('reports.columns.success') }}</th>
                                <th class="th">{{ __('reports.columns.sales') }}</th>
                                <th class="th">{{ __('reports.columns.target_percent') }}</th>
                            </x-slot:head>

                            @foreach ($team as $row)
                                <tr>
                                    <td class="td font-medium text-gray-800">{{ $row['name'] }}</td>
                                    <td class="td text-gray-600">{{ fa($row['active_customers']) }}</td>
                                    <td class="td text-gray-600">{{ fa($row['calls']) }}</td>
                                    <td class="td text-emerald-700">{{ fa($row['successful_calls']) }}</td>
                                    <td class="td font-semibold text-gray-900">{{ fa($row['sales']) }}</td>
                                    <td class="td w-36">
                                        @if ($row['monthly_target'] > 0)
                                            <div class="flex items-center gap-2">
                                                <div class="h-2 flex-1 overflow-hidden rounded-full bg-gray-100">
                                                    <div class="h-full rounded-full {{ $row['target_percent'] >= 100 ? 'bg-emerald-500' : 'bg-indigo-500' }}" style="width: {{ min(100, $row['target_percent']) }}%"></div>
                                                </div>
                                                <span class="text-xs text-gray-600">{{ fa($row['target_percent']) }}٪</span>
                                            </div>
                                        @else
                                            <span class="text-xs text-gray-300">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </x-table>

                        @can('reports.view')
                            <div class="border-t border-gray-100 px-4 py-3 text-end">
                                <a href="{{ route('admin.reports') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-700">{{ __('dashboard.admin.team_all') }} ←</a>
                            </div>
                        @endcan
                    @endif
                </x-card>
            </div>

            <x-card :title="__('dashboard.admin.system_title')">
                <ul class="divide-y divide-gray-100 text-sm">
                    <li class="flex items-center justify-between py-2.5 first:pt-0">
                        <span class="text-gray-600">{{ __('dashboard.admin.active_agents') }}</span>
                        <span class="font-semibold text-gray-900">{{ fa($highlights['active_agents']) }}</span>
                    </li>
                    <li class="flex items-center justify-between py-2.5">
                        <span class="text-gray-600">{{ __('dashboard.admin.wants_visit') }}</span>
                        <x-badge color="green">{{ fa($highlights['wants_visit']) }}</x-badge>
                    </li>
                    <li class="flex items-center justify-between py-2.5">
                        <span class="text-gray-600">{{ __('dashboard.admin.wants_link') }}</span>
                        <x-badge color="sky">{{ fa($highlights['wants_link']) }}</x-badge>
                    </li>
                    <li class="flex items-center justify-between py-2.5">
                        <span class="text-gray-600">{{ __('dashboard.admin.missing_crm') }}</span>
                        <x-badge :color="$highlights['missing_from_source'] > 0 ? 'red' : 'gray'">{{ fa($highlights['missing_from_source']) }}</x-badge>
                    </li>
                    <li class="py-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-gray-600">{{ __('dashboard.admin.sms_week') }}</span>
                            <a href="{{ route('admin.logs.messages') }}" class="text-xs text-indigo-600 hover:text-indigo-700">{{ __('ui.nav.message_logs') }}</a>
                        </div>
                        <p class="mt-1 text-xs text-gray-500">
                            {{ __('dashboard.admin.sms_sent_failed', ['sent' => fa($highlights['sms_week_sent']), 'failed' => fa($highlights['sms_week_failed'])]) }}
                        </p>
                    </li>
                    <li class="py-2.5 last:pb-0">
                        <div class="flex items-center justify-between">
                            <span class="text-gray-600">{{ __('dashboard.admin.last_sync') }}</span>
                            <a href="{{ route('admin.imports') }}" class="text-xs text-indigo-600 hover:text-indigo-700">{{ __('ui.nav.imports') }}</a>
                        </div>
                        <p class="mt-1 text-xs text-gray-500">
                            @if ($lastSync)
                                {{ jdatetime($lastSync->started_at) }}
                                · <span class="{{ $lastSync->status === 'success' ? 'text-emerald-600' : 'text-red-600' }}">{{ __('crm.sync.statuses.'.$lastSync->status) }}</span>
                            @else
                                {{ __('dashboard.admin.never_synced') }}
                            @endif
                        </p>
                    </li>
                </ul>
            </x-card>
        </div>
    </div>
@endsection
