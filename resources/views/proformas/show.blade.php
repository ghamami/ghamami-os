@extends('layouts.app')

@section('title', __('proformas.details.title').' · '.$proforma->number)
@section('heading', __('proformas.details.title'))
@section('subheading', $proforma->number)
@section('actions')
    <div class="flex flex-wrap gap-2">
        <x-button :href="route('proformas.index')" variant="secondary">{{ __('proformas.list') }}</x-button>
        @if ($proforma->source === \App\Models\Proforma::SOURCE_MANUAL && auth()->user()->hasPermission('proformas.manual'))
            <x-button :href="route('proformas.edit', $proforma)" variant="ghost">{{ __('proformas.actions.edit') }}</x-button>
        @endif
    </div>
@endsection

@section('content')
    @php
        $unit = config('proformas.display_unit', 'rial');
        $amount = $proforma->total_before_discount;
        if ($amount !== null && $unit === 'toman') {
            $amount /= 10;
        }
        $config = [
            'dueAt' => $proforma->due_at?->format('Y-m-d\TH:i') ?? '',
            'note' => $proforma->note ?? '',
            'urls' => [
                'schedule' => route('proformas.schedule', $proforma),
                'warehouse' => route('proformas.warehouse', $proforma),
                'sent' => route('proformas.sent', $proforma),
                'cancel' => route('proformas.cancel', $proforma),
                'revert' => route('proformas.revert', $proforma),
            ],
        ];
        $borderTones = [
            'green' => 'border-emerald-500',
            'gray' => 'border-gray-400',
            'red' => 'border-red-500',
            'amber' => 'border-amber-400',
            'slate' => 'border-slate-300',
        ];
    @endphp

    <div class="space-y-6" x-data="proformaDetail(@js($config))">
        <div class="grid gap-6 xl:grid-cols-3">
            <div class="space-y-6 xl:col-span-2">
                <x-card @class(['!border-red-400 !bg-red-50/70' => $proforma->statusColor() === 'red'])>
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xl font-bold text-gray-900" dir="ltr">{{ $proforma->number }}</span>
                                <x-badge :color="$proforma->statusColor()" dot>{{ __('proformas.status.'.$proforma->status) }}</x-badge>
                                <x-badge color="gray">{{ __('proformas.source.'.$proforma->source) }}</x-badge>
                                @if ($proforma->isPriceExpired())
                                    <x-badge color="red" dot>{{ __('proformas.details.price_expired') }}</x-badge>
                                @endif
                            </div>
                            <p class="mt-2 text-sm text-gray-500">{{ __('proformas.columns.registered_at') }}: {{ jdatetime($proforma->registered_at) }}</p>
                        </div>
                        <div class="rounded-xl bg-gray-50 px-4 py-3 text-end">
                            <p class="text-xs text-gray-500">{{ __('proformas.columns.amount') }} ({{ $unit === 'toman' ? 'تومان' : 'ریال' }})</p>
                            <p class="mt-1 text-lg font-bold text-gray-900">{{ $amount === null ? '—' : fa_num($amount, $unit === 'toman' ? 1 : 0) }}</p>
                        </div>
                    </div>

                    @if ($proforma->cancellation_reason)
                        <div class="mt-5 rounded-xl border border-gray-200 bg-gray-50 px-4 py-3">
                            <p class="text-xs font-medium text-gray-500">{{ __('proformas.details.cancel_reason') }}</p>
                            <p class="mt-1 whitespace-pre-wrap text-sm text-gray-800">{{ $proforma->cancellation_reason }}</p>
                        </div>
                    @endif

                    @if ($proforma->note)
                        <div class="mt-4 rounded-xl border border-indigo-100 bg-indigo-50/50 px-4 py-3">
                            <p class="text-xs font-medium text-indigo-700">{{ __('proformas.fields.note') }}</p>
                            <p class="mt-1 whitespace-pre-wrap break-words text-sm text-gray-800">{{ $proforma->note }}</p>
                        </div>
                    @endif
                </x-card>

                @if (auth()->user()->hasPermission('proformas.schedule'))
                    <x-card :title="__('proformas.actions.schedule')">
                        <form class="space-y-4" x-on:submit.prevent="saveSchedule()">
                            <div class="grid gap-4 md:grid-cols-2">
                                <div>
                                    <label class="label">{{ __('proformas.fields.due_at') }}</label>
                                    @include('partials.jalali-picker', ['name' => 'due_at', 'model' => 'form.due_at', 'value' => $config['dueAt'], 'withTime' => true])
                                </div>
                                <div>
                                    <label for="schedule-note" class="label">{{ __('proformas.fields.note') }}</label>
                                    <textarea id="schedule-note" x-model="form.note" rows="3" maxlength="5000" class="input"></textarea>
                                </div>
                            </div>
                            <x-button type="submit" loading="saving">{{ __('proformas.actions.save') }}</x-button>
                        </form>
                    </x-card>
                @endif

                <x-card :title="__('proformas.details.timeline')">
                    @if ($timeline->isEmpty())
                        <p class="text-sm text-gray-400">{{ __('proformas.details.no_timeline') }}</p>
                    @else
                        <ol class="space-y-5">
                            @foreach ($timeline as $event)
                                    <li class="relative border-s border-gray-200 ps-5">
                                        <span class="absolute -start-1.5 top-1 h-3 w-3 rounded-full bg-indigo-400 ring-4 ring-white"></span>
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                        <p class="text-sm font-semibold text-gray-800">{{ $auditPresenter->eventTitle($event->action) }}</p>
                                        <time class="text-xs text-gray-400">{{ jdatetime($event->created_at) }}</time>
                                    </div>
                                    <p class="mt-1 text-xs text-gray-500">{{ $event->user?->name ?? '—' }}</p>
                                    @if ($auditChanges[$event->id] !== [])
                                        <details class="mt-2 rounded-lg bg-gray-50 p-3">
                                            <summary class="cursor-pointer text-xs font-medium text-indigo-700">مشاهدهٔ تغییرات</summary>
                                            <div class="mt-3 divide-y divide-gray-200/70">
                                                @foreach ($auditChanges[$event->id] as $change)
                                                    <div class="grid grid-cols-[minmax(6rem,0.7fr)_minmax(0,2fr)] items-center gap-3 py-2 first:pt-0 last:pb-0">
                                                        <p class="text-xs font-medium text-gray-500">{{ $change['label'] }}</p>
                                                        <div class="flex min-w-0 flex-wrap items-center gap-2 text-xs text-gray-700">
                                                            @if ($change['before_status_color'])
                                                                <x-badge :color="$change['before_status_color']">{{ $change['before'] }}</x-badge>
                                                            @else
                                                                <span class="break-words">{{ $change['before'] }}</span>
                                                            @endif
                                                            <span class="text-gray-400" aria-label="به">←</span>
                                                            @if ($change['after_status_color'])
                                                                <x-badge :color="$change['after_status_color']">{{ $change['after'] }}</x-badge>
                                                            @else
                                                                <span class="break-words">{{ $change['after'] }}</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </details>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </x-card>
            </div>

            <aside class="space-y-6">
                <x-card :title="__('proformas.details.customer')">
                    @if ($proforma->customer_name || $proforma->customer_mobile || $proforma->customer)
                        <dl class="space-y-3 text-sm">
                            <div><dt class="text-xs text-gray-400">{{ __('proformas.fields.customer_name') }}</dt><dd class="mt-1 font-medium text-gray-800">{{ $proforma->customer_name ?: $proforma->customer?->full_name ?: '—' }}</dd></div>
                            <div><dt class="text-xs text-gray-400">{{ __('proformas.fields.customer_mobile') }}</dt><dd class="mt-1 text-gray-700" dir="ltr">{{ $proforma->customer_mobile ?: $proforma->customer?->phone ?: '—' }}</dd></div>
                        </dl>
                    @else
                        <p class="text-sm text-gray-400">{{ __('proformas.details.no_customer') }}</p>
                    @endif
                </x-card>

                <x-card :title="__('proformas.details.accounting')">
                    <dl class="space-y-3 text-sm">
                        <div><dt class="text-xs text-gray-400">{{ __('proformas.fields.external_id') }}</dt><dd class="mt-1 font-mono text-gray-800" dir="ltr">{{ $proforma->external_id ?: '—' }}</dd></div>
                        <div><dt class="text-xs text-gray-400">{{ __('proformas.fields.fiscal_year') }}</dt><dd class="mt-1 text-gray-800">{{ fa($proforma->fiscal_year) }}</dd></div>
                        <div><dt class="text-xs text-gray-400">{{ __('proformas.details.price_valid') }}</dt><dd class="mt-1 text-gray-800">{{ jdatetime($proforma->priceValidUntil()) }}</dd></div>
                        <div class="border-t border-gray-100 pt-3 text-xs text-gray-400">{{ __('proformas.details.read_only') }}</div>
                    </dl>
                </x-card>

                <x-card :title="__('proformas.title')">
                    <dl class="space-y-3 text-sm">
                        <div><dt class="text-xs text-gray-400">{{ __('proformas.columns.due_at') }}</dt><dd class="mt-1 text-gray-800">{{ $proforma->due_at ? jdatetime($proforma->due_at) : __('proformas.details.no_due') }}</dd></div>
                        <div><dt class="text-xs text-gray-400">{{ __('proformas.delivery.preference') }}</dt><dd class="mt-1 text-gray-800">{{ __('proformas.delivery.preferences.'.$proforma->delivery_preference) }}</dd></div>
                        @if ($proforma->delivery_preference_at)
                            <div><dt class="text-xs text-gray-400">{{ __('proformas.delivery.selected_at') }}</dt><dd class="mt-1 text-gray-800">{{ jdatetime($proforma->delivery_preference_at) }}</dd></div>
                        @endif
                        @if ($proforma->delivery_preference === 'shipping' && $proforma->delivery_address)
                            <div class="sm:col-span-2"><dt class="text-xs text-gray-400">{{ __('proformas.delivery.address') }}</dt><dd class="mt-1 whitespace-pre-wrap break-words text-gray-800">{{ $proforma->delivery_address }}</dd></div>
                        @endif
                        <div><dt class="text-xs text-gray-400">تحویل به انبار</dt><dd class="mt-1 text-gray-800">{{ $proforma->warehouse_at ? jdatetime($proforma->warehouse_at) : '—' }}</dd></div>
                        <div><dt class="text-xs text-gray-400">زمان ارسال</dt><dd class="mt-1 text-gray-800">{{ $proforma->sent_at ? jdatetime($proforma->sent_at) : '—' }}</dd></div>
                        <div><dt class="text-xs text-gray-400">زمان لغو</dt><dd class="mt-1 text-gray-800">{{ $proforma->cancelled_at ? jdatetime($proforma->cancelled_at) : '—' }}</dd></div>
                        <div><dt class="text-xs text-gray-400">{{ __('proformas.details.created_by') }}</dt><dd class="mt-1 text-gray-800">{{ $proforma->creator?->name ?? '—' }}</dd></div>
                        <div><dt class="text-xs text-gray-400">{{ __('proformas.details.updated_by') }}</dt><dd class="mt-1 text-gray-800">{{ $proforma->updater?->name ?? '—' }}</dd></div>
                    </dl>
                </x-card>

                <x-card :title="__('proformas.actions.view')">
                    <div class="space-y-2">
                        @if ($proforma->status === \App\Models\Proforma::STATUS_PENDING && auth()->user()->hasPermission('proformas.stamp'))
                            <x-button class="w-full" x-on:click="action('{{ $config['urls']['warehouse'] }}')" loading="saving">{{ __('proformas.actions.warehouse') }}</x-button>
                        @endif
                        @if ($proforma->status === \App\Models\Proforma::STATUS_IN_WAREHOUSE && auth()->user()->hasPermission('proformas.stamp'))
                            <x-button class="w-full" variant="success" x-on:click="action('{{ $config['urls']['sent'] }}')" loading="saving">{{ __('proformas.actions.sent') }}</x-button>
                        @endif
                        @if (in_array($proforma->status, [\App\Models\Proforma::STATUS_PENDING, \App\Models\Proforma::STATUS_IN_WAREHOUSE], true) && auth()->user()->hasPermission('proformas.cancel'))
                            <x-button class="w-full" variant="danger" x-on:click="cancelOpen = !cancelOpen">{{ __('proformas.actions.cancel') }}</x-button>
                            <div x-show="cancelOpen" x-cloak class="space-y-2 rounded-xl border border-red-100 bg-red-50/50 p-3">
                                <label for="cancel-reason" class="label">{{ __('proformas.fields.reason') }}</label>
                                <textarea id="cancel-reason" x-model="cancelReason" maxlength="500" rows="3" class="input"></textarea>
                                <x-button class="w-full" variant="danger" x-on:click="cancel()" loading="saving">{{ __('proformas.actions.cancel') }}</x-button>
                            </div>
                        @endif
                        @if ($proforma->previous_status && auth()->user()->hasPermission('proformas.revert'))
                            <x-button class="w-full" variant="secondary" x-on:click="action('{{ $config['urls']['revert'] }}')" loading="saving">{{ __('proformas.actions.revert') }}</x-button>
                        @endif
                    </div>
                </x-card>
            </aside>
        </div>
    </div>
@endsection
