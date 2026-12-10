<?php

namespace App\Http\Requests\Admin;

use App\Models\CustomerSiteIssue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SiteIssueUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'status' => [
                'required',
                Rule::in([
                    CustomerSiteIssue::STATUS_OPEN,
                    CustomerSiteIssue::STATUS_REVIEWING,
                    CustomerSiteIssue::STATUS_RESOLVED,
                ]),
            ],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'status' => __('issues.admin.status_label'),
            'admin_note' => __('issues.admin.note_label'),
        ];
    }
}
