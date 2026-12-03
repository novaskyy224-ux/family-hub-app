<?php

namespace App\Policies;

use App\Models\Family;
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

    public function delete(User $user, Family $family): bool
    {
        return $user->familyMemberships()
            ->where('family_id', $family->id)
            ->where('role', 'owner')
            ->where('status', 'active')
            ->exists();
    }
}
