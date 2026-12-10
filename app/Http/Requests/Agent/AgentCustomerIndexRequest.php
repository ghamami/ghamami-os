<?php

namespace App\Http\Requests\Agent;

use Illuminate\Foundation\Http\FormRequest;

class AgentCustomerIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAgent() ?? false;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'max:10'],
            'grade' => ['nullable', 'string', 'max:10'],
            'followup' => ['nullable', 'in:overdue,today,upcoming'],
            'tick' => ['nullable', 'in:visit,link,dnc'],
        ];
    }
}
