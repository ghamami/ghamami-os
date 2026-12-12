<?php

namespace App\Http\Requests;

use App\Models\Proforma;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProformaIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('proformas.view') ?? false;
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::in([
                Proforma::STATUS_PENDING,
                Proforma::STATUS_IN_WAREHOUSE,
                Proforma::STATUS_SENT,
                Proforma::STATUS_CANCELLED,
            ])],
            'urgency' => ['nullable', Rule::in(['overdue', 'today', 'price_expired'])],
            'q' => ['nullable', 'string', 'max:150'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }
}
