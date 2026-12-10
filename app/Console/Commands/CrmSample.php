<?php

namespace App\Console\Commands;

use App\Services\Crm\CrmClient;
use App\Services\PhoneNormalizer;
use Illuminate\Console\Command;
use Throwable;

class CrmSample extends Command
{
    protected $signature = 'crm:sample {--rows=3 : تعداد ردیف نمونه}';

    protected $description = 'ساختار واقعی پاسخ لیست مشتری‌های سی‌آرام را (با ماسک‌کردن مقادیر) نشان می‌دهد؛ برای عیب‌یابی سینک';

    public function handle(CrmClient $client): int
    {
        try {
            $rows = $client->customersPage(1, max(1, min(10, (int) $this->option('rows'))));
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if ($rows === []) {
            $this->warn('API لیست خالی برگرداند.');

            return self::SUCCESS;
        }

        $this->info('کلیدهای ردیف اول: '.implode(', ', array_keys((array) $rows[0])));
        $this->line('(مقدارها ماسک شده‌اند؛ خروجی را می‌توانید بدون نگرانی بفرستید)');

        foreach ($rows as $i => $row) {
            $this->newLine();
            $this->line('ردیف '.($i + 1).':');

            foreach ((array) $row as $key => $value) {
                $this->line(sprintf('  %-18s %-8s %s', $key, get_debug_type($value), $this->show((string) $key, $value)));
            }

            $phone = $row['phoneNumber'] ?? null;
            $this->line('  → phoneNumber پس از نرمال‌سازی: '.(PhoneNormalizer::normalize($phone) !== null ? 'معتبر' : 'نامعتبر'));
        }

        return self::SUCCESS;
    }

    private function show(string $key, mixed $value): string
    {
        if ($value === null) {
            return 'null';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_array($value)) {
            return 'array('.count($value).')';
        }

        $text = (string) $value;

        // شناسه‌ها و گرید حساس نیستند
        if (preg_match('/id|grade|ref/i', $key) === 1) {
            return mb_substr($text, 0, 30);
        }

        $length = mb_strlen($text);

        if ($length <= 3) {
            return str_repeat('*', $length)." (طول {$length})";
        }

        $masked = mb_substr($text, 0, 2).str_repeat('*', max(0, $length - 4)).mb_substr($text, -2);

        return "{$masked} (طول {$length})";
    }
}
