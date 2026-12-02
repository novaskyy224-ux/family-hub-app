<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Buat Workspace Keluarga - FamilyHub</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">
    <main class="flex min-h-screen items-center justify-center px-4 py-12">
        <div class="w-full max-w-xl">
            <a href="{{ route('dashboard') }}"
                class="mb-8 inline-flex items-center gap-2 text-sm font-medium text-slate-500 transition hover:text-indigo-600">
                <span aria-hidden="true">&larr;</span>
                Kembali ke Dashboard
            </a>

            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                <div class="mb-8">
                    <div class="mb-5 flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-50 text-2xl"
                        aria-hidden="true">
                        🏡
                    </div>

                    <p class="mb-2 text-sm font-semibold uppercase tracking-wider text-indigo-600">
                        FamilyHub Workspace
                    </p>

                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                        Buat Workspace Keluarga
                    </h1>

                    <p class="mt-3 text-sm leading-6 text-slate-500">
                        Mulai kelola aktivitas, keuangan, dan kebutuhan rumah tangga
                        keluarga dalam satu ruang bersama.
                    </p>
                </div>

                <form action="{{ route('families.store') }}" method="POST" class="space-y-6">
                    @csrf

                    <div>
                        <label for="name" class="mb-2 block text-sm font-semibold text-slate-700">
                            Nama Keluarga
                            <span class="text-red-500">*</span>
                        </label>

                        <input
                            type="text"
                            id="name"
                            name="name"
                            value="{{ old('name') }}"
                            placeholder="Contoh: Keluarga Harmonis"
                            required
                            minlength="3"
                            maxlength="100"
                            autofocus
                            aria-describedby="name-help name-error"
                            class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 @error('name') border-red-400 @enderror"
                        >

                        <p id="name-help" class="mt-2 text-xs text-slate-500">
                            Gunakan nama yang mudah dikenali anggota keluarga.
                        </p>

                        @error('name')
                            <p id="name-error" class="mt-2 text-sm text-red-600" role="alert">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <div>
                        <label for="description" class="mb-2 block text-sm font-semibold text-slate-700">
                            Deskripsi
                            <span class="font-normal text-slate-400">(Opsional)</span>
                        </label>

                        <textarea
                            id="description"
                            name="description"
                            rows="4"
                            maxlength="1000"
                            placeholder="Ceritakan sedikit tentang workspace keluarga ini..."
                            class="w-full resize-y rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 @error('description') border-red-400 @enderror"
                        >{{ old('description') }}</textarea>

                        @error('description')
                            <p class="mt-2 text-sm text-red-600" role="alert">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <div class="rounded-xl border border-indigo-100 bg-indigo-50/70 p-4">
                        <div class="flex gap-3">
                            <span class="text-lg" aria-hidden="true">💡</span>
                            <div>
                                <p class="text-sm font-semibold text-indigo-900">
                                    Kamu akan menjadi Owner
                                </p>
                                <p class="mt-1 text-xs leading-5 text-indigo-700">
                                    Akun yang membuat workspace otomatis menjadi Owner
                                    dan memiliki hak pengelolaan keluarga.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col-reverse gap-3 pt-2 sm:flex-row sm:justify-end">
                        <a href="{{ route('dashboard') }}"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                            Batal
                        </a>

                        <button
                            type="submit"
                            class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-500/20"
                        >
                            Buat Workspace
                            <span class="ml-2" aria-hidden="true">&rarr;</span>
                        </button>
                    </div>
                </form>
            </section>

            <p class="mt-6 text-center text-xs text-slate-400">
                FamilyHub — One Family. One Space. Better Together.
            </p>
        </div>
    </main>
</body>
</html>
