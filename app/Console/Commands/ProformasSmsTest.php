<?php

namespace App\Console\Commands;

use App\Models\MessageTemplate;
use App\Services\Messaging\MelipayamakSmsChannel;
use App\Services\PhoneNormalizer;
use Illuminate\Console\Command;

class ProformasSmsTest extends Command
{
    protected $signature = 'proformas:sms-test
        {phone : شماره باید در allowlist آزمایش باشد}
        {--purpose=proforma_registered : purpose قالب پیامک}';

    protected $description = 'ارسال کنترل‌شدهٔ پیامک پیش‌فاکتور در حالت آزمایش و به شمارهٔ allowlist';

    public function handle(MelipayamakSmsChannel $sms): int
    {
        if (! (bool) config('proformas.sms_test_mode')) {
            $this->error('این فرمان فقط در حالت آزمایش پیامک مجاز است.');
            return self::FAILURE;
        }

        $phone = PhoneNormalizer::normalize((string) $this->argument('phone'));
        $allowlist = collect(preg_split('/[,;\r\n]+/', (string) config('proformas.sms_test_numbers')) ?: [])
            ->map(fn ($item) => PhoneNormalizer::normalize($item))
            ->filter()
            ->all();
        if ($phone === null || ! in_array($phone, $allowlist, true)) {
            $this->error('شمارهٔ معتبر باید از قبل در allowlist آزمایش ثبت شده باشد.');
            return self::FAILURE;
        }

        $purpose = (string) $this->option('purpose');
        if (! str_starts_with($purpose, 'proforma_')) {
            $this->error('purpose قالب پیش‌فاکتور معتبر نیست.');
            return self::FAILURE;
        }
        $template = MessageTemplate::query()->where('purpose', $purpose)->first();
        if (! $template) {
            $this->error('قالب درخواستی پیدا نشد.');
            return self::FAILURE;
        }

        $link = rtrim((string) config('proformas.public_base_url', config('app.url')), '/').'/c/TEST-TOKEN';
        $values = [
            '{number}' => 'TEST-0001',
            '{link}' => $link,
            '{status}' => 'در انتظار',
            '{name}' => 'مشتری آزمایشی',
            '{first_name}' => 'مشتری',
        ];
        $body = strtr($template->body, $values);
        $patternId = trim((string) $template->provider_pattern_id);

        if ($patternId !== '') {
            $args = [];
            foreach (array_filter(array_map('trim', explode(',', (string) $template->provider_pattern_args))) as $name) {
                $placeholder = '{'.$name.'}';
                if (! array_key_exists($placeholder, $values)) {
                    $this->error("متغیر الگو پشتیبانی نمی‌شود: {$name}");
                    return self::FAILURE;
                }
                $args[] = $values[$placeholder];
            }
            $result = $sms->sendPattern($phone, $patternId, $args);
        } else {
            $result = $sms->send($phone, $body);
        }

        if ($result->uncertain) {
            $this->warn('وضعیت ارسال نامشخص است؛ فرمان آن را خودکار تکرار نمی‌کند.');
            return self::FAILURE;
        }
        if (! $result->ok) {
            $this->error($result->message);
            return self::FAILURE;
        }

        $this->info('پیام آزمایشی با موفقیت ارسال شد. شناسه: '.$result->ref);
        return self::SUCCESS;
    }
}
