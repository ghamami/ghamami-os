<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use App\Support\Fa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('users.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => Fa::normalize($this->input('name'))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            // خالی = رمز عوض نشود
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_AGENT])],
            'monthly_target' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'نام',
            'password' => 'رمز عبور',
            'role' => 'نقش',
            'monthly_target' => 'هدف ماهانه',
        ];
    }
}
