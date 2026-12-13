@extends('layouts.app')

@section('title', __('proformas.dashboard'))
@section('heading', __('proformas.dashboard'))
@section('subheading', __('proformas.title'))
@section('actions')
    <div class="flex flex-wrap gap-2">
        @if (auth()->user()->hasPermission('proformas.manual'))
            <x-button :href="route('proformas.create')" data-proforma-create><x-icon name="plus" class="h-4 w-4" />{{ __('proformas.create') }}</x-button>
        @endif
        <x-button :href="route('proformas.index')" variant="secondary">{{ __('proformas.list') }}</x-button>
    </div>
@endsection

@section('content')
    <div class="space-y-6">
        <div id="proforma-stats" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat-card :label="__('proformas.stats.due_today')" :value="$stats['due_today']" icon="calendar" tone="amber" />
            <x-stat-card :label="__('proformas.stats.overdue')" :value="$stats['overdue']" icon="exclamation" tone="red" />
            <x-stat-card :label="__('proformas.stats.warehouse')" :value="$stats['in_warehouse']" icon="inbox" tone="sky" />
            <x-stat-card :label="__('proformas.stats.price_expired')" :value="$stats['price_expired']" icon="calendar" tone="red" />
        </div>

        <x-card id="proforma-action-list" :padding="false" title="الان نیاز به اقدام">
            <x-slot:actions>
                <span class="text-xs text-gray-400">مرتب‌شده بر اساس نزدیک‌ترین مهلت</span>
            </x-slot:actions>

            @if ($proformas->isEmpty())
                <x-empty-state icon="check-circle" :title="__('proformas.empty.action_title')" :description="__('proformas.empty.action_description')" />
            @else
                @include('proformas.partials.table', ['items' => $proformas])
            @endif
        </x-card>
    </div>
    @include('proformas.partials.modal-host')
@endsection
