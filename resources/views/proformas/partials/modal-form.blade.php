@php
    $values = [
        'fiscal_year' => $proforma?->fiscal_year ?? $initialFiscalYear,
        'number' => $proforma?->number ?? '',
        'customer_id' => $proforma?->customer_id ?? '',
        'customer_name' => $proforma?->customer_name ?? '',
        'customer_mobile' => $proforma?->customer_mobile ?? '',
        'total_before_discount' => $proforma?->total_before_discount ?? '',
        'due_at' => $proforma?->due_at?->format('Y-m-d\TH:i') ?? '',
        'note' => $proforma?->note ?? '',
    ];
    $config = [
        'values' => $values,
        'customer' => $proforma?->customer ? ['id' => $proforma->customer->id, 'name' => $proforma->customer->full_name, 'mobile' => $proforma->customer->phone] : null,
        'searchUrl' => route('proformas.customers.search'),
        'submitUrl' => $proforma ? route('proformas.update', $proforma) : route('proformas.store'),
        'method' => $proforma ? 'patch' : 'post',
        'inModal' => true,
    ];
@endphp
<div class="mx-auto max-w-3xl" x-data="proformaForm(@js($config))">
    <form class="space-y-4" x-on:submit.prevent="save()">
        <div class="grid gap-3 sm:grid-cols-2">
            <div><label class="label">سال مالی</label><input class="input" x-model="form.fiscal_year" x-digits required><p class="text-xs text-red-600" x-text="error('fiscal_year')"></p></div>
            <div><label class="label">شمارهٔ پیش‌فاکتور</label><input class="input" x-model="form.number" maxlength="30" required><p class="text-xs text-red-600" x-text="error('number')"></p></div>
            <div><label class="label">مبلغ پیش از تخفیف</label><input class="input" x-model="form.total_before_discount" x-digits inputmode="numeric"><p class="text-xs text-red-600" x-text="error('total_before_discount')"></p></div>
            <div>
                <label class="label">مهلت</label>
                @include('partials.jalali-picker', ['name' => 'modal_due_at', 'model' => 'form.due_at', 'value' => $values['due_at'], 'withTime' => true])
                <p class="text-xs text-red-600" x-text="error('due_at')"></p>
            </div>
        </div>
        <div>
            <label class="label">جستجوی مشتری</label>
            <input class="input" x-model="customerQuery" x-on:input.debounce.300ms="searchCustomers()" autocomplete="off">
            <div class="mt-1 overflow-hidden rounded-lg border border-gray-100" x-show="customers.length" x-cloak>
                <template x-for="customer in customers" :key="customer.id"><button type="button" class="block w-full px-3 py-2 text-start hover:bg-indigo-50" x-text="`${customer.name} · ${customer.mobile || ''}`" x-on:click="chooseCustomer(customer)"></button></template>
            </div>
            <p class="mt-1 text-xs text-red-600" x-text="error('customer_id') || error('customer_name')"></p>
        </div>
        <input type="hidden" x-model="form.customer_id">
        <div class="grid gap-3 sm:grid-cols-2">
            <div><label class="label">نام مشتری</label><input class="input" x-model="form.customer_name" x-on:input="clearCustomer()"><p class="text-xs text-red-600" x-text="error('customer_name')"></p></div>
            <div><label class="label">موبایل مشتری</label><input class="input" x-model="form.customer_mobile" x-on:input="clearCustomer()" x-digits><p class="text-xs text-red-600" x-text="error('customer_mobile')"></p></div>
        </div>
        <div><label class="label">یادداشت</label><textarea class="input" rows="3" x-model="form.note"></textarea><p class="text-xs text-red-600" x-text="error('note')"></p></div>
        <div class="flex justify-end"><x-button type="submit" loading="saving">{{ $proforma ? 'ذخیرهٔ تغییرات' : 'ثبت پیش‌فاکتور' }}</x-button></div>
    </form>
</div>
