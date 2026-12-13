@extends('layouts.app')

@section('title', __('proformas.list'))
@section('heading', __('proformas.list'))
@section('subheading', __('proformas.title'))
@section('actions')
    @if (auth()->user()->hasPermission('proformas.manual'))
        <x-button :href="route('proformas.create')" data-proforma-create><x-icon name="plus" class="h-4 w-4" />{{ __('proformas.create') }}</x-button>
    @endif
@endsection

@section('content')
    <x-card :padding="false">
        <form method="GET" action="{{ route('proformas.index') }}" class="grid gap-3 border-b border-gray-100 p-4 sm:grid-cols-2 lg:grid-cols-6">
            <div class="lg:col-span-2">
                <label for="p-q" class="label">{{ __('proformas.filters.search') }}</label>
                <input id="p-q" type="search" name="q" value="{{ $filters['q'] }}" class="input" x-digits>
            </div>
            <div>
                <label for="p-status" class="label">{{ __('proformas.filters.status') }}</label>
                <select id="p-status" name="status" class="input">
                    <option value="">{{ __('proformas.filters.all_statuses') }}</option>
                    @foreach ($statuses as $key => $label)
                        <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="p-urgency" class="label">{{ __('proformas.filters.urgency') }}</label>
                <select id="p-urgency" name="urgency" class="input">
                    <option value="">{{ __('proformas.filters.all_urgencies') }}</option>
                    <option value="overdue" @selected($filters['urgency'] === 'overdue')>{{ __('proformas.filters.overdue') }}</option>
                    <option value="today" @selected($filters['urgency'] === 'today')>{{ __('proformas.filters.today') }}</option>
                    <option value="price_expired" @selected($filters['urgency'] === 'price_expired')>{{ __('proformas.filters.price_expired') }}</option>
                </select>
            </div>
            <div>
                <label class="label">{{ __('proformas.filters.from') }}</label>
                @include('partials.jalali-picker', ['name' => 'from', 'value' => $filters['from']])
            </div>
            <div>
                <label class="label">{{ __('proformas.filters.to') }}</label>
                @include('partials.jalali-picker', ['name' => 'to', 'value' => $filters['to']])
            </div>
            <div class="flex items-end gap-2 lg:col-span-6">
                <x-button type="submit">{{ __('proformas.filters.apply') }}</x-button>
                @if ($hasFilters)
                    <x-button :href="route('proformas.index')" variant="ghost">{{ __('proformas.filters.clear') }}</x-button>
                @endif
            </div>
        </form>

        @include('proformas.partials.table', ['items' => $proformas])

        <div class="border-t border-gray-100 p-4">
            {{ $proformas->links('pagination.pigir') }}
        </div>
    </x-card>
    @include('proformas.partials.modal-host')
@endsection
