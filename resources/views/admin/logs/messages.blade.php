@extends('layouts.app')

@section('title', __('messaging.logs.title'))
@section('heading', __('messaging.logs.title'))
@section('subheading', __('messaging.logs.subtitle'))

@section('content')
    <div class="space-y-6">
        <div class="grid gap-4 sm:grid-cols-3">
            <x-stat-card :label="__('messaging.logs.stats.total')" :value="$stats['total']" icon="chat" tone="indigo" />
            <x-stat-card :label="__('messaging.logs.stats.sent')" :value="$stats['sent']" icon="check-circle" tone="green" />
            <x-stat-card :label="__('messaging.logs.stats.failed')" :value="$stats['failed']" icon="exclamation" tone="red" />
        </div>

        <x-card :padding="false">
            <form method="GET" action="{{ route('admin.logs.messages') }}" class="grid gap-3 border-b border-gray-100 p-4 sm:grid-cols-2 lg:grid-cols-5">
                <div class="lg:col-span-2">
                    <label class="label" for="l-q">{{ __('messaging.logs.filters.search') }}</label>
                    <input id="l-q" type="search" name="q" value="{{ $filters['q'] }}" class="input" placeholder="{{ __('messaging.logs.filters.search_placeholder') }}" x-digits>
                </div>
                <div>
                    <label class="label" for="l-channel">{{ __('messaging.logs.filters.channel') }}</label>
                    <select id="l-channel" name="channel" class="input" onchange="this.form.submit()">
                        <option value="">{{ __('messaging.logs.filters.all') }}</option>
                        @foreach (['sms', 'rubika'] as $channel)
                            <option value="{{ $channel }}" @selected($filters['channel'] === $channel)>{{ __('messaging.channels.'.$channel) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="l-status">{{ __('messaging.logs.filters.status') }}</label>
                    <select id="l-status" name="status" class="input" onchange="this.form.submit()">
                        <option value="">{{ __('messaging.logs.filters.all') }}</option>
                        @foreach (['sent', 'failed', 'queued'] as $status)
                            <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ __('messaging.statuses.'.$status) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="l-user">{{ __('messaging.logs.filters.agent') }}</label>
                    <select id="l-user" name="user" class="input" onchange="this.form.submit()">
                        <option value="">{{ __('messaging.logs.filters.all') }}</option>
                        @foreach ($agents as $agent)
                            <option value="{{ $agent->id }}" @selected($filters['user'] === (string) $agent->id)>{{ $agent->name }}</option>
                        @endforeach
                    </select>
                </div>
                @if ($hasFilters)
                    <div class="sm:col-span-2 lg:col-span-5">
                        <x-button :href="route('admin.logs.messages')" variant="ghost" size="sm">{{ __('messaging.logs.filters.clear') }}</x-button>
                    </div>
                @endif
            </form>

            @if ($logs->isEmpty())
                <x-empty-state icon="chat" :title="__('messaging.logs.empty_title')" :description="__('messaging.logs.empty_description')" />
            @else
                <x-table :cols="6">
                    <x-slot:head>
                        <th class="th">{{ __('messaging.logs.columns.time') }}</th>
                        <th class="th">{{ __('messaging.logs.columns.customer') }}</th>
                        <th class="th">{{ __('messaging.logs.columns.channel') }}</th>
                        <th class="th">{{ __('messaging.logs.columns.status') }}</th>
                        <th class="th">{{ __('messaging.logs.columns.agent') }}</th>
                        <th class="th">{{ __('messaging.logs.columns.detail') }}</th>
                    </x-slot:head>

                    @foreach ($logs as $log)
                        <tr>
                            <td class="td text-xs text-gray-600">{{ jdatetime($log->created_at) }}</td>
                            <td class="td">
                                <p class="font-medium text-gray-800">{{ $log->customer?->full_name ?? '—' }}</p>
                                <p class="text-xs text-gray-400" dir="ltr">{{ $log->customer ? fa($log->customer->phone) : '' }}</p>
                            </td>
                            <td class="td text-gray-600">{{ __('messaging.channels.'.$log->channel) }}</td>
                            <td class="td">
                                <x-badge :color="$log->status === 'sent' ? 'green' : ($log->status === 'failed' ? 'red' : 'amber')" dot>
                                    {{ __('messaging.statuses.'.$log->status) }}
                                </x-badge>
                            </td>
                            <td class="td text-gray-600">{{ $log->user?->name ?? __('messaging.logs.system') }}</td>
                            <td class="td max-w-xs text-xs {{ $log->error ? 'text-red-600' : 'text-gray-400' }}">
                                {{ $log->error ?? ($log->provider_ref ? '#'.$log->provider_ref : '—') }}
                            </td>
                        </tr>
                    @endforeach
                </x-table>

                {{ $logs->links('pagination.pigir') }}
            @endif
        </x-card>
    </div>
@endsection
