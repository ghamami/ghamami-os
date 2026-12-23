<?php

namespace App\Console\Commands;

use App\Models\MessageTemplate;
use App\Models\Proforma;
use App\Services\Messaging\MelipayamakSmsChannel;
use App\Services\ProformaDeliveryTokenService;
use App\Services\PhoneNormalizer;
use Illuminate\Console\Command;

class ProformasSmsTest extends Command
{
    protected $signature = 'proformas:sms-test
        {phone : شماره باید در allowlist آزمایش باشد}
        {--purpose=proforma_registered : purpose قالب پیامک}
        {--proforma= : شناسهٔ پیش‌فاکتور محلی دارای توکن فعال}';

    protected $description = 'ارسال کنترل‌شدهٔ پیامک پیش‌فاکتور در حالت آزمایش و به شمارهٔ allowlist';

    public function handle(
        MelipayamakSmsChannel $sms,
        ProformaDeliveryTokenService $deliveryTokens,
    ): int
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

        $configuredPatternId = $purpose === 'proforma_registered'
            ? trim((string) config('messaging.sms.pattern_body_ids.proforma_registered'))
            : '';
        $patternId = $configuredPatternId !== ''
            ? $configuredPatternId
            : trim((string) $template->provider_pattern_id);

        if ($purpose === 'proforma_registered') {
            if ($patternId !== '621895') {
                $this->error('شناسهٔ الگوی ثبت پیش‌فاکتور باید 621895 باشد.');
                return self::FAILURE;
            }

            $proformaId = (int) $this->option('proforma');
            $proforma = $proformaId > 0 ? Proforma::query()->find($proformaId) : null;
            if (! $proforma) {
                $this->error('برای آزمون الگوی ثبت، شناسهٔ یک پیش‌فاکتور محلی را با --proforma وارد کنید.');
                return self::FAILURE;
            }

            $token = $deliveryTokens->tokenForActive($proforma);
            if ($token === null) {
                $this->error('این پیش‌فاکتور توکن فعال و قابل بازیابی ندارد؛ توکن موجود تغییر نکرد.');
                return self::FAILURE;
            }

            $result = $sms->sendPattern($phone, $patternId, [$proforma->number, $token, 'c']);
        } elseif ($patternId !== '') {
            $values = [
                '{number}' => 'TEST-0001',
                '{link}' => '',
                '{status}' => 'در انتظار',
                '{name}' => 'مشتری آزمایشی',
                '{first_name}' => 'مشتری',
            ];
            $args = [];
            $argumentNames = array_values(array_filter(array_map('trim', explode(',', (string) $template->provider_pattern_args))));
            if (in_array('link', $argumentNames, true)) {
                $this->error('ارسال لینک به‌عنوان متغیر الگوی پیامک مجاز نیست.');

                return self::FAILURE;
            }

            foreach ($argumentNames as $name) {
                $placeholder = '{'.$name.'}';
                if (! array_key_exists($placeholder, $values)) {
                    $this->error("متغیر الگو پشتیبانی نمی‌شود: {$name}");
                    return self::FAILURE;
                }
                $args[] = $values[$placeholder];
            }
            $result = $sms->sendPattern($phone, $patternId, $args);
        } else {
            $values = [
                '{number}' => 'TEST-0001',
                '{link}' => '',
                '{status}' => 'در انتظار',
                '{name}' => 'مشتری آزمایشی',
                '{first_name}' => 'مشتری',
            ];
            $body = strtr($template->body, $values);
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
