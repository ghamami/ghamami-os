<?php

namespace App\Services;

use App\Support\Fa;

/**
 * همه‌ی شماره‌ها را به قالب استاندارد موبایل ایران (09xxxxxxxxx) می‌رساند
 * یا اگر معتبر نبود null برمی‌گرداند.
 */
final class PhoneNormalizer
{
    public static function normalize(mixed $value): ?string
    {
        if (is_int($value)) {
            $value = (string) $value;
        } elseif (is_float($value)) {
            // اکسل گاهی شماره را عدد می‌کند: 9121234567.0
            $value = sprintf('%.0f', $value);
        } elseif (! is_string($value)) {
            return null;
        }

        $value = trim(Fa::toEnglish($value));

        if ($value === '') {
            return null;
        }

        $hasPlus = str_starts_with($value, '+');
        $digits = preg_replace('/\D+/', '', $value);

        if ($digits === '' || $digits === null) {
            return null;
        }

        if (str_starts_with($digits, '0098')) {
            $digits = '0'.substr($digits, 4);
        } elseif (($hasPlus || strlen($digits) === 12) && str_starts_with($digits, '98')) {
            $digits = '0'.substr($digits, 2);
        } elseif (strlen($digits) === 10 && str_starts_with($digits, '9')) {
            // صفر اول در اکسل افتاده است
            $digits = '0'.$digits;
        }

        return preg_match('/^09\d{9}$/', $digits) === 1 ? $digits : null;
    }
}
