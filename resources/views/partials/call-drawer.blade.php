{{-- پنجره‌ی تماس (Drawer). باید داخل عنصری با x-data="callDrawer(...)" قرار بگیرد. --}}
<div
    x-show="open"
    x-cloak
    x-on:keydown.escape.window="if (open) close()"
    x-on:keydown.ctrl.enter.window="if (open) save(false)"
    class="fixed inset-0 z-50"
    role="dialog"
    aria-modal="true"
    aria-label="{{ __('work.call.title') }}"
>
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="absolute inset-0 bg-gray-900/40 backdrop-blur-[2px]"
        x-on:click="close()"
    ></div>

    <div class="pointer-events-none absolute inset-0 flex items-end sm:items-stretch sm:justify-start">
        <div
            x-show="open"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="translate-y-full sm:translate-y-0 sm:translate-x-full"
            x-transition:enter-end="translate-y-0 translate-x-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="translate-y-0 translate-x-0"
            x-transition:leave-end="translate-y-full sm:translate-y-0 sm:translate-x-full"
            class="pointer-events-auto flex max-h-[92vh] w-full flex-col rounded-t-2xl bg-white shadow-float sm:h-full sm:max-h-none sm:max-w-xl sm:rounded-none sm:rounded-s-2xl"
        >
            {{-- سربرگ --}}
            <div class="flex items-start justify-between gap-3 border-b border-gray-100 px-5 py-4">
                <div class="min-w-0" x-show="current">
                    <p class="truncate text-base font-semibold text-gray-900" x-text="current?.name || '{{ __('work.my_customers.unnamed') }}'"></p>
                    <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-gray-500">
                        <a :href="'tel:' + (current?.phone || '')" class="font-medium text-indigo-600 hover:text-indigo-700" dir="ltr" x-fa-text="current?.phone"></a>
                        <span x-show="current?.grade" class="rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700" x-text="current?.grade"></span>
                        <span x-show="current?.accounting_ref" class="text-xs text-gray-400" x-fa-text="current?.accounting_ref"></span>
                    </div>
                </div>
                <button type="button" x-on:click="close()" class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-600" aria-label="{{ __('ui.actions.close') }}">
                    <x-icon name="x" class="h-5 w-5" />
                </button>
            </div>

            {{-- بدنه --}}
            <div class="min-h-0 flex-1 space-y-6 overflow-y-auto p-5">
                <template x-if="current">
                    <div class="space-y-6">
                        <div x-show="form.do_not_contact || current.do_not_contact" class="flex items-start gap-2 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                            <x-icon name="exclamation" class="mt-0.5 h-5 w-5 shrink-0" />
                            <p>{{ __('work.call.dnc_warning') }}</p>
                        </div>

                        {{-- نتیجه‌ی تماس --}}
                        <div>
                            <p class="label">{{ __('work.call.status') }}</p>
                            <div class="flex flex-wrap gap-2">
                                <template x-for="s in statuses" :key="s.id">
                                    <button
                                        type="button"
                                        x-on:click="pickStatus(s.id)"
                                        class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-medium transition"
                                        :class="Number(form.status_id) === s.id ? 'ring-2 ring-current ring-offset-1' : 'opacity-70 hover:opacity-100'"
                                        :style="badgeStyle(s.color)"
                                    >
                                        <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                        <span x-text="s.name"></span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        {{-- یادداشت: صحبت‌های مشتری و کارشناس به‌صورت جداگانه --}}
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="label" for="call-customer-note">
                                    <span class="mr-1 inline-block h-2 w-2 rounded-full bg-sky-500 align-middle"></span>
                                    {{ __('work.call.customer_note') }}
                                </label>
                                <textarea
                                    id="call-customer-note"
                                    x-ref="customerNote"
                                    x-model="form.customer_note"
                                    rows="4"
                                    maxlength="2000"
                                    class="input"
                                    placeholder="{{ __('work.call.customer_note_placeholder') }}"
                                ></textarea>
                            </div>

                            <div>
                                <label class="label" for="call-agent-note">
                                    <span class="mr-1 inline-block h-2 w-2 rounded-full bg-indigo-500 align-middle"></span>
                                    {{ __('work.call.agent_note') }}
                                </label>
                                <textarea
                                    id="call-agent-note"
                                    x-model="form.agent_note"
                                    rows="4"
                                    maxlength="2000"
                                    class="input"
                                    placeholder="{{ __('work.call.agent_note_placeholder') }}"
                                ></textarea>
                            </div>
                        </div>

                        {{-- پیگیری بعدی --}}
                        <div>
                            <p class="label">{{ __('work.call.followup') }}</p>

                            <p x-show="isFinal" class="rounded-xl bg-gray-50 px-4 py-3 text-sm text-gray-500">{{ __('work.call.final_no_followup') }}</p>

                            <div x-show="!isFinal" class="space-y-3">
                                <div class="flex flex-wrap gap-2">
                                    @foreach (['evening', 'tomorrow', 'in3', 'week'] as $preset)
                                        <button type="button" x-on:click="setFollowup('{{ $preset }}')" class="rounded-full border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-600 transition hover:border-indigo-300 hover:text-indigo-700">
                                            {{ __('work.call.presets.'.$preset) }}
                                        </button>
                                    @endforeach
                                    <button type="button" x-show="form.followup_at" x-on:click="form.followup_at = ''" class="rounded-full px-3 py-1.5 text-xs font-medium text-red-600 transition hover:bg-red-50">
                                        {{ __('work.call.clear_followup') }}
                                    </button>
                                </div>
                                @include('partials.jalali-picker', [
                                    'model' => 'form.followup_at',
                                    'withTime' => true,
                                    'placeholder' => 'انتخاب تاریخ و ساعت شمسی…',
                                ])
                                <p x-show="followupPreview" class="text-xs text-indigo-700" x-text="followupPreview"></p>
                            </div>
                        </div>

                        {{-- علامت‌ها --}}
                        <div>
                            <p class="label">{{ __('work.call.ticks_title') }}</p>
                            <div class="space-y-2.5">
                                <label class="flex cursor-pointer items-center gap-2.5 text-sm text-gray-700">
                                    <input type="checkbox" x-model="form.wants_visit" class="h-4 w-4 rounded border-gray-300 text-indigo-600">
                                    {{ __('work.call.wants_visit') }}
                                </label>
                                <label class="flex cursor-pointer items-center gap-2.5 text-sm text-gray-700">
                                    <input type="checkbox" x-model="form.wants_link" class="h-4 w-4 rounded border-gray-300 text-indigo-600">
                                    {{ __('work.call.wants_link') }}
                                </label>
                                <label class="flex cursor-pointer items-center gap-2.5 text-sm text-red-600">
                                    <input type="checkbox" x-model="form.do_not_contact" class="h-4 w-4 rounded border-gray-300 text-red-600">
                                    {{ __('work.call.dnc') }}
                                </label>
                            </div>
                        </div>

                        {{-- پیام‌ها + نوشتن پیامک اختصاصی با شمارش تعداد پیامک و هزینه --}}
                        <div class="rounded-2xl border border-gray-100 bg-gray-50/50 p-4 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="label !mb-0">{{ __('messaging.drawer.title') }}</p>
                                @can('messages.logs_own')
                                    <a href="{{ route('agent.messages.logs') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-700">
                                        {{ __('ui.nav.my_message_logs') }} ←
                                    </a>
                                @endcan
                            </div>

                            <div class="flex flex-wrap items-center gap-3">
                                @can('messages.send')
                                    <x-button
                                        variant="secondary"
                                        size="sm"
                                        x-on:click="sendLink()"
                                        x-bind:disabled="!messagingAvailable || sendingLink || current.do_not_contact"
                                    >
                                        <x-icon name="send" class="h-4 w-4" />
                                        <span x-text="sendingLink ? @js(__('messaging.drawer.sending')) : @js(__('messaging.drawer.send_link'))"></span>
                                    </x-button>
                                @endcan
                                <span x-show="current.wants_link" class="rounded-full bg-sky-50 px-2.5 py-1 text-[11px] font-medium text-sky-700">{{ __('work.my_customers.tick_link') }}</span>
                            </div>

                            {{-- باکس نوشتن پیامک دلخواه برای مشتری --}}
                            @can('messages.send')
                            <div class="space-y-2 border-t border-gray-100 pt-3">
                                <label class="label !mb-1" for="custom-sms-box">{{ __('messaging.custom_sms.title') }}</label>
                                <textarea
                                    id="custom-sms-box"
                                    x-model="customSmsText"
                                    rows="3"
                                    maxlength="1000"
                                    class="input bg-white"
                                    placeholder="{{ __('messaging.custom_sms.placeholder') }}"
                                    :disabled="current.do_not_contact || sendingCustomSms"
                                ></textarea>

                                <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-gray-500">
                                    <div class="flex flex-wrap items-center gap-3">
                                        <span>
                                            <strong class="text-gray-700" x-fa-text="smsStats.parts"></strong>
                                            {{ __('messaging.custom_sms.parts', ['n' => '']) }}
                                        </span>
                                        <span class="text-gray-300">·</span>
                                        <span>
                                            <span x-fa-text="smsStats.chars"></span>
                                            {{ __('messaging.templates.form.chars', ['n' => '']) }}
                                        </span>
                                        <span class="text-gray-300">·</span>
                                        <span class="font-medium text-indigo-700" x-text="formattedSmsCost"></span>
                                    </div>

                                    <x-button
                                        size="sm"
                                        x-on:click="sendCustomSms()"
                                        x-bind:disabled="!messagingAvailable || sendingCustomSms || current.do_not_contact || !customSmsText.trim()"
                                    >
                                        <x-icon name="send" class="h-4 w-4" />
                                        <span x-text="sendingCustomSms ? @js(__('messaging.custom_sms.sending_btn')) : @js(__('messaging.custom_sms.send_btn'))"></span>
                                    </x-button>
                                </div>
                            </div>
                            @endcan

                            <p x-show="!messagingAvailable" class="text-xs text-amber-700">{{ __('messaging.drawer.unavailable') }}</p>
                            <p x-show="messagingAvailable" class="text-xs text-gray-400">{{ __('messaging.drawer.rubika_note') }}</p>

                            <p x-show="messages.length === 0" class="text-sm text-gray-400">{{ __('messaging.drawer.none') }}</p>
                            <ul class="space-y-1.5">
                                <template x-for="m in messages" :key="m.id">
                                    <li class="flex flex-wrap items-center gap-2 text-xs text-gray-500">
                                        <span class="font-medium text-gray-700" x-text="channelLabel(m.channel)"></span>
                                        <span
                                            class="rounded-full px-2 py-0.5 font-medium"
                                            :class="m.status === 'sent' ? 'bg-emerald-50 text-emerald-700' : (m.status === 'failed' ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-700')"
                                            x-text="messageStatusLabel(m.status)"
                                        ></span>
                                        <span x-text="m.at"></span>
                                        <span x-show="m.error" class="text-red-600" x-text="m.error"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>

                        {{-- تاریخچه --}}
                        <div>
                            <p class="label">{{ __('work.call.history') }}</p>
                            <p x-show="timeline.length === 0" class="text-sm text-gray-400">{{ __('work.call.no_history') }}</p>
                            <ol class="space-y-3 border-s-2 border-gray-100 ps-4">
                                <template x-for="log in timeline" :key="log.id">
                                    <li class="relative">
                                        <span class="absolute -start-[1.4rem] top-1.5 h-2.5 w-2.5 rounded-full bg-gray-300"></span>
                                        <div class="flex flex-wrap items-center gap-2 text-xs text-gray-500">
                                            <span class="font-medium text-gray-700" x-text="log.user"></span>
                                            <span x-text="log.ago"></span>
                                            <span x-show="log.status" class="inline-flex items-center rounded-full px-2 py-0.5 font-medium" :style="badgeStyle(log.color)" x-text="log.status"></span>
                                        </div>
                                        {{-- یادداشت‌های تفکیک‌شده (تماس‌های جدید) --}}
                                        <div x-show="log.customer_note || log.agent_note" class="mt-2 space-y-2">
                                            <div x-show="log.customer_note" class="rounded-xl border border-sky-100 bg-sky-50/70 px-3 py-2">
                                                <p class="whitespace-pre-line text-sm leading-6 text-gray-700">
                                                    <span class="font-semibold text-sky-700">{{ __('work.call.history_customer') }}</span>
                                                    <span x-text="log.customer_note"></span>
                                                </p>
                                            </div>
                                            <div x-show="log.agent_note" class="rounded-xl border border-indigo-100 bg-indigo-50/70 px-3 py-2">
                                                <p class="whitespace-pre-line text-sm leading-6 text-gray-700">
                                                    <span class="font-semibold text-indigo-700">{{ __('work.call.history_agent') }}</span>
                                                    <span x-text="log.agent_note"></span>
                                                </p>
                                            </div>
                                        </div>

                                        {{-- سازگاری با یادداشت‌های ثبت‌شده‌ی قبلی (تک‌فیلد) --}}
                                        <p x-show="!log.customer_note && !log.agent_note && log.note" class="mt-1 whitespace-pre-line text-sm leading-6 text-gray-700" x-text="log.note"></p>
                                        <p x-show="log.followup" class="mt-1 text-xs text-indigo-600">{{ __('work.call.followup_at') }} <span x-text="log.followup"></span></p>
                                    </li>
                                </template>
                            </ol>
                        </div>
                    </div>
                </template>
            </div>

            {{-- پایین --}}
            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-gray-100 bg-gray-50/60 px-5 py-3 sm:rounded-b-2xl">
                <x-button variant="secondary" x-on:click="close()">{{ __('work.call.cancel') }}</x-button>
                @can('calls.record')
                    <x-button variant="secondary" x-show="hasNext" x-on:click="save(true)" loading="saving">{{ __('work.call.save_next') }}</x-button>
                    <x-button x-on:click="save(false)" loading="saving">{{ __('work.call.save') }}</x-button>
                @endcan
            </div>
        </div>
    </div>
</div>
