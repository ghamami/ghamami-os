@extends('layouts.app')

@section('title', __('pool.pool.title'))
@section('heading', __('pool.pool.title'))
@section('subheading', __('pool.pool.subtitle'))

@section('actions')
    @can('customers.view_own')
        <x-button :href="route('agent.customers')" variant="secondary">
            <x-icon name="users" class="h-4 w-4" />
            {{ __('pool.pool.go_my_customers') }}
        </x-button>
    @endcan
@endsection

@section('content')
    @php
        $claimConfig = $config + [
            'pageIds' => collect($rows)->pluck('id')->all(),
            'limitMessage' => __('pool.pool.limit_hint', ['n' => ':n']),
        ];
    @endphp

    <div class="space-y-6" x-data="poolClaim(@js($claimConfig))">
        <div class="grid gap-4 sm:grid-cols-3">
            <x-stat-card :label="__('pool.pool.stats.pool')" :value="$poolSize" icon="inbox" tone="indigo" />
            <x-stat-card :label="__('pool.pool.stats.mine')" :value="$used.' / '.$cap" icon="users" tone="amber" />
            <x-stat-card :label="__('pool.pool.stats.remaining')" :value="$remaining" icon="check-circle" :tone="$remaining > 0 ? 'green' : 'red'" />
        </div>

        @if ($remaining <= 0)
            <div class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                <x-icon name="exclamation" class="mt-0.5 h-5 w-5 shrink-0" />
                <p>{{ __('pool.pool.capacity_full') }}</p>
            </div>
        @else
            <p class="text-xs text-gray-500">{{ __('pool.pool.capacity_note', ['cap' => fa($cap)]) }}</p>
        @endif

        <x-card :padding="false">
            <form method="GET" action="{{ route('agent.pool') }}" class="grid gap-3 border-b border-gray-100 p-4 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <label class="label" for="p-q">{{ __('pool.pool.filters.search') }}</label>
                    <input id="p-q" type="search" name="q" value="{{ $filters['q'] }}" class="input" placeholder="{{ __('pool.pool.filters.search_placeholder') }}">
                </div>
                <div>
                    <label class="label" for="p-grade">{{ __('pool.pool.filters.grade') }}</label>
                    <select id="p-grade" name="grade" class="input" onchange="this.form.submit()">
                        <option value="">{{ __('pool.pool.filters.all') }}</option>
                        <option value="none" @selected($filters['grade'] === 'none')>{{ __('pool.pool.filters.none') }}</option>
                        @foreach ($grades as $grade)
                            <option value="{{ $grade->id }}" @selected($filters['grade'] === (string) $grade->id)>{{ $grade->title }}</option>
                        @endforeach
                    </select>
                </div>
                @if ($hasFilters)
                    <div class="sm:col-span-3">
                        <x-button :href="route('agent.pool')" variant="ghost" size="sm">{{ __('pool.pool.filters.clear') }}</x-button>
                    </div>
                @endif
            </form>

            @if (count($rows) === 0)
                <x-empty-state icon="inbox" :title="__('pool.pool.empty_title')" :description="__('pool.pool.empty_description')" />
            @else
                <x-table :cols="5">
                    <x-slot:head>
                        <th class="th w-10"></th>
                        <th class="th">{{ __('pool.pool.columns.name') }}</th>
                        <th class="th">{{ __('pool.pool.columns.grade') }}</th>
                        <th class="th">{{ __('pool.pool.columns.phone') }}</th>
                        <th class="th"></th>
                    </x-slot:head>

                    @foreach ($rows as $row)
                        <tr class="transition hover:bg-gray-50/60" :class="isSelected({{ $row['id'] }}) ? 'bg-indigo-50/40' : ''">
                            <td class="td w-10">
                                <input type="checkbox" class="h-4 w-4 rounded border-gray-300 text-indigo-600"
                                       :checked="isSelected({{ $row['id'] }})" :disabled="limit === 0 && !isSelected({{ $row['id'] }})"
                                       x-on:change="toggle({{ $row['id'] }})">
                            </td>
                            <td class="td font-medium text-gray-800">{{ $row['name'] ?? __('pool.pool.unnamed') }}</td>
                            <td class="td">
                                @if ($row['grade'])
                                    <x-badge color="indigo">{{ $row['grade'] }}</x-badge>
                                @else
                                    <span class="text-gray-300">—</span>
                                @endif
                            </td>
                            <td class="td text-gray-400" dir="ltr" title="{{ __('pool.pool.phone_hint') }}">{{ fa($row['masked_phone']) }}</td>
                            <td class="td">
                                @can('pool.claim')
                                    <x-button size="sm" x-on:click="claim([{{ $row['id'] }}])" x-bind:disabled="busy || limit === 0">
                                        {{ __('pool.pool.claim') }}
                                    </x-button>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </x-table>

                {{ $customers->links('pagination.pigir') }}
            @endif
        </x-card>

        {{-- نوار برداشت گروهی --}}
        <div
            x-show="count > 0"
            x-cloak
            x-transition
            class="fixed inset-x-0 bottom-4 z-40 mx-auto flex w-[calc(100%-2rem)] max-w-xl flex-wrap items-center gap-3 rounded-2xl border border-gray-200 bg-white px-4 py-3 shadow-float"
        >
            <p class="text-sm font-medium text-gray-800">
                <span x-fa-text="count"></span> {{ __('pool.pool.selected', ['n' => '']) }}
            </p>
            @can('pool.claim')
                <x-button size="sm" x-on:click="claim(selected)" x-bind:disabled="busy" class="ms-auto">{{ __('pool.pool.claim_selected') }}</x-button>
            @endcan
            <x-button size="sm" variant="ghost" x-on:click="clear()">{{ __('pool.pool.clear_selection') }}</x-button>
        </div>
    </div>
@endsection
