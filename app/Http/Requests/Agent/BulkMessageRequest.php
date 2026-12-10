<?php

namespace App\Http\Requests\Agent;

use Illuminate\Foundation\Http\FormRequest;

class BulkMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAgent() ?? false;
    }

    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:'.config('messaging.batch_max')],
            'ids.*' => ['integer', 'distinct'],
            'template_id' => ['required', 'integer', 'exists:message_templates,id'],
        ];
    }

    public function attributes(): array
    {
        return ['ids' => 'مشتری‌های انتخاب‌شده', 'template_id' => 'قالب پیام'];
    }
}
