@extends('layouts.app')

@section('title', __('issues.agent.title'))
@section('heading', __('issues.agent.title'))
@section('subheading', __('issues.agent.subtitle'))

@section('content')
    @php
        $reporterConfig = [
            'storeUrl' => $config['storeUrl'],
            'pageIds' => $config['pageIds'],
            'defaultSiteId' => $sites->first()?->id,
        ];
    @endphp

    <div class="space-y-6" x-data="siteIssueReporter(@js($reporterConfig))">
        <div class="flex items-start gap-2.5 rounded-xl border border-indigo-100 bg-indigo-50/60 px-4 py-3 text-xs text-indigo-800">
            <x-icon name="info" class="mt-0.5 h-4 w-4 shrink-0" />
            <p>{{ __('issues.agent.privacy_note') }}</p>
        </div>

        <div class="grid gap-6 xl:grid-cols-3">
            {{-- انتخاب مشتری‌ها (بدون نمایش شماره موبایل، با جستجو در همه‌ی اطلاعات) --}}
            <div class="xl:col-span-2">
                <x-card :padding="false">
                    <form method="GET" action="{{ route('agent.issues') }}" class="flex flex-wrap items-end gap-3 border-b border-gray-100 p-4">
                        <div class="min-w-[14rem] flex-1">
                            <label class="label" for="is-q">{{ __('issues.agent.search_label') }}</label>
                            <input id="is-q" type="search" name="q" value="{{ $filters['q'] }}" class="input"
                                   placeholder="{{ __('issues.agent.search_placeholder') }}" x-digits>
                        </div>

                        @if ($filters['site'] !== '')
                            <input type="hidden" name="site" value="{{ $filters['site'] }}">
                        @endif

                        <div class="flex items-center gap-2">
                            @if ($hasFilters)
                                @can('issues.report')
                                    <x-button :href="route('agent.issues')" variant="ghost" size="sm">{{ __('issues.agent.clear_filter') }}</x-button>
                                @endcan
                            @endif
                            @can('issues.report')
                                <x-button type="submit" size="sm">{{ __('issues.agent.apply_filter') }}</x-button>
                            @endcan
                        </div>
                    </form>

                    @if (count($rows) === 0)
                        <x-empty-state icon="users" :title="__('issues.agent.empty_title')" :description="__('issues.agent.empty_description')" />
                    @else
                        <x-table :cols="5">
                            <x-slot:head>
                                <th class="th w-10">
                                    <input type="checkbox" class="h-4 w-4 rounded border-gray-300 text-indigo-600"
                                           x-on:change="toggleAll()" :checked="allSelected">
                                </th>
                                <th class="th">{{ __('issues.agent.columns.customer') }}</th>
                                <th class="th">{{ __('issues.agent.columns.code') }}</th>
                                <th class="th">{{ __('issues.agent.columns.grade') }}</th>
                                <th class="th">{{ __('issues.agent.columns.status') }}</th>
                            </x-slot:head>

                            @foreach ($rows as $row)
                                <tr
                                    class="cursor-pointer transition hover:bg-gray-50/60"
                                    :class="selected.includes({{ $row['id'] }}) ? 'bg-indigo-50/50' : ''"
                                    x-on:click="toggle({{ $row['id'] }})"
                                >
                                    <td class="td w-10" x-on:click.stop>
                                        <input type="checkbox" class="h-4 w-4 rounded border-gray-300 text-indigo-600"
                                               :checked="selected.includes({{ $row['id'] }})" x-on:change="toggle({{ $row['id'] }})">
                                    </td>
                                    <td class="td">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-medium text-gray-800">{{ $row['name'] }}</span>
                                            <x-badge :color="$row['is_mine'] ? 'indigo' : 'gray'">
                                                {{ $row['is_mine'] ? __('issues.agent.mine') : __('issues.agent.pool') }}
                                            </x-badge>
                                        </div>
                                    </td>
                                    <td class="td text-xs text-gray-500" dir="ltr">
                                        {{ $row['accounting_ref'] ? fa($row['accounting_ref']) : '—' }}
                                    </td>
                                    <td class="td">
                                        @if ($row['grade'])
                                            <x-badge color="indigo">{{ $row['grade'] }}</x-badge>
                                        @else
                                            <span class="text-gray-300">—</span>
                                        @endif
                                    </td>
                                    <td class="td">
                                        @if ($row['status_name'])
                                            <x-badge :hex="$row['status_color']" dot>{{ $row['status_name'] }}</x-badge>
                                        @else
                                            <span class="text-gray-300">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </x-table>

                        {{ $customers->links('pagination.pigir') }}
                    @endif
                </x-card>
            </div>

            {{-- فرم انتخاب سایت و ثبت گزارش --}}
            <div class="space-y-6">
                <x-card :title="__('issues.fields.site')">
                    <div class="space-y-4">
                        <div class="rounded-xl bg-indigo-50/70 px-3.5 py-2.5 text-sm font-medium text-indigo-900">
                            <span x-fa-text="count"></span> {{ __('issues.agent.selected_count', ['n' => '']) }}
                        </div>

                        <div>
                            <label class="label" for="issue-site">{{ __('issues.fields.site') }}</label>
                            <select id="issue-site" x-model="siteId" class="input">
                                @foreach ($sites as $site)
                                    <option value="{{ $site->id }}">{{ $site->title }} ({{ $site->url }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="label" for="issue-desc">{{ __('issues.fields.description') }}</label>
                            <textarea id="issue-desc" x-model="description" rows="4" maxlength="2000" class="input"
                                      placeholder="{{ __('issues.admin.note_placeholder') }}"></textarea>
                        </div>

                        <div class="flex items-center gap-2">
                            @can('issues.report')
                                <x-button
                                    class="flex-1 justify-center"
                                    x-on:click="submit()"
                                    x-bind:disabled="submitting || count === 0 || !siteId"
                                >
                                    <x-icon name="send" class="h-4 w-4" />
                                    {{ __('issues.agent.submit_btn') }}
                                </x-button>
                            @endcan

                            <x-button
                                variant="ghost"
                                size="sm"
                                x-show="count > 0"
                                x-on:click="clear()"
                            >{{ __('issues.agent.clear_selection') }}</x-button>
                        </div>
                    </div>
                </x-card>

                <x-card :title="__('issues.agent.recent_title')" :padding="false">
                    @if ($recentIssues->isEmpty())
                        <p class="p-5 text-sm text-gray-400">{{ __('issues.agent.recent_empty') }}</p>
                    @else
                        <ul class="divide-y divide-gray-50 text-xs">
                            @foreach ($recentIssues as $iss)
                                <li class="space-y-1 px-4 py-3">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-medium text-gray-800">{{ $iss->customer?->full_name ?? __('crm.customers.unnamed') }}</span>
                                        <x-badge :color="$iss->status === 'resolved' ? 'green' : ($iss->status === 'reviewing' ? 'amber' : 'red')" dot>
                                            {{ __('issues.statuses.'.$iss->status) }}
                                        </x-badge>
                                    </div>
                                    <p class="text-indigo-700">{{ $iss->targetSite?->title ?? $iss->site_url_snapshot }}</p>
                                    <p class="text-gray-400">{{ jdatetime($iss->created_at) }}</p>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-card>
            </div>
        </div>
    </div>
@endsection
