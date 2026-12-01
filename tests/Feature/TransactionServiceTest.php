<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\FinanceCategory;
use App\Models\Transaction;
use App\Models\User;
use App\Services\TransactionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TransactionServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_family_member_can_create_transaction(): void
    {
        [$family, $creator, $category] = $this->createFamilyContext();

        $transaction = app(TransactionService::class)->create(
            $family,
            $category,
            $creator,
            $this->validTransactionData()
        );

        $this->assertInstanceOf(Transaction::class, $transaction);

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'family_id' => $family->id,
            'category_id' => $category->id,
            'created_by' => $creator->id,
            'type' => 'expense',
        ]);
    }

    public function test_creator_identity_cannot_be_overridden_by_transaction_data(): void
    {
        [$family, $creator, $category] = $this->createFamilyContext();

        $otherUser = User::factory()->create();

        $transaction = app(TransactionService::class)->create(
            $family,
            $category,
            $creator,
            [
                ...$this->validTransactionData(),
                'created_by' => $otherUser->id,
            ]
        );

        $this->assertSame($creator->id, $transaction->created_by);
        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'created_by' => $creator->id,
        ]);
    }

    public function test_transaction_with_category_from_another_family_is_rejected(): void
    {
        [$family, $creator] = $this->createFamilyContext();

        $otherFamily = Family::factory()->create();

        $otherCategory = FinanceCategory::factory()->create([
            'family_id' => $otherFamily->id,
            'type' => 'expense',
        ]);

        try {
            app(TransactionService::class)->create(
                $family,
                $otherCategory,
                $creator,
                $this->validTransactionData()
            );

            $this->fail('Expected category validation exception.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('category_id', $exception->errors());
        }

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_non_member_cannot_create_family_transaction(): void
    {
        [$family, , $category] = $this->createFamilyContext();

        $outsider = User::factory()->create();

        try {
            app(TransactionService::class)->create(
                $family,
                $category,
                $outsider,
                $this->validTransactionData()
            );

            $this->fail('Expected authorization exception.');
        } catch (AuthorizationException) {
            $this->assertDatabaseCount('transactions', 0);
        }
    }

    public function test_pending_family_member_cannot_create_transaction(): void
    {
        [$family, , $category] = $this->createFamilyContext();

        $pendingUser = User::factory()->create();

        FamilyMember::factory()->create([
            'family_id' => $family->id,
            'user_id' => $pendingUser->id,
            'role' => 'member',
            'status' => 'pending',
        ]);

        try {
            app(TransactionService::class)->create(
                $family,
                $category,
                $pendingUser,
                $this->validTransactionData()
            );

            $this->fail('Expected authorization exception.');
        } catch (AuthorizationException) {
            $this->assertDatabaseCount('transactions', 0);
        }
    }

    public function test_transaction_type_must_match_category_type(): void
    {
        [$family, $creator, $category] = $this->createFamilyContext();

        try {
            app(TransactionService::class)->create(
                $family,
                $category,
                $creator,
                [
                    ...$this->validTransactionData(),
                    'type' => 'income',
                ]
            );

            $this->fail('Expected transaction type validation exception.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('type', $exception->errors());
        }

        $this->assertDatabaseCount('transactions', 0);
    }

    private function createFamilyContext(): array
    {
        $family = Family::factory()->create();
        $creator = User::factory()->create();

        FamilyMember::factory()->create([
            'family_id' => $family->id,
            'user_id' => $creator->id,
            'role' => 'member',
            'status' => 'active',
        ]);

        $category = FinanceCategory::factory()->create([
            'family_id' => $family->id,
            'type' => 'expense',
        ]);

        return [$family, $creator, $category];
    }

    private function validTransactionData(): array
    {
        return [
            'type' => 'expense',
            'amount' => 50000,
            'description' => 'Belanja kebutuhan rumah',
            'transaction_date' => '2026-12-02',
        ];
    }
}
