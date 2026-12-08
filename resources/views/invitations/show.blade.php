
@extends('layouts.app')

@section('title', 'Terima Undangan - FamilyHub')

@section('content')
    <article class="mx-auto w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="mb-6 flex h-14 w-14 items-center justify-center rounded-xl bg-blue-50 text-2xl"
            aria-hidden="true">
            👨‍👩‍👧‍👦
        </div>

        <p class="text-sm font-semibold text-blue-600">
            FamilyHub Invitation
        </p>

        <h1 class="mt-2 text-2xl font-bold text-navy-900">
            Kamu mendapat undangan!
        </h1>

        <p class="mt-4 leading-7 text-slate-600">
            <strong>{{ $invitation->inviter->name }}</strong>
            mengundang kamu bergabung dengan workspace keluarga
            <strong>{{ $invitation->family->name }}</strong>.
        </p>

        <div class="mt-6 rounded-xl bg-slate-50 p-4 text-sm">
            <p class="text-slate-500">Undangan dikirim ke</p>
            <p class="mt-1 font-semibold text-slate-800">
                {{ $invitation->email }}
            </p>

            <p class="mt-3 text-slate-500">Berlaku sampai</p>
            <p class="mt-1 font-semibold text-slate-800">
                {{ $invitation->expires_at->format('d M Y, H:i') }}
            </p>
        </div>

        <form method="POST" action="{{ route('invitations.accept', $token) }}">
            @csrf

            <button type="submit"
                class="mt-7 w-full rounded-lg bg-blue-600 px-5 py-3 font-semibold text-white transition hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
                Terima Undangan
            </button>
        </form>

        <a href="{{ route('dashboard') }}"
            class="mt-4 block text-center text-sm font-medium text-slate-500 hover:text-blue-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600">
            Kembali ke Dashboard
        </a>
    </article>

@endsection
