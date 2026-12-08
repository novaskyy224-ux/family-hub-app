@extends('layouts.app')

@section('title', 'Dashboard - FamilyHub')

@section('content')
    <section class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8">
        <p class="text-sm font-medium text-blue-600">
            Dashboard FamilyHub
        </p>

        <h1 class="mt-3 text-2xl font-bold text-navy-900 sm:text-3xl">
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

    <section class="mt-8">
            <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h2 class="text-xl font-bold text-navy-900">
                        Workspace Keluarga
                    </h2>

                    <p class="mt-1 text-sm text-slate-500">
                        Kelola dan akses ruang keluarga yang kamu ikuti.
                    </p>
                </div>

                <a href="{{ route('families.create') }}"
                    class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
                    + Buat Workspace
                </a>
            </div>

            @forelse ($memberships as $membership)
                <article class="mb-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition hover:shadow-md">

                    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">

                        <div class="flex gap-4">
                            <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-2xl">
                                🏡
                            </div>

                            <div>
                                <h3 class="text-lg font-bold text-navy-900">
                                    {{ $membership->family->name }}
                                </h3>

                                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">
                                    {{ $membership->family->description ?: 'Belum ada deskripsi keluarga.' }}
                                </p>
                            </div>
                        </div>

                        <span class="inline-flex w-fit items-center rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-600">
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
                            class="inline-flex items-center justify-center rounded-lg bg-blue-50 px-5 py-3 text-sm font-semibold text-blue-600 transition hover:bg-blue-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
                            Kelola Keuangan
                        </a>
                    </div>

                    {{-- Family Members --}}
                    <div class="mt-6 border-t border-slate-100 pt-5">
                    <div class="flex items-center justify-between">
                        <h4 class="text-sm font-semibold text-slate-900">
                        Anggota Keluarga
                        </h4>

                        <span class="text-xs text-slate-500">
                                {{ $membership->family->members->count() }} anggota
                        </span>
                    </div>

                    <div class="mt-4 space-y-3">
                @foreach ($membership->family->members as $member)
                    <div class="flex flex-col gap-3 rounded-xl bg-slate-50 p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                     <p class="truncate text-sm font-medium text-slate-900">
                        {{ $member->user->name }}
                        @if ($member->user_id === auth()->id())
                        <span class="text-xs text-slate-500">(Anda)</span>
                        @endif
                     </p>

                    <p class="truncate text-xs text-slate-500">
                        {{ $member->user->email }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-medium text-blue-600">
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
                                class="rounded-lg border-slate-300 text-xs focus:border-blue-600 focus:ring-blue-600"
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
                                class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-medium text-white transition hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2"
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
                                class="rounded-lg border border-red-200 px-3 py-2 text-xs font-medium text-red-600 transition hover:bg-red-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-600 focus-visible:ring-offset-2"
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
                    class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-blue-600 focus:ring-2 focus:ring-blue-50"
                >
                </div>

                <button
                    type="submit"
                    class="rounded-lg bg-blue-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2"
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
                        class="mt-6 inline-flex items-center justify-center rounded-lg bg-blue-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
                        Buat Workspace Pertama
                    </a>
                </div>
            @endforelse

    </section>
@endsection
