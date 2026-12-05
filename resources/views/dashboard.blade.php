<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - FamilyHub</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">

    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-6 py-4">
            <a href="{{ route('dashboard') }}"
                class="text-xl font-bold text-indigo-600">
                FamilyHub
            </a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                    class="rounded-lg bg-red-50 px-4 py-2 text-sm font-medium text-red-600 transition hover:bg-red-100">
                    Logout
                </button>
            </form>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-6 py-10">

        <section class="rounded-2xl border border-slate-200 bg-white p-8">
            <p class="text-sm font-medium text-indigo-600">
                Dashboard FamilyHub
            </p>

            <h1 class="mt-3 text-2xl font-bold text-slate-900 sm:text-3xl">
                Halo, {{ auth()->user()->name }}! 👋
            </h1>

            <p class="mt-3 text-slate-500">
                Selamat datang di ruang pengelolaan aktivitas keluargamu.
                Mari bangun keluarga yang lebih terorganisasi dan harmonis.
            </p>
        </section>

        @if (session('success'))
            <div class="mt-6 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-700"
                role="status">
                {{ session('success') }}
            </div>
        @endif

        <section class="mt-10">

            <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h2 class="text-xl font-bold text-slate-900">
                        Workspace Keluarga
                    </h2>

                    <p class="mt-1 text-sm text-slate-500">
                        Kelola dan akses ruang keluarga yang kamu ikuti.
                    </p>
                </div>

                <a href="{{ route('families.create') }}"
                    class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700">
                    + Buat Workspace
                </a>
            </div>

            @forelse ($memberships as $membership)
                <article class="mb-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition hover:shadow-md">

                    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">

                        <div class="flex gap-4">
                            <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-2xl">
                                🏡
                            </div>

                            <div>
                                <h3 class="text-lg font-bold text-slate-900">
                                    {{ $membership->family->name }}
                                </h3>

                                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">
                                    {{ $membership->family->description ?: 'Belum ada deskripsi keluarga.' }}
                                </p>
                            </div>
                        </div>

                        <span class="inline-flex w-fit items-center rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">
                            {{ ucfirst($membership->role) }}
                        </span>

                    </div>

                    <div class="mt-5 flex flex-wrap items-center gap-4 border-t border-slate-100 pt-4 text-sm text-slate-500">
                        <span>
                            👥 {{ $membership->family->members->count() }} anggota aktif
                        </span>

                        <span>
                            Status: Aktif
                        </span>
                    </div>

                    <div class="mt-5">
                        <a href="{{ route('families.finance.index', $membership->family) }}"
                            class="inline-flex items-center justify-center rounded-xl bg-indigo-50 px-5 py-3 text-sm font-semibold text-indigo-700 transition hover:bg-indigo-100">
                            Kelola Keuangan
                        </a>
                    </div>

                    {{-- Family Members --}}
                    <div class="mt-6 border-t border-gray-100 pt-5">
                    <div class="flex items-center justify-between">
                        <h4 class="text-sm font-semibold text-gray-900">
                        Anggota Keluarga
                        </h4>

                        <span class="text-xs text-gray-500">
                                {{ $membership->family->members->count() }} anggota
                        </span>
                    </div>

                    <div class="mt-4 space-y-3">
                @foreach ($membership->family->members as $member)
                    <div class="flex flex-col gap-3 rounded-xl bg-gray-50 p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                     <p class="truncate text-sm font-medium text-gray-900">
                        {{ $member->user->name }}
                        @if ($member->user_id === auth()->id())
                        <span class="text-xs text-gray-400">(Anda)</span>
                        @endif
                     </p>

                    <p class="truncate text-xs text-gray-500">
                        {{ $member->user->email }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-medium text-indigo-700">
                        {{ ucfirst($member->role) }}
                    </span>

                    @if (
                        $membership->role === 'owner'
                        && $member->role !== 'owner'
                        && $member->user_id !== auth()->id()
                    )
                        <form
                            action="{{ route('families.members.update-role', [
                                'family' => $membership->family->id,
                                'member' => $member->id,
                            ]) }}"
                            method="POST"
                            class="flex items-center gap-2"
                        >
                            @csrf
                            @method('PATCH')

                            <select
                                name="role"
                                class="rounded-lg border-gray-200 text-xs focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="member" @selected($member->role === 'member')>
                                    Member
                                </option>
                                <option value="admin" @selected($member->role === 'admin')>
                                    Admin
                                </option>
                            </select>

                            <button
                                type="submit"
                                class="rounded-lg bg-indigo-600 px-3 py-2 text-xs font-medium text-white hover:bg-indigo-700"
                            >
                                Ubah
                            </button>
                        </form>
                    @endif

                    @if (
                        $member->user_id !== auth()->id()
                        && $member->role !== 'owner'
                        && (
                            $membership->role === 'owner'
                            || ($membership->role === 'admin' && $member->role === 'member')
                        )
                    )
                        <form
                            action="{{ route('families.members.remove', [
                                'family' => $membership->family->id,
                                'member' => $member->id,
                            ]) }}"
                            method="POST"
                        >
                            @csrf
                            @method('DELETE')

                            <button
                                type="submit"
                                class="rounded-lg border border-red-200 px-3 py-2 text-xs font-medium text-red-600 hover:bg-red-50"
                            >
                                Keluarkan
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>


            @if (in_array($membership->role, ['owner', 'admin']))
             <div class="mt-6 border-t border-slate-100 pt-5">
               <h4 class="text-sm font-semibold text-slate-900">
                Undang Anggota Keluarga
             </h4>

                <p class="mt-1 text-sm text-slate-500">
                    Masukkan email anggota yang ingin bergabung dengan workspace ini.
                </p>

                <form
                    method="POST"
                    action="{{ route('families.invitations.store', $membership->family) }}"
                    class="mt-4 flex flex-col gap-3 sm:flex-row"
                >
            @csrf

                <div class="flex-1">
                    <label
                        for="invitation-email-{{ $membership->family->id }}"
                        class="sr-only"
                    >
                    Email anggota
                    </label>

                <input
                    id="invitation-email-{{ $membership->family->id }}"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    placeholder="contoh@email.com"
                    maxlength="150"
                    required
                    class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                >
                </div>

                <button
                    type="submit"
                    class="rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700"
                >
                Undang Anggota
                </button>
        </form>

            @error('email')
                <p class="mt-2 text-sm text-red-600" role="alert">
                    {{ $message }}
                </p>
            @enderror
        </div>
    </div>
@endif


                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                    <div class="text-4xl">🏡</div>

                    <h3 class="mt-4 text-lg font-bold text-slate-900">
                        Belum Ada Workspace Keluarga
                    </h3>

                    <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-slate-500">
                        Mulai dengan membuat workspace keluarga agar aktivitas,
                        keuangan, dan kebutuhan rumah tangga dapat dikelola bersama.
                    </p>

                    <a href="{{ route('families.create') }}"
                        class="mt-6 inline-flex items-center justify-center rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700">
                        Buat Workspace Pertama
                    </a>
                </div>
            @endforelse

        </section>

    </main>

    <footer class="py-8 text-center text-xs text-slate-400">
        FamilyHub — One Family. One Space. Better Together.
    </footer>

</body>
</html>
