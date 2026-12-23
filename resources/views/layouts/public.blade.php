<!DOCTYPE html>
<html lang="fa" dir="rtl" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111827">
    <meta name="description" content="سامانه اختصاصی مدیریت ارتباط با مشتریان هایپر یدک قمامی؛ مدیریت مشتریان، پیگیری فروش و پیش‌فاکتورها.">
    <title>@yield('title', 'سامانه مدیریت ارتباط با مشتریان') | هایپر یدک قمامی</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        html { scroll-behavior:smooth; }
        .landing-page {
            background:#f3f4f6 !important;
            color:#1f2937 !important;
            font-family:inherit;
            font-size:16px;
        }
        .landing-hero {
            background:
                radial-gradient(ellipse at 12% 20%,rgba(245,158,11,.16),transparent 36%),
                linear-gradient(125deg,#111827 0%,#1f2937 58%,#263548 100%) !important;
            color:#fff !important;
        }
        .landing-grid {
            background-image:
                linear-gradient(rgba(255,255,255,.035) 1px,transparent 1px),
                linear-gradient(90deg,rgba(255,255,255,.035) 1px,transparent 1px);
            background-size:34px 34px;
        }
        .landing-accent { color:#fbbf24 !important; }
        .landing-hero h1 { color:#fff !important; line-height:1.55; }
        .landing-hero p { color:#d1d5db !important; }
        .landing-hero .text-gray-400 { color:#cbd5e1 !important; }
        .landing-hero .text-gray-300 { color:#e5e7eb !important; }
        .landing-button {
            display:inline-flex;align-items:center;justify-content:center;gap:.55rem;
            border-radius:12px;padding:14px 24px;font-weight:800;
            font-size:15px;transition:background .2s,transform .2s;
        }
        .landing-button-primary {
            background:#d97706 !important;color:#fff !important;
            box-shadow:0 5px 16px rgba(217,119,6,.2);
        }
        .landing-button-primary:hover {
            background:#b45309 !important;transform:translateY(-2px);
        }
        .landing-button-outline {
            border:1px solid #9ca3af !important;color:#fff !important;
            background:rgba(255,255,255,.04);
        }
        .landing-button-outline:hover { background:rgba(255,255,255,.13); }
        .landing-card {
            background:#fff !important;color:#1f2937 !important;
            border:1px solid #d1d5db !important;border-radius:18px;
            box-shadow:0 5px 18px rgba(15,23,42,.045);
        }
        .landing-card h3 { color:#111827 !important; }
        .landing-card p { color:#4b5563 !important; }
        .landing-icon {
            display:grid;place-items:center;width:52px;height:52px;
            border-radius:14px;background:#ffedd5 !important;
            color:#9a3412 !important;font-size:24px;
        }
        .landing-page main section:not(.landing-hero) h2 { color:#111827 !important; }
        .landing-page main section:not(.landing-hero) p { color:#4b5563; }
        .landing-page a:focus-visible {
            outline:3px solid #f59e0b;outline-offset:3px;
        }
        .landing-page footer { background:#080f1d !important;color:#e5e7eb !important; }
        .landing-page footer h2,
        .landing-page footer h3 { color:#fff !important; }
        .landing-page footer p,
        .landing-page footer a { color:#cbd5e1; }
        .landing-page footer a:hover { color:#fbbf24; }
        @media (min-width:1024px) {
            .landing-hero .max-w-7xl { padding-top:6rem;padding-bottom:6rem; }
            .landing-hero h1 { font-size:3.25rem; }
        }
        @media (max-width:640px) {
            .landing-button { width:100%; }
            .landing-page h2 { line-height:1.6; }
        }
        @media(prefers-reduced-motion:reduce) {
            html { scroll-behavior:auto; }
            .landing-page * { transition:none !important; }
        }
    </style>
</head>
<body class="landing-page min-h-screen antialiased">
    @yield('content')
</body>
</html>
