@extends('layouts.app')

@section('title', __('ui.nav.imports'))
@section('heading', __('ui.nav.imports'))
@section('subheading', __('crm.sync.subtitle'))

@section('content')
    <div class="space-y-6">

        {{-- ───────────── سینک از سی‌آرام ───────────── --}}
        <x-card :title="__('crm.sync.title')" :subtitle="__('crm.sync.auto_note')">
            <div x-data="syncPanel({ url: '{{ route('admin.imports.sync') }}' })" class="space-y-5">

                @unless ($apiConfigured)
                    <div class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                        <x-icon name="exclamation" class="mt-0.5 h-5 w-5 shrink-0" />
                        <p>{{ __('crm.sync.no_key') }}</p>
                    </div>
                @endunless

                @if ($lastRun)
                    <div>
                        <p class="mb-3 text-sm text-gray-500">
                            {{ __('crm.sync.last') }}:
                            <span class="font-medium text-gray-700">{{ jdatetime($lastRun->started_at) }}</span>
                            <x-badge class="ms-2" :color="$lastRun->status === 'success' ? 'green' : ($lastRun->status === 'failed' ? 'red' : 'amber')" dot>
                                {{ __('crm.sync.statuses.'.$lastRun->status) }}
                            </x-badge>
                        </p>

                        @if ($lastRun->status === 'failed' && $lastRun->error)
                            <p class="mb-3 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $lastRun->error }}</p>
                        @endif

                        @if ($lastRun->notes)
                            <p class="mb-3 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ $lastRun->notes }}</p>
                        @endif

                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                            @foreach ([
                                'seen' => $lastRun->customers_seen,
                                'created' => $lastRun->customers_created,
                                'updated' => $lastRun->customers_updated,
                                'invalid' => $lastRun->skipped_invalid,
                                'conflict' => $lastRun->skipped_conflict,
                                'missing' => $lastRun->marked_missing,
                            ] as $key => $value)
                                <div class="rounded-xl bg-gray-50 px-3 py-2.5">
                                    <p class="text-xs text-gray-500">{{ __('crm.sync.stats.'.$key) }}</p>
                                    <p class="mt-0.5 text-lg font-bold text-gray-800">{{ fa($value) }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    <p class="text-sm text-gray-500">{{ __('crm.sync.never') }}</p>
                @endif

                <div class="flex flex-wrap items-center gap-3">
                    <x-button x-on:click="run()" loading="running">
                        <x-icon name="refresh" class="h-4 w-4" />
                        <span x-text="running ? @js(__('crm.sync.running')) : @js(__('crm.sync.run'))"></span>
                    </x-button>
                </div>
            </div>
        </x-card>

        {{-- ───────────── ثبت دستی (تک شماره و گروهی) ───────────── --}}
        <div id="manual-customer" class="scroll-mt-20">
            <x-card :title="__('crm.manual.title')" :subtitle="__('crm.manual.subtitle')">
                <div
                    x-data="manualCustomer({ singleUrl: '{{ route('admin.imports.manual.single') }}', bulkUrl: '{{ route('admin.imports.manual.bulk') }}' })"
                    class="space-y-5"
                >
                    <div class="inline-flex rounded-xl border border-gray-200 bg-gray-50 p-1 text-xs">
                        <button
                            type="button"
                            x-on:click="tab = 'single'"
                            class="rounded-lg px-3.5 py-2 font-medium transition"
                            :class="tab === 'single' ? 'bg-white text-indigo-700 shadow-sm' : 'text-gray-600 hover:text-gray-900'"
                        >{{ __('crm.manual.tab_single') }}</button>
                        <button
                            type="button"
                            x-on:click="tab = 'bulk'"
                            class="rounded-lg px-3.5 py-2 font-medium transition"
                            :class="tab === 'bulk' ? 'bg-white text-indigo-700 shadow-sm' : 'text-gray-600 hover:text-gray-900'"
                        >{{ __('crm.manual.tab_bulk') }}</button>
                    </div>

                    {{-- تب ۱: تک شماره --}}
                    <form x-show="tab === 'single'" x-on:submit.prevent="submitSingle()" class="space-y-4">
                        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <div>
                                <label class="label" for="m-phone">{{ __('crm.manual.fields.phone') }}</label>
                                <input id="m-phone" x-ref="singlePhone" type="tel" x-model="single.phone" class="input" dir="ltr"
                                       placeholder="{{ __('crm.manual.fields.phone_placeholder') }}" maxlength="30" autocomplete="off" x-digits>
                                <p class="mt-1 text-xs text-red-600" x-text="singleError('phone')"></p>
                            </div>

                            <div>
                                <label class="label" for="m-first">{{ __('crm.manual.fields.first_name') }}</label>
                                <input id="m-first" type="text" x-model="single.first_name" class="input" maxlength="100" autocomplete="off">
                                <p class="mt-1 text-xs text-red-600" x-text="singleError('first_name')"></p>
                            </div>

                            <div>
                                <label class="label" for="m-last">{{ __('crm.manual.fields.last_name') }}</label>
                                <input id="m-last" type="text" x-model="single.last_name" class="input" maxlength="100" autocomplete="off">
                                <p class="mt-1 text-xs text-red-600" x-text="singleError('last_name')"></p>
                            </div>

                            <div>
                                <label class="label" for="m-grade">{{ __('crm.manual.fields.grade') }}</label>
                                <select id="m-grade" x-model="single.grade_id" class="input">
                                    <option value="">{{ __('crm.import.none_option') }}</option>
                                    @foreach ($grades as $grade)
                                        <option value="{{ $grade->id }}">{{ $grade->title }}</option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-xs text-red-600" x-text="singleError('grade_id')"></p>
                            </div>

                            <div>
                                <label class="label" for="m-agent">{{ __('crm.manual.fields.agent') }}</label>
                                <select id="m-agent" x-model="single.agent_id" class="input">
                                    <option value="">{{ __('crm.manual.fields.agent_pool') }}</option>
                                    @foreach ($agents as $agent)
                                        <option value="{{ $agent->id }}">{{ $agent->name }}</option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-xs text-red-600" x-text="singleError('agent_id')"></p>
                            </div>

                            <div>
                                <label class="label" for="m-ref">{{ __('crm.manual.fields.accounting_ref') }}</label>
                                <input id="m-ref" type="text" x-model="single.accounting_ref" class="input" dir="ltr" maxlength="50" autocomplete="off">
                                <p class="mt-1 text-xs text-red-600" x-text="singleError('accounting_ref')"></p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <x-button type="submit" loading="savingSingle">
                                <x-icon name="plus" class="h-4 w-4" />
                                {{ __('crm.manual.submit_single') }}
                            </x-button>
                            <x-button variant="ghost" size="sm" :href="route('admin.customers', ['source' => 'manual'])">
                                {{ __('crm.customers.title') }}
                            </x-button>
                        </div>

                        <div x-show="recentAdded.length > 0" x-cloak class="rounded-xl border border-emerald-100 bg-emerald-50/60 p-3.5">
                            <p class="mb-2 text-xs font-medium text-emerald-800">{{ __('crm.manual.recent_title') }}</p>
                            <div class="flex flex-wrap gap-2">
                                <template x-for="item in recentAdded" :key="item.id">
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1 text-xs text-gray-700 shadow-sm">
                                        <span class="font-medium" x-text="item.name || '{{ __('crm.customers.unnamed') }}'"></span>
                                        <span class="text-gray-400" dir="ltr" x-fa-text="item.phone"></span>
                                    </span>
                                </template>
                            </div>
                        </div>
                    </form>

                    {{-- تب ۲: چند شماره دستی --}}
                    <form x-show="tab === 'bulk'" x-cloak x-on:submit.prevent="submitBulk()" class="space-y-4">
                        <div>
                            <label class="label" for="m-lines">{{ __('crm.manual.bulk.lines') }}</label>
                            <textarea id="m-lines" x-model="bulk.lines" rows="6" class="input font-sans leading-7"
                                      placeholder="{{ __('crm.manual.bulk.placeholder') }}"></textarea>
                            <p class="mt-1 text-xs leading-6 text-gray-400">{{ __('crm.manual.bulk.hint') }}</p>
                            <p class="mt-1 text-xs text-red-600" x-text="bulkError('lines')"></p>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="label" for="mb-grade">{{ __('crm.manual.fields.grade') }}</label>
                                <select id="mb-grade" x-model="bulk.grade_id" class="input">
                                    <option value="">{{ __('crm.import.none_option') }}</option>
                                    @foreach ($grades as $grade)
                                        <option value="{{ $grade->id }}">{{ $grade->title }}</option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-xs text-red-600" x-text="bulkError('grade_id')"></p>
                            </div>

                            <div>
                                <label class="label" for="mb-agent">{{ __('crm.manual.fields.agent') }}</label>
                                <select id="mb-agent" x-model="bulk.agent_id" class="input">
                                    <option value="">{{ __('crm.manual.fields.agent_pool') }}</option>
                                    @foreach ($agents as $agent)
                                        <option value="{{ $agent->id }}">{{ $agent->name }}</option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-xs text-red-600" x-text="bulkError('agent_id')"></p>
                            </div>
                        </div>

                        <x-button type="submit" loading="savingBulk">
                            <x-icon name="plus" class="h-4 w-4" />
                            {{ __('crm.manual.bulk.submit') }}
                        </x-button>

                        <template x-if="bulkResult">
                            <div class="space-y-4 pt-2">
                                <div class="grid grid-cols-3 gap-3">
                                    <div class="rounded-xl bg-emerald-50 px-4 py-3">
                                        <p class="text-xs text-emerald-700">{{ __('crm.manual.bulk.created') }}</p>
                                        <p class="mt-0.5 text-2xl font-bold text-emerald-800" x-fa-text="bulkResult.created"></p>
                                    </div>
                                    <div class="rounded-xl bg-amber-50 px-4 py-3">
                                        <p class="text-xs text-amber-700">{{ __('crm.manual.bulk.duplicates') }}</p>
                                        <p class="mt-0.5 text-2xl font-bold text-amber-800" x-fa-text="bulkResult.duplicates"></p>
                                    </div>
                                    <div class="rounded-xl bg-red-50 px-4 py-3">
                                        <p class="text-xs text-red-700">{{ __('crm.manual.bulk.invalid') }}</p>
                                        <p class="mt-0.5 text-2xl font-bold text-red-800" x-fa-text="bulkResult.invalid"></p>
                                    </div>
                                </div>

                                <div x-show="bulkResult.skipped && bulkResult.skipped.length > 0">
                                    <p class="mb-2 text-xs font-medium text-gray-500">{{ __('crm.manual.bulk.skipped_title') }}</p>
                                    <ul class="max-h-48 divide-y divide-gray-50 overflow-y-auto rounded-xl border border-gray-100 text-xs">
                                        <template x-for="(item, idx) in bulkResult.skipped" :key="idx">
                                            <li class="flex flex-wrap items-center justify-between gap-2 px-4 py-2">
                                                <span class="text-gray-700">
                                                    <span class="text-gray-400">#<span x-fa-text="item.row"></span></span>
                                                    <span class="ms-1" dir="ltr" x-text="item.raw"></span>
                                                </span>
                                                <span class="text-amber-700" x-text="item.reason"></span>
                                            </li>
                                        </template>
                                    </ul>
                                </div>
                            </div>
                        </template>
                    </form>
                </div>
            </x-card>
        </div>

        {{-- ───────────── ایمپورت اکسل/CSV ───────────── --}}
        <x-card :title="__('crm.import.title')" :subtitle="__('crm.import.subtitle')">
            <div
                x-data="importWizard({ uploadUrl: '{{ route('admin.imports.upload') }}', columnLabel: '{{ __('crm.import.column_n', ['n' => ':n']) }}' })"
                class="space-y-6"
            >
                {{-- نوار مراحل --}}
                <ol class="flex flex-wrap items-center gap-2 text-xs">
                    @foreach (['upload', 'mapping', 'preview', 'done'] as $i => $key)
                        <li
                            class="flex items-center gap-2 rounded-full px-3 py-1.5 font-medium transition"
                            x-bind:class="step === '{{ $key }}' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-500'"
                        >
                            <span>{{ fa($i + 1) }}</span>
                            <span>{{ __('crm.import.steps.'.$key) }}</span>
                        </li>
                    @endforeach
                </ol>

                {{-- ۱) آپلود --}}
                <div x-show="step === 'upload'">
                    <label class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-gray-200 px-6 py-12 text-center transition hover:border-indigo-300 hover:bg-indigo-50/30">
                        <span class="grid h-12 w-12 place-items-center rounded-2xl bg-indigo-50 text-indigo-600">
                            <x-icon name="upload" class="h-6 w-6" />
                        </span>
                        <span class="text-sm font-medium text-gray-800">{{ __('crm.import.choose_file') }}</span>
                        <span class="text-xs text-gray-400">{{ __('crm.import.choose_hint') }}</span>
                        <input type="file" class="hidden" accept=".csv,.txt,.xlsx" x-on:change="upload($event)" :disabled="busy">
                    </label>
                    <p x-show="busy" x-cloak class="mt-3 text-center text-sm text-gray-500">{{ __('crm.import.uploading') }}</p>
                </div>

                {{-- ۲) نگاشت ستون‌ها --}}
                <div x-show="step === 'mapping'" x-cloak class="space-y-5">
                    <p class="text-sm text-gray-600">
                        <span class="font-medium text-gray-800" x-text="filename"></span>
                        <span class="text-gray-400"> · </span>
                        <span x-fa-text="totalRows"></span> {{ __('crm.import.rows_count', ['n' => '']) }}
                    </p>

                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach (['phone', 'first_name', 'last_name', 'full_name', 'grade'] as $field)
                            <div>
                                <label class="label">{{ __('crm.import.fields.'.$field) }}</label>
                                <select class="input" x-model="map.{{ $field }}">
                                    <option value="">{{ __('crm.import.none_option') }}</option>
                                    <template x-for="(header, i) in headers" :key="i">
                                        <option :value="String(i)" x-text="columnLabel(header, i)"></option>
                                    </template>
                                </select>
                            </div>
                        @endforeach
                    </div>

                    <div>
                        <p class="mb-2 text-xs font-medium text-gray-500">{{ __('crm.import.sample_title') }}</p>
                        <div class="overflow-x-auto rounded-xl border border-gray-100">
                            <table class="min-w-full text-xs">
                                <thead class="bg-gray-50 text-gray-500">
                                    <tr>
                                        <template x-for="(header, i) in headers" :key="i">
                                            <th class="th" x-text="columnLabel(header, i)"></th>
                                        </template>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-50">
                                    <template x-for="(row, r) in sample" :key="r">
                                        <tr>
                                            <template x-for="(cell, c) in row" :key="c">
                                                <td class="td text-gray-600" x-text="cell"></td>
                                            </template>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <x-button variant="secondary" x-on:click="reset()">{{ __('crm.import.back') }}</x-button>
                        <x-button x-on:click="runPreview()" x-bind:disabled="!canPreview">{{ __('crm.import.preview_btn') }}</x-button>
                    </div>
                </div>

                {{-- ۳) پیش‌نمایش --}}
                <div x-show="step === 'preview'" x-cloak class="space-y-5">
                    <template x-if="preview">
                        <div class="space-y-5">
                            <div class="grid grid-cols-3 gap-3">
                                <div class="rounded-xl bg-emerald-50 px-4 py-3">
                                    <p class="text-xs text-emerald-700">{{ __('crm.import.preview_new') }}</p>
                                    <p class="mt-0.5 text-2xl font-bold text-emerald-800" x-fa-text="preview.counts.new"></p>
                                </div>
                                <div class="rounded-xl bg-amber-50 px-4 py-3">
                                    <p class="text-xs text-amber-700">{{ __('crm.import.preview_duplicates') }}</p>
                                    <p class="mt-0.5 text-2xl font-bold text-amber-800" x-fa-text="preview.counts.duplicates"></p>
                                </div>
                                <div class="rounded-xl bg-red-50 px-4 py-3">
                                    <p class="text-xs text-red-700">{{ __('crm.import.preview_invalid') }}</p>
                                    <p class="mt-0.5 text-2xl font-bold text-red-800" x-fa-text="preview.counts.invalid"></p>
                                </div>
                            </div>

                            <div x-show="preview.samples.duplicates.length || preview.samples.invalid.length">
                                <p class="mb-2 text-xs font-medium text-gray-500">{{ __('crm.import.samples_skipped') }}</p>
                                <ul class="divide-y divide-gray-50 rounded-xl border border-gray-100 text-sm">
                                    <template x-for="item in [...preview.samples.duplicates, ...preview.samples.invalid]" :key="item.row + item.reason">
                                        <li class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5">
                                            <span class="text-gray-700">
                                                <span class="text-xs text-gray-400" x-fa-text="item.row"></span>
                                                <span x-text="item.name"></span>
                                            </span>
                                            <span class="flex items-center gap-3 text-xs">
                                                <span class="text-gray-500" dir="ltr" x-fa-text="item.phone"></span>
                                                <span class="text-amber-700" x-text="item.reason"></span>
                                            </span>
                                        </li>
                                    </template>
                                </ul>
                            </div>

                            <p x-show="preview.counts.new === 0" class="text-sm text-amber-700">{{ __('crm.import.nothing_to_import') }}</p>
                        </div>
                    </template>

                    <div class="flex flex-wrap gap-2">
                        <x-button variant="secondary" x-on:click="step = 'mapping'">{{ __('crm.import.back') }}</x-button>
                        <x-button variant="success" x-on:click="confirm()" x-bind:disabled="busy || !preview || preview.counts.new === 0">{{ __('crm.import.confirm_btn') }}</x-button>
                    </div>
                </div>

                {{-- ۴) پایان --}}
                <div x-show="step === 'done'" x-cloak class="space-y-5">
                    <template x-if="result">
                        <div class="space-y-4">
                            <div class="grid grid-cols-2 gap-3">
                                <div class="rounded-xl bg-emerald-50 px-4 py-3">
                                    <p class="text-xs text-emerald-700">{{ __('crm.import.result_created') }}</p>
                                    <p class="mt-0.5 text-2xl font-bold text-emerald-800" x-fa-text="result.created"></p>
                                </div>
                                <div class="rounded-xl bg-amber-50 px-4 py-3">
                                    <p class="text-xs text-amber-700">{{ __('crm.import.result_skipped') }}</p>
                                    <p class="mt-0.5 text-2xl font-bold text-amber-800" x-fa-text="result.duplicates + result.invalid"></p>
                                </div>
                            </div>
                            <a x-show="result.report_url" :href="result.report_url" class="inline-flex items-center gap-2 text-sm font-medium text-indigo-600 hover:text-indigo-700">
                                <x-icon name="document" class="h-4 w-4" />
                                {{ __('crm.import.download_report') }}
                            </a>
                        </div>
                    </template>

                    <div class="flex flex-wrap gap-2">
                        <x-button x-on:click="reset()">{{ __('crm.import.new_import') }}</x-button>
                        <x-button variant="secondary" x-on:click="window.location.reload()">{{ __('crm.import.reload') }}</x-button>
                        <x-button variant="ghost" :href="route('admin.customers')">{{ __('crm.customers.title') }}</x-button>
                    </div>
                </div>
            </div>
        </x-card>

        {{-- ───────────── تاریخچه‌ها ───────────── --}}
        <div class="grid gap-6 xl:grid-cols-2">
            <x-card :title="__('crm.sync.history')" :padding="false">
                @if ($syncRuns->isEmpty())
                    <x-empty-state icon="refresh" :title="__('crm.sync.never')" :description="__('crm.sync.subtitle')" />
                @else
                    <x-table :cols="5">
                        <x-slot:head>
                            <th class="th">{{ __('crm.sync.columns.time') }}</th>
                            <th class="th">{{ __('crm.sync.columns.trigger') }}</th>
                            <th class="th">{{ __('crm.sync.columns.status') }}</th>
                            <th class="th">{{ __('crm.sync.stats.created') }}</th>
                            <th class="th">{{ __('crm.sync.columns.duration') }}</th>
                        </x-slot:head>
                        @foreach ($syncRuns as $run)
                            <tr>
                                <td class="td text-gray-700">{{ jdatetime($run->started_at) }}</td>
                                <td class="td text-gray-500">{{ __('crm.sync.triggers.'.$run->trigger_type) }}</td>
                                <td class="td">
                                    <x-badge :color="$run->status === 'success' ? 'green' : ($run->status === 'failed' ? 'red' : 'amber')" dot>
                                        {{ __('crm.sync.statuses.'.$run->status) }}
                                    </x-badge>
                                </td>
                                <td class="td text-gray-700">{{ fa($run->customers_created) }}</td>
                                <td class="td text-gray-500">{{ $run->durationSeconds() !== null ? __('crm.sync.seconds', ['n' => fa($run->durationSeconds())]) : '—' }}</td>
                            </tr>
                        @endforeach
                    </x-table>
                @endif
            </x-card>

            <x-card :title="__('crm.import.history')" :padding="false">
                @if ($batches->isEmpty())
                    <x-empty-state icon="upload" :title="__('crm.import.title')" :description="__('crm.import.subtitle')" />
                @else
                    <x-table :cols="5">
                        <x-slot:head>
                            <th class="th">{{ __('crm.import.columns.time') }}</th>
                            <th class="th">{{ __('crm.import.columns.file') }}</th>
                            <th class="th">{{ __('crm.import.columns.new') }}</th>
                            <th class="th">{{ __('crm.import.columns.skipped') }}</th>
                            <th class="th">{{ __('crm.import.columns.report') }}</th>
                        </x-slot:head>
                        @foreach ($batches as $batch)
                            <tr>
                                <td class="td text-gray-700">{{ jdatetime($batch->created_at) }}</td>
                                <td class="td max-w-[10rem] truncate text-gray-600" title="{{ $batch->filename }}">{{ $batch->filename }}</td>
                                <td class="td text-gray-700">{{ $batch->isCompleted() ? fa($batch->created_count) : '—' }}</td>
                                <td class="td text-gray-700">{{ $batch->isCompleted() ? fa($batch->duplicate_count + $batch->invalid_count) : '—' }}</td>
                                <td class="td">
                                    @if ($batch->report_path)
                                        <a href="{{ route('admin.imports.report', $batch) }}" class="text-indigo-600 hover:text-indigo-700">{{ __('crm.import.columns.report') }}</a>
                                    @else
                                        <span class="text-gray-300">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </x-table>
                @endif
            </x-card>
        </div>
    </div>
@endsection
