<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ActivityLogIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'action' => ['nullable', 'in:call,assigned,released,claimed,distributed,expired,settings_updated,site_issue_reported,site_issue_status,role_created,role_updated,role_activated,role_deactivated,user_role_assigned,user_created,user_activated,user_deactivated,user_role_changed,security_lockout_blocked,menu_layout_updated,menu_layout_reset'],
            'user' => ['nullable', 'string', 'max:10'],
            'q' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ];
    }
}
