@extends('layouts.app')

@section('title', $formTitle)
@section('heading', $formTitle)
@section('subheading', __('proformas.manual_customer_hint'))
@section('content')
    @php
        $formValues = [
            'fiscal_year' => $proforma?->fiscal_year ?? $initialFiscalYear,
            'number' => $proforma?->number ?? '',
            'customer_id' => $proforma?->customer_id ?? '',
            'customer_name' => $proforma?->customer_name ?? $proforma?->customer?->full_name ?? '',
            'customer_mobile' => $proforma?->customer_mobile ?? $proforma?->customer?->phone ?? '',
            'total_before_discount' => $proforma?->total_before_discount ?? '',
            'due_at' => $proforma?->due_at?->format('Y-m-d\TH:i') ?? '',
            'note' => $proforma?->note ?? '',
        ];
        $selectedCustomer = $proforma?->customer ? [
            'id' => $proforma->customer->id,
            'name' => $proforma->customer->full_name,
            'mobile' => $proforma->customer->phone,
        ] : null;
        $config = [
            'values' => $formValues,
            'customer' => $selectedCustomer,
            'searchUrl' => $searchUrl,
            'submitUrl' => $submitUrl,
            'method' => $proforma ? 'patch' : 'post',
        ];
    @endphp

    <div class="mx-auto max-w-4xl" x-data="proformaForm(@js($config))">
        <form class="space-y-6" x-on:submit.prevent="save()">
            <x-card :title="__('proformas.details.accounting')">
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label for="fiscal-year" class="label">{{ __('proformas.fields.fiscal_year') }}</label>
                        <input id="fiscal-year" type="text" inputmode="numeric" x-digits x-model="form.fiscal_year" class="input" required>
                        <p class="mt-1 text-xs text-red-600" x-text="error('fiscal_year')"></p>
                    </div>
                    <div>
                        <label for="proforma-number" class="label">{{ __('proformas.fields.number') }}</label>
                        <input id="proforma-number" type="text" x-model="form.number" maxlength="30" class="input" dir="ltr" required>
                        <p class="mt-1 text-xs text-red-600" x-text="error('number')"></p>
                    </div>
                    @if ($proforma?->external_id)
                        <div>
                            <label class="label">{{ __('proformas.fields.external_id') }}</label>
                            <input type="text" value="{{ $proforma->external_id }}" class="input bg-gray-50" dir="ltr" readonly>
                            <p class="mt-1 text-xs text-gray-400">{{ __('proformas.details.read_only') }}</p>
                        </div>
                    @endif
                    <div>
                        <label for="amount" class="label">{{ __('proformas.fields.total') }}</label>
                        <input id="amount" type="text" inputmode="numeric" x-digits x-model="form.total_before_discount" class="input" placeholder="—">
                        <p class="mt-1 text-xs text-red-600" x-text="error('total_before_discount')"></p>
                    </div>
                </div>
            </x-card>

            <x-card :title="__('proformas.details.customer')">
                <div class="space-y-4">
                    <div>
                        <label for="customer-search" class="label">{{ __('proformas.fields.customer_search') }}</label>
                        <input id="customer-search" type="search" x-model="customerQuery" x-on:input.debounce.300ms="searchCustomers()" x-digits class="input" autocomplete="off">
                        <p class="mt-1 text-xs text-gray-500">{{ __('proformas.manual_customer_hint') }}</p>
                        <div x-show="searching" x-cloak class="mt-2 text-xs text-gray-400">{{ __('ui.states.loading') }}</div>
                        <div x-show="customers.length" x-cloak class="mt-2 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-soft">
                            <template x-for="customer in customers" :key="customer.id">
                                <button type="button" x-on:click="chooseCustomer(customer)" class="flex w-full items-center justify-between gap-3 border-b border-gray-100 px-3 py-2.5 text-start last:border-0 hover:bg-indigo-50/60">
                                    <span class="font-medium text-gray-800" x-text="customer.name || '—'"></span>
                                    <span class="text-xs text-gray-500" dir="ltr" x-fa-text="customer.mobile"></span>
                                </button>
                            </template>
                        </div>
                        <div x-show="!searching && customerQuery.length >= 2 && customers.length === 0" x-cloak class="mt-2 text-xs text-gray-400">{{ __('proformas.customer_search_empty') }}</div>
                        <div x-show="selectedCustomer" x-cloak class="mt-2 flex items-center justify-between rounded-xl bg-emerald-50 px-3 py-2 text-xs text-emerald-800">
                            <span><span x-text="selectedCustomer?.name"></span> · <span dir="ltr" x-fa-text="selectedCustomer?.mobile"></span></span>
                            <button type="button" x-on:click="clearCustomer()" class="font-medium hover:text-red-600">{{ __('ui.actions.cancel') }}</button>
                        </div>
                        <p class="mt-1 text-xs text-red-600" x-text="error('customer_id') || error('customer_name')"></p>
                    </div>

                    <input type="hidden" x-model="form.customer_id">
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label for="customer-name" class="label">{{ __('proformas.fields.customer_name') }}</label>
                            <input id="customer-name" type="text" x-model="form.customer_name" x-on:input="clearCustomer()" maxlength="201" class="input">
                            <p class="mt-1 text-xs text-red-600" x-text="error('customer_name')"></p>
                        </div>
                        <div>
                            <label for="customer-mobile" class="label">{{ __('proformas.fields.customer_mobile') }}</label>
                            <input id="customer-mobile" type="text" x-model="form.customer_mobile" x-on:input="clearCustomer()" x-digits maxlength="30" class="input" dir="ltr">
                            <p class="mt-1 text-xs text-red-600" x-text="error('customer_mobile')"></p>
                        </div>
                    </div>
                </div>
            </x-card>

            <x-card>
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="label">{{ __('proformas.fields.due_at') }}</label>
                        @include('partials.jalali-picker', ['name' => 'due_at', 'model' => 'form.due_at', 'value' => $formValues['due_at'], 'withTime' => true])
                        <p class="mt-1 text-xs text-red-600" x-text="error('due_at')"></p>
                    </div>
                    <div>
                        <label for="proforma-note" class="label">{{ __('proformas.fields.note') }}</label>
                        <textarea id="proforma-note" x-model="form.note" rows="4" maxlength="5000" class="input"></textarea>
                        <p class="mt-1 text-xs text-red-600" x-text="error('note')"></p>
                    </div>
                </div>
            </x-card>

            <div class="flex flex-wrap gap-2">
                <x-button type="submit" loading="saving">{{ $submitLabel }}</x-button>
                <x-button :href="$proforma ? route('proformas.show', $proforma) : route('proformas.index')" variant="ghost">{{ __('proformas.actions.cancel_edit') }}</x-button>
            </div>
        </form>
    </div>
@endsection
