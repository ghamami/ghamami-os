<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use App\Services\CustomerDistributor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DistributionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'agent_ids' => ['required', 'array', 'min:1', 'max:100'],
            'agent_ids.*' => [
                'integer', 'distinct',
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', User::ROLE_AGENT)->where('is_active', true)),
            ],
            'limit' => ['nullable', 'integer', 'min:1', 'max:20000'],
            'grades' => ['nullable', 'array', 'max:50'],
            'grades.*' => ['string', 'max:10'],
            'method' => ['required', Rule::in([CustomerDistributor::EQUAL, CustomerDistributor::FILL_CAPACITY])],
        ];
    }

    public function attributes(): array
    {
        return ['agent_ids' => 'کارشناس‌ها', 'limit' => 'تعداد مشتری', 'method' => 'روش توزیع'];
    }

    public function messages(): array
    {
        return ['agent_ids.*.exists' => 'یکی از کارشناس‌های انتخاب‌شده معتبر یا فعال نیست.'];
    }

    /** @return array{agent_ids: array<int, int>, limit: ?int, grades: array<int, string>, method: string} */
    public function plan(): array
    {
        $data = $this->validated();

        return [
            'agent_ids' => array_map('intval', $data['agent_ids']),
            'limit' => isset($data['limit']) ? (int) $data['limit'] : null,
            'grades' => array_values($data['grades'] ?? []),
            'method' => $data['method'],
        ];
    }
}
