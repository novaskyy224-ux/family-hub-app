<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\FinanceCategory;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManageTransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_update_own_transaction(): void
    {
        $context = $this->createTransactionContext();

        $newCategory = $this->createCategory(
            $context['family'],
            'income'
        );

        $response = $this->actingAs($context['creator'])
            ->patch(
                route('families.transactions.update', [
                    $context['family'],
                    $context['transaction'],
                ]),
                $this->validData($newCategory, 'income')
            );

        $response->assertRedirect(
            route('families.finance.index', $context['family'])
        );

        $response->assertSessionHas(
            'status',
            'Transaksi berhasil diperbarui.'
        );

        $this->assertDatabaseHas('transactions', [
            'id' => $context['transaction']->id,
            'category_id' => $newCategory->id,
            'created_by' => $context['creator']->id,
            'type' => 'income',
            'amount' => 100000,
        ]);
    }

    public function test_owner_can_update_another_members_transaction(): void
    {
        $context = $this->createTransactionContext();

        $newCategory = $this->createCategory(
            $context['family'],
            'expense'
        );

        $response = $this->actingAs($context['owner'])
            ->patch(
                route('families.transactions.update', [
                    $context['family'],
                    $context['transaction'],
                ]),
                $this->validData($newCategory, 'expense')
            );

        $response->assertRedirect(
            route('families.finance.index', $context['family'])
        );

        $this->assertDatabaseHas('transactions', [
            'id' => $context['transaction']->id,
            'category_id' => $newCategory->id,
            'created_by' => $context['creator']->id,
            'amount' => 100000,
        ]);
    }

    public function test_member_cannot_update_another_members_transaction(): void
    {
        $context = $this->createTransactionContext();

        $otherMember = $this->addMember(
            $context['family'],
            'member'
        );

        $newCategory = $this->createCategory(
            $context['family'],
            'expense'
        );

        $response = $this->actingAs($otherMember)
            ->patch(
                route('families.transactions.update', [
                    $context['family'],
                    $context['transaction'],
                ]),
                $this->validData($newCategory, 'expense')
            );

        $response->assertForbidden();

        $this->assertDatabaseHas('transactions', [
            'id' => $context['transaction']->id,
            'amount' => 50000,
            'created_by' => $context['creator']->id,
        ]);
    }

    public function test_admin_cannot_update_another_members_transaction(): void
    {
        $context = $this->createTransactionContext();

        $admin = $this->addMember(
            $context['family'],
            'admin'
        );

        $newCategory = $this->createCategory(
            $context['family'],
            'expense'
        );

        $response = $this->actingAs($admin)
            ->patch(
                route('families.transactions.update', [
                    $context['family'],
                    $context['transaction'],
                ]),
                $this->validData($newCategory, 'expense')
            );

        $response->assertForbidden();

        $this->assertDatabaseHas('transactions', [
            'id' => $context['transaction']->id,
            'amount' => 50000,
        ]);
    }

    public function test_update_cannot_change_transaction_creator(): void
    {
        $context = $this->createTransactionContext();

        $newCategory = $this->createCategory(
            $context['family'],
            'expense'
        );

        $otherUser = User::factory()->create();

        $data = [
            ...$this->validData($newCategory, 'expense'),
            'created_by' => $otherUser->id,
            'family_id' => Family::factory()->create()->id,
        ];

        $this->actingAs($context['creator'])
            ->patch(
                route('families.transactions.update', [
                    $context['family'],
                    $context['transaction'],
                ]),
                $data
            )
            ->assertRedirect(
                route('families.finance.index', $context['family'])
            );

        $this->assertDatabaseHas('transactions', [
            'id' => $context['transaction']->id,
            'family_id' => $context['family']->id,
            'created_by' => $context['creator']->id,
        ]);
    }

    public function test_category_from_another_family_cannot_be_used_for_update(): void
    {
        $context = $this->createTransactionContext();

        $otherFamily = Family::factory()->create();

        $otherCategory = $this->createCategory(
            $otherFamily,
            'expense'
        );

        $response = $this->actingAs($context['creator'])
            ->patch(
                route('families.transactions.update', [
                    $context['family'],
                    $context['transaction'],
                ]),
                $this->validData($otherCategory, 'expense')
            );

        $response->assertSessionHasErrors('category_id');

        $this->assertDatabaseHas('transactions', [
            'id' => $context['transaction']->id,
            'category_id' => $context['category']->id,
        ]);
    }

    public function test_category_type_must_match_updated_transaction_type(): void
    {
        $context = $this->createTransactionContext();

        $response = $this->actingAs($context['creator'])
            ->patch(
                route('families.transactions.update', [
                    $context['family'],
                    $context['transaction'],
                ]),
                $this->validData($context['category'], 'income')
            );

        $response->assertSessionHasErrors('type');

        $this->assertDatabaseHas('transactions', [
            'id' => $context['transaction']->id,
            'type' => 'expense',
        ]);
    }

    public function test_transaction_from_another_family_cannot_be_updated(): void
    {
        $context = $this->createTransactionContext();

        $otherFamily = Family::factory()->create();

        $response = $this->actingAs($context['creator'])
            ->patch(
                route('families.transactions.update', [
                    $otherFamily,
                    $context['transaction'],
                ]),
                $this->validData($context['category'], 'expense')
            );

        $response->assertSessionHasErrors('category_id');

        $this->assertDatabaseHas('transactions', [
            'id' => $context['transaction']->id,
            'family_id' => $context['family']->id,
            'created_by' => $context['creator']->id,
            'amount' => 50000,
        ]);
    }

    public function test_member_can_delete_own_transaction(): void
    {
        $context = $this->createTransactionContext();

        $response = $this->actingAs($context['creator'])
            ->delete(
                route('families.transactions.destroy', [
                    $context['family'],
                    $context['transaction'],
                ])
            );

        $response->assertRedirect(
            route('families.finance.index', $context['family'])
        );

        $response->assertSessionHas(
            'status',
            'Transaksi berhasil dihapus.'
        );

        $this->assertDatabaseMissing('transactions', [
            'id' => $context['transaction']->id,
        ]);
    }

    public function test_owner_can_delete_another_members_transaction(): void
    {
        $context = $this->createTransactionContext();

        $response = $this->actingAs($context['owner'])
            ->delete(
                route('families.transactions.destroy', [
                    $context['family'],
                    $context['transaction'],
                ])
            );

        $response->assertRedirect(
            route('families.finance.index', $context['family'])
        );

        $this->assertDatabaseMissing('transactions', [
            'id' => $context['transaction']->id,
        ]);
    }

    public function test_member_cannot_delete_another_members_transaction(): void
    {
        $context = $this->createTransactionContext();

        $otherMember = $this->addMember(
            $context['family'],
            'member'
        );

        $response = $this->actingAs($otherMember)
            ->delete(
                route('families.transactions.destroy', [
                    $context['family'],
                    $context['transaction'],
                ])
            );

        $response->assertForbidden();

        $this->assertDatabaseHas('transactions', [
            'id' => $context['transaction']->id,
        ]);
    }

    public function test_admin_cannot_delete_another_members_transaction(): void
    {
        $context = $this->createTransactionContext();

        $admin = $this->addMember(
            $context['family'],
            'admin'
        );

        $response = $this->actingAs($admin)
            ->delete(
                route('families.transactions.destroy', [
                    $context['family'],
                    $context['transaction'],
                ])
            );

        $response->assertForbidden();

        $this->assertDatabaseHas('transactions', [
            'id' => $context['transaction']->id,
        ]);
    }

    public function test_transaction_from_another_family_cannot_be_deleted(): void
    {
        $context = $this->createTransactionContext();

        $otherFamily = Family::factory()->create();

        $response = $this->actingAs($context['creator'])
            ->delete(
                route('families.transactions.destroy', [
                    $otherFamily,
                    $context['transaction'],
                ])
            );

        $response->assertNotFound();

        $this->assertDatabaseHas('transactions', [
            'id' => $context['transaction']->id,
        ]);
    }

    private function createTransactionContext(): array
    {
        $family = Family::factory()->create();

        $owner = $this->addMember($family, 'owner');
        $creator = $this->addMember($family, 'member');

        $category = $this->createCategory(
            $family,
            'expense'
        );

        $transaction = Transaction::factory()->create([
            'family_id' => $family->id,
            'category_id' => $category->id,
            'created_by' => $creator->id,
            'type' => 'expense',
            'amount' => 50000,
            'description' => 'Transaksi pengujian',
            'transaction_date' => '2026-12-02',
        ]);

        return compact(
            'family',
            'owner',
            'creator',
            'category',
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

    private function createCategory(
        Family $family,
        string $type
    ): FinanceCategory {
        return FinanceCategory::factory()->create([
            'family_id' => $family->id,
            'type' => $type,
        ]);
    }

    private function validData(
        FinanceCategory $category,
        string $type
    ): array {
        return [
            'category_id' => $category->id,
            'type' => $type,
            'amount' => 100000,
            'description' => 'Transaksi diperbarui',
            'transaction_date' => '2026-12-05',
        ];
    }
}
