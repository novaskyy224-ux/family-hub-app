<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTransactionRequest;
use App\Http\Requests\UpdateTransactionRequest;
use App\Models\Family;
use App\Models\FinanceCategory;
use App\Models\Transaction;
use App\Services\TransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class TransactionController extends Controller
{
    /**
     * Store a new transaction for a family.
     */
    public function store(
        StoreTransactionRequest $request,
        Family $family,
        TransactionService $transactionService
    ): RedirectResponse {
        Gate::authorize('create', [Transaction::class, $family]);

        $validated = $request->validated();

        $category = FinanceCategory::query()
            ->where('family_id', $family->id)
            ->findOrFail($validated['category_id']);

        $transactionService->create(
            $family,
            $category,
            $request->user(),
            $validated
        );

        return back()->with(
            'status',
            'Transaksi berhasil ditambahkan.'
        );
    }

    /**
     * Update an existing family transaction.
     */
    public function update(
        UpdateTransactionRequest $request,
        Family $family,
        Transaction $transaction,
        TransactionService $transactionService
    ): RedirectResponse {
        abort_unless(
            $transaction->family_id === $family->id,
            404
        );

        Gate::authorize('update', $transaction);

        $validated = $request->validated();

        $category = FinanceCategory::query()
            ->where('family_id', $family->id)
            ->findOrFail($validated['category_id']);

        $transactionService->update(
            $transaction,
            $category,
            $validated
        );

        return redirect()
            ->route('families.finance.index', $family)
            ->with('status', 'Transaksi berhasil diperbarui.');
    }

    /**
     * Delete an existing family transaction.
     */
    public function destroy(
        Family $family,
        Transaction $transaction
    ): RedirectResponse {
        abort_unless(
            $transaction->family_id === $family->id,
            404
        );

        Gate::authorize('delete', $transaction);

        $transaction->delete();

        return redirect()
            ->route('families.finance.index', $family)
            ->with('status', 'Transaksi berhasil dihapus.');
    }
}
