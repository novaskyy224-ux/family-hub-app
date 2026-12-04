<?php

namespace App\Policies;

use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\Transaction;
use App\Models\User;

class TransactionPolicy
{
    /**
     * Determine whether the user can view any models.
     *
     * Transaction listing must be scoped to a family.
     */
    public function viewAny(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can view the transaction.
     */
    public function view(User $user, Transaction $transaction): bool
    {
        $membership = $this->activeMembership(
            $user,
            $transaction->family_id
        );

        if (! $membership) {
            return false;
        }

        $family = $transaction->family;

        if ($family->finance_visibility === 'all_members') {
            return true;
        }

        if (in_array($membership->role, ['owner', 'admin'], true)) {
            return true;
        }

        return $transaction->created_by === $user->id;
    }

    /**
     * Determine whether the user can create transactions.
     */
    public function create(User $user, Family $family): bool
    {
        return $this->activeMembership($user, $family->id) !== null;
    }

    /**
     * Determine whether the user can update the transaction.
     */
    public function update(User $user, Transaction $transaction): bool
    {
        $membership = $this->activeMembership(
            $user,
            $transaction->family_id
        );

        if (! $membership) {
            return false;
        }

        return $membership->role === 'owner'
            || $transaction->created_by === $user->id;
    }

    /**
     * Determine whether the user can delete the transaction.
     */
    public function delete(User $user, Transaction $transaction): bool
    {
        $membership = $this->activeMembership(
            $user,
            $transaction->family_id
        );

        if (! $membership) {
            return false;
        }

        return $membership->role === 'owner'
            || $transaction->created_by === $user->id;
    }

    public function restore(User $user, Transaction $transaction): bool
    {
        return false;
    }

    public function forceDelete(User $user, Transaction $transaction): bool
    {
        return false;
    }

    /**
     * Retrieve the user's active membership in a family.
     */
    private function activeMembership(
        User $user,
        int $familyId
    ): ?FamilyMember {
        return FamilyMember::query()
            ->where('family_id', $familyId)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->first();
    }
}
