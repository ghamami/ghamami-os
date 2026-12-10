@extends('layouts.app')

@section('title', __('dashboard.agent.title'))
@section('heading', __('dashboard.agent.title'))
@section('subheading', __('dashboard.agent.greeting', ['name' => auth()->user()->name, 'month' => $monthLabel]))

@section('actions')
    <div class="flex flex-wrap items-center gap-2">
        @can('pool.claim')
            <x-button :href="route('agent.pool')" variant="secondary" size="sm">
                <x-icon name="inbox" class="h-4 w-4" />
                {{ __('dashboard.agent.go_pool') }}
            </x-button>
        @endcan
        @can('customers.view_own')
            <x-button :href="route('agent.customers')" size="sm">
                <x-icon name="users" class="h-4 w-4" />
                {{ __('dashboard.agent.go_customers') }}
            </x-button>
        @endcan
    </div>
@endsection

@section('content')
    <div class="space-y-6">
        @if ($expiredCount > 0)
            <div class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                <x-icon name="exclamation" class="mt-0.5 h-5 w-5 shrink-0" />
                <p>{{ __('pool.expired_notice', ['count' => fa($expiredCount), 'days' => fa(config('pigir.idle_notice_days'))]) }}</p>
            </div>
        @endif

        {{-- کارت‌های آمار --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-stat-card :label="__('dashboard.agent.stats.today_calls')" :value="$stats['today_calls']" icon="phone" tone="indigo" />
            <x-stat-card :label="__('dashboard.agent.stats.active_customers')" :value="$stats['active_customers'].' / '.$stats['cap']" icon="users" tone="amber" />
            <x-stat-card :label="__('dashboard.agent.stats.urgent_followups')" :value="$stats['overdue_followups'] + $stats['today_followups']" icon="calendar" :tone="$stats['overdue_followups'] > 0 ? 'red' : 'green'" />
            <x-stat-card :label="__('dashboard.agent.stats.month_sales', ['month' => $monthLabel])" :value="$stats['month_sales']" icon="trophy" tone="green" />
        </div>

        {{-- هدف ماهانه و رتبه‌بندی --}}
        <x-card :title="__('dashboard.agent.target_card')">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="min-w-0 flex-1 space-y-2">
                    @if ($stats['monthly_target'] > 0)
                        <div class="flex items-center justify-between text-sm">
                            <span class="font-medium text-gray-800">
                                {{ __('dashboard.agent.target_progress', ['sales' => fa($stats['month_sales']), 'target' => fa($stats['monthly_target'])]) }}
                            </span>
                            <span class="font-bold {{ $stats['target_percent'] >= 100 ? 'text-emerald-600' : 'text-indigo-600' }}">
                                {{ fa($stats['target_percent']) }}٪
                            </span>
                        </div>
                        <div class="h-3 w-full overflow-hidden rounded-full bg-gray-100">
                            <div class="h-full rounded-full transition-all {{ $stats['target_percent'] >= 100 ? 'bg-emerald-500' : 'bg-indigo-600' }}" style="width: {{ min(100, $stats['target_percent']) }}%"></div>
                        </div>
                    @else
                        <p class="text-sm text-gray-500">{{ __('dashboard.agent.target_unset') }}</p>
                    @endif

                    <div class="flex flex-wrap items-center gap-x-5 gap-y-1 pt-1 text-xs text-gray-500">
                        <span>{{ __('dashboard.agent.month_calls') }}: <strong class="text-gray-700">{{ fa($stats['month_calls']) }}</strong></span>
                        <span>{{ __('dashboard.agent.month_success') }}: <strong class="text-emerald-700">{{ fa($stats['month_success']) }}</strong></span>
                        <span>{{ __('dashboard.agent.conversion') }}: <strong class="text-gray-700">{{ fa($stats['conversion_rate']) }}٪</strong></span>
                        <span>{{ __('dashboard.agent.capacity') }}: <strong class="text-gray-700">{{ __('dashboard.agent.capacity_val', ['rem' => fa($stats['remaining']), 'cap' => fa($stats['cap'])]) }}</strong></span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @can('leaderboard.view')
                        @if ($rank)
                            <x-badge color="amber">{{ __('dashboard.agent.rank_badge', ['rank' => fa($rank), 'total' => fa($totalAgents)]) }}</x-badge>
                        @endif
                        <x-button :href="route('agent.leaderboard')" variant="secondary" size="sm">
                            <x-icon name="trophy" class="h-4 w-4" />
                            {{ __('dashboard.agent.view_leaderboard') }}
                        </x-button>
                    @endcan
                </div>
            </div>

            @if ($stats['wants_link'] > 0)
                <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-sky-50 px-4 py-2.5 text-xs text-sky-800">
                    <span>{{ __('dashboard.agent.links_waiting', ['n' => fa($stats['wants_link'])]) }}</span>
                    @can('messages.send')
                        <a href="{{ route('agent.bulk') }}" class="font-semibold text-sky-700 hover:text-sky-900">{{ __('dashboard.agent.go_bulk') }} ←</a>
                    @endcan
                </div>
            @endif
        </x-card>

        {{-- پیگیری‌های فوری و نمودار ۱۴ روزه --}}
        <div class="grid gap-6 xl:grid-cols-3">
            @can('followups.view')
            <div class="xl:col-span-2">
                <x-card :title="__('dashboard.agent.urgent_title')" :padding="false">
                    @if ($urgentFollowups->isEmpty())
                        <x-empty-state icon="check-circle" :title="__('dashboard.agent.urgent_empty_title')" :description="__('dashboard.agent.urgent_empty_desc')" />
                    @else
                        <ul class="divide-y divide-gray-50">
                            @foreach ($urgentFollowups as $item)
                                <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-medium text-gray-800">{{ $item['name'] ?? __('work.my_customers.unnamed') }}</span>
                                            @if ($item['grade'])
                                                <x-badge color="indigo">{{ $item['grade'] }}</x-badge>
                                            @endif
                                            <x-badge :color="$item['state'] === 'overdue' ? 'red' : 'amber'" dot>
                                                {{ $item['state'] === 'overdue' ? __('dashboard.agent.overdue') : __('dashboard.agent.today') }}
                                            </x-badge>
                                        </div>
                                        <p class="mt-1 text-xs text-gray-500">
                                            @if ($item['phone'])
                                                <a href="tel:{{ $item['phone'] }}" class="hover:text-indigo-600" dir="ltr">{{ fa($item['phone']) }}</a>
                                                <span class="mx-1 text-gray-300">·</span>
                                            @endif
                                            <span>{{ $item['due_label'] }}</span>
                                        </p>
                                        @if ($item['note'])
                                            <p class="mt-1 line-clamp-1 text-xs text-gray-500">{{ $item['note'] }}</p>
                                        @endif
                                    </div>
                                    <x-button :href="route('agent.followups')" size="sm" variant="secondary">
                                        <x-icon name="phone" class="h-4 w-4" />
                                        {{ __('work.followups.open') }}
                                    </x-button>
                                </li>
                            @endforeach
                        </ul>

                        <div class="border-t border-gray-100 px-5 py-3 text-end">
                            <a href="{{ route('agent.followups') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-700">{{ __('dashboard.agent.urgent_all') }} ←</a>
                        </div>
                    @endif
                </x-card>
            </div>
            @endcan

            <x-card :title="__('dashboard.agent.statuses_title')">
                @if (count($statusBreakdown) === 0 || collect($statusBreakdown)->sum('count') === 0)
                    <p class="text-sm text-gray-400">{{ __('dashboard.agent.statuses_empty') }}</p>
                @else
                    <div class="space-y-3">
                        @foreach ($statusBreakdown as $item)
                            @if ($item['count'] > 0)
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
                            @endif
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>

        <x-card :title="__('dashboard.agent.trend_title')">
            @include('partials.daily-chart', ['trend' => $trend, 'trendMax' => $trendMax])
        </x-card>
    </div>
@endsection
