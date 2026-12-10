<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** گرید مشتری در سی‌آرام؛ شناسه همان شناسه‌ی سی‌آرام است. */
class Grade extends Model
{
    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = ['id', 'title'];
}
