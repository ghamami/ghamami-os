<?php

namespace App\Http\Requests\Agent;

use Illuminate\Foundation\Http\FormRequest;

class SiteIssueStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAgent() ?? false;
    }

    public function rules(): array
    {
        return [
            'customer_ids' => ['required', 'array', 'min:1', 'max:200'],
            'customer_ids.*' => ['integer', 'distinct', 'exists:customers,id'],
            'target_site_id' => ['required', 'integer', 'exists:target_sites,id'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'customer_ids' => __('issues.fields.customers'),
            'target_site_id' => __('issues.fields.site'),
            'description' => __('issues.fields.description'),
        ];
    }
}
