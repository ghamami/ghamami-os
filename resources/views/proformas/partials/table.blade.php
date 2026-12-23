@php
    $borderTones = [
        'green' => 'border-emerald-500',
        'gray' => 'border-gray-400',
        'red' => 'border-red-500',
        'amber' => 'border-amber-400',
        'slate' => 'border-slate-300',
    ];
    $rowTones = [
        'green' => 'bg-emerald-50/30 hover:bg-emerald-50/70',
        'gray' => 'bg-gray-50/50 hover:bg-gray-100/70',
        'red' => 'bg-red-50/70 hover:bg-red-100/70',
        'amber' => 'bg-amber-50/40 hover:bg-amber-50/80',
        'slate' => 'bg-white hover:bg-slate-50',
    ];
    $unit = config('proformas.display_unit', 'rial');
@endphp
<div class="w-full">
    <table class="w-full table-fixed text-sm">
        <thead class="border-y border-gray-100 bg-gray-50/70 text-xs text-gray-500">
            <tr>
                <th class="th whitespace-normal">{{ __('proformas.columns.number') }}</th>
                <th class="th whitespace-normal">{{ __('proformas.columns.customer') }}</th>
                <th class="th whitespace-normal">{{ __('proformas.columns.status') }}</th>
                <th class="th whitespace-normal">{{ __('proformas.columns.registered_at') }}</th>
                <th class="th whitespace-normal">{{ __('proformas.columns.due_at') }}</th>
                <th class="th whitespace-normal">{{ __('proformas.columns.amount') }} ({{ $unit === 'toman' ? 'تومان' : 'ریال' }})</th>
                <th class="th whitespace-normal"></th>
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
                    $rowTone = $color === 'slate'
                        ? ($loop->even ? 'bg-slate-50 hover:bg-slate-100' : 'bg-white hover:bg-slate-50')
                        : ($rowTones[$color] ?? $rowTones['slate']);
                @endphp
                <tr class="border-s-4 {{ $borderTones[$color] ?? $borderTones['slate'] }} {{ $rowTone }} transition">
                    <td class="td whitespace-normal font-mono font-semibold text-indigo-700" dir="ltr">
                        <a href="{{ route('proformas.show', $proforma) }}" data-proforma-open="{{ $proforma->id }}" class="break-all hover:underline">{{ $proforma->number }}</a>
                    </td>
                    <td class="td whitespace-normal">
                        <div class="font-medium text-gray-800">{{ $proforma->customer_name ?: $proforma->customer?->full_name ?: '—' }}</div>
                        <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-gray-500">
                            <span dir="ltr" class="break-all">{{ $proforma->customer_mobile ?: $proforma->customer?->phone ?: '—' }}</span>
                            <x-badge color="gray">{{ __('proformas.source.'.$proforma->source) }}</x-badge>
                            @if ($proforma->isPriceExpired())
                                <x-badge color="red" dot>{{ __('proformas.details.price_expired') }}</x-badge>
                            @endif
                        </div>
                    </td>
                    <td class="td whitespace-normal">
                        <x-badge :color="$color" dot>{{ __('proformas.status.'.$proforma->status) }}</x-badge>
                    </td>
                    <td class="td whitespace-normal text-xs text-gray-600">{{ jdatetime($proforma->registered_at) }}</td>
                    <td class="td whitespace-normal text-xs {{ $proforma->isOverdue() ? 'font-semibold text-red-600' : ($proforma->isDueAtSoon() ? 'font-semibold text-amber-600' : 'text-gray-600') }}">
                        {{ $proforma->due_at ? jdatetime($proforma->due_at) : __('proformas.details.no_due') }}
                    </td>
                    <td class="td whitespace-normal text-gray-700">
                        @if ($amount === null)
                            —
                        @else
                            {{ fa_num($amount, $unit === 'toman' ? 1 : 0) }}
                        @endif
                    </td>
                    <td class="td whitespace-normal text-end">
                        <x-button :href="route('proformas.show', $proforma)" data-proforma-open="{{ $proforma->id }}" size="sm" variant="ghost">{{ __('proformas.actions.view') }}</x-button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-5 py-12 text-center text-sm text-gray-400">{{ __('proformas.empty.title') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
