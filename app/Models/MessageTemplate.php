<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MessageTemplate extends Model
{
    public const PURPOSE_SITE_LINK = 'site_link';

    protected $fillable = [
        'title',
        'body',
        'purpose',
        'provider_pattern_id',
        'provider_pattern_args',
    ];

    /** قالب پیش‌فرض «ارسال لینک سایت» (یا null اگر ساخته نشده) */
    public static function siteLink(): ?self
    {
        return static::query()->where('purpose', self::PURPOSE_SITE_LINK)->first();
    }
}
