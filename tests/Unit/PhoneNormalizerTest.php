<?php

namespace Tests\Unit;

use App\Services\PhoneNormalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhoneNormalizerTest extends TestCase
{
    #[DataProvider('validNumbers')]
    public function test_valid_numbers_are_normalized(mixed $input): void
    {
        $this->assertSame('09121234567', PhoneNormalizer::normalize($input));
    }

    public static function validNumbers(): array
    {
        return [
            'استاندارد' => ['09121234567'],
            'ارقام فارسی' => ['۰۹۱۲۱۲۳۴۵۶۷'],
            'ارقام عربی' => ['٠٩١٢١٢٣٤٥٦٧'],
            'کد کشور با پلاس' => ['+989121234567'],
            'کد کشور با 00' => ['00989121234567'],
            'کد کشور بدون پلاس' => ['989121234567'],
            'بدون صفر اول' => ['9121234567'],
            'عدد صحیح اکسل' => [9121234567],
            'عدد اعشاری اکسل' => [9121234567.0],
            'فاصله' => ['0912 123 4567'],
            'خط تیره' => ['0912-123-4567'],
            'فاصله اطراف' => ['  09121234567  '],
        ];
    }

    #[DataProvider('invalidNumbers')]
    public function test_invalid_numbers_return_null(mixed $input): void
    {
        $this->assertNull(PhoneNormalizer::normalize($input));
    }

    public static function invalidNumbers(): array
    {
        return [
            'null' => [null],
            'خالی' => [''],
            'متن' => ['abc'],
            'ثابت تهران' => ['02112345678'],
            'کوتاه' => ['0912123456'],
            'بلند' => ['091212345678'],
            'پیش‌شماره‌ی غلط' => ['08121234567'],
            'آرایه' => [['09121234567']],
            'بولین' => [true],
        ];
    }
}
