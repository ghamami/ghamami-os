@extends('layouts.app')

@section('title', __('work.my_customers.title'))
@section('heading', __('work.my_customers.title'))
@section('subheading', __('work.my_customers.subtitle'))

@section('content')
    @php
        $config = [
            'mode' => 'customers',
            'rows' => $rows,
            'statuses' => $statuses->map(fn ($s) => ['id' => $s->id, 'name' => $s->name, 'color' => $s->color, 'is_final' => (bool) $s->is_final])->values()->all(),
            'urls' => [
                'show' => route('agent.customers.show', '__ID__'),
                'call' => route('agent.customers.call', '__ID__'),
                'message' => route('agent.customers.message', '__ID__'),
                'customSms' => route('agent.customers.custom_sms', '__ID__'),
            ],
            'messages' => [
                'statusRequired' => __('work.call.status_required'),
                'confirmCustomSms' => __('messaging.custom_sms.confirm'),
            ],
            'messaging' => [
                'available' => app(\App\Services\Messaging\MessageSender::class)->availableChannelNames() !== [],
                'labels' => __('messaging.channels'),
                'statuses' => __('messaging.statuses'),
                'pricePerPart' => (int) config('messaging.sms.price_per_part', 0),
                'currency' => (string) config('messaging.sms.currency', 'تومان'),
                'unsubscribeSuffix' => (string) config('messaging.sms.unsubscribe_suffix', ''),
                'freeOrUnset' => __('messaging.custom_sms.free_or_unset'),
            ],
        ];
    @endphp

    <div class="space-y-6" x-data="callDrawer(@js($config))">
        @if ($expiredCount > 0)
            <div class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                <x-icon name="exclamation" class="mt-0.5 h-5 w-5 shrink-0" />
                <p>{{ __('pool.expired_notice', ['count' => fa($expiredCount), 'days' => fa(config('pigir.idle_notice_days'))]) }}</p>
            </div>
        @endif

        <div class="grid gap-4 sm:grid-cols-3">
            <x-stat-card :label="__('work.my_customers.stats.total')" :value="$stats['total']" icon="users" tone="indigo" />
            <x-stat-card :label="__('work.my_customers.stats.overdue')" :value="$stats['overdue']" icon="exclamation" tone="red" />
            <x-stat-card :label="__('work.my_customers.stats.today')" :value="$stats['today']" icon="calendar" tone="amber" />
        </div>

        <x-card :padding="false">
            <form method="GET" action="{{ route('agent.customers') }}" class="grid gap-3 border-b border-gray-100 p-4 sm:grid-cols-2 lg:grid-cols-7">
                <div class="lg:col-span-2">
                    <label class="label" for="f-q">{{ __('work.my_customers.filters.search') }}</label>
                    <input id="f-q" type="search" name="q" value="{{ $filters['q'] }}" class="input"
                           placeholder="{{ __('work.my_customers.filters.search_placeholder') }}" x-digits>
                </div>

                <div>
                    <label class="label" for="f-status">{{ __('work.my_customers.filters.status') }}</label>
                    <select id="f-status" name="status" class="input" onchange="this.form.submit()">
                        <option value="">{{ __('work.my_customers.filters.all') }}</option>
                        <option value="none" @selected($filters['status'] === 'none')>{{ __('work.my_customers.filters.none') }}</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->id }}" @selected($filters['status'] === (string) $status->id)>{{ $status->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="label" for="f-grade">{{ __('work.my_customers.filters.grade') }}</label>
                    <select id="f-grade" name="grade" class="input" onchange="this.form.submit()">
                        <option value="">{{ __('work.my_customers.filters.all') }}</option>
                        <option value="none" @selected($filters['grade'] === 'none')>{{ __('work.my_customers.filters.none') }}</option>
                        @foreach ($grades as $grade)
                            <option value="{{ $grade->id }}" @selected($filters['grade'] === (string) $grade->id)>{{ $grade->title }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="label" for="f-followup">{{ __('work.my_customers.filters.followup') }}</label>
                    <select id="f-followup" name="followup" class="input" onchange="this.form.submit()">
                        <option value="">{{ __('work.my_customers.filters.all') }}</option>
                        @foreach (['overdue', 'today', 'upcoming'] as $key)
                            <option value="{{ $key }}" @selected($filters['followup'] === $key)>{{ __('work.my_customers.filters.followup_'.$key) }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="label" for="f-tick">{{ __('work.my_customers.filters.tick') }}</label>
                    <select id="f-tick" name="tick" class="input" onchange="this.form.submit()">
                        <option value="">{{ __('work.my_customers.filters.all') }}</option>
                        @foreach (['visit', 'link', 'dnc'] as $key)
                            <option value="{{ $key }}" @selected($filters['tick'] === $key)>{{ __('work.my_customers.filters.tick_'.$key) }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="label" for="f-sort">مرتب‌سازی کلی</label>
                    <select id="f-sort" name="sort" class="input" onchange="this.form.submit()">
                        <option value="claimed_desc" @selected($filters['sort'] === 'claimed_desc')>جدیدترین برداشت از استخر</option>
                        <option value="claimed_asc" @selected($filters['sort'] === 'claimed_asc')>قدیمی‌ترین برداشت از استخر</option>
                        <option value="followup_asc" @selected($filters['sort'] === 'followup_asc')>نزدیک‌ترین پیگیری</option>
                        <option value="last_contact_desc" @selected($filters['sort'] === 'last_contact_desc')>آخرین تماس</option>
                        <option value="grade_asc" @selected($filters['sort'] === 'grade_asc')>گرید مشتری</option>
                        <option value="status" @selected($filters['sort'] === 'status')>وضعیت مشتری</option>
                    </select>
                </div>

                @if ($hasFilters)
                    <div class="flex items-center sm:col-span-2 lg:col-span-7">
                        @can('customers.view_own')
                            <x-button :href="route('agent.customers')" variant="ghost" size="sm">{{ __('work.my_customers.filters.clear') }}</x-button>
                        @endcan
                    </div>
                @endif
            </form>

            @if (count($rows) === 0)
                <x-empty-state icon="users" :title="__('work.my_customers.empty_title')" :description="__('work.my_customers.empty_description')" />
            @else
                <x-table :cols="7">
                    <x-slot:head>
                        <th class="th">{{ __('work.my_customers.columns.name') }}</th>
                        <th class="th">{{ __('work.my_customers.columns.phone') }}</th>
                        <th class="th">{{ __('work.my_customers.columns.grade') }}</th>
                        <th class="th">{{ __('work.my_customers.columns.status') }}</th>
                        <th class="th">{{ __('work.my_customers.columns.followup') }}</th>
                        <th class="th">{{ __('work.my_customers.columns.last_contact') }}</th>
                        <th class="th"></th>
                    </x-slot:head>

                    <template x-for="row in rows" :key="row.id">
                        <tr class="cursor-pointer transition hover:bg-gray-50/60" x-on:click="openCustomer(row.id)">
                            <td class="td">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <p class="font-medium text-gray-800" x-text="row.name || '{{ __('work.my_customers.unnamed') }}'"></p>
                                    {{-- نشانگر مشتری چندشماره‌ای با نمایش سایر شماره‌ها هنگام هاور موس --}}
                                    <span
                                        x-show="row.extra_phones && row.extra_phones.length > 0"
                                        x-on:click.stop
                                        class="group/mp relative inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-700"
                                    >
                                        <span x-text="row.multi_phone_label"></span>
                                        <span class="pointer-events-none absolute bottom-full start-0 z-30 mb-1.5 hidden w-48 rounded-xl border border-gray-200 bg-white p-2.5 text-xs text-gray-700 shadow-float group-hover/mp:block">
                                            <span class="mb-1 block text-[10px] font-semibold text-gray-400">سایر شماره‌های هم‌نام:</span>
                                            <template x-for="(ep, idx) in (row.extra_phones || [])" :key="idx">
                                                <span class="block py-0.5 font-mono text-indigo-700" dir="ltr" x-fa-text="ep"></span>
                                            </template>
                                        </span>
                                    </span>
                                </div>
                                <div class="mt-1 flex flex-wrap gap-1">
                                    <span x-show="row.wants_visit" class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700">{{ __('work.my_customers.tick_visit') }}</span>
                                    <span x-show="row.wants_link" class="rounded-full bg-sky-50 px-2 py-0.5 text-[11px] font-medium text-sky-700">{{ __('work.my_customers.tick_link') }}</span>
                                    <span x-show="row.do_not_contact" class="rounded-full bg-red-50 px-2 py-0.5 text-[11px] font-medium text-red-700">{{ __('work.my_customers.tick_dnc') }}</span>
                                </div>
                            </td>
                            <td class="td text-gray-600" dir="ltr">
                                <a :href="'tel:' + row.phone" x-on:click.stop class="hover:text-indigo-600" x-fa-text="row.phone"></a>
                            </td>
                            <td class="td">
                                <span x-show="row.grade" class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700" x-text="row.grade"></span>
                                <span x-show="!row.grade" class="text-gray-300">—</span>
                            </td>
                            <td class="td">
                                <span x-show="row.status_name" class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium" :style="badgeStyle(row.status_color)">
                                    <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                    <span x-text="row.status_name"></span>
                                </span>
                                <span x-show="!row.status_name" class="text-gray-300">—</span>
                            </td>
                            <td class="td text-xs">
                                <span
                                    x-show="row.followup_label"
                                    class="font-medium"
                                    :class="{ 'text-red-600': row.followup_state === 'overdue', 'text-amber-600': row.followup_state === 'today', 'text-gray-600': row.followup_state === 'upcoming' }"
                                    x-text="row.followup_label"
                                ></span>
                                <span x-show="!row.followup_label" class="text-gray-300">—</span>
                            </td>
                            <td class="td text-xs text-gray-500">
                                <span x-show="row.last_contact" x-text="row.last_contact"></span>
                                <span x-show="!row.last_contact" class="text-gray-300">—</span>
                            </td>
                            <td class="td">
                                @can('customers.view_own')
                                    <x-button size="sm" x-on:click.stop="openCustomer(row.id)">
                                        <x-icon name="phone" class="h-4 w-4" />
                                        {{ __('work.my_customers.register_call') }}
                                    </x-button>
                                @endcan
                            </td>
                        </tr>
                    </template>
                </x-table>

                {{ $customers->links('pagination.pigir') }}
            @endif
        </x-card>

        @include('partials.call-drawer')
    </div>
@endsection
