<?php

namespace App\Models;

use App\Services\AuditLogger;
use App\Services\ProformaDeliveryTokenService;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Proforma extends Model
{
    use SoftDeletes;

    public const STATUS_PENDING = 'pending';

    public const STATUS_IN_WAREHOUSE = 'in_warehouse';

    public const STATUS_SENT = 'sent';

    public const STATUS_CANCELLED = 'cancelled';

    public const SOURCE_SITE = 'site';

    public const SOURCE_SEKAN = 'sekan';

    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_DEMO = 'demo';

    public const SOURCES = [
        self::SOURCE_SITE,
        self::SOURCE_SEKAN,
        self::SOURCE_MANUAL,
        self::SOURCE_DEMO,
    ];

    protected $fillable = [
        'fiscal_year',
        'number',
        'external_id',
        'customer_id',
        'customer_name',
        'customer_mobile',
        'delivery_preference',
        'delivery_preference_at',
        'delivery_preference_by',
        'delivery_address',
        'source',
        'total_before_discount',
        'registered_at',
        'due_at',
        'warehouse_at',
        'sent_at',
        'cancelled_at',
        'cancellation_reason',
        'note',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'fiscal_year' => 'integer',
            'customer_id' => 'integer',
            'total_before_discount' => 'integer',
            'registered_at' => 'datetime',
            'delivery_preference_at' => 'datetime',
            'due_at' => 'datetime',
            'warehouse_at' => 'datetime',
            'sent_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'created_by' => 'integer',
            'updated_by' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Proforma $proforma) {
            $proforma->source ??= self::SOURCE_MANUAL;

            if (! in_array($proforma->source, self::SOURCES, true)) {
                throw ValidationException::withMessages([
                    'source' => 'منبع پیش‌فاکتور معتبر نیست.',
                ]);
            }

            if (! is_numeric($proforma->fiscal_year) || (int) $proforma->fiscal_year < 0 || (int) $proforma->fiscal_year > 65535) {
                throw ValidationException::withMessages([
                    'fiscal_year' => 'سال مالی باید عددی در محدودهٔ unsigned smallint باشد.',
                ]);
            }

            if (! is_string($proforma->number) || trim($proforma->number) === '' || mb_strlen($proforma->number) > 30) {
                throw ValidationException::withMessages([
                    'number' => 'شمارهٔ پیش‌فاکتور الزامی و حداکثر ۳۰ نویسه است.',
                ]);
            }
        });

        static::creating(function (Proforma $proforma) {
            $proforma->registered_at ??= now()->startOfSecond();
            $proforma->source ??= self::SOURCE_MANUAL;
            $proforma->status ??= self::STATUS_PENDING;
            $proforma->created_by ??= auth()->id();
            $proforma->updated_by ??= auth()->id();
        });

        static::updating(function (Proforma $proforma) {
            $proforma->updated_by = auth()->id() ?? $proforma->updated_by;
        });

        static::created(function (Proforma $proforma) {
            app(ProformaDeliveryTokenService::class)->ensureIssued($proforma);
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(ProformaNotification::class);
    }

    public function deliveryTokens(): HasMany
    {
        return $this->hasMany(ProformaDeliveryToken::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ProformaItem::class);
    }

    protected function registeredAt(): Attribute
    {
        return $this->utcDateAttribute();
    }

    protected function dueAt(): Attribute
    {
        return $this->utcDateAttribute();
    }

    protected function warehouseAt(): Attribute
    {
        return $this->utcDateAttribute();
    }

    protected function sentAt(): Attribute
    {
        return $this->utcDateAttribute();
    }

    protected function cancelledAt(): Attribute
    {
        return $this->utcDateAttribute();
    }

    private function utcDateAttribute(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value === null
                ? null
                : Carbon::parse($value, 'UTC')->setTimezone(config('app.timezone')),
            set: fn ($value) => $value === null
                ? null
                : Carbon::parse($value, config('app.timezone'))->utc()->format('Y-m-d H:i:s'),
        );
    }

    public function priceValidUntil(): Carbon
    {
        return $this->registered_at->copy()->addHours((int) config('proformas.price_valid_hours', 3));
    }

    public function isPriceExpired(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_IN_WAREHOUSE], true)
            && $this->priceValidUntil()->lessThanOrEqualTo(now('UTC'));
    }

    public function isDueSoon(): bool
    {
        if (! in_array($this->status, [self::STATUS_PENDING, self::STATUS_IN_WAREHOUSE], true)) {
            return false;
        }

        $minutes = (int) config('proformas.due_soon_minutes', 60);
        $deadline = $this->priceValidUntil();

        return ! $this->isPriceExpired() && $deadline->lessThanOrEqualTo(now('UTC')->addMinutes($minutes));
    }

    public function isOverdue(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_IN_WAREHOUSE], true)
            && $this->due_at !== null
            && $this->due_at->lessThan(now());
    }

    public function isDueAtSoon(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_IN_WAREHOUSE], true)
            && $this->due_at !== null
            && ! $this->isOverdue()
            && $this->due_at->lessThanOrEqualTo(now()->addMinutes((int) config('proformas.due_soon_minutes', 60)));
    }

    public function statusColor(): string
    {
        return match (true) {
            $this->status === self::STATUS_SENT => 'green',
            $this->status === self::STATUS_CANCELLED => 'gray',
            $this->isOverdue() => 'red',
            $this->isPriceExpired() => 'red',
            $this->isDueAtSoon() => 'amber',
            $this->isDueSoon() => 'amber',
            default => 'slate',
        };
    }

    public function sendToWarehouse(?User $actor = null): void
    {
        $this->transition(self::STATUS_PENDING, self::STATUS_IN_WAREHOUSE, 'proforma_sent_to_warehouse', $actor);
    }

    public function markSent(?User $actor = null): void
    {
        $this->transition(self::STATUS_IN_WAREHOUSE, self::STATUS_SENT, 'proforma_marked_sent', $actor);
    }

    public function cancel(string $reason, ?User $actor = null): void
    {
        if (! in_array($this->status, [self::STATUS_PENDING, self::STATUS_IN_WAREHOUSE], true)) {
            $this->invalidTransition('این پیش‌فاکتور در وضعیت فعلی قابل لغو نیست.');
        }

        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'دلیل لغو الزامی است.']);
        }
        if (mb_strlen($reason) > 500) {
            throw ValidationException::withMessages(['reason' => 'دلیل لغو نباید بیش از ۵۰۰ نویسه باشد.']);
        }

        $this->transitionTo(self::STATUS_CANCELLED, 'proforma_cancelled', $actor, $reason);
    }

    public function revert(?User $actor = null): void
    {
        $actor ??= auth()->user();

        if (! $actor instanceof User || ! $actor->isAdmin()) {
            throw ValidationException::withMessages(['authorization' => 'بازگردانی وضعیت فقط برای مدیر مجاز است.']);
        }

        if ($this->previous_status === null) {
            $this->invalidTransition('وضعیت قبلی برای بازگردانی موجود نیست.');
        }

        DB::transaction(function () use ($actor) {
            $before = $this->auditValues();
            $currentStatus = $this->status;
            $this->status = $this->previous_status;
            $this->cancellation_reason = $this->previous_cancellation_reason;
            $this->previous_status = null;
            $this->previous_cancellation_reason = null;
            if ($currentStatus === self::STATUS_SENT) {
                $this->sent_at = null;
            } elseif ($currentStatus === self::STATUS_IN_WAREHOUSE) {
                $this->warehouse_at = null;
            } elseif ($currentStatus === self::STATUS_CANCELLED) {
                $this->cancelled_at = null;
            }
            $this->updated_by = $actor->id;
            $this->save();

            app(AuditLogger::class)->record(
                'proforma_reverted',
                'proforma',
                (int) $this->getKey(),
                before: $before,
                after: $this->auditValues(),
                actorId: $actor->id,
            );
        });
    }

    private function transition(string $expected, string $next, string $action, ?User $actor): void
    {
        if ($this->status !== $expected) {
            $this->invalidTransition('انتقال وضعیت پیش‌فاکتور معتبر نیست.');
        }

        $this->transitionTo($next, $action, $actor);
    }

    private function transitionTo(string $next, string $action, ?User $actor, ?string $reason = null): void
    {
        DB::transaction(function () use ($next, $action, $actor, $reason) {
            $before = $this->auditValues();
            $this->previous_status = $this->status;
            $this->previous_cancellation_reason = $this->cancellation_reason;
            $this->status = $next;
            $now = now('UTC');
            if ($next === self::STATUS_IN_WAREHOUSE) {
                $this->warehouse_at = $now;
            } elseif ($next === self::STATUS_SENT) {
                $this->sent_at = $now;
            } elseif ($next === self::STATUS_CANCELLED) {
                $this->cancelled_at = $now;
            }
            if ($next === self::STATUS_CANCELLED) {
                $this->cancellation_reason = $reason;
            }
            $this->updated_by = $actor?->id ?? auth()->id();
            $this->save();

            app(AuditLogger::class)->record(
                $action,
                'proforma',
                (int) $this->getKey(),
                before: $before,
                after: $this->auditValues(),
                actorId: $actor?->id,
            );
        });
    }

    private function auditValues(): array
    {
        return [
            'status' => $this->status,
            'cancellation_reason' => $this->cancellation_reason,
            'previous_status' => $this->previous_status,
            'registered_at' => $this->registered_at?->toISOString(),
            'due_at' => $this->due_at?->toISOString(),
            'warehouse_at' => $this->warehouse_at?->toISOString(),
            'sent_at' => $this->sent_at?->toISOString(),
            'cancelled_at' => $this->cancelled_at?->toISOString(),
        ];
    }

    private function invalidTransition(string $message): never
    {
        throw ValidationException::withMessages(['status' => $message]);
    }
}
