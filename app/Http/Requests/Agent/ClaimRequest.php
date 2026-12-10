<?php

namespace App\Http\Requests\Agent;

use Illuminate\Foundation\Http\FormRequest;

class ClaimRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAgent() ?? false;
    }

    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:'.config('pigir.claim_batch_max')],
            'ids.*' => ['integer', 'distinct'],
        ];
    }

    public function attributes(): array
    {
        return ['ids' => 'مشتری‌های انتخاب‌شده'];
    }
}
