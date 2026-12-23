@php
    $unit = config('proformas.display_unit', 'rial');
    $amount = $proforma->total_before_discount;
    if ($amount !== null && $unit === 'toman') $amount /= 10;
    $detailConfig = [
        'id' => $proforma->id,
        'dueAt' => $proforma->due_at?->format('Y-m-d\TH:i') ?? '',
        'note' => $proforma->note ?? '',
        'urls' => [
            'schedule' => route('proformas.schedule', $proforma),
            'smsRetry' => route('proformas.sms.registered.retry', $proforma),
            'warehouse' => route('proformas.warehouse', $proforma),
            'sent' => route('proformas.sent', $proforma),
            'cancel' => route('proformas.cancel', $proforma),
            'revert' => route('proformas.revert', $proforma),
        ],
    ];
@endphp
<div class="space-y-5 {{ $proforma->statusColor() === 'red' ? '!border-red-400 !bg-red-50/70' : '' }}" x-data="proformaDetail(@js($detailConfig))">
    <div class="flex flex-wrap items-start justify-between gap-4 rounded-xl border border-gray-100 p-4">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <strong class="text-xl text-gray-900" dir="ltr">{{ $proforma->number }}</strong>
                <x-badge :color="$proforma->statusColor()" dot>{{ __('proformas.status.'.$proforma->status) }}</x-badge>
                <x-badge color="gray">{{ __('proformas.source.'.$proforma->source) }}</x-badge>
            </div>
            <p class="mt-2 text-sm text-gray-500">{{ $proforma->customer_name ?: $proforma->customer?->full_name ?: '—' }} · {{ $proforma->customer_mobile ?: $proforma->customer?->phone ?: '—' }}</p>
        </div>
        <div class="text-end">
            <p class="text-xs text-gray-500">{{ __('proformas.columns.amount') }} ({{ $unit === 'toman' ? 'تومان' : 'ریال' }})</p>
            <p class="mt-1 text-lg font-bold">{{ $amount === null ? '—' : fa_num($amount, $unit === 'toman' ? 1 : 0) }}</p>
        </div>
    </div>
    <div class="grid gap-3 sm:grid-cols-2">
        <div class="rounded-xl bg-gray-50 p-3 text-sm"><span class="text-gray-500">{{ __('proformas.columns.registered_at') }}:</span> {{ jdatetime($proforma->registered_at) }}</div>
        <div class="rounded-xl bg-gray-50 p-3 text-sm"><span class="text-gray-500">{{ __('proformas.columns.due_at') }}:</span> {{ $proforma->due_at ? jdatetime($proforma->due_at) : __('proformas.details.no_due') }}</div>
        <div class="rounded-xl bg-gray-50 p-3 text-sm"><span class="text-gray-500">{{ __('proformas.delivery.preference') }}:</span> {{ __('proformas.delivery.preferences.'.$proforma->delivery_preference) }}</div>
        @if ($proforma->delivery_preference_at)
            <div class="rounded-xl bg-gray-50 p-3 text-sm"><span class="text-gray-500">{{ __('proformas.delivery.selected_at') }}:</span> {{ jdatetime($proforma->delivery_preference_at) }}</div>
        @endif
        @if ($proforma->delivery_preference === 'shipping' && $proforma->delivery_address)
            <div class="rounded-xl bg-indigo-50/60 p-3 text-sm sm:col-span-2"><span class="font-medium text-indigo-700">{{ __('proformas.delivery.address') }}:</span><p class="mt-1 whitespace-pre-wrap break-words">{{ $proforma->delivery_address }}</p></div>
        @endif
        @if ($proforma->note)
            <div class="rounded-xl bg-indigo-50/60 p-3 text-sm sm:col-span-2"><span class="font-medium text-indigo-700">{{ __('proformas.fields.note') }}:</span><p class="mt-1 whitespace-pre-wrap break-words">{{ $proforma->note }}</p></div>
        @endif
        @if ($proforma->cancellation_reason)
            <div class="rounded-xl bg-red-50 p-3 text-sm sm:col-span-2"><span class="font-medium text-red-700">{{ __('proformas.details.cancel_reason') }}:</span><p class="mt-1 whitespace-pre-wrap">{{ $proforma->cancellation_reason }}</p></div>
        @endif
    </div>

    @php
        $registeredSmsStatus = $registeredNotification?->status;
    @endphp
    <section class="space-y-2 rounded-xl border border-gray-100 bg-gray-50/70 p-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="font-semibold text-gray-800">وضعیت پیامک ثبت پیش‌فاکتور</h3>
            @if ($registeredSmsStatus === \App\Models\ProformaNotification::STATUS_SENT)
                <x-badge color="green">ارسال موفق</x-badge>
            @elseif ($registeredSmsStatus === \App\Models\ProformaNotification::STATUS_FAILED)
                <x-badge color="red">ارسال ناموفق</x-badge>
            @elseif ($registeredSmsStatus === \App\Models\ProformaNotification::STATUS_UNCERTAIN)
                <x-badge color="amber">وضعیت ارسال نامشخص</x-badge>
            @elseif ($registeredSmsStatus === \App\Models\ProformaNotification::STATUS_PENDING)
                <x-badge color="gray">در صف ارسال</x-badge>
            @elseif ($registeredSmsStatus === \App\Models\ProformaNotification::STATUS_SENDING)
                <x-badge color="amber">در حال ارسال</x-badge>
            @else
                <x-badge color="gray">ارسال نشده</x-badge>
            @endif
        </div>
        @if ($registeredNotification?->sent_at)
            <p class="text-sm text-gray-600">زمان ارسال: {{ jdatetime($registeredNotification->sent_at) }}</p>
        @endif
        @if ($registeredSmsStatus === \App\Models\ProformaNotification::STATUS_FAILED && $registeredNotification?->error)
            <p class="text-sm text-red-700">{{ $registeredNotification->error }}</p>
        @endif
        @if ($registeredSmsStatus === \App\Models\ProformaNotification::STATUS_FAILED && auth()->user()->hasPermission('proformas.manual'))
            <x-button type="button" variant="danger" x-on:click="retryRegisteredSms()" loading="saving">
                ارسال مجدد پیامک
            </x-button>
        @endif
        </section>

    @if (auth()->user()->hasPermission('proformas.schedule'))
        <form class="grid gap-3 rounded-xl border border-gray-100 p-4 sm:grid-cols-2" x-on:submit.prevent="saveSchedule()">
            <div>
                <label class="label">{{ __('proformas.fields.due_at') }}</label>
                @include('partials.jalali-picker', ['name' => 'modal_due_at', 'model' => 'form.due_at', 'value' => $detailConfig['dueAt'], 'withTime' => true])
            </div>
            <div>
                <label class="label" for="modal-schedule-note">{{ __('proformas.fields.note') }}</label>
                <textarea id="modal-schedule-note" x-model="form.note" rows="3" maxlength="5000" class="input"></textarea>
                <x-button type="submit" class="mt-2" loading="saving">{{ __('proformas.actions.save') }}</x-button>
            </div>
        </form>
    @endif
    <div class="flex flex-wrap gap-2">
        @if ($proforma->source === \App\Models\Proforma::SOURCE_MANUAL && auth()->user()->hasPermission('proformas.manual'))
            <x-button type="button" variant="secondary" data-proforma-edit="{{ $proforma->id }}">ویرایش</x-button>
        @endif
        @if ($proforma->status === \App\Models\Proforma::STATUS_PENDING && auth()->user()->hasPermission('proformas.stamp'))
            <x-button x-on:click="action('{{ $detailConfig['urls']['warehouse'] }}')" loading="saving">{{ __('proformas.actions.warehouse') }}</x-button>
        @endif
        @if ($proforma->status === \App\Models\Proforma::STATUS_IN_WAREHOUSE && auth()->user()->hasPermission('proformas.stamp'))
            <x-button variant="success" x-on:click="action('{{ $detailConfig['urls']['sent'] }}')" loading="saving">{{ __('proformas.actions.sent') }}</x-button>
        @endif
        @if (in_array($proforma->status, [\App\Models\Proforma::STATUS_PENDING, \App\Models\Proforma::STATUS_IN_WAREHOUSE], true) && auth()->user()->hasPermission('proformas.cancel'))
            <x-button type="button" variant="danger" x-on:click="cancelOpen = !cancelOpen">{{ __('proformas.actions.cancel') }}</x-button>
            <div class="flex basis-full gap-2" x-show="cancelOpen" x-cloak>
                <input class="input" x-model="cancelReason" maxlength="500" placeholder="{{ __('proformas.fields.reason') }}">
                <x-button variant="danger" x-on:click="cancel()" loading="saving">{{ __('proformas.actions.cancel') }}</x-button>
            </div>
        @endif
        @if ($proforma->previous_status && auth()->user()->hasPermission('proformas.revert'))
            <x-button variant="secondary" x-on:click="action('{{ $detailConfig['urls']['revert'] }}')" loading="saving">{{ __('proformas.actions.revert') }}</x-button>
        @endif
    </div>
    <details class="rounded-xl border border-gray-100 p-4">
        <summary class="cursor-pointer text-sm font-semibold text-gray-700">{{ __('proformas.details.timeline') }}</summary>
        <ol class="mt-4 space-y-3">
            @forelse ($timeline as $event)
                <li class="border-s border-gray-200 ps-3">
                    <p class="text-sm font-medium">{{ $auditPresenter->eventTitle($event->action) }}</p>
                    <p class="mt-1 text-xs text-gray-500">{{ $event->user?->name ?? '—' }} · {{ jdatetime($event->created_at) }}</p>
                    @if (($auditChanges[$event->id] ?? []) !== [])
                        <div class="mt-2 space-y-1">
                            @foreach ($auditChanges[$event->id] as $change)
                                <p class="text-xs text-gray-600"><span class="font-medium">{{ $change['label'] }}:</span> {{ $change['before'] }} ← {{ $change['after'] }}</p>
                            @endforeach
                        </div>
                    @endif
                </li>
            @empty
                <li class="text-sm text-gray-400">{{ __('proformas.details.no_timeline') }}</li>
            @endforelse
        </ol>
    </details>
</div>
