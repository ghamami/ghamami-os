<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MenuLayout extends Model
{
    protected $fillable = [
        'scope_type',
        'scope_id',
        'scope_key',
        'tree',
        'updated_by',
    ];

    protected function casts(): array
    {
        return ['tree' => 'array'];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
