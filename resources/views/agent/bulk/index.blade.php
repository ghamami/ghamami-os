@extends('layouts.app')

@section('title', __('messaging.bulk.title'))
@section('heading', __('messaging.bulk.title'))
@section('subheading', __('messaging.bulk.subtitle'))

@section('content')
    @php
        $bulkConfig = $config + [
            'templates' => $templates->map(fn ($t) => ['id' => $t->id, 'title' => $t->title, 'body' => $t->body])->values()->all(),
            'shopUrl' => config('messaging.shop_url'),
        ];
        $anyChannel = collect($channels)->contains(fn ($c) => $c['available']);
    @endphp

    <div class="space-y-6" x-data="bulkMessage(@js($bulkConfig))">

        @unless ($anyChannel)
            <div class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                <x-icon name="exclamation" class="mt-0.5 h-5 w-5 shrink-0" />
                <p>{{ __('messaging.bulk.no_channel') }}</p>
            </div>
        @endunless

        {{-- لینک برای تیک‌دارها --}}
        <x-card :title="__('messaging.bulk.links_card')">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-2xl font-bold text-gray-900">{{ fa($linkCount) }}</p>
                    <p class="mt-1 text-sm text-gray-500">{{ __('messaging.bulk.links_count', ['n' => fa($linkCount)]) }}</p>
                    <p class="mt-1 text-xs text-gray-400">{{ __('messaging.bulk.links_hint') }}</p>
                </div>
                @can('messages.send')
                    <x-button x-on:click="sendLinks()" x-bind:disabled="busy || {{ $linkCount }} === 0 || {{ $anyChannel ? 'false' : 'true' }}">
                        <x-icon name="send" class="h-4 w-4" />
                        {{ __('messaging.bulk.links_send') }}
                    </x-button>
                @endcan
            </div>
        </x-card>

        {{-- قالب و کانال --}}
        <x-card>
            <div class="grid gap-5 lg:grid-cols-2">
                <div class="space-y-4">
                    @if ($templates->isEmpty())
                        <p class="rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ __('messaging.bulk.no_templates') }}</p>
                    @else
                        <div>
                            <label class="label" for="b-template">{{ __('messaging.bulk.template') }}</label>
                            <select id="b-template" x-model="templateId" class="input">
                                @foreach ($templates as $template)
                                    <option value="{{ $template->id }}">{{ $template->title }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div>
                        <p class="label">{{ __('messaging.bulk.channels') }}</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($channels as $name => $state)
                                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium {{ $state['available'] ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-400' }}">
                                    <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                    {{ __('messaging.channels.'.$name) }}
                                    @unless ($state['available'])
                                        <span class="font-normal">· {{ __('messaging.bulk.channel_off') }}</span>
                                    @endunless
                                </span>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div>
                    <p class="label">{{ __('messaging.bulk.preview') }}</p>
                    <div class="min-h-[6rem] whitespace-pre-line rounded-xl border border-gray-100 bg-gray-50 px-4 py-3 text-sm leading-7 text-gray-700" x-text="previewText"></div>
                </div>
            </div>
        </x-card>

        {{-- لیست مشتری‌ها --}}
        <x-card :padding="false">
            <form method="GET" action="{{ route('agent.bulk') }}" class="grid gap-3 border-b border-gray-100 p-4 sm:grid-cols-2 lg:grid-cols-5">
                <div class="lg:col-span-2">
                    <label class="label" for="b-q">{{ __('messaging.bulk.filters.search') }}</label>
                    <input id="b-q" type="search" name="q" value="{{ $filters['q'] }}" class="input" placeholder="{{ __('messaging.bulk.filters.search_placeholder') }}" x-digits>
                </div>
                <div>
                    <label class="label" for="b-status">{{ __('messaging.bulk.filters.status') }}</label>
                    <select id="b-status" name="status" class="input" onchange="this.form.submit()">
                        <option value="">{{ __('messaging.bulk.filters.all') }}</option>
                        <option value="none" @selected($filters['status'] === 'none')>{{ __('messaging.bulk.filters.none') }}</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->id }}" @selected($filters['status'] === (string) $status->id)>{{ $status->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="b-grade">{{ __('messaging.bulk.filters.grade') }}</label>
                    <select id="b-grade" name="grade" class="input" onchange="this.form.submit()">
                        <option value="">{{ __('messaging.bulk.filters.all') }}</option>
                        <option value="none" @selected($filters['grade'] === 'none')>{{ __('messaging.bulk.filters.none') }}</option>
                        @foreach ($grades as $grade)
                            <option value="{{ $grade->id }}" @selected($filters['grade'] === (string) $grade->id)>{{ $grade->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end">
                    <label class="flex cursor-pointer items-center gap-2 pb-2 text-sm text-gray-600">
                        <input type="checkbox" name="link" value="1" class="h-4 w-4 rounded border-gray-300 text-indigo-600" @checked($filters['link']) onchange="this.form.submit()">
                        {{ __('messaging.bulk.filters.link') }}
                    </label>
                </div>
                @if ($hasFilters)
                    <div class="sm:col-span-2 lg:col-span-5">
                        <x-button :href="route('agent.bulk')" variant="ghost" size="sm">{{ __('messaging.bulk.filters.clear') }}</x-button>
                    </div>
                @endif
            </form>

            @if (count($rows) === 0)
                <x-empty-state icon="chat" :title="__('messaging.bulk.empty_title')" :description="__('messaging.bulk.empty_description')" />
            @else
                <x-table :cols="6">
                    <x-slot:head>
                        <th class="th w-10">
                            <input type="checkbox" class="h-4 w-4 rounded border-gray-300 text-indigo-600"
                                   x-on:change="toggleAll()" :checked="allSelected" aria-label="{{ __('messaging.bulk.select_all') }}">
                        </th>
                        <th class="th">{{ __('messaging.bulk.columns.name') }}</th>
                        <th class="th">{{ __('messaging.bulk.columns.phone') }}</th>
                        <th class="th">{{ __('messaging.bulk.columns.grade') }}</th>
                        <th class="th">{{ __('messaging.bulk.columns.status') }}</th>
                        <th class="th">{{ __('messaging.bulk.columns.link') }}</th>
                    </x-slot:head>

                    @foreach ($rows as $row)
                        <tr class="transition hover:bg-gray-50/60" :class="selected.includes({{ $row['id'] }}) ? 'bg-indigo-50/40' : ''">
                            <td class="td w-10">
                                <input type="checkbox" class="h-4 w-4 rounded border-gray-300 text-indigo-600"
                                       :checked="selected.includes({{ $row['id'] }})" x-on:change="toggle({{ $row['id'] }})">
                            </td>
                            <td class="td font-medium text-gray-800">{{ $row['name'] ?? __('messaging.bulk.unnamed') }}</td>
                            <td class="td text-gray-600" dir="ltr">{{ fa($row['phone']) }}</td>
                            <td class="td">
                                @if ($row['grade'])
                                    <x-badge color="indigo">{{ $row['grade'] }}</x-badge>
                                @else
                                    <span class="text-gray-300">—</span>
                                @endif
                            </td>
                            <td class="td">
                                @if ($row['status_name'])
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium" style="background-color: {{ $row['status_color'] }}1a; color: {{ $row['status_color'] }};">
                                        <span class="h-1.5 w-1.5 rounded-full bg-current"></span>{{ $row['status_name'] }}
                                    </span>
                                @else
                                    <span class="text-gray-300">—</span>
                                @endif
                            </td>
                            <td class="td">
                                @if ($row['wants_link'])
                                    <x-badge color="sky" dot>{{ __('messaging.bulk.wants_link') }}</x-badge>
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

        {{-- نوار ارسال --}}
        <div
            x-show="count > 0"
            x-cloak
            x-transition
            class="fixed inset-x-0 bottom-4 z-40 mx-auto flex w-[calc(100%-2rem)] max-w-xl flex-wrap items-center gap-3 rounded-2xl border border-gray-200 bg-white px-4 py-3 shadow-float"
        >
            <p class="text-sm font-medium text-gray-800">
                <span x-fa-text="count"></span> {{ __('messaging.bulk.selected', ['n' => '']) }}
            </p>
            @can('messages.send')
                <x-button size="sm" class="ms-auto" x-on:click="send()" x-bind:disabled="busy || !templateId || {{ $anyChannel ? 'false' : 'true' }}">
                    <x-icon name="send" class="h-4 w-4" />
                    {{ __('messaging.bulk.send') }}
                </x-button>
            @endcan
            <x-button size="sm" variant="ghost" x-on:click="clear()">{{ __('messaging.bulk.clear') }}</x-button>
        </div>
    </div>
@endsection
