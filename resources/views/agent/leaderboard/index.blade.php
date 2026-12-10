@extends('layouts.app')

@section('title', __('dashboard.leaderboard.title'))
@section('heading', __('dashboard.leaderboard.title'))
@section('subheading', __('dashboard.leaderboard.subtitle').' · '.$period['label'])

@section('actions')
    <div class="inline-flex rounded-xl border border-gray-200 bg-white p-1 text-xs">
        @foreach (['week', 'this_month', 'last_month'] as $p)
            @can('leaderboard.view')
                <a
                    href="{{ route('agent.leaderboard', ['period' => $p]) }}"
                    @class([
                        'rounded-lg px-3 py-1.5 font-medium transition',
                        'bg-indigo-600 text-white' => $period['preset'] === $p,
                        'text-gray-600 hover:bg-gray-50' => $period['preset'] !== $p,
                    ])
                >{{ __('dashboard.leaderboard.periods.'.$p) }}</a>
            @endcan
        @endforeach
    </div>
@endsection

@section('content')
    <div class="space-y-6">
        @if ($myRow)
            <div class="rounded-2xl border border-indigo-100 bg-indigo-50/70 p-5">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p class="text-xs font-medium text-indigo-600">{{ __('dashboard.leaderboard.my_rank', ['period' => $period['label']]) }}</p>
                        <p class="mt-1 text-xl font-bold text-gray-900">
                            {{ __('dashboard.leaderboard.rank_of', ['rank' => fa($myRow['rank']), 'total' => fa($board->count())]) }}
                        </p>
                        <p class="mt-1 text-sm text-gray-600">
                            @if ($myRow['rank'] === 1)
                                {{ __('dashboard.leaderboard.top_banner') }}
                            @else
                                {{ __('dashboard.leaderboard.gap_banner', ['n' => fa($salesToNext)]) }}
                            @endif
                        </p>
                    </div>

                    <div class="flex items-center gap-5 text-center">
                        <div>
                            <p class="text-2xl font-bold text-indigo-700">{{ fa($myRow['sales']) }}</p>
                            <p class="text-xs text-gray-500">{{ __('dashboard.leaderboard.sales_unit') }}</p>
                        </div>
                        <div class="h-8 w-px bg-indigo-200"></div>
                        <div>
                            <p class="text-2xl font-bold text-emerald-700">{{ fa($myRow['successful_calls']) }}</p>
                            <p class="text-xs text-gray-500">{{ __('dashboard.leaderboard.columns.success') }}</p>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if ($board->isEmpty())
            <x-card :padding="false">
                <x-empty-state icon="trophy" :title="__('dashboard.leaderboard.empty_title')" :description="__('dashboard.leaderboard.empty_desc')" />
            </x-card>
        @else
            {{-- سکوی ۳ نفر برتر --}}
            <div class="grid gap-4 sm:grid-cols-3">
                @foreach ($podium as $item)
                    @php
                        $medal = match ($item['rank']) {
                            1 => ['bg' => 'border-amber-200 bg-amber-50/60', 'badge' => 'bg-amber-500 text-white'],
                            2 => ['bg' => 'border-gray-200 bg-gray-50/70', 'badge' => 'bg-gray-500 text-white'],
                            default => ['bg' => 'border-orange-200 bg-orange-50/50', 'badge' => 'bg-orange-500 text-white'],
                        };
                    @endphp
                    <div class="rounded-2xl border p-5 {{ $medal['bg'] }}">
                        <div class="flex items-center justify-between">
                            <span class="grid h-8 w-8 place-items-center rounded-full text-sm font-bold {{ $medal['badge'] }}">
                                {{ fa($item['rank']) }}
                            </span>
                            @if ($item['agent_id'] === $me->id)
                                <x-badge color="indigo">{{ __('dashboard.leaderboard.you') }}</x-badge>
                            @endif
                        </div>
                        <p class="mt-3 truncate text-base font-bold text-gray-900">{{ $item['name'] }}</p>
                        <p class="mt-1 text-2xl font-extrabold text-gray-900">
                            {{ fa($item['sales']) }} <span class="text-xs font-normal text-gray-500">{{ __('dashboard.leaderboard.sales_unit') }}</span>
                        </p>
                        @if ($item['monthly_target'] > 0)
                            <div class="mt-3 space-y-1">
                                <div class="flex justify-between text-xs text-gray-500">
                                    <span>{{ __('dashboard.leaderboard.target_label', ['n' => fa($item['monthly_target'])]) }}</span>
                                    <span class="font-semibold text-gray-700">{{ fa($item['target_percent']) }}٪</span>
                                </div>
                                <div class="h-1.5 w-full overflow-hidden rounded-full bg-white/80">
                                    <div class="h-full rounded-full bg-indigo-600" style="width: {{ min(100, $item['target_percent']) }}%"></div>
                                </div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- جدول کامل رتبه‌بندی --}}
            <x-card :padding="false">
                <x-table :cols="7">
                    <x-slot:head>
                        <th class="th w-16">{{ __('dashboard.leaderboard.columns.rank') }}</th>
                        <th class="th">{{ __('dashboard.leaderboard.columns.agent') }}</th>
                        <th class="th">{{ __('dashboard.leaderboard.columns.sales') }}</th>
                        <th class="th">{{ __('dashboard.leaderboard.columns.target') }}</th>
                        <th class="th">{{ __('dashboard.leaderboard.columns.success') }}</th>
                        <th class="th">{{ __('dashboard.leaderboard.columns.calls') }}</th>
                        <th class="th">{{ __('dashboard.leaderboard.columns.conversion') }}</th>
                    </x-slot:head>

                    @foreach ($board as $row)
                        <tr class="{{ $row['agent_id'] === $me->id ? 'bg-indigo-50/50' : '' }}">
                            <td class="td font-bold text-gray-700">#{{ fa($row['rank']) }}</td>
                            <td class="td font-medium text-gray-900">
                                {{ $row['name'] }}
                                @if ($row['agent_id'] === $me->id)
                                    <x-badge color="indigo" class="ms-1.5">{{ __('dashboard.leaderboard.you') }}</x-badge>
                                @endif
                            </td>
                            <td class="td font-bold text-gray-900">{{ fa($row['sales']) }}</td>
                            <td class="td w-40">
                                @if ($row['monthly_target'] > 0)
                                    <div class="flex items-center gap-2">
                                        <div class="h-2 flex-1 overflow-hidden rounded-full bg-gray-100">
                                            <div class="h-full rounded-full {{ $row['target_percent'] >= 100 ? 'bg-emerald-500' : 'bg-indigo-500' }}" style="width: {{ min(100, $row['target_percent']) }}%"></div>
                                        </div>
                                        <span class="text-xs text-gray-600">{{ fa($row['target_percent']) }}٪</span>
                                    </div>
                                @else
                                    <span class="text-gray-300">—</span>
                                @endif
                            </td>
                            <td class="td text-emerald-700">{{ fa($row['successful_calls']) }}</td>
                            <td class="td text-gray-600">{{ fa($row['calls']) }}</td>
                            <td class="td text-gray-600">{{ fa($row['conversion_rate']) }}٪</td>
                        </tr>
                    @endforeach
                </x-table>
            </x-card>
        @endif
    </div>
@endsection
