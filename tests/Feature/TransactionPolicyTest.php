<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\Transaction;
use App\Models\User;
use App\Policies\TransactionPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class TransactionPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_laravel_gate_allows_active_member_to_create_transaction(): void
    {
        [$family, $user] = $this->createFamilyContext('active');

        $this->assertTrue(
            Gate::forUser($user)->allows(
                'create',
                [Transaction::class, $family]
            )
        );
    }

    public function test_laravel_gate_denies_pending_member_to_create_transaction(): void
    {
        [$family, $user] = $this->createFamilyContext('pending');

        $this->assertFalse(
            Gate::forUser($user)->allows(
                'create',
                [Transaction::class, $family]
            )
        );
    }

    public function test_active_family_member_can_create_transaction(): void
    {
        [$family, $user] = $this->createFamilyContext('active');

        $policy = app(TransactionPolicy::class);

        $this->assertTrue($policy->create($user, $family));
    }

    public function test_pending_family_member_cannot_create_transaction(): void
    {
        [$family, $user] = $this->createFamilyContext('pending');

        $policy = app(TransactionPolicy::class);

        $this->assertFalse($policy->create($user, $family));
    }

    public function test_non_member_cannot_create_transaction(): void
    {
        $family = Family::factory()->create();
        $outsider = User::factory()->create();

        $policy = app(TransactionPolicy::class);

        $this->assertFalse($policy->create($outsider, $family));
    }

    public function test_member_of_another_family_cannot_create_transaction(): void
    {
        [$family, $user] = $this->createFamilyContext('active');

        $otherFamily = Family::factory()->create();

        $policy = app(TransactionPolicy::class);

        $this->assertFalse($policy->create($user, $otherFamily));
    }

    private function createFamilyContext(string $status): array
    {
        $family = Family::factory()->create();
        $user = User::factory()->create();

        FamilyMember::factory()->create([
            'family_id' => $family->id,
            'user_id' => $user->id,
            'role' => 'member',
            'status' => $status,
        ]);

        return [$family, $user];
    }
}
