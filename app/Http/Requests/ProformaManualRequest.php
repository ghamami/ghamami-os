<?php

namespace App\Http\Requests;

use App\Models\Proforma;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProformaManualRequest extends FormRequest
{
    public function authorize(): bool
    {
        $proforma = $this->route('proforma');

        return ($this->user()?->hasPermission('proformas.manual') ?? false)
            && ($proforma === null || $proforma->source === Proforma::SOURCE_MANUAL);
    }

    public function rules(): array
    {
        $proforma = $this->route('proforma');

        return [
            'fiscal_year' => ['required', 'integer', 'min:1300', 'max:65535'],
            'number' => [
                'required',
                'string',
                'max:30',
                Rule::unique('proformas', 'number')
                    ->where('fiscal_year', $this->input('fiscal_year'))
                    ->ignore($proforma?->id),
            ],
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'customer_name' => ['nullable', 'string', 'max:201'],
            'customer_mobile' => ['nullable', 'string', 'max:30'],
            'total_before_discount' => ['nullable', 'integer', 'min:0'],
            'due_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'note' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if (
                ! $this->filled('customer_id')
                && ! $this->filled('customer_name')
                && ! $this->filled('customer_mobile')
            ) {
                $validator->errors()->add('customer_name', 'مشتری را از فهرست انتخاب کنید یا نام/موبایل را دستی وارد کنید.');
            }
        });
    }
}
