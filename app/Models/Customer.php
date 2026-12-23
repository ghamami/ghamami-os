<?php

namespace App\Models;

use App\Support\Fa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory;

    public const SOURCE_CRM = 'crm';

    public const SOURCE_IMPORT = 'import';

    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_SEKAN = 'sekan';

    protected $fillable = [
        // سینک‌شده
        'external_id', 'sekan_bid', 'first_name', 'last_name', 'phone', 'accounting_ref', 'grade_id',
        // محلی
        'source', 'status_id', 'assigned_to', 'claimed_at', 'wants_visit', 'wants_link',
        'do_not_contact', 'next_followup_at', 'last_contacted_at', 'locked_by', 'locked_at',
        // همگام‌سازی
        'missing_from_source', 'sync_run_id', 'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'external_id' => 'integer',
            'sekan_bid' => 'integer',
            'grade_id' => 'integer',
            'status_id' => 'integer',
            'assigned_to' => 'integer',
            'locked_by' => 'integer',
            'claimed_at' => 'datetime',
            'wants_visit' => 'boolean',
            'wants_link' => 'boolean',
            'do_not_contact' => 'boolean',
            'next_followup_at' => 'datetime',
            'last_contacted_at' => 'datetime',
            'locked_at' => 'datetime',
            'missing_from_source' => 'boolean',
            'synced_at' => 'datetime',
        ];
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class, 'grade_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class);
    }

    public function messageLogs(): HasMany
    {
        return $this->hasMany(MessageLog::class);
    }

    public function proformas(): HasMany
    {
        return $this->hasMany(Proforma::class);
    }

    public function scopeBySekanBid(Builder $query, int|string $sekanBid): Builder
    {
        return $query->where('sekan_bid', $sekanBid);
    }

    public function callLogs(): HasMany
    {
        return $this->hasMany(CallLog::class);
    }

    public function followups(): HasMany
    {
        return $this->hasMany(Followup::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    protected function fullName(): Attribute
    {
        return Attribute::get(function () {
            $name = trim(($this->first_name ?? '').' '.($this->last_name ?? ''));

            return $name === '' ? null : $name;
        });
    }

    /** جستجو در نام، نام خانوادگی، شماره و کد حسابداری؛ هر کلمه جداگانه (AND) */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = Fa::normalize($term);

        if ($term === '') {
            return $query;
        }

        foreach (preg_split('/\s+/u', $term) as $word) {
            $like = '%'.addcslashes($word, '%_\\').'%';

            $query->where(function (Builder $q) use ($like) {
                $q->where('first_name', 'like', $like)
                    ->orWhere('last_name', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('accounting_ref', 'like', $like);
            });
        }

        return $query;
    }

    /** استخر: بدون صاحب، «تماس نگیرید» نخورده و هنوز در سی‌آرام هست */
    public function scopePool(Builder $query): Builder
    {
        return $query->whereNull('assigned_to')
            ->where('do_not_contact', false)
            ->where('missing_from_source', false);
    }

    /** مشتری‌های فعال یک کارشناس (وضعیتشان نهایی نیست)؛ مبنای سقف برداشت */
    public function scopeActiveWorkOf(Builder $query, int $userId): Builder
    {
        $final = Status::finalIds();

        return $query->where('assigned_to', $userId)
            ->where(fn (Builder $q) => $q->whereNull('status_id')->orWhereNotIn('status_id', $final));
    }

    /** اولویت استخر: گرید بهتر (شناسه‌ی کمتر) اول، مشتری بدون گرید آخر */
    public function scopePoolOrder(Builder $query): Builder
    {
        return $query->orderByRaw('CASE WHEN grade_id IS NULL THEN 1 ELSE 0 END')
            ->orderBy('grade_id')
            ->orderBy('id');
    }

    public function scopeUnassigned(Builder $query): Builder
    {
        return $query->whereNull('assigned_to');
    }
}
