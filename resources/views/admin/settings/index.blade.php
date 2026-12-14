@extends('layouts.app')

@section('title', __('settings.title'))
@section('heading', __('settings.title'))
@section('subheading', __('settings.subtitle'))

@section('content')
    <div
        class="space-y-6"
        x-data="settingsForm({ values: @js($values), updateUrl: '{{ $updateUrl }}' })"
    >
        <div class="grid gap-6 xl:grid-cols-3">
            {{-- فرم تنظیمات --}}
            <div class="space-y-6 xl:col-span-2">
                <x-card :title="__('settings.sections.pool')" :subtitle="__('settings.sections.pool_sub')">
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label class="label" for="s-claim-cap">{{ __('settings.fields.claim_cap') }}</label>
                            <input id="s-claim-cap" type="number" min="1" max="500" x-model.number="form.claim_cap" class="input" dir="ltr">
                            <p class="mt-1 text-xs text-gray-400">{{ __('settings.hints.claim_cap') }}</p>
                            <p class="mt-1 text-xs text-red-600" x-text="error('claim_cap')"></p>
                        </div>

                        <div>
                            <label class="label" for="s-claim-batch">{{ __('settings.fields.claim_batch_max') }}</label>
                            <input id="s-claim-batch" type="number" min="1" max="200" x-model.number="form.claim_batch_max" class="input" dir="ltr">
                            <p class="mt-1 text-xs text-gray-400">{{ __('settings.hints.claim_batch_max') }}</p>
                            <p class="mt-1 text-xs text-red-600" x-text="error('claim_batch_max')"></p>
                        </div>

                        <div>
                            <label class="label" for="s-idle-days">{{ __('settings.fields.idle_days') }}</label>
                            <input id="s-idle-days" type="number" min="0" max="365" x-model.number="form.idle_days" class="input" dir="ltr">
                            <p class="mt-1 text-xs text-gray-400">{{ __('settings.hints.idle_days') }}</p>
                            <p class="mt-1 text-xs text-red-600" x-text="error('idle_days')"></p>
                        </div>

                        <div>
                            <label class="label" for="s-idle-notice">{{ __('settings.fields.idle_notice_days') }}</label>
                            <input id="s-idle-notice" type="number" min="1" max="30" x-model.number="form.idle_notice_days" class="input" dir="ltr">
                            <p class="mt-1 text-xs text-gray-400">{{ __('settings.hints.idle_notice_days') }}</p>
                            <p class="mt-1 text-xs text-red-600" x-text="error('idle_notice_days')"></p>
                        </div>
                    </div>
                </x-card>

                <x-card title="پیامک خودکار پیش‌فاکتور" subtitle="تنظیمات پیامک و انتخاب نوع تحویل؛ کلید ارسال به‌صورت پیش‌فرض خاموش است.">
                    <div class="grid gap-5 sm:grid-cols-2">
                        <label class="flex items-center gap-3">
                            <input type="checkbox" x-model="form['proformas.sms_enabled']" class="rounded border-gray-300 text-indigo-600">
                            <span class="text-sm font-medium">فعال‌سازی ارسال خودکار پیامک</span>
                        </label>
                        <label class="flex items-center gap-3">
                            <input type="checkbox" x-model="form['proformas.sms_test_mode']" class="rounded border-gray-300 text-indigo-600">
                            <span class="text-sm font-medium">حالت آزمایش (ارسال فقط به شماره‌های آزمایش)</span>
                        </label>
                        <div>
                            <label class="label" for="s-proforma-test-numbers">{{ __('settings.fields.proformas.sms_test_numbers') }}</label>
                            <textarea id="s-proforma-test-numbers" rows="2" x-model="form['proformas.sms_test_numbers']" class="input"></textarea>
                            <p class="mt-1 text-xs text-gray-400">{{ __('settings.hints.proformas.sms_test_numbers') }}</p>
                            <p class="mt-1 text-xs text-red-600" x-text="error('proformas.sms_test_numbers')"></p>
                        </div>
                        <div>
                            <label class="label" for="s-proforma-daily-cap">{{ __('settings.fields.proformas.sms_daily_cap') }}</label>
                            <input id="s-proforma-daily-cap" type="number" min="0" x-model.number="form['proformas.sms_daily_cap']" class="input" dir="ltr">
                            <p class="mt-1 text-xs text-gray-400">{{ __('settings.hints.proformas.sms_daily_cap') }}</p>
                            <p class="mt-1 text-xs text-red-600" x-text="error('proformas.sms_daily_cap')"></p>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="label" for="s-proforma-public-url">{{ __('settings.fields.proformas.public_base_url') }}</label>
                            <input id="s-proforma-public-url" type="url" x-model="form['proformas.public_base_url']" class="input" dir="ltr">
                            <p class="mt-1 text-xs text-gray-400">{{ __('settings.hints.proformas.public_base_url') }}</p>
                            <p class="mt-1 text-xs text-red-600" x-text="error('proformas.public_base_url')"></p>
                        </div>
                        <label class="flex items-center gap-3">
                            <input type="checkbox" x-model="form['proformas.reminder_enabled']" class="rounded border-gray-300 text-indigo-600">
                            <span class="text-sm font-medium">{{ __('settings.fields.proformas.reminder_enabled') }}</span>
                        </label>
                        <div>
                            <label class="label" for="s-proforma-reminder-hours">{{ __('settings.fields.proformas.reminder_after_hours') }}</label>
                            <input id="s-proforma-reminder-hours" type="number" min="1" max="720" x-model.number="form['proformas.reminder_after_hours']" class="input" dir="ltr">
                            <p class="mt-1 text-xs text-gray-400">{{ __('settings.hints.proformas.reminder_after_hours') }}</p>
                            <p class="mt-1 text-xs text-red-600" x-text="error('proformas.reminder_after_hours')"></p>
                        </div>
                    </div>
                </x-card>

                <x-card :title="__('settings.sections.messaging')" :subtitle="__('settings.sections.messaging_sub')">
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="label" for="s-shop-url">{{ __('settings.fields.shop_url') }}</label>
                            <input id="s-shop-url" type="url" x-model="form.shop_url" class="input" dir="ltr" placeholder="https://ghamami24.ir">
                            <p class="mt-1 text-xs text-gray-400">{{ __('settings.hints.shop_url') }}</p>
                            <p class="mt-1 text-xs text-red-600" x-text="error('shop_url')"></p>
                        </div>

                        <div>
                            <label class="label" for="s-suffix">{{ __('settings.fields.sms_unsubscribe_suffix') }}</label>
                            <input id="s-suffix" type="text" maxlength="30" x-model="form.sms_unsubscribe_suffix" class="input">
                            <p class="mt-1 text-xs text-gray-400">{{ __('settings.hints.sms_unsubscribe_suffix') }}</p>
                            <p class="mt-1 text-xs text-red-600" x-text="error('sms_unsubscribe_suffix')"></p>
                        </div>

                        <div>
                            <label class="label" for="s-msg-batch">{{ __('settings.fields.messaging_batch_max') }}</label>
                            <input id="s-msg-batch" type="number" min="1" max="1000" x-model.number="form.messaging_batch_max" class="input" dir="ltr">
                            <p class="mt-1 text-xs text-gray-400">{{ __('settings.hints.messaging_batch_max') }}</p>
                            <p class="mt-1 text-xs text-red-600" x-text="error('messaging_batch_max')"></p>
                        </div>

                        <div>
                            <label class="label" for="s-sms-price">{{ __('settings.fields.sms_price_per_part') }}</label>
                            <input id="s-sms-price" type="number" min="0" max="1000000" x-model.number="form.sms_price_per_part" class="input" dir="ltr">
                            <p class="mt-1 text-xs text-gray-400">{{ __('settings.hints.sms_price_per_part') }}</p>
                            <p class="mt-1 text-xs text-red-600" x-text="error('sms_price_per_part')"></p>
                        </div>

                        <div>
                            <label class="label" for="s-sms-currency">{{ __('settings.fields.sms_currency') }}</label>
                            <input id="s-sms-currency" type="text" maxlength="20" x-model="form.sms_currency" class="input">
                            <p class="mt-1 text-xs text-gray-400">{{ __('settings.hints.sms_currency') }}</p>
                            <p class="mt-1 text-xs text-red-600" x-text="error('sms_currency')"></p>
                        </div>
                    </div>

                    <div class="mt-6 flex items-center justify-between gap-3 border-t border-gray-100 pt-4">
                        <a href="{{ route('admin.issues') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-700">
                            {{ __('issues.sites.title') }} ←
                        </a>
                        <x-button x-on:click="save()" loading="saving">
                            <x-icon name="check-circle" class="h-4 w-4" />
                            {{ __('settings.save') }}
                        </x-button>
                    </div>
                </x-card>
            </div>

            {{-- وضعیت اتصالات سرور (فقط خواندنی) --}}
            <div class="space-y-6">
                <x-card :title="__('settings.sections.integrations')" :subtitle="__('settings.sections.integrations_sub')">
                    <ul class="divide-y divide-gray-100 text-sm">
                        <li class="py-3 first:pt-0">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-medium text-gray-800">{{ __('settings.integrations.crm') }}</span>
                                <x-badge :color="$integrations['crm_ready'] ? 'green' : 'amber'" dot>
                                    {{ $integrations['crm_ready'] ? __('settings.integrations.ready') : __('settings.integrations.not_configured') }}
                                </x-badge>
                            </div>
                            <p class="mt-1 truncate text-xs text-gray-400" dir="ltr">{{ $integrations['crm_url'] }}</p>
                            <p class="mt-1 text-xs text-gray-500">
                                @if ($integrations['last_sync'])
                                    {{ __('settings.integrations.last_sync', ['time' => jdatetime($integrations['last_sync']->started_at)]) }}
                                @else
                                    {{ __('settings.integrations.never_synced') }}
                                @endif
                            </p>
                        </li>

                        <li class="py-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-medium text-gray-800">{{ __('settings.integrations.sms') }}</span>
                                <x-badge :color="$integrations['sms_ready'] ? 'green' : 'amber'" dot>
                                    {{ $integrations['sms_ready'] ? __('settings.integrations.ready') : __('settings.integrations.not_configured') }}
                                </x-badge>
                            </div>
                            <p class="mt-1 text-xs text-gray-500">{{ __('settings.integrations.sms_from', ['from' => fa($integrations['sms_from'])]) }}</p>
                        </li>

                        <li class="py-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-medium text-gray-800">{{ __('settings.integrations.rubika') }}</span>
                                <x-badge :color="$integrations['rubika_ready'] ? 'green' : 'gray'" dot>
                                    {{ $integrations['rubika_ready'] ? __('settings.integrations.ready') : __('settings.integrations.disabled') }}
                                </x-badge>
                            </div>
                        </li>

                        <li class="py-3 last:pb-0">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-medium text-gray-800">{{ __('settings.integrations.queue') }}</span>
                                <x-badge color="indigo">{{ $integrations['queue_connection'] }}</x-badge>
                            </div>
                        </li>
                    </ul>
                </x-card>
            </div>
        </div>
    </div>
@endsection
