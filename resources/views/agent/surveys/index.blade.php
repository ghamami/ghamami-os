@extends('layouts.app')

@section('title', 'نظرسنجی مشتریان')
@section('heading', 'نظرسنجی مشتریان')
@section('subheading', 'ثبت پاسخ نظرسنجی برای مشتریان و مشاهده‌ی گزارش ثبت‌شده توسط شما.')

@section('content')
    <div
        class="space-y-6"
        x-data="agentSurvey({
            storeUrl: '{{ $storeUrl }}',
            firstSurveyId: '{{ $surveys->first()?->id ?? '' }}',
            firstCustomerId: '{{ $customers->first()?->id ?? '' }}',
        })"
    >
        @if ($surveys->isEmpty())
            <x-card>
                <x-empty-state icon="clipboard" title="نظرسنجی فعالی وجود ندارد" description="مدیر هنوز نظرسنجی فعالی ایجاد نکرده است." />
            </x-card>
        @else
            <div class="grid gap-6 xl:grid-cols-3">
                <div class="xl:col-span-2">
                    <x-card title="ثبت پاسخ جدید">
                        <div class="space-y-4">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label class="label">انتخاب نظرسنجی</label>
                                    <select x-model="surveyId" class="input">
                                        @foreach ($surveys as $sv)
                                            <option value="{{ $sv->id }}">{{ $sv->title }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="label">مشتری</label>
                                    <select x-model="customerId" class="input">
                                        @foreach ($customers as $c)
                                            <option value="{{ $c->id }}">{{ $c->full_name ?? __('work.my_customers.unnamed') }} ({{ fa($c->phone) }})</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            @foreach ($surveys as $sv)
                                <div x-show="String(surveyId) === '{{ $sv->id }}'" class="space-y-3 rounded-xl border border-gray-100 bg-gray-50/50 p-4">
                                    @foreach ($sv->questions as $q)
                                        <div class="space-y-1.5">
                                            <label class="label !mb-1">{{ $q->question }}</label>
                                            @if ($q->type === 'score')
                                                <div class="flex flex-wrap gap-2">
                                                    @foreach ([1, 2, 3, 4, 5] as $sc)
                                                        <label class="cursor-pointer">
                                                            <input
                                                                type="radio"
                                                                name="q_{{ $sv->id }}_{{ $q->id }}"
                                                                value="{{ $sc }}"
                                                                x-model="answers['{{ $q->id }}']"
                                                                class="peer sr-only"
                                                            >
                                                            <span class="inline-block rounded-lg border border-gray-200 bg-white px-3 py-1 text-xs font-bold text-gray-700 peer-checked:border-indigo-600 peer-checked:bg-indigo-600 peer-checked:text-white">
                                                                {{ fa($sc) }}
                                                            </span>
                                                        </label>
                                                    @endforeach
                                                </div>
                                            @elseif ($q->type === 'choice' && is_array($q->options))
                                                <select x-model="answers['{{ $q->id }}']" class="input bg-white text-sm">
                                                    <option value="">انتخاب گزینه…</option>
                                                    @foreach ($q->options as $opt)
                                                        <option value="{{ $opt }}">{{ $opt }}</option>
                                                    @endforeach
                                                </select>
                                            @else
                                                <input type="text" x-model="answers['{{ $q->id }}']" class="input bg-white text-sm" placeholder="پاسخ را بنویسید…">
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach

                            <div>
                                <label class="label">توضیحات تکمیلی (اختیاری)</label>
                                <textarea x-model="notes" rows="2" class="input"></textarea>
                            </div>

                            @can('surveys.participate')
                                <x-button x-on:click="submit()" loading="submitting">
                                    <x-icon name="send" class="h-4 w-4" />
                                    ثبت نظرسنجی
                                </x-button>
                            @endcan
                        </div>
                    </x-card>
                </div>

                <x-card title="پاسخ‌های ثبت‌شده توسط شما" :padding="false">
                    @if ($recentResponses->isEmpty())
                        <p class="p-5 text-sm text-gray-400">هنوز پاسخی ثبت نکرده‌اید.</p>
                    @else
                        <ul class="divide-y divide-gray-50 text-xs">
                            @foreach ($recentResponses as $r)
                                <li class="space-y-1 px-4 py-3">
                                    <p class="font-semibold text-gray-800">{{ $r->customer?->full_name ?? '—' }}</p>
                                    <p class="text-indigo-700">{{ $r->survey?->title ?? '—' }}</p>
                                    <p class="text-gray-400">{{ jdatetime($r->created_at) }}</p>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-card>
            </div>
        @endif
    </div>
@endsection
