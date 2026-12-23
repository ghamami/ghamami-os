<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Morilog\Jalali\Jalalian;

final class ProformaAuditPresenter
{
    private const DATETIME_FIELDS = [
        'registered_at',
        'due_at',
        'warehouse_at',
        'sent_at',
        'cancelled_at',
        'delivery_preference_at',
    ];

    /**
     * Convert immutable audit snapshots into display-only, changed field rows.
     *
     * @return array<int, array{key: string, label: string, before: string, after: string, before_status_color: ?string, after_status_color: ?string}>
     */
    public function changes(?array $before, ?array $after): array
    {
        $before ??= [];
        $after ??= [];
        $keys = array_unique([...array_keys($before), ...array_keys($after)]);
        $changes = [];

        foreach ($keys as $key) {
            $oldValue = $before[$key] ?? null;
            $newValue = $after[$key] ?? null;

            if ($oldValue === $newValue) {
                continue;
            }

            $changes[] = [
                'key' => (string) $key,
                'label' => $this->fieldLabel((string) $key),
                'before' => $this->formatValue((string) $key, $oldValue),
                'after' => $this->formatValue((string) $key, $newValue),
                'before_status_color' => $this->statusColor((string) $key, $oldValue),
                'after_status_color' => $this->statusColor((string) $key, $newValue),
            ];
        }

        return $changes;
    }

    public function eventTitle(string $action): string
    {
        return ProformaActivityRegistry::title($action);
    }

    private function fieldLabel(string $key): string
    {
        $translationKey = 'proformas.audit_fields.'.$key;
        $label = __($translationKey);

        return $label === $translationKey ? $key : $label;
    }

    private function formatValue(string $key, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        if (in_array($key, self::DATETIME_FIELDS, true)) {
            try {
                $tehran = Carbon::parse($value, 'UTC')->setTimezone('Asia/Tehran');

                return Fa::digits(Jalalian::fromCarbon($tehran)->format('j F Y - H:i'));
            } catch (\Throwable) {
                return is_scalar($value) ? (string) $value : '—';
            }
        }

        if (in_array($key, ['status', 'previous_status'], true)) {
            $translationKey = 'proformas.status.'.$value;
            $label = __($translationKey);

            return $label === $translationKey ? (string) $value : $label;
        }

        if ($key === 'delivery_preference') {
            $translationKey = 'proformas.delivery.preferences.'.$value;
            $label = __($translationKey);

            return $label === $translationKey ? (string) $value : $label;
        }

        if ($key === 'source') {
            $translationKey = 'proformas.source.'.$value;
            $label = __($translationKey);

            return $label === $translationKey ? (string) $value : $label;
        }

        if ($key === 'total_before_discount' && is_numeric($value)) {
            $unit = config('proformas.display_unit', 'rial');
            $amount = $unit === 'toman' ? ((float) $value / 10) : $value;
            $unitLabel = $unit === 'toman' ? 'تومان' : 'ریال';

            return Fa::number($amount, $unit === 'toman' ? 1 : 0).' '.$unitLabel;
        }

        if (is_bool($value)) {
            return $value ? 'بله' : 'خیر';
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '—';
    }

    private function statusColor(string $key, mixed $value): ?string
    {
        if (! in_array($key, ['status', 'previous_status'], true)) {
            return null;
        }

        return match ($value) {
            'pending' => 'indigo',
            'in_warehouse' => 'sky',
            'sent' => 'green',
            'cancelled' => 'gray',
            default => null,
        };
    }
}
