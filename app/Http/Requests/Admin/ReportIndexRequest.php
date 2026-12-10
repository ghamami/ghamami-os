<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ReportIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user && ($user->isAdmin() || $user->hasPermission('reports.view'));
    }

    public function rules(): array
    {
        return [
            'period' => ['nullable', 'in:today,week,this_month,last_month,custom'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'agent' => ['nullable', 'integer'],
            'grade' => ['nullable', 'string', 'max:10'],
        ];
    }
}
