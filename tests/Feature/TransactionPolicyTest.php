<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\FinanceCategory;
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

        $this->assertTrue(
            app(TransactionPolicy::class)->create($user, $family)
        );
    }

    public function test_pending_family_member_cannot_create_transaction(): void
    {
        [$family, $user] = $this->createFamilyContext('pending');

        $this->assertFalse(
            app(TransactionPolicy::class)->create($user, $family)
        );
    }

    public function test_non_member_cannot_create_transaction(): void
    {
        $family = Family::factory()->create();
        $outsider = User::factory()->create();

        $this->assertFalse(
            app(TransactionPolicy::class)->create($outsider, $family)
        );
    }

    public function test_member_of_another_family_cannot_create_transaction(): void
    {
        [$family, $user] = $this->createFamilyContext('active');

        $otherFamily = Family::factory()->create();

        $this->assertFalse(
            app(TransactionPolicy::class)->create($user, $otherFamily)
        );
    }

    public function test_member_can_view_own_transaction_with_admin_only_visibility(): void
    {
        $context = $this->createTransactionContext();

        $this->assertTrue(
            app(TransactionPolicy::class)->view(
                $context['member'],
                $context['transaction']
            )
        );
    }

    public function test_member_cannot_view_another_members_transaction_with_admin_only_visibility(): void
    {
        $context = $this->createTransactionContext();

        $otherMember = $this->addMember(
            $context['family'],
            'member'
        );

        $this->assertFalse(
            app(TransactionPolicy::class)->view(
                $otherMember,
                $context['transaction']
            )
        );
    }

    public function test_member_can_view_another_members_transaction_with_all_members_visibility(): void
    {
        $context = $this->createTransactionContext('all_members');

        $otherMember = $this->addMember(
            $context['family'],
            'member'
        );

        $this->assertTrue(
            app(TransactionPolicy::class)->view(
                $otherMember,
                $context['transaction']
            )
        );
    }

    public function test_admin_can_view_all_family_transactions_with_admin_only_visibility(): void
    {
        $context = $this->createTransactionContext();

        $admin = $this->addMember(
            $context['family'],
            'admin'
        );

        $this->assertTrue(
            app(TransactionPolicy::class)->view(
                $admin,
                $context['transaction']
            )
        );
    }

    public function test_member_cannot_update_another_members_transaction(): void
    {
        $context = $this->createTransactionContext();

        $otherMember = $this->addMember(
            $context['family'],
            'member'
        );

        $this->assertFalse(
            app(TransactionPolicy::class)->update(
                $otherMember,
                $context['transaction']
            )
        );
    }

    public function test_member_cannot_delete_another_members_transaction(): void
    {
        $context = $this->createTransactionContext();

        $otherMember = $this->addMember(
            $context['family'],
            'member'
        );

        $this->assertFalse(
            app(TransactionPolicy::class)->delete(
                $otherMember,
                $context['transaction']
            )
        );
    }

    public function test_owner_can_update_another_members_transaction(): void
    {
        $context = $this->createTransactionContext();

        $this->assertTrue(
            app(TransactionPolicy::class)->update(
                $context['owner'],
                $context['transaction']
            )
        );
    }

    public function test_owner_can_delete_another_members_transaction(): void
    {
        $context = $this->createTransactionContext();

        $this->assertTrue(
            app(TransactionPolicy::class)->delete(
                $context['owner'],
                $context['transaction']
            )
        );
    }

    public function test_member_can_update_and_delete_own_transaction(): void
    {
        $context = $this->createTransactionContext();

        $policy = app(TransactionPolicy::class);

        $this->assertTrue(
            $policy->update(
                $context['member'],
                $context['transaction']
            )
        );

        $this->assertTrue(
            $policy->delete(
                $context['member'],
                $context['transaction']
            )
        );
    }

    public function test_inactive_member_cannot_access_family_transaction(): void
    {
        $context = $this->createTransactionContext();

        FamilyMember::query()
            ->where('family_id', $context['family']->id)
            ->where('user_id', $context['member']->id)
            ->update(['status' => 'removed']);

        $policy = app(TransactionPolicy::class);

        $this->assertFalse(
            $policy->view(
                $context['member'],
                $context['transaction']
            )
        );

        $this->assertFalse(
            $policy->update(
                $context['member'],
                $context['transaction']
            )
        );

        $this->assertFalse(
            $policy->delete(
                $context['member'],
                $context['transaction']
            )
        );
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

    private function createTransactionContext(
        string $visibility = 'admin_only'
    ): array {
        $family = Family::factory()->create([
            'finance_visibility' => $visibility,
        ]);

        $owner = $this->addMember($family, 'owner');
        $member = $this->addMember($family, 'member');

        $category = FinanceCategory::factory()->create([
            'family_id' => $family->id,
            'type' => 'expense',
        ]);

        $transaction = Transaction::factory()->create([
            'family_id' => $family->id,
            'category_id' => $category->id,
            'created_by' => $member->id,
            'type' => 'expense',
        ]);

        return compact(
            'family',
            'owner',
            'member',
            'transaction'
        );
    }

    private function addMember(
        Family $family,
        string $role
    ): User {
        $user = User::factory()->create();

        FamilyMember::factory()->create([
            'family_id' => $family->id,
            'user_id' => $user->id,
            'role' => $role,
            'status' => 'active',
        ]);

        return $user;
    }
}
