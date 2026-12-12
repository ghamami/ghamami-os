@php
    $borderTones = [
        'green' => 'border-emerald-500',
        'gray' => 'border-gray-400',
        'red' => 'border-red-500',
        'amber' => 'border-amber-400',
        'slate' => 'border-slate-300',
    ];
    $unit = config('proformas.display_unit', 'rial');
@endphp
<div class="overflow-x-auto">
    <table class="min-w-full text-sm">
        <thead class="border-y border-gray-100 bg-gray-50/70 text-xs text-gray-500">
            <tr>
                <th class="th">{{ __('proformas.columns.number') }}</th>
                <th class="th">{{ __('proformas.columns.customer') }}</th>
                <th class="th">{{ __('proformas.columns.status') }}</th>
                <th class="th">{{ __('proformas.columns.registered_at') }}</th>
                <th class="th">{{ __('proformas.columns.due_at') }}</th>
                <th class="th">{{ __('proformas.columns.amount') }} ({{ $unit === 'toman' ? 'تومان' : 'ریال' }})</th>
                <th class="th"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
            @forelse ($items as $proforma)
                @php
                    $color = $proforma->statusColor();
                    $amount = $proforma->total_before_discount;
                    if ($amount !== null && $unit === 'toman') {
                        $amount /= 10;
                    }
                @endphp
                <tr class="border-s-4 {{ $borderTones[$color] ?? $borderTones['slate'] }} transition hover:bg-gray-50/60">
                    <td class="td font-mono font-semibold text-indigo-700" dir="ltr">
                        <a href="{{ route('proformas.show', $proforma) }}" class="hover:underline">{{ $proforma->number }}</a>
                    </td>
                    <td class="td">
                        <div class="font-medium text-gray-800">{{ $proforma->customer_name ?: $proforma->customer?->full_name ?: '—' }}</div>
                        <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-gray-500">
                            <span dir="ltr">{{ $proforma->customer_mobile ?: $proforma->customer?->phone ?: '—' }}</span>
                            <x-badge color="gray">{{ __('proformas.source.'.$proforma->source) }}</x-badge>
                            @if ($proforma->isPriceExpired())
                                <x-badge color="red" dot>{{ __('proformas.details.price_expired') }}</x-badge>
                            @endif
                        </div>
                    </td>
                    <td class="td">
                        <x-badge :color="$color" dot>{{ __('proformas.status.'.$proforma->status) }}</x-badge>
                    </td>
                    <td class="td whitespace-nowrap text-xs text-gray-600">{{ jdatetime($proforma->registered_at) }}</td>
                    <td class="td whitespace-nowrap text-xs {{ $proforma->isOverdue() ? 'font-semibold text-red-600' : ($proforma->isDueAtSoon() ? 'font-semibold text-amber-600' : 'text-gray-600') }}">
                        {{ $proforma->due_at ? jdatetime($proforma->due_at) : __('proformas.details.no_due') }}
                    </td>
                    <td class="td whitespace-nowrap text-gray-700">
                        @if ($amount === null)
                            —
                        @else
                            {{ fa_num($amount, $unit === 'toman' ? 1 : 0) }}
                        @endif
                    </td>
                    <td class="td text-end">
                        <x-button :href="route('proformas.show', $proforma)" size="sm" variant="ghost">{{ __('proformas.actions.view') }}</x-button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-5 py-12 text-center text-sm text-gray-400">{{ __('proformas.empty.title') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
