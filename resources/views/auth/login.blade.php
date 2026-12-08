@extends('layouts.auth')

@section('title', 'Masuk - FamilyHub')

@section('content')
    <h1 class="text-2xl font-semibold text-navy-900">
        Selamat datang kembali
    </h1>

    <p class="mt-2 text-sm text-slate-500">
        Masuk untuk melanjutkan aktivitas keluarga.
    </p>

    @if ($errors->any())
        <div class="mt-5 rounded-xl border border-red-200 bg-red-50 p-3">
            <p class="text-sm text-red-700">
                Email atau password tidak sesuai.
            </p>
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700">
                Email
            </label>

            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                required
                autofocus
                autocomplete="email"
                class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-100"
                placeholder="nama@email.com"
            >

            @error('email')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-700">
                Password
            </label>

            <input
                id="password"
                name="password"
                type="password"
                required
                autocomplete="current-password"
                class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-100"
                placeholder="Masukkan password"
            >

            @error('password')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input
                type="checkbox"
                name="remember"
                value="1"
                class="rounded border-slate-300 text-blue-600 focus:ring-blue-600"
            >
            Ingat saya
        </label>

        <button
            type="submit"
            class="w-full rounded-xl bg-blue-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-600 focus:ring-offset-2"
        >
            Masuk
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">
        Belum memiliki akun?
        <a href="{{ route('register') }}" class="font-semibold text-blue-600 hover:text-blue-700">
            Daftar sekarang
        </a>
    </p>
@endsection
