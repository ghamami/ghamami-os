<?php

namespace App\Http\Requests\Agent;

use Illuminate\Foundation\Http\FormRequest;

class CustomSmsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAgent() ?? false;
    }

    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'min:1', 'max:1000'],
            'target_site_id' => ['nullable', 'integer', 'exists:target_sites,id'],
        ];
    }

    public function attributes(): array
    {
        return [
            'message' => __('messaging.custom_sms.message_label'),
            'target_site_id' => __('issues.site_label'),
        ];
    }
}
