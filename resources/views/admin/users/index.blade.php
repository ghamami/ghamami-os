@extends('layouts.app')

@section('title', __('work.users.title'))
@section('heading', __('work.users.title'))
@section('subheading', __('work.users.subtitle'))

@section('actions')
    <x-button x-on:click="openModal('user-form', null)">
        <x-icon name="plus" class="h-4 w-4" />
        {{ __('work.users.add') }}
    </x-button>
@endsection

@section('content')
    @php
        $userItems = $users->mapWithKeys(fn ($u) => [
            $u->id => [
                'id' => $u->id,
                'name' => $u->name,
                'username' => $u->username,
                'role' => $u->role,
                'monthly_target' => $u->monthly_target,
                'is_active' => (bool) $u->is_active,
            ],
        ])->all();
    @endphp

    <div
        x-data="userForm({ storeUrl: '{{ route('admin.users.store') }}', updateUrl: '{{ route('admin.users.update', '__ID__') }}', items: @js($userItems) })"
        x-on:modal-opened.window="onOpen($event.detail)"
    >
        <x-card :padding="false">
            <x-table :cols="8">
                <x-slot:head>
                    <th class="th">{{ __('work.users.columns.name') }}</th>
                    <th class="th">{{ __('work.users.columns.username') }}</th>
                    <th class="th">{{ __('work.users.columns.role') }}</th>
                    <th class="th">نقش سفارشی</th>
                    <th class="th">{{ __('work.users.columns.target') }}</th>
                    <th class="th">{{ __('work.users.columns.customers') }}</th>
                    <th class="th">{{ __('work.users.columns.status') }}</th>
                    <th class="th"></th>
                </x-slot:head>

                @foreach ($users as $user)
                    @php
                        $userPayload = [
                            'id' => $user->id,
                            'name' => $user->name,
                            'username' => $user->username,
                            'role' => $user->role,
                            'monthly_target' => $user->monthly_target,
                            'is_active' => (bool) $user->is_active,
                        ];
                    @endphp
                    <tr class="{{ $user->is_active ? '' : 'opacity-60' }}">
                        <td class="td font-medium text-gray-800">{{ $user->name }}</td>
                        <td class="td text-gray-500" dir="ltr">{{ $user->username }}</td>
                        <td class="td">
                            <x-badge :color="$user->isAdmin() ? 'violet' : 'sky'">{{ __('ui.roles.'.$user->role) }}</x-badge>
                        </td>
                        <td class="td">
                            <div class="flex items-center gap-2">
                                <select
                                    class="input !py-1 !text-xs min-w-[160px]"
                                    data-user-id="{{ $user->id }}"
                                    data-assign-url="{{ $assignCustomRoleUrl ?? route('admin.roles.assign_user') }}"
                                    onchange="(function(sel){
                                        var url = sel.dataset.assignUrl;
                                        var uid = sel.dataset.userId;
                                        var val = sel.value === '' ? null : Number(sel.value);
                                        if (!url || !uid) return;
                                        window.axios.post(url, { user_id: Number(uid), custom_role_id: val })
                                            .then(function(){ window.location.reload(); })
                                            .catch(function(e){ alert((e.response && e.response.data && e.response.data.message) ? e.response.data.message : 'خطا در ذخیره نقش'); });
                                    })(this)"
                                >
                                    <option value="">بدون نقش سفارشی</option>
                                    @foreach ($customRoles as $cr)
                                        <option value="{{ $cr->id }}" @selected($user->custom_role_id == $cr->id) @disabled(!$cr->is_active && $user->custom_role_id != $cr->id)>
                                            {{ $cr->name }}{{ (!$cr->is_active && $user->custom_role_id != $cr->id) ? ' (غیرفعال)' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            @if($user->customRole)
                                <div class="text-[11px] text-gray-400 mt-1">{{ $user->customRole->name }}</div>
                            @endif
                        </td>
                        <td class="td text-gray-600">{{ $user->isAgent() ? fa($user->monthly_target) : '—' }}</td>
                        <td class="td text-gray-600">{{ $user->isAgent() ? fa($user->customers_count) : '—' }}</td>
                        <td class="td">
                            <x-badge :color="$user->is_active ? 'green' : 'gray'" dot>
                                {{ $user->is_active ? __('work.users.active') : __('work.users.inactive') }}
                            </x-badge>
                        </td>
                        <td class="td">
                            <div class="flex flex-wrap items-center gap-1.5">
                                @if (auth()->user()->hasPermission('menus.manage'))
                                    <a
                                        href="{{ route('admin.menus.builder', ['scope_type' => 'user', 'scope_id' => $user->id]) }}"
                                        class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-[11px] font-medium text-indigo-700 transition hover:bg-indigo-50"
                                    >
                                        <x-icon name="menu" class="h-3.5 w-3.5" />
                                        چیدمان منو
                                    </a>
                                @endif
                                <x-button
                                    size="sm"
                                    variant="secondary"
                                    :data-item="json_encode($userPayload, JSON_UNESCAPED_UNICODE)"
                                    x-on:click="openModal('user-form', JSON.parse($el.dataset.item))"
                                >{{ __('work.users.edit') }}</x-button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-table>
        </x-card>

        <x-modal name="user-form" max-width="md">
            <x-slot:header>
                <span x-text="isEdit ? '{{ __('work.users.form.edit_title') }}' : '{{ __('work.users.form.create_title') }}'"></span>
            </x-slot:header>

            <div class="space-y-4">
                <div>
                    <label class="label">{{ __('work.users.form.name') }}</label>
                    <input type="text" x-model="form.name" class="input" maxlength="100" autocomplete="off">
                    <p class="mt-1 text-xs text-red-600" x-text="error('name')"></p>
                </div>

                <div>
                    <label class="label">{{ __('work.users.form.username') }}</label>
                    <input type="text" x-model="form.username" class="input" dir="ltr" maxlength="30" autocomplete="off" :disabled="isEdit" :class="isEdit ? 'bg-gray-50 text-gray-400' : ''">
                    <p x-show="isEdit" class="mt-1 text-xs text-gray-400">{{ __('work.users.form.username_hint') }}</p>
                    <p class="mt-1 text-xs text-red-600" x-text="error('username')"></p>
                </div>

                <div>
                    <label class="label" x-text="isEdit ? '{{ __('work.users.form.password_new') }}' : '{{ __('work.users.form.password') }}'"></label>
                    <input type="password" x-model="form.password" class="input" dir="ltr" autocomplete="new-password">
                    <p class="mt-1 text-xs text-gray-400">{{ __('work.users.form.password_hint') }}</p>
                    <p class="mt-1 text-xs text-red-600" x-text="error('password')"></p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label">{{ __('work.users.form.role') }}</label>
                        <select x-model="form.role" class="input">
                            <option value="agent">{{ __('ui.roles.agent') }}</option>
                            <option value="admin">{{ __('ui.roles.admin') }}</option>
                        </select>
                        <p class="mt-1 text-xs text-red-600" x-text="error('role')"></p>
                    </div>
                    <div x-show="form.role === 'agent'">
                        <label class="label">{{ __('work.users.form.target') }}</label>
                        <input type="number" x-model.number="form.monthly_target" min="0" class="input" dir="ltr">
                        <p class="mt-1 text-xs text-red-600" x-text="error('monthly_target')"></p>
                    </div>
                </div>

                <div x-show="isEdit" class="space-y-2">
                    <label class="flex cursor-pointer items-center gap-2.5 text-sm text-gray-700">
                        <input type="checkbox" x-model="form.is_active" class="h-4 w-4 rounded border-gray-300 text-indigo-600">
                        {{ __('work.users.form.active') }}
                    </label>
                    <p x-show="!form.is_active" class="rounded-xl bg-amber-50 px-3 py-2 text-xs leading-6 text-amber-800">{{ __('work.users.deactivate_warning') }}</p>
                </div>
            </div>

            <x-slot:footer>
                <x-button variant="secondary" x-on:click="closeModal('user-form')">{{ __('work.users.form.cancel') }}</x-button>
                <x-button x-on:click="save()" loading="saving">{{ __('work.users.form.save') }}</x-button>
            </x-slot:footer>
        </x-modal>
    </div>
@endsection
