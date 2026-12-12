<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use App\Support\Fa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('users.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('username'))) {
            $this->merge(['username' => mb_strtolower(Fa::normalize($this->input('username')))]);
        }

        if (is_string($this->input('name'))) {
            $this->merge(['name' => Fa::normalize($this->input('name'))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[a-z0-9._-]+$/', 'unique:users,username'],
            'password' => ['required', 'string', 'min:8', 'max:100'],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_AGENT])],
            'monthly_target' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'نام',
            'username' => 'نام کاربری',
            'password' => 'رمز عبور',
            'role' => 'نقش',
            'monthly_target' => 'هدف ماهانه',
        ];
    }

    public function messages(): array
    {
        return ['username.regex' => 'نام کاربری فقط می‌تواند حروف انگلیسی، عدد و . _ - باشد.'];
    }
}
