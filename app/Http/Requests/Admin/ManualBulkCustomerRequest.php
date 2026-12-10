<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ManualBulkCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'lines' => ['required', 'string', 'max:120000'],
            'grade_id' => ['nullable', 'integer', 'exists:grades,id'],
            'agent_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', User::ROLE_AGENT)->where('is_active', true)),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'lines' => __('crm.manual.bulk.lines'),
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
