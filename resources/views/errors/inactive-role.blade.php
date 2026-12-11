<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('auth.custom_role_inactive') }}</title>
</head>
<body style="margin:0;min-height:100vh;display:grid;place-items:center;background:#f8fafc;color:#1f2937;font-family:Tahoma,Arial,sans-serif">
    <main style="width:min(90%,32rem);box-sizing:border-box;padding:2rem;border:1px solid #e5e7eb;border-radius:1rem;background:#fff;text-align:center;box-shadow:0 10px 30px #0f172a10">
        <h1 style="margin:0 0 1rem;font-size:1.35rem">{{ __('auth.custom_role_inactive') }}</h1>
        <p style="margin:0 0 1.5rem;color:#6b7280">برای بازیابی دسترسی، لطفاً با مدیر سامانه تماس بگیرید.</p>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" style="padding:.65rem 1.25rem;border:0;border-radius:.65rem;background:#4f46e5;color:#fff;font-size:1rem;cursor:pointer">خروج از حساب</button>
        </form>
    </main>
</body>
</html>
