@extends('layouts.app')

@section('title', 'Buat Workspace Keluarga - FamilyHub')

@section('content')
    <div class="mx-auto w-full max-w-xl">
            <a href="{{ route('dashboard') }}"
                class="mb-8 inline-flex items-center gap-2 text-sm font-medium text-slate-500 transition hover:text-blue-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
                <span aria-hidden="true">&larr;</span>
                Kembali ke Dashboard
            </a>

            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                <div class="mb-8">
                    <div class="mb-5 flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50 text-2xl"
                        aria-hidden="true">
                        🏡
                    </div>

                    <p class="mb-2 text-sm font-semibold uppercase tracking-wider text-blue-600">
                        FamilyHub Workspace
                    </p>

                    <h1 class="text-2xl font-bold tracking-tight text-navy-900 sm:text-3xl">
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
                            class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition placeholder:text-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-50 @error('name') border-red-400 @enderror"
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
                            class="w-full resize-y rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition placeholder:text-slate-400 focus:border-blue-600 focus:ring-2 focus:ring-blue-50 @error('description') border-red-400 @enderror"
                        >{{ old('description') }}</textarea>

                        @error('description')
                            <p class="mt-2 text-sm text-red-600" role="alert">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    <div class="rounded-xl border border-blue-100 bg-blue-50 p-4">
                        <div class="flex gap-3">
                            <span class="text-lg" aria-hidden="true">💡</span>
                            <div>
                                <p class="text-sm font-semibold text-navy-900">
                                    Kamu akan menjadi Owner
                                </p>
                                <p class="mt-1 text-xs leading-5 text-slate-600">
                                    Akun yang membuat workspace otomatis menjadi Owner
                                    dan memiliki hak pengelolaan keluarga.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col-reverse gap-3 pt-2 sm:flex-row sm:justify-end">
                        <a href="{{ route('dashboard') }}"
                            class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
                            Batal
                        </a>

                        <button
                            type="submit"
                            class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2"
                        >
                            Buat Workspace
                            <span class="ml-2" aria-hidden="true">&rarr;</span>
                        </button>
                    </div>
                </form>
            </section>

    </div>
@endsection
