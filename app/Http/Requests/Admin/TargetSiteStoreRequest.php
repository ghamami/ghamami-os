<?php

namespace App\Http\Requests\Admin;

use App\Models\TargetSite;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TargetSiteStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('title'))) {
            $this->merge(['title' => trim($this->input('title'))]);
        }

        if (is_string($this->input('url'))) {
            $url = rtrim(trim($this->input('url')), '/');
            $this->merge(['url' => $url]);
        }
    }

    public function rules(): array
    {
        /** @var TargetSite|null $site */
        $site = $this->route('site');

        return [
            'title' => ['required', 'string', 'max:100'],
            'url' => ['required', 'url', 'max:255', Rule::unique('target_sites', 'url')->ignore($site?->id)],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => __('issues.sites.title_field'),
            'url' => __('issues.sites.url_field'),
            'sort_order' => __('pool.statuses.form.order'),
        ];
    }
}
