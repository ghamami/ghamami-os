<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>انتخاب نوع تحویل | هایپر یدک</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-gray-50 px-4 py-10 text-gray-900">
    <main class="mx-auto max-w-lg rounded-2xl bg-white p-6 shadow-sm sm:p-8">
        <p class="text-sm font-semibold text-indigo-700">هایپر یدک</p>
        <h1 class="mt-2 text-xl font-bold">انتخاب نوع تحویل پیش‌فاکتور {{ $proforma->number }}</h1>

        @if (session('success'))
            <p class="mt-5 rounded-xl bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</p>
        @endif

        @if ($alreadySelected)
            <p class="mt-5 rounded-xl bg-gray-50 p-4 text-sm text-gray-700">
                نوع تحویل شما قبلاً ثبت شده است.
            </p>
        @else
            <p class="mt-3 text-sm text-gray-600">لطفاً روش تحویل موردنظر را انتخاب کنید.</p>
            <form method="post" action="{{ route('public.proforma-delivery.store', $token) }}" class="mt-6 space-y-3">
                @csrf
                <button name="delivery_preference" value="pickup" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-right font-medium hover:border-indigo-400">
                    تحویل حضوری
                </button>
                <button name="delivery_preference" value="shipping" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-right font-medium hover:border-indigo-400">
                    ارسال با پیک / باربری
                </button>
            </form>
        @endif
    </main>
</body>
</html>
