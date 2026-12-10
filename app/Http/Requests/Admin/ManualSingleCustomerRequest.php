<?php

namespace App\Http\Requests\Admin;

use App\Models\Customer;
use App\Models\User;
use App\Services\PhoneNormalizer;
use App\Support\Fa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ManualSingleCustomerRequest extends FormRequest
{
    private ?string $normalizedPhone = null;

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        foreach (['first_name', 'last_name', 'accounting_ref'] as $field) {
            if (is_string($this->input($field))) {
                $cleaned = trim(Fa::normalize($this->input($field)));
                $this->merge([$field => $cleaned === '' ? null : $cleaned]);
            }
        }

        if (is_string($this->input('phone'))) {
            $this->merge(['phone' => trim($this->input('phone'))]);
        }
    }

    public function rules(): array
    {
        return [
            'phone' => [
                'required',
                'string',
                'max:30',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $normalized = PhoneNormalizer::normalize($value);

                    if ($normalized === null) {
                        $fail(__('crm.manual.errors.invalid_phone'));

                        return;
                    }

                    $existing = Customer::query()->where('phone', $normalized)->first(['id', 'first_name', 'last_name']);

                    if ($existing !== null) {
                        $label = $existing->full_name ? " ({$existing->full_name})" : '';
                        $fail(__('crm.manual.errors.exists', ['name' => $label]));

                        return;
                    }

                    $this->normalizedPhone = $normalized;
                },
            ],
            'first_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'accounting_ref' => ['nullable', 'string', 'max:50'],
            'grade_id' => ['nullable', 'integer', 'exists:grades,id'],
            'agent_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', User::ROLE_AGENT)->where('is_active', true)),
            ],
        ];
    }

    public function normalizedPhone(): string
    {
        return $this->normalizedPhone ?? (string) PhoneNormalizer::normalize($this->input('phone'));
    }

    public function attributes(): array
    {
        return [
            'phone' => __('crm.manual.fields.phone'),
            'first_name' => __('crm.manual.fields.first_name'),
            'last_name' => __('crm.manual.fields.last_name'),
            'accounting_ref' => __('crm.manual.fields.accounting_ref'),
            'grade_id' => __('crm.manual.fields.grade'),
            'agent_id' => __('crm.manual.fields.agent'),
        ];
    }

    public function messages(): array
    {
        return [
            'agent_id.exists' => 'کارشناس انتخاب‌شده معتبر یا فعال نیست.',
        ];
    }
}
