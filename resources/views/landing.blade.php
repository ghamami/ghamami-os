@extends('layouts.public')

@section('title', 'سامانه اختصاصی CRM')

@section('content')
<div class="min-h-screen flex flex-col">
    <header class="relative z-10 border-b border-white/10 bg-gray-900 text-white">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-5 py-4">
            <a href="{{ route('landing') }}" class="flex items-center gap-3">
                <span class="grid h-12 w-12 place-items-center rounded-xl bg-amber-600 text-2xl font-black">هـ</span>
                <span>
                    <strong class="block text-lg">هایپر یدک قمامی</strong>
                    <small class="text-gray-400">سامانه مدیریت ارتباط با مشتریان</small>
                </span>
            </a>
            <a href="{{ route('login') }}" class="landing-button landing-button-primary text-sm">
                ورود به سامانه
            </a>
        </div>
    </header>

    <main class="flex-1">
        <section class="landing-hero landing-grid relative overflow-hidden text-white">
            <div class="mx-auto grid max-w-7xl items-center gap-12 px-5 py-20 lg:grid-cols-2 lg:py-28">
                <div class="relative z-10">
                    <div class="mb-6 inline-flex items-center gap-2 rounded-full border border-amber-500/30 bg-amber-500/10 px-4 py-2 text-sm text-amber-300">
                        <span class="h-2 w-2 rounded-full bg-amber-400"></span>
                        سامانه اختصاصی هایپر یدک قمامی
                    </div>
                    <h1 class="max-w-2xl text-4xl font-black leading-[1.5] sm:text-5xl">
                        مدیریت هوشمند مشتریان،
                        <span class="landing-accent">یک قدم جلوتر از فروش</span>
                    </h1>
                    <p class="mt-6 max-w-xl text-lg leading-9 text-gray-300">
                        یک سامانه یکپارچه برای مدیریت ارتباط با مشتریان، پیگیری فرآیند فروش،
                        ثبت پیش‌فاکتور و سامان‌دهی فعالیت‌های روزانه مجموعه.
                    </p>
                    <div class="mt-9 flex flex-wrap gap-3">
                        <a href="{{ route('login') }}" class="landing-button landing-button-primary">
                            <span>ورود کارکنان</span>
                            <span aria-hidden="true">←</span>
                        </a>
                        <a href="{{ route('login') }}" class="landing-button landing-button-outline">
                            <span>ورود مدیر</span>
                        </a>
                    </div>
                    <p class="mt-5 text-sm text-gray-400">
                        دسترسی به امکانات سامانه بر اساس حساب کاربری و سطح دسترسی تعریف‌شده انجام می‌شود.
                    </p>
                </div>

                <div class="relative mx-auto w-full max-w-lg">
                    <div class="absolute -inset-5 rounded-3xl bg-amber-500/10 blur-2xl"></div>
                    <div class="relative rounded-3xl border border-white/15 bg-gray-800/90 p-5 shadow-2xl sm:p-7">
                        <div class="flex items-center justify-between border-b border-white/10 pb-5">
                            <div>
                                <span class="text-xs text-gray-400">HYPER YADAK GHAMAMI</span>
                                <h2 class="mt-1 text-xl font-bold">مرکز مدیریت ارتباط با مشتری</h2>
                            </div>
                            <span class="rounded-xl bg-amber-500/15 p-3 text-2xl">⚙</span>
                        </div>
                        <div class="mt-6 grid grid-cols-2 gap-3">
                            <div class="rounded-2xl bg-gray-700/70 p-4">
                                <span class="text-2xl">♙</span>
                                <p class="mt-3 font-bold">مدیریت مشتریان</p>
                                <p class="mt-1 text-xs text-gray-400">اطلاعات و سوابق ارتباط</p>
                            </div>
                            <div class="rounded-2xl bg-gray-700/70 p-4">
                                <span class="text-2xl">▤</span>
                                <p class="mt-3 font-bold">پیش‌فاکتورها</p>
                                <p class="mt-1 text-xs text-gray-400">ثبت و پیگیری سفارش‌ها</p>
                            </div>
                            <div class="rounded-2xl bg-gray-700/70 p-4">
                                <span class="text-2xl">◷</span>
                                <p class="mt-3 font-bold">پیگیری فروش</p>
                                <p class="mt-1 text-xs text-gray-400">تماس‌ها و یادآوری‌ها</p>
                            </div>
                            <div class="rounded-2xl bg-gray-700/70 p-4">
                                <span class="text-2xl">▥</span>
                                <p class="mt-3 font-bold">گزارش‌ها</p>
                                <p class="mt-1 text-xs text-gray-400">نمای کلی فعالیت‌ها</p>
                            </div>
                        </div>
                        <div class="mt-5 flex items-center gap-3 rounded-xl border border-amber-500/20 bg-amber-500/10 p-4">
                            <span class="text-2xl text-amber-400">✓</span>
                            <p class="text-sm leading-7 text-gray-200">
                                فرآیندهای ارتباط با مشتری در یک محیط یکپارچه و قابل پیگیری
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="mx-auto max-w-7xl px-5 py-20">
            <div class="mx-auto max-w-2xl text-center">
                <span class="text-sm font-bold text-amber-700">امکانات سامانه</span>
                <h2 class="mt-3 text-3xl font-black text-gray-900">مدیریت منظم‌تر، پیگیری دقیق‌تر</h2>
                <p class="mt-4 leading-8 text-gray-600">
                    ابزارهای موردنیاز برای سامان‌دهی ارتباط با مشتریان و فرآیندهای داخلی مجموعه.
                </p>
            </div>
            <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <article class="landing-card p-6">
                    <div class="landing-icon">♙</div>
                    <h3 class="mt-5 text-lg font-bold">مدیریت مشتریان</h3>
                    <p class="mt-3 text-sm leading-8 text-gray-600">دسترسی سازمان‌یافته به اطلاعات، سوابق و وضعیت ارتباط با مشتریان.</p>
                </article>
                <article class="landing-card p-6">
                    <div class="landing-icon">◷</div>
                    <h3 class="mt-5 text-lg font-bold">پیگیری و یادآوری</h3>
                    <p class="mt-3 text-sm leading-8 text-gray-600">ثبت تماس‌ها، برنامه‌ریزی پیگیری‌ها و مشاهده فعالیت‌های انجام‌شده.</p>
                </article>
                <article class="landing-card p-6">
                    <div class="landing-icon">▤</div>
                    <h3 class="mt-5 text-lg font-bold">مدیریت پیش‌فاکتور</h3>
                    <p class="mt-3 text-sm leading-8 text-gray-600">ثبت، مشاهده و پیگیری وضعیت پیش‌فاکتورهای مجموعه.</p>
                </article>
                <article class="landing-card p-6">
                    <div class="landing-icon">✉</div>
                    <h3 class="mt-5 text-lg font-bold">ارتباط پیامکی</h3>
                    <p class="mt-3 text-sm leading-8 text-gray-600">ارسال پیام‌های مرتبط با فرآیندهای مشتری و ثبت سوابق پیام‌ها.</p>
                </article>
                <article class="landing-card p-6">
                    <div class="landing-icon">▥</div>
                    <h3 class="mt-5 text-lg font-bold">گزارش و نظارت</h3>
                    <p class="mt-3 text-sm leading-8 text-gray-600">امکان مشاهده گزارش‌ها و فعالیت‌ها متناسب با سطح دسترسی کاربران.</p>
                </article>
                <article class="landing-card p-6">
                    <div class="landing-icon">⚙</div>
                    <h3 class="mt-5 text-lg font-bold">سامانه یکپارچه</h3>
                    <p class="mt-3 text-sm leading-8 text-gray-600">سامان‌دهی فرآیندهای داخلی در یک بستر اختصاصی برای مجموعه.</p>
                </article>
            </div>
        </section>

        <section class="border-y border-gray-200 bg-white">
            <div class="mx-auto grid max-w-7xl gap-10 px-5 py-16 md:grid-cols-2 md:items-center">
                <div>
                    <span class="text-sm font-bold text-amber-700">دسترسی سازمانی</span>
                    <h2 class="mt-3 text-3xl font-black leading-relaxed text-gray-900">هر کاربر، دسترسی متناسب با مسئولیت خود</h2>
                    <p class="mt-4 leading-9 text-gray-600">
                        سامانه با حساب کاربری اختصاصی کار می‌کند. امکانات و صفحات در دسترس هر شخص،
                        بر اساس نقش و مجوزهای تعریف‌شده برای او تعیین می‌شوند.
                    </p>
                </div>
                <div class="rounded-2xl bg-gray-900 p-7 text-white">
                    <div class="flex items-center gap-4 border-b border-white/10 pb-5">
                        <span class="grid h-12 w-12 place-items-center rounded-xl bg-amber-600 text-2xl">♙</span>
                        <div>
                            <h3 class="font-bold">ورود امن به سامانه</h3>
                            <p class="mt-1 text-sm text-gray-400">حساب کاربری اختصاصی</p>
                        </div>
                    </div>
                    <a href="{{ route('login') }}" class="landing-button landing-button-primary mt-6 w-full">
                        ورود به پنل کاربران
                    </a>
                </div>
            </div>
        </section>
    </main>

    <footer class="bg-gray-950 text-gray-300">
        <div class="mx-auto grid max-w-7xl gap-10 px-5 py-12 md:grid-cols-3">
            <div>
                <h2 class="text-lg font-black text-white">هایپر یدک قمامی</h2>
                <p class="mt-4 text-sm leading-8 text-gray-400">
                    سامانه اختصاصی مدیریت ارتباط با مشتریان و پیگیری فرآیندهای مجموعه.
                </p>
            </div>
            <div>
                <h3 class="font-bold text-white">دسترسی سریع</h3>
                <div class="mt-4 flex flex-col items-start gap-3 text-sm">
                    <a class="hover:text-amber-400" href="{{ route('landing') }}">صفحه اصلی</a>
                    <a class="hover:text-amber-400" href="{{ route('login') }}">ورود به سامانه</a>
                </div>
            </div>
            <div>
                <h3 class="font-bold text-white">نماد اعتماد الکترونیکی</h3>
                <p class="mt-3 text-sm leading-7 text-gray-400">مشاهده اطلاعات نماد از مرجع رسمی اینماد</p>
                <div class="mt-4 inline-flex min-h-24 min-w-24 items-center justify-center rounded-xl bg-white p-3">
                    <a referrerpolicy='origin' target='_blank' href='https://trustseal.enamad.ir/?id=9348009&Code=E1vaW5UZ1hzDOG7zgbi6vNT07Ww72yPk'><img referrerpolicy='origin' src='https://trustseal.enamad.ir/logo.aspx?id=9348009&Code=E1vaW5UZ1hzDOG7zgbi6vNT07Ww72yPk' alt='' style='cursor:pointer' code='E1vaW5UZ1hzDOG7zgbi6vNT07Ww72yPk'></a>
                </div>
            </div>
        </div>
        <div class="border-t border-white/10 px-5 py-5 text-center text-xs text-gray-500">
            © {{ date('Y') }} هایپر یدک قمامی · تمامی حقوق محفوظ است.
        </div>
    </footer>
</div>
@endsection
