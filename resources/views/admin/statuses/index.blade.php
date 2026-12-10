@extends('layouts.app')

@section('title', __('pool.statuses.title'))
@section('heading', __('pool.statuses.title'))
@section('subheading', __('pool.statuses.subtitle'))

@section('actions')
    <x-button x-on:click="openModal('status-form', null)">
        <x-icon name="plus" class="h-4 w-4" />
        {{ __('pool.statuses.add') }}
    </x-button>
@endsection

@section('content')
    @php
        $statusItems = $statuses->mapWithKeys(fn ($s) => [
            $s->id => $s->only(['id', 'name', 'color', 'sort_order', 'is_final', 'counts_as_success', 'is_default']),
        ])->all();
    @endphp

    <div
        class="space-y-4"
        x-data="statusForm({ storeUrl: '{{ route('admin.statuses.store') }}', updateUrl: '{{ route('admin.statuses.update', '__ID__') }}', items: @js($statusItems) })"
        x-on:modal-opened.window="onOpen($event.detail)"
    >
        <x-card :padding="false">
            <x-table :cols="7">
                <x-slot:head>
                    <th class="th">{{ __('pool.statuses.columns.name') }}</th>
                    <th class="th">{{ __('pool.statuses.columns.order') }}</th>
                    <th class="th">{{ __('pool.statuses.columns.final') }}</th>
                    <th class="th">{{ __('pool.statuses.columns.success') }}</th>
                    <th class="th">{{ __('pool.statuses.columns.default') }}</th>
                    <th class="th">{{ __('pool.statuses.columns.customers') }}</th>
                    <th class="th"></th>
                </x-slot:head>

                @foreach ($statuses as $status)
                    @php
                        $statusPayload = $status->only(['id', 'name', 'color', 'sort_order', 'is_final', 'counts_as_success', 'is_default']);
                    @endphp
                    <tr>
                        <td class="td">
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium" style="background-color: {{ $status->color }}1a; color: {{ $status->color }};">
                                <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                {{ $status->name }}
                            </span>
                        </td>
                        <td class="td text-gray-600">{{ fa($status->sort_order) }}</td>
                        <td class="td text-gray-600">{{ $status->is_final ? __('pool.statuses.yes') : '—' }}</td>
                        <td class="td text-gray-600">{{ $status->counts_as_success ? __('pool.statuses.yes') : '—' }}</td>
                        <td class="td">
                            @if ($status->is_default)
                                <x-badge color="green" dot>{{ __('pool.statuses.yes') }}</x-badge>
                            @else
                                <span class="text-gray-300">—</span>
                            @endif
                        </td>
                        <td class="td text-gray-600">{{ fa($status->customers_count) }}</td>
                        <td class="td">
                            <x-button
                                size="sm"
                                variant="secondary"
                                :data-item="json_encode($statusPayload, JSON_UNESCAPED_UNICODE)"
                                x-on:click="openModal('status-form', JSON.parse($el.dataset.item))"
                            >{{ __('pool.statuses.edit') }}</x-button>
                        </td>
                    </tr>
                @endforeach
            </x-table>
        </x-card>

        <p class="text-xs text-gray-400">{{ __('pool.statuses.delete_note') }}</p>

        <x-modal name="status-form" max-width="md">
            <x-slot:header>
                <span x-text="isEdit ? '{{ __('pool.statuses.form.edit_title') }}' : '{{ __('pool.statuses.form.create_title') }}'"></span>
            </x-slot:header>

            <div class="space-y-4">
                <div>
                    <label class="label">{{ __('pool.statuses.form.name') }}</label>
                    <input type="text" x-model="form.name" class="input" maxlength="60" autocomplete="off">
                    <p class="mt-1 text-xs text-red-600" x-text="error('name')"></p>
                </div>

                <div>
                    <label class="label">{{ __('pool.statuses.form.color') }}</label>
                    <div class="flex flex-wrap items-center gap-2">
                        <template x-for="c in palette" :key="c">
                            <button type="button" x-on:click="form.color = c" class="h-7 w-7 rounded-full ring-offset-2 transition"
                                    :class="form.color === c ? 'ring-2 ring-gray-400' : ''" :style="'background-color:' + c"></button>
                        </template>
                        <input type="color" x-model="form.color" class="h-7 w-9 cursor-pointer rounded border border-gray-200 bg-white p-0.5">
                    </div>
                    <p class="mt-1 text-xs text-red-600" x-text="error('color')"></p>
                </div>

                <div>
                    <label class="label">{{ __('pool.statuses.form.order') }}</label>
                    <input type="number" min="0" max="999" x-model="form.sort_order" class="input" dir="ltr">
                    <p class="mt-1 text-xs text-red-600" x-text="error('sort_order')"></p>
                </div>

                <div class="space-y-2.5">
                    <label class="flex cursor-pointer items-start gap-2.5 text-sm text-gray-700">
                        <input type="checkbox" x-model="form.is_final" class="mt-0.5 h-4 w-4 rounded border-gray-300 text-indigo-600">
                        {{ __('pool.statuses.form.final') }}
                    </label>
                    <label class="flex cursor-pointer items-start gap-2.5 text-sm text-gray-700">
                        <input type="checkbox" x-model="form.counts_as_success" class="mt-0.5 h-4 w-4 rounded border-gray-300 text-indigo-600">
                        {{ __('pool.statuses.form.success') }}
                    </label>
                    <label class="flex cursor-pointer items-start gap-2.5 text-sm text-gray-700">
                        <input type="checkbox" x-model="form.is_default" class="mt-0.5 h-4 w-4 rounded border-gray-300 text-indigo-600">
                        {{ __('pool.statuses.form.default') }}
                    </label>
                </div>
            </div>

            <x-slot:footer>
                <x-button variant="secondary" x-on:click="closeModal('status-form')">{{ __('pool.statuses.form.cancel') }}</x-button>
                <x-button x-on:click="save()" loading="saving">{{ __('pool.statuses.form.save') }}</x-button>
            </x-slot:footer>
        </x-modal>
    </div>
@endsection
