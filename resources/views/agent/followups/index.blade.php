@extends('layouts.app')

@section('title', __('work.followups.title'))
@section('heading', __('work.followups.title'))
@section('subheading', __('work.followups.subtitle'))

@section('content')
    @php
        $config = [
            'mode' => 'followups',
            'rows' => $rows,
            'statuses' => $statuses->map(fn ($s) => ['id' => $s->id, 'name' => $s->name, 'color' => $s->color, 'is_final' => (bool) $s->is_final])->values()->all(),
            'urls' => [
                'show' => route('agent.customers.show', '__ID__'),
                'call' => route('agent.customers.call', '__ID__'),
                'message' => route('agent.customers.message', '__ID__'),
                'customSms' => route('agent.customers.custom_sms', '__ID__'),
                'done' => route('agent.followups.done', '__ID__'),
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
        $groups = ['overdue' => 'red', 'today' => 'amber', 'upcoming' => 'indigo'];
        $followupDayGroups = [];
        foreach (($rows ?? []) as $r) {
            $k = (string) ($r['due_date'] ?? '');
            if ($k === '') {
                $k = 'no-date';
            }
            if (! isset($followupDayGroups[$k])) {
                $followupDayGroups[$k] = [];
            }
            $followupDayGroups[$k][] = $r;
        }
        ksort($followupDayGroups);
    @endphp

    <div class="space-y-6" x-data="callDrawer(@js($config))">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex rounded-xl border border-gray-200 bg-white p-1 text-xs">
                @can('followups.view')
                    <a
                        href="{{ route('agent.followups', ['tab' => 'open']) }}"
                        @class([
                            'rounded-lg px-3.5 py-2 font-medium transition',
                            'bg-indigo-600 text-white' => $tab === 'open',
                            'text-gray-600 hover:bg-gray-50' => $tab !== 'open',
                        ])
                    >پیگیری‌های باز</a>
                    <a
                        href="{{ route('agent.followups', ['tab' => 'followed']) }}"
                        @class([
                            'rounded-lg px-3.5 py-2 font-medium transition',
                            'bg-indigo-600 text-white' => $tab === 'followed',
                            'text-gray-600 hover:bg-gray-50' => $tab !== 'followed',
                        ])
                    >مشتری‌های پیگیری‌شده ({{ fa($recentCallsCount) }})</a>
                @endcan
            </div>
        </div>

        @if ($tab === 'followed')
            <x-card>
                <form method="GET" action="{{ route('agent.followups') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
                    <input type="hidden" name="tab" value="followed">

                    <div class="sm:col-span-2 lg:col-span-2">
                        <label class="label" for="ff-q">جستجو</label>
                        <input id="ff-q" type="text" name="q" value="{{ $filters['q'] ?? '' }}" class="input" placeholder="نام یا شماره تماس…">
                    </div>

                    <div>
                        <label class="label">تقویم شمسی</label>
                        @include('partials.jalali-picker', [
                            'name' => 'date',
                            'value' => $filters['date'],
                            'withTime' => false,
                            'placeholder' => 'انتخاب روز شمسی…',
                        ])
                    </div>

                    <div>
                        <label class="label" for="fc-cat">دسته‌بندی پیگیری</label>
                        <select id="fc-cat" name="category" class="input">
                            <option value="">همه دسته‌ها</option>
                            <option value="overdue" @selected($filters['category'] === 'overdue')>عقب‌افتاده</option>
                            <option value="today" @selected($filters['category'] === 'today')>امروز</option>
                            <option value="upcoming" @selected($filters['category'] === 'upcoming')>آینده</option>
                            <option value="done" @selected($filters['category'] === 'done')>انجام‌شده</option>
                        </select>
                    </div>

                    <div>
                        <label class="label" for="fc-status">وضعیت مشتری</label>
                        <select id="fc-status" name="status" class="input">
                            <option value="">همه وضعیت‌ها</option>
                            @foreach ($statuses as $st)
                                <option value="{{ $st->id }}" @selected($filters['status'] === (string) $st->id)>{{ $st->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="label" for="fc-grade">گرید</label>
                        <select id="fc-grade" name="grade" class="input">
                            <option value="">همه گریدها</option>
                            @foreach ($grades as $gr)
                                <option value="{{ $gr->id }}" @selected($filters['grade'] === (string) $gr->id)>{{ $gr->title }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-6">
                        @can('followups.view')
                            <x-button type="submit" size="sm">اعمال فیلتر</x-button>
                            <x-button :href="route('agent.followups', ['tab' => 'followed'])" variant="ghost" size="sm">ریست</x-button>
                        @endcan
                    </div>
                </form>
            </x-card>

            <x-card :padding="false">
                @if ($followedCustomers->isEmpty())
                    <x-empty-state icon="calendar" title="مشتری پیگیری‌شده‌ای یافت نشد" description="با تغییر تاریخ تقویم یا دسته‌بندی می‌توانید لیست را بررسی کنید." />
                @else
                    <x-table :cols="6">
                        <x-slot:head>
                            <th class="th">مشتری</th>
                            <th class="th">شماره</th>
                            <th class="th">وضعیت</th>
                            <th class="th">پیگیری بعدی</th>
                            <th class="th">آخرین تماس</th>
                            <th class="th"></th>
                        </x-slot:head>

                        @foreach ($followedCustomers as $fc)
                            <tr>
                                <td class="td font-medium text-gray-800">{{ $fc->full_name ?? __('work.my_customers.unnamed') }}</td>
                                <td class="td text-gray-600" dir="ltr">{{ fa($fc->phone) }}</td>
                                <td class="td">
                                    @if ($fc->status)
                                        <x-badge :hex="$fc->status->color" dot>{{ $fc->status->name }}</x-badge>
                                    @else
                                        <span class="text-gray-300">—</span>
                                    @endif
                                </td>
                                <td class="td text-xs text-gray-600">
                                    {{ $fc->next_followup_at ? jdate_fa($fc->next_followup_at, 'l j F') : '—' }}
                                </td>
                                <td class="td text-xs text-gray-500">
                                    {{ $fc->last_contacted_at ? fa($fc->last_contacted_at->diffForHumans()) : '—' }}
                                </td>
                                <td class="td">
                                    @can('customers.view_own')
                                        <x-button size="sm" x-on:click="openCustomer({{ $fc->id }})">
                                            <x-icon name="phone" class="h-4 w-4" />
                                            {{ __('work.followups.open') }}
                                        </x-button>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </x-table>

                    {{ $followedCustomers->links('pagination.pigir') }}
                @endif
            </x-card>
        @else
            <x-card>
                <form method="GET" action="{{ route('agent.followups') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
                    <input type="hidden" name="tab" value="open">

                    <div class="sm:col-span-2 lg:col-span-2">
                        <label class="label" for="fo-q">جستجو (نام یا شماره)</label>
                        <input id="fo-q" type="text" name="q" value="{{ $filters['q'] ?? '' }}" class="input" placeholder="نام یا شماره تماس…">
                    </div>

                    <div>
                        <label class="label">تقویم شمسی</label>
                        @include('partials.jalali-picker', [
                            'name' => 'date',
                            'value' => $filters['date'],
                            'withTime' => false,
                            'placeholder' => 'انتخاب روز شمسی…',
                        ])
                    </div>

                    <div>
                        <label class="label" for="fo-cat">دسته‌بندی</label>
                        <select id="fo-cat" name="category" class="input">
                            <option value="">همه</option>
                            <option value="overdue" @selected($filters['category'] === 'overdue')>عقب‌افتاده</option>
                            <option value="today" @selected($filters['category'] === 'today')>امروز</option>
                            <option value="upcoming" @selected($filters['category'] === 'upcoming')>آینده</option>
                        </select>
                    </div>

                    <div>
                        <label class="label" for="fo-status">وضعیت مشتری</label>
                        <select id="fo-status" name="status" class="input">
                            <option value="">همه وضعیت‌ها</option>
                            @foreach ($statuses as $st)
                                <option value="{{ $st->id }}" @selected($filters['status'] === (string) $st->id)>{{ $st->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="label" for="fo-grade">گرید</label>
                        <select id="fo-grade" name="grade" class="input">
                            <option value="">همه گریدها</option>
                            @foreach ($grades as $gr)
                                <option value="{{ $gr->id }}" @selected($filters['grade'] === (string) $gr->id)>{{ $gr->title }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-6">
                        @can('followups.view')
                            <x-button type="submit" size="sm">اعمال فیلتر</x-button>
                            <x-button :href="route('agent.followups', ['tab' => 'open'])" variant="ghost" size="sm">ریست</x-button>
                        @endcan
                    </div>
                </form>
            </x-card>

            <template x-if="rows.length === 0">
                <x-card>
                    <x-empty-state icon="calendar" :title="__('work.followups.empty_title')" :description="__('work.followups.empty_description')" />
                </x-card>
            </template>

            @if (count($followupDayGroups) > 0)
                <div class="space-y-3">
                    @foreach ($followupDayGroups as $dayKey => $dayRows)
                        @php
                            $first = $dayRows[0] ?? null;
                            $dayLabel = $first['day_label'] ?? 'بدون تاریخ مشخص';
                            $dayState = $first['state'] ?? 'upcoming';
                            $isOpenDefault = $dayState === 'overdue' || $dayState === 'today';
                        @endphp
                        <div x-data="{ open: @js($isOpenDefault) }" class="overflow-hidden rounded-xl border border-gray-200/90 bg-white shadow-sm">
                            <button type="button" class="flex w-full items-center justify-between gap-3 px-4 py-3 text-start transition hover:bg-gray-50/80 sm:px-5" x-on:click="open = !open">
                                <div class="min-w-0 space-y-0.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-semibold text-gray-900 sm:text-base">{{ $dayLabel }}</span>
                                        @if ($dayState === 'overdue')
                                            <x-badge color="red" dot>عقب‌افتاده</x-badge>
                                        @elseif ($dayState === 'today')
                                            <x-badge color="amber" dot>امروز</x-badge>
                                        @else
                                            <x-badge color="indigo" dot>آینده</x-badge>
                                        @endif
                                    </div>
                                    <p class="text-xs text-gray-500 sm:text-sm">{{ fa(count($dayRows)) }} پیگیری</p>
                                </div>
                                <x-icon name="chevron-down" class="h-5 w-5 shrink-0 text-gray-400 transition-transform duration-200" ::class="open ? 'rotate-180 text-indigo-600' : ''" />
                            </button>
                            <div x-show="open" x-cloak x-collapse>
                                <ul class="divide-y divide-gray-100 border-t border-gray-100">
                                    @foreach ($dayRows as $row)
                                        <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-5">
                                            <div class="min-w-0 flex-1">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <p class="font-medium text-gray-800">{{ $row['name'] !== '' ? $row['name'] : __('work.my_customers.unnamed') }}</p>
                                                    @if (! empty($row['grade']))
                                                        <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] font-medium text-indigo-700">{{ $row['grade'] }}</span>
                                                    @endif
                                                    @if (! empty($row['status_name']))
                                                        <x-badge :hex="$row['status_color']" dot>{{ $row['status_name'] }}</x-badge>
                                                    @endif
                                                </div>
                                                <p class="mt-1 text-xs text-gray-500">
                                                    <a href="tel:{{ $row['phone'] }}" class="hover:text-indigo-600" dir="ltr">{{ fa($row['phone']) }}</a>
                                                </p>
                                                @if (! empty($row['note']))
                                                    <p class="mt-1 line-clamp-2 text-sm text-gray-600">{{ $row['note'] }}</p>
                                                @endif
                                            </div>
                                            <div class="flex shrink-0 items-center gap-2">
                                                @can('followups.view')
                                                    <button type="button" class="rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50" onclick="window.dispatchEvent(new CustomEvent('call-drawer:mark-done', { detail: @js($row) }))">انجام شد</button>
                                                @endcan
                                                @can('customers.view_own')
                                                    <button type="button" class="inline-flex items-center gap-1 rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-indigo-700" onclick="window.dispatchEvent(new CustomEvent('call-drawer:open', { detail: { id: {{ (int) $row['customer_id'] }} } }))">
                                                        <x-icon name="phone" class="h-4 w-4" />
                                                        باز کردن
                                                    </button>
                                                @endcan
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        @endif

        @include('partials.call-drawer')
    </div>
@endsection
