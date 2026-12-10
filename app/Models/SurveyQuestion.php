<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SurveyQuestion extends Model
{
    public const TYPE_SCORE = 'score';

    public const TYPE_CHOICE = 'choice';

    public const TYPE_TEXT = 'text';

    protected $fillable = [
        'survey_id',
        'question',
        'type',
        'options',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'sort_order' => 'integer',
        ];
    }

    public function survey(): BelongsTo
    {
        return $this->belongsTo(Survey::class);
    }
}
