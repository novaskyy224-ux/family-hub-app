<?php

namespace App\Services;

use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\FinanceCategory;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransactionService
{
    /**
     * Create a transaction after validating family data integrity.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function create(
        Family $family,
        FinanceCategory $category,
        User $creator,
        array $data
    ): Transaction {
        // Ensure the category belongs to the selected family.
        if ($category->family_id !== $family->id) {
            throw ValidationException::withMessages([
                'category_id' => 'Kategori transaksi bukan milik keluarga ini.',
            ]);
        }

        // Ensure the creator is an active member of the family.
        $isActiveMember = FamilyMember::query()
            ->where('family_id', $family->id)
            ->where('user_id', $creator->id)
            ->where('status', 'active')
            ->exists();

        if (! $isActiveMember) {
            throw new AuthorizationException(
                'Hanya anggota aktif keluarga yang dapat membuat transaksi.'
            );
        }

        // Ensure the category type matches the transaction type.
        if ($category->type !== ($data['type'] ?? null)) {
            throw ValidationException::withMessages([
                'type' => 'Jenis transaksi harus sesuai dengan jenis kategori.',
            ]);
        }

        return DB::transaction(function () use (
            $family,
            $category,
            $creator,
            $data
        ): Transaction {
            return $family->transactions()->create([
                'category_id' => $category->id,
                'created_by' => $creator->id,
                'type' => $data['type'],
                'amount' => $data['amount'],
                'description' => $data['description'] ?? null,
                'transaction_date' => $data['transaction_date'],
            ]);
        });
    }

    /**
     * Update an existing transaction while preserving its ownership.
     */
    public function update(
        Transaction $transaction,
        FinanceCategory $category,
        array $data
    ): Transaction {
        if ($category->family_id !== $transaction->family_id) {
            throw ValidationException::withMessages([
                'category_id' => 'Kategori transaksi bukan milik keluarga ini.',
            ]);
        }

        if ($category->type !== ($data['type'] ?? null)) {
            throw ValidationException::withMessages([
                'type' => 'Jenis transaksi harus sesuai dengan jenis kategori.',
            ]);
        }

        return DB::transaction(function () use (
            $transaction,
            $category,
            $data
        ): Transaction {
            $transaction->update([
                'category_id' => $category->id,
                'type' => $data['type'],
                'amount' => $data['amount'],
                'description' => $data['description'] ?? null,
                'transaction_date' => $data['transaction_date'],
            ]);

            return $transaction->refresh();
        });
    }
}
