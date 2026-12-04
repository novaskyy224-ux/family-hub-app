<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\FinanceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreTransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_member_can_store_valid_transaction(): void
    {
        [$family, $user] = $this->createFamilyContext();

        $category = FinanceCategory::factory()->create([
            'family_id' => $family->id,
            'type' => 'expense',
        ]);

        $response = $this->actingAs($user)
            ->from('/dashboard')
            ->post(route('families.transactions.store', $family), [
                ...$this->validTransactionData($category->id),
            ]);

        $response->assertRedirect('/dashboard');
        $response->assertSessionHas('status', 'Transaksi berhasil ditambahkan.');

        $this->assertDatabaseHas('transactions', [
            'family_id' => $family->id,
            'category_id' => $category->id,
            'created_by' => $user->id,
            'type' => 'expense',
            'amount' => 50000,
        ]);
    }

    public function test_unauthenticated_user_cannot_store_transaction(): void
    {
        $family = Family::factory()->create();

        $response = $this->post(
            route('families.transactions.store', $family),
            []
        );

        $response->assertRedirect(route('login'));
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_pending_member_cannot_store_transaction(): void
    {
        [$family, $user] = $this->createFamilyContext('pending');

        $category = FinanceCategory::factory()->create([
            'family_id' => $family->id,
            'type' => 'expense',
        ]);

        $response = $this->actingAs($user)
            ->from('/dashboard')
            ->post(
                route('families.transactions.store', $family),
                $this->validTransactionData($category->id)
            );

        $response->assertForbidden();
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_non_member_cannot_store_transaction(): void
    {
        $family = Family::factory()->create();
        $outsider = User::factory()->create();

        $category = FinanceCategory::factory()->create([
            'family_id' => $family->id,
            'type' => 'expense',
        ]);

        $response = $this->actingAs($outsider)
            ->from('/dashboard')
            ->post(
                route('families.transactions.store', $family),
                $this->validTransactionData($category->id)
            );

        $response->assertForbidden();
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_category_from_another_family_is_rejected(): void
    {
        [$family, $user] = $this->createFamilyContext();

        $otherFamily = Family::factory()->create();

        $otherCategory = FinanceCategory::factory()->create([
            'family_id' => $otherFamily->id,
            'type' => 'expense',
        ]);

        $response = $this->actingAs($user)
            ->from('/dashboard')
            ->post(
                route('families.transactions.store', $family),
                $this->validTransactionData($otherCategory->id)
            );

        $response->assertRedirect('/dashboard');
        $response->assertSessionHasErrors('category_id');
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_category_type_must_match_transaction_type(): void
    {
        [$family, $user] = $this->createFamilyContext();

        $category = FinanceCategory::factory()->create([
            'family_id' => $family->id,
            'type' => 'expense',
        ]);

        $data = [
            ...$this->validTransactionData($category->id),
            'type' => 'income',
        ];

        $response = $this->actingAs($user)
            ->from('/dashboard')
            ->post(
                route('families.transactions.store', $family),
                $data
            );

        $response->assertRedirect('/dashboard');
        $response->assertSessionHasErrors('type');
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_creator_identity_cannot_be_spoofed_by_request_input(): void
    {
        [$family, $user] = $this->createFamilyContext();

        $otherUser = User::factory()->create();

        $category = FinanceCategory::factory()->create([
            'family_id' => $family->id,
            'type' => 'expense',
        ]);

        $data = [
            ...$this->validTransactionData($category->id),
            'created_by' => $otherUser->id,
        ];

        $this->actingAs($user)
            ->from('/dashboard')
            ->post(
                route('families.transactions.store', $family),
                $data
            )
            ->assertRedirect('/dashboard');

        $this->assertDatabaseHas('transactions', [
            'family_id' => $family->id,
            'category_id' => $category->id,
            'created_by' => $user->id,
        ]);

        $this->assertDatabaseMissing('transactions', [
            'family_id' => $family->id,
            'category_id' => $category->id,
            'created_by' => $otherUser->id,
        ]);
    }

    private function createFamilyContext(string $status = 'active'): array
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

    private function validTransactionData(int $categoryId): array
    {
        return [
            'category_id' => $categoryId,
            'type' => 'expense',
            'amount' => 50000,
            'description' => 'Belanja kebutuhan rumah',
            'transaction_date' => '2026-12-02',
        ];
    }
}
