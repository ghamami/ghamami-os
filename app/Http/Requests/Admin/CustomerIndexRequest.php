<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class CustomerIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user && ($user->isAdmin() || $user->hasPermission('customers.view_all'));
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'max:10'],   // شناسه یا none
            'grade' => ['nullable', 'string', 'max:10'],    // شناسه یا none
            'source' => ['nullable', 'in:crm,import,manual,sekan'],
            'assignment' => ['nullable', 'in:all,unassigned,assigned'],
            'missing' => ['nullable', 'boolean'],
        ];
    }
}
