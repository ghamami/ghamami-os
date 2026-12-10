<?php

namespace App\Http\Requests\Agent;

use Illuminate\Foundation\Http\FormRequest;

class CallStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAgent() ?? false;
    }

    public function rules(): array
    {
        return [
            'status_id' => ['required', 'integer', 'exists:statuses,id'],
            'customer_note' => ['nullable', 'string', 'max:2000'],
            'agent_note' => ['nullable', 'string', 'max:2000'],
            // برای سازگاری با نسخه‌های قبلی فرم؛ رکوردهای قدیمی هم از همین ستون خوانده می‌شوند
            'note' => ['nullable', 'string', 'max:4000'],
            'followup_at' => ['nullable', 'date', 'after:now'],
            'wants_visit' => ['nullable', 'boolean'],
            'wants_link' => ['nullable', 'boolean'],
            'do_not_contact' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'status_id' => 'نتیجه‌ی تماس',
            'customer_note' => 'صحبت‌های مشتری',
            'agent_note' => 'صحبت‌های کارشناس',
            'note' => 'یادداشت',
            'followup_at' => 'زمان پیگیری',
        ];
    }

    public function messages(): array
    {
        return [
            'followup_at.after' => 'زمان پیگیری باید در آینده باشد.',
            'status_id.required' => 'نتیجه‌ی تماس را انتخاب کنید.',
        ];
    }
}
