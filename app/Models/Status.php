<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Status extends Model
{
    protected $fillable = [
        'name', 'color', 'sort_order', 'is_final', 'counts_as_success', 'is_default',
    ];

    protected function casts(): array
    {
        return [
            'is_final' => 'boolean',
            'counts_as_success' => 'boolean',
            'is_default' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /** @return array<int, int> شناسه‌ی وضعیت‌های نهایی */
    public static function finalIds(): array
    {
        return static::query()->where('is_final', true)->pluck('id')->all();
    }

    /** شناسه‌ی وضعیت پیش‌فرض برای مشتری‌های تازه (یا null اگر تعریف نشده) */
    public static function defaultId(): ?int
    {
        return static::query()->where('is_default', true)->value('id');
    }
}
