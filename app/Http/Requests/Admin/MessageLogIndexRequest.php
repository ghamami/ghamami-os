<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class MessageLogIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'channel' => ['nullable', 'in:sms,rubika'],
            'status' => ['nullable', 'in:queued,sent,failed'],
            'user' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
        ];
    }
}
