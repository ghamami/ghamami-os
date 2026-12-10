<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SyncRun extends Model
{
    public const STATUS_RUNNING = 'running';

    public const STATUS_SUCCESS = 'success';

    public const STATUS_FAILED = 'failed';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function durationSeconds(): ?int
    {
        if (! $this->started_at || ! $this->finished_at) {
            return null;
        }

        return (int) round($this->started_at->diffInSeconds($this->finished_at, true));
    }

    /** خلاصه برای پاسخ JSON */
    public function summary(): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'customers_seen' => $this->customers_seen,
            'customers_created' => $this->customers_created,
            'customers_updated' => $this->customers_updated,
            'skipped_invalid' => $this->skipped_invalid,
            'skipped_conflict' => $this->skipped_conflict,
            'marked_missing' => $this->marked_missing,
            'grades_synced' => $this->grades_synced,
            'notes' => $this->notes,
            'duration' => $this->durationSeconds(),
        ];
    }
}
