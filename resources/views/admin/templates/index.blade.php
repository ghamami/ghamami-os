@extends('layouts.app')

@section('title', __('messaging.templates.title'))
@section('heading', __('messaging.templates.title'))
@section('subheading', __('messaging.templates.subtitle'))

@section('actions')
    <x-button x-on:click="openModal('template-form', null)">
        <x-icon name="plus" class="h-4 w-4" />
        {{ __('messaging.templates.add') }}
    </x-button>
@endsection

@section('content')
    @php
        $templateItems = $templates->mapWithKeys(fn ($t) => [
            $t->id => $t->only(['id', 'title', 'body', 'purpose', 'provider_pattern_id', 'provider_pattern_args']),
        ])->all();
    @endphp

    <div
        x-data="templateForm({ storeUrl: '{{ route('admin.templates.store') }}', updateUrl: '{{ route('admin.templates.update', '__ID__') }}', items: @js($templateItems) })"
        x-on:modal-opened.window="onOpen($event.detail)"
    >
        <x-card :padding="false">
            @if ($templates->isEmpty())
                <x-empty-state icon="chat" :title="__('messaging.templates.empty_title')" :description="__('messaging.templates.empty_description')" />
            @else
                <x-table :cols="4">
                    <x-slot:head>
                        <th class="th">{{ __('messaging.templates.columns.title') }}</th>
                        <th class="th">{{ __('messaging.templates.columns.body') }}</th>
                        <th class="th">{{ __('messaging.templates.columns.role') }}</th>
                        <th class="th"></th>
                    </x-slot:head>

                    @foreach ($templates as $template)
                        @php
                            $templatePayload = $template->only(['id', 'title', 'body', 'purpose', 'provider_pattern_id', 'provider_pattern_args']);
                        @endphp
                        <tr>
                            <td class="td font-medium text-gray-800">{{ $template->title }}</td>
                            <td class="td max-w-md text-gray-600"><p class="line-clamp-2 whitespace-pre-line">{{ $template->body }}</p></td>
                            <td class="td">
                                @if ($template->purpose === 'site_link')
                                    <x-badge color="sky" dot>{{ __('messaging.templates.site_link_badge') }}</x-badge>
                                @else
                                    <span class="text-gray-300">—</span>
                                @endif
                            </td>
                            <td class="td">
                                <x-button
                                    size="sm"
                                    variant="secondary"
                                    :data-item="json_encode($templatePayload, JSON_UNESCAPED_UNICODE)"
                                    x-on:click="openModal('template-form', JSON.parse($el.dataset.item))"
                                >{{ __('messaging.templates.edit') }}</x-button>
                            </td>
                        </tr>
                    @endforeach
                </x-table>
            @endif
        </x-card>

        <x-modal name="template-form" max-width="lg">
            <x-slot:header>
                <span x-text="isEdit ? '{{ __('messaging.templates.form.edit_title') }}' : '{{ __('messaging.templates.form.create_title') }}'"></span>
            </x-slot:header>

            <div class="space-y-4">
                <div>
                    <label class="label">{{ __('messaging.templates.form.title') }}</label>
                    <input type="text" x-model="form.title" class="input" maxlength="100" autocomplete="off">
                    <p class="mt-1 text-xs text-red-600" x-text="error('title')"></p>
                </div>

                <div>
                    <label class="label">{{ __('messaging.templates.form.body') }}</label>
                    <textarea x-model="form.body" rows="5" maxlength="600" class="input"></textarea>
                    <div class="mt-1 flex items-center justify-between gap-3 text-xs">
                        <p class="text-red-600" x-text="error('body')"></p>
                        <p class="text-gray-400"><span x-fa-text="length"></span> {{ __('messaging.templates.form.chars', ['n' => '']) }}</p>
                    </div>
                    <p class="mt-2 text-xs leading-6 text-gray-400">{{ __('messaging.templates.form.sms_note') }}</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="template-pattern-id">شناسهٔ الگو (bodyId)</label>
                        <input id="template-pattern-id" type="text" x-model="form.provider_pattern_id" class="input" maxlength="100" dir="ltr">
                        <p class="mt-1 text-xs text-gray-500">خالی باشد، ارسال متن آزاد استفاده می‌شود.</p>
                        <p class="mt-1 text-xs text-red-600" x-text="error('provider_pattern_id')"></p>
                    </div>
                    <div>
                        <label class="label" for="template-pattern-args">ترتیب متغیرهای الگو</label>
                        <input id="template-pattern-args" type="text" x-model="form.provider_pattern_args" class="input" placeholder="number,link" dir="ltr">
                        <p class="mt-1 text-xs text-gray-500">نام‌ها باید مطابق متغیرهای متن قالب باشند؛ ترتیب با ویرگول جدا شود.</p>
                        <p class="mt-1 text-xs text-red-600" x-text="error('provider_pattern_args')"></p>
                    </div>
                </div>

                <label class="flex cursor-pointer items-start gap-2.5 text-sm text-gray-700">
                    <input type="checkbox" x-model="form.is_site_link" class="mt-0.5 h-4 w-4 rounded border-gray-300 text-indigo-600">
                    {{ __('messaging.templates.form.is_site_link') }}
                </label>
            </div>

            <x-slot:footer>
                <x-button variant="secondary" x-on:click="closeModal('template-form')">{{ __('messaging.templates.form.cancel') }}</x-button>
                <x-button x-on:click="save()" loading="saving">{{ __('messaging.templates.form.save') }}</x-button>
            </x-slot:footer>
        </x-modal>
    </div>
@endsection
