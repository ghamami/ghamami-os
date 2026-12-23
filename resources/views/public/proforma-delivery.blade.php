<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>انتخاب نوع تحویل | هایپر یدک</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-50 px-4 py-10 text-gray-900">
    <main class="mx-auto max-w-lg rounded-2xl bg-white p-5 shadow-sm sm:p-8">
        <p class="text-sm font-semibold text-indigo-700">هایپر یدک</p>
        <h1 class="mt-2 text-xl font-bold">انتخاب نوع تحویل پیش‌فاکتور {{ $proforma->number }}</h1>

        @if (session('success'))
            <p class="mt-5 rounded-xl bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</p>
        @endif
        @if (session('already_selected'))
            <p class="mt-5 rounded-xl bg-amber-50 p-4 text-sm text-amber-800">{{ session('already_selected') }}</p>
        @endif
        @if ($errors->any())
            <div class="mt-5 rounded-xl bg-red-50 p-4 text-sm text-red-800" role="alert">
                <p>{{ $errors->first() }}</p>
            </div>
        @endif

        @if ($alreadySelected)
            <p class="mt-5 rounded-xl bg-gray-50 p-4 text-sm text-gray-700">
                نوع تحویل شما قبلاً ثبت شده است و امکان تغییر آن وجود ندارد.
            </p>
        @else
            <p class="mt-3 text-sm leading-6 text-gray-600">لطفاً روش تحویل موردنظر را انتخاب کنید. در صورت انتخاب ارسال سفارش، نشانی کامل را وارد کنید.</p>
            <form
                method="post"
                action="{{ route('public.proforma-delivery.store', $token) }}"
                class="mt-6 space-y-4"
                x-data="{ method: @js(old('delivery_preference', 'pickup')) }"
            >
                @csrf
                <fieldset class="space-y-3">
                    <legend class="mb-2 text-sm font-semibold text-gray-800">روش تحویل</legend>
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-gray-200 p-4 hover:border-indigo-400">
                        <input type="radio" name="delivery_preference" value="pickup" x-model="method" @checked(old('delivery_preference', 'pickup') === 'pickup') required class="mt-1 accent-indigo-600">
                        <span>
                            <span class="block font-semibold text-gray-900">تحویل حضوری</span>
                            <span class="mt-1 block text-sm text-gray-500">سفارش را حضوری تحویل می‌گیرم.</span>
                        </span>
                    </label>
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-gray-200 p-4 hover:border-indigo-400">
                        <input type="radio" name="delivery_preference" value="shipping" x-model="method" @checked(old('delivery_preference') === 'shipping') required class="mt-1 accent-indigo-600">
                        <span>
                            <span class="block font-semibold text-gray-900">ارسال سفارش</span>
                            <span class="mt-1 block text-sm text-gray-500">سفارش برای من ارسال شود.</span>
                        </span>
                    </label>
                </fieldset>

                <div x-cloak x-show="method === 'shipping'" x-transition>
                    <label for="delivery_address" class="label">نشانی کامل محل تحویل <span class="text-red-600">*</span></label>
                    <textarea
                        id="delivery_address"
                        name="delivery_address"
                        rows="4"
                        maxlength="2000"
                        x-bind:required="method === 'shipping'"
                        class="input"
                        placeholder="استان، شهر، خیابان، کوچه، پلاک و واحد"
                    >{{ old('delivery_address') }}</textarea>
                    <p class="mt-1 text-xs text-gray-500">حداکثر ۲۰۰۰ نویسه</p>
                </div>

                <button type="submit" class="w-full rounded-xl bg-indigo-600 px-5 py-3 font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                    ثبت انتخاب
                </button>
            </form>
        @endif
    </main>
</body>
</html>
