<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        foreach (['shop_url', 'sms_unsubscribe_suffix', 'sms_currency', 'proformas.display_unit', 'proformas.sms_test_numbers', 'proformas.public_base_url'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => trim($this->input($field))]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'claim_cap' => ['required', 'integer', 'min:1', 'max:500'],
            'claim_batch_max' => ['required', 'integer', 'min:1', 'max:200'],
            'idle_days' => ['required', 'integer', 'min:0', 'max:365'],
            'idle_notice_days' => ['required', 'integer', 'min:1', 'max:30'],
            'shop_url' => ['required', 'url', 'max:200'],
            'sms_unsubscribe_suffix' => ['nullable', 'string', 'max:30'],
            'messaging_batch_max' => ['required', 'integer', 'min:1', 'max:1000'],
            'sms_price_per_part' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'sms_currency' => ['nullable', 'string', 'max:20'],
            'proformas.price_valid_hours' => ['sometimes', 'integer', 'min:1', 'max:720'],
            'proformas.due_soon_minutes' => ['sometimes', 'integer', 'min:1', 'max:10080'],
            'proformas.display_unit' => ['sometimes', 'in:rial,toman'],
            'proformas.sms_enabled' => ['sometimes', 'boolean'],
            'proformas.sms_test_mode' => ['sometimes', 'boolean'],
            'proformas.sms_test_numbers' => ['nullable', 'string', 'max:1000'],
            'proformas.sms_daily_cap' => ['sometimes', 'integer', 'min:0', 'max:100000'],
            'proformas.public_base_url' => ['sometimes', 'required', 'url', 'max:255'],
            'proformas.reminder_enabled' => ['sometimes', 'boolean'],
            'proformas.reminder_after_hours' => ['sometimes', 'integer', 'min:1', 'max:720'],
        ];
    }

    public function attributes(): array
    {
        return [
            'claim_cap' => __('settings.fields.claim_cap'),
            'claim_batch_max' => __('settings.fields.claim_batch_max'),
            'idle_days' => __('settings.fields.idle_days'),
            'idle_notice_days' => __('settings.fields.idle_notice_days'),
            'shop_url' => __('settings.fields.shop_url'),
            'sms_unsubscribe_suffix' => __('settings.fields.sms_unsubscribe_suffix'),
            'messaging_batch_max' => __('settings.fields.messaging_batch_max'),
            'sms_price_per_part' => __('settings.fields.sms_price_per_part'),
            'sms_currency' => __('settings.fields.sms_currency'),
            'proformas.price_valid_hours' => 'مدت اعتبار قیمت',
            'proformas.due_soon_minutes' => 'مهلت نزدیک به سررسید',
            'proformas.display_unit' => 'واحد نمایش مبلغ',
            'proformas.sms_enabled' => 'فعال‌سازی پیامک پیش‌فاکتور',
            'proformas.sms_test_mode' => 'حالت آزمایش پیامک',
            'proformas.sms_test_numbers' => 'شماره‌های آزمایش پیامک',
            'proformas.sms_daily_cap' => 'سقف روزانه پیامک پیش‌فاکتور',
            'proformas.public_base_url' => 'نشانی عمومی انتخاب تحویل',
            'proformas.reminder_enabled' => 'یادآوری انتخاب تحویل',
            'proformas.reminder_after_hours' => 'فاصلهٔ یادآوری (ساعت)',
        ];
    }
}
