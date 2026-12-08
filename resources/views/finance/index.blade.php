@extends('layouts.app')

@section('title', 'Keuangan Keluarga - FamilyHub')

@section('content')
    <section class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8">
        <p class="text-sm font-medium text-blue-600">
            Workspace Keluarga
        </p>

        <h1 class="mt-3 text-2xl font-bold text-navy-900 sm:text-3xl">
            Keuangan {{ $family->name }}
        </h1>

        <p class="mt-3 text-sm leading-6 text-slate-500">
            Catat pemasukan dan pengeluaran agar pengelolaan keuangan keluarga lebih terorganisasi.
        </p>

        <div class="mt-5 rounded-xl bg-blue-50 p-4 text-sm text-navy-900">
            @if ($family->finance_visibility === 'all_members')
                Semua anggota aktif dapat melihat seluruh transaksi keluarga.
            @elseif (in_array($membership->role, ['owner', 'admin'], true))
                Mode admin only: Anda dapat melihat seluruh transaksi keluarga.
            @else
                Mode admin only: Anda hanya dapat melihat transaksi yang Anda catat sendiri.
            @endif
        </div>
    </section>

        @if (session('status'))
            <div class="mt-6 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-700"
                role="status">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mt-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700"
                role="alert">
                <p class="font-semibold">Transaksi belum berhasil diproses.</p>
                <ul class="mt-2 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif



        {{-- Finance Date Range Filter --}}
        <section class="mt-8 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="mb-5">
                <h2 class="text-lg font-bold text-slate-900">
                    Filter Periode Transaksi
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    Pilih rentang tanggal untuk melihat transaksi dan ringkasan keuangan.
                </p>
            </div>

            <form method="GET"
                action="{{ route('families.finance.index', $family) }}"
                class="space-y-5">
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="date_from" class="mb-2 block text-sm font-medium text-slate-700">
                            Tanggal Mulai
                        </label>
                        <input
                            id="date_from"
                            type="date"
                            name="date_from"
                            value="{{ $dateFrom }}"
                            max="{{ $dateTo ?: '' }}"
                            class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-50">
                    </div>

                    <div>
                        <label for="date_to" class="mb-2 block text-sm font-medium text-slate-700">
                            Tanggal Akhir
                        </label>
                        <input
                            id="date_to"
                            type="date"
                            name="date_to"
                            value="{{ $dateTo }}"
                            min="{{ $dateFrom ?: '' }}"
                            class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-50">
                    </div>
                </div>

                <div class="flex flex-wrap justify-end gap-3">
                    <a href="{{ route('families.finance.index', $family) }}"
                        class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                        Reset Filter
                    </a>

                    <button type="submit"
                        class="rounded-lg bg-blue-600 px-6 py-3 text-sm font-semibold text-white transition hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
                        Terapkan Filter
                    </button>
                </div>
            </form>

            @if ($dateFrom || $dateTo)
                <div class="mt-5 rounded-xl bg-blue-50 p-4 text-sm text-navy-900">
                    Menampilkan transaksi
                    @if ($dateFrom)
                        mulai {{ \Carbon\Carbon::parse($dateFrom)->format('d M Y') }}
                    @endif

                    @if ($dateFrom && $dateTo)
                        sampai
                    @elseif (! $dateFrom && $dateTo)
                        sampai
                    @endif

                    @if ($dateTo)
                        {{ \Carbon\Carbon::parse($dateTo)->format('d M Y') }}
                    @endif
                </div>
            @endif
        </section>

        {{-- Finance Summary --}}
        <section class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">

            <article class="rounded-2xl border border-green-100 bg-white p-6 shadow-sm">
                <p class="text-sm font-medium text-slate-500">
                    Total Pemasukan
                </p>
                <p class="mt-3 text-2xl font-bold tabular-nums text-green-600">
                    Rp{{ number_format((float) $financeSummary->total_income, 0, ',', '.') }}
                </p>
                <p class="mt-2 text-xs text-slate-400">
                    Akumulasi pemasukan yang dapat Anda akses
                </p>
            </article>

            <article class="rounded-2xl border border-red-100 bg-white p-6 shadow-sm">
                <p class="text-sm font-medium text-slate-500">
                    Total Pengeluaran
                </p>
                <p class="mt-3 text-2xl font-bold tabular-nums text-red-600">
                    Rp{{ number_format((float) $financeSummary->total_expense, 0, ',', '.') }}
                </p>
                <p class="mt-2 text-xs text-slate-400">
                    Akumulasi pengeluaran yang dapat Anda akses
                </p>
            </article>

            <article class="rounded-2xl border border-blue-100 bg-white p-6 shadow-sm sm:col-span-2 lg:col-span-1">
                <p class="text-sm font-medium text-slate-500">
                    Saldo Bersih
                </p>
                <p class="mt-3 text-2xl font-bold tabular-nums text-blue-600">
                    Rp{{ number_format((float) $financeSummary->net_balance, 0, ',', '.') }}
                </p>
                <p class="mt-2 text-xs text-slate-400">
                    Pemasukan dikurangi pengeluaran
                </p>
            </article>
        </section>

        {{-- Category Summary --}}
        <section class="mt-8 grid gap-6 lg:grid-cols-2">

            {{-- Income Category Summary --}}
            <article class="rounded-2xl border border-green-100 bg-white p-6 shadow-sm">
                <div class="mb-5">
                    <div class="flex items-center gap-2">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-green-50 text-green-600">
                            <svg xmlns="http://www.w3.org/2000/svg"
                                class="h-5 w-5"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 19V5m-7 7 7-7 7 7" />
                            </svg>
                        </span>
                        <h2 class="text-lg font-bold text-slate-900">
                            Ringkasan Pemasukan
                        </h2>
                    </div>
                    <p class="mt-2 text-sm text-slate-500">
                        Total pemasukan berdasarkan kategori.
                    </p>
                </div>

                @forelse ($incomeCategorySummary as $item)
                    <div class="flex items-center justify-between gap-4 border-b border-slate-100 py-4 last:border-0">
                        <p class="text-sm font-medium text-slate-700">
                            {{ $item->category_name }}
                        </p>
                        <p class="text-sm font-bold tabular-nums text-green-600">
                            Rp{{ number_format((float) $item->total, 0, ',', '.') }}
                        </p>
                    </div>
                @empty
                    <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50 p-5 text-center">
                        <p class="text-sm text-slate-500">
                            Belum ada pemasukan pada periode ini.
                        </p>
                    </div>
                @endforelse
            </article>

            {{-- Expense Category Summary --}}
            <article class="rounded-2xl border border-red-100 bg-white p-6 shadow-sm">
                <div class="mb-5">
                    <div class="flex items-center gap-2">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-red-50 text-red-600">
                            <svg xmlns="http://www.w3.org/2000/svg"
                                class="h-5 w-5"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 5v14m7-7-7 7-7-7" />
                            </svg>
                        </span>
                        <h2 class="text-lg font-bold text-slate-900">
                            Ringkasan Pengeluaran
                        </h2>
                    </div>
                    <p class="mt-2 text-sm text-slate-500">
                        Total pengeluaran berdasarkan kategori.
                    </p>
                </div>

                @forelse ($expenseCategorySummary as $item)
                    <div class="flex items-center justify-between gap-4 border-b border-slate-100 py-4 last:border-0">
                        <p class="text-sm font-medium text-slate-700">
                            {{ $item->category_name }}
                        </p>
                        <p class="text-sm font-bold tabular-nums text-red-600">
                            Rp{{ number_format((float) $item->total, 0, ',', '.') }}
                        </p>
                    </div>
                @empty
                    <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50 p-5 text-center">
                        <p class="text-sm text-slate-500">
                            Belum ada pengeluaran pada periode ini.
                        </p>
                    </div>
                @endforelse
            </article>

        </section>

        {{-- Add Transaction --}}
        <section class="mt-8 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="mb-6">
                <h2 class="text-xl font-bold text-slate-900">
                    Tambah Transaksi
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    Masukkan informasi pemasukan atau pengeluaran keluarga.
                </p>
            </div>

            @if ($categories->isNotEmpty())
                <form method="POST"
                    action="{{ route('families.transactions.store', $family) }}"
                    class="space-y-5"
                    data-transaction-form>
                    @csrf

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="type" class="mb-2 block text-sm font-medium text-slate-700">
                                Jenis Transaksi
                            </label>
                            <select id="type" name="type" required
                                data-transaction-type
                                class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-50">
                                <option value="expense" @selected(old('type', 'expense') === 'expense')>
                                    Pengeluaran
                                </option>
                                <option value="income" @selected(old('type') === 'income')>
                                    Pemasukan
                                </option>
                            </select>
                        </div>

                        <div>
                            <label for="category_id" class="mb-2 block text-sm font-medium text-slate-700">
                                Kategori
                            </label>
                            <select id="category_id" name="category_id" required
                                data-transaction-category
                                class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-50">
                                <option value="">Pilih kategori</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}"
                                        data-type="{{ $category->type }}"
                                        @selected((string) old('category_id') === (string) $category->id)>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="amount" class="mb-2 block text-sm font-medium text-slate-700">
                                Nominal (Rp)
                            </label>
                            <input id="amount" type="number" name="amount"
                                value="{{ old('amount') }}"
                                min="0.01" step="0.01" required
                                placeholder="Contoh: 150000"
                                class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-50">
                        </div>

                        <div>
                            <label for="transaction_date" class="mb-2 block text-sm font-medium text-slate-700">
                                Tanggal Transaksi
                            </label>
                            <input id="transaction_date" type="date" name="transaction_date"
                                value="{{ old('transaction_date', now()->toDateString()) }}"
                                required
                                class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-50">
                        </div>
                    </div>

                    <div>
                        <label for="description" class="mb-2 block text-sm font-medium text-slate-700">
                            Keterangan <span class="font-normal text-slate-400">(Opsional)</span>
                        </label>
                        <textarea id="description" name="description" rows="3"
                            maxlength="1000"
                            placeholder="Contoh: Belanja kebutuhan dapur."
                            class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-50">{{ old('description') }}</textarea>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit"
                            class="rounded-lg bg-blue-600 px-6 py-3 text-sm font-semibold text-white transition hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
                            Simpan Transaksi
                        </button>
                    </div>
                </form>
            @else
                <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-6 text-center">
                    <h3 class="font-semibold text-slate-800">
                        Kategori Belum Tersedia
                    </h3>
                    <p class="mt-2 text-sm leading-6 text-slate-500">
                        Workspace ini belum memiliki kategori keuangan. Kategori Pemasukan dan Pengeluaran perlu disediakan sebelum transaksi dapat dicatat.
                    </p>
                </div>
            @endif
        </section>

        {{-- Finance Transaction History --}}
        <section class="mt-8 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            {{-- Section Header --}}
            <div class="mb-6 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                <div>
                    <h2 class="text-xl font-bold text-slate-900">
                        Riwayat Transaksi
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Daftar transaksi yang dapat Anda akses.
                    </p>
                </div>

                <span class="inline-flex w-fit items-center rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600">
                    {{ $transactions->total() }} transaksi
                </span>
            </div>

            {{-- Transaction List --}}
            @forelse ($transactions as $transaction)
                <article class="mb-4 rounded-xl border border-slate-200 border-l-4 p-4 transition hover:shadow-sm last:mb-0 sm:p-5 {{ $transaction->type === 'income' ? 'border-l-green-500' : 'border-l-red-500' }}">
                    <div class="flex flex-col gap-4">
                        {{-- Transaction Information --}}
                        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-semibold text-slate-900">
                                        {{ $transaction->category->name }}
                                    </h3>

                                    @if ($transaction->category->name !== ($transaction->type === 'income' ? 'Pemasukan' : 'Pengeluaran'))
                                        @if ($transaction->type === 'income')
                                            <span class="rounded-full bg-green-50 px-3 py-1 text-xs font-semibold text-green-700">
                                                Pemasukan
                                            </span>
                                        @else
                                            <span class="rounded-full bg-red-50 px-3 py-1 text-xs font-semibold text-red-700">
                                                Pengeluaran
                                            </span>
                                        @endif
                                    @endif
                                </div>

                                <p class="mt-2 break-words text-sm text-slate-600">
                                    {{ $transaction->description ?: 'Tidak ada keterangan.' }}
                                </p>

                                <div class="mt-3 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs leading-5 text-slate-500">
                                    <span class="inline-flex shrink-0 items-center gap-2 whitespace-nowrap">
                                        {{ $transaction->transaction_date->format('d M Y') }}
                                        <span aria-hidden="true">&middot;</span>
                                    </span>
                                    <span class="min-w-0">
                                        Dicatat oleh {{ $transaction->creator->name }}
                                    </span>
                                </div>
                            </div>

                            {{-- Transaction Amount --}}
                            <div class="shrink-0 sm:text-right">
                                <p class="text-lg font-bold tabular-nums {{ $transaction->type === 'income' ? 'text-green-600' : 'text-red-600' }}">
                                    {{ $transaction->type === 'income' ? '+' : '-' }}Rp{{ number_format((float) $transaction->amount, 0, ',', '.') }}
                                </p>
                                <p class="mt-1 text-xs text-slate-400">
                                    Nominal transaksi
                                </p>
                            </div>
                        </div>

                        {{-- Transaction Actions --}}
                        <div class="flex flex-wrap items-center gap-2 border-t border-slate-100 pt-5">
                            @can('update', $transaction)
                                <details class="w-full sm:w-auto">
                                    <summary class="inline-flex cursor-pointer list-none items-center justify-center rounded-lg border border-blue-200 px-4 py-2 text-xs font-semibold text-blue-600 transition hover:bg-blue-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
                                        Edit Transaksi
                                    </summary>

                                    <div class="mt-3 w-full rounded-xl border border-slate-200 bg-slate-50 p-4 sm:max-w-xl">
                                        <h4 class="mb-4 font-semibold text-slate-900">
                                            Edit Transaksi
                                        </h4>

                                        <form method="POST"
                                            action="{{ route('families.transactions.update', [$family, $transaction]) }}"
                                            class="space-y-4"
                                            data-transaction-form>
                                            @csrf
                                            @method('PATCH')

                                            <div>
                                                <label for="transaction-type-{{ $transaction->id }}" class="mb-1 block text-xs font-medium text-slate-700">
                                                    Jenis Transaksi
                                                </label>
                                                <select id="transaction-type-{{ $transaction->id }}" name="type" required
                                                    data-transaction-type
                                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-50">
                                                    <option value="expense" @selected($transaction->type === 'expense')>
                                                        Pengeluaran
                                                    </option>
                                                    <option value="income" @selected($transaction->type === 'income')>
                                                        Pemasukan
                                                    </option>
                                                </select>
                                            </div>

                                            <div>
                                                <label for="transaction-category-{{ $transaction->id }}" class="mb-1 block text-xs font-medium text-slate-700">
                                                    Kategori
                                                </label>
                                                <select id="transaction-category-{{ $transaction->id }}" name="category_id" required
                                                    data-transaction-category
                                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-50">
                                                    @foreach ($categories as $category)
                                                        <option value="{{ $category->id }}"
                                                            data-type="{{ $category->type }}"
                                                            @selected($transaction->category_id === $category->id)>
                                                            {{ $category->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div>
                                                <label for="transaction-amount-{{ $transaction->id }}" class="mb-1 block text-xs font-medium text-slate-700">
                                                    Nominal (Rp)
                                                </label>
                                                <input id="transaction-amount-{{ $transaction->id }}" type="number" name="amount"
                                                    value="{{ $transaction->amount }}"
                                                    min="0.01" step="0.01" required
                                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-50">
                                            </div>

                                            <div>
                                                <label for="transaction-date-{{ $transaction->id }}" class="mb-1 block text-xs font-medium text-slate-700">
                                                    Tanggal Transaksi
                                                </label>
                                                <input id="transaction-date-{{ $transaction->id }}" type="date" name="transaction_date"
                                                    value="{{ $transaction->transaction_date->format('Y-m-d') }}"
                                                    required
                                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-50">
                                            </div>

                                            <div>
                                                <label for="transaction-description-{{ $transaction->id }}" class="mb-1 block text-xs font-medium text-slate-700">
                                                    Keterangan
                                                </label>
                                                <textarea id="transaction-description-{{ $transaction->id }}" name="description" rows="2"
                                                    maxlength="1000"
                                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-50">{{ $transaction->description }}</textarea>
                                            </div>

                                            <div class="flex justify-end pt-2">
                                                <button type="submit"
                                                    class="rounded-lg bg-blue-600 px-5 py-2.5 text-xs font-semibold text-white transition hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
                                                    Simpan Perubahan
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </details>
                            @endcan

                            @can('delete', $transaction)
                                <form method="POST"
                                    action="{{ route('families.transactions.destroy', [$family, $transaction]) }}"
                                    onsubmit="return confirm('Yakin ingin menghapus transaksi ini? Tindakan ini tidak dapat dibatalkan.');">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit"
                                        class="rounded-lg border border-red-200 px-4 py-2 text-xs font-semibold text-red-600 transition hover:bg-red-50">
                                        Hapus
                                    </button>
                                </form>
                            @endcan
                        </div>
                    </div>
                </article>
            @empty
                {{-- Empty State --}}
                <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-6 py-12 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-200 text-slate-500">
                        <svg xmlns="http://www.w3.org/2000/svg"
                            width="24" height="24" viewBox="0 0 24 24"
                            fill="none" stroke="currentColor"
                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M8 6h13" />
                            <path d="M8 12h13" />
                            <path d="M8 18h13" />
                            <path d="M3 6h.01" />
                            <path d="M3 12h.01" />
                            <path d="M3 18h.01" />
                        </svg>
                    </div>

                    <h3 class="mt-4 font-semibold text-slate-800">
                        Belum Ada Transaksi
                    </h3>
                    <p class="mt-2 text-sm text-slate-500">
                        Transaksi yang berhasil dicatat akan muncul di sini.
                    </p>
                </div>
            @endforelse

            {{-- Pagination --}}
            @if ($transactions->hasPages())
                <div class="mt-6 border-t border-slate-100 pt-5">
                    {{ $transactions->links() }}
                </div>
            @endif
        </section>
@push('scripts')
    <script>
        document.querySelectorAll('[data-transaction-form]').forEach((form) => {
            const typeSelect = form.querySelector('[data-transaction-type]');
            const categorySelect = form.querySelector('[data-transaction-category]');

            function filterCategories() {
                if (!typeSelect || !categorySelect) {
                    return;
                }

                const selectedType = typeSelect.value;
                const options = Array.from(categorySelect.options);
                let selectedOptionAvailable = false;

                options.forEach((option) => {
                    if (!option.value) {
                        option.hidden = false;
                        return;
                    }

                    const matches = option.dataset.type === selectedType;
                    option.hidden = !matches;

                    if (matches && option.selected) {
                        selectedOptionAvailable = true;
                    }
                });

                if (!selectedOptionAvailable) {
                    categorySelect.value = '';
                }
            }

            if (typeSelect && categorySelect) {
                typeSelect.addEventListener('change', filterCategories);
                filterCategories();
            }
        });
    </script>
@endpush
@endsection
