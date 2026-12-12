<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProformaScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('proformas.schedule') ?? false;
    }

    public function rules(): array
    {
        return [
            'due_at' => ['sometimes', 'nullable', 'date_format:Y-m-d\TH:i'],
            'note' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ];
    }
}
