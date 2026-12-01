<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - FamilyHub</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50">

    <header class="bg-white border-b border-slate-200">
        <div class="max-w-6xl mx-auto px-6 py-4 flex items-center justify-between">
            <h1 class="text-xl font-bold text-indigo-600">FamilyHub</h1>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                    class="rounded-lg bg-red-50 px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-100">
                    Logout
                </button>
            </form>
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-6 py-12">
        <div class="bg-white rounded-2xl border border-slate-200 p-8">
            <p class="text-sm text-indigo-600 font-medium">
                Dashboard FamilyHub
            </p>

            <h2 class="mt-3 text-3xl font-bold text-slate-900">
                Halo, {{ auth()->user()->name }}!
            </h2>

            <p class="mt-3 text-slate-500">
                Selamat datang di ruang pengelolaan aktivitas keluargamu.
            </p>
        </div>
    </main>

</body>
</html>
