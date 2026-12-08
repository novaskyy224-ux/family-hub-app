<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'FamilyHub')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-50 px-4 py-10 text-slate-800">
    <a href="#main-content"
        class="sr-only rounded-md bg-white px-4 py-2 text-sm font-medium text-navy-900 focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:ring-2 focus:ring-blue-600">
        Lewati ke konten
    </a>

    <main id="main-content" class="w-full max-w-md">
        <div class="mb-8 text-center">
            <a href="{{ route('login') }}"
                class="text-3xl font-bold text-navy-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
                FamilyHub
            </a>
            <p class="mt-2 text-sm text-slate-500">
                One Family. One Space. Better Together.
            </p>
        </div>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            @yield('content')
        </section>

        <p class="mt-6 text-center text-xs text-slate-500">
            &copy; {{ date('Y') }} FamilyHub. All rights reserved.
        </p>
    </main>
</body>
</html>
