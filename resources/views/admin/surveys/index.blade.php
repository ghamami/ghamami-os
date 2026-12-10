@extends('layouts.app')

@section('title', 'مدیریت نظرسنجی‌ها')
@section('heading', 'مدیریت نظرسنجی‌ها')
@section('subheading', 'ساخت نظرسنجی‌های مشتری، فعال/غیرفعال‌سازی و مشاهده‌ی نتایج و امتیازها.')

@section('content')
    <div
        class="space-y-6"
        x-data="adminSurveys({ storeUrl: '{{ $storeUrl }}', toggleUrlTemplate: '{{ $toggleUrlTemplate }}' })"
    >
        <div class="grid gap-6 xl:grid-cols-3">
            {{-- ساخت نظرسنجی جدید --}}
            <x-card title="ساخت نظرسنجی جدید">
                <div class="space-y-4">
                    <div>
                        <label class="label">عنوان نظرسنجی</label>
                        <input type="text" x-model="title" class="input" placeholder="مثلاً: سنجش رضایت پس از خرید">
                    </div>

                    <div>
                        <label class="label">توضیحات (اختیاری)</label>
                        <textarea x-model="description" rows="2" class="input"></textarea>
                    </div>

                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <p class="label !mb-0">سوالات نظرسنجی</p>
                            <button type="button" x-on:click="addQuestion()" class="text-xs font-medium text-indigo-600 hover:text-indigo-700">+ افزودن سوال</button>
                        </div>

                        <template x-for="(q, idx) in questions" :key="idx">
                            <div class="space-y-2 rounded-xl border border-gray-100 bg-gray-50/60 p-3">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-semibold text-gray-600">سوال #<span x-text="idx + 1"></span></span>
                                    <button type="button" x-show="questions.length > 1" x-on:click="removeQuestion(idx)" class="text-xs text-red-600">حذف</button>
                                </div>
                                <input type="text" x-model="q.question" class="input bg-white text-xs" placeholder="متن سوال را بنویسید…">
                                <select x-model="q.type" class="input bg-white text-xs">
                                    <option value="score">امتیازی (۱ تا ۵)</option>
                                    <option value="choice">چندگزینه‌ای</option>
                                    <option value="text">متنی تشریحی</option>
                                </select>
                                <input
                                    x-show="q.type === 'choice'"
                                    type="text"
                                    x-model="q.options"
                                    class="input bg-white text-xs"
                                    placeholder="گزینه‌ها را با کاما جدا کنید (مثلاً: عالی، خوب، ضعیف)"
                                >
                            </div>
                        </template>
                    </div>

                    <label class="flex cursor-pointer items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" x-model="is_active" class="h-4 w-4 rounded border-gray-300 text-indigo-600">
                        نظرسنجی فعال باشد
                    </label>

                    <x-button class="w-full justify-center" x-on:click="createSurvey()" loading="saving">
                        ذخیره نظرسنجی
                    </x-button>
                </div>
            </x-card>

            {{-- لیست نظرسنجی‌ها و نتایج --}}
            <div class="space-y-6 xl:col-span-2">
                <x-card title="نظرسنجی‌های ثبت‌شده" :padding="false">
                    @if ($surveys->isEmpty())
                        <x-empty-state icon="clipboard" title="نظرسنجی ثبت نشده است" description="از فرم کنار یک نظرسنجی جدید بسازید." />
                    @else
                        <x-table :cols="5">
                            <x-slot:head>
                                <th class="th">عنوان</th>
                                <th class="th">تعداد پاسخ</th>
                                <th class="th">وضعیت</th>
                                <th class="th">نتایج</th>
                                <th class="th"></th>
                            </x-slot:head>
                            @foreach ($surveys as $sv)
                                <tr>
                                    <td class="td font-medium text-gray-800">{{ $sv->title }}</td>
                                    <td class="td text-gray-600">{{ fa($sv->responses_count) }}</td>
                                    <td class="td">
                                        <x-badge :color="$sv->is_active ? 'green' : 'gray'" dot>
                                            {{ $sv->is_active ? 'فعال' : 'غیرفعال' }}
                                        </x-badge>
                                    </td>
                                    <td class="td">
                                        <a href="{{ route('admin.surveys', ['survey_id' => $sv->id]) }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-700">مشاهده نتایج</a>
                                    </td>
                                    <td class="td">
                                        <x-button size="sm" variant="secondary" x-on:click="toggleSurvey({{ $sv->id }})">
                                            {{ $sv->is_active ? 'غیرفعال کن' : 'فعال کن' }}
                                        </x-button>
                                    </td>
                                </tr>
                            @endforeach
                        </x-table>
                    @endif
                </x-card>

                @if ($activeSurvey)
                    <x-card :title="'نتایج نظرسنجی: ' . $activeSurvey->title">
                        <div class="space-y-3 mb-5">
                            @foreach ($activeSurvey->questions as $q)
                                @php $st = $questionStats[$q->id] ?? ['total_answers' => 0, 'avg_score' => null, 'breakdown' => []]; @endphp
                                <div class="rounded-xl border border-gray-100 bg-gray-50/50 p-3 text-xs">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-semibold text-gray-800">{{ $q->question }}</span>
                                        <span class="text-gray-500">
                                            {{ fa($st['total_answers']) }} پاسخ
                                            @if ($st['avg_score'] !== null)
                                                · میانگین امتیاز: <strong class="text-indigo-700">{{ fa($st['avg_score']) }}</strong>
                                            @endif
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        @if ($responses && $responses->isNotEmpty())
                            <x-table :cols="4">
                                <x-slot:head>
                                    <th class="th">زمان</th>
                                    <th class="th">مشتری</th>
                                    <th class="th">ثبت‌کننده</th>
                                    <th class="th">پاسخ‌ها</th>
                                </x-slot:head>
                                @foreach ($responses as $resp)
                                    <tr>
                                        <td class="td text-xs text-gray-500">{{ jdatetime($resp->created_at) }}</td>
                                        <td class="td font-medium text-gray-800">{{ $resp->customer?->full_name ?? '—' }}</td>
                                        <td class="td text-xs text-gray-600">{{ $resp->user?->name ?? '—' }}</td>
                                        <td class="td text-xs text-gray-700">
                                            @foreach (($resp->answers ?? []) as $qId => $ans)
                                                <span class="me-2 inline-block rounded bg-gray-100 px-2 py-0.5">{{ fa($ans) }}</span>
                                            @endforeach
                                            @if ($resp->notes)
                                                <p class="mt-1 text-gray-500">{{ $resp->notes }}</p>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </x-table>
                            {{ $responses->links('pagination.pigir') }}
                        @else
                            <p class="text-sm text-gray-400">هنوز پاسخی برای این نظرسنجی ثبت نشده است.</p>
                        @endif
                    </x-card>
                @endif
            </div>
        </div>
    </div>
@endsection
