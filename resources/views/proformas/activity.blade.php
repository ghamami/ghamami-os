@extends('layouts.app')

@section('title', __('ui.nav.proformas_activity'))
@section('heading', __('ui.nav.proformas_activity'))
@section('subheading', 'گزارش رویدادهای ثبت‌شده برای پیش‌فاکتورها')

@section('content')
    <div class="space-y-5" x-data="proformaActivity(@js([
        'url' => route('proformas.activity'),
        'filters' => $initialFilters,
    ]))" x-init="load()">
        <x-card>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label class="label" for="activity-event">نوع رویداد</label>
                    <select id="activity-event" class="input" x-model="filters.event" x-on:change="refresh()">
                        <option value="">همهٔ رویدادها</option>
                        @foreach ($events as $key => $title)
                            <option value="{{ $key }}">{{ $title }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="activity-actor">انجام‌دهنده</label>
                    <select id="activity-actor" class="input" x-model="filters.actor" x-on:change="refresh()">
                        <option value="">همه</option>
                        @foreach ($actors as $actor)
                            <option value="{{ $actor->id }}">{{ $actor->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="activity-range">بازه</label>
                    <select id="activity-range" class="input" x-model="filters.range" x-on:change="refresh()">
                        <option value="3">سه روز اخیر</option>
                        <option value="today">امروز</option>
                        <option value="7">هفت روز اخیر</option>
                        <option value="30">سی روز اخیر</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <div class="rounded-xl bg-indigo-50 px-4 py-3 text-sm text-indigo-900">
                        رویدادهای امروز: <strong x-text="todayCount">۰</strong>
                    </div>
                </div>
            </div>
        </x-card>

        <x-card>
            <div x-show="loading && items.length === 0" class="py-10 text-center text-sm text-gray-400">در حال بارگذاری…</div>
            <div x-show="!loading && items.length === 0" x-cloak class="py-10 text-center text-sm text-gray-400">رویدادی برای این فیلترها پیدا نشد.</div>
            <template x-for="(group, day) in grouped" :key="day">
                <section class="mb-6 last:mb-0">
                    <h2 class="sticky top-0 z-10 mb-2 border-b border-gray-100 bg-white/95 py-2 text-sm font-bold text-gray-700" x-text="group[0].day_label"></h2>
                    <ol class="divide-y divide-gray-100">
                        <template x-for="item in group" :key="item.id">
                            <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                                <div class="min-w-0">
                                    <a class="font-semibold text-indigo-700 hover:underline"
                                       :href="`/proformas/${item.proforma_id}`"
                                       :data-proforma-open="item.proforma_id"
                                       x-text="item.number"
                                       :aria-label="`نمایش پیش‌فاکتور ${item.number}`"></a>
                                    <p class="mt-1 text-sm text-gray-600" x-text="item.title"></p>
                                    <p class="mt-1 text-xs text-gray-400" x-text="item.actor"></p>
                                </div>
                                <time class="shrink-0 text-xs text-gray-500" x-text="item.time"></time>
                            </li>
                        </template>
                    </ol>
                </section>
            </template>
            <div class="pt-4 text-center" x-show="hasMore">
                <x-button type="button" variant="secondary" x-on:click="loadMore()" x-bind:disabled="loading">بارگذاری رویدادهای بیشتر</x-button>
            </div>
            <p x-show="loading && items.length" class="pt-3 text-center text-xs text-gray-400">در حال بارگذاری…</p>
        </x-card>
        @include('proformas.partials.modal-host')
    </div>
@endsection
