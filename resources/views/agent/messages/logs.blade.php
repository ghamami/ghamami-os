@extends('layouts.app')

@section('title', __('messaging.my_logs.title'))
@section('heading', __('messaging.my_logs.title'))
@section('subheading', __('messaging.my_logs.subtitle'))

@section('content')
    <div class="space-y-6">
        <div class="grid gap-4 sm:grid-cols-3">
            <x-stat-card :label="__('messaging.logs.stats.total')" :value="$stats['total']" icon="chat" tone="indigo" />
            <x-stat-card :label="__('messaging.logs.stats.sent')" :value="$stats['sent']" icon="check-circle" tone="green" />
            <x-stat-card :label="__('messaging.logs.stats.failed')" :value="$stats['failed']" icon="exclamation" tone="red" />
        </div>

        <x-card :padding="false">
            <form method="GET" action="{{ route('agent.messages.logs') }}" class="grid gap-3 border-b border-gray-100 p-4 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <label class="label" for="ml-q">{{ __('messaging.logs.filters.search') }}</label>
                    <input id="ml-q" type="search" name="q" value="{{ $filters['q'] }}" class="input"
                           placeholder="{{ __('messaging.logs.filters.search_placeholder') }}" x-digits>
                </div>
                <div>
                    <label class="label" for="ml-status">{{ __('messaging.logs.filters.status') }}</label>
                    <select id="ml-status" name="status" class="input" onchange="this.form.submit()">
                        <option value="">{{ __('messaging.logs.filters.all') }}</option>
                        @foreach (['sent', 'failed', 'queued'] as $st)
                            <option value="{{ $st }}" @selected($filters['status'] === $st)>{{ __('messaging.statuses.'.$st) }}</option>
                        @endforeach
                    </select>
                </div>
                @if ($hasFilters)
                    <div class="sm:col-span-3">
                        @can('messages.logs_own')
                            <x-button :href="route('agent.messages.logs')" variant="ghost" size="sm">{{ __('messaging.logs.filters.clear') }}</x-button>
                        @endcan
                    </div>
                @endif
            </form>

            @if ($logs->isEmpty())
                <x-empty-state icon="chat" :title="__('messaging.my_logs.empty_title')" :description="__('messaging.my_logs.empty_description')" />
            @else
                <x-table :cols="5">
                    <x-slot:head>
                        <th class="th">{{ __('messaging.logs.columns.time') }}</th>
                        <th class="th">{{ __('messaging.logs.columns.customer') }}</th>
                        <th class="th">{{ __('messaging.logs.columns.channel') }}</th>
                        <th class="th">{{ __('messaging.logs.columns.status') }}</th>
                        <th class="th">{{ __('messaging.logs.columns.detail') }}</th>
                    </x-slot:head>

                    @foreach ($logs as $log)
                        <tr>
                            <td class="td text-xs text-gray-600">{{ jdatetime($log->created_at) }}</td>
                            <td class="td">
                                <p class="font-medium text-gray-800">{{ $log->customer?->full_name ?? __('crm.customers.unnamed') }}</p>
                                <p class="line-clamp-2 max-w-md text-xs text-gray-500">{{ $log->body }}</p>
                            </td>
                            <td class="td text-gray-600">{{ __('messaging.channels.'.$log->channel) }}</td>
                            <td class="td">
                                <x-badge :color="$log->status === 'sent' ? 'green' : ($log->status === 'failed' ? 'red' : 'amber')" dot>
                                    {{ __('messaging.statuses.'.$log->status) }}
                                </x-badge>
                            </td>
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
