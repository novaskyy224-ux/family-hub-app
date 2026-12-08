<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'FamilyHub')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">
    <a href="#main-content"
        class="sr-only rounded-md bg-white px-4 py-2 text-sm font-medium text-navy-900 focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:ring-2 focus:ring-blue-600">
        Lewati ke konten
    </a>

    <div class="flex min-h-screen flex-col">
        <div class="flex-1 lg:grid lg:grid-cols-12">
            <aside class="hidden border-r border-slate-200 bg-white lg:fixed lg:inset-y-0 lg:left-0 lg:z-10 lg:flex lg:w-1/6 lg:flex-col">
                <a href="{{ route('dashboard') }}"
                    class="flex h-16 items-center border-b border-slate-100 px-6 text-lg font-bold text-navy-900">
                    FamilyHub
                </a>

                <nav aria-label="Navigasi utama" class="space-y-1 p-4">
                    <a href="{{ route('dashboard') }}"
                        @class([
                            'block rounded-lg px-4 py-3 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600',
                            'bg-blue-50 text-blue-600' => request()->routeIs('dashboard'),
                            'text-slate-600 hover:bg-slate-50 hover:text-navy-900' => ! request()->routeIs('dashboard'),
                        ])>
                        Dashboard
                    </a>

                    @isset($family)
                        <a href="{{ route('families.finance.index', $family) }}"
                            @class([
                                'block rounded-lg px-4 py-3 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600',
                                'bg-blue-50 text-blue-600' => request()->routeIs('families.finance.*'),
                                'text-slate-600 hover:bg-slate-50 hover:text-navy-900' => ! request()->routeIs('families.finance.*'),
                            ])>
                            Keuangan
                        </a>
                    @endisset
                </nav>

                <div class="mt-auto border-t border-slate-100 p-4">
                    <p class="truncate px-3 pb-3 text-sm font-medium text-slate-700">
                        {{ auth()->user()->name }}
                    </p>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                            class="w-full rounded-lg px-3 py-2 text-left text-sm font-medium text-red-600 transition hover:bg-red-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-600">
                            Keluar
                        </button>
                    </form>
                </div>
            </aside>

            <div class="min-w-0 lg:col-start-3 lg:col-span-10">
                <header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-slate-200 bg-white px-4 sm:px-6 lg:justify-end lg:px-8">
                    <a href="{{ route('dashboard') }}"
                        class="text-lg font-bold text-navy-900 lg:hidden">
                        FamilyHub
                    </a>

                    <details class="relative lg:hidden">
                        <summary class="cursor-pointer list-none rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
                            Menu
                        </summary>
                        <nav aria-label="Navigasi utama"
                            class="absolute right-0 z-20 mt-2 w-56 rounded-xl border border-slate-200 bg-white p-2 shadow-lg">
                            <a href="{{ route('dashboard') }}"
                                class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
                                Dashboard
                            </a>
                            @isset($family)
                                <a href="{{ route('families.finance.index', $family) }}"
                                    class="block rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
                                    Keuangan
                                </a>
                            @endisset
                        </nav>
                    </details>

                    <div class="hidden items-center gap-4 lg:flex">
                        @isset($family)
                            <p class="max-w-xs truncate text-sm font-medium text-slate-600">
                                {{ $family->name }}
                            </p>
                        @endisset
                        <p class="max-w-xs truncate text-sm text-slate-500">
                            {{ auth()->user()->name }}
                        </p>
                    </div>

                    <form method="POST" action="{{ route('logout') }}" class="lg:hidden">
                        @csrf
                        <button type="submit"
                            class="rounded-lg px-3 py-2 text-sm font-medium text-red-600 hover:bg-red-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-600">
                            Keluar
                        </button>
                    </form>
                </header>

                <main id="main-content" class="mx-auto w-full max-w-6xl px-4 py-6 sm:px-6 lg:px-8">
                    @yield('content')
                </main>
            </div>
        </div>

        <footer class="w-full px-4 pb-6 pt-4 text-center text-xs text-slate-500 sm:px-6 lg:px-8">
            FamilyHub &mdash; One Family. One Space. Better Together.
        </footer>
    </div>
    @stack('scripts')
</body>
</html>
