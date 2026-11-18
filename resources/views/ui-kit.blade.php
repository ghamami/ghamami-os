@extends('layouts.app')

@section('title', 'نمایشگاه کامپوننت‌ها')
@section('heading', 'نمایشگاه کامپوننت‌ها')
@section('subheading', 'فقط در محیط local؛ برای بررسی ظاهر و رفتار کامپوننت‌ها')

@section('content')
    <div
        class="space-y-6"
        x-data="{
            saving: false,
            loading: true,
            failed: false,
            rows: [],
            async load() {
                this.loading = true; this.failed = false;
                await new Promise(r => setTimeout(r, 900));
                this.rows = [
                    { id: 1, name: 'سارا احمدی', phone: '09121234567', color: '#6366f1', status: 'علاقه‌مند' },
                    { id: 2, name: 'علی رضایی', phone: '09351112233', color: '#10b981', status: 'خرید کرد' },
                    { id: 3, name: 'مریم کریمی', phone: '09190001122', color: '#f59e0b', status: 'منتظر تصمیم' },
                ];
                this.loading = false;
            },
            async fakeSave() {
                this.saving = true;
                await new Promise(r => setTimeout(r, 1000));
                this.saving = false;
                this.$store.toast.success('تغییرات ذخیره شد');
            }
        }"
        x-init="load()"
        x-on:retry="load()"
    >
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-stat-card label="تماس امروز" :value="24" icon="phone" tone="indigo" hint="نسبت به دیروز +۳" />
            <x-stat-card label="تماس موفق" :value="11" icon="check-circle" tone="green" />
            <x-stat-card label="پیگیری‌های امروز" :value="7" icon="calendar" tone="amber" />
            <x-stat-card label="سررسیدگذشته" :value="2" icon="exclamation" tone="red" />
        </div>

        <x-card title="دکمه‌ها و Toast" subtitle="Loading روی دکمه با متغیر Alpine">
            <div class="flex flex-wrap gap-3">
                <x-button x-on:click="fakeSave()" loading="saving">ذخیره (loading)</x-button>
                <x-button variant="secondary">ثانویه</x-button>
                <x-button variant="success">موفق</x-button>
                <x-button variant="danger">حذف</x-button>
                <x-button variant="ghost">شبح</x-button>
                <x-button variant="secondary" x-on:click="$store.toast.error('عملیات ناموفق بود')">Toast خطا</x-button>
                <x-button variant="secondary" x-on:click="$store.toast.info('این یک اطلاعیه است')">Toast اطلاع</x-button>
                <x-button variant="secondary" x-on:click="openModal('demo')">باز کردن Modal</x-button>
                <x-button variant="secondary" x-on:click="openModal('demo-drawer')">باز کردن Drawer</x-button>
            </div>
            <div class="mt-5 flex flex-wrap gap-2">
                <x-badge color="indigo">جدید</x-badge>
                <x-badge color="green" dot>خرید کرد</x-badge>
                <x-badge color="amber">پیگیری</x-badge>
                <x-badge color="red">نامناسب</x-badge>
                <x-badge color="gray">پاسخ نداد</x-badge>
                <x-badge hex="#8b5cf6" dot>رنگ دلخواه از دیتابیس</x-badge>
            </div>
        </x-card>

        <x-card title="جدول: Loading → داده / خطا / خالی" :padding="false">
            <x-slot:actions>
                <x-button size="sm" variant="secondary" x-on:click="load()">بارگذاری دوباره</x-button>
                <x-button size="sm" variant="secondary" x-on:click="failed = true; loading = false; rows = []">شبیه‌سازی خطا</x-button>
                <x-button size="sm" variant="secondary" x-on:click="failed = false; loading = false; rows = []">شبیه‌سازی خالی</x-button>
            </x-slot:actions>

            <x-table :cols="4" loading="loading" error="failed" empty="!loading && !failed && rows.length === 0">
                <x-slot:head>
                    <th class="th">نام</th>
                    <th class="th">شماره</th>
                    <th class="th">وضعیت</th>
                    <th class="th">شناسه</th>
                </x-slot:head>

                <template x-for="row in rows" :key="row.id">
                    <tr class="transition hover:bg-gray-50/60">
                        <td class="td font-medium text-gray-800" x-text="row.name"></td>
                        <td class="td text-gray-600" dir="ltr" x-fa-text="row.phone"></td>
                        <td class="td"><x-badge x-bind:style="`background-color:${row.color}1a;color:${row.color}`"><span x-text="row.status"></span></x-badge></td>
                        <td class="td text-gray-400" x-fa-text="row.id"></td>
                    </tr>
                </template>
            </x-table>
        </x-card>

        <x-card title="ورودی با ارقام فارسی/عربی" subtitle="هر سه نوع رقم هنگام تایپ به لاتین تبدیل می‌شود (x-digits)">
            <input type="text" class="input input-ltr max-w-xs" placeholder="۰۹۱۲…" x-digits>
        </x-card>
    </div>

    @push('modals')
        <x-modal name="demo" title="نمونه Modal" max-width="md">
            <p class="text-sm leading-7 text-gray-600">روی موبایل به‌صورت Bottom Sheet و روی دسکتاپ وسط صفحه باز می‌شود. با Esc یا کلیک روی پس‌زمینه بسته می‌شود.</p>
            <x-slot:footer>
                <x-button variant="secondary" x-on:click="closeModal('demo')">انصراف</x-button>
                <x-button x-on:click="closeModal('demo')">تأیید</x-button>
            </x-slot:footer>
        </x-modal>

        <x-modal name="demo-drawer" title="نمونه Drawer" max-width="xl" :drawer="true">
            <p class="text-sm leading-7 text-gray-600">پنجره‌ی تماس در فاز ۳ از همین حالت Drawer استفاده می‌کند.</p>
        </x-modal>
    @endpush
@endsection
