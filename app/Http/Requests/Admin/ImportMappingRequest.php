<?php

namespace App\Http\Requests\Admin;

use App\Models\ImportBatch;
use Illuminate\Foundation\Http\FormRequest;

class ImportMappingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        /** @var ImportBatch|null $batch */
        $batch = $this->route('batch');
        $max = max(0, count($batch?->headers ?? []) - 1);

        $column = ['nullable', 'integer', 'min:0', 'max:'.$max];

        return [
            'phone' => ['required', 'integer', 'min:0', 'max:'.$max],
            'first_name' => $column,
            'last_name' => $column,
            'full_name' => $column,
            'grade' => $column,
        ];
    }

    public function attributes(): array
    {
        return [
            'phone' => 'ستون شماره',
            'first_name' => 'ستون نام',
            'last_name' => 'ستون نام خانوادگی',
            'full_name' => 'ستون نام کامل',
            'grade' => 'ستون گرید',
        ];
    }

    /** @return array{phone: int, first_name: ?int, last_name: ?int, full_name: ?int, grade: ?int} */
    public function mapping(): array
    {
        $data = $this->validated();
        $toInt = fn ($v) => ($v === null || $v === '') ? null : (int) $v;

        return [
            'phone' => (int) $data['phone'],
            'first_name' => $toInt($data['first_name'] ?? null),
            'last_name' => $toInt($data['last_name'] ?? null),
            'full_name' => $toInt($data['full_name'] ?? null),
            'grade' => $toInt($data['grade'] ?? null),
        ];
    }
}
