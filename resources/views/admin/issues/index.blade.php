@extends('layouts.app')

@section('title', __('issues.admin.title'))
@section('heading', __('issues.admin.title'))
@section('subheading', __('issues.admin.subtitle'))

@section('content')
    @php
        $issuesMap = $issues->getCollection()->mapWithKeys(fn ($i) => [
            $i->id => [
                'id' => $i->id,
                'status' => $i->status,
                'admin_note' => $i->admin_note,
            ],
        ])->all();
        $sitesMap = $sites->mapWithKeys(fn ($s) => [
            $s->id => [
                'id' => $s->id,
                'title' => $s->title,
                'url' => $s->url,
                'sort_order' => $s->sort_order,
                'is_active' => (bool) $s->is_active,
            ],
        ])->all();
    @endphp

    <div
        class="space-y-6"
        x-data="adminSiteIssues({ issues: @js($issuesMap), sites: @js($sitesMap), urls: @js($urls) })"
    >
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-stat-card :label="__('issues.admin.stats.total')" :value="$stats['total']" icon="exclamation" tone="indigo" />
            <x-stat-card :label="__('issues.admin.stats.open')" :value="$stats['open']" icon="exclamation" tone="red" />
            <x-stat-card :label="__('issues.admin.stats.reviewing')" :value="$stats['reviewing']" icon="refresh" tone="amber" />
            <x-stat-card :label="__('issues.admin.stats.resolved')" :value="$stats['resolved']" icon="check-circle" tone="green" />
        </div>

        {{-- جدول ارجاعات مشتریان دارای ایراد سایت --}}
        <x-card :padding="false">
            <form method="GET" action="{{ route('admin.issues') }}" class="grid gap-3 border-b border-gray-100 p-4 sm:grid-cols-2 lg:grid-cols-5">
                <div>
                    <label class="label" for="ai-q">{{ __('issues.admin.filters.search') }}</label>
                    <input id="ai-q" type="search" name="q" value="{{ $filters['q'] }}" class="input"
                           placeholder="{{ __('issues.admin.filters.search_placeholder') }}" x-digits>
                </div>

                <div>
                    <label class="label" for="ai-status">{{ __('issues.admin.filters.status') }}</label>
                    <select id="ai-status" name="status" class="input" onchange="this.form.submit()">
                        <option value="">{{ __('issues.admin.filters.all') }}</option>
                        @foreach (['open', 'reviewing', 'resolved'] as $st)
                            <option value="{{ $st }}" @selected($filters['status'] === $st)>{{ __('issues.statuses.'.$st) }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="label" for="ai-site">{{ __('issues.admin.filters.site') }}</label>
                    <select id="ai-site" name="site" class="input" onchange="this.form.submit()">
                        <option value="">{{ __('issues.admin.filters.all') }}</option>
                        @foreach ($sites as $s)
                            <option value="{{ $s->id }}" @selected($filters['site'] === (string) $s->id)>{{ $s->title }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="label" for="ai-agent">{{ __('issues.admin.filters.agent') }}</label>
                    <select id="ai-agent" name="agent" class="input" onchange="this.form.submit()">
                        <option value="">{{ __('issues.admin.filters.all') }}</option>
                        @foreach ($agents as $ag)
                            <option value="{{ $ag->id }}" @selected($filters['agent'] === (string) $ag->id)>{{ $ag->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    @if ($hasFilters)
                        <x-button :href="route('admin.issues')" variant="ghost" size="sm">{{ __('issues.admin.filters.clear') }}</x-button>
                    @endif
                    <x-button type="submit" size="sm" class="flex-1 justify-center">{{ __('issues.admin.filters.apply') }}</x-button>
                </div>
            </form>

            @if ($issues->isEmpty())
                <x-empty-state icon="exclamation" :title="__('issues.admin.empty_title')" :description="__('issues.admin.empty_description')" />
            @else
                <x-table :cols="7">
                    <x-slot:head>
                        <th class="th">{{ __('issues.admin.columns.time') }}</th>
                        <th class="th">{{ __('issues.admin.columns.customer') }}</th>
                        <th class="th">{{ __('issues.admin.columns.site') }}</th>
                        <th class="th">{{ __('issues.admin.columns.agent') }}</th>
                        <th class="th">{{ __('issues.admin.columns.status') }}</th>
                        <th class="th">{{ __('issues.admin.columns.detail') }}</th>
                        <th class="th">{{ __('issues.admin.columns.action') }}</th>
                    </x-slot:head>

                    @foreach ($issues as $issue)
                        <tr>
                            <td class="td text-xs text-gray-600">{{ jdatetime($issue->created_at) }}</td>
                            <td class="td">
                                <p class="font-medium text-gray-800">{{ $issue->customer?->full_name ?? __('crm.customers.unnamed') }}</p>
                                @if ($issue->customer?->phone)
                                    <p class="text-xs text-gray-400" dir="ltr">{{ fa($issue->customer->phone) }}</p>
                                @endif
                            </td>
                            <td class="td">
                                <p class="font-medium text-indigo-700">{{ $issue->targetSite?->title ?? '—' }}</p>
                                <p class="text-xs text-gray-400" dir="ltr">{{ $issue->site_url_snapshot ?? $issue->targetSite?->url }}</p>
                            </td>
                            <td class="td text-gray-700">{{ $issue->agent?->name ?? __('activity.system') }}</td>
                            <td class="td">
                                <x-badge :color="$issue->status === 'resolved' ? 'green' : ($issue->status === 'reviewing' ? 'amber' : 'red')" dot>
                                    {{ __('issues.statuses.'.$issue->status) }}
                                </x-badge>
                            </td>
                            <td class="td max-w-xs text-xs text-gray-600 space-y-1">
                                @if ($issue->description)
                                    <p>{{ $issue->description }}</p>
                                @endif
                                @if ($issue->admin_note)
                                    <p class="text-emerald-700">پاسخ مدیر: {{ $issue->admin_note }}</p>
                                @endif
                                @unless ($issue->description || $issue->admin_note)
                                    <span class="text-gray-300">—</span>
                                @endunless
                            </td>
                            <td class="td">
                                <x-button size="sm" variant="secondary" x-on:click="openIssue({{ $issue->id }})">
                                    {{ __('issues.admin.manage_btn') }}
                                </x-button>
                            </td>
                        </tr>
                    @endforeach
                </x-table>

                {{ $issues->links('pagination.pigir') }}
            @endif
        </x-card>

        {{-- مدیریت لیست سایت‌های هدف (افزودن لینک‌های جدید توسط مدیر) --}}
        <x-card :title="__('issues.sites.title')" :subtitle="__('issues.sites.subtitle')" :padding="false">
            <x-slot:actions>
                <x-button size="sm" x-on:click="openSiteForm(null)">
                    <x-icon name="plus" class="h-4 w-4" />
                    {{ __('issues.sites.add_btn') }}
                </x-button>
            </x-slot:actions>

            <x-table :cols="5">
                <x-slot:head>
                    <th class="th">{{ __('issues.sites.title_field') }}</th>
                    <th class="th">{{ __('issues.sites.url_field') }}</th>
                    <th class="th">{{ __('issues.admin.stats.total') }}</th>
                    <th class="th">{{ __('work.users.columns.status') }}</th>
                    <th class="th"></th>
                </x-slot:head>

                @foreach ($sites as $s)
                    <tr>
                        <td class="td font-medium text-gray-800">{{ $s->title }}</td>
                        <td class="td text-xs text-indigo-700" dir="ltr">{{ $s->url }}</td>
                        <td class="td text-gray-600">{{ fa($s->issues_count) }}</td>
                        <td class="td">
                            <x-badge :color="$s->is_active ? 'green' : 'gray'" dot>
                                {{ $s->is_active ? __('issues.sites.active') : __('issues.sites.inactive') }}
                            </x-badge>
                        </td>
                        <td class="td">
                            <x-button size="sm" variant="secondary" x-on:click="openSiteForm({{ $s->id }})">
                                {{ __('issues.sites.edit_btn') }}
                            </x-button>
                        </td>
                    </tr>
                @endforeach
            </x-table>
        </x-card>

        {{-- مودال بررسی ارجاع --}}
        <x-modal name="issue-review-modal" max-width="md">
            <x-slot:header>{{ __('issues.admin.modal_title') }}</x-slot:header>
            <div class="space-y-4">
                <div>
                    <label class="label">{{ __('issues.admin.status_label') }}</label>
                    <select x-model="issueForm.status" class="input">
                        @foreach (['open', 'reviewing', 'resolved'] as $st)
                            <option value="{{ $st }}">{{ __('issues.statuses.'.$st) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">{{ __('issues.admin.note_label') }}</label>
                    <textarea x-model="issueForm.admin_note" rows="3" class="input" placeholder="{{ __('issues.admin.note_placeholder') }}"></textarea>
                </div>
            </div>
            <x-slot:footer>
                <x-button variant="secondary" x-on:click="closeModal('issue-review-modal')">{{ __('ui.actions.cancel') }}</x-button>
                <x-button x-on:click="saveIssue()" loading="issueSaving">{{ __('ui.actions.save') }}</x-button>
            </x-slot:footer>
        </x-modal>

        {{-- مودال افزودن/ویرایش سایت هدف --}}
        <x-modal name="site-form-modal" max-width="md">
            <x-slot:header>{{ __('issues.sites.add_btn') }}</x-slot:header>
            <div class="space-y-4">
                <div>
                    <label class="label">{{ __('issues.sites.title_field') }}</label>
                    <input type="text" x-model="siteForm.title" class="input" placeholder="{{ __('issues.sites.title_placeholder') }}">
                </div>
                <div>
                    <label class="label">{{ __('issues.sites.url_field') }}</label>
                    <input type="url" x-model="siteForm.url" class="input" dir="ltr" placeholder="{{ __('issues.sites.url_placeholder') }}">
                </div>
                <label class="flex cursor-pointer items-center gap-2 text-sm text-gray-700">
                    <input type="checkbox" x-model="siteForm.is_active" class="h-4 w-4 rounded border-gray-300 text-indigo-600">
                    {{ __('issues.sites.active_label') }}
                </label>
            </div>
            <x-slot:footer>
                <x-button variant="secondary" x-on:click="closeModal('site-form-modal')">{{ __('ui.actions.cancel') }}</x-button>
                <x-button x-on:click="saveSite()" loading="siteSaving">{{ __('issues.sites.save_btn') }}</x-button>
            </x-slot:footer>
        </x-modal>
    </div>
@endsection
