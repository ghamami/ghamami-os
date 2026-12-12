@extends('layouts.app')

@section('title', __('activity.title'))
@section('heading', __('activity.title'))
@section('subheading', __('activity.subtitle'))

@section('content')
    <div class="space-y-6">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-stat-card :label="__('activity.stats.total')" :value="$stats['total']" icon="clipboard" tone="indigo" />
            <x-stat-card :label="__('activity.stats.calls')" :value="$stats['calls']" icon="phone" tone="green" />
            <x-stat-card :label="__('activity.stats.assignments')" :value="$stats['assignments']" icon="shuffle" tone="amber" />
            <x-stat-card :label="__('activity.stats.pool_moves')" :value="$stats['pool_moves']" icon="inbox" tone="indigo" />
        </div>

        <x-card :padding="false">
            <form method="GET" action="{{ route('admin.logs.activities') }}" class="grid gap-3 border-b border-gray-100 p-4 sm:grid-cols-2 lg:grid-cols-6">
                <div class="lg:col-span-2">
                    <label class="label" for="a-q">{{ __('activity.filters.search') }}</label>
                    <input id="a-q" type="search" name="q" value="{{ $filters['q'] }}" class="input"
                           placeholder="{{ __('activity.filters.search_placeholder') }}" x-digits>
                </div>

                <div>
                    <label class="label" for="a-action">{{ __('activity.filters.action') }}</label>
                    <select id="a-action" name="action" class="input" onchange="this.form.submit()">
                        <option value="">{{ __('activity.filters.all') }}</option>
                        @foreach ($actions as $action)
                            <option value="{{ $action }}" @selected($filters['action'] === $action)>{{ __('activity.actions.'.$action) }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="label" for="a-user">{{ __('activity.filters.user') }}</label>
                    <select id="a-user" name="user" class="input" onchange="this.form.submit()">
                        <option value="">{{ __('activity.filters.all') }}</option>
                        <option value="system" @selected($filters['user'] === 'system')>{{ __('activity.filters.system_only') }}</option>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}" @selected($filters['user'] === (string) $user->id)>{{ $user->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="label" for="a-from">{{ __('activity.filters.from') }}</label>
                    <input id="a-from" type="date" name="from" value="{{ $filters['from'] }}" class="input" dir="ltr">
                </div>

                <div>
                    <label class="label" for="a-to">{{ __('activity.filters.to') }}</label>
                    <input id="a-to" type="date" name="to" value="{{ $filters['to'] }}" class="input" dir="ltr">
                </div>

                <div class="flex items-center justify-end gap-2 sm:col-span-2 lg:col-span-6">
                    @if ($hasFilters)
                        <x-button :href="route('admin.logs.activities')" variant="ghost" size="sm">{{ __('activity.filters.clear') }}</x-button>
                    @endif
                    <x-button type="submit" size="sm">{{ __('activity.filters.apply') }}</x-button>
                </div>
            </form>

            @if (count($rows) === 0)
                <x-empty-state icon="clipboard" :title="__('activity.empty_title')" :description="__('activity.empty_description')" />
            @else
                <x-table :cols="7">
                    <x-slot:head>
                        <th class="th">{{ __('activity.columns.time') }}</th>
                        <th class="th">{{ __('activity.columns.action') }}</th>
                        <th class="th">{{ __('activity.columns.actor') }}</th>
                        <th class="th">{{ __('activity.columns.ip') }}</th>
                        <th class="th">{{ __('activity.columns.subject') }}</th>
                        <th class="th">{{ __('activity.columns.customer') }}</th>
                        <th class="th">{{ __('activity.columns.detail') }}</th>
                    </x-slot:head>

                    @foreach ($rows as $row)
                        <tr>
                            <td class="td text-xs text-gray-600">
                                <p>{{ $row['at'] }}</p>
                                <p class="text-[11px] text-gray-400">{{ $row['ago'] }}</p>
                            </td>
                            <td class="td">
                                <x-badge :color="$row['action_color']" dot>{{ $row['action_label'] }}</x-badge>
                            </td>
                            <td class="td text-gray-700">{{ $row['actor'] }}</td>
                            <td class="td text-xs text-gray-500" dir="ltr">{{ $row['ip_address'] ?? '—' }}</td>
                            <td class="td text-xs text-gray-600">{{ $row['subject'] ?? '—' }}</td>
                            <td class="td">
                                @if ($row['customer_phone'])
                                    <p class="font-medium text-gray-800">{{ $row['customer_name'] ?? __('crm.customers.unnamed') }}</p>
                                    <p class="text-xs text-gray-400" dir="ltr">{{ fa($row['customer_phone']) }}</p>
                                @else
                                    <span class="text-gray-300">{{ __('activity.no_customer') }}</span>
                                @endif
                            </td>
                            <td class="td text-sm text-gray-600">{{ $row['detail'] }}</td>
                        </tr>
                    @endforeach
                </x-table>

                {{ $logs->links('pagination.pigir') }}
            @endif
        </x-card>
    </div>
@endsection
