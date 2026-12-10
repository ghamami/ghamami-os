<?php

namespace App\Http\Requests\Agent;

use App\Models\MessageTemplate;
use Illuminate\Foundation\Http\FormRequest;

class SendMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAgent() ?? false;
    }

    public function rules(): array
    {
        return ['template_id' => ['nullable', 'integer', 'exists:message_templates,id']];
    }

    /** قالب انتخاب‌شده؛ اگر ندادند، قالب «لینک سایت» */
    public function template(): ?MessageTemplate
    {
        $id = $this->validated('template_id');

        return $id ? MessageTemplate::query()->find($id) : MessageTemplate::siteLink();
    }
}
