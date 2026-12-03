
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terima Undangan - FamilyHub</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-50 px-6 py-10 text-slate-800">

    <main class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
        <div class="mb-6 flex h-14 w-14 items-center justify-center rounded-xl bg-indigo-50 text-2xl">
            👨‍👩‍👧‍👦
        </div>

        <p class="text-sm font-semibold text-indigo-600">
            FamilyHub Invitation
        </p>

        <h1 class="mt-2 text-2xl font-bold text-slate-900">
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
                class="mt-7 w-full rounded-xl bg-indigo-600 px-5 py-3 font-semibold text-white transition hover:bg-indigo-700">
                Terima Undangan
            </button>
        </form>

        <a href="{{ route('dashboard') }}"
            class="mt-4 block text-center text-sm font-medium text-slate-500 hover:text-indigo-600">
            Kembali ke Dashboard
        </a>
    </main>

</body>
</html>
