<?php

namespace App\Services\Messaging;

use App\Support\Fa;

/**
 * محاسبه‌ی تعداد بخش پیامک (GSM-7 / فارسی یونیکد) و برآورد هزینه بر اساس تنظیمات.
 */
final class SmsCostCalculator
{
    /**
     * @return array{
     *   char_count: int,
     *   is_unicode: bool,
     *   parts: int,
     *   recipients: int,
     *   total_parts: int,
     *   price_per_part: int,
     *   estimated_cost: int,
     *   currency: string
     * }
     */
    public function estimate(string $text, int $recipients = 1, bool $appendUnsubscribe = true): array
    {
        $clean = trim($text);
        $suffix = $appendUnsubscribe ? trim((string) config('messaging.sms.unsubscribe_suffix')) : '';

        $effectiveText = $clean;
        if ($clean !== '' && $suffix !== '' && ! str_ends_with($clean, $suffix)) {
            $effectiveText = $clean."\n".$suffix;
        }

        $charCount = mb_strlen($effectiveText, 'UTF-8');
        $isUnicode = $charCount > 0 && preg_match('/[^\x20-\x7E\r\n]/u', $effectiveText) === 1;

        if ($charCount === 0) {
            $parts = 0;
        } elseif ($isUnicode) {
            $parts = $charCount <= 70 ? 1 : (int) ceil($charCount / 67);
        } else {
            $parts = $charCount <= 160 ? 1 : (int) ceil($charCount / 153);
        }

        $safeRecipients = max(0, $recipients);
        $totalParts = $parts * $safeRecipients;
        $pricePerPart = max(0, (int) config('messaging.sms.price_per_part', 0));
        $estimatedCost = $totalParts * $pricePerPart;

        return [
            'char_count' => $charCount,
            'is_unicode' => $isUnicode,
            'parts' => $parts,
            'recipients' => $safeRecipients,
            'total_parts' => $totalParts,
            'price_per_part' => $pricePerPart,
            'estimated_cost' => $estimatedCost,
            'currency' => (string) config('messaging.sms.currency', 'تومان'),
        ];
    }

    public function formatCost(int $amount, ?string $currency = null): string
    {
        $unit = $currency ?? (string) config('messaging.sms.currency', 'تومان');

        return fa(number_format($amount)).' '.$unit;
    }
}
