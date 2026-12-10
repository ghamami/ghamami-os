<?php

namespace App\Http\Requests\Admin;

use App\Models\Status;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** ساخت و ویرایش وضعیت (برای ویرایش، مدل از مسیر می‌آید). */
class StatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => trim($this->input('name'))]);
        }

        if (is_string($this->input('color'))) {
            $this->merge(['color' => strtolower(trim($this->input('color')))]);
        }
    }

    public function rules(): array
    {
        /** @var Status|null $status */
        $status = $this->route('status');

        return [
            'name' => ['required', 'string', 'max:60', Rule::unique('statuses', 'name')->ignore($status?->id)],
            'color' => ['required', 'regex:/^#[0-9a-f]{6}$/'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_final' => ['required', 'boolean'],
            'counts_as_success' => ['required', 'boolean'],
            'is_default' => ['required', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'نام وضعیت', 'color' => 'رنگ', 'sort_order' => 'ترتیب'];
    }

    public function messages(): array
    {
        return ['color.regex' => 'رنگ باید به شکل #RRGGBB باشد.'];
    }
}
