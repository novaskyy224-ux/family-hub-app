<?php

namespace App\Policies;

use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\User;

class FamilyPolicy
{
    public function create(User $user): bool
    {
        return true;
    }

    public function view(User $user, Family $family): bool
    {
        return $user->familyMemberships()
            ->where('family_id', $family->id)
            ->where('status', 'active')
            ->exists();
    }

    public function update(User $user, Family $family): bool
    {
        return $user->familyMemberships()
            ->where('family_id', $family->id)
            ->whereIn('role', ['owner', 'admin'])
            ->where('status', 'active')
            ->exists();
    }

    public function invite(User $user, Family $family): bool
    {
        return $user->familyMemberships()
            ->where('family_id', $family->id)
            ->whereIn('role', ['owner', 'admin'])
            ->where('status', 'active')
            ->exists();
    }

    public function removeMember(
        User $user,
        Family $family,
        FamilyMember $target
    ): bool {
        if ($target->family_id !== $family->id) {
            return false;
        }

        if ($target->status !== 'active') {
            return false;
        }

        if ($target->user_id === $user->id) {
            return false;
        }

        $membership = $user->familyMemberships()
            ->where('family_id', $family->id)
            ->where('status', 'active')
            ->first();

        if (! $membership) {
            return false;
        }

        if ($target->role === 'owner') {
            return false;
        }

        return match ($membership->role) {
            'owner' => in_array($target->role, ['admin', 'member'], true),
            'admin' => $target->role === 'member',
            default => false,
        };
    }

    public function changeMemberRole(
        User $user,
        Family $family,
        FamilyMember $target
    ): bool {
        if ($target->family_id !== $family->id) {
            return false;
        }

        if ($target->status !== 'active') {
            return false;
        }

        if ($target->user_id === $user->id) {
            return false;
        }

        if ($target->role === 'owner') {
            return false;
        }

        return $user->familyMemberships()
            ->where('family_id', $family->id)
            ->where('role', 'owner')
            ->where('status', 'active')
            ->exists();
    }

    public function delete(User $user, Family $family): bool
    {
        return $user->familyMemberships()
            ->where('family_id', $family->id)
            ->where('role', 'owner')
            ->where('status', 'active')
            ->exists();
    }
}
