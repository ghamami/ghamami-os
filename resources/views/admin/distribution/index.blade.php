@extends('layouts.app')

@section('title', __('pool.distribution.title'))
@section('heading', __('pool.distribution.title'))
@section('subheading', __('pool.distribution.subtitle'))

@section('content')
    @php
        $panelConfig = $config + [
            'agentCount' => count($agents),
            'allAgentIds' => array_column($agents, 'id'),
            'confirmMessage' => __('pool.distribution.confirm'),
        ];
    @endphp

    <div class="space-y-6" x-data="distributionPanel(@js($panelConfig))">
        <div class="grid gap-4 sm:grid-cols-3">
            <x-stat-card :label="__('pool.distribution.stats.pool')" :value="$poolSize" icon="inbox" tone="indigo" />
            <x-stat-card :label="__('pool.distribution.stats.agents')" :value="count($agents)" icon="users" tone="green" />
            <x-stat-card :label="__('pool.distribution.stats.cap')" :value="$cap" icon="chart" tone="amber" />
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            {{-- تنظیمات --}}
            <x-card>
                <div class="space-y-6">
                    <div>
                        <div class="mb-2 flex items-center justify-between">
                            <p class="label !mb-0">{{ __('pool.distribution.agents') }}</p>
                            @if (count($agents) > 0)
                                <button type="button" class="text-xs font-medium text-indigo-600 hover:text-indigo-700" x-on:click="toggleAllAgents()">{{ __('pool.distribution.select_all') }}</button>
                            @endif
                        </div>

                        @if (count($agents) === 0)
                            <p class="rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ __('pool.distribution.no_agents') }}</p>
                        @else
                            <p class="mb-2 text-xs text-gray-400">{{ __('pool.distribution.agents_hint') }}</p>
                            <ul class="divide-y divide-gray-50 rounded-xl border border-gray-100">
                                @foreach ($agents as $agent)
                                    <li>
                                        <label class="flex cursor-pointer items-center justify-between gap-3 px-4 py-2.5 text-sm transition hover:bg-gray-50/60">
                                            <span class="flex items-center gap-3">
                                                <input type="checkbox" class="h-4 w-4 rounded border-gray-300 text-indigo-600"
                                                       :checked="agentIds.includes({{ $agent['id'] }})" x-on:change="toggleAgent({{ $agent['id'] }})">
                                                <span class="font-medium text-gray-800">{{ $agent['name'] }}</span>
                                            </span>
                                            <span class="text-xs text-gray-400">{{ __('pool.distribution.active_count', ['n' => fa($agent['active_customers'])]) }}</span>
                                        </label>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <div>
                        <p class="label">{{ __('pool.distribution.grades') }}</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($grades as $grade)
                                <label class="cursor-pointer">
                                    <input type="checkbox" class="peer sr-only" x-on:change="toggleGrade('{{ $grade->id }}')">
                                    <span class="inline-block rounded-full border border-gray-200 px-3 py-1 text-xs font-medium text-gray-600 transition peer-checked:border-indigo-600 peer-checked:bg-indigo-600 peer-checked:text-white">{{ $grade->title }}</span>
                                </label>
                            @endforeach
                            <label class="cursor-pointer">
                                <input type="checkbox" class="peer sr-only" x-on:change="toggleGrade('none')">
                                <span class="inline-block rounded-full border border-gray-200 px-3 py-1 text-xs font-medium text-gray-600 transition peer-checked:border-indigo-600 peer-checked:bg-indigo-600 peer-checked:text-white">{{ __('pool.pool.filters.none') }}</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label class="label" for="d-limit">{{ __('pool.distribution.limit') }}</label>
                        <input id="d-limit" type="number" min="1" x-model="limit" class="input" dir="ltr" placeholder="{{ __('pool.distribution.limit_placeholder') }}">
                    </div>

                    <div>
                        <p class="label">{{ __('pool.distribution.method') }}</p>
                        <div class="space-y-2">
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-gray-100 p-3 text-sm transition hover:border-indigo-200">
                                <input type="radio" value="equal" x-model="method" class="mt-1 h-4 w-4 border-gray-300 text-indigo-600">
                                <span>
                                    <span class="block font-medium text-gray-800">{{ __('pool.distribution.method_equal') }}</span>
                                    <span class="text-xs text-gray-500">{{ __('pool.distribution.method_equal_hint') }}</span>
                                </span>
                            </label>
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-gray-100 p-3 text-sm transition hover:border-indigo-200">
                                <input type="radio" value="fill_capacity" x-model="method" class="mt-1 h-4 w-4 border-gray-300 text-indigo-600">
                                <span>
                                    <span class="block font-medium text-gray-800">{{ __('pool.distribution.method_fill') }}</span>
                                    <span class="text-xs text-gray-500">{{ __('pool.distribution.method_fill_hint') }}</span>
                                </span>
                            </label>
                        </div>
                    </div>

                    <x-button x-on:click="runPreview()" x-bind:disabled="busy || agentIds.length === 0">{{ __('pool.distribution.preview') }}</x-button>
                </div>
            </x-card>

            {{-- پیش‌نمایش --}}
            <x-card :title="__('pool.distribution.preview_title')">
                <p x-show="!preview" class="text-sm text-gray-400">{{ __('pool.distribution.preview_empty') }}</p>

                <template x-if="preview">
                    <div class="space-y-4">
                        <p class="text-sm text-gray-700">
                            <span x-text="@js(__('pool.distribution.preview_summary', ['total' => ':t', 'pool' => ':p']))
                                .replace(':t', window.faDigits(preview.total))
                                .replace(':p', window.faDigits(preview.pool))"></span>
                        </p>

                        <div class="overflow-x-auto rounded-xl border border-gray-100">
                            <table class="min-w-full text-sm">
                                <thead class="bg-gray-50 text-xs text-gray-500">
                                    <tr>
                                        <th class="th">{{ __('pool.distribution.columns.agent') }}</th>
                                        <th class="th">{{ __('pool.distribution.columns.current') }}</th>
                                        <th class="th">{{ __('pool.distribution.columns.add') }}</th>
                                        <th class="th">{{ __('pool.distribution.columns.after') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-50">
                                    <template x-for="row in preview.rows" :key="row.agent_id">
                                        <tr>
                                            <td class="td font-medium text-gray-800" x-text="row.name"></td>
                                            <td class="td text-gray-500" x-fa-text="row.current"></td>
                                            <td class="td font-semibold text-emerald-700" x-fa-text="'+' + row.add"></td>
                                            <td class="td text-gray-700" x-fa-text="row.current + row.add"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        <p x-show="preview.total === 0" class="text-sm text-amber-700">{{ __('pool.distribution.nothing') }}</p>

                        <x-button variant="success" x-on:click="run()" x-bind:disabled="busy || preview.total === 0">{{ __('pool.distribution.run') }}</x-button>
                    </div>
                </template>
            </x-card>
        </div>
    </div>
@endsection
