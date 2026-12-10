<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignCustomersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer', 'distinct', 'exists:customers,id'],
            // فقط کارشناسِ فعال
            'agent_id' => [
                'required', 'integer',
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', User::ROLE_AGENT)->where('is_active', true)),
            ],
        ];
    }

    public function attributes(): array
    {
        return ['ids' => 'مشتری‌های انتخاب‌شده', 'agent_id' => 'کارشناس'];
    }

    public function messages(): array
    {
        return ['agent_id.exists' => 'کارشناس انتخاب‌شده معتبر یا فعال نیست.'];
    }
}
