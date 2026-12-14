<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class TemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:100'],
            'body' => ['required', 'string', 'max:600'],
            'is_site_link' => ['required', 'boolean'],
            'provider_pattern_id' => ['nullable', 'string', 'max:100'],
            'provider_pattern_args' => ['nullable', 'string', 'max:500', 'regex:/^[A-Za-z0-9_]+(?:,[A-Za-z0-9_]+)*$/'],
        ];
    }

    public function attributes(): array
    {
        return ['title' => 'عنوان', 'body' => 'متن پیام'];
    }
}
