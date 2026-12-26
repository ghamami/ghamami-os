<?php

namespace App\Http\Requests\Integrations\Sekan;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreSekanPreInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'fiscal_year' => ['required', 'integer', 'min:1300', 'max:65535'],
            'seen_at' => [
                'sometimes',
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (
                        ! is_string($value)
                        || preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\.\d{3}Z$/D', $value) !== 1
                    ) {
                        $fail('زمان seen_at باید ISO-8601 UTC با فرمت toISOString باشد.');
                        return;
                    }

                    $parsed = \DateTimeImmutable::createFromFormat(
                        '!Y-m-d\TH:i:s.v\Z',
                        $value,
                        new \DateTimeZone('UTC'),
                    );

                    $errors = \DateTimeImmutable::getLastErrors();

                    if (
                        $parsed === false
                        || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
                        || $parsed->format('Y-m-d\TH:i:s.v\Z') !== $value
                    ) {
                        $fail('زمان seen_at معتبر نیست.');
                    }
                },
            ],
            'PreFactor' => ['required', 'array:IdPre,ShFactor,Bid,jameKol,DatePre,NameKharidar,Tozihat'],
            'PreFactor.IdPre' => ['required', 'string', 'max:20', 'regex:/^-?[0-9]+$/D'],
            'PreFactor.ShFactor' => [
                'required',
                'numeric',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (
                        (! is_string($value) && ! is_int($value) && ! is_float($value))
                        || (is_string($value) && (strlen($value) > 100
                            || preg_match('/^-?[0-9]+(?:\.[0-9]+)?$/D', $value) !== 1))
                        || (is_float($value) && ! is_finite($value))
                        || mb_strlen($this->canonicalShFactor($value)) > 30
                    ) {
                        $fail('ShFactor باید عددی canonical باشد و پس از تبدیل حداکثر ۳۰ نویسه داشته باشد.');
                    }
                },
            ],
            'PreFactor.Bid' => ['required', 'string', 'max:20', 'regex:/^-?[0-9]+$/D'],
            'PreFactor.jameKol' => ['present', 'nullable', 'string', 'regex:/^[0-9]+$/D'],
            'PreFactor.DatePre' => ['required', 'date_format:Y-m-d'],
            'PreFactor.NameKharidar' => ['present', 'nullable', 'string', 'max:100'],
            'PreFactor.Tozihat' => ['present', 'nullable', 'string'],
            'customer' => ['required', 'array:Bid,Nme,Tel1'],
            'customer.Bid' => ['required', 'string', 'max:20', 'regex:/^-?[0-9]+$/D'],
            'customer.Nme' => ['present', 'nullable', 'string', 'max:100'],
            'customer.Tel1' => ['present', 'nullable', 'string', 'max:30'],
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['required', 'array:IdPre,ShFactor,KalaName,KalaCode,number,vahed,Shvahed,Fi,Takhfif,Jam,DarsadAvarez,DarsadTax,Tozihat,Type,Number2,Number3,Takhfif1,Takhfif2,TakhfifN,Vazn,Takhfif3'],
            'items.*.IdPre' => ['required', 'string', 'max:20', 'regex:/^-?[0-9]+$/D', 'distinct:strict'],
            'items.*.ShFactor' => [
                'required',
                'numeric',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (
                        (! is_string($value) && ! is_int($value) && ! is_float($value))
                        || (is_string($value) && (strlen($value) > 100
                            || preg_match('/^-?[0-9]+(?:\.[0-9]+)?$/D', $value) !== 1))
                        || (is_float($value) && ! is_finite($value))
                    ) {
                        $fail('ShFactor باید عددی و بدون نماد علمی باشد.');
                    }
                },
            ],
            'items.*.KalaName' => ['present', 'nullable', 'string', 'max:100'],
            'items.*.KalaCode' => ['present', 'nullable', 'string', 'max:20', 'regex:/^-?[0-9]+$/D'],
            'items.*.number' => ['present', 'nullable', 'numeric'],
            'items.*.vahed' => ['present', 'nullable', 'string', 'max:100'],
            'items.*.Shvahed' => ['present', 'nullable', 'string', 'regex:/^-?[0-9]+$/D'],
            'items.*.Fi' => ['present', 'nullable', 'string', 'regex:/^-?[0-9]+$/D'],
            'items.*.Takhfif' => ['present', 'nullable', 'string', 'regex:/^-?[0-9]+$/D'],
            'items.*.Jam' => ['present', 'nullable', 'string', 'regex:/^-?[0-9]+$/D'],
            'items.*.DarsadAvarez' => ['present', 'nullable', 'string', 'regex:/^-?[0-9]+$/D'],
            'items.*.DarsadTax' => ['present', 'nullable', 'string', 'regex:/^-?[0-9]+$/D'],
            'items.*.Tozihat' => ['present', 'nullable', 'string', 'max:100'],
            'items.*.Type' => ['present', 'nullable', 'string', 'max:100'],
            'items.*.Number2' => ['present', 'nullable', 'numeric'],
            'items.*.Number3' => ['present', 'nullable', 'numeric'],
            'items.*.Takhfif1' => ['present', 'nullable', 'string', 'regex:/^-?[0-9]+$/D'],
            'items.*.Takhfif2' => ['present', 'nullable', 'string', 'regex:/^-?[0-9]+$/D'],
            'items.*.TakhfifN' => ['present', 'nullable', 'string', 'regex:/^-?[0-9]+$/D'],
            'items.*.Vazn' => ['present', 'nullable', 'string', 'regex:/^-?[0-9]+$/D'],
            'items.*.Takhfif3' => ['present', 'nullable', 'string', 'regex:/^-?[0-9]+$/D'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $header = $this->input('PreFactor');
            if (! is_array($header)) {
                return;
            }

            foreach (['IdPre', 'Bid'] as $field) {
                $value = $header[$field] ?? null;
                if (is_string($value) && preg_match('/^-?[0-9]+$/D', $value) === 1
                    && ! $this->fitsSignedBigInt($value)) {
                    $validator->errors()->add("PreFactor.{$field}", 'شناسه خارج از محدودهٔ BIGINT است.');
                }
            }

            $customerBid = $this->input('customer.Bid');
            if (
                is_string($customerBid)
                && preg_match('/^-?[0-9]+$/D', $customerBid) === 1
                && isset($header['Bid'])
                && $this->canonicalBigInt($customerBid) !== $this->canonicalBigInt((string) $header['Bid'])
            ) {
                $validator->errors()->add('customer.Bid', 'شناسه مشتری با شناسه مشتری سربرگ پیش‌فاکتور مطابقت ندارد.');
            }

            $headerFactor = $header['ShFactor'] ?? null;

            $total = $header['jameKol'] ?? null;
            if (is_string($total) && preg_match('/^[0-9]+$/D', $total) === 1
                && mb_strlen(ltrim($total, '0') ?: '0') > 17) {
                $validator->errors()->add('PreFactor.jameKol', 'مبلغ خارج از محدودهٔ DECIMAL(17,0) است.');
            }

            $items = $this->input('items');
            if (! is_array($items)) {
                return;
            }

            $normalizedHeaderFactor = (
                is_string($headerFactor) && strlen($headerFactor) <= 100
                && preg_match('/^-?[0-9]+(?:\.[0-9]+)?$/D', $headerFactor) === 1
            ) || is_int($headerFactor) || (is_float($headerFactor) && is_finite($headerFactor))
                ? $this->canonicalShFactor($headerFactor)
                : null;
            $seenIds = [];

            foreach ($items as $index => $item) {
                if (! is_array($item)) {
                    continue;
                }

                foreach (['IdPre', 'KalaCode'] as $field) {
                    $value = $item[$field] ?? null;
                    if (is_string($value) && preg_match('/^-?[0-9]+$/D', $value) === 1
                        && ! $this->fitsSignedBigInt($value)) {
                        $validator->errors()->add("items.{$index}.{$field}", 'شناسه خارج از محدودهٔ BIGINT است.');
                    }
                }

                $lineId = $item['IdPre'] ?? null;
                if (is_string($lineId) && preg_match('/^-?[0-9]+$/D', $lineId) === 1) {
                    $canonicalId = $this->canonicalBigInt($lineId);
                    if (isset($seenIds[$canonicalId])) {
                        $validator->errors()->add("items.{$index}.IdPre", 'شناسهٔ ردیف در payload تکراری است.');
                    }
                    $seenIds[$canonicalId] = true;
                }

                $lineFactor = $item['ShFactor'] ?? null;
                if (
                    $normalizedHeaderFactor !== null
                    && (
                        (is_string($lineFactor) && strlen($lineFactor) <= 100
                            && preg_match('/^-?[0-9]+(?:\.[0-9]+)?$/D', $lineFactor) === 1)
                        || is_int($lineFactor)
                        || (is_float($lineFactor) && is_finite($lineFactor))
                    )
                    && $this->canonicalShFactor($lineFactor) !== $normalizedHeaderFactor
                ) {
                    $validator->errors()->add("items.{$index}.ShFactor", 'شمارهٔ ShFactor ردیف با سربرگ مطابقت ندارد.');
                }

                foreach (['number', 'Number2', 'Number3'] as $field) {
                    $value = $item[$field] ?? null;
                    if ($value !== null && is_numeric($value) && ! is_finite((float) $value)) {
                        $validator->errors()->add("items.{$index}.{$field}", 'مقدار FLOAT معتبر نیست.');
                    }
                }

                foreach ([
                    'Shvahed' => 9,
                    'DarsadAvarez' => 9,
                    'DarsadTax' => 9,
                    'Fi' => 17,
                    'Takhfif' => 17,
                    'Jam' => 17,
                    'Takhfif1' => 17,
                    'Takhfif2' => 17,
                    'TakhfifN' => 17,
                    'Vazn' => 17,
                    'Takhfif3' => 17,
                ] as $field => $precision) {
                    $value = $item[$field] ?? null;
                    if (
                        is_string($value)
                        && preg_match('/^-?[0-9]+$/D', $value) === 1
                        && mb_strlen(ltrim($value, '-0') ?: '0') > $precision
                    ) {
                        $validator->errors()->add(
                            "items.{$index}.{$field}",
                            "مقدار خارج از محدودهٔ DECIMAL({$precision},0) است.",
                        );
                    }
                }
            }
        });
    }

    private function fitsSignedBigInt(string $value): bool
    {
        $canonical = $this->canonicalBigInt($value);
        $negative = str_starts_with($canonical, '-');
        $digits = $negative ? substr($canonical, 1) : $canonical;
        $limit = $negative ? '9223372036854775808' : '9223372036854775807';

        return strlen($digits) < strlen($limit)
            || (strlen($digits) === strlen($limit) && strcmp($digits, $limit) <= 0);
    }

    private function canonicalBigInt(string $value): string
    {
        $negative = str_starts_with($value, '-');
        $digits = ltrim($negative ? substr($value, 1) : $value, '0') ?: '0';

        return $negative && $digits !== '0' ? '-'.$digits : $digits;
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
