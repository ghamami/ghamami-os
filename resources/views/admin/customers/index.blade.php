@extends('layouts.app')

@section('title', __('crm.customers.title'))
@section('heading', __('crm.customers.title'))
@section('subheading', __('crm.customers.subtitle'))

@section('actions')
    <div class="flex flex-wrap items-center gap-2">
        <x-button :href="route('admin.imports').'#manual-customer'">
            <x-icon name="plus" class="h-4 w-4" />
            {{ __('crm.customers.add_manual') }}
        </x-button>
        <x-button :href="route('admin.imports')" variant="secondary">
            <x-icon name="upload" class="h-4 w-4" />
            {{ __('crm.customers.go_import') }}
        </x-button>
    </div>
@endsection

@section('content')
    <div class="space-y-6" x-data="customerSelection(@js($selection))">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-stat-card :label="__('crm.customers.stats.total')" :value="$stats['total']" icon="users" tone="indigo" />
            <x-stat-card :label="__('crm.customers.stats.unassigned')" :value="$stats['unassigned']" icon="inbox" tone="amber" />
            <x-stat-card :label="__('crm.customers.stats.from_crm')" :value="$stats['from_crm']" icon="refresh" tone="green" />
            <x-stat-card :label="__('crm.customers.stats.missing')" :value="$stats['missing']" icon="exclamation" tone="red" />
        </div>

        <x-card :padding="false">
            <form method="GET" action="{{ route('admin.customers') }}" class="grid gap-3 border-b border-gray-100 p-4 sm:grid-cols-2 lg:grid-cols-6">
                <div class="lg:col-span-2">
                    <label class="label" for="f-q">{{ __('crm.customers.filters.search') }}</label>
                    <input id="f-q" type="search" name="q" value="{{ $filters['q'] }}" class="input"
                           placeholder="{{ __('crm.customers.filters.search_placeholder') }}" x-digits>
                </div>

                <div>
                    <label class="label" for="f-status">{{ __('crm.customers.filters.status') }}</label>
                    <select id="f-status" name="status" class="input" onchange="this.form.submit()">
                        <option value="">{{ __('crm.customers.filters.all') }}</option>
                        <option value="none" @selected($filters['status'] === 'none')>{{ __('crm.customers.filters.none') }}</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->id }}" @selected($filters['status'] === (string) $status->id)>{{ $status->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="label" for="f-grade">{{ __('crm.customers.filters.grade') }}</label>
                    <select id="f-grade" name="grade" class="input" onchange="this.form.submit()">
                        <option value="">{{ __('crm.customers.filters.all') }}</option>
                        <option value="none" @selected($filters['grade'] === 'none')>{{ __('crm.customers.filters.none') }}</option>
                        @foreach ($grades as $grade)
                            <option value="{{ $grade->id }}" @selected($filters['grade'] === (string) $grade->id)>{{ $grade->title }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="label" for="f-source">{{ __('crm.customers.filters.source') }}</label>
                    <select id="f-source" name="source" class="input" onchange="this.form.submit()">
                        <option value="">{{ __('crm.customers.filters.all') }}</option>
                        @foreach (['crm', 'import', 'manual', 'sekan'] as $source)
                            <option value="{{ $source }}" @selected($filters['source'] === $source)>{{ __('crm.customers.sources.'.$source) }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="label" for="f-assignment">{{ __('crm.customers.filters.assignment') }}</label>
                    <select id="f-assignment" name="assignment" class="input" onchange="this.form.submit()">
                        <option value="all">{{ __('crm.customers.filters.all') }}</option>
                        <option value="unassigned" @selected($filters['assignment'] === 'unassigned')>{{ __('crm.customers.filters.unassigned') }}</option>
                        <option value="assigned" @selected($filters['assignment'] === 'assigned')>{{ __('crm.customers.filters.assigned') }}</option>
                    </select>
                </div>

                <div class="flex flex-wrap items-center gap-4 sm:col-span-2 lg:col-span-6">
                    <label class="flex cursor-pointer items-center gap-2 text-sm text-gray-600">
                        <input type="checkbox" name="missing" value="1" class="h-4 w-4 rounded border-gray-300 text-indigo-600"
                               @checked($filters['missing']) onchange="this.form.submit()">
                        {{ __('crm.customers.filters.missing') }}
                    </label>

                    <div class="ms-auto flex items-center gap-2">
                        @if ($hasFilters)
                            <x-button :href="route('admin.customers')" variant="ghost" size="sm">{{ __('crm.customers.filters.clear') }}</x-button>
                        @endif
                        <x-button type="submit" size="sm">{{ __('crm.customers.filters.apply') }}</x-button>
                    </div>
                </div>
            </form>

            @if ($customers->isEmpty())
                <x-empty-state icon="users" :title="__('crm.customers.empty_title')" :description="__('crm.customers.empty_description')" />
            @else
                <x-table :cols="8">
                    <x-slot:head>
                        <th class="th w-10">
                            <input type="checkbox" class="h-4 w-4 rounded border-gray-300 text-indigo-600"
                                   x-on:change="toggleAll()" :checked="allSelected" aria-label="{{ __('work.assign.select_all') }}">
                        </th>
                        <th class="th">{{ __('crm.customers.columns.name') }}</th>
                        <th class="th">{{ __('crm.customers.columns.phone') }}</th>
                        <th class="th">{{ __('crm.customers.columns.grade') }}</th>
                        <th class="th">{{ __('crm.customers.columns.status') }}</th>
                        <th class="th">{{ __('crm.customers.columns.agent') }}</th>
                        <th class="th">{{ __('crm.customers.columns.source') }}</th>
                        <th class="th">{{ __('crm.customers.columns.sync') }}</th>
                    </x-slot:head>

                    @foreach ($customers as $customer)
                        <tr class="transition hover:bg-gray-50/60" :class="selected.includes({{ $customer->id }}) ? 'bg-indigo-50/40' : ''">
                            <td class="td w-10">
                                <input type="checkbox" class="h-4 w-4 rounded border-gray-300 text-indigo-600"
                                       :checked="selected.includes({{ $customer->id }})" x-on:change="toggle({{ $customer->id }})">
                            </td>
                            <td class="td font-medium text-gray-800">
                                {{ $customer->full_name ?? __('crm.customers.unnamed') }}
                                @if ($customer->accounting_ref)
                                    <span class="ms-1 text-xs font-normal text-gray-400">{{ $customer->accounting_ref }}</span>
                                @endif
                            </td>
                            <td class="td text-gray-600" dir="ltr">{{ fa($customer->phone) }}</td>
                            <td class="td">
                                @if ($customer->grade)
                                    <x-badge color="indigo">{{ $customer->grade->title }}</x-badge>
                                @elseif ($customer->grade_id)
                                    <x-badge color="gray">#{{ fa($customer->grade_id) }}</x-badge>
                                @else
                                    <span class="text-gray-300">—</span>
                                @endif
                            </td>
                            <td class="td">
                                @if ($customer->status)
                                    <x-badge :hex="$customer->status->color" dot>{{ $customer->status->name }}</x-badge>
                                @else
                                    <span class="text-gray-300">—</span>
                                @endif
                            </td>
                            <td class="td text-gray-600">
                                {{ $customer->assignee?->name ?? __('crm.customers.unassigned_label') }}
                            </td>
                            <td class="td">
                                <x-badge :color="match ($customer->source) {
                                    'crm' => 'sky',
                                    'import' => 'violet',
                                    'sekan' => 'amber',
                                    default => 'gray',
                                }">
                                    {{ __('crm.customers.sources.'.$customer->source) }}
                                </x-badge>
                            </td>
                            <td class="td">
                                <div class="flex flex-wrap gap-1">
                                    @if ($customer->external_id)
                                        <x-badge color="green" dot>CRM</x-badge>
                                    @endif

                                    @if ($customer->sekan_bid)
                                        <x-badge color="amber" dot>سکان</x-badge>
                                    @endif

                                    @if ($customer->missing_from_source)
                                        <x-badge color="red" dot>{{ __('crm.customers.missing_badge') }}</x-badge>
                                    @endif

                                    @if (! $customer->external_id && ! $customer->sekan_bid && ! $customer->missing_from_source)
                                        <span class="text-gray-300">—</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-table>

                {{ $customers->links('pagination.pigir') }}
            @endif
        </x-card>

        {{-- نوار عملیات گروهی (وقتی مشتری انتخاب شده) --}}
        <div
            x-show="count > 0"
            x-cloak
            x-transition
            class="fixed inset-x-0 bottom-4 z-40 mx-auto flex w-[calc(100%-2rem)] max-w-3xl flex-wrap items-center gap-3 rounded-2xl border border-gray-200 bg-white px-4 py-3 shadow-float"
        >
            <p class="text-sm font-medium text-gray-800">
                <span x-fa-text="count"></span> {{ __('work.assign.selected', ['n' => '']) }}
            </p>

            @if ($agents->isEmpty())
                <p class="text-xs text-amber-700">{{ __('work.assign.no_agents') }}</p>
            @else
                <select x-model="agentId" class="input !w-auto min-w-[10rem] flex-1">
                    <option value="">{{ __('work.assign.choose_agent') }}</option>
                    @foreach ($agents as $agent)
                        <option value="{{ $agent->id }}">{{ $agent->name }}</option>
                    @endforeach
                </select>
                <x-button size="sm" x-on:click="assign()" x-bind:disabled="!agentId || busy">{{ __('work.assign.assign_btn') }}</x-button>
            @endif

            <x-button size="sm" variant="secondary" x-on:click="release()" x-bind:disabled="busy">{{ __('work.assign.release_btn') }}</x-button>
            <x-button size="sm" variant="ghost" x-on:click="clear()">{{ __('work.assign.clear') }}</x-button>
        </div>
    </div>
@endsection
