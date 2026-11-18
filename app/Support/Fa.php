<?php

namespace App\Support;

use Carbon\Carbon;
use Morilog\Jalali\Jalalian;

final class Fa
{
    private const PERSIAN = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];

    private const ARABIC = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];

    private const LATIN = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

    /** لاتین → فارسی (برای نمایش) */
    public static function digits(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        return str_replace(self::LATIN, self::PERSIAN, (string) $value);
    }

    /** فارسی/عربی → لاتین (برای ورودی و جستجو) */
    public static function toEnglish(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        return str_replace(
            [...self::PERSIAN, ...self::ARABIC],
            [...self::LATIN, ...self::LATIN],
            $value
        );
    }

    /** نرمال‌سازی متن ورودی: ارقام لاتین، «ی» و «ک» فارسی، trim */
    public static function normalize(?string $value): string
    {
        $value = self::toEnglish($value);
        $value = str_replace(['ي', 'ك', 'ة', 'ۀ'], ['ی', 'ک', 'ه', 'ه'], $value);

        return trim($value);
    }

    public static function number(int|float|string|null $number, int $decimals = 0): string
    {
        if ($number === null || $number === '') {
            return '—';
        }

        $formatted = number_format((float) $number, $decimals, '.', ',');
        $formatted = str_replace([',', '.'], ['٬', '٫'], $formatted);

        return self::digits($formatted);
    }

    public static function jdate(mixed $date, string $format = 'Y/m/d'): string
    {
        if ($date === null || $date === '') {
            return '—';
        }

        $carbon = $date instanceof \DateTimeInterface ? Carbon::instance($date) : Carbon::parse($date);

        return self::digits(Jalalian::fromCarbon($carbon)->format($format));
    }
}
