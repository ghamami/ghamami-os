<?php

namespace App\Services\Integrations\Sekan;

use App\Models\Customer;
use App\Models\Proforma;
use App\Models\ProformaItem;
use App\Services\PhoneNormalizer;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class SekanPreInvoiceIngestService
{
    /**
     * @return array{status: 'created'|'duplicate'|'conflict', proforma: Proforma|null, external_id: string, reason?: string}
     */
    public function ingest(array $data): array
    {
        $header = $data['PreFactor'];
        $externalId = $this->externalId((int) $data['fiscal_year'], $header['IdPre']);
        $attributes = $this->proformaAttributes($data, $externalId);
        $items = array_map(fn (array $item) => $this->itemAttributes($item), $data['items']);

        try {
            return DB::transaction(function () use ($data, $externalId, $attributes, $items): array {
                // Check idempotency before touching customer mappings or creating customers.
                $existing = Proforma::withTrashed()
                    ->with('items')
                    ->where('external_id', $externalId)
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    $attributes['customer_id'] = $existing->customer_id;

                    if (! $existing->trashed() && $this->matches($existing, $attributes, $items)) {
                        return ['status' => 'duplicate', 'proforma' => $existing, 'external_id' => $externalId];
                    }

                    return ['status' => 'conflict', 'proforma' => $existing, 'external_id' => $externalId];
                }

                $resolution = $this->resolveCustomer($data);

                if ($resolution['conflict']) {
                    return [
                        'status' => 'conflict',
                        'proforma' => null,
                        'external_id' => $externalId,
                        'reason' => $resolution['reason'],
                    ];
                }

                /** @var Customer $customer */
                $customer = $resolution['customer'];
                $attributes['customer_id'] = $customer->id;
                $attributes['customer_mobile'] = $customer->phone;

                $proforma = Proforma::query()->create($attributes);

                foreach ($items as $item) {
                    $proforma->items()->create($item);
                }

                return ['status' => 'created', 'proforma' => $proforma, 'external_id' => $externalId];
            });
        } catch (UniqueConstraintViolationException) {
            // A concurrent request may win the external_id constraint. Other unique
            // constraints (number or source line ID) are conflicts, never server errors.
            $existing = Proforma::withTrashed()
                ->with('items')
                ->where('external_id', $externalId)
                ->first();

            if ($existing && ! $existing->trashed() && $this->matches($existing, $attributes, $items)) {
                return ['status' => 'duplicate', 'proforma' => $existing, 'external_id' => $externalId];
            }

            return ['status' => 'conflict', 'proforma' => $existing, 'external_id' => $externalId];
        }
    }

    /**
     * Resolve the Sekan customer without overwriting existing CRM data.
     *
     * @return array{customer: Customer|null, conflict: bool, reason: ?string}
     */
    private function resolveCustomer(array $data): array
    {
        $bid = $this->canonicalBigInt((string) $data['PreFactor']['Bid']);

        $customer = Customer::query()
            ->bySekanBid($bid)
            ->lockForUpdate()
            ->first();

        // An existing Sekan mapping is authoritative; never overwrite its phone or profile.
        if ($customer) {
            return ['customer' => $customer, 'conflict' => false, 'reason' => null];
        }

        $phone = PhoneNormalizer::normalize($data['customer']['Tel1'] ?? null);

        if ($phone === null) {
            return [
                'customer' => null,
                'conflict' => true,
                'reason' => 'شماره موبایل مشتری سکان خالی یا نامعتبر است.',
            ];
        }

        $customer = Customer::query()
            ->where('phone', $phone)
            ->lockForUpdate()
            ->first();

        if ($customer) {
            $existingBid = $customer->sekan_bid;

            if ($existingBid !== null && (string) $existingBid !== $bid) {
                return [
                    'customer' => null,
                    'conflict' => true,
                    'reason' => 'شماره موبایل به مشتری دیگری با کد سکان متفاوت متصل است.',
                ];
            }

            if ($existingBid === null) {
                // Intentionally update only the mapping; preserve all CRM-owned fields.
                $customer->sekan_bid = $bid;
                $customer->save();
            }

            return ['customer' => $customer, 'conflict' => false, 'reason' => null];
        }

        $name = trim((string) ($data['customer']['Nme'] ?? ''));

        $customer = Customer::query()->create([
            'sekan_bid' => $bid,
            'first_name' => $name !== '' ? mb_substr($name, 0, 100) : null,
            'last_name' => null,
            'phone' => $phone,
            'source' => Customer::SOURCE_SEKAN,
        ]);

        return ['customer' => $customer, 'conflict' => false, 'reason' => null];
    }

    private function externalId(int $fiscalYear, string $sourceId): string
    {
        return "sekan-{$fiscalYear}-".$this->canonicalBigInt($sourceId);
    }

    private function proformaAttributes(array $data, string $externalId): array
    {
        $header = $data['PreFactor'];
        $registeredAt = isset($data['seen_at'])
            ? Carbon::parse($data['seen_at'], 'UTC')->setTimezone(config('app.timezone'))
            : Carbon::createFromFormat('!Y-m-d', $header['DatePre'], config('app.timezone'));

        return [
            'fiscal_year' => (int) $data['fiscal_year'],
            'number' => $this->canonicalShFactor($header['ShFactor']),
            'external_id' => $externalId,
            'customer_name' => $header['NameKharidar'] ?? null,
            'total_before_discount' => isset($header['jameKol'])
                ? $this->canonicalIntegerDecimal($header['jameKol'])
                : null,
            'registered_at' => $registeredAt,
            'note' => $header['Tozihat'] ?? null,
            'source' => Proforma::SOURCE_SEKAN,
        ];
    }

    private function itemAttributes(array $item): array
    {
        return [
            'sekan_line_id' => $this->canonicalBigInt($item['IdPre']),
            'sekan_sh_factor' => (float) $this->canonicalShFactor($item['ShFactor']),
            'product_code' => isset($item['KalaCode']) ? $this->canonicalBigInt($item['KalaCode']) : null,
            'product_name' => $item['KalaName'] ?? null,
            'quantity' => isset($item['number']) ? (float) $item['number'] : null,
            'unit' => $item['vahed'] ?? null,
            'unit_quantity' => isset($item['Shvahed']) ? $this->canonicalIntegerDecimal($item['Shvahed']) : null,
            'unit_price' => isset($item['Fi']) ? $this->canonicalIntegerDecimal($item['Fi']) : null,
            'discount' => isset($item['Takhfif']) ? $this->canonicalIntegerDecimal($item['Takhfif']) : null,
            'discount1' => isset($item['Takhfif1']) ? $this->canonicalIntegerDecimal($item['Takhfif1']) : null,
            'discount2' => isset($item['Takhfif2']) ? $this->canonicalIntegerDecimal($item['Takhfif2']) : null,
            'discount_n' => isset($item['TakhfifN']) ? $this->canonicalIntegerDecimal($item['TakhfifN']) : null,
            'discount3' => isset($item['Takhfif3']) ? $this->canonicalIntegerDecimal($item['Takhfif3']) : null,
            'tax_percentage_avarez' => isset($item['DarsadAvarez']) ? $this->canonicalIntegerDecimal($item['DarsadAvarez']) : null,
            'tax_percentage_tax' => isset($item['DarsadTax']) ? $this->canonicalIntegerDecimal($item['DarsadTax']) : null,
            'line_total' => isset($item['Jam']) ? $this->canonicalIntegerDecimal($item['Jam']) : null,
            'notes' => $item['Tozihat'] ?? null,
            'type' => $item['Type'] ?? null,
            'number2' => isset($item['Number2']) ? (float) $item['Number2'] : null,
            'number3' => isset($item['Number3']) ? (float) $item['Number3'] : null,
            'weight' => isset($item['Vazn']) ? $this->canonicalIntegerDecimal($item['Vazn']) : null,
        ];
    }

    private function matches(Proforma $existing, array $attributes, array $items): bool
    {
        $expectedDate = $attributes['registered_at']->copy()->utc()->format('Y-m-d H:i:s');

        foreach ([
            'external_id',
            'number',
            'customer_name',
            'note',
            'source',
        ] as $field) {
            if ($existing->getRawOriginal($field) !== $attributes[$field]) {
                return false;
            }
        }

        if (
            (int) $existing->getRawOriginal('fiscal_year') !== $attributes['fiscal_year']
            || (int) $existing->getRawOriginal('customer_id') !== $attributes['customer_id']
            || (string) $existing->getRawOriginal('total_before_discount')
                !== (string) ($attributes['total_before_discount'] ?? '')
            || (string) $existing->getRawOriginal('registered_at') !== $expectedDate
        ) {
            return false;
        }

        $expectedItems = collect($items)->keyBy(fn (array $item) => (string) $item['sekan_line_id']);
        $existingItems = $existing->items->keyBy(fn (ProformaItem $item) => (string) $item->getRawOriginal('sekan_line_id'));

        if ($expectedItems->count() !== $existingItems->count()) {
            return false;
        }

        foreach ($expectedItems as $lineId => $expected) {
            /** @var ProformaItem|null $actual */
            $actual = $existingItems->get($lineId);
            if (! $actual) {
                return false;
            }

            foreach (['product_name', 'unit', 'notes', 'type'] as $field) {
                if ($actual->getRawOriginal($field) !== $expected[$field]) {
                    return false;
                }
            }

            foreach ([
                'discount', 'discount1', 'discount2', 'discount_n', 'discount3',
                'unit_quantity', 'unit_price', 'tax_percentage_avarez',
                'tax_percentage_tax', 'line_total', 'weight',
            ] as $field) {
                if ($this->nullableCanonicalDecimal($actual->getRawOriginal($field))
                    !== $this->nullableCanonicalDecimal($expected[$field])) {
                    return false;
                }
            }

            if (
                $this->nullableCanonicalBigInt($actual->getRawOriginal('product_code'))
                    !== $this->nullableCanonicalBigInt($expected['product_code'])
                || ! $this->sameFloat($actual->getRawOriginal('sekan_sh_factor'), $expected['sekan_sh_factor'])
                || ! $this->sameFloat($actual->getRawOriginal('quantity'), $expected['quantity'])
                || ! $this->sameFloat($actual->getRawOriginal('number2'), $expected['number2'])
                || ! $this->sameFloat($actual->getRawOriginal('number3'), $expected['number3'])
            ) {
                return false;
            }
        }

        return true;
    }

    private function sameFloat(mixed $actual, mixed $expected): bool
    {
        if ($actual === null || $expected === null) {
            return $actual === null && $expected === null;
        }

        return (float) $actual === (float) $expected;
    }

    private function nullableCanonicalDecimal(mixed $value): ?string
    {
        return $value === null ? null : $this->canonicalIntegerDecimal((string) $value);
    }

    private function nullableCanonicalBigInt(mixed $value): ?string
    {
        return $value === null ? null : $this->canonicalBigInt((string) $value);
    }

    private function canonicalIntegerDecimal(string $value): string
    {
        $negative = str_starts_with($value, '-');
        $digits = ltrim($negative ? substr($value, 1) : $value, '0') ?: '0';

        return $negative && $digits !== '0' ? '-'.$digits : $digits;
    }

    private function canonicalBigInt(string $value): string
    {
        return $this->canonicalIntegerDecimal($value);
    }

    private function canonicalShFactor(string|int|float $value): string
    {
        $serialized = is_float($value)
            ? json_encode($value, JSON_PRESERVE_ZERO_FRACTION)
            : (string) $value;
        $value = $this->plainDecimal($serialized === false ? (string) $value : $serialized);
        $negative = str_starts_with($value, '-');
        $value = $negative ? substr($value, 1) : $value;
        [$integer, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        $integer = ltrim($integer, '0') ?: '0';
        $fraction = rtrim($fraction, '0');
        $canonical = $fraction === '' ? $integer : $integer.'.'.$fraction;

        return $negative && $canonical !== '0' ? '-'.$canonical : $canonical;
    }

    private function plainDecimal(string $value): string
    {
        if (! str_contains(strtolower($value), 'e')) {
            return $value;
        }

        if (! preg_match('/^(-?)([0-9]+)(?:\.([0-9]*))?e([+-]?[0-9]+)$/i', $value, $matches)) {
            return $value;
        }

        $digits = $matches[2].($matches[3] ?? '');
        $decimalPosition = strlen($matches[2]) + (int) $matches[4];

        if ($decimalPosition <= 0) {
            $expanded = '0.'.str_repeat('0', -$decimalPosition).$digits;
        } elseif ($decimalPosition >= strlen($digits)) {
            $expanded = $digits.str_repeat('0', $decimalPosition - strlen($digits));
        } else {
            $expanded = substr($digits, 0, $decimalPosition).'.'.substr($digits, $decimalPosition);
        }

        return $matches[1].$expanded;
    }
}
