<?php

use App\Support\Fa;

if (! function_exists('fa')) {
    /** تبدیل ارقام لاتین به فارسی برای نمایش */
    function fa(mixed $value): string
    {
        return Fa::digits($value);
    }
}

if (! function_exists('fa_num')) {
    /** عدد با جداکننده‌ی هزارگان و ارقام فارسی */
    function fa_num(int|float|string|null $number, int $decimals = 0): string
    {
        return Fa::number($number, $decimals);
    }
}

// توجه: نام jdate توسط پکیج morilog/jalali رزرو شده و زودتر از این فایل
// ثبت می‌شود (و پارامتر format ندارد). برای جلوگیری از تداخل از jdate_fa استفاده می‌کنیم.
if (! function_exists('jdate_fa')) {
    /** تاریخ شمسی با ارقام فارسی */
    function jdate_fa(mixed $date, string $format = 'Y/m/d'): string
    {
        return Fa::jdate($date, $format);
    }
}

if (! function_exists('jdatetime')) {
    function jdatetime(mixed $date): string
    {
        return Fa::jdate($date, 'Y/m/d H:i');
    }
}
