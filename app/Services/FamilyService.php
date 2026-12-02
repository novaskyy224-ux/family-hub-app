<?php

namespace App\Services;

use App\Models\Family;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class FamilyService
{
    public function create(User $creator, array $data): Family
    {
        return DB::transaction(function () use ($creator, $data) {
            $family = Family::create([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'created_by' => $creator->id,
            ]);

            $family->members()->create([
                'user_id' => $creator->id,
                'role' => 'owner',
                'status' => 'active',
                'joined_at' => now(),
            ]);

            return $family->load('members');
        });
    }
}
