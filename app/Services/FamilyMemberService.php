<?php

namespace App\Services;

use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class FamilyMemberService
{
    /**
     * Remove an active member from a family.
     */
    public function removeMember(
        Family $family,
        User $actor,
        FamilyMember $target
    ): FamilyMember {
        return DB::transaction(function () use ($family, $actor, $target) {
            $lockedFamily = Family::query()
                ->whereKey($family->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedTarget = FamilyMember::query()
                ->whereKey($target->id)
                ->where('family_id', $lockedFamily->id)
                ->lockForUpdate()
                ->firstOrFail();

            Gate::forUser($actor)->authorize(
                'removeMember',
                [$lockedFamily, $lockedTarget]
            );

            $lockedTarget->update([
                'status' => 'removed',
            ]);

            return $lockedTarget->refresh();
        });
    }

    /**
     * Change an active member's role.
     */
    public function changeRole(
        Family $family,
        User $actor,
        FamilyMember $target,
        string $newRole
    ): FamilyMember {
        if (! in_array($newRole, ['admin', 'member'], true)) {
            throw ValidationException::withMessages([
                'role' => 'Role hanya dapat diubah menjadi Admin atau Member.',
            ]);
        }

        return DB::transaction(function () use (
            $family,
            $actor,
            $target,
            $newRole
        ) {
            $lockedFamily = Family::query()
                ->whereKey($family->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedTarget = FamilyMember::query()
                ->whereKey($target->id)
                ->where('family_id', $lockedFamily->id)
                ->lockForUpdate()
                ->firstOrFail();

            Gate::forUser($actor)->authorize(
                'changeMemberRole',
                [$lockedFamily, $lockedTarget]
            );

            $lockedTarget->update([
                'role' => $newRole,
            ]);

            return $lockedTarget->refresh();
        });
    }
}
